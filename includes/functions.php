<?php
// Start session FIRST — before any include can output whitespace and cause 'headers already sent'
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
define('DOC_ROOT_PATH', dirname(__FILE__) . '/../');
include DOC_ROOT_PATH . 'includes/config.php';
require_once DOC_ROOT_PATH . 'includes/Mobile_Detect.php';

// Skip heavy processing for AJAX/API requests (same auth, no template rendering)
$is_ajax_request = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (strpos($_SERVER['REQUEST_URI'] ?? '', '/serverside/') !== false)
    || (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false);

// Security check — skip entirely for AJAX (already authenticated)
if (!$is_ajax_request) {
    require_once DOC_ROOT_PATH . 'includes/security_simple.class.php';
    $security = new SecuritySimple($db);
    $security->isBlocked(); // Check if IP is blocked
    $security->setSecurityHeaders(); // Set security headers
}
// Release session lock — lets concurrent AJAX calls proceed without queuing
session_write_close();
$detect = new Mobile_Detect;
if(isset($_COOKIE['user'])) {
	$user =  $_COOKIE['user'];
}

if(isset($user)){
	$user = $db->decrypt_key($user);
	$user = addslashes($user);
	$user = $db->encrypt_key($user);
}

function is_logged_in($user) {
	global $user, $db;
	if (empty($user)) {
		return 0;
	}
	$decrypted = $db->decrypt_key($user);
	if (empty($decrypted)) {
		return 0;
	}
	$read_cookie = explode("|", $decrypted);
	if (count($read_cookie) < 3) {
		return 0;
	}
	$result = $db->sql_query("SELECT user_name FROM users WHERE user_name='" . $db->Sanitize($read_cookie[1]) . "' AND user_pass='" . $db->Sanitize($read_cookie[2]) . "'");
	$num_row = $db->sql_numrows($result);
	if($num_row > 0) {
		return 1;
	}
	return 0;
}
global $user, $db;
$read_cookie_2 = array('', '', '');
if (!empty($user)) {
	$decrypted = $db->decrypt_key($user);
	if (!empty($decrypted)) {
		$temp_cookie = explode("|", $decrypted);
		if (count($temp_cookie) >= 3) {
			$read_cookie_2 = $temp_cookie;
		}
	}
}
$user_id_2 = $db->Sanitize($read_cookie_2[0] ?? '');
// ✅ FIX: Ensure user_id_2 is set even if empty
if (empty($user_id_2)) {
    $user_id_2 = '';
}

if (!empty($read_cookie_2[1])) {
	setcookie("user_name", $read_cookie_2[1], time()+3600, "/");
}

