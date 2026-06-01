<?php
/**
 * VPN Usage Reporter — Panel API Endpoint
 * Called by /usr/local/bin/vpn-reporter.sh on every VPS every 2 minutes
 *
 * POST /api/usage/report.php
 * Authorization: Bearer <server_api_key>
 * Body: JSON { server_ip, timestamp, connections: [{username, protocol, bytes_up, bytes_down, client_ip, status}] }
 *
 * Response: { success, commands: [{username, limit_kbps}] }
 */

error_reporting(0);
ini_set('display_errors', '0');
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

set_exception_handler(function($e) {
    while (ob_get_level()) ob_end_clean();
    http_response_code(500);
    echo json_encode(['error' => 'exception', 'message' => $e->getMessage(), 'file' => basename($e->getFile()), 'line' => $e->getLine()]);
    exit;
});
register_shutdown_function(function() {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        while (ob_get_level()) ob_end_clean();
        http_response_code(500);
        echo json_encode(['error' => 'fatal', 'message' => $err['message'], 'file' => basename($err['file']), 'line' => $err['line']]);
    }
});

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

ob_start();
require_once dirname(__DIR__, 2) . '/includes/api_bootstrap.php';
ob_end_clean();

// ── Auth ──────────────────────────────────────────────────────────────────────
$headers   = getallheaders();
$auth      = $headers['Authorization'] ?? $headers['authorization'] ?? '';
$api_key   = '';
if (preg_match('/Bearer\s+(.+)$/i', $auth, $m)) $api_key = trim($m[1]);

if (empty($api_key)) {
    echo json_encode(['error' => 'No API key']); exit;
}

$srv_q = $db->sql_query("SELECT s.server_id, s.server_ip
    FROM server_list s
    JOIN server_api_keys a ON s.server_id = a.server_id
    WHERE a.api_key = '" . $db->SanitizeForSQL($api_key) . "'
    AND a.is_active = 1 LIMIT 1");

if (!$srv_q || $db->sql_numrows($srv_q) === 0) {
    echo json_encode(['error' => 'Invalid API key']); exit;
}
$server      = $db->sql_fetchrow($srv_q);
$server_id   = (int)$server['server_id'];
$server_ip   = $server['server_ip'];
$db->sql_query("UPDATE server_api_keys SET last_used = NOW() WHERE api_key = '" . $db->SanitizeForSQL($api_key) . "' LIMIT 1");

// ── Parse input ───────────────────────────────────────────────────────────────
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    echo json_encode(['error' => 'Invalid JSON']); exit;
}

$connections = $input['connections'] ?? [];

// Valid protocol whitelist
$valid_protocols = [
    'openvpn_tcp','openvpn_udp',
    'ssh_ws','ssh_ssl','ssh_http','ssh_slowdns',
    'xray_vmess','xray_vless','xray_trojan','xray_ss',
    'openconnect_ws','openconnect_ssl','openconnect_http',
    'hysteria',
];

