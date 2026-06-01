<?php
// Set per-user speed limit (kbps) — called from user info modal
error_reporting(0);
require_once '../../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

header('Content-Type: application/json');
$values = [];

$uid        = intval($_POST['uid'] ?? 0);
$limit_kbps = intval($_POST['speed_limit'] ?? 0);

if (!$uid) {
    echo json_encode(['response' => 0, 'msg' => 'Invalid user ID']); exit;
}

// Ensure column exists
$rc = $db->sql_query("SHOW COLUMNS FROM users LIKE 'speed_limit'");
if ($db->sql_numrows($rc) === 0) {
    $db->sql_query("ALTER TABLE users ADD COLUMN speed_limit INT NOT NULL DEFAULT 0 AFTER bandwidth_vip");
    $db->sql_query("ALTER TABLE users ADD COLUMN speed_limit_pending TINYINT(1) NOT NULL DEFAULT 0 AFTER speed_limit");
}

$db->sql_query("UPDATE users SET speed_limit = $limit_kbps, speed_limit_pending = 1 WHERE user_id = $uid LIMIT 1");

if ($limit_kbps > 0) {
    $msg = "Speed limit set to {$limit_kbps} kbps. Will apply on next reporter check-in (≤2 min).";
} else {
    $msg = "Speed limit removed. Will clear on next reporter check-in (≤2 min).";
}

echo json_encode(['response' => 1, 'msg' => $msg]);
