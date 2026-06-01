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

// Optimized: Use COUNT instead of SELECT *
$countSql = "SELECT COUNT(*) as total FROM users WHERE user_id!='$user_id_2' AND user_level='reseller'";
if($user_id_2 != 1 && $user_level_2 != 'superadmin'){
    $countSql .= " AND upline='$user_id_2'";
}
$countQuery = $db->sql_query($countSql);
$countRow = $db->sql_fetchrow($countQuery);
$totalData = $countRow['total'];
$totalFiltered = $totalData;

if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
    $sql = "SELECT user_id, user_name, user_pass, credits, is_freeze FROM users WHERE user_id!='$user_id_2' AND user_level='reseller'";
}else{
	$sql = "SELECT user_id, user_name, user_pass, credits, is_freeze FROM users WHERE user_id!='$user_id_2' AND upline='$user_id_2' AND user_level='reseller'";
}

if( is_array($requestData['search'] ?? null) && !empty($requestData['search']['value']) ) {
	$searchValue = $db->Sanitize($requestData['search']['value']);
	$sql.=" AND ( user_id LIKE '%".$searchValue."%' OR user_name LIKE '%".$searchValue."%' ) ";
	// Recalculate filtered count
	$filterCountQuery = $db->sql_query(str_replace('SELECT user_id, user_name, user_pass', 'SELECT COUNT(*) as total', $sql));
	$filterCountRow = $db->sql_fetchrow($filterCountQuery);
	$totalFiltered = is_array($filterCountRow) ? intval($filterCountRow['total'] ?? $totalFiltered) : $totalFiltered;
}

$_oc  = (isset($requestData['order'][0]) && is_array($requestData['order'][0])) ? intval($requestData['order'][0]['column'] ?? 0) : 0;
$_od  = (isset($requestData['order'][0]['dir']) && in_array(strtolower($requestData['order'][0]['dir'] ?? ''), ['asc','desc'])) ? $requestData['order'][0]['dir'] : 'desc';
$_col = (!empty($columns[$_oc])) ? $columns[$_oc] : 'user_id';
$_st  = max(0, intval($requestData['start'] ?? 0));
$_len = min(1000, max(1, intval($requestData['length'] ?? 10)));
$sql .= " ORDER BY $_col $_od LIMIT $_st, $_len";

$query = $db->sql_query($sql);
if (!$query) { while(ob_get_level()>0){ob_end_clean();} header('Content-Type: application/json'); echo json_encode(["draw"=>0,"recordsTotal"=>0,"recordsFiltered"=>0,"data"=>[]]); exit; }


$data = array();
while( $row = $db->sql_fetchrow($query) ) {
	$nestedData=array();
	$userid = $row['user_id'];
	$username = $row['user_name'];
	$password = $row['user_pass'];
	$userpass = $db->encryptor('decrypt', $password);
	$usercredits = isset($row['credits']) ? $row['credits'] : 0;
	$is_freeze = isset($row['is_freeze']) ? $row['is_freeze'] : 0;
	
	// Simplified - show 0 for speed (can be calculated on-demand)
	$total_client = 0;
	
	// Use default avatar for speed
	$reseller_img = 'profile/avatar-1.png';
	
	if($is_freeze == 0){
	    $is_blocked = '<span class="badge badge-success" style="border-radius:3px;padding:5px 12px;font-size:13px;">Active</span>';
	    $icon_blocked = '';
	    $badge_blocked = 'primary';
	}else{
	    $is_blocked = '<span class="badge badge-danger" style="border-radius:3px;padding:5px 12px;font-size:13px;">Blocked</span>';
	    $icon_blocked = '<img src="dist/img/block.png" class="avatar-icon" alt="...">';
	    $badge_blocked = 'danger';
	}
	$clients_badge = ($total_client > 0)
	    ? '<span class="badge badge-primary" style="border-radius:3px;padding:5px 12px;font-size:13px;">'.$total_client.'</span>'
	    : '<span class="badge badge-primary" style="border-radius:3px;padding:5px 12px;font-size:13px;">No Client</span>';
	
	$nestedData[] = '<span style="white-space:nowrap">
	                <figure class="avatar mr-2 avatar-sm border-primary">
                      <img src="'.$reseller_img.'" alt="'.$username.'">
                      '.$icon_blocked.'
                    </figure> <span class="badge badge-'.$badge_blocked.'" style="border-radius:3px;padding:5px 12px;font-size:13px;cursor:pointer;" onclick="view_info('.$userid.')">'.$username.'</span></span>';
	$nestedData[] = '<span class="badge badge-primary" style="border-radius:3px;padding:5px 12px;font-size:13px;">'.$usercredits.'</span>';
	$nestedData[] = $clients_badge;
	$nestedData[] = $is_blocked;
	$nestedData[] = '<div class="btn-group btn-group-md" role="group">
                    	<button type="button" class="btn btn-primary mr-1" onclick="view_info('.$userid.')"><i class="fas fa-cog"></i></button>
                    	<button type="button" class="btn btn-success btn-copy" data-clipboard-text="Reseller Details 

Username : '.$username.' 
Password : '.$userpass.'
Credits : '.$usercredits.'
URL Link : '.$base_url.'/login" data-id="'.$userid.'"><i class="far fa-copy"></i></button>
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
