<?php
mysqli_report(MYSQLI_REPORT_OFF);
ob_start();
error_reporting(0);
chkSession();
if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
	
}else{
	header("Location: /dashboard");	
}

$requestData= $_POST;
if(empty($requestData)){
	$db->RedirectToURL($db->base_url());
	exit;	
}

$columns = array( 
    0	=> 'server_id',
	1	=> 'server_name',
	2	=> 'server_ip',
	3	=> 'server_id'
);

$sql = "SELECT * FROM server_list";
$query = $db->sql_query($sql) or die();
$totalData = $db->sql_numrows($query);
$totalFiltered = $totalData;

$sql = "SELECT * FROM server_list WHERE 1=1";

if( isset($requestData['search']) && is_array($requestData['search']) && !empty($requestData['search']['value']) ) {
	$_sv = $db->Sanitize($requestData['search']['value']);
	$sql.=" AND ( server_id LIKE '%".$_sv."%' OR server_name LIKE '%".$_sv."%' OR server_ip LIKE '%".$_sv."%' ) ";
}

$query = $db->sql_query($sql);
$totalFiltered = $query ? $db->sql_numrows($query) : 0;
$_oc  = (isset($requestData['order'][0]) && is_array($requestData['order'][0])) ? intval($requestData['order'][0]['column'] ?? 0) : 0;
$_od  = (isset($requestData['order'][0]['dir']) && in_array(strtolower($requestData['order'][0]['dir'] ?? ''), ['asc','desc'])) ? $requestData['order'][0]['dir'] : 'desc';
$_col = (!empty($columns[$_oc])) ? $columns[$_oc] : 'server_id';
$_st  = max(0, intval($requestData['start'] ?? 0));
$_len = min(1000, max(1, intval($requestData['length'] ?? 10)));
$sql .= " ORDER BY $_col $_od LIMIT $_st, $_len ";

$query = $db->sql_query($sql);
if (!$query) { while(ob_get_level()>0){ob_end_clean();} header('Content-Type: application/json'); echo json_encode(["draw"=>0,"recordsTotal"=>0,"recordsFiltered"=>0,"data"=>[]]); exit; }

$data = array();
while( $row = $db->sql_fetchrow($query) ) {
	$nestedData=array();
	$server_id = $row['server_id'];
	$server_name = $row['server_name'];
	$server_ip = $row['server_ip'];
	$server_flag = $row['flag'];
	$protocol = $row['protocol'];
	$status = $row['status'];
	
	$online = $row['online'];
	$online2 = $row['hysteria_online'];
	$online3 = $row['ssh_online'];
	$total_online = $online + $online2 + $online3;
	
	if($status == 1){
	    $stat = 'Active';
	    $server_icon = 'checked';
	    $disab = '';
	    $servstat = 'online';
	}elseif($status == 0){
	    $stat = 'Inactive';
	    $server_icon = 'cancel';
	    $disab = 'disabled';
	    $servstat = 'busy';
	}elseif($status == 98){
	    $stat = 'Restarting';
	    $server_icon = 'synchronize';
	    $disab = 'disabled';
	    $servstat = 'offline';
	}elseif($status == 99){
	    $stat = 'Installing';
	    $server_icon = 'tools';
	    $disab = 'disabled';
	    $servstat = 'away';
	}else{
	    $stat = 'Inactive';
	    $server_icon = 'cancel';
	    $disab = 'disabled';
	    $servstat = 'busy';
	}
	
$protocols = [
    'debian_icon' => [
        1  => 'OpenVPN AIO',
        2  => 'Hysteria (UDP)',
        3  => 'Hysteria Free',
        4  => 'OpenConnect (HTTP)',
        5  => 'OpenConnect (WS)',
        6  => 'OpenConnect (WS+SSL)',
        7  => 'OpenVPN (HTTP)',
        8  => 'OpenVPN (WS)',
        9  => 'OpenVPN (WS+SSL)',
        10 => 'Psiphon',
        11 => 'SocksIP (UDP)',
        12 => 'SSH (HTTP)',
        13 => 'SSH (SlowDNS)',
        14 => 'SSH (WS)',
        15 => 'SSH (WS+SSL)',
        17 => 'XRAY VLESS',
    ],
];

$service = 'undefined';
$os_icon = 'cancel';

foreach ($protocols as $icon => $services) {
    if (isset($services[$protocol])) {
        $service = $services[$protocol];
        $os_icon = $icon;
        break;
    }
}
    
   $nestedData[] = '<div class="custom-checkbox custom-control">
                    <input type="checkbox" class="custom-control-input checkbox-child" value="'.$server_ip.'" id="select-this-'.$db->encryptor('encrypt',$server_id).'" data-chk="chk[]" name="chk[]" data-selectid="'.$db->encryptor('encrypt',$server_id).'">
                    <label for="select-this-'.$db->encryptor('encrypt',$server_id).'" class="custom-control-label">&nbsp;</label>
                    </div>';
    
    
	$nestedData[] = '<figure class="avatar avatar-sm"><img src="/dist/img/world-globe.png" alt="servericon"><i class="avatar-presence '.$servstat.'"></i></figure> <strong>'.strtoupper($server_name).'</strong>';
	$nestedData[] = '<figure class="avatar avatar-sm"><img src="/dist/img/'.$os_icon.'.png" alt="osicon"></figure> <strong>'.strtoupper($service).'</strong>';
	$nestedData[] = '<figure class="avatar avatar-sm"><img src="/dist/img/'.$server_icon.'.png" alt="onlineicon"></figure> <strong>'.strtoupper($stat).' - <i class="fas fa-users"></i> '.$total_online.'</strong>';
	$nestedData[] = '<figure class="avatar avatar-sm"><img src="/dist/img/flags/'.strtolower($server_flag).'.svg" alt="flagicon"></figure> <strong>'.$server_ip.'</strong>';
	$nestedData[] = '<div class="btn-group btn-group-md" role="group">
                    <button type="button" class="btn btn-primary mr-1 btn-server-stats" data-ip="'.$server_ip.'" data-name="'.$server_name.'" data-type="'.strtoupper($service).'" '.$disab.'><i class="fas fa-info-circle"></i></button>
                    <button type="button" class="btn btn-primary mr-1 btn-server-restart " id="restart-btn-'.$db->encryptor('encrypt',$server_id).'" data-type="'.strtoupper($service).'" data-ip="'.$server_ip.'" data-name="'.$server_name.'" '.$disab.'><i class="fas fa-retweet"></i></button>
                    <button type="button" class="btn btn-warning mr-1 btn-server-ssh" data-ip="'.$server_ip.'" data-name="'.$server_name.'" title="Edit SSH Credentials"><i class="fas fa-key"></i></button>
                    <button type="button" class="btn btn-danger btn-server-delete" id="delete-btn-'.$db->encryptor('encrypt',$server_id).'" data-type="'.strtoupper($service).'" data-ip="'.$server_ip.'" data-name="'.$server_name.'"><i class="fas fa-trash-alt"></i></button>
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
