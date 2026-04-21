<?php
if (isset($db) && $db instanceof PDO) {
    $pdo = $db;
    return;
}

$config = require __DIR__ . '/config.php';

$db_cfg = isset($config['db']) && is_array($config['db']) ? $config['db'] : [];
$host = trim((string)($db_cfg['host'] ?? 'localhost'));
$port = (int)($db_cfg['port'] ?? 3306);
$charset = trim((string)($db_cfg['charset'] ?? 'utf8mb4'));
$socket = trim((string)($db_cfg['socket'] ?? ''));

$db_name = (string)($db_cfg['name'] ?? '');
$user = (string)($db_cfg['user'] ?? '');
$pass = (string)($db_cfg['pass'] ?? '');

try {
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if ($socket !== '') {
        $dsn = "mysql:unix_socket={$socket};dbname={$db_name};charset={$charset}";
    } else {
        // "localhost" often forces a UNIX socket on Linux shared hosting.
        // If that socket path is not configured, you'll get SQLSTATE[HY000] [2002] "No such file or directory".
        // Using 127.0.0.1 forces TCP.
        $dsn_host = ($host === 'localhost') ? '127.0.0.1' : $host;
        $dsn = "mysql:host={$dsn_host};port={$port};dbname={$db_name};charset={$charset}";
    }

    $db = new PDO($dsn, $user, $pass, $options);
    // Для совместимости с некоторыми скриптами, которые могут использовать $pdo
    $pdo = $db;
} catch (PDOException $e) {
    // Do not leak secrets; log full details server-side if possible.
    error_log('[db_connect.php] DB connection failed: ' . $e->getMessage());
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}
?>
