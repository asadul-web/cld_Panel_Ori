<?php
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

chkSession();
if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'reseller'){
	
}else{
	header("Location: /dashboard");	
}

$requestData= $_POST;
if(empty($requestData)){
	$db->RedirectToURL($db->base_url());
	exit;	
}

$columns = array( 
    0	=> 'user_id',
	1	=> 'user_name',
	2	=> 'user_id'
);

$sql = "SELECT COUNT(*) as cnt FROM users";
$query = $db->sql_query($sql) or die();
$cnt_row = $db->sql_fetchrow($query);
$totalData = intval($cnt_row['cnt']);
$totalFiltered = $totalData;
if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
    $sql = "SELECT * FROM users WHERE 1=1 AND user_id!='$user_id_2' AND user_level='normal'";
}else{
	$sql = "SELECT * FROM users WHERE 1=1 AND user_id!='$user_id_2' AND upline='$user_id_2' AND user_level='normal'";
}

if( isset($requestData['search']) && is_array($requestData['search']) && !empty($requestData['search']['value']) ) {
	$_sv = $db->Sanitize($requestData['search']['value']);
	$sql.=" AND ( user_id LIKE '%".$_sv."%' OR user_name LIKE '%".$_sv."%' ) ";
}

$query = $db->sql_query($sql);
$totalFiltered = $query ? $db->sql_numrows($query) : 0;

// Pre-fetch bandwidth data (openvpn + xray separately)
$_bw_has_proto = $db->sql_numrows($db->sql_query("SHOW COLUMNS FROM bandwidth_logs LIKE 'protocol'")) > 0;
$bw_map = array();
$xray_bw_map = array();
if ($_bw_has_proto) {
    $bw_all_qry = $db->sql_query("SELECT username, SUM(bytes_sent) as bsent, SUM(bytes_received) as breceived FROM bandwidth_logs WHERE protocol NOT LIKE 'xray_%' GROUP BY username");
    if ($bw_all_qry) { while($bw_r = $db->sql_fetchrow($bw_all_qry)) { if (is_array($bw_r) && isset($bw_r['username'])) { $bw_map[$bw_r['username']] = $bw_r; } } }
    $xray_bw_qry = $db->sql_query("SELECT username, SUM(bytes_sent) as bsent, SUM(bytes_received) as breceived FROM bandwidth_logs WHERE protocol LIKE 'xray_%' GROUP BY username");
    if ($xray_bw_qry) { while($xbw = $db->sql_fetchrow($xray_bw_qry)) { if (is_array($xbw) && isset($xbw['username'])) { $xray_bw_map[$xbw['username']] = $xbw; } } }
} else {
    $bw_all_qry = $db->sql_query("SELECT username, SUM(bytes_sent) as bsent, SUM(bytes_received) as breceived FROM bandwidth_logs GROUP BY username");
    if ($bw_all_qry) { while($bw_r = $db->sql_fetchrow($bw_all_qry)) { if (is_array($bw_r) && isset($bw_r['username'])) { $bw_map[$bw_r['username']] = $bw_r; } } }
}

$_oc  = (isset($requestData['order'][0]) && is_array($requestData['order'][0])) ? intval($requestData['order'][0]['column'] ?? 0) : 0;
$_od  = (isset($requestData['order'][0]['dir']) && in_array(strtolower($requestData['order'][0]['dir'] ?? ''), ['asc','desc'])) ? $requestData['order'][0]['dir'] : 'desc';
$_col = (!empty($columns[$_oc])) ? $columns[$_oc] : 'user_id';
$_st  = max(0, intval($requestData['start'] ?? 0));
$_len = min(1000, max(1, intval($requestData['length'] ?? 10)));
$sql .= "ORDER BY $_col $_od LIMIT $_st, $_len ";

$query = $db->sql_query($sql);
if (!$query) { while(ob_get_level()>0){ob_end_clean();} header('Content-Type: application/json'); echo json_encode(["draw"=>0,"recordsTotal"=>0,"recordsFiltered"=>0,"data"=>[]]); exit; }


