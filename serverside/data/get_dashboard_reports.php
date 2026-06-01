<?php
ob_start();
error_reporting(0);

require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Get time periods
$today_start = date('Y-m-d 00:00:00');
$today_end = date('Y-m-d 23:59:59');

$week_start = date('Y-m-d 00:00:00', strtotime('monday this week'));
$week_end = date('Y-m-d 23:59:59', strtotime('sunday this week'));

$month_start = date('Y-m-01 00:00:00');
$month_end = date('Y-m-t 23:59:59');

// Daily Report - using regdate column
$daily_users_query = $db->sql_query("SELECT COUNT(*) as count FROM users WHERE regdate >= '$today_start' AND regdate <= '$today_end'");
$daily_users_row = $db->sql_fetchrow($daily_users_query);
$daily_users = $daily_users_row['count'] ?? 0;

// Active users - count users with recent last_active_time
$daily_active_query = $db->sql_query("SELECT COUNT(*) as count FROM users WHERE last_active_time >= '$today_start' AND last_active_time <= '$today_end' AND is_groupname != 'reseller'");
$daily_active_row = $db->sql_fetchrow($daily_active_query);
$daily_active = $daily_active_row['count'] ?? 0;

// Bandwidth - use 0 if no bandwidth tracking
$daily_bandwidth = 0;

// Weekly Report - using regdate column
$weekly_users_query = $db->sql_query("SELECT COUNT(*) as count FROM users WHERE regdate >= '$week_start' AND regdate <= '$week_end'");
$weekly_users_row = $db->sql_fetchrow($weekly_users_query);
$weekly_users = $weekly_users_row['count'] ?? 0;

// Active users - count users with recent last_active_time
$weekly_active_query = $db->sql_query("SELECT COUNT(*) as count FROM users WHERE last_active_time >= '$week_start' AND last_active_time <= '$week_end' AND is_groupname != 'reseller'");
$weekly_active_row = $db->sql_fetchrow($weekly_active_query);
$weekly_active = $weekly_active_row['count'] ?? 0;

// Bandwidth - use 0 if no bandwidth tracking
$weekly_bandwidth = 0;

// Monthly Report - using regdate column
$monthly_users_query = $db->sql_query("SELECT COUNT(*) as count FROM users WHERE regdate >= '$month_start' AND regdate <= '$month_end'");
$monthly_users_row = $db->sql_fetchrow($monthly_users_query);
$monthly_users = $monthly_users_row['count'] ?? 0;

// Active users - count users with recent last_active_time
$monthly_active_query = $db->sql_query("SELECT COUNT(*) as count FROM users WHERE last_active_time >= '$month_start' AND last_active_time <= '$month_end' AND is_groupname != 'reseller'");
$monthly_active_row = $db->sql_fetchrow($monthly_active_query);
$monthly_active = $monthly_active_row['count'] ?? 0;

// Bandwidth - use 0 if no bandwidth tracking
$monthly_bandwidth = 0;

// Total users count
$total_users_query = $db->sql_query("SELECT COUNT(*) as count FROM users WHERE is_groupname != 'reseller'");
$total_users_row = $db->sql_fetchrow($total_users_query);
$total_users = $total_users_row['count'] ?? 0;

ob_clean();

$response = array(
    'success' => true,
    'daily' => array(
        'new_users' => $daily_users,
        'active_users' => $daily_active,
        'bandwidth' => $daily_bandwidth,
        'bandwidth_unit' => 'GB'
    ),
    'weekly' => array(
        'new_users' => $weekly_users,
        'active_users' => $weekly_active,
        'bandwidth' => $weekly_bandwidth,
        'bandwidth_unit' => 'GB'
    ),
    'monthly' => array(
        'new_users' => $monthly_users,
        'active_users' => $monthly_active,
        'bandwidth' => $monthly_bandwidth,
        'bandwidth_unit' => 'GB'
    ),
    'total_users' => $total_users,
    'periods' => array(
        'today' => date('M d, Y'),
        'week' => date('M d', strtotime($week_start)) . ' - ' . date('M d, Y', strtotime($week_end)),
        'month' => date('F Y')
    )
);

echo json_encode($response);
