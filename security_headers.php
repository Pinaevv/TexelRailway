<?php
if (!headers_sent()) {
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    header("X-Frame-Options: DENY");
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
    header("Cross-Origin-Opener-Policy: same-origin");
    header("Cross-Origin-Resource-Policy: same-site");
    if ($is_https) {
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
    }

    // CSP tuned for current CDN usage + inline scripts/styles
    $csp = "default-src 'self'; "
        . "base-uri 'self'; "
        . "frame-ancestors 'none'; "
        . "img-src 'self' data: https://cdn.discordapp.com https://discordapp.com; "
        // Allow icon fonts from CDNs used by the UI (Phosphor Icons) + data: for embedded fonts.
        . "font-src 'self' data: https://fonts.gstatic.com https://unpkg.com https://cdn.jsdelivr.net; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://unpkg.com https://cdn.jsdelivr.net; "
        . "script-src 'self' 'unsafe-inline' https://unpkg.com https://cdn.jsdelivr.net; "
        . "connect-src 'self'; "
        . "media-src 'self';";
    if ($is_https) {
        $csp .= " upgrade-insecure-requests;";
    }
    header("Content-Security-Policy: " . $csp);
}
