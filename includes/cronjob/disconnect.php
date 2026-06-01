<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once 'config.php';

// Update user durations every 5 minutes (300sec = 5min)
// Decrease duration for connected users
$update_duration = $db->sql_query("
    UPDATE users 
    SET duration = GREATEST(0, duration - 300)
    WHERE device_connected = 1 
    AND is_freeze = 0 
    AND duration > 0
");

if($update_duration){
    echo "Duration Update Success <br />";
}else{
    echo "Duration Update Failed <br />";
}

// Disconnect users with zero duration
$disconnect_expired = $db->sql_query("
    UPDATE users 
    SET device_connected = 0,
        active_address = ''
    WHERE duration <= 0
");

// Auto-mark users offline if no activity for 30 minutes
// (VPN app never sends explicit disconnect signal)
$db->sql_query("
    UPDATE users
    SET is_connected = 0, is_connected_xray = 0, active_address = ''
    WHERE is_connected = 1
    AND active_date IS NOT NULL
    AND active_date != '0000-00-00 00:00:00'
    AND active_date < DATE_SUB(NOW(), INTERVAL 30 MINUTE)
");

if($disconnect_expired){
    echo "Expired Users Disconnected <br />";
}

// Clean old login attempts (older than 24 hours)
$disco = $db->sql_query("DELETE FROM login_attempts_logs WHERE timestamp < DATE_SUB(NOW(), INTERVAL 24 HOUR)");

if($disco){
    echo "Old Logs Cleanup Success <br />";
}else{
    echo "Old Logs Cleanup Failed <br />";
}
