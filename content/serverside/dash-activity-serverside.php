<?php

chkSession();
if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'reseller'){
	
}else{
	header("Location: /dashboard");	
}

$requestData= $_REQUEST;
if(empty($requestData)){
	$db->RedirectToURL($db->base_url());
	exit;	
}

$columns = array( 
	0	=> 'date', 
	1	=> 'action',
	2	=> 'device_client',
	3	=> null
);

$sql = "SELECT id, user_id, date, action, ipaddress, device_os, device_client FROM activity_logs";
$query = $db->sql_query($sql) or die();
$totalData = $db->sql_numrows($query);
$totalFiltered = $totalData;
	$sql = "SELECT id, user_id, date, action, ipaddress, device_os, device_client FROM activity_logs WHERE 1=1 AND user_id='$user_id_2'";

if( !empty($requestData['search']['value']) ) { 
	$searchValue = $db->Sanitize($requestData['search']['value']);
	$sql.=" AND ( date LIKE '%".$searchValue."%' "; 
	$sql.=" OR device_client LIKE '%".$searchValue."%' ";
	$sql.=" OR action LIKE '%".$searchValue."%' ) ";
}

$query = $db->sql_query($sql) or die();
$totalFiltered = $db->sql_numrows($query);
$_oc  = (isset($requestData['order'][0]) && is_array($requestData['order'][0])) ? intval($requestData['order'][0]['column'] ?? 0) : 0;
$_od  = (isset($requestData['order'][0]['dir']) && in_array(strtolower($requestData['order'][0]['dir'] ?? ''), ['asc','desc'])) ? $requestData['order'][0]['dir'] : 'asc';
$_col = (!empty($columns[$_oc])) ? $columns[$_oc] : reset($columns);
$_st  = max(0, intval($requestData['start'] ?? 0));
$_len = min(1000, max(1, intval($requestData['length'] ?? 10)));
$sql.=" ORDER BY $_col $_od LIMIT $_st, $_len";

$query = $db->sql_query($sql) or die();


$data = array();
while( $row = $db->sql_fetchrow($query) ) {
	$nestedData=array();
	$id = $row['id'];
	$uid = $row['user_id'];
	$date_ = $row['date'];
	$logs_date = strtotime($date_);
	$elapse = $db->time_elapsed_string($logs_date);
	$action = $row['action'];
	$ipaddress = $row['ipaddress'];
	$deviceos = $row['device_os'];
	$deviceclient = $row['device_client'];
	
	$nestedData[] = '<span class="badge badge-primary">'.$elapse.'</span>';
	$nestedData[] = $deviceos;
	$nestedData[] = $action;

	$data[] = $nestedData;	
}

$json_data = array(
			"draw"            => intval( $requestData['draw'] )? intval( $_REQUEST['draw'] ) : 0,
			"recordsTotal"    => intval( $totalData ),
			"recordsFiltered" => intval( $totalFiltered ),
			"data"            => ($data )
			);

if (ob_get_length()) { ob_clean(); }
header('Content-Type: application/json');
echo json_encode($json_data);
