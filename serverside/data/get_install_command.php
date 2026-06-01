<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
$values = [];
if ($user_id_2 != 1 && $user_level_2 != 'superadmin') {
    echo json_encode(['response' => 2, 'msg' => 'Permission denied']);
    exit;
}

$server_id = intval($_GET['server_id'] ?? 0);
if (!$server_id) {
    echo json_encode(['response' => 2, 'msg' => 'Invalid server ID']);
    exit;
}

// Get server + API key in one query
$q = $db->sql_query("SELECT s.server_id, s.server_name, s.server_ip, s.install_command, a.api_key
    FROM server_list s
    LEFT JOIN server_api_keys a ON s.server_id = a.server_id AND a.is_active = 1
    WHERE s.server_id = $server_id
    LIMIT 1");
$row = $db->sql_fetchrow($q);

if (!$row) {
    echo json_encode(['response' => 2, 'msg' => 'Server not found']);
    exit;
}

// Always reconstruct from API key — stored command may have corrupted CR chars
$urlRow = $db->sql_fetchrow($db->sql_query("SELECT panel_api_url FROM site_options WHERE id=1"));
$fallbackUrl = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$panelUrl = rtrim($urlRow['panel_api_url'] ?? $fallbackUrl, '/');
$apiKey = $row['api_key'] ?? '';
if (!empty($apiKey)) {
    $cmd = "wget -O /tmp/agent_install.sh {$panelUrl}/agent/install.sh && sed -i 's/\\r\$//g' /tmp/agent_install.sh && bash /tmp/agent_install.sh --panel-url={$panelUrl} --api-key={$apiKey}";
} else {
    $cmd = 'API key not found. Please delete this server and re-add it.';
}

echo json_encode([
    'response' => 1,
    'server_name' => $row['server_name'],
    'server_ip' => $row['server_ip'],
    'cmd' => $cmd
]);
