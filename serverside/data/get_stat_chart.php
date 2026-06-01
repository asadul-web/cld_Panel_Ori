<?php
ob_start();
error_reporting(0);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
if(!($user_id_2 == 1 || in_array($user_level_2, ['superadmin','administrator','developer','reseller']))){
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['response' => 0]);
    exit;
}

$period = isset($_GET['period']) ? trim($_GET['period']) : 'month';

// Build date condition based on period
switch ($period) {
    case 'week':
        $date_cond = "AND YEARWEEK(regdate, 1) = YEARWEEK(NOW(), 1)";
        break;
    case 'all':
        $date_cond = "";
        break;
    case 'month':
    default:
        $date_cond = "AND MONTH(regdate) = MONTH(NOW()) AND YEAR(regdate) = YEAR(NOW())";
        break;
}

// Build upline condition
if ($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer') {
    $upline_cond = "";
} else {
    $upline_cond = "AND user_id != '$user_id_2' AND upline = '$user_id_2'";
}

$q_normal = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='normal' $upline_cond $date_cond");
$r_normal  = $db->sql_fetchrow($q_normal);
$normal    = (int)($r_normal['total'] ?? 0);

$q_bulk  = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='bulk' $upline_cond $date_cond");
$r_bulk  = $db->sql_fetchrow($q_bulk);
$bulk    = (int)($r_bulk['total'] ?? 0);

$q_trial = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='trial' $upline_cond $date_cond");
$r_trial = $db->sql_fetchrow($q_trial);
$trial   = (int)($r_trial['total'] ?? 0);

ob_clean();
header('Content-Type: application/json');
echo json_encode([
    'response' => 1,
    'period'   => $period,
    'normal'   => $normal,
    'bulk'     => $bulk,
    'trial'    => $trial,
]);
