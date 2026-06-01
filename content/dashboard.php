<?php
// ✅ FIX: Ensure functions.php is loaded before calling chkSession
if (!function_exists('chkSession')) {
    require_once __DIR__ . '/../includes/functions.php';
}
chkSession();

// Initialize variables
$download = array();
$download2 = array();

#Reseller (optimized with COUNT)
$reseller_result = $db->sql_query("SELECT COUNT(*) as count FROM users WHERE is_groupname='reseller' AND user_id!='".$user_id_2."'");
$reseller_row = $db->sql_fetchrow($reseller_result);
$reseller = $reseller_row['count'] ?? 0;
$smarty->assign("reseller", $reseller);

$reseller_result2 = $db->sql_query("SELECT COUNT(*) as count FROM users WHERE is_groupname='reseller' AND user_id!='".$user_id_2."' AND upline='".$user_id_2."'");
$reseller_row2 = $db->sql_fetchrow($reseller_result2);
$reseller_ = $reseller_row2['count'] ?? 0;
$smarty->assign("reseller_", $reseller_);

if (!empty($user)) {
    $decrypted = $db->decrypt_key($user);
    if (!empty($decrypted)) {
        $read_cookie = explode("|", $decrypted);
        if (count($read_cookie) >= 3) {
            $userdata = $db->sql_query("SELECT * FROM users WHERE user_name='" . $db->Sanitize($read_cookie[1]) . "' AND user_pass='" . $db->Sanitize($read_cookie[2]) . "'");
        } else {
            $read_cookie = array('', '', '');
            $userdata = null;
        }
    } else {
        $read_cookie = array('', '', '');
        $userdata = null;
    }
} else {
    $read_cookie = array('', '', '');
    $userdata = null;
}
$user_row = $userdata ? $db->sql_fetchrow($userdata) : null;
if ($user_row === null || $user_row === false) {
    $user_row = array(
        'user_id' => '', 'user_name' => '', 'credits' => 0, 'user_level' => 'user',
        'duration' => 0, 'vip_duration' => 0, 'private_duration' => 0
    );
}

//List Of Notices (limit to last 10 for performance)
$query = $db->sql_query("SELECT * FROM download ORDER BY download_date DESC LIMIT 10");
while($download_row = $db->sql_fetchrow($query)){
	$id = $download_row['id'];
	$title = nl2br($download_row['download_title']);
	$msg = nl2br($download_row['download_msg']);
	$network = $download_row['download_network'];
	$dt = date("F d, Y h:i:s", strtotime($download_row['download_date']));
	$file = $db->base_url() . '_uploads/'.$download_row['download_file'];
	if($download_row['download_file'] == ""){
		$DLfiles = "";
	}else{
		$DLfiles = "<a class='text-white' href='".$file."'>Click Here to DOWNLOAD</a>";
	}

	// Initialize variables
	$ico = '';
	$ttl = '';
	$icon = 'mdi mdi-help';

	if($download_row['download_network'] == 'NOTICE'){
	    $ico = 'icon-success';
	    $ttl = 'text-success';
	}else
	if($download_row['download_network'] == 'UPDATE'){
	    $ico = 'icon-primary';
	    $ttl = 'text-primary';
	}

	if($download_row['download_device'] == 'ANDROID'){
	    $icon = 'mdi mdi-android';
	}else
	if($download_row['download_device'] == 'IOS'){
	    $icon = 'mdi mdi-apple';
	}else
	if($download_row['download_device'] == 'WINDOWS'){
	    $icon = 'mdi mdi-windows';
	}else
	if($download_row['download_device'] == 'CONFIG'){
	    $icon = 'mdi mdi-folder-network-outline';
	}else
	if($download_row['download_device'] == 'OTHERS'){
	    $icon = 'mdi mdi-shield-check';
	}

	$download[]  = '<i class="'.$icon.' '.$ico.'"></i>';
	$download[]  = '<div class="time-item">';
	$download[]  = '<div class="item-info">';
	$download[]  = '<div class="d-flex justify-content-between align-items-center">';
	$download[]  = '<h6 class="m-0 '.$ttl.'">'.$title.'</h6>';
	$download[]  = '<span class="text-muted">'.$dt.'</span>';
	$download[]  = '</div>';

	$download[]  = '<p class="text-muted mt-3">';
	$download[]  = ''.$msg.'';
	$download[]  = '</p>';

    $download[]  = '<div>';
    $download[]  = '<span class="badge badge-soft-secondary text-secondary">'.$DLfiles.'</span>';
    $download[]  = '</div>';
    $download[]  = '</div>';
    $download[]  = '</div>';

    $download2[]  = '<div class="d-flex justify-content-between align-items-start align-items-sm-center mb-4 flex-column flex-sm-row">';
    $download2[]  = '<div class="left d-flex ">';
    $download2[]  = '<div class="icon icon-lg shadow mr-3 text-gray"><i class="fab fa-dropbox"></i></div>';
    $download2[]  = '<div class="text">';
    $download2[]  = '<h6 class="mb-0 d-flex align-items-center"> <span>'.$title.'</span>&nbsp<span class="small">['.$dt.']</span></h6><small class="text-gray">'.$msg.'</small>';
    $download2[]  = '<p>';
    $download2[]  = '<span class="badge badge-primary">'.$DLfiles.'</span>';
    $download2[]  = '</p>';
    $download2[]  = '</div>';
    $download2[]  = '</div>';
    $download2[]  = '</div>';
}

