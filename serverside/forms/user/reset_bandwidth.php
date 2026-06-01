<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../../includes/functions.php';
chkSession();
$values = array();
if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer' || $user_level_2 == 'reseller'){
}else{
	$values['response'] = 0;
	echo json_encode($values);
	exit;
}

$key = $db->encryptor('decrypt', $_POST['_key']);
$get_key = $db->Sanitize($key);

$uid = $db->Sanitize(trim($_POST['id']));
$type = $db->Sanitize(trim($_POST['type']));

$qry = $db->sql_query("SELECT user_name FROM users WHERE user_id='$uid'");
$row = $db->sql_fetchrow($qry);
$username = $row['user_name'];

if(isset($_POST['submitted']) == 'reset_bandwidth'){
	$valid = true;

	$blocked_qry = $db->sql_query("SELECT is_freeze FROM users WHERE user_id='$user_id_2'");
	$blocked_row = $db->sql_fetchrow($blocked_qry);
	if($blocked_row['is_freeze'] == 1){
		$errormsg[] = 'You are blocked, contact your upline.<br>';
		$valid = false;
	}

	if($valid){
		if($get_key == 'firenetdev'){
			if($type == 'ovpn'){
				$update = $db->sql_query("DELETE FROM bandwidth_logs WHERE username='$username'");
				$label = 'Openvpn';
			}else{
				$update = $db->sql_query("UPDATE users SET bytes_sent=0, bytes_received=0 WHERE user_id='$uid'");
				$label = 'Xray';
			}
			$action = 'Reset '.$label.' bandwidth for <code>'.$username.'</code>.';
			$db->sql_query("INSERT INTO activity_logs 
							(user_id, date, action, ipaddress, device_os, device_client) 
							values
							('$user_id_2', '".date('Y-m-d H:i:s')."', '$action', '".$_SERVER['REMOTE_ADDR']."','$deviceOS','$device_client')");
			$values['response'] = 1;
			$values['msg'] = $label.' bandwidth for <code>'.$username.'</code> reset!';
		}else{
			$values['response'] = 2;
			$values['msg'] = 'Site key invalid!';
		}
	}else{
		$values['response'] = 3;
		$errors = implode('', $errormsg);
		$values['errormsg'] = $errors;
	}
}
echo json_encode($values);
