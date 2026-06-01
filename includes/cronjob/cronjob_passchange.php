<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once 'config.php';
$ip = $db->get_client_ip();
if($db->get_client_ip() == 'UNKNOWN')
{
    $db->sql_query("UPDATE users SET passchange_duration=passchange_duration -60 WHERE passchange_duration > 0");
    $db->sql_query("UPDATE users SET passchange_duration=0 WHERE passchange_duration < 1");
	$db->sql_query("UPDATE users SET is_passchange='0' WHERE is_passchange='1' AND passchange_duration = 0");
}else{
	echo '<script> alert("You are a Mother Fucker! Damn shit!... Your IP Address: '.$ip.'"); window.location.href="http://www.google.com"; </script>';
}
