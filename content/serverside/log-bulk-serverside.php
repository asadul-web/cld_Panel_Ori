<?php

chkSession();
if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'reseller'){
	
}else{
	header("Location: /dashboard");	
}


$requestData= $_REQUEST;
$type = isset($_GET['type']) ? $_GET['type'] : '';
if(empty($requestData)){
	$db->RedirectToURL($db->base_url());
	exit;	
}

$columns = array( 
    0	=> 'regdate'
);

// Get total count first
if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
    $count_sql = "SELECT COUNT(DISTINCT user_group) as total FROM users WHERE user_level='bulk' AND user_group>0";
}else{
    $count_sql = "SELECT COUNT(DISTINCT user_group) as total FROM users WHERE user_level='bulk' AND user_group>0 AND upline='$user_id_2'";
}
$count_query = $db->sql_query($count_sql);
$count_row = $db->sql_fetchrow($count_query);
$totalData = $count_row['total'];

if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
    $sql = "SELECT * FROM users WHERE 1=1 AND user_level='bulk' AND user_group>0 GROUP BY user_group";
}else{
    $sql = "SELECT * FROM users WHERE 1=1 AND user_level='bulk' AND user_group>0 AND upline='$user_id_2' GROUP BY user_group";
}

if( !empty($requestData['search']['value']) ) { 
	$searchValue = $db->Sanitize($requestData['search']['value']);
	$sql.=" AND ( regdate LIKE '%".$searchValue."%' ) ";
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
	$regdate = $row['regdate'];
	$usergroup = $row['user_group'];
	$userupline = $row['upline'];
	$userprefix = $row['username_prefix'];
	
	if($userprefix == ''){
	    $prefix = 'null';
	}else{
	    $prefix = $userprefix;
	}
	
	$total_qry = $db->sql_query("SELECT user_name FROM users WHERE user_group='$usergroup'");
	$totaluser = $db->sql_numrows($total_qry);
	
	$upline_qry = $db->sql_query("SELECT user_name FROM users WHERE user_id='$userupline'");
    $upline_row = $db->sql_fetchrow($upline_qry);
    $upline = $upline_row['user_name'];
	
	$nestedData[] = '<span class="badge badge-primary">'.$regdate.'</span>';
	$nestedData[] = '<span class="badge badge-info">'.$upline.'</span>';
	$nestedData[] = '<span class="badge badge-warning">'.$prefix.'</span>';
	$nestedData[] = '<span class="badge badge-success">'.$totaluser.'</span>';
	$nestedData[] = '<a class="btn btn-outline-primary btn-sm" href="/api/export.php?exportmode=csv&amp;ugroup='.$usergroup.'&rdate='.$regdate.'" target="_blank"><i class="fas fa-file-download"></i> CSV</a>
	                <a class="btn btn-outline-primary btn-sm" href="/api/export.php?exportmode=txt&amp;ugroup='.$usergroup.'&rdate='.$regdate.'" target="_blank"><i class="fas fa-file-alt"></i> TXT</a>
	                <button type="button" class="btn btn-sm btn-outline-primary btn-delete-bulk" data-prefix="'.$prefix.'" data-group="'.$usergroup.'"><i class="far fa-trash-alt"></i> DELETE</button>';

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
