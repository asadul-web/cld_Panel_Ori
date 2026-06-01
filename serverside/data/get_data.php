<?php
ob_start();
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
$values = array();
if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer' || $user_level_2 == 'reseller'){
}else{
	echo "<script> swal({ title: 'Error!' , text: 'Sorry, you dont have permission to access this page.', button: false, closeOnClickOutside: false, icon: 'error' })  </script>";
	$db->RedirectToURL($db->base_url());
	exit;
}
    // Cache file for license data (6 hour cache)
    $cache_dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'cache';
    $cache_file = $cache_dir . DIRECTORY_SEPARATOR . 'get_data_cache.json';
    $cache_duration = 21600; // 6 hours
    
    // Check if cache is valid
    if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_duration) {
        $cached_data = @file_get_contents($cache_file);
        if ($cached_data) {
            if (ob_get_length()) { ob_clean(); }
            header('Content-Type: application/json');
            echo $cached_data;
            exit;
        }
    }
    
    if (!defined('LICENSE_API_URL')) {
        // No external license URL configured — local install, always active
        $statusCode = 1;
        $MSG = 'OK';
    } else {
        // External license URL — use curl
        $url = LICENSE_API_URL;
        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 3);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 2);
        curl_setopt($curl, CURLOPT_NOSIGNAL, 1);
        $resp = curl_exec($curl);
        curl_close($curl);

        $apiData = json_decode($resp, true);
        if (is_array($apiData) && isset($apiData['response']) && isset($apiData['data']) && is_array($apiData['data'])) {
            $hasActive = false; $soonest = null;
            foreach ($apiData['data'] as $it) {
                if (($it['status'] ?? '') === 'active') {
                    $hasActive = true;
                    if (!empty($it['expires_at'])) {
                        $t = strtotime($it['expires_at']);
                        if ($t && ($soonest===null || $t < $soonest)) { $soonest = $t; }
                    }
                }
            }
            $statusCode = $hasActive ? 1 : 2;
            $MSG = $hasActive ? 'OK' : 'No active license';
        } else {
            $statusCode = 1;
            $MSG = 'OK';
        }
    }
    
    if($statusCode === 1){
		$values['response'] = 1;
		$values['licmsg'] = $MSG;
    }elseif($statusCode === 2){
        $values['response'] = 2;
        $values['licmsg'] = $MSG;
    }elseif($statusCode === 3){
        $values['response'] = 3;
        $values['licmsg'] = $MSG;
    }

    // Ensure clean JSON output
    if (ob_get_length()) { ob_clean(); }
    header('Content-Type: application/json');
    $json_output = json_encode($values);
    
    // Save to cache for future requests
    @file_put_contents($cache_file, $json_output, LOCK_EX);
    
    echo $json_output;
