<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer' || $user_level_2 == 'reseller'){
}else{
	echo "<script> swal({ title: 'Error!' , text: 'Sorry, you dont have permission to access this page.', button: false, closeOnClickOutside: false, icon: 'error' })  </script>";
	$db->RedirectToURL($db->base_url());
	exit;
}

if(!isset($_GET['type']) || empty($_GET['type'])){
	echo '<script>alert("Error");</script>';
	$db->RedirectToURL($db->base_url());
	exit;	
}else{
	$type = $_GET['type'];
	
	//Get active/inactive counts in one query
    if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
        $sqlCounts = "SELECT
            SUM(CASE WHEN device_connected!='' THEN 1 ELSE 0 END) as active_count,
            SUM(CASE WHEN device_connected='' THEN 1 ELSE 0 END) as inactive_count
            FROM users WHERE user_id!='$user_id_2' AND user_level='$type'";
        $sqlInactive2 = "SELECT COUNT(*) as cnt FROM users WHERE user_id!='$user_id_2' AND (user_level='normal' OR user_level='bulk' OR user_level='trial') AND device_connected=''";
    }else{
    	$sqlCounts = "SELECT
            SUM(CASE WHEN device_connected!='' THEN 1 ELSE 0 END) as active_count,
            SUM(CASE WHEN device_connected='' THEN 1 ELSE 0 END) as inactive_count
            FROM users WHERE user_id!='$user_id_2' AND upline='$user_id_2' AND user_level='$type'";
        $sqlInactive2 = "SELECT COUNT(*) as cnt FROM users WHERE user_id!='$user_id_2' AND upline='$user_id_2' AND (user_level='normal' OR user_level='bulk' OR user_level='trial') AND device_connected=''";
    }
    $qryCounts = $db->sql_query($sqlCounts) OR die();
	$rowCounts = $db->sql_fetchrow($qryCounts);
    $rowActive   = intval($rowCounts['active_count']);
    $rowInactive = intval($rowCounts['inactive_count']);

    $qryInactive2 = $db->sql_query($sqlInactive2) OR die();
	$rowInactive2Row = $db->sql_fetchrow($qryInactive2);
	$rowInactive2 = intval($rowInactive2Row['cnt']);
	
    $rowTotal = $rowActive + $rowInactive;
	
	$values = array();
	$values['active']   = $rowActive;
	$values['inactive'] = $rowInactive;
	$values['inactive2'] = $rowInactive2;
	$values['total']    = $rowTotal;
	$values['response'] = 1;
	echo json_encode($values);
}
