<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'reseller' || $user_level_2 == 'developer'){
}else{
	echo "<script> swal({ title: 'Error!' , text: 'Sorry, you dont have permission to access this page.', button: false, closeOnClickOutside: false, icon: 'error' })  </script>";
	$db->RedirectToURL($db->base_url());
	exit;
}

if(!isset($_GET['uid']) || empty($_GET['uid'])){
	echo '<script>alert("Error");</script>';
	$db->RedirectToURL($db->base_url());
	exit;	
}else{
	$uid = $_GET['uid'];
	
    $has_speed_col = $db->sql_numrows($db->sql_query("SHOW COLUMNS FROM users LIKE 'speed_limit'")) > 0;
    $speed_col_sql = $has_speed_col ? ', speed_limit' : ', 0 AS speed_limit';
    $sql = "SELECT user_name, user_pass, user_level, duration, upline, device_id, device_model, is_active, is_freeze, is_socksip, device_connected, bytes_sent, bytes_received, credits$speed_col_sql FROM users WHERE user_id!='$user_id_2' AND user_id='$uid' LIMIT 1";
    $qry = $db->sql_query($sql) OR die();
	$row = $db->sql_fetchrow($qry);
	$username = $row['user_name'];
	$password = $row['user_pass'];
	// Use single decryption to match database encryption
	$userpass = $db->encryptor('decrypt', $password);
	$userlevel = $row['user_level'];
	$userduration = $row['duration'];
	$userupline = $row['upline'];
	$device_id = $row['device_id'];
	$device_model = $row['device_model'];
	$is_activated = $row['is_active'];
	$is_freeze = $row['is_freeze'];
	$is_socksip = $row['is_socksip'];
	$device_connected = $row['device_connected'];
	$u_bytes_sent = $row['bytes_sent'];
	$u_bytes_received = $row['bytes_received'];
	
	// Fetch bio_link + profile_image in a single query (was 2 separate queries below)
	$sql_prof_full = "SELECT bio_link, profile_image FROM users_profile WHERE profile_id='$uid'";
    $qry_prof_full = $db->sql_query($sql_prof_full);
	$row_prof_full = $db->sql_fetchrow($qry_prof_full);
	$blink = $row_prof_full['bio_link'] ?? '';
	$prof2_image_early = $row_prof_full['profile_image'] ?? '';
	
	// Check if bio file exists before trying to open it
	$content = 'I am a freelance based in Saudi Arabia, passionate about career development and helping people find new roles.';
	$bioFilePath = $_SERVER['DOCUMENT_ROOT'] . "/profile/$uid/$blink";
	if(!empty($blink) && file_exists($bioFilePath)){
	    $file = fopen($bioFilePath, "r");
	    if($file !== false){
	        $content_ = fread($file, filesize($bioFilePath));
	        if(!empty($content_)){
	            $content = $content_;
	        }
	        fclose($file);
	    }
	}
	
	$dur = $db->calc_time($userduration);	
	$pdays = $dur['days'] . " days";
	$phours = $dur['hours'] . " hours";
	$pminutes = $dur['minutes'] . " minutes";
	$pseconds = $dur['seconds'] . " seconds";
	
	if($userduration == 0){
	    $duration = 'Expired';
	}else{
		$duration = strtotime($pdays . $phours . $pminutes . $pseconds);
		$duration = date('Y-m-d H:m:s', $duration);
	}
	
	// Initialize user_level variable
	$user_level = 'Unknown';
	if($userlevel == 'normal'){
	    $user_level = 'Normal';
	}elseif($userlevel == 'bulk'){
	    $user_level = 'Bulk';
	}elseif($userlevel == 'trial'){
	    $user_level = 'Trial';
	}
	
	if($device_model == ''){
	    $devicemodel = 'none';
	}else{
	    $devicemodel = $device_model;
	}
	
	if($device_connected == 1){
	    $expiration = $duration;
	}else{
	    $expiration = 'none';
	}
	
	if($is_freeze == 1){
	    $blockstat = 'Yes';
	    $user_freeze_status = 'Unblock';
	    $user_freeze_color = 'danger';
	    $proceed_block = 'unblock';
	    $confirm_block = 'dounblock';
	}else{
	    $blockstat = 'No';
	    $user_freeze_status = 'Block';
	    $user_freeze_color = 'primary';
	    $proceed_block = 'block';
	    $confirm_block = 'doblock';
	}
	
	// Reuse profile_image already fetched above — avoid a second profile query
	$prof2_image = $prof2_image_early;
	$prof_profile = 'profile/'.$uid.'/'.$prof2_image;
	$prof_default = 'profile/avatar-1.png';
	
	if($prof2_image == ''){
	    $upic = '<img class="rounded-circle profile-widget-picture" width="250" src="'.$prof_default.'" alt="default">';
	}else{
	    $upic = '<img class="rounded-circle profile-widget-picture" width="250" src="'.$prof_profile.'" alt="'.$username.'">';
	}
	
	$upline_qry = $db->sql_query("SELECT user_name FROM users WHERE user_id='$userupline'") OR die();
	$upline_row = $db->sql_fetchrow($upline_qry);
	$uupline = $upline_row['user_name'];
	
	// Single query for all downline counts — replaces 4 separate COUNT queries
	$downline_qry = $db->sql_query("SELECT
	    SUM(user_level='normal') as d_normal,
	    SUM(user_level='bulk')   as d_bulk,
	    SUM(user_level='trial')  as d_trial,
	    SUM(user_level='reseller') as d_reseller,
	    COUNT(*) as d_total
	FROM users WHERE user_id!=1 AND upline='$uid'");
	$downline_row = $db->sql_fetchrow($downline_qry);
	$d_normal   = intval($downline_row['d_normal']   ?? 0);
	$d_bulk     = intval($downline_row['d_bulk']     ?? 0);
	$d_trial    = intval($downline_row['d_trial']    ?? 0);
	$d_reseller = intval($downline_row['d_reseller'] ?? 0);
	$d_total    = intval($downline_row['d_total']    ?? 0);
	
	$values = array();
	$valid = true;
    
	if($row){
		$values['username'] = $username;
		$values['userpass'] = $userpass;
		$values['subscription'] = $user_level;
		$values['expired'] = $expiration;
		$values['upline'] = $uupline;
		$values['device'] = $devicemodel;
		$values['blockstatus'] = $blockstat;
		$values['freezestatus'] = $user_freeze_status;
		$values['freezecolor'] = $user_freeze_color;
		$values['proceedblock'] = $proceed_block;
		$values['confirmblock'] = $confirm_block;
        $values['bio'] = $content;
        
        $values['dnormal'] = $d_normal;
        $values['dbulk'] = $d_bulk;
        $values['dtrial'] = $d_trial;
        $values['dreseller'] = $d_reseller;
        $values['dtotal'] = $d_total;
        
        $values['credits'] = intval($row['credits']);
        $values['upic'] = $upic;
        
		// Account status
		$values['account_status'] = ($is_freeze == 1) ? 'Blocked' : 'Active';
		
		// Socksip data
		if($is_socksip == 1){
		    $values['socksip_display'] = 'Enabled';
		    $values['socksipstatus'] = 'Disable';
		    $values['socksipcolor'] = 'danger';
		    $values['proceedsocksip'] = 'disable';
		    $values['confirmsocksip'] = 'dodisable';
		    $values['socksipinfo'] = 'd-none';
		}else{
		    $values['socksip_display'] = 'Disabled';
		    $values['socksipstatus'] = 'Enable';
		    $values['socksipcolor'] = 'primary';
		    $values['proceedsocksip'] = 'enable';
		    $values['confirmsocksip'] = 'doenable';
		    $values['socksipinfo'] = '';
		}
		
		// Check protocol column exists
		$_has_proto = $db->sql_numrows($db->sql_query("SHOW COLUMNS FROM bandwidth_logs LIKE 'protocol'")) > 0;

		// Openvpn bandwidth (non-xray protocols from bandwidth_logs)
		if ($_has_proto) {
			$ovpn_qry = $db->sql_query("SELECT SUM(bytes_sent) as bs, SUM(bytes_received) as br FROM bandwidth_logs WHERE username='$username' AND protocol NOT LIKE 'xray_%'");
		} else {
			$ovpn_qry = $db->sql_query("SELECT SUM(bytes_sent) as bs, SUM(bytes_received) as br FROM bandwidth_logs WHERE username='$username'");
		}
		$ovpn_row = $db->sql_fetchrow($ovpn_qry);
		$ovpn_total = intval($ovpn_row['bs'] ?? 0) + intval($ovpn_row['br'] ?? 0);
		$values['ovpn_usage'] = ($ovpn_total <= 0) ? '0 Bytes' : convertToReadableSize($ovpn_total);

		// Xray bandwidth (from bandwidth_logs WHERE protocol LIKE 'xray_%')
		if ($_has_proto) {
			$xray_qry = $db->sql_query("SELECT SUM(bytes_sent) as bs, SUM(bytes_received) as br FROM bandwidth_logs WHERE username='$username' AND protocol LIKE 'xray_%'");
			$xray_row = $db->sql_fetchrow($xray_qry);
			$xray_total = intval($xray_row['bs'] ?? 0) + intval($xray_row['br'] ?? 0);
		} else {
			$xray_total = intval($u_bytes_sent ?? 0) + intval($u_bytes_received ?? 0);
		}
		$values['xray_usage'] = ($xray_total <= 0) ? '0 Bytes' : convertToReadableSize($xray_total);

		// Per-protocol usage breakdown from bandwidth_logs (if protocol column exists)
		$proto_usage = [];
		$has_proto_col = $db->sql_numrows($db->sql_query("SHOW COLUMNS FROM bandwidth_logs LIKE 'protocol'")) > 0;
		if ($has_proto_col) {
			$pq = $db->sql_query("SELECT protocol,
				SUM(bytes_sent) AS bs, SUM(bytes_received) AS br
				FROM bandwidth_logs WHERE username='$username'
				GROUP BY protocol ORDER BY (SUM(bytes_sent)+SUM(bytes_received)) DESC");
			while ($pr = $db->sql_fetchrow($pq)) {
				$ptotal = intval($pr['bs'] ?? 0) + intval($pr['br'] ?? 0);
				$proto_usage[] = [
					'protocol' => $pr['protocol'],
					'usage'    => ($ptotal <= 0) ? '0 B' : convertToReadableSize($ptotal),
					'bytes'    => $ptotal,
				];
			}
		}
		$values['proto_usage'] = $proto_usage;

		// Live connection status from user_connections
		$live_conn = [];
		$has_uc = $db->sql_numrows($db->sql_query("SHOW TABLES LIKE 'user_connections'")) > 0;
		if ($has_uc) {
			$ucq = $db->sql_query("SELECT uc.protocol, uc.status, uc.bytes_up, uc.bytes_down, uc.client_ip, uc.last_seen, sl.server_name
				FROM user_connections uc
				LEFT JOIN server_list sl ON uc.server_id = sl.server_id
				WHERE uc.username='$username'
				AND uc.last_seen >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
				ORDER BY uc.last_seen DESC");
			while ($uc = $db->sql_fetchrow($ucq)) {
				$live_conn[] = [
					'protocol'   => $uc['protocol'],
					'status'     => $uc['status'],
					'server'     => $uc['server_name'] ?? '',
					'client_ip'  => $uc['client_ip'],
					'bytes_up'   => convertToReadableSize(intval($uc['bytes_up'])),
					'bytes_down' => convertToReadableSize(intval($uc['bytes_down'])),
					'last_seen'  => $uc['last_seen'],
				];
			}
		}
		$values['live_connections'] = $live_conn;
		$values['is_online'] = !empty($live_conn) ? 1 : 0;

		// Speed limit
		$values['speed_limit'] = intval($row['speed_limit'] ?? 0);
		
		$values['response'] = 1;
	}else{
		$values['response'] = 2;
	}
	if($valid == false){
		$values['response'] = 0;
	}
	echo json_encode($values);
}
