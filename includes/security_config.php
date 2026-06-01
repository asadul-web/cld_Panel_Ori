<?php
if (preg_match("/security_config.php/i", $_SERVER['SCRIPT_NAME'])) {
    Header("Location: /"); die();
}

// Disable PHP exposure
@ini_set('expose_php', 'Off');
@ini_set('display_errors', 'Off');
@ini_set('display_startup_errors', 'Off');
@ini_set('log_errors', 'On');

// Secure session configuration (must be before session_start)
if (session_status() === PHP_SESSION_NONE) {
    @ini_set('session.cookie_httponly', 1);
    @ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
    @ini_set('session.use_strict_mode', 1);
    @ini_set('session.use_only_cookies', 1);
    @ini_set('session.cookie_samesite', 'Strict');
    @ini_set('session.gc_maxlifetime', 7200);
    @ini_set('session.gc_probability', 1);
    @ini_set('session.gc_divisor', 1000);
}

// Block host header injection
if (isset($_SERVER['HTTP_X_FORWARDED_HOST']) && !empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
    if ($_SERVER['HTTP_X_FORWARDED_HOST'] !== ($_SERVER['HTTP_HOST'] ?? '')) {
        unset($_SERVER['HTTP_X_FORWARDED_HOST']);
    }
}

// Security headers (if not already sent)
if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: no-referrer-when-downgrade');
}

// CSRF token generator — call csrf_token() to get/create the token
if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_verify')) {
    function csrf_verify($token) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $stored = $_SESSION['csrf_token'] ?? '';
        return !empty($stored) && hash_equals($stored, (string)$token);
    }
}