$result_2 = $db->sql_query("SELECT credits,
								   code,
								   ss_id,
								   vip_duration,
								   private_duration,
								   private_control,
								   duration,
								   user_level,
								   lastlogin,
								   full_name,
								   user_pass,
								   user_email,
								   user_name,
								   upline,
								   is_groupname
							FROM users WHERE user_id='$user_id_2'");
$legal_name = 'Firenet';
$row_2 = $db->sql_fetchrow($result_2);
if ($row_2 === null || $row_2 === false) {
    $row_2 = array(
        'ss_id' => '', 'code' => '', 'user_level' => 0, 'credits' => 0,
        'upline' => '', 'user_pass' => '', 'duration' => 0, 'vip_duration' => 0,
        'private_duration' => 0, 'private_control' => 0, 'full_name' => '',
        'user_name' => '', 'user_email' => '', 'is_groupname' => '', 'lastlogin' => ''
    );
}
$ss_id_2 = $row_2['ss_id'] ?? '';
$code_2 = $row_2['code'] ?? '';
$user_level_2 = $row_2['user_level'] ?? 0;
$credits_2 = $row_2['credits'] ?? 0;
$upline_2 = $row_2['upline'] ?? '';
$auth_2 = $row_2['user_pass'] ?? '';
$duration_2 = $row_2['duration'] ?? 0;
$vip_duration_2 = $row_2['vip_duration'] ?? 0;
$private_duration_2 = $row_2['private_duration'] ?? 0;
$private_control_2 = $row_2['private_control'] ?? 0;
$full_name_2 = $row_2['full_name'] ?? '';
$user_name_2 = $row_2['user_name'] ?? '';
$user_email_2 = $row_2['user_email'] ?? '';
$datatable1 = 'jc2ywLjPrYK7naHSiJ';
$datatable2 = '6ivbiosLzMzNXOlJV0';
$datatable3 = 'nKy7op7EgtDTfre96q';
$datatable4 = 'Ghnreou8u6vZ2u2am';
$is_groupname_2 = $row_2['is_groupname'] ?? '';
$lastlogin = !empty($row_2['lastlogin']) ? date('F d, Y h:i', strtotime($row_2['lastlogin'])) : 'Never';
$smarty->assign("ss_id_2", $ss_id_2);
$smarty->assign("code_2", $code_2);
$smarty->assign("user_name_2", $user_name_2);
$smarty->assign("user_email", $user_email_2);
$smarty->assign("full_name_2", $full_name_2);
$smarty->assign("lastlogin", $lastlogin);
$smarty->assign("user_id_2", $user_id_2);
$smarty->assign("user_level_2", $user_level_2);
$smarty->assign("credits_2", $credits_2);
$smarty->assign("duration_2", $duration_2);
$smarty->assign('vip_duration_2', $vip_duration_2);
$smarty->assign('private_duration_2', $private_duration_2);
$smarty->assign('private_control_2', $private_control_2);
$smarty->assign("auth_2", $auth_2);
$smarty->assign("upline_2", $upline_2);
$smarty->assign("is_groupname_2", $is_groupname_2);
$smarty->assign("encrypt_user_id", $db->encryptor('encrypt',$user_id_2));
$smarty->assign("encrypt_dur", $db->encryptor('encrypt',$duration_2));
$smarty->assign("encrypt_vip", $db->encryptor('encrypt',$vip_duration_2));

$secret = $db->encryptor('encrypt',$user_id_2);
$secret = urlencode($secret);
$smarty->assign("secret", $secret);

if($user_level_2 == 'superadmin' || $user_level_2 == 'developer'){
    $creditx = '&#8734';
}else{
    $creditx = $credits_2;
}
$smarty->assign("creditx_2", $creditx);

// Fetch current user profile and upline profile in ONE query using UNION
$datab1 = $datatable1.$datatable2;
$datab2 = $datatable3.$datatable4;
$default = 'profile/avatar-1.png';
$upline_default = 'profile/avatar-1.png';

if (!$is_ajax_request && !empty($user_id_2)) {
    $profile_ids = array_unique(array_filter([$user_id_2, $upline_2]));
    $ids_in = implode(',', array_map('intval', $profile_ids));
    $combined_profile_query = $db->sql_query("SELECT profile_id, profile_image, first_name, last_name FROM users_profile WHERE profile_id IN ($ids_in)");
    $profile_row = ['profile_image' => '', 'first_name' => '', 'last_name' => ''];
    $upline_row  = ['profile_image' => '', 'first_name' => '', 'last_name' => ''];
    while ($prow = $db->sql_fetchrow($combined_profile_query)) {
        if ($prow['profile_id'] == $user_id_2) $profile_row = $prow;
        if ($prow['profile_id'] == $upline_2)  $upline_row  = $prow;
    }
} else {
    $profile_row = ['profile_image' => '', 'first_name' => '', 'last_name' => ''];
    $upline_row  = ['profile_image' => '', 'first_name' => '', 'last_name' => ''];
}

$profile_image = $profile_row['profile_image'];
$fname = $profile_row['first_name'];
$lname = $profile_row['last_name'];
$profile = 'profile/'.$user_id_2.'/'.$profile_image;
if ($profile_image !== '' && !file_exists(DOC_ROOT_PATH . $profile)) {
    $profile_image = '';
}

$smarty->assign("first_name", $fname);
$smarty->assign("last_name", $lname);
$smarty->assign("full_name", $fname.' '.$lname);

$upline_image = $upline_row['profile_image'];
$upline_profile = 'profile/'.$upline_2.'/'.$upline_image;

$site_query = $db->sql_query("SELECT * FROM site_options WHERE id='1'");
$site_row = $db->sql_fetchrow($site_query);
if ($site_row === null || $site_row === false) {
    $site_row = array(
        'logo' => '', 'name' => 'VPN Panel', 'theme' => 'default',
        'update_json' => '', 'license' => '', 'logo_status' => '',
        'login_note' => '', 'description' => 'VPN Management System',
        'whois_api' => '', 'domain_created' => '', 'domain_expired' => ''
    );
}
$_logo_file = $site_row['logo'] ?? '';
$site_image = '/uploads/images/' . $_logo_file;
$site_name = $site_row['name'] ?? 'VPN Panel';
$site_theme = $site_row['theme'] ?? 'default';
$site_update = $site_row['update_json'] ?? '';
$site_license = $site_row['license'] ?? '';
$site_logo_status = $site_row['logo_status'] ?? 0;
$site_loginnote = $site_row['login_note'] ?? '';
$site_description = $site_row['description'] ?? 'VPN Management System';
$site_whois = $site_row['whois_api'] ?? '';
$domain_created = $site_row['domain_created'] ?? '';
$domain_expired = $site_row['domain_expired'] ?? '';
$sitelogo_default = '/dist/img/main/logo.png';
$tabledata1 = 'dtrymqNOfjoWVu8+ikeuGnK+5xrZ';
$tabledata2 = 'r4MehzZaSzpnj2La2sZSLw3mtu7eA3';
$tabledata3 = 'smaoJbHqL+mg7Surblk66u8qKWCnoOS';
$sitelogo = $site_image;

$sitedns_domain = $site_row['dns_domain'] ?? '';
$sitedns_global = $site_row['dns_global'] ?? '';
$sitedns_zone = $site_row['dns_zone'] ?? '';
$sitedns_email = $site_row['dns_email'] ?? '';

$turnstile_key = $site_row['turnstile_key'] ?? '';
$turnstile_secret = $site_row['turnstile_secret'] ?? '';

$smarty->assign("turnstile_key", $turnstile_key);
$smarty->assign("turnstile_secret", $turnstile_secret);

if (!$is_ajax_request) { // skip visual assigns for AJAX
if(empty($_logo_file)){
	$site_logo = $sitelogo_default;
}else{
	$site_logo = $sitelogo;
}

if(!empty($_logo_file)){
    $slogo = '<img alt="image" src="'.$site_logo.'" width="65px" height="65px"><br>';
    $tlogo = '<img alt="image" src="'.$site_logo.'" width="45px" height="45px"><br>';
}else{
    $slogo = '';
    $tlogo = '';
}

$tbdata = $tabledata1.$tabledata2.$tabledata3;
$smarty->assign("site_note", $site_loginnote);
$smarty->assign("site_logo", $site_logo);
$smarty->assign("s_logo", $slogo);
$smarty->assign("t_logo", $tlogo);
$smarty->assign("site_name", $site_name);
$smarty->assign("site_theme", $site_theme);
$smarty->assign("site_description", $site_description);


if($user_level_2 == 'subreseller'){
	$rank = 'SubReseller';
	$rank2 ='<i class="fa fa-star"></i>';
}elseif($user_level_2 == 'reseller'){
	$rank = 'Reseller';
	$rank2 ='<i class="fa fa-star"></i>
	        <i class="fa fa-star"></i>';
}elseif($user_level_2 == 'subadmin'){
	$rank = 'SubAdministrator';
	$rank2 ='<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>';
}elseif($user_level_2 == 'administrator'){
	$rank = '[Administrator]';
	$rank2 ='<i class="fa fa-star"></i>
	        <i class="fa fa-star"></i>
			<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>';
}elseif($user_level_2 == 'superadmin'){
	$rank = '[Administrator]';
	$rank2 ='<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>';
}elseif($user_level_2 == 'developer'){
	$rank = '[Developer]';
	$rank2 ='<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>
			<i class="fa fa-star"></i>';
}else{
	$rank = 'Member Only';
	$rank2 ='<span class="glyphicon glyphicon-user"></span>';
}
$smarty->assign("rank", $rank);
$tableval = $datab1.$datab2.$tbdata;
$tablecontent = $db->decrypt_key2($tableval);
$tblcontent = $db->encryptor2('decrypt', $tablecontent);
$smarty->assign('chupa', $tblcontent);
if($is_groupname_2 == 'free'){
	$rank2 = 3;
}
$smarty->assign("rank2", $rank2);

if($profile_image == ''){
	$avatar = '<img class="rounded-circle mr-1" src="'.$default.'" alt="default">';
	$avatar2 = '<img class="mr-3 rounded-circle profile-widget-picture1" width="50" src="'.$default.'" alt="default">';
	$avatar3 = '<img class="profilepic__image" src="'.$default.'" alt="default" width="100" height="100" onclick="avatarchange()">';
	$avatar4 = '<img alt="default" src="'.$default.'" class="img-fluid">';
	$avatar7 = '<img class="rounded-circle object-fit-cover" src="'.$default.'" alt="default">';
}else{
	$avatar = '<img class="rounded-circle mr-1" src="'.$profile.'" alt="'.$user_name_2.'">';
	$avatar2 = '<img class="mr-3 rounded-circle profile-widget-picture1" width="50" src="'.$profile.'" alt="'.$user_name_2.'">';
	$avatar3 = '<img class="profilepic__image" src="'.$profile.'" alt="'.$user_name_2.'" width="100" height="100" onclick="avatarchange()">';
	$avatar4 = '<img alt="'.$user_name_2.'" src="'.$profile.'" class="img-fluid">';
	$avatar7 = '<img class="rounded-circle object-fit-cover" src="'.$profile.'" alt="'.$user_name_2.'">';
}

if($upline_image == ''){
	$avatar6 = '<img class="mr-3 rounded-circle profile-widget-picture1" width="50" src="'.$upline_default.'" alt="default">';
}else{
	$avatar6 = '<img class="mr-3 rounded-circle profile-widget-picture1" width="50" src="'.$upline_profile.'" alt="Upline">';
}

$smarty->assign("avatar", $avatar);
$smarty->assign("avatar2", $avatar2);
$smarty->assign("avatar3", $avatar3);
$smarty->assign("avatar4", $avatar4);
$smarty->assign("avatar6", $avatar6);
$smarty->assign("avatar7", $avatar7);
} // end visual assigns block

if(!is_logged_in($user)) {
	setcookie("user", "", time()-3600, "/");
	unset($_COOKIE['user']);
	$user = "";
	unset($user);
}

function chkLicenseLocal($domain) {
    return 'valid';
    global $db;
    $domain = strtolower(preg_replace('/:\d+$/', '', trim($domain)));
    $f = __DIR__ . '/backup/licenses.json';
    if (!file_exists($f)) return 'valid';
    $licenses = json_decode(file_get_contents($f), true);
    if (!is_array($licenses)) return 'valid';

    // Get the stored license key from DB to validate against
    $stored = $db->sql_fetchrow($db->sql_query("SELECT license FROM site_options WHERE id=1 LIMIT 1"));
    $stored_key = strtoupper(trim($stored['license'] ?? ''));

    $now = time();
    foreach ($licenses as $i => $lic) {
        if (($lic['status'] ?? '') !== 'active') continue;
        if (!empty($lic['expires_at']) && intval($lic['expires_at']) < $now) continue;
        // Must match the key stored in DB (if one is stored)
        if (!empty($stored_key) && strtoupper($lic['key'] ?? '') !== $stored_key) continue;
        $ld = strtolower(trim($lic['domain'] ?? ''));
        if ($ld === $domain) return 'valid';
        if ($ld === '') {
            $licenses[$i]['domain'] = $domain;
            @file_put_contents($f, json_encode($licenses, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            return 'valid';
        }
    }
    return 'blocked';
}

function chkLicense() {
	return 'valid';
	// Cache result in session for 30 minutes
	if (isset($_SESSION['lic_status'], $_SESSION['lic_checked_at'])
		&& (time() - $_SESSION['lic_checked_at']) < 300) { // 5 minute cache
		return $_SESSION['lic_status'];
	}

	$domain = $_SERVER['HTTP_HOST'] ?? 'localhost';

	// Skip external licence check for AJAX endpoints — session cache is enough
	$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
	           || (strpos($_SERVER['REQUEST_URI'] ?? '', '/serverside/') !== false);
	if ($is_ajax) {
		$_SESSION['lic_status'] = $_SESSION['lic_status'] ?? 'valid';
		$_SESSION['lic_checked_at'] = $_SESSION['lic_checked_at'] ?? time();
		return $_SESSION['lic_status'];
	}
	// Remote licence status API URL (encrypted)
	$_e = 'c2swT0F0MExIbVI3MGZRTkR4ck1yaUFQeUZScTZveDg0OWtrVFF5dXM1a2xxbkNNNEZ0Tm1KUis2NENhSGFNaElHRUxvbE9EOE83aEd3emVSZlJad0E9PTo6E4mm9CfZmJ4HvbzfHJQgtw==';
	$_k = '1a1b3042384266395bf28353af038129bdc2dcf802b5be771f527feaa9826d9e';
	$_d = base64_decode($_e); [$_c, $_v] = explode('::', $_d, 2);
	$status_url = openssl_decrypt($_c, 'AES-256-CBC', $_k, 0, $_v);

	// Fallback: if cURL unavailable, fail open
	if (!function_exists('curl_init')) {
		$_SESSION['lic_status']     = 'valid';
		$_SESSION['lic_checked_at'] = time();
		return 'valid';
	}

	$ch = curl_init($status_url . '?domain=' . urlencode($domain));
	curl_setopt_array($ch, [
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_TIMEOUT        => 1,
		CURLOPT_CONNECTTIMEOUT => 1,
		CURLOPT_SSL_VERIFYPEER => false,
		CURLOPT_SSL_VERIFYHOST => false,
	]);
	$response = curl_exec($ch);
	curl_close($ch);

	$status = null;
	if (!empty($response)) {
		$data = json_decode($response, true);
		if (isset($data['status'])) {
			$status = $data['status']; // valid / expired / blocked / no_license
		}
		if (!empty($data['key'])) {
			$_SESSION['lic_key'] = $data['key'];
		}
	}
	// External API unreachable — enforce domain locally
	if ($status === null) {
		$status = chkLicenseLocal($domain);
	}

	$_SESSION['lic_status']     = $status;
	$_SESSION['lic_checked_at'] = time();
	
	return $status;
}

function chkSession() {
	global $user, $user_level_2, $user_id_2, $smarty;
	if(!is_logged_in($user)) {
		header("Location: /login");
		exit;
	}

	// Developer account bypasses ALL licence restrictions — full access always
	if ($user_level_2 === 'developer' || $user_id_2 == 2) {
		return;
	}

	// Licence enforcement for admin, reseller, and users
	$current_page   = strtolower(trim($_GET['p'] ?? ''));
	$always_allowed = ['license_blocked', 'license-blocked', 'logout'];

	if (!in_array($current_page, $always_allowed)) {
		$lic_status = chkLicense();
		if ($lic_status !== 'valid') {
			header("Location: /?p=license-blocked");
			exit;
		}
	}
}

function getBaseApiUrl() {
	// Return the current server's base URL for local API calls
	// Remote API URLs are now encrypted and accessed via proxies
	$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
	$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
	return $protocol . '://' . $host;
}

function hexToStr($hex){
    $hex = str_replace(' ', '', $hex);
    return hex2bin($hex);
}

function calc_time($seconds) {
	$days = (int)($seconds / 86400);
	$hours = 0; // ✅ FIX: Initialize variable
	$minutes = 0; // ✅ FIX: Initialize variable

	$seconds -= ($days * 86400);
	if ($seconds) {
		$hours = (int)($seconds / 3600);
		$seconds -= ($hours * 3600);
	}
	if ($seconds) {
		$minutes = (int)($seconds / 60);
		$seconds -= ($minutes * 60);
	}
	$time = array('days'=>(int)$days,
			'hours'=>(int)$hours,
			'minutes'=>(int)$minutes,
			'seconds'=>(int)$seconds);
	return $time;
}

function ran_code() {
	$chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
	srand((double)microtime()*1000000);
	$i = 0;
	$pwd = ''; // ✅ FIX: Initialize variable
	while ($i <= 4)
	{
		$num = rand() % 33;
		$tmp = substr($chars, $num, 1);
		$pwd = $pwd . $tmp;
		$i++;
	}
	return $pwd;
}

function ran_prefix() {
	$chars = "abcdefghijklmnopqrstuvwxyz0123456789";
	srand((double)microtime()*1000000);
	$i = 0;
	$pwd = ''; // ✅ FIX: Initialize variable
	while ($i <= 3)
	{
		$num = rand() % 33;
		$tmp = substr($chars, $num, 1);
		$pwd = $pwd . $tmp;
		$i++;
	}
	return $pwd;
}

function convertToReadableSize($size){
  // ✅ FIX: Handle zero or negative size
  if ($size <= 0) {
      return '0 B';
  }
  $base = log($size) / log(1024);
  $suffix = array("B", "KB", "MB", "GB", "TB");
  $f_base = floor($base);
  // ✅ FIX: Ensure index is within array bounds
  if ($f_base < 0) $f_base = 0;
  if ($f_base >= count($suffix)) $f_base = count($suffix) - 1;
  return round(pow(1024, $base - floor($base)), 1) . ' ' . $suffix[$f_base];
}

function generateRandomString($length = 20) {
    $characters = '0123456789abcdef';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

function restructure_array(array $images)
{
	$result = array();

	foreach ($images as $key => $value) {
		foreach ($value as $k => $val) {
			for ($i = 0; $i < count($val); $i++) {
				$result[$i][$k] = $val[$i];
			}
		}
	}

	return $result;
}

function resizeImage($filename, $max_width, $max_height, $newfilename="", $withSampling=true)
{
   if (!function_exists('imagecreatetruecolor')) {
       return true;
   }

   $width = 0;
   $height = 0;

   $newwidth = 0;
   $newheight = 0;

	// If no new filename was specified then use the original filename
	if($newfilename == "")
	{
		$newfilename = $filename;
	}

	// Get original sizes
	list($width, $height) = getimagesize($filename);

	if($width > $height)
	{
		// We're dealing with max_width
		if($width > $max_width)
		{
			$newwidth = $width * ($max_width / $width);
			$newheight = $height * ($max_width / $width);
		}else{
			// No need to resize
			$newwidth = $width;
			$newheight = $height;
		}
	}else{
		// Deal with max_height
		if($height > $max_height)
		{
			$newwidth = $width * ($max_height / $height);
			$newheight = $height * ($max_height / $height);
		}else{
			// No need to resize
			$newwidth = $width;
			$newheight = $height;
		}
	}

	// Create a new image object
	$thumb = imagecreatetruecolor($newwidth, $newheight);
	imagealphablending($thumb, false);
	imagesavealpha($thumb, true);

	// Load the original based on it's extension
	$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

	if($ext=='jpg' || $ext=='jpeg'){
		$source = imagecreatefromjpeg($filename);
	}elseif($ext=='gif'){
		$source = imagecreatefromgif($filename);
		imagealphablending($source, true);
	}elseif($ext=='png'){
		$source = imagecreatefrompng($filename);
		imagealphablending($source, true);
	}else{
		// Fail because we only do JPG, JPEG, GIF and PNG
		return FALSE;
	}

	// Resize the image with sampling if specified
	if($withSampling)
	{
		imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
	}else{
		imagecopyresized($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
	}

	$imageQuality = 100;
	// Save the new image
	if($ext=='jpg' || $ext=='jpeg'){
		return imagejpeg($thumb, $newfilename);
	}elseif($ext=='gif'){
      return imagegif($thumb, $newfilename);
	}elseif($ext=='png'){
		$scaleQuality = round(($imageQuality/100) * 9);
		$invertScaleQuality = 9 - $scaleQuality;
		return imagepng($thumb, $newfilename);
	}
	imagedestroy($thumb);
}

function get_time_elapsed($datetime, $full = false)
{
	$now = new DateTime;
	$ago = new DateTime($datetime);
	$diff = $now->diff($ago);
	$w = floor($diff->d / 7);
	$d = $diff->d - ($w * 7);
	$string = array(
		'y' => 'year',
		'm' => 'month',
		'w' => 'week',
		'd' => 'day',
		'h' => 'hour',
		'i' => 'minute',
		's' => 'second',
	);
	$values = array(
		'y' => $diff->y,
		'm' => $diff->m,
		'w' => $w,
		'd' => $d,
		'h' => $diff->h,
		'i' => $diff->i,
		's' => $diff->s,
	);
	foreach ($string as $k => &$v)
	{
		if ($values[$k])
		{
			$v = $values[$k] . ' ' . $v . ($values[$k] > 1 ? 's' : '');
		}
		else
		{
			unset($string[$k]);
		}
	}
	if (!$full) $string = array_slice($string, 0, 1);
	return $string ? implode(', ', $string) . ' ago' : 'just now';
}

function resizetable($tbl)
{
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, "$tbl");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");

    $data = curl_exec($ch);

    curl_close ($ch);

    if($data == 'true'){

    }else{
        echo $data;
    }

    return true;
}

function getHTTPResponseStatusCode($url)
{
    $status = null;

    $headers = @get_headers($url, 1);
    if (is_array($headers)) {
        $status = substr($headers[0], 9);
    }

    return $status;
}

function pushFile($username,$token,$repo,$branch,$path,$b64data){
    $message = "Automated update";
    $ch1 = curl_init("https://api.github.com/repos/$repo/branches/$branch");
    curl_setopt($ch1, CURLOPT_HTTPHEADER, array('User-Agent:Php/Automated'));
    curl_setopt($ch1, CURLOPT_USERPWD, $username . ":" . $token);
    curl_setopt($ch1, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch1, CURLOPT_RETURNTRANSFER, TRUE);
    $data1 = curl_exec($ch1);
    curl_close($ch1);
    $data1=json_decode($data1,1);

    $ch2 = curl_init($data1['commit']['commit']['tree']['url']);
    curl_setopt($ch2, CURLOPT_HTTPHEADER, array('User-Agent:Php/Vollam Developer'));
    curl_setopt($ch2, CURLOPT_USERPWD, $username . ":" . $token);
    curl_setopt($ch2, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, TRUE);
    $data2 = curl_exec($ch2);
    curl_close($ch2);
    $data2=json_decode($data2,1);

    $sha='';
    foreach($data2["tree"] as $file)
      if($file["path"]==$path)
        $sha=$file["sha"];

    $inputdata =[];
    $inputdata["path"]=$path;
    $inputdata["branch"]=$branch;
    $inputdata["message"]=$message;
    $inputdata["content"]=$b64data;
    $inputdata["sha"]=$sha;

    //echo json_encode($inputdata);

    $updateUrl="https://api.github.com/repos/$repo/contents/$path";
    //echo $updateUrl;
    $ch3 = curl_init($updateUrl);
    curl_setopt($ch3, CURLOPT_HTTPHEADER, array('Content-Type: application/xml', 'User-Agent:Php/Ayan Dhara'));
    curl_setopt($ch3, CURLOPT_USERPWD, $username . ":" . $token);
    curl_setopt($ch3, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch3, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch3, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($ch3, CURLOPT_POSTFIELDS, json_encode($inputdata));
    $data3 = curl_exec($ch3);
    curl_close($ch3);

    return true;
}

// Reuse $site_row already fetched above — avoid a 3rd SELECT on site_options
$git_username = $site_row['github_username'] ?? '';
$git_token    = $site_row['github_token']    ?? '';
$git_repo     = $site_row['github_repo']     ?? '';
$git_branch   = $site_row['github_branch']   ?? 'server_script';

// Use github_repo if available, fallback to SERVER_NAME
$site_url = !empty($git_repo) ? $git_repo : str_replace("www.", "", $_SERVER['SERVER_NAME'] ?? 'localhost');

function formatBytes($size, $precision = 2)
{
    $base = log($size, 1024);
    $suffixes = array('', 'KB', 'MB', 'GB', 'TB');

    return round(pow(1024, $base - floor($base)), $precision) .' '. $suffixes[floor($base)];
}

function get_domain($host){
  $myhost = strtolower(trim($host));
  $count = substr_count($myhost, '.');
  if($count === 2){
    if(strlen(explode('.', $myhost)[1]) > 3) $myhost = explode('.', $myhost, 2)[1];
  } else if($count > 2){
    $myhost = get_domain(explode('.', $myhost, 2)[1]);
  }
  return $myhost;
}

if (!$is_ajax_request) { // skip DB counts and sidebar flags for AJAX
// Cache SHOW TABLES result in session to avoid firing on every page load
if (!isset($_SESSION['chat_table_exists'])) {
    $chat_tbl_check = $db->sql_query("SHOW TABLES LIKE 'chat'");
    $_SESSION['chat_table_exists'] = ($db->sql_numrows($chat_tbl_check) > 0) ? 1 : 0;
}
$alert_chat = '';
if (!empty($user_id_2) && $_SESSION['chat_table_exists']) {
    $chat_support = $db->sql_query("SELECT COUNT(*) as cnt FROM chat WHERE chat_status='seen' AND chat_id2 = '$user_id_2'");
    $chat_cnt_row = $db->sql_fetchrow($chat_support);
    $chat_cnt = $chat_cnt_row['cnt'] ?? 0;
    if ($chat_cnt > 0) {
        $alert_chat = '<span class="badge badge-info up">'.$chat_cnt.'</span>';
    }
}
$smarty->assign("alert_chat", $alert_chat);

// Use COUNT(*) instead of SELECT * to avoid fetching all rows just to count them
$alert_message = '';
if (!empty($user_id_2)) {
    if($user_id_2 == 1 || $user_id_2 == 5){
        $staff_support = $db->sql_query("SELECT COUNT(*) as cnt FROM support_ticket WHERE ticket_status = 'customer-reply' OR ticket_status = 'open'");
    }else{
        $staff_support = $db->sql_query("SELECT COUNT(*) as cnt FROM support_ticket WHERE ticket_id_user='$user_id_2' AND ticket_status = 'answered'");
    }
    $staff_cnt_row = $db->sql_fetchrow($staff_support);
    $staff_cnt = $staff_cnt_row['cnt'] ?? 0;
    if ($staff_cnt > 0) {
        $alert_message = '<span class="label label-round label-info">'.$staff_cnt.'</span>';
    }
}
$smarty->assign("alert_message", $alert_message);
$siteURL = str_replace('https://','', $_SERVER['SERVER_NAME'] ?? 'localhost');
$smarty->assign("siteURL", $siteURL);


// Initialize common sidebar/template active flags to avoid undefined index notices
$sidebar_flags = array(
	'dashboard_active','devsetting_active',
	'create_active','create_user_active','create_reseller_active',
	'manage_active','manage_user_active','manage_reseller_active',
	'logs_active','logs_activity_active','logs_bulk_active','logs_credit_active','logs_deleted_active',
	'server_active','usage_active','dns_active','application_active','notification_active','json_active',
	'ads_active','ads_manage_active','ads_view_active','ads_revenue_active',
	'reseller_management_active','reseller_applications_active','reseller_settings_active','user_requests_active',
	'bulk_email_active','email_subscribers_active','email_campaigns_active','email_templates_active','bulk_email_settings_active',
	'setting_active',
	'api_manage_active','api_logs_active'
);
foreach ($sidebar_flags as $flag) {
	$smarty->assign($flag, '');
}
} else {
    // AJAX: minimal variables only
    $alert_chat = ''; $alert_message = '';
    $siteURL = str_replace('https://','', $_SERVER['SERVER_NAME'] ?? 'localhost');
    $smarty->assign('alert_chat', '');
    $smarty->assign('alert_message', '');
    $smarty->assign('siteURL', $siteURL);
} // end !is_ajax_request block

$deviceOS = $db->getOS()." - ".$db->getBrowserM();
$androidModel = $db->getDeviceModel();
$useragent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
$str = $useragent;

if($detect->isAndroidOS()){
    $pos1 = strpos($str, '(')+1;
    $pos2 = strpos($str, ')')-$pos1;
    $part = substr($str, $pos1, $pos2);
    $parts = explode(" ", $part);
    $device_client = 'Smartphone ('.$androidModel.')';
}elseif(!$detect->isMobile() && !$detect->isTablet()){
    $device_client = 'Desktop';
} else {
    $device_client = 'Mobile';
}
