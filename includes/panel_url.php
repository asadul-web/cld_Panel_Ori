<?php
/**
 * Auto-detect panel URL - no hardcoded domain needed
 * Usage: require_once 'includes/panel_url.php'; echo get_panel_url();
 */
function get_panel_url() {
    global $db;
    
    // 1. Auto-detect from current request — always correct for multi-panel cPanel setups.
    //    Each panel runs on its own domain, so HTTP_HOST is the most reliable source.
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
    
    // If host is a real domain (not localhost/127.x), use it directly
    if ($host && strpos($host, '.') !== false &&
        !in_array(strtolower(explode(':', $host)[0]), ['localhost', '127.0.0.1', '::1'])) {
        return $scheme . '://' . $host;
    }
    
    // 2. Fallback to site_options DB value (for localhost/dev environments)
    if (isset($db) && is_object($db)) {
        $q = @$db->sql_query("SELECT panel_api_url FROM site_options WHERE id='1' LIMIT 1");
        if ($q && @$db->sql_numrows($q) > 0) {
            $row = $db->sql_fetchrow($q);
            if (!empty($row['panel_api_url']) && strpos($row['panel_api_url'], 'localhost') === false) {
                return rtrim($row['panel_api_url'], '/');
            }
        }
    }
    
    // 3. Last resort: current scheme + host (even if localhost)
    return $scheme . '://' . ($host ?: 'localhost');
}
