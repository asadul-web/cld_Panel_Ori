<?php
chkSession();
if($user_id_2 == 2 || $user_level_2 == 'developer'){
	
}else{
	header("Location: /dashboard");	
}

// Get base URL from saved config or current domain
$base_url = getBaseApiUrl();

// New MySQL-based Licence System API endpoints
$api_endpoints = [
	'notice_link' => $base_url . '/licence-system/api/notice/global.php',
	'popup_notice' => $base_url . '/licence-system/api/notice/popup.php',
	'license_verify' => $base_url . '/licence-system/api/licence/verify.php',
	'validate_license' => $base_url . '/serverside/data/validate_license_new.php',
	
	// Legacy endpoints (kept for backward compatibility - will proxy to new system)
	'notice_api_legacy' => $base_url . '/serverside/data/notice_proxy.php',
	'popup_notice_legacy' => $base_url . '/serverside/data/popup_notice_proxy.php'
];

$smarty->assign('devsetting_active', 'active');
$smarty->assign('api_endpoints', $api_endpoints);
$smarty->assign('base_url_full', $base_url);
$smarty->display("developer-settings.tpl");
