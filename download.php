<?php
require_once __DIR__ . '/bootstrap.php';

require 'db_connect.php';

$config = $config ?? require 'config.php';

$download_interval = 300; // 5 minutes

function get_table_columns(PDO $db, string $table): array {
    $cols = [];
    $stmt = $db->query("SHOW COLUMNS FROM `$table`");
    if ($stmt) {
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (!empty($row['Field'])) {
                $cols[$row['Field']] = true;
            }
        }
    }
    return $cols;
}

function ensure_stats_columns(PDO $db, string $table): array {
    static $cache = [];
    if (isset($cache[$table])) {
        return $cache[$table];
    }

    $cols = get_table_columns($db, $table);
    $alter = [];
    if (!isset($cols['views'])) {
        $alter[] = "ADD COLUMN `views` int(11) DEFAULT 0";
    }
    if (!isset($cols['downloads'])) {
        $alter[] = "ADD COLUMN `downloads` int(11) DEFAULT 0";
    }

    if (!empty($alter)) {
        $db->exec("ALTER TABLE `$table` " . implode(', ', $alter));
        $cols = get_table_columns($db, $table);
    }

    $cache[$table] = $cols;
    return $cols;
}

$table = $_GET['table'] ?? '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$file_param = $_GET['file'] ?? '';

$allowed_tables = ['matoi_repaints', 'texel_packs'];
$is_db_item = false;
$file_path = '';
$stats_key = '';

if ($id > 0 && in_array($table, $allowed_tables, true)) {
    $stmt = $db->prepare("SELECT file_path FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row['file_path'])) {
        http_response_code(404);
        exit('Not Found');
    }
    $file_path = $row['file_path'];
    $stats_key = $table . ':' . $id;
    $is_db_item = true;
} elseif (is_string($file_param) && $file_param !== '') {
    $file_path = $file_param;
    $stats_key = 'file:' . $file_path;
} else {
    http_response_code(400);
    exit('Bad Request');
}

// Track downloads (rate-limited per session)
try {
    $now = time();
    $key = $stats_key;
    if (!isset($_SESSION['download_ts']) || !is_array($_SESSION['download_ts'])) {
        $_SESSION['download_ts'] = [];
    }
    $last = $_SESSION['download_ts'][$key] ?? 0;
    if ($last <= 0 || ($now - $last) >= $download_interval) {
        if ($is_db_item) {
            $cols = ensure_stats_columns($db, $table);
            $set = [];
            if (isset($cols['downloads'])) {
                $set[] = "`downloads` = COALESCE(`downloads`, 0) + 1";
            }
            if (isset($cols['views'])) {
                $set[] = "`views` = COALESCE(`views`, 0) + 1";
            }
            if (!empty($set)) {
                $stmt = $db->prepare("UPDATE `$table` SET " . implode(', ', $set) . " WHERE id = ?");
                $stmt->execute([$id]);
            }
        }

        if (function_exists('ensure_site_downloads_table')) {
            ensure_site_downloads_table($db);
            $date = date('Y-m-d');
            $stmt = $db->prepare("INSERT INTO site_downloads (created_at, downloads) VALUES (?, 1) ON DUPLICATE KEY UPDATE downloads = downloads + 1");
            $stmt->execute([$date]);
        }

        $_SESSION['download_ts'][$key] = $now;
    }
} catch (Throwable $e) {
    error_log('[download.php] Counter update failed: ' . $e->getMessage());
}
$candidate = null;

if (str_starts_with($file_path, 'private/')) {
    if (!$is_db_item) {
        http_response_code(403);
        exit('Forbidden');
    }
    $private_base = $config['uploads']['private_base'] ?? 'C:\\xampp\\private_uploads';
    $relative = substr($file_path, strlen('private/'));
    $candidate = realpath(rtrim($private_base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relative);
    $allowed_base = realpath($private_base);
    if (!$candidate || !$allowed_base || strncmp($candidate, $allowed_base, strlen($allowed_base)) !== 0) {
        http_response_code(403);
        exit('Forbidden');
    }
} else {
    $project_root = __DIR__;
    $candidate = realpath($project_root . DIRECTORY_SEPARATOR . $file_path);
    $allowed_roots = [
        realpath($project_root . DIRECTORY_SEPARATOR . 'uploads'),
        realpath($project_root . DIRECTORY_SEPARATOR . 'files'),
    ];
    $allowed = false;
    foreach ($allowed_roots as $root) {
        if ($root && $candidate && strncmp($candidate, $root, strlen($root)) === 0) {
            $allowed = true;
            break;
        }
    }
    if (!$candidate || !$allowed) {
        http_response_code(403);
        exit('Forbidden');
    }
}

if (!is_file($candidate)) {
    http_response_code(404);
    exit('Not Found');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $candidate);
finfo_close($finfo);

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($candidate));
header('Content-Disposition: attachment; filename="' . basename($candidate) . '"');
readfile($candidate);
exit;
