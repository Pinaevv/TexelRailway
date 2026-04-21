<?php

function send_email_message(string $to, string $subject, string $html, string $text = ''): bool {
    $config = $GLOBALS['config'] ?? (is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : []);
    $from = trim((string)($config['email']['from'] ?? ''));
    $from_name = trim((string)($config['email']['from_name'] ?? ''));
    if ($from === '') {
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = preg_replace('/^www\\./', '', $host);
        $from = 'no-reply@' . $host;
    }
    if ($from_name === '') {
        $from_name = 'TexelRailway';
    }
    $encoded_subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $from_name_enc = '=?UTF-8?B?' . base64_encode($from_name) . '?=';
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . $from_name_enc . " <" . $from . ">\r\n";
    $reply_to = trim((string)($config['email']['reply_to'] ?? ''));
    if ($reply_to !== '') {
        $headers .= "Reply-To: " . $reply_to . "\r\n";
    }
    return @mail($to, $encoded_subject, $html, $headers);
}
