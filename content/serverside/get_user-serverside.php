<?php

chkSession();
if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'reseller'){
	
}else{
	header("Location: /dashboard");	
}

if(!isset($_GET['type']) || empty($_GET['type'])){
	echo '<script>alert("Error");</script>';
	$db->RedirectToURL($db->base_url());
	exit;	
}else{
$requestData= $_REQUEST;
$type = $_GET['type'];
if(empty($requestData)){
	$db->RedirectToURL($db->base_url());
	exit;	
}

$columns = array( 
    0	=> 'user_id',
	1	=> 'user_name',
	2	=> null
);

// Optimized: Use COUNT instead of SELECT *
$countSql = "SELECT COUNT(*) as total FROM users WHERE user_id!='$user_id_2' AND user_level='$type'";
if($user_id_2 != 1 && $user_level_2 != 'superadmin'){
    $countSql .= " AND upline='$user_id_2'";
}
$countQuery = $db->sql_query($countSql);
$countRow = $db->sql_fetchrow($countQuery);
$totalData = $countRow['total'];
$totalFiltered = $totalData;

// Build main query
if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
    $sql = "SELECT user_id, user_name FROM users WHERE user_id!='$user_id_2' AND user_level='$type'";
}else{
	$sql = "SELECT user_id, user_name FROM users WHERE user_id!='$user_id_2' AND upline='$user_id_2' AND user_level='$type'";
}

if( !empty($requestData['search']['value']) ) { 
	$searchValue = $db->Sanitize($requestData['search']['value']);
	$sql.=" AND ( user_id LIKE '%".$searchValue."%' OR user_name LIKE '%".$searchValue."%' ) ";
	// Recalculate filtered count
	$filterCountQuery = $db->sql_query(str_replace('SELECT user_id, user_name', 'SELECT COUNT(*) as total', $sql));
	$filterCountRow = $db->sql_fetchrow($filterCountQuery);
	$totalFiltered = $filterCountRow['total'];
}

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
	$userid = $row['user_id'];
	$username = $row['user_name'];
	
	$nestedData[] = $username;
	$nestedData[] = $username;
	$nestedData[] = $username;
	$nestedData[] = $username;
	$nestedData[] = $username;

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
}
