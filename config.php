<?php

return [
    'db' => [
        'host' => 'db.qniks.me',
        'name' => 's910_texel_db',
        'user' => 'u910_xCS76zKdLu',
        'pass' => '3E4QL6t+t.96liOPW7c6Y=Od',
        'port' => 3306,
    ],
    'discord' => [
        'client_id' => '1304091573004275763',
        'client_secret' => 'RKVK0OCxLn8LvcLQmRLQ6QHhO65g9aaq',
        'redirect_uri' => 'https://texelrailway.ru/auth.php',
        'scope' => 'identify email',
    ],
    'uploads' => [
        'private_base' => '/home/username/private_uploads',
        'public_base' => __DIR__ . DIRECTORY_SEPARATOR . 'uploads',
        'max_image_size' => 5 * 1024 * 1024,
        'max_archive_size' => 100 * 1024 * 1024,
    ],
    'email' => [
        'from' => 'no-reply@texelrailway.ru',
        'from_name' => 'TexelRailway',
        'reply_to' => '',
    ],
    'app' => [
        'force_https' => true,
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
