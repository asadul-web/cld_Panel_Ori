<?php
/**
 * VPN Status Sync — Panel API Endpoint
 * Called by vpn-reporter.sh every 2 minutes
 * POST /api/usage/sync_status.php
 * Authorization: Bearer <server_api_key>
 * Body: JSON { server_ip, connected_ips: ["1.2.3.4", ...], bandwidth: {up: N, down: N} }
 */
error_reporting(0);
ini_set('display_errors', '0');
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

ob_start();
require_once dirname(__DIR__, 2) . '/includes/api_bootstrap.php';
ob_end_clean();

// ── Auth ──────────────────────────────────────────────────────────────────────
$headers = getallheaders();
$auth    = $headers['Authorization'] ?? $headers['authorization'] ?? '';
$api_key = '';
if (preg_match('/Bearer\s+(.+)$/i', $auth, $m)) $api_key = trim($m[1]);

if (empty($api_key)) { echo json_encode(['error' => 'No API key']); exit; }

$srv_q = $db->sql_query("SELECT s.server_id, s.server_ip
    FROM server_list s
    JOIN server_api_keys a ON s.server_id = a.server_id
    WHERE a.api_key = '" . $db->SanitizeForSQL($api_key) . "'
    AND a.is_active = 1 LIMIT 1");

if (!$srv_q || $db->sql_numrows($srv_q) === 0) {
    echo json_encode(['error' => 'Invalid API key']); exit;
}
$server    = $db->sql_fetchrow($srv_q);
$server_id = (int)$server['server_id'];
$server_ip = $server['server_ip'];
$db->sql_query("UPDATE server_api_keys SET last_used = NOW() WHERE api_key = '" . $db->SanitizeForSQL($api_key) . "' LIMIT 1");

// ── Parse input ───────────────────────────────────────────────────────────────
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) { echo json_encode(['error' => 'Invalid JSON']); exit; }

$connected_ips = array_filter((array)($input['connected_ips'] ?? []), function($ip) {
    return filter_var($ip, FILTER_VALIDATE_IP) !== false;
});
$bw_up   = (int)($input['bandwidth']['up']   ?? 0);
$bw_down = (int)($input['bandwidth']['down'] ?? 0);

// ── Match connected IPs to panel users via active_address ─────────────────────
$online_users  = [];
$offline_users = [];

if (!empty($connected_ips)) {
    $ip_list = implode(',', array_map(function($ip) use ($db) {
        return "'" . $db->SanitizeForSQL($ip) . "'";
    }, $connected_ips));

    // Mark users whose IP is in connected list as ONLINE
    $db->sql_query("UPDATE users SET is_connected=1, is_connected_xray=1, active_date=NOW()
        WHERE active_address IN ($ip_list) AND active_address != ''");

    // Collect their usernames for response
    $oq = $db->sql_query("SELECT user_name FROM users WHERE active_address IN ($ip_list) AND active_address != ''");
    if ($oq) { while ($r = $db->sql_fetchrow($oq)) $online_users[] = $r['user_name']; }

    // Mark users whose active_address is set but NOT in connected list as OFFLINE
    // (Never touch users with empty active_address — they're handled by the inactivity timeout)
    $db->sql_query("UPDATE users SET is_connected=0, is_connected_xray=0, active_address=''
        WHERE is_connected=1 AND active_address != '' AND active_address NOT IN ($ip_list)");
} else {
    // Empty IP list — only mark offline users who HAVE an active_address set
    // (users without active_address are handled by the 30-min inactivity timeout)
    $oq = $db->sql_query("SELECT user_name FROM users WHERE is_connected=1 AND active_address != ''");
    if ($oq) { while ($r = $db->sql_fetchrow($oq)) $offline_users[] = $r['user_name']; }
    if (!empty($offline_users)) {
        $db->sql_query("UPDATE users SET is_connected=0, is_connected_xray=0, active_address='' WHERE is_connected=1 AND active_address != ''");
    }
}

// ── Update server status & online count ──────────────────────────────────────
$cnt = count($online_users) ?: count($connected_ips);
$db->sql_query("UPDATE server_list SET online=$cnt, last_sync=NOW(), status=1 WHERE server_id=$server_id");

echo json_encode([
    'success'       => true,
    'online_users'  => count($online_users),
    'offline_users' => count($offline_users),
    'server_id'     => $server_id,
]);
