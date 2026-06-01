<?php
/**
 * Returns all Xray clients JSON for a given server (for /usr/local/etc/xray/config.json)
 * Usage on VPN server:
 *   curl -s "http://ruzain.com/get_xray_clients.php?ip=SERVER_IP&key=API_KEY"
 */
require_once 'includes/api_bootstrap.php';
header('Content-Type: application/json');

$server_ip = $_GET['ip']  ?? '';
$api_key   = $_GET['key'] ?? '';

// Validate API key
if (empty($server_ip) || empty($api_key)) {
    echo json_encode(['error' => 'ip and key required']); exit;
}
$srv = $db->sql_fetchrow($db->sql_query(
    "SELECT s.server_id FROM server_list s
     JOIN server_api_keys a ON s.server_id=a.server_id
     WHERE s.server_ip='" . $db->SanitizeForSQL($server_ip) . "'
     AND a.api_key='" . $db->SanitizeForSQL($api_key) . "'
     AND a.is_active=1 LIMIT 1"));
if (!$srv) { echo json_encode(['error' => 'Invalid key']); exit; }

// Return all users with their unique Xray UUID
$clients = [];
$q = $db->sql_query("SELECT user_name, xray_uuid FROM users WHERE xray_uuid!='' AND is_freeze=0 AND duration>0 ORDER BY user_id");
while ($r = $db->sql_fetchrow($q)) {
    $clients[] = [
        'id'    => $r['xray_uuid'],
        'email' => $r['user_name'],
        'level' => 0,
    ];
}
echo json_encode(['clients' => $clients, 'count' => count($clients)]);
