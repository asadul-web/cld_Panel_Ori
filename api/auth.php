<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../includes/functions.php';

// Helper: extract real IPv4 from request (CF-Connecting-IP preferred, fallback chain)
function get_real_ipv4() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) && filter_var($_SERVER['HTTP_CF_CONNECTING_IP'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    $ip = trim(explode(',', $ip)[0]);
    if (preg_match('/::ffff:([0-9]+\.[0-9]+\.[0-9]+\.[0-9]+)$/i', $ip, $m)) return $m[1];
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $ra = $_SERVER['REMOTE_ADDR'] ?? '';
        if (preg_match('/::ffff:([0-9]+\.[0-9]+\.[0-9]+\.[0-9]+)$/i', $ra, $m2)) return $m2[1];
        if (filter_var($ra, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) return $ra;
    }
    return $ip;
}

if(isset($_GET['username'],$_GET['password'])){
    $username = $db->Sanitize(trim($_GET['username']));
    $password = $db->Sanitize(trim($_GET['password']));
    $device_id = isset($_GET['device_id']) ? $db->Sanitize(trim($_GET['device_id'])) : '';
    $device_model = isset($_GET['device_model']) ? $db->Sanitize(trim($_GET['device_model'])) : 'Unknown';

    if(empty($_GET['username'])){
        $LenzData['value'] = '';
        $LenzData['msg'] = 'Error occured.';
        $LenzData['param'] = 'username';
        $LenzData['location'] = 'query';
        $data[] = $LenzData;
        $json_data = array(
    			        "status" => 'invalid',
    			        "errors" => $data);
        echo json_encode($json_data);
 	}elseif(empty($_GET['password'])){
 		$LenzData['value'] = '';
        $LenzData['msg'] = 'Error occured.';
        $LenzData['param'] = 'password';
        $LenzData['location'] = 'query';
        $data[] = $LenzData;
        $json_data = array(
    			        "status" => 'invalid',
    			        "errors" => $data);
        echo json_encode($json_data);
 	}elseif(empty($_GET['device_id'])){
 		$LenzData['value'] = '';
        $LenzData['msg'] = 'Error occured.';
        $LenzData['param'] = 'device_id';
        $LenzData['location'] = 'query';
        $data[] = $LenzData;
        $json_data = array(
    			        "status" => 'invalid',
    			        "errors" => $data);
        echo json_encode($json_data);
 	}elseif(empty($_GET['device_model'])){
 		$LenzData['value'] = '';
        $LenzData['msg'] = 'Error occured.';
        $LenzData['param'] = 'device_model';
        $LenzData['location'] = 'query';
        $data[] = $LenzData;
        $json_data = array(
    			        "status" => 'invalid',
    			        "errors" => $data);
        echo json_encode($json_data);
 	}elseif(!empty($_GET['username']) && !empty($_GET['password']) && !empty($_GET['device_id']) && !empty($_GET['device_model'])){
 		
 		// Single query: get all needed fields at once (auth check + duration + device info)
 		$auth_row = $db->sql_fetchrow($db->sql_query(
 		    "SELECT user_name, duration, device_id, device_model FROM users WHERE user_name='$username' AND auth_vpn=md5('$password') AND is_freeze=0 AND duration > 0 LIMIT 1"
 		));

 		if ($auth_row) {
 		    $dur = $db->calc_time($auth_row['duration']);
 		    $pdays   = $dur['days']    . " days";
 		    $phours  = $dur['hours']   . " hours";
 		    $pminutes= $dur['minutes'] . " minutes";
 		    $pseconds= $dur['seconds'] . " seconds";
 		    $premuim_duration = date('Y-m-d h:i:s', strtotime($pdays . $phours . $pminutes . $pseconds));

 		    $dev_id    = $auth_row['device_id']    ?? '';
 		    $dev_model = $auth_row['device_model'] ?? 'Unknown';
 		    $auth_check = true;
 		} else {
 		    $auth_check = false;
 		    $premuim_duration = 'none';
 		    $dev_id = '';
 		    $dev_model = 'Unknown';
 		}

 		if ($auth_check) {
 		        
         		if($dev_id == $device_id && $dev_id != '') {
         			$json_data = array(
                                    "auth" => true,
                                    "expiry" => $premuim_duration,
                                    "device_match" => true);
                    echo json_encode($json_data);
                    
                    $client_ip = get_real_ipv4();
                    if (!empty($client_ip)) {
                        $db->sql_query("UPDATE users SET is_connected=0, is_connected_xray=0, active_address='' WHERE active_address='$client_ip' AND user_name!='$username'");
                    }
                    $db->sql_query("UPDATE users SET device_id = '$device_id', device_model = '$device_model', device_connected=1, is_connected=1, is_connected_xray=1, active_address='$client_ip', active_date=NOW() WHERE user_name='$username'");
         		}else
         		if($dev_id != $device_id && $dev_id != ''){
         		    $json_data = array(
                                    "auth" => true,
                                    "expiry" => $premuim_duration,
                                    "device_match" => false);
                    echo json_encode($json_data);
         	    }else
         		if($dev_id == ''){
         		    $json_data = array(
                                    "auth" => true,
                                    "expiry" => $premuim_duration,
                                    "device_match" => true);
                    echo json_encode($json_data);
                    
                    $client_ip = get_real_ipv4();
                    if (!empty($client_ip)) {
                        $db->sql_query("UPDATE users SET is_connected=0, is_connected_xray=0, active_address='' WHERE active_address='$client_ip' AND user_name!='$username'");
                    }
                    $db->sql_query("UPDATE users SET device_id = '$device_id', device_model = '$device_model', device_connected=1, is_connected=1, is_connected_xray=1, active_address='$client_ip', active_date=NOW() WHERE user_name='$username'");
         	    }else{
         			$json_data = array(
                                    "auth" => false,
                                    "expiry" => "none",
                                    "device_match" => "none");
                    echo json_encode($json_data);
         		}
 		}else{
         		    
         			$json_data = array(
                                    "auth" => false,
                                    "expiry" => "none",
                                    "device_match" => "none");
                    echo json_encode($json_data);
         		}
 	}else{
 	    
 		$json_data = array(
                        "auth" => false,
                        "expiry" => "none",
                        "device_match" => "none");
        echo json_encode($json_data);
 	}
 }else{
     
 	$json_data = array(
                    "auth" => false,
                    "expiry" => "none",
                    "device_match" => "none");
    echo json_encode($json_data);
 }