$data = array();
while( $row = $db->sql_fetchrow($query) ) {
	$nestedData=array();
	$userid = $row['user_id'];
	$username = $row['user_name'];
	$password = $row['user_pass'];
	$userpass = $db->encryptor('decrypt', $password);
	$userduration = $row['duration'];
	$stat = $row['device_connected'];
	$is_online = $row['is_connected'];
	$active_date = $row['active_date'];
	$is_freeze = $row['is_freeze'];
	
	// Primary: use bytes accumulated directly on the user row (written by the server API)
	$bytes_sent     = intval($row['bytes_sent'] ?? 0);
	$bytes_received = intval($row['bytes_received'] ?? 0);
	// Fallback: use bandwidth_logs (both openvpn + xray) if user row has no bytes yet
	if ($bytes_sent === 0 && $bytes_received === 0) {
	    $bw_ovpn   = isset($bw_map[$username])      ? $bw_map[$username]      : array('bsent'=>0,'breceived'=>0);
	    $bw_xray   = isset($xray_bw_map[$username]) ? $xray_bw_map[$username] : array('bsent'=>0,'breceived'=>0);
	    $bytes_sent     = intval($bw_ovpn['bsent'])     + intval($bw_xray['bsent']);
	    $bytes_received = intval($bw_ovpn['breceived'])  + intval($bw_xray['breceived']);
	}
	
	if($bytes_sent == 0 && $bytes_received == 0){
	    $bandwidth_used = '0B';
	}else{
    	$bandwidth = $bytes_sent + $bytes_received;
    	$bandwidth_used = convertToReadableSize($bandwidth);
	}
	
	$dur = $db->calc_time($userduration);	
	$pdays = $dur['days'] . " days";
	$phours = $dur['hours'] . " hours";
	$pminutes = $dur['minutes'] . " minutes";
	$pseconds = $dur['seconds'] . " seconds";
	
	$elapse = get_time_elapsed("$active_date");
	
	if($is_freeze == 0){
	    $is_blocked = '';
	    $badge_blocked = 'primary';
	}else{
	    $is_blocked = '<img src="dist/img/block.png" class="avatar-icon" alt="...">';
	    $badge_blocked = 'danger';
	}
	
	if($userduration == 0){
	    $duration = '<span class="badge badge-danger"><span class="fas fa-clock"></span> Expired</span>';
	}else{
		$duration = strtotime($pdays . $phours . $pminutes . $pseconds);
		$duration = '<span class="badge badge-primary"><span class="far fa-calendar-alt"></span> '.date('Y-m-d H:m:s', $duration).'</span>';
	}	
	
	if($stat == 0){
	    $expired = '<span class="badge badge-primary"><span class="far fa-calendar-alt"></span> none</span>';
	}else{
	    $expired = $duration;
	}
	
	if($is_online == 0){
	    $status = '<span class="badge badge-danger">Offline</span>';
	}else{
	    $status = '<span class="badge badge-success">Online</span>';
	}

	// Xray-specific bytes from bandwidth_logs (protocol LIKE 'xray_%')
	$xray_bw_row = isset($xray_bw_map[$username]) ? $xray_bw_map[$username] : array('bsent'=>0,'breceived'=>0);
	$xray_bytes  = intval($xray_bw_row['bsent'] ?? 0) + intval($xray_bw_row['breceived'] ?? 0);
	// OpenVPN bytes from bandwidth_logs (non-xray protocols)
	$ovpn_bw_row   = isset($bw_map[$username]) ? $bw_map[$username] : array('bsent'=>0,'breceived'=>0);
	$ovpn_log_bytes = intval($ovpn_bw_row['bsent'] ?? 0) + intval($ovpn_bw_row['breceived'] ?? 0);
	$total_user_bytes = $bytes_sent + $bytes_received;
	// If no bandwidth_logs exist for either protocol but users table has bytes,
	// those came from xray_monitor.sh direct DB write → attribute all to Xray
	if ($xray_bytes === 0 && $ovpn_log_bytes === 0 && $total_user_bytes > 0) {
	    $xray_bytes = $total_user_bytes;
	}
	$ovpn_bytes = max(0, $total_user_bytes - $xray_bytes);
	$ovpn_used  = ($ovpn_bytes <= 0) ? '0 Bytes' : convertToReadableSize($ovpn_bytes);
	$xray_used  = ($xray_bytes <= 0) ? '0 Bytes' : convertToReadableSize($xray_bytes);

	if($userduration == 0){
	    $exp_label = '<span class="badge badge-danger" style="white-space:nowrap;">Expired</span>';
	}else{
		$exp_ts = strtotime($pdays . $phours . $pminutes . $pseconds);
	    $exp_label = '<span class="badge badge-primary" style="white-space:nowrap;">'.date('Y-m-d H:i:s', $exp_ts).'</span>';
	}
	if($stat == 0){
	    $expired = '<span class="badge badge-primary" style="white-space:nowrap;">none</span>';
	}else{
	    $expired = $exp_label;
	}

	$nestedData[] = '<span style="white-space:nowrap">
	                <figure class="avatar mr-2 avatar-sm border-primary">
                      <img src="profile/avatar-1.png" alt="'.$username.'">
                      '.$is_blocked.'
                    </figure> <span class="badge badge-'.$badge_blocked.'" style="cursor:pointer;" onclick="view_info('.$userid.')">'.$username.'</span></span>'; 
	$nestedData[] = $status;
	$nestedData[] = '<span class="badge badge-primary">Openvpn: '.$ovpn_used.' | Xray: '.$xray_used.'</span>';
	$nestedData[] = $expired;
	$nestedData[] = '<div class="btn-group btn-group-md" role="group">
                    	<button type="button" class="btn btn-primary mr-1" onclick="view_info('.$userid.')"><i class="fas fa-cog"></i></button>
                    	<button type="button" class="btn btn-primary btn-copy" data-clipboard-text="User Details 

Username : '.$username.' 
Password : '.$userpass.'" data-id="'.$userid.'"><i class="far fa-copy"></i></button>
                    </div>';

	$data[] = $nestedData;	
}

$json_data = array(
			"draw"            => intval( $requestData['draw'] ?? 0 ),
			"recordsTotal"    => intval( $totalData ),
			"recordsFiltered" => intval( $totalFiltered ),
			"data"            => ($data )
			);

while (ob_get_level() > 0) { ob_end_clean(); }
header('Content-Type: application/json');
echo json_encode($json_data);
exit;
