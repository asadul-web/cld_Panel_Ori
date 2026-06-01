<?php

chkSession();
if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
	
}else{
	header("Location: /dashboard");	
}

$requestData= $_REQUEST;
if(empty($requestData)){
	$db->RedirectToURL($db->base_url());
	exit;	
}

$columns = array( 
    0	=> 'host_name',
	1	=> 'domain_name',
	2   => 'ip_address'
);

$sql = "SELECT * FROM dns WHERE 1=1";

// Get total records count
$totalDataQuery = $db->sql_query("SELECT * FROM dns") or die();
$totalData = $db->sql_numrows($totalDataQuery);

if( !empty($requestData['search']['value']) ) { 
	$searchValue = $db->Sanitize($requestData['search']['value']);
	$sql.=" AND ( host_name LIKE '%".$searchValue."%' "; 
	$sql.=" OR domain_name LIKE '%".$searchValue."%' ";
	$sql.=" OR ip_address LIKE '%".$searchValue."%' ) ";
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
	$dns_id = $row['dns_id'];
	$record_id = $row['record_id'];
	$host_name = $row['host_name'];
	$cf_domain = $row['domain_name'];
	$cloudflaredomain = $db->decrypt_key2($cf_domain);
	$domain_name = $db->encryptor2('decrypt', $cloudflaredomain);
	$ip_address = $row['ip_address'];
	$host = $host_name.'.'.$domain_name;
	
	$nestedData[] = '<figure class="avatar avatar-sm"><img src="/dist/img/cloudflare.png" alt="nameicon"></figure><strong> '.$host_name.'.'.$domain_name.'</strong>';
	$nestedData[] = '<figure class="avatar avatar-sm"><img src="/dist/img/ip.png" alt="nameicon"></figure><strong> '.$ip_address.'</strong>';
	$nestedData[] = '<div class="btn-group btn-group-md" role="group">
                    	<button type="button" class="btn btn-outline-primary btn-dns-update" data-identifier="'.$record_id.'" data-hostname="'.$host.'"><i class="fas fa-edit"></i></button>
                    	<button type="button" class="btn btn-outline-danger btn-dns-delete" data-identifier="'.$record_id.'" data-hostname="'.$host.'"><i class="fas fa-trash-alt"></i></button>
                    </div>';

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
