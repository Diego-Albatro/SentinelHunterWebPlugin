<?php
declare(strict_types=1);

function send_security_headers(array $config): void
{
    if (headers_sent()) {
        return;
    }

    $csp = [
        "default-src 'self'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'none'",
        "object-src 'none'",
        "img-src 'self' data:",
        "script-src 'self'",
        "style-src 'self'",
        "connect-src 'self'",
    ];

    if ($config['app_env'] === 'production' && (bool)$config['force_https']) {
        $csp[] = 'upgrade-insecure-requests';
    }

    header('Content-Security-Policy: ' . implode('; ', $csp));
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');

    if ($config['app_env'] === 'production' && (bool)$config['force_https'] && is_https_request()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }
}

function is_https_request(): bool
{
    $https = strtolower((string)($_SERVER['HTTPS'] ?? ''));
    $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $forwardedSsl = strtolower((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? ''));

    return $https === 'on'
        || $https === '1'
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443'
        || $forwardedProto === 'https'
        || $forwardedSsl === 'on';
}
