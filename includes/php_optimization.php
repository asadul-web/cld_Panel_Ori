<?php
if (preg_match("/php_optimization.php/i", $_SERVER['SCRIPT_NAME'])) {
    Header("Location: /"); die();
}

// Realpath cache — dramatically speeds up file includes
@ini_set('realpath_cache_size', '4096K');
@ini_set('realpath_cache_ttl', '600');

// Memory & execution
@ini_set('memory_limit', '512M');
@ini_set('default_socket_timeout', '15');

// OPcache tuning (applied at runtime where possible)
if (extension_loaded('opcache')) {
    @ini_set('opcache.enable', '1');
    @ini_set('opcache.memory_consumption', '256');
    @ini_set('opcache.max_accelerated_files', '10000');
    @ini_set('opcache.revalidate_freq', '60');
    @ini_set('opcache.fast_shutdown', '1');
}
