<?php
/**
 * API Keys Configuration
 * Multiple Authentication Methods for Enhanced Security
 * 
 * SECURITY BEST PRACTICES:
 * 1. Each key has specific permissions
 * 2. Use different keys for different operations
 * 3. Rotate keys regularly
 * 4. Monitor key usage in logs
 * 5. Revoke compromised keys immediately
 */

// DO NOT commit this file to version control
// Add to .gitignore: includes/api_keys_config.php

/**
 * API Key Definitions
 * Each key has specific access levels and purposes
 */
define('API_KEYS', [
    // Primary Admin Key - Full Access
    'a4f8c2e1b7d3f9a6c5e2b8d4f1a7c3e9' => [
        'name' => 'Primary Admin Key',
        'permissions' => ['read', 'write', 'sync', 'delete', 'admin'],
        'description' => 'Full administrative access to all operations',
        'created' => '2024-11-24',
        'expires' => null,
    ],
    
    // Sync Key - User Synchronization
    'b3d7e1f4a9c2e8b5d1f6a3c7e4b9d2f8' => [
        'name' => 'User Sync Key',
        'permissions' => ['read', 'sync'],
        'description' => 'User synchronization between panel and VPN servers',
        'created' => '2024-11-24',
        'expires' => null,
    ],
    
    // Read-Only Key - Query Operations
    'c9e3f7b1d4a8e2c6b9f3d7a1e5c8b4f2' => [
        'name' => 'Read-Only Key',
        'permissions' => ['read'],
        'description' => 'Read-only access for monitoring and statistics',
        'created' => '2024-11-24',
        'expires' => null,
    ],
    
    // Write Key - User Management
    'd2f6a4c8e1b5f9d3a7c1e4b8f2d6a9c3' => [
        'name' => 'Write Operations Key',
        'permissions' => ['read', 'write'],
        'description' => 'Activate, deactivate, and delete users',
        'created' => '2024-11-24',
        'expires' => null,
    ],
]);

/**
 * Validate API Key
 * @param string $key The API key to validate
 * @param string $required_permission The permission required (read, write, sync, delete, admin)
 * @return bool True if valid and has permission
 */
function validate_api_key($key, $required_permission = 'read') {
    $keys = API_KEYS;
    
    // Check if key exists
    if (!isset($keys[$key])) {
        return false;
    }
    
    $key_config = $keys[$key];
    
    // Check if key has expired
    if ($key_config['expires'] !== null) {
        $expiry = strtotime($key_config['expires']);
        if (time() > $expiry) {
            return false;
        }
    }
    
    // Check if key has required permission
    if (!in_array($required_permission, $key_config['permissions'])) {
        return false;
    }
    
    return true;
}

/**
 * Get API Key Info
 * @param string $key The API key
 * @return array|null Key configuration or null if not found
 */
function get_api_key_info($key) {
    $keys = API_KEYS;
    return $keys[$key] ?? null;
}

/**
 * Log API Key Usage
 * @param string $key The API key used
 * @param string $endpoint The endpoint accessed
 * @param string $ip Client IP address
 */
function log_api_key_usage($key, $endpoint, $ip) {
    $log_file = __DIR__ . '/../logs/api_key_usage.log';
    $log_dir = dirname($log_file);
    
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $key_info = get_api_key_info($key);
    $key_name = $key_info ? $key_info['name'] : 'Unknown';
    
    $log_entry = sprintf(
        "[%s] Key: %s (%s) | Endpoint: %s | IP: %s\n",
        date('Y-m-d H:i:s'),
        substr($key, 0, 10) . '...',
        $key_name,
        $endpoint,
        $ip
    );
    
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

/**
 * Generate New API Key
 * @param string $prefix Key prefix (default: vpn_)
 * @return string New random API key
 */
function generate_api_key($prefix = 'vpn_') {
    return $prefix . bin2hex(random_bytes(16));
}

/**
 * Revoke API Key
 * This is a placeholder - implement database storage for dynamic key management
 */
function revoke_api_key($key) {
    // TODO: Implement database-based key revocation
    // For now, remove from API_KEYS constant manually
    return false;
}
