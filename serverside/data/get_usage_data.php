<?php
ob_start();
error_reporting(0);
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
ob_end_clean();

header('Content-Type: application/json');

if ($user_id_2 != 1 && $user_level_2 != 'superadmin') {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$tab = $_GET['tab'] ?? 'live';

// ── Auto-create user_connections if missing ───────────────────────────────────
$has_uc = $db->sql_numrows($db->sql_query("SHOW TABLES LIKE 'user_connections'")) > 0;
if (!$has_uc) {
    $db->sql_query("CREATE TABLE IF NOT EXISTS `user_connections` (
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
    $has_uc = true;
}

// ── Ensure user_connections has UNIQUE KEY (may be missing on pre-existing tables) ─
if ($has_uc) {
    $has_ukey = $db->sql_numrows($db->sql_query("SHOW INDEX FROM user_connections WHERE Key_name = 'uniq_usp'")) > 0;
    if (!$has_ukey) {
        // Remove duplicates keeping the latest row per user/server/protocol
        $db->sql_query("DELETE uc1 FROM user_connections uc1
            INNER JOIN user_connections uc2
            ON uc1.username = uc2.username
            AND uc1.server_id = uc2.server_id
            AND uc1.protocol = uc2.protocol
            AND uc1.id < uc2.id");
        $db->sql_query("ALTER TABLE user_connections ADD UNIQUE KEY uniq_usp (username(80), server_id, protocol)");
    }
}

// ── Auto-add protocol column to bandwidth_logs if missing ─────────────────────
$has_proto = $db->sql_numrows($db->sql_query("SHOW COLUMNS FROM bandwidth_logs LIKE 'protocol'")) > 0;
if (!$has_proto) {
    $db->sql_query("ALTER TABLE `bandwidth_logs` ADD COLUMN `protocol` VARCHAR(30) NOT NULL DEFAULT 'openvpn_tcp' AFTER `username`");
    $has_proto = true;
}
// ── Auto-add server_ip column to bandwidth_logs if missing ────────────────────
$has_srvip = $db->sql_numrows($db->sql_query("SHOW COLUMNS FROM bandwidth_logs LIKE 'server_ip'")) > 0;
if (!$has_srvip) {
    $db->sql_query("ALTER TABLE `bandwidth_logs` ADD COLUMN `server_ip` VARCHAR(45) NOT NULL DEFAULT '' AFTER `server`");
}

switch ($tab) {

    // ── Live connections ──────────────────────────────────────────────────────
    case 'live':
        $rows = [];
        if ($has_uc) {
            $q = $db->sql_query("
                SELECT uc.username, uc.protocol, uc.client_ip,
                       uc.bytes_up, uc.bytes_down, uc.last_seen, uc.status,
                       sl.server_name, sl.server_ip
                FROM user_connections uc
                LEFT JOIN server_list sl ON uc.server_id = sl.server_id
                WHERE uc.status = 'connected'
                ORDER BY uc.last_seen DESC
                LIMIT 500
            ");
            while ($r = $db->sql_fetchrow($q)) {
                $total = intval($r['bytes_up']) + intval($r['bytes_down']);
                $rows[] = [
                    $r['username'],
                    strtoupper(str_replace('_', ' ', $r['protocol'])),
                    ($r['server_name'] ?: $r['server_ip']) ?: '-',
                    $r['client_ip'] ?: '-',
                    convertToReadableSize(intval($r['bytes_up'])),
                    convertToReadableSize(intval($r['bytes_down'])),
                    $r['status'] === 'connected'
                        ? '<span class="badge badge-success">Connected</span>'
                        : '<span class="badge badge-secondary">Offline</span>',
                    $r['last_seen'],
                ];
            }
        }
        // ── Fallback: if user_connections is empty, show recent bandwidth_logs ──
        if (empty($rows)) {
            $fq = $db->sql_query("
                SELECT bl.username, bl.protocol, bl.server_ip,
                       bl.bytes_sent AS bytes_up, bl.bytes_received AS bytes_down,
                       bl.time AS last_seen,
                       COALESCE(sl.server_name, bl.server_ip) AS server_name
                FROM bandwidth_logs bl
                LEFT JOIN server_list sl ON bl.server_ip = sl.server_ip
                WHERE bl.time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                ORDER BY bl.time DESC
                LIMIT 500
            ");
            while ($r = $db->sql_fetchrow($fq)) {
                $rows[] = [
                    $r['username'],
                    strtoupper(str_replace('_', ' ', $r['protocol'] ?: 'openvpn_tcp')),
                    $r['server_name'] ?: ($r['server_ip'] ?: '-'),
                    '-',
                    convertToReadableSize(intval($r['bytes_up'])),
                    convertToReadableSize(intval($r['bytes_down'])),
                    '<span class="badge badge-secondary">Recent</span>',
                    $r['last_seen'],
                ];
            }
        }
        echo json_encode(['data' => $rows]);
        break;

    // ── Bandwidth usage per user per protocol ─────────────────────────────────
    case 'bandwidth':
        $rows = [];
        if ($has_proto) {
            $q = $db->sql_query("
                SELECT username, protocol,
                       SUM(bytes_sent)     AS bs,
                       SUM(bytes_received) AS br
                FROM bandwidth_logs
                GROUP BY username, protocol
                ORDER BY (SUM(bytes_sent)+SUM(bytes_received)) DESC
                LIMIT 1000
            ");
        } else {
            $q = $db->sql_query("
                SELECT username, 'openvpn_tcp' AS protocol,
                       SUM(bytes_sent)     AS bs,
                       SUM(bytes_received) AS br
                FROM bandwidth_logs
                GROUP BY username
                ORDER BY (SUM(bytes_sent)+SUM(bytes_received)) DESC
                LIMIT 1000
            ");
        }
        while ($r = $db->sql_fetchrow($q)) {
            $bs = intval($r['bs']);
            $br = intval($r['br']);
            $rows[] = [
                $r['username'],
                strtoupper(str_replace('_', ' ', $r['protocol'])),
                convertToReadableSize($bs + $br),
                convertToReadableSize($bs),
                convertToReadableSize($br),
            ];
        }
        echo json_encode(['data' => $rows]);
        break;

    // ── Protocol summary totals ────────────────────────────────────────────────
    case 'summary':
        $summary = [];
        if ($has_proto) {
            $q = $db->sql_query("
                SELECT protocol,
                       COUNT(DISTINCT username) AS users,
                       SUM(bytes_sent+bytes_received) AS total
                FROM bandwidth_logs
                GROUP BY protocol
                ORDER BY total DESC
            ");
        } else {
            $q = $db->sql_query("
                SELECT 'openvpn_tcp' AS protocol,
                       COUNT(DISTINCT username) AS users,
                       SUM(bytes_sent+bytes_received) AS total
                FROM bandwidth_logs
            ");
        }
        while ($r = $db->sql_fetchrow($q)) {
            $summary[] = [
                'protocol' => strtoupper(str_replace('_', ' ', $r['protocol'])),
                'users'    => intval($r['users']),
                'total'    => convertToReadableSize(intval($r['total'])),
                'bytes'    => intval($r['total']),
            ];
        }

        // Live count per protocol
        $live_by_proto = [];
        if ($has_uc) {
            $lq = $db->sql_query("
                SELECT protocol, COUNT(*) AS cnt
                FROM user_connections
                WHERE status = 'connected'
                GROUP BY protocol
            ");
            while ($lr = $db->sql_fetchrow($lq)) {
                $live_by_proto[strtoupper(str_replace('_', ' ', $lr['protocol']))] = intval($lr['cnt']);
            }
        }

        echo json_encode(['summary' => $summary, 'live' => $live_by_proto]);
        break;

    // ── Per-server bandwidth breakdown ────────────────────────────────────────
    case 'server':
        // Normalise country code (2-letter uppercase, or empty)
        $codeToFlag = function($code) {
            $code = strtoupper(trim($code ?? ''));
            return (strlen($code) === 2) ? $code : '';
        };
        // Helper: proto slug → display label
        $protoLabel = [
            'aio'         => 'All-in-One',
            'openvpn'     => 'OpenVPN',
            'xray'        => 'Xray',
            'ssh'         => 'SSH',
            'openconnect' => 'OpenConnect',
            'hysteria'    => 'Hysteria',
            'socksip'     => 'SocksIP',
            'psiphon'     => 'Psiphon',
        ];

        $rows = [];

        // Pre-fetch live connection count per server_id
        $live_map = [];
        if ($has_uc) {
            $lq = $db->sql_query("
                SELECT server_id, COUNT(*) AS cnt
                FROM user_connections
                WHERE status = 'connected'
                GROUP BY server_id
            ");
            while ($lr = $db->sql_fetchrow($lq)) {
                if (is_array($lr)) $live_map[intval($lr['server_id'])] = intval($lr['cnt']);
            }
        }

        // Always query from server_list so every server shows up
        $has_si = $db->sql_numrows($db->sql_query("SHOW COLUMNS FROM bandwidth_logs LIKE 'server_ip'")) > 0;
        if ($has_si) {
            $q = $db->sql_query("
                SELECT sl.server_id,
                       COALESCE(sl.server_name, sl.server_ip) AS sname,
                       sl.server_ip,
                       COALESCE(sl.flag,  '') AS flag,
                       COALESCE(sl.proto, '') AS proto,
                       sl.status,
                       COUNT(DISTINCT bl.username)            AS user_count,
                       COALESCE(SUM(bl.bytes_sent),     0)   AS bs,
                       COALESCE(SUM(bl.bytes_received), 0)   AS br
                FROM server_list sl
                LEFT JOIN bandwidth_logs bl ON bl.server_ip = sl.server_ip
                GROUP BY sl.server_id, sl.server_name, sl.server_ip, sl.flag, sl.proto, sl.status
                ORDER BY (COALESCE(SUM(bl.bytes_sent),0)+COALESCE(SUM(bl.bytes_received),0)) DESC
            ");
        } else {
            // bandwidth_logs has no server_ip column — show server list without bandwidth
            $q = $db->sql_query("
                SELECT server_id,
                       COALESCE(server_name, server_ip) AS sname,
                       server_ip,
                       COALESCE(flag,  '') AS flag,
                       COALESCE(proto, '') AS proto,
                       status,
                       0 AS user_count,
                       0 AS bs,
                       0 AS br
                FROM server_list
                ORDER BY server_id
            ");
        }

        while ($r = $db->sql_fetchrow($q)) {
            if (!is_array($r)) continue;
            $bs    = intval($r['bs']);
            $br    = intval($r['br']);
            $flag  = $codeToFlag($r['flag']);
            $proto = $protoLabel[strtolower($r['proto'])] ?? strtoupper($r['proto']);
            $live  = $live_map[intval($r['server_id'])] ?? 0;
            $rows[] = [
                $flag,                              // [0] country flag code
                $r['sname'],                        // [1] server name
                $r['server_ip'],                    // [2] IP
                $proto,                             // [3] protocol label
                $live,                              // [4] live connections now
                intval($r['user_count']),           // [5] unique users (bandwidth history)
                convertToReadableSize($bs + $br),   // [6] total
                convertToReadableSize($bs),         // [7] upload
                convertToReadableSize($br),         // [8] download
                intval($r['status']) === 1 ? 'online' : 'offline', // [9] status
            ];
        }
        echo json_encode(['data' => $rows]);
        break;
}
