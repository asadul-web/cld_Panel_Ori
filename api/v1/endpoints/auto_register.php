<?php
/**
 * Auto-register endpoint - returns API key for a VPS by IP
 * Usage: auto_register.php?ip=VPS_IP
 */
header('Content-Type: application/json');
error_reporting(0);

// Use lightweight bootstrap
ob_start();
require_once dirname(__DIR__, 3) . '/includes/api_bootstrap.php';
ob_end_clean();

$vps_ip = $_GET['ip'] ?? '';
if (empty($vps_ip)) {
    echo json_encode(['error' => 'IP parameter required'], JSON_UNESCAPED_SLASHES);
    exit;
}

// Find server by IP
$server_query = $db->sql_query("SELECT server_id FROM server_list WHERE server_ip = '".$db->SanitizeForSQL($vps_ip)."' LIMIT 1");

if (!$server_query || $db->sql_numrows($server_query) === 0) {
    echo json_encode(['error' => 'Server not found in panel', 'ip' => $vps_ip], JSON_UNESCAPED_SLASHES);
    exit;
}

$server = $db->sql_fetchrow($server_query);
$server_id = $server['server_id'];

// Get API key for this server
$key_query = $db->sql_query("SELECT api_key FROM server_api_keys WHERE server_id = $server_id AND is_active = 1 AND key_type = 'server' LIMIT 1");

if (!$key_query || $db->sql_numrows($key_query) === 0) {
    echo json_encode(['error' => 'No API key found for server', 'server_id' => $server_id], JSON_UNESCAPED_SLASHES);
    exit;
}

$key = $db->sql_fetchrow($key_query);

echo json_encode([
    'success' => true,
    'server_id' => $server_id,
    'api_key' => $key['api_key'],
    'panel_url' => ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
], JSON_UNESCAPED_SLASHES);