$smarty->assign('download', $download);
$smarty->assign('download2', $download2);

$qry = $db->sql_query("SELECT maintenance_status FROM site_options WHERE id='1'");
$maintenance_row = $db->sql_fetchrow($qry);
// ✅ FIX: Initialize array if null/false
if ($maintenance_row === null || $maintenance_row === false) {
    $maintenance_row = array('maintenance_status' => '0');
}
$maintenance = $maintenance_row['maintenance_status'] ?? '0';

// Read global notice directly from licence API (no cache — always fresh)
$mainte = '';
$is_admin = ($user_id_2 == '1' || $user_level_2 == 'superadmin' || $user_level_2 == 'administrator');

if ($is_admin) {
    $_enc = 'bCt1TVhKck9Bd0tNMTYxR3lLTDdEWTBtVDlFZmVZNkxWQmh6aWozSVNDNW93bC9oZ1dJV3FnUHk4OGE4eEJ5RjJQYkozZkNvN1lnMEl0am10VHFGVkE9PTo6u5xTV0xZGUMYO/9D9dmWxQ==';
    $_key = '1a1b3042384266395bf28353af038129bdc2dcf802b5be771f527feaa9826d9e';
    $_dec = base64_decode($_enc);
    [$_e, $_iv] = explode('::', $_dec, 2);
    $_api_url = openssl_decrypt($_e, 'AES-256-CBC', $_key, 0, $_iv);
    $_ch2 = curl_init($_api_url);
    curl_setopt_array($_ch2, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'VPNPanel/2.0',
    ]);
    $_raw = curl_exec($_ch2);
    curl_close($_ch2);
    if ($_raw !== false && !empty($_raw)) {
        $_nd = @json_decode($_raw, true);
        if (isset($_nd['data']['active']) && $_nd['data']['active'] === true && !empty($_nd['data']['message'])) {
            $mainte .= '<div class="alert alert-success alert-dismissible fade show" role="alert">';
            $mainte .= '<strong><i class="fas fa-bullhorn"></i> Notice</strong><br>';
            $mainte .= $_nd['data']['message'];
            $mainte .= '<button type="button" class="close" data-dismiss="alert">&times;</button>';
            $mainte .= '</div>';
        }
    }
}

// Maintenance notice fallback
if (empty($mainte) && $maintenance == '1') {
    $mainte .= '<div class="alert alert-warning" role="alert">';
    $mainte .= '<marquee><strong><i class="fas fa-bullhorn"></i> NOTICE</strong> : We are conducting maintenance. VPN connections might be interrupted. Thank you!</marquee>';
    $mainte .= '</div>';
}

$smarty->assign('mainte', $mainte);
$smarty->assign('dashboard_active', 'active');

$smarty->display("dashboard.tpl");
