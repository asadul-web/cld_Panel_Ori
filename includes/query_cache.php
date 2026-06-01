<?php
// Query result cache wrapper - add to includes/
class QueryCache {
    private static $cache = [];
    private static $ttl = 300; // 5 minutes
    
    public static function get($key) {
        if (isset(self::$cache[$key])) {
            if (time() - self::$cache[$key]['time'] < self::$ttl) {
                return self::$cache[$key]['data'];
            }
            unset(self::$cache[$key]);
        }
        return null;
    }
    
    public static function set($key, $data) {
        self::$cache[$key] = ['data' => $data, 'time' => time()];
    }
    
    public static function clear($key = null) {
        if ($key) {
            unset(self::$cache[$key]);
        } else {
            self::$cache = [];
        }
    }
}
