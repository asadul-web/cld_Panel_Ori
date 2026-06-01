<?php
/**
 * notify_install.php — Called by VPS when VPN install completes.
 * Marks the server as ACTIVE without requiring the agent to be running.
 */
error_reporting(0);
ini_set('display_errors', '0');
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once dirname(__DIR__) . '/includes/api_bootstrap.php';

$api_key = trim($_POST['api_key'] ?? $_GET['api_key'] ?? '');
$status  = trim($_POST['status']  ?? 'completed');

if (empty($api_key)) {
    echo json_encode(['error' => 'api_key required']);
    exit;
}

$safe_key = $db->SanitizeForSQL($api_key);
$sq = $db->sql_query("SELECT s.server_id FROM server_list s
    JOIN server_api_keys a ON s.server_id = a.server_id
    WHERE a.api_key = '$safe_key' AND a.is_active = 1 LIMIT 1");

if (!$sq || $db->sql_numrows($sq) === 0) {
    echo json_encode(['error' => 'Invalid API key']);
    exit;
}

$row       = $db->sql_fetchrow($sq);
$server_id = intval($row['server_id']);

// Mark server ACTIVE + installation complete
$db->sql_query("UPDATE server_list SET status = 1, installation_status = 'completed' WHERE server_id = $server_id");

// Upsert agent status record so the panel shows agent as online
$chk = $db->sql_query("SELECT id FROM server_agent_status WHERE server_id = $server_id");
if ($chk && $db->sql_numrows($chk) > 0) {
    $db->sql_query("UPDATE server_agent_status SET status='online', last_heartbeat=NOW(), updated_at=NOW() WHERE server_id=$server_id");
} else {
    $db->sql_query("INSERT INTO server_agent_status (server_id, agent_version, last_heartbeat, status, updated_at) VALUES ($server_id,'2.0',NOW(),'online',NOW())");
}

error_log("notify_install.php: server_id=$server_id marked ACTIVE via API key");

echo json_encode(['success' => true, 'server_id' => $server_id, 'status' => 'active']);
