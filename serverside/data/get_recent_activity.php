<?php
ob_start();
error_reporting(0);

require_once '../../includes/functions.php';

ob_clean();
header('Content-Type: application/json');

$limit = 10;
$query = $db->sql_query("SELECT id, user_id, date, action, device_os, device_client FROM activity_logs WHERE user_id='" . $db->Sanitize($user_id_2) . "' ORDER BY id DESC LIMIT $limit");

$activities = array();

while ($row = $db->sql_fetchrow($query)) {
    $date_ts = $row['date'] ? strtotime((string)$row['date']) : time();
    $diff = time() - ($date_ts ?: time());

    if ($diff < 60) {
        $time_ago = 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        $time_ago = $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        $time_ago = $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        $time_ago = $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        $months = floor($diff / 2592000);
        $time_ago = $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    }

    $action = $row['action'];
    $device = $row['device_os'];

    // Pick icon based on action
    if (stripos($action, 'login') !== false || stripos($action, 'website') !== false) {
        $icon = 'fa-sign-in-alt';
    } elseif (stripos($action, 'bulk') !== false) {
        $icon = 'fa-layer-group';
    } elseif (stripos($action, 'added new user') !== false) {
        $icon = 'fa-user-plus';
    } elseif (stripos($action, 'deleted') !== false || stripos($action, 'removed') !== false) {
        $icon = 'fa-trash';
    } elseif (stripos($action, 'blocked') !== false || stripos($action, 'suspend') !== false) {
        $icon = 'fa-ban';
    } elseif (stripos($action, 'server') !== false) {
        $icon = 'fa-server';
    } elseif (stripos($action, 'reseller') !== false) {
        $icon = 'fa-user-tie';
    } else {
        $icon = 'fa-history';
    }

    $activities[] = array(
        'device'   => $device ?: 'Unknown Device',
        'action'   => $action,
        'time_ago' => $time_ago,
        'icon'     => $icon,
        'date'     => $row['date']
    );
}

echo json_encode(array(
    'success'    => true,
    'activities' => $activities,
    'count'      => count($activities)
));
