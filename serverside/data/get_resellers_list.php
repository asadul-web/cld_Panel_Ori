<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer' || $user_level_2 == 'reseller'){
}else{
	$values['response'] = 0;
	echo json_encode($values);
	exit;
}

$values = array();
$resellers = array();

$qry = $db->sql_query("SELECT user_id, user_name FROM users WHERE user_level='reseller' AND user_id!='$user_id_2' ORDER BY user_name ASC");
while($row = $db->sql_fetchrow($qry)){
	$resellers[] = array('id' => $row['user_id'], 'name' => $row['user_name']);
}

$values['resellers'] = $resellers;
$values['response'] = 1;
echo json_encode($values);
