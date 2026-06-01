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
	2	=> 'user_id',
);

// Optimized: Fast COUNT query
$countSql = "SELECT COUNT(*) as total FROM users WHERE user_id != '$user_id_2' AND user_level = 'normal' AND duration = '0'";
if($user_id_2 != 1 && $user_level_2 != 'superadmin'){
    $countSql .= " AND upline = '$user_id_2'";
}
$countQuery = $db->sql_query($countSql);
$countRow = $db->sql_fetchrow($countQuery);
$totalData = $countRow['total'];
$totalFiltered = $totalData;

// Build main query - NO JOIN for speed
if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
    $sql = "SELECT * FROM users WHERE user_id != '$user_id_2' AND user_level = 'normal' AND duration = '0'";
}else{
	$sql = "SELECT * FROM users WHERE user_id != '$user_id_2' AND upline = '$user_id_2' AND user_level = 'normal' AND duration = '0'";
}

if( !empty($requestData['search']['value']) ) {
	$searchValue = $db->Sanitize($requestData['search']['value']);
	$sql.=" AND ( user_id LIKE '%".$searchValue."%' OR user_name LIKE '%".$searchValue."%' ) ";
	// Recalculate filtered count
	$filterCountSql = str_replace('SELECT *', 'SELECT COUNT(*) as total', $sql);
	$filterCountQuery = $db->sql_query($filterCountSql);
	$filterCountRow = $db->sql_fetchrow($filterCountQuery);
	$totalFiltered = $filterCountRow['total'];
}

$_oc  = (isset($requestData['order'][0]) && is_array($requestData['order'][0])) ? intval($requestData['order'][0]['column'] ?? 0) : 0;
$_od  = (isset($requestData['order'][0]['dir']) && in_array(strtolower($requestData['order'][0]['dir'] ?? ''), ['asc','desc'])) ? $requestData['order'][0]['dir'] : 'desc';
$_col = (!empty($columns[$_oc])) ? $columns[$_oc] : 'user_id';
$_st  = max(0, intval($requestData['start'] ?? 0));
$_len = min(1000, max(1, intval($requestData['length'] ?? 10)));
$sql .= " ORDER BY $_col $_od LIMIT $_st, $_len";

$query = $db->sql_query($sql);
if (!$query) { while(ob_get_level()>0){ob_end_clean();} header('Content-Type: application/json'); echo json_encode(["draw"=>0,"recordsTotal"=>0,"recordsFiltered"=>0,"data"=>[]]); exit; }

// Pre-fetch bandwidth data (openvpn + xray separately)
$_bw_has_proto = $db->sql_numrows($db->sql_query("SHOW COLUMNS FROM bandwidth_logs LIKE 'protocol'")) > 0;
$bw_map = array();
$xray_bw_map = array();
if ($_bw_has_proto) {
    $bw_all_qry = $db->sql_query("SELECT username, SUM(bytes_sent) as bsent, SUM(bytes_received) as breceived FROM bandwidth_logs WHERE protocol NOT LIKE 'xray_%' GROUP BY username");
    if ($bw_all_qry) { while($bw_r = $db->sql_fetchrow($bw_all_qry)) { $bw_map[$bw_r['username']] = $bw_r; } }
    $xray_bw_qry = $db->sql_query("SELECT username, SUM(bytes_sent) as bsent, SUM(bytes_received) as breceived FROM bandwidth_logs WHERE protocol LIKE 'xray_%' GROUP BY username");
    if ($xray_bw_qry) { while($xbw = $db->sql_fetchrow($xray_bw_qry)) { $xray_bw_map[$xbw['username']] = $xbw; } }
} else {
    $bw_all_qry = $db->sql_query("SELECT username, SUM(bytes_sent) as bsent, SUM(bytes_received) as breceived FROM bandwidth_logs GROUP BY username");
    if ($bw_all_qry) { while($bw_r = $db->sql_fetchrow($bw_all_qry)) { $bw_map[$bw_r['username']] = $bw_r; } }
}

$data = array();
while( $row = $db->sql_fetchrow($query) ) {
	$nestedData=array();
	$userid = $row['user_id'];
	$username = $row['user_name'];
	$password = $row['user_pass'];
	$userpass = $db->encryptor('decrypt', $password);
	$userduration = $row['duration'];
	$stat = $row['device_connected'];
	$is_online = $row['is_connected'] ?? 0;
	$active_date = $row['active_date'] ?? '0000-00-00 00:00:00';
	$is_freeze = $row['is_freeze'] ?? 0;
	
	// Get bandwidth usage from database
	$bandwidth_bytes = isset($row['bandwidth_used']) ? intval($row['bandwidth_used']) : 0;
	$bandwidth_used = formatBytes($bandwidth_bytes);
	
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

	$bytes_sent_u     = intval($row['bytes_sent'] ?? 0);
	$bytes_received_u = intval($row['bytes_received'] ?? 0);
	if ($bytes_sent_u === 0 && $bytes_received_u === 0) {
	    $ovpn_bw_row  = isset($bw_map[$username]) ? $bw_map[$username] : array('bsent'=>0,'breceived'=>0);
	    $bytes_sent_u     = intval($ovpn_bw_row['bsent']);
	    $bytes_received_u = intval($ovpn_bw_row['breceived']);
	}
	$xray_bw_row = isset($xray_bw_map[$username]) ? $xray_bw_map[$username] : array('bsent'=>0,'breceived'=>0);
	$xray_bytes  = intval($xray_bw_row['bsent'] ?? 0) + intval($xray_bw_row['breceived'] ?? 0);
	$total_user_bytes_i = $bytes_sent_u + $bytes_received_u;
	$ovpn_bytes = max(0, $total_user_bytes_i - $xray_bytes);
	$ovpn_used  = ($ovpn_bytes <= 0) ? '0 Bytes' : convertToReadableSize($ovpn_bytes);
	$xray_used  = ($xray_bytes <= 0) ? '0 Bytes' : convertToReadableSize($xray_bytes);

	if($userduration == 0){
	    $exp_label = '<span class="badge badge-danger" style="white-space:nowrap;">Expired</span>';
	}else{
		$exp_ts = strtotime($pdays . $phours . $pminutes . $pseconds);
	    $exp_label = '<span class="badge badge-primary" style="white-space:nowrap;">'.date('Y-m-d H:i:s', $exp_ts).'</span>';
	}
	$expired = ($stat == 0) ? '<span class="badge badge-primary" style="white-space:nowrap;">none</span>' : $exp_label;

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
			"draw"            => intval( $requestData['draw'] )? intval( $_REQUEST['draw'] ) : 0,
			"recordsTotal"    => intval( $totalData ),
			"recordsFiltered" => intval( $totalFiltered ),
			"data"            => ($data )
			);

while (ob_get_level() > 0) { ob_end_clean(); }
header('Content-Type: application/json');
echo json_encode($json_data);
exit;
