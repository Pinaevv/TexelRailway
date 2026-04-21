<?php
// Common bootstrap: secure sessions + security headers
if (session_status() === PHP_SESSION_NONE) {
    // Ensure session storage is writable (shared hosting often has invalid save_path).
    $raw_session_path = ini_get('session.save_path');
    $session_path = '';
    if (is_string($raw_session_path) && $raw_session_path !== '') {
        $parts = explode(';', $raw_session_path);
        $session_path = trim(end($parts));
    }
    if ($session_path === '' || !is_dir($session_path) || !is_writable($session_path)) {
        $fallback_path = __DIR__ . DIRECTORY_SEPARATOR . 'sessions';
        if (!is_dir($fallback_path)) {
            @mkdir($fallback_path, 0700, true);
        }
        if (is_dir($fallback_path) && is_writable($fallback_path)) {
            ini_set('session.save_path', $fallback_path);
        }
    }

    $force_https = getenv('APP_FORCE_HTTPS');
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    $secure_cookie = $force_https ? true : $is_https;

    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secure_cookie,
        'samesite' => 'Lax',
        'path' => '/',
    ]);

    // Harden session behavior
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_start();
}

$config = $config ?? (is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : []);

// -------- Site Visits (ensure table exists) --------
if (!function_exists('ensure_site_visits_table')) {
    function ensure_site_visits_table(PDO $db): void {
        $db->exec("
            CREATE TABLE IF NOT EXISTS `site_visits` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `visits` int(11) DEFAULT 0,
              `created_at` date NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }
}

if (!function_exists('ensure_site_downloads_table')) {
    function ensure_site_downloads_table(PDO $db): void {
        $db->exec("
            CREATE TABLE IF NOT EXISTS `site_downloads` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `downloads` int(11) DEFAULT 0,
              `created_at` date NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }
}

// ---- Basic rate limiting (app-level) ----
if (php_sapi_name() !== 'cli') {
    $rate = is_array($config['rate_limit'] ?? null) ? $config['rate_limit'] : [];
    $enabled = (bool)($rate['enabled'] ?? true);
    if ($enabled) {
        $script_name = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $exempt_paths = is_array($rate['exempt_paths'] ?? null) ? $rate['exempt_paths'] : [];
        if (!in_array($script_name, $exempt_paths, true)) {
            $trust_proxy = (bool)($rate['trust_proxy'] ?? false);
            $client_ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
            if ($trust_proxy && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $forwarded = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
                $candidate = trim($forwarded[0] ?? '');
                if ($candidate !== '') {
                    $client_ip = $candidate;
                }
            }

            $whitelist = is_array($rate['whitelist_ips'] ?? null) ? $rate['whitelist_ips'] : [];
            if (!in_array($client_ip, $whitelist, true)) {
                $window = max(10, (int)($rate['window_seconds'] ?? 60));
                $max_requests = max(10, (int)($rate['max_requests'] ?? 120));
                $ban_seconds = max(10, (int)($rate['ban_seconds'] ?? 120));
                $use_ua = (bool)($rate['use_user_agent'] ?? false);
                $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');

                $rate_dir = __DIR__ . DIRECTORY_SEPARATOR . 'sessions' . DIRECTORY_SEPARATOR . 'ratelimit';
                if (!is_dir($rate_dir)) {
                    @mkdir($rate_dir, 0700, true);
                }

                if (is_dir($rate_dir) && is_writable($rate_dir)) {
                    $key_source = $client_ip . ($use_ua ? ('|' . $ua) : '');
                    $key = hash('sha256', $key_source);
                    $path = $rate_dir . DIRECTORY_SEPARATOR . $key . '.json';

                    $handle = @fopen($path, 'c+');
                    if ($handle) {
                        $now = time();
                        $data = ['window_start' => $now, 'count' => 0, 'blocked_until' => 0];

                        if (flock($handle, LOCK_EX)) {
                            $contents = stream_get_contents($handle);
                            if (is_string($contents) && $contents !== '') {
                                $decoded = json_decode($contents, true);
                                if (is_array($decoded)) {
                                    $data = array_merge($data, $decoded);
                                }
                            }

                            if (($data['blocked_until'] ?? 0) > $now) {
                                header('Retry-After: ' . (int)($data['blocked_until'] - $now));
                                http_response_code(429);
                                echo 'Too Many Requests';
                                flock($handle, LOCK_UN);
                                fclose($handle);
                                exit;
                            }

                            if (($now - (int)($data['window_start'] ?? 0)) >= $window) {
                                $data['window_start'] = $now;
                                $data['count'] = 0;
                            }

                            $data['count'] = (int)($data['count'] ?? 0) + 1;
                            if ($data['count'] > $max_requests) {
                                $data['blocked_until'] = $now + $ban_seconds;
                                header('Retry-After: ' . $ban_seconds);
                                http_response_code(429);
                                echo 'Too Many Requests';
                            }

                            rewind($handle);
                            ftruncate($handle, 0);
                            fwrite($handle, json_encode($data));
                            fflush($handle);
                            flock($handle, LOCK_UN);
                        }

                        fclose($handle);
                        if (($data['blocked_until'] ?? 0) > $now) {
                            exit;
                        }
                    }
                }
            }
        }
    }
}

require_once __DIR__ . '/security_headers.php';

// ---- Cookie Consent + Visit Tracking ----
if (php_sapi_name() !== 'cli') {
    $script_name = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $excluded_scripts = [
        'auth.php',
        'admin_handler.php',
        'update-add.php',
        'update-profile.php',
        'delete-add.php',
        'download.php',
        'db_connect.php',
        'csrf.php',
        'bootstrap.php',
        'security_headers.php',
        'login.php',
        'last-news.php',
    ];

    $is_get = (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET');
    $accept = (string)($_SERVER['HTTP_ACCEPT'] ?? '');
    $wants_html = ($accept === '' || stripos($accept, 'text/html') !== false || stripos($accept, '*/*') !== false);
    $is_page_request = $is_get && $wants_html && !in_array($script_name, $excluded_scripts, true);

    // Track visits: 1 user per hour = 1 view (only after consent).
    if ($is_page_request) {
        $consent = $_COOKIE['cookie_consent'] ?? '';
        if ($consent === 'accepted') {
            $now = time();
            $visit_interval = 300; // 5 minutes
            $last = isset($_COOKIE['visit_ts']) ? (int)$_COOKIE['visit_ts'] : 0;
            if ($last <= 0 || ($now - $last) >= $visit_interval) {
                try {
                    if (!isset($db) || !($db instanceof PDO)) {
                        require __DIR__ . '/db_connect.php';
                    }
                    if (isset($db) && $db instanceof PDO) {
                        ensure_site_visits_table($db);
                        $date = date('Y-m-d');
                        $stmt = $db->prepare("INSERT INTO site_visits (created_at, visits) VALUES (?, 1) ON DUPLICATE KEY UPDATE visits = visits + 1");
                        $stmt->execute([$date]);
                    }
                } catch (Throwable $e) {
                    error_log('[bootstrap.php] Visit tracking failed: ' . $e->getMessage());
                }

                $secure_cookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
                setcookie('visit_ts', (string)$now, [
                    'expires' => $now + $visit_interval,
                    'path' => '/',
                    'secure' => $secure_cookie,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
        }
    }

    // Inject cookie consent banner on all HTML pages.
    if ($is_page_request) {
        $banner = <<<HTML
<style>
  .cookie-consent {
    position: fixed;
    left: 20px;
    bottom: 20px;
    max-width: 360px;
    background: rgba(20, 20, 20, 0.95);
    border: 1px solid #2a2a2a;
    color: #fff;
    padding: 16px;
    border-radius: 14px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.35);
    z-index: 9999;
    display: none;
    font-family: 'Inter', sans-serif;
  }
  .cookie-consent__title { font-weight: 700; margin-bottom: 6px; font-size: 15px; }
  .cookie-consent__text { font-size: 13px; color: #bbb; line-height: 1.5; margin-bottom: 12px; }
  .cookie-consent__actions { display: flex; gap: 10px; }
  .cookie-consent__btn {
    background: #fff;
    color: #111;
    border: none;
    padding: 8px 14px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    font-size: 13px;
  }
  .cookie-consent__btn:hover { opacity: 0.9; }
</style>
<div id="cookie-consent" class="cookie-consent" role="dialog" aria-live="polite">
  <div class="cookie-consent__title">Мы используем cookie</div>
  <div class="cookie-consent__text">Cookie нужны для входа и статистики. Нажимая «Принять», вы соглашаетесь на их использование.</div>
  <div class="cookie-consent__actions">
    <button id="cookie-consent-accept" class="cookie-consent__btn">Принять</button>
  </div>
</div>
<script>
  (function() {
    function getCookie(name) {
      const match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/[\\.$?*|{}()\\[\\]\\\\\\/\\+^]/g, '\\\\$&') + '=([^;]*)'));
      return match ? decodeURIComponent(match[1]) : null;
    }
    function setCookie(name, value, maxAgeSeconds) {
      const secure = location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = name + '=' + encodeURIComponent(value) + '; Max-Age=' + maxAgeSeconds + '; Path=/; SameSite=Lax' + secure;
    }
    const consent = getCookie('cookie_consent');
    const banner = document.getElementById('cookie-consent');
    if (!banner) return;
    if (consent === 'accepted') {
      banner.style.display = 'none';
      return;
    }
    banner.style.display = 'block';
    const btn = document.getElementById('cookie-consent-accept');
    if (btn) {
      btn.addEventListener('click', function() {
        setCookie('cookie_consent', 'accepted', 31536000);
        banner.style.display = 'none';
        location.reload();
      });
    }
  })();
</script>
HTML;

        ob_start(function ($buffer) use ($banner) {
            if (stripos($buffer, '</body>') !== false) {
                return preg_replace('~</body>~i', $banner . '</body>', $buffer, 1);
            }
            return $buffer . $banner;
        });
    }
}

// ---- Polyfills (PHP < 8 compatibility) ----
// Some shared-hosting environments still run PHP 7.x.
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        if ($needle === '') {
            return true;
        }
        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool {
        if ($needle === '') {
            return true;
        }
        $needle_len = strlen($needle);
        if ($needle_len > strlen($haystack)) {
            return false;
        }
        return substr($haystack, -$needle_len) === $needle;
    }
}

// -------- Flash Messages (top notifications) --------
// Usage:
//   flash_add('success', 'Saved!');
//   flash_add('error', 'Something went wrong');
//   $messages = flash_get_all(); // returns and clears
if (!function_exists('flash_add')) {
    function flash_add(string $type, string $message): void {
        if (!isset($_SESSION['flash_messages']) || !is_array($_SESSION['flash_messages'])) {
            $_SESSION['flash_messages'] = [];
        }
        $_SESSION['flash_messages'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

if (!function_exists('flash_get_all')) {
    function flash_get_all(): array {
        $messages = [];
        if (isset($_SESSION['flash_messages']) && is_array($_SESSION['flash_messages'])) {
            $messages = $_SESSION['flash_messages'];
        }
        unset($_SESSION['flash_messages']);
        return $messages;
    }
}

// -------- Action Logs (admin audit trail) --------
// Storage: MySQL table `action_logs` (created lazily).
if (!function_exists('get_client_ip')) {
    function get_client_ip(): string {
        $ip = '';
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($parts[0]);
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = (string)$_SERVER['REMOTE_ADDR'];
        }
        return $ip !== '' ? $ip : 'unknown';
    }
}

if (!function_exists('ensure_action_logs_table')) {
    function ensure_action_logs_table(PDO $db): void {
        $db->exec("
            CREATE TABLE IF NOT EXISTS `action_logs` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `actor_id` int(11) DEFAULT NULL,
              `actor_username` varchar(50) DEFAULT NULL,
              `actor_role` varchar(20) DEFAULT NULL,
              `action` varchar(64) NOT NULL,
              `entity_table` varchar(64) DEFAULT NULL,
              `entity_id` int(11) DEFAULT NULL,
              `details` text DEFAULT NULL,
              `ip` varchar(45) DEFAULT NULL,
              `user_agent` varchar(255) DEFAULT NULL,
              `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_created_at` (`created_at`),
              KEY `idx_actor_id` (`actor_id`),
              KEY `idx_action` (`action`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }
}

if (!function_exists('log_action')) {
    function log_action(PDO $db, string $action, ?string $entity_table = null, ?int $entity_id = null, array $details = []): void {
        try {
            ensure_action_logs_table($db);
            $actor = $_SESSION['user'] ?? [];

            $stmt = $db->prepare("
                INSERT INTO action_logs
                  (actor_id, actor_username, actor_role, action, entity_table, entity_id, details, ip, user_agent)
                VALUES
                  (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                isset($actor['id']) ? (int)$actor['id'] : null,
                isset($actor['username']) ? (string)$actor['username'] : null,
                isset($actor['role']) ? (string)$actor['role'] : null,
                $action,
                $entity_table,
                $entity_id,
                !empty($details) ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                get_client_ip(),
                substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Exception $e) {
            // Never break user flow because of logging.
        }
    }
}
