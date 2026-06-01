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
$new_upline = $db->Sanitize(trim($_POST['new_upline']));

$qry = $db->sql_query("SELECT user_name FROM users WHERE user_id='$uid'");
$row = $db->sql_fetchrow($qry);
$username = $row['user_name'];

$upline_qry = $db->sql_query("SELECT user_name FROM users WHERE user_id='$new_upline'");
$upline_row = $db->sql_fetchrow($upline_qry);
$upline_name = $upline_row['user_name'];

if(isset($_POST['submitted']) == 'change_upline'){
	$valid = true;
	if(empty($new_upline)){
		$errormsg[] = 'Please select a reseller.<br>';
		$valid = false;
	}

	$blocked_qry = $db->sql_query("SELECT is_freeze FROM users WHERE user_id='$user_id_2'");
	$blocked_row = $db->sql_fetchrow($blocked_qry);
	if($blocked_row['is_freeze'] == 1){
		$errormsg[] = 'You are blocked, contact your upline.<br>';
		$valid = false;
	}

	if($valid){
		if($get_key == 'firenetdev'){
			$update = $db->sql_query("UPDATE users SET upline='$new_upline' WHERE user_id='$uid'");
			$action = 'Changed upline of <code>'.$username.'</code> to <code>'.$upline_name.'</code>.';
			$addactivity = $db->sql_query("INSERT INTO activity_logs 
								(user_id, date, action, ipaddress, device_os, device_client) 
								values
								('$user_id_2', '".date('Y-m-d H:i:s')."', '$action', '".$_SERVER['REMOTE_ADDR']."','$deviceOS','$device_client')");
			if($update){
				$values['response'] = 1;
				$values['msg'] = 'Upline of <code>'.$username.'</code> changed to <code>'.$upline_name.'</code>!';
			}else{
				$values['response'] = 2;
				$values['msg'] = 'Failed to change upline for <code>'.$username.'</code>!';
			}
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
