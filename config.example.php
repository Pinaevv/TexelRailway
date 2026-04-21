<?php
// Example config using environment variables
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'texel_db',
        'user' => 'root',
        'pass' => '',
        'port' => 3306,
        // Optional (Linux shared hosting): set MySQL socket path if needed.
        // 'socket' => '/var/run/mysqld/mysqld.sock',
        'charset' => 'utf8mb4',
    ],
    'discord' => [
        'client_id' => 'YOUR_DISCORD_CLIENT_ID',
        'client_secret' => 'YOUR_DISCORD_CLIENT_SECRET',
        // If empty, auth.php will auto-detect current scheme/host and use /auth.php as redirect_uri.
        'redirect_uri' => '',
        'scope' => 'identify email',
    ],
    'uploads' => [
        'private_base' => 'C:\\xampp\\private_uploads',
        'public_base' => __DIR__ . DIRECTORY_SEPARATOR . 'uploads',
        'max_image_size' => 5 * 1024 * 1024,
        'max_archive_size' => 100 * 1024 * 1024,
    ],
    'email' => [
        'from' => 'no-reply@example.com',
        'from_name' => 'TexelRailway',
        'reply_to' => '',
    ],
    'app' => [
        'force_https' => false,
    ],
    'rate_limit' => [
        'enabled' => true,
        'window_seconds' => 60,
        'max_requests' => 120,
        'ban_seconds' => 120,
        'trust_proxy' => false,
        'whitelist_ips' => [],
        'exempt_paths' => [],
        'use_user_agent' => false,
    ],
];
