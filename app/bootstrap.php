<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security_headers.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/rate_limit.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/admin_dashboard.php';
require_once __DIR__ . '/license_keys.php';
require_once __DIR__ . '/license_api.php';
require_once __DIR__ . '/admin_plans.php';
require_once __DIR__ . '/admin_customers.php';
require_once __DIR__ . '/admin_orders.php';
require_once __DIR__ . '/admin_pilot_requests.php';
require_once __DIR__ . '/admin_messages.php';
require_once __DIR__ . '/admin_audit_logs.php';
require_once __DIR__ . '/admin_licenses.php';
require_once __DIR__ . '/customer.php';
require_once __DIR__ . '/plans.php';
require_once __DIR__ . '/pilot_intake.php';

$config = sh_config();

sh_configure_error_handling($config);

if (PHP_SAPI !== 'cli') {
    sh_start_secure_session($config);
    send_security_headers($config);
}

function sh_configure_error_handling(array $config): void
{
    $isProduction = ($config['app_env'] === 'production');
    $debugEnabled = (bool)$config['app_debug'] && !$isProduction;

    ini_set('display_errors', $debugEnabled ? '1' : '0');
    ini_set('display_startup_errors', $debugEnabled ? '1' : '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);

    set_exception_handler(static function (Throwable $exception) use ($debugEnabled): void {
        error_log('Unhandled exception: ' . $exception->getMessage());

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $debugEnabled ? (string)$exception : "Unhandled exception\n");
            exit(1);
        }

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }

        if ($debugEnabled) {
            echo '<pre>' . e((string)$exception) . '</pre>';
        } else {
            echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Service unavailable</title></head><body><h1>Service unavailable</h1><p>Please try again later.</p></body></html>';
        }
        exit;
    });

    register_shutdown_function(static function () use ($debugEnabled): void {
        $error = error_get_last();
        if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }

        error_log('Fatal error: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }

        if (PHP_SAPI !== 'cli' && !$debugEnabled) {
            echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Service unavailable</title></head><body><h1>Service unavailable</h1><p>Please try again later.</p></body></html>';
        }
    });
}

function sh_start_secure_session(array $config): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $secureCookie = is_https_request() || (bool)$config['force_https'];

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', $secureCookie ? '1' : '0');
    ini_set('session.cookie_samesite', 'Lax');

    session_name($config['session_name']);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    $now = time();
    $lastRegenerated = (int)($_SESSION['_regenerated_at'] ?? 0);
    if ($lastRegenerated === 0 || ($now - $lastRegenerated) > 900) {
        session_regenerate_id(true);
        $_SESSION['_regenerated_at'] = $now;
    }
}
