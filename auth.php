<?php
require_once __DIR__ . '/bootstrap.php';

require 'db_connect.php';
require 'csrf.php';
require_once __DIR__ . '/email.php';
$pdo = $db;

$config = $config ?? require 'config.php';

$action = $_GET['action'] ?? '';
// Discord OAuth callback can come back without an explicit action param (if redirect_uri is just auth.php).
if ($action === '' && isset($_GET['code'], $_GET['state'])) {
    $action = 'discord_callback';
}

function get_discord_redirect_uri(array $config): string {
    $configured = trim((string)($config['discord']['redirect_uri'] ?? ''));
    if ($configured !== '') {
        return $configured;
    }

    // Auto-detect current public URL (works for localhost and production).
    $scheme = 'http';
    if (!empty($config['app']['force_https'])) {
        $scheme = 'https';
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        // Typical reverse-proxy header (can be "https,http")
        $proto = strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
        if ($proto === 'https') {
            $scheme = 'https';
        }
    } elseif ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)) {
        $scheme = 'https';
    }

    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $path = (string)($_SERVER['SCRIPT_NAME'] ?? '/auth.php'); // no query string
    return $scheme . '://' . $host . $path;
}

function is_login_rate_limited() {
    $now = time();
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = ['count' => 0, 'locked_until' => 0];
    }
    return $now < $_SESSION['login_attempts']['locked_until'];
}

function register_login_failure($max_attempts = 5, $lock_seconds = 600) {
    $now = time();
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = ['count' => 0, 'locked_until' => 0];
    }
    $_SESSION['login_attempts']['count']++;
    if ($_SESSION['login_attempts']['count'] >= $max_attempts) {
        $_SESSION['login_attempts']['locked_until'] = $now + $lock_seconds;
    }
}

function clear_login_failures() {
    $_SESSION['login_attempts'] = ['count' => 0, 'locked_until' => 0];
}

function email_verification_available(PDO $pdo): bool {
    static $available = null;
    if ($available !== null) {
        return $available;
    }
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'email_verified'");
        $available = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $available = false;
    }
    return $available;
}

function generate_email_code(int $length = 6): string {
    $length = max(4, min(8, $length));
    $max = (int)pow(10, $length) - 1;
    return str_pad((string)random_int(0, $max), $length, '0', STR_PAD_LEFT);
}

function send_verification_email(string $email, string $code, array $config): bool {
    $subject = 'Код подтверждения TexelRailway';
    $body = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.6;color:#111;">'
        . '<p>Ваш код подтверждения:</p>'
        . '<p style="font-size:22px;font-weight:700;letter-spacing:2px;">' . htmlspecialchars($code) . '</p>'
        . '<p>Код действителен 15 минут.</p>'
        . '</div>';
    return send_email_message($email, $subject, $body);
}

// --- REGISTRATION ---
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $default_avatar = 'images/avatar.png';

    if (strlen($password) < 8) {
        flash_add('error', "Ошибка: Пароль должен быть не короче 8 символов");
        $_SESSION['open_auth_modal'] = 'register';
        header("Location: index.php");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '@gmail.com')) {
        flash_add('error', "Ошибка: Регистрация доступна только для почтовых ящиков @gmail.com");
        $_SESSION['open_auth_modal'] = 'register';
        header("Location: index.php");
        exit;
    }

    $stmt_username = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt_username->execute([$username]);
    if ($stmt_username->fetch()) {
        flash_add('error', "Аккаунт с этим username уже существует!");
        $_SESSION['open_auth_modal'] = 'register';
        header("Location: index.php");
        exit;
    }

    $verification_ready = email_verification_available($pdo);
    if ($verification_ready) {
        $stmt_email = $pdo->prepare("SELECT id, email_verified FROM users WHERE email = ?");
    } else {
        $stmt_email = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    }
    $stmt_email->execute([$email]);
    $existing_email = $stmt_email->fetch(PDO::FETCH_ASSOC);
    if ($existing_email) {
        if ($verification_ready && (int)($existing_email['email_verified'] ?? 0) === 0) {
            $code = generate_email_code(6);
            $hash = password_hash($code, PASSWORD_DEFAULT);
            $expires = date('Y-m-d H:i:s', time() + 900);
            $stmt = $pdo->prepare("UPDATE users SET email_verification_hash = ?, email_verification_expires = ?, email_verified = 0 WHERE id = ?");
            $stmt->execute([$hash, $expires, (int)$existing_email['id']]);
            $sent = send_verification_email($email, $code, $config);
            $_SESSION['pending_email'] = $email;
            if ($sent) {
                flash_add('success', 'Код подтверждения отправлен на почту.');
            } else {
                flash_add('error', 'Не удалось отправить код подтверждения. Попробуйте ещё раз.');
            }
            header("Location: verify-email.php");
            exit;
        }
        flash_add('error', "Аккаунт с этой почтой уже существует!");
        $_SESSION['open_auth_modal'] = 'register';
        header("Location: index.php");
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    if ($verification_ready) {
        $code = generate_email_code(6);
        $hash = password_hash($code, PASSWORD_DEFAULT);
        $expires = date('Y-m-d H:i:s', time() + 900);

        $stmt = $pdo->prepare("INSERT INTO users (username, email, email_verified, email_verification_hash, email_verification_expires, password, avatar, role) VALUES (?, ?, 0, ?, ?, ?, ?, 'user')");
        $stmt->execute([$username, $email, $hash, $expires, $hashedPassword, $default_avatar]);

        $sent = send_verification_email($email, $code, $config);
        $_SESSION['pending_email'] = $email;
        if ($sent) {
            flash_add('success', 'Код подтверждения отправлен на почту.');
        } else {
            flash_add('error', 'Не удалось отправить код подтверждения. Попробуйте ещё раз.');
        }
        header("Location: verify-email.php");
    } else {
        error_log('[auth.php] Email verification columns missing. Registration will continue without email confirmation.');
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, avatar, role) VALUES (?, ?, ?, ?, 'user')");
        $stmt->execute([$username, $email, $hashedPassword, $default_avatar]);

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $pdo->lastInsertId(),
            'username' => $username,
            'avatar' => $default_avatar,
            'role' => 'user'
        ];
        flash_add('success', 'Успешно! Аккаунт создан.');
        header("Location: index.php");
    }
    exit;
}

