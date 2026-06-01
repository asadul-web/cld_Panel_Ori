<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
header('Content-Type: application/json');

$server_id = intval($_GET['server_id'] ?? 0);
if (!$server_id) {
    echo json_encode(['connected' => false]);
    exit;
}

// Check if agent has sent a heartbeat (server_agent_status has a recent entry)
$q = $db->sql_query("SELECT last_heartbeat FROM server_agent_status WHERE server_id = $server_id LIMIT 1");
if ($q && $db->sql_numrows($q) > 0) {
    $row = $db->sql_fetchrow($q);
    // Connected if heartbeat within the last 2 minutes
    $last = strtotime($row['last_heartbeat']);
    if ($last && (time() - $last) < 120) {
        echo json_encode(['connected' => true]);
        exit;
    }
}

// Fallback: check if server status was set to active (status=1) by the heartbeat handler
$sq = $db->sql_query("SELECT status FROM server_list WHERE server_id = $server_id LIMIT 1");
if ($sq && $db->sql_numrows($sq) > 0) {
    $srow = $db->sql_fetchrow($sq);
    if (intval($srow['status']) === 1) {
        echo json_encode(['connected' => true]);
        exit;
    }
}

echo json_encode(['connected' => false]);