// ── Ensure schema exists (auto-migration) ─────────────────────────────────────
$rc = $db->sql_query("SHOW COLUMNS FROM `bandwidth_logs` LIKE 'protocol'");
if ($rc && $db->sql_numrows($rc) === 0) {
    $db->sql_query("ALTER TABLE `bandwidth_logs` ADD COLUMN `protocol` VARCHAR(30) NOT NULL DEFAULT 'openvpn_tcp' AFTER `username`");
}
$rt = $db->sql_query("SHOW TABLES LIKE 'user_connections'");
if ($rt && $db->sql_numrows($rt) === 0) {
    $db->sql_query("CREATE TABLE `user_connections` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `username`   VARCHAR(100) NOT NULL DEFAULT '',
        `server_id`  INT NOT NULL DEFAULT 0,
        `protocol`   VARCHAR(30)  NOT NULL DEFAULT '',
        `client_ip`  VARCHAR(45)  NOT NULL DEFAULT '',
        `bytes_up`   BIGINT NOT NULL DEFAULT 0,
        `bytes_down` BIGINT NOT NULL DEFAULT 0,
        `status`     ENUM('connected','disconnected') NOT NULL DEFAULT 'connected',
        `last_seen`  DATETIME NOT NULL,
        INDEX `idx_username` (`username`),
        INDEX `idx_server`   (`server_id`),
        UNIQUE KEY `uniq_usp` (`username`(80), `server_id`, `protocol`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

// ── Read global bandwidth enforcement settings from site_options ────────────
$_opts = $db->sql_fetchrow($db->sql_query(
    "SELECT bandwidth_limit, xray_limit FROM site_options WHERE id=1 LIMIT 1"));
$_global_bw_limit = intval($_opts['bandwidth_limit'] ?? 0); // bytes; 0 = no global cap
$_xray_enforced   = (($_opts['xray_limit'] ?? 'disabled') === 'enabled');
$_bw_exceeded     = []; // username => 1 for users who crossed the cap this batch

// ── Process each connection report ───────────────────────────────────────────
$_connected_users = []; // track usernames that are currently connected
foreach ($connections as $conn) {
    $username  = $db->SanitizeForSQL(trim($conn['username'] ?? ''));
    $protocol  = $db->SanitizeForSQL(trim($conn['protocol'] ?? 'openvpn_tcp'));
    $bytes_up  = (int)($conn['bytes_up']   ?? 0);
    $bytes_dn  = (int)($conn['bytes_down'] ?? 0);
    $client_ip = $db->SanitizeForSQL(trim($conn['client_ip'] ?? ''));
    $status    = ($conn['status'] ?? 'connected') === 'connected' ? 'connected' : 'disconnected';

    if (empty($username) || !in_array($protocol, $valid_protocols)) continue;
    if ($bytes_up < 0) $bytes_up = 0;
    if ($bytes_dn < 0) $bytes_dn = 0;
    if ($status === 'connected') $_connected_users[$username] = 1;

    // ── Upsert user_connections (live status) ──────────────────────────────
    $db->sql_query("INSERT INTO `user_connections`
        (username, server_id, protocol, client_ip, bytes_up, bytes_down, status, last_seen)
        VALUES ('$username', $server_id, '$protocol', '$client_ip', $bytes_up, $bytes_dn, '$status', NOW())
        ON DUPLICATE KEY UPDATE
            client_ip   = VALUES(client_ip),
            bytes_up    = bytes_up + VALUES(bytes_up),
            bytes_down  = bytes_down + VALUES(bytes_down),
            status      = VALUES(status),
            last_seen   = NOW()");

    if ($bytes_up + $bytes_dn > 0) {
        // ── Log to bandwidth_logs ──────────────────────────────────────────
        $db->sql_query("INSERT INTO `bandwidth_logs`
            (server, server_ip, protocol, username, ipaddress, bytes_sent, bytes_received, bandwidth, time, time_in)
            VALUES ('', '$server_ip', '$protocol', '$username', '$client_ip', $bytes_up, $bytes_dn,
                    " . ($bytes_up + $bytes_dn) . ", NOW(), NOW())");

        // ── Accumulate to users table ──────────────────────────────────────
        $db->sql_query("UPDATE `users` SET
            bytes_sent     = bytes_sent + $bytes_up,
            bytes_received = bytes_received + $bytes_dn,
            bandwidth      = bandwidth + " . ($bytes_up + $bytes_dn) . "
            WHERE user_name = '$username' LIMIT 1");
    }

    // ── Check per-user global bandwidth cap ────────────────────────────────
    if ($_global_bw_limit > 0 && !isset($_bw_exceeded[$username])) {
        $is_xray   = (strpos($protocol, 'xray_') === 0);
        $do_check  = !$is_xray || $_xray_enforced;
        if ($do_check) {
            $ubw = $db->sql_fetchrow($db->sql_query(
                "SELECT bytes_sent, bytes_received FROM users WHERE user_name='$username' LIMIT 1"));
            if ($ubw) {
                $used = intval($ubw['bytes_sent']) + intval($ubw['bytes_received']);
                if ($used >= $_global_bw_limit) {
                    $_bw_exceeded[$username] = 1;
                    $db->sql_query(
                        "UPDATE users SET is_active=0 WHERE user_name='$username' LIMIT 1");
                }
            }
        }
    }

    // Mark disconnected users offline in live table (no bandwidth update)
    if ($status === 'disconnected') {
        $db->sql_query("UPDATE `user_connections`
            SET status = 'disconnected', last_seen = NOW()
            WHERE username = '$username' AND server_id = $server_id AND protocol = '$protocol'");
    }
}

// ── Sync users.is_connected based on this server's report ──────────────────
if (!empty($_connected_users)) {
    $in_list = implode(',', array_map(function($u) use ($db) { return "'" . $db->SanitizeForSQL($u) . "'"; }, array_keys($_connected_users)));
    // Mark currently connected users as online
    $db->sql_query("UPDATE users SET is_connected=1, is_connected_xray=1 WHERE user_name IN ($in_list)");
    // Mark users on this server who are NOT in current report as offline
    $prev_q = $db->sql_query("SELECT DISTINCT username FROM user_connections WHERE server_id=$server_id AND status='connected'");
    $to_offline = [];
    if ($prev_q) {
        while ($pr = $db->sql_fetchrow($prev_q)) {
            if (!isset($_connected_users[$pr['username']])) {
                $to_offline[] = "'" . $db->SanitizeForSQL($pr['username']) . "'";
            }
        }
    }
    if (!empty($to_offline)) {
        $off_list = implode(',', $to_offline);
        $db->sql_query("UPDATE users SET is_connected=0, is_connected_xray=0 WHERE user_name IN ($off_list)");
        $db->sql_query("UPDATE user_connections SET status='disconnected', last_seen=NOW() WHERE server_id=$server_id AND username IN ($off_list)");
    }
} else {
    // Empty report = all users on this server are now offline
    $prev_q = $db->sql_query("SELECT DISTINCT username FROM user_connections WHERE server_id=$server_id AND status='connected'");
    $to_offline = [];
    if ($prev_q) { while ($pr = $db->sql_fetchrow($prev_q)) { $to_offline[] = "'" . $db->SanitizeForSQL($pr['username']) . "'"; } }
    if (!empty($to_offline)) {
        $off_list = implode(',', $to_offline);
        $db->sql_query("UPDATE users SET is_connected=0, is_connected_xray=0 WHERE user_name IN ($off_list)");
        $db->sql_query("UPDATE user_connections SET status='disconnected', last_seen=NOW() WHERE server_id=$server_id AND username IN ($off_list)");
    }
}

// ── Update server online count ────────────────────────────────────────────────
$online_count = $db->sql_fetchrow($db->sql_query(
    "SELECT COUNT(*) AS cnt FROM user_connections
     WHERE server_id = $server_id AND status = 'connected'
     AND last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)"
));
$db->sql_query("UPDATE server_list SET online = " . (int)($online_count['cnt'] ?? 0) . ",
    last_sync = NOW(), status = 1 WHERE server_id = $server_id");

// ── Build speed-limit commands (keyed by username to allow override) ─────────
$commands_map = [];
$rs = $db->sql_query("SHOW COLUMNS FROM `users` LIKE 'speed_limit'");
if ($rs && $db->sql_numrows($rs) > 0) {
    $speed_q = $db->sql_query("
        SELECT u.user_name, u.speed_limit
        FROM users u
        INNER JOIN user_connections uc ON u.user_name = uc.username
        WHERE uc.server_id = $server_id
          AND uc.status = 'connected'
          AND u.speed_limit_pending = 1
    ");
    if ($speed_q) {
        while ($sr = $db->sql_fetchrow($speed_q)) {
            $commands_map[$sr['user_name']] = [
                'username'   => $sr['user_name'],
                'limit_kbps' => (int)$sr['speed_limit'],
            ];
            $db->sql_query("UPDATE users SET speed_limit_pending = 0
                WHERE user_name = '" . $db->SanitizeForSQL($sr['user_name']) . "' LIMIT 1");
        }
    }
}

// ── Bandwidth-exceeded users override with limit=1 (near-block) ──────────────
foreach ($_bw_exceeded as $bw_user => $_) {
    $commands_map[$bw_user] = [
        'username'   => $bw_user,
        'limit_kbps' => 1,   // 1 kbps = effectively blocked
        'reason'     => 'bandwidth_exceeded',
    ];
}

echo json_encode(
    ['success' => true, 'commands' => array_values($commands_map)],
    JSON_UNESCAPED_SLASHES
);