// --- LOGIN ---
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');

    if (is_login_rate_limited()) {
        flash_add('error', "Слишком много попыток входа. Повторите позже.");
        $_SESSION['open_auth_modal'] = 'login';
        header("Location: index.php");
        exit;
    }

    $login = trim((string)($_POST['login'] ?? $_POST['email'] ?? ''));
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();

    if ($user && !empty($user['password']) && password_verify($password, $user['password'])) {
        if (email_verification_available($pdo) && isset($user['email_verified']) && (int)$user['email_verified'] === 0) {
            $code = generate_email_code(6);
            $hash = password_hash($code, PASSWORD_DEFAULT);
            $expires = date('Y-m-d H:i:s', time() + 900);
            $stmt = $pdo->prepare("UPDATE users SET email_verification_hash = ?, email_verification_expires = ?, email_verified = 0 WHERE id = ?");
            $stmt->execute([$hash, $expires, (int)$user['id']]);
            $sent = send_verification_email($user['email'], $code, $config);
            $_SESSION['pending_email'] = $user['email'];
            if ($sent) {
                flash_add('error', 'Подтвердите почту. Код отправлен.');
            } else {
                flash_add('error', 'Подтвердите почту. Не удалось отправить код, попробуйте позже.');
            }
            header("Location: verify-email.php");
            exit;
        }

        session_regenerate_id(true);
        clear_login_failures();
        $_SESSION['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'avatar' => $user['avatar'],
            'role' => $user['role']
        ];
        flash_add('success', 'Успешно! Вы вошли.');
        header("Location: index.php");
        exit;
    } else {
        register_login_failure();
        flash_add('error', "Неверные данные или пароль");
        $_SESSION['open_auth_modal'] = 'login';
        header("Location: index.php");
        exit;
    }
}

if ($action === 'verify_email' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    if (!email_verification_available($pdo)) {
        flash_add('error', 'Подтверждение почты временно недоступно.');
        header("Location: index.php");
        exit;
    }
    $email = trim((string)($_POST['email'] ?? ''));
    $code = trim((string)($_POST['code'] ?? ''));
    $code = str_replace(' ', '', $code);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $code === '') {
        flash_add('error', 'Неверные данные подтверждения.');
        header("Location: verify-email.php");
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, username, avatar, role, email_verified, email_verification_hash, email_verification_expires FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        flash_add('error', 'Почта не найдена.');
        header("Location: verify-email.php");
        exit;
    }
    if ((int)($user['email_verified'] ?? 0) === 1) {
        flash_add('success', 'Почта уже подтверждена. Войдите в аккаунт.');
        header("Location: index.php");
        exit;
    }

    $expires_raw = (string)($user['email_verification_expires'] ?? '');
    $expires_ts = $expires_raw !== '' ? strtotime($expires_raw) : 0;
    if ($expires_ts <= time()) {
        flash_add('error', 'Код истёк. Запросите новый.');
        $_SESSION['pending_email'] = $email;
        header("Location: verify-email.php");
        exit;
    }

    $hash = (string)($user['email_verification_hash'] ?? '');
    if ($hash === '' || !password_verify($code, $hash)) {
        flash_add('error', 'Неверный код подтверждения.');
        $_SESSION['pending_email'] = $email;
        header("Location: verify-email.php");
        exit;
    }

    $stmt = $pdo->prepare("UPDATE users SET email_verified = 1, email_verification_hash = NULL, email_verification_expires = NULL WHERE id = ?");
    $stmt->execute([(int)$user['id']]);

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'avatar' => $user['avatar'],
        'role' => $user['role']
    ];
    unset($_SESSION['pending_email']);
    flash_add('success', 'Почта подтверждена. Добро пожаловать!');
    header("Location: index.php");
    exit;
}

