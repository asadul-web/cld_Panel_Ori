<?php
if (preg_match("/cache_cleanup.php/i", $_SERVER['SCRIPT_NAME'])) {
    Header("Location: /"); die();
}

// Auto-cleanup: 1% chance per request, clean expired cache files
if (!function_exists('auto_cleanup')) {
    function auto_cleanup() {
        if (mt_rand(1, 100) !== 1) return;

        $cache_dir = __DIR__ . '/../cache/';
        if (!is_dir($cache_dir)) return;

        foreach (glob($cache_dir . '*.cache') as $file) {
            $data = @unserialize(file_get_contents($file));
            if (!$data || !isset($data['expires']) || $data['expires'] < time()) {
                @unlink($file);
            }
        }
    }
}