if ($action === 'resend_verification' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    if (!email_verification_available($pdo)) {
        flash_add('error', 'Подтверждение почты временно недоступно.');
        header("Location: index.php");
        exit;
    }
    $email = trim((string)($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_add('error', 'Неверная почта.');
        header("Location: verify-email.php");
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, email_verified FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        flash_add('error', 'Почта не найдена.');
        header("Location: verify-email.php");
        exit;
    }
    if ((int)($user['email_verified'] ?? 0) === 1) {
        flash_add('success', 'Почта уже подтверждена.');
        header("Location: index.php");
        exit;
    }

    $code = generate_email_code(6);
    $hash = password_hash($code, PASSWORD_DEFAULT);
    $expires = date('Y-m-d H:i:s', time() + 900);
    $stmt = $pdo->prepare("UPDATE users SET email_verification_hash = ?, email_verification_expires = ?, email_verified = 0 WHERE id = ?");
    $stmt->execute([$hash, $expires, (int)$user['id']]);
    $sent = send_verification_email($email, $code, $config);
    $_SESSION['pending_email'] = $email;
    if ($sent) {
        flash_add('success', 'Код подтверждения отправлен на почту.');
    } else {
        flash_add('error', 'Не удалось отправить код подтверждения. Попробуйте позже.');
    }
    header("Location: verify-email.php");
    exit;
}

// --- LOGOUT (POST only) ---
if ($action === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method Not Allowed');
    }
    verify_csrf_token($_POST['csrf_token'] ?? '');
    unset($_SESSION['user']);
    session_regenerate_id(true);
    flash_add('success', 'Вы вышли из аккаунта.');
    header("Location: index.php");
    exit;
}

// --- DISCORD LOGIN ---
if ($action === 'discord_login') {
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    $redirect_uri = get_discord_redirect_uri($config);

    $params = [
        'client_id' => $config['discord']['client_id'],
        'redirect_uri' => $redirect_uri,
        'response_type' => 'code',
        'scope' => 'identify email',
        'state' => $state,
    ];
    header('Location: https://discord.com/api/oauth2/authorize?' . http_build_query($params));
    exit;
}

// --- DISCORD CALLBACK ---
if ($action === 'discord_callback') {
    if (!isset($_GET['code']) || !isset($_GET['state']) || !isset($_SESSION['oauth_state'])) {
        die("Ошибка авторизации.");
    }
    if (!hash_equals($_SESSION['oauth_state'], $_GET['state'])) {
        unset($_SESSION['oauth_state']);
        die("Ошибка авторизации.");
    }
    unset($_SESSION['oauth_state']);

    $data = [
        'client_id' => $config['discord']['client_id'],
        'client_secret' => $config['discord']['client_secret'],
        'grant_type' => 'authorization_code',
        'code' => $_GET['code'],
        'redirect_uri' => get_discord_redirect_uri($config),
    ];

    $ch = curl_init('https://discord.com/api/oauth2/token');
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = json_decode(curl_exec($ch), true);

    if (isset($response['access_token'])) {
        $access_token = $response['access_token'];
        $ch = curl_init('https://discord.com/api/users/@me');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $access_token"]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $discord_user = json_decode(curl_exec($ch), true);

        $discord_id = $discord_user['id'];
        $username = $discord_user['username'];
        $avatar = $discord_user['avatar']
            ? "https://cdn.discordapp.com/avatars/$discord_id/{$discord_user['avatar']}.png"
            : "https://cdn.discordapp.com/embed/avatars/0.png";

        $stmt = $pdo->prepare("SELECT * FROM users WHERE discord_id = ?");
        $stmt->execute([$discord_id]);
        $user = $stmt->fetch();

        if (!$user) {
            $email = $discord_user['email'] ?? ($username . '@discord.user');

            $stmt = $pdo->prepare("INSERT INTO users (username, email, discord_id, avatar, role, email_verified) VALUES (?, ?, ?, ?, 'user', 1)");
            $stmt->execute([$username, $email, $discord_id, $avatar]);
            $user_id = $pdo->lastInsertId();
            $role = 'user';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET avatar = ?, username = ? WHERE id = ?");
            $stmt->execute([$avatar, $username, $user['id']]);
            $user_id = $user['id'];
            $role = $user['role'];
        }

        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $user_id, 'username' => $username, 'avatar' => $avatar, 'role' => $role];
        flash_add('success', 'Успешно! Вход через Discord выполнен.');
        header("Location: index.php");
        exit;
    }
}

// Fallback
header("Location: index.php");
exit;
