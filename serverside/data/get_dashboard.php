<?php
ob_start();
error_reporting(0);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
if(!($user_id_2 == 1 || in_array($user_level_2, ['superadmin','administrator','developer','reseller']))){
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['response' => 0, 'error' => 'unauthorized']);
    exit;
}

    //Get Total Resellers (optimized with COUNT)
    if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer'){
        $qry_reseller = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='reseller'");
    }else{
        $qry_reseller = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='reseller' AND user_id!='$user_id_2' AND upline='$user_id_2'");
    }
	$reseller_row = $db->sql_fetchrow($qry_reseller);
	$reseller = $reseller_row['total'];
	
	//Get Total Users (optimized with COUNT)
	if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer'){
        $qry_user = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level IN ('normal','bulk','trial')");
	}else{
	    $qry_user = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level IN ('normal','bulk','trial') AND user_id!='$user_id_2' AND upline='$user_id_2'");
	}
	$user_row = $db->sql_fetchrow($qry_user);
	$user = $user_row['total'];
	
	//Get Total Normal (optimized with COUNT)
	if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer'){
        $qry_normal = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='normal'");
	}else{
	    $qry_normal = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='normal' AND user_id!='$user_id_2' AND upline='$user_id_2'");
	}
	$normal_row = $db->sql_fetchrow($qry_normal);
	$normal = $normal_row['total'];
	
	//Get Total Bulk (optimized with COUNT)
	if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer'){
        $qry_bulk = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='bulk'");
	}else{
	    $qry_bulk = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='bulk' AND user_id!='$user_id_2' AND upline='$user_id_2'");
	}
	$bulk_row = $db->sql_fetchrow($qry_bulk);
	$bulk = $bulk_row['total'];
	
	//Get Total Trial (optimized with COUNT)
	if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer'){
        $qry_trial = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='trial'");
	}else{
	    $qry_trial = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level='trial' AND user_id!='$user_id_2' AND upline='$user_id_2'");
	}
	$trial_row = $db->sql_fetchrow($qry_trial);
	$trial = $trial_row['total'];
	
	//Get Total Server (optimized with COUNT)
    $q_server = $db->sql_query("SELECT COUNT(*) as total FROM server_list");
	$server_row = $db->sql_fetchrow($q_server);
	$servercount = $server_row['total'];
	
	if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer'){
    	if($servercount > '0'){
    	    //Get Total Online from all active servers
            $qry_online = $db->sql_query("SELECT COALESCE(SUM(online),0) as total_online FROM server_list WHERE status='1'");
        	$online_row = $db->sql_fetchrow($qry_online);
    	    $online = $online_row['total_online'] ?? 0;
    	}else{
    	    $online = '0';
    	}
	}else{
        $qry_online = $db->sql_query("SELECT COUNT(*) as total FROM users WHERE user_level IN ('normal', 'bulk', 'trial') AND active_address!='' AND user_id!='$user_id_2' AND upline='$user_id_2'");
        $online_row = $db->sql_fetchrow($qry_online);
        $online = $online_row['total'];
	}
	
	//Get Account Info - optimized with specific columns
	$qry_info = $db->sql_query("SELECT user_name, upline, credits FROM users WHERE user_id='".$user_id_2."'");
	$info_row = $db->sql_fetchrow($qry_info);	
	$my_username = $info_row['user_name'];
	$upline = $info_row['upline'];
	$my_credits = $info_row['credits'];
	
	//Get Upline Name
	$qry_info2 = $db->sql_query("SELECT user_name FROM users WHERE user_id='".$upline."'");
	$info2_row = $db->sql_fetchrow($qry_info2);
	$my_upline = isset($info2_row['user_name']) ? $info2_row['user_name'] : 'N/A';
	
	if($user_id_2 == 1){
	    $credits = '∞';
	}else{
	    $credits = $my_credits;
	}
	
	// Reseller Applications (all statuses, latest 8)
	$activity_reseller = '';
	$qry_ra = $db->sql_query("SELECT full_name AS name, business_name, status, applied_date AS item_date FROM reseller_applications ORDER BY applied_date DESC LIMIT 8");
	while($ra_row = $db->sql_fetchrow($qry_ra)) {
		$date_ts = strtotime((string)($ra_row['item_date'] ?? ''));
		$elapse = $db->time_elapsed_string($date_ts ?: time());
		$display_name = htmlspecialchars((string)(($ra_row['business_name'] ?? '') ?: ($ra_row['name'] ?? '')));
		switch($ra_row['status'] ?? '') {
			case 'pending':  $status_badge = '<span class="badge badge-warning">Pending</span>'; break;
			case 'approved': $status_badge = '<span class="badge badge-success">Approved</span>'; break;
			case 'rejected': $status_badge = '<span class="badge badge-danger">Rejected</span>'; break;
			case 'canceled': $status_badge = '<span class="badge badge-dark">Canceled</span>'; break;
			default:         $status_badge = '<span class="badge badge-light">'.htmlspecialchars((string)($ra_row['status'] ?? '')).'</span>';
		}
		$activity_reseller .= '<tr>';
		$activity_reseller .= '<td><small class="text-muted">'.$elapse.'</small></td>';
		$activity_reseller .= '<td><small>'.$display_name.'</small></td>';
		$activity_reseller .= '<td>'.$status_badge.'</td>';
		$activity_reseller .= '</tr>';
	}

	// User Requests (pending=0, approved=1, payment_pending=2, latest 8)
	$activity_user = '';
	$qry_ur = $db->sql_query("SELECT user_name AS name, CASE WHEN is_validated=0 THEN 'pending' WHEN is_validated=1 THEN 'approved' WHEN is_validated=2 THEN 'payment_pending' ELSE 'other' END AS status, regdate AS item_date FROM users WHERE user_level IN ('normal','bulk') AND mobile IS NOT NULL AND mobile != '' ORDER BY regdate DESC LIMIT 8");
	while($ur_row = $db->sql_fetchrow($qry_ur)) {
		$date_ts = strtotime((string)($ur_row['item_date'] ?? ''));
		$elapse = $db->time_elapsed_string($date_ts ?: time());
		$display_name = htmlspecialchars((string)($ur_row['name'] ?? ''));
		switch($ur_row['status'] ?? '') {
			case 'pending':         $status_badge = '<span class="badge badge-warning">Pending</span>'; break;
			case 'approved':        $status_badge = '<span class="badge badge-success">Approved</span>'; break;
			case 'payment_pending': $status_badge = '<span class="badge badge-primary" style="font-size:10px;">Payment Pending</span>'; break;
			default:                $status_badge = '<span class="badge badge-light">'.htmlspecialchars((string)($ur_row['status'] ?? '')).'</span>';
		}
		$activity_user .= '<tr>';
		$activity_user .= '<td><small class="text-muted">'.$elapse.'</small></td>';
		$activity_user .= '<td><small>'.$display_name.'</small></td>';
		$activity_user .= '<td>'.$status_badge.'</td>';
		$activity_user .= '</tr>';
	}
	//Get Activities (HTML list like htdocs8)
	$activity = '';
	$qry_activity = $db->sql_query("SELECT date, device_os, action FROM activity_logs WHERE user_id='$user_id_2' ORDER BY date DESC LIMIT 10");
	while($activity_row = $db->sql_fetchrow($qry_activity)){
		$activity_ = (string)($activity_row['action'] ?? '');
		$date_ = (string)($activity_row['date'] ?? '');
		$deviceos = (string)($activity_row['device_os'] ?? '');
		$logs_date = $date_ ? strtotime($date_) : time();
		$elapse = $db->time_elapsed_string($logs_date ?: time());
		if(stripos($activity_,'Login')!==false)                                              { $imgz='fas fa-sign-out-alt';  $colr='warning';   }
		elseif(stripos($activity_,'Added new user')!==false)                                  { $imgz='fas fa-user-plus';     $colr='success';   }
		elseif(stripos($activity_,'reseller')!==false && stripos($activity_,'Added')!==false) { $imgz='fas fa-user-tie';      $colr='info';      }
		elseif(stripos($activity_,'blocked')!==false && stripos($activity_,'unblocked')===false){ $imgz='fas fa-lock';         $colr='danger';    }
		elseif(stripos($activity_,'unblocked')!==false)                                       { $imgz='fas fa-unlock';        $colr='success';   }
		elseif(stripos($activity_,'deleted')!==false)                                         { $imgz='fas fa-user-times';    $colr='danger';    }
		elseif(stripos($activity_,'Extended')!==false)                                        { $imgz='fas fa-user-clock';    $colr='success';   }
		elseif(stripos($activity_,'credits')!==false)                                         { $imgz='fas fa-coins';         $colr='warning';   }
		elseif(stripos($activity_,'password')!==false)                                        { $imgz='fas fa-user-lock';     $colr='secondary'; }
		elseif(stripos($activity_,'bulk')!==false)                                            { $imgz='fas fa-layer-group';   $colr='info';      }
		elseif(stripos($activity_,'server')!==false)                                          { $imgz='fas fa-server';        $colr='dark';      }
		else                                                                                   { $imgz='fas fa-list-alt';      $colr='primary';   }
		$activity .= '<li class="media">';
		$activity .= '<div class="activitys-icon bg-'.$colr.' text-white shadow-'.$colr.'"><i class="'.$imgz.'" aria-hidden="true"></i></div>';
		$activity .= '<div class="media-body">';
		$activity .= '<div class="float-right text-'.$colr.' text-small">'.$elapse.'</div>';
		$activity .= '<div class="media-title text-small">'.$deviceos.'</div>';
		$activity .= '<span class="text-small text-muted">'.$activity_.'</span>';
		$activity .= '</div>';
		$activity .= '</li>';
	}
	
	//Get Servers (legacy list kept for backward compat)
	$servers = [];
    $qry_server_legacy = $db->sql_query("SELECT server_name, flag FROM server_list ORDER BY server_id DESC LIMIT 5");
	while($server_row = $db->sql_fetchrow($qry_server_legacy)){
    	$server_name = $server_row['server_name'];
    	$server_flag = $server_row['flag'];
    	$servers[] = '<li class="list-group-item d-flex justify-content-between align-items-center">'.$server_name.'<span class="flag-icon"><img src="https://flagcdn.com/'.strtolower((string)($server_flag ?? '')).'.svg" width="35" height="25" alt="flagicon"></span></li>';
	}

	// Server install history: all servers ordered by install_time DESC
	$server_cards = [];
	try {
	if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer') {
	    $qry_sc = $db->sql_query("
	        SELECT server_id, server_name, server_ip, flag, status
	        FROM server_list
	        ORDER BY server_id DESC
	    ");
	    while ($sc_row = $db->sql_fetchrow($qry_sc)) {
	        $st = intval($sc_row['status']);
	        if ($st === 1)       $status_label = 'Online';
	        elseif ($st === 99)  $status_label = 'Installing';
	        else                 $status_label = 'Offline';

	        $install_ts = !empty($sc_row['install_time']) ? strtotime($sc_row['install_time']) : null;
	        $install_fmt = $install_ts ? date('M d, Y H:i', $install_ts) : '—';
	        $install_ago = $install_ts ? $db->time_elapsed_string($install_ts) : '—';

	        $server_cards[] = [
	            'id'           => intval($sc_row['server_id']),
	            'name'         => $sc_row['server_name'],
	            'ip'           => $sc_row['server_ip'],
	            'flag'         => strtolower($sc_row['flag'] ?? ''),
	            'status'       => $st,
	            'status_label' => $status_label,
	            'install_time' => '—',
	            'install_ago'  => '—',
	        ];
	    }
	}
	} catch(Exception $e) { $server_cards = []; }
	
	//Get Panel Duration - OPTIMIZED with caching and timeout
	$cache_file = '../../cache/license_cache.json';
    $cache_time = 3600; // 1 hour cache
    
    $apiData = null;
    $statusCode = null;
    $MSG = '';
    
    // License check disabled — chkLicense() already ran via chkSession()
    $statusCode = null; $MSG = '';
    if(false && file_exists($cache_file) && (time() - filemtime($cache_file) < $cache_time)){
        $cached_data = file_get_contents($cache_file);
        $apiData = json_decode($cached_data, true);
        $statusCode = isset($apiData['status']) ? $apiData['status'] : null;
        $MSG = isset($apiData['msg']) ? $apiData['msg'] : '';
    }else{
        // Fetch from API with timeout
        $apiLink2 = $chk2;
        $api_02 = $db->decrypt_key($apiLink2);
        $linkapi2 = $db->encryptor('decrypt', $api_02);
        $lic = '&code='.$site_license;
        $apiURL = $linkapi2.$lic;
        
        $curl = curl_init($apiURL);
        curl_setopt($curl, CURLOPT_URL, $apiURL);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 3); // 3 second timeout
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 2); // 2 second connection timeout
        
        $resp = curl_exec($curl);
        $curl_error = curl_error($curl);
        curl_close($curl);
        
        if($resp && empty($curl_error)){
            $apiData = json_decode($resp, true);
            $statusCode = isset($apiData['status']) ? $apiData['status'] : null;
            $MSG = isset($apiData['msg']) ? $apiData['msg'] : '';
            
            // Save to cache
            @file_put_contents($cache_file, $resp);
        }
    }
	
	//Domain Status - OPTIMIZED with caching and timeout
	$domin = get_domain($_SERVER['SERVER_NAME']);
	if(empty($domain_created) && empty($domain_expired)){
	
    	$whois_cache_file = '../../cache/whois_cache.json';
        $whois_cache_time = 86400; // 24 hour cache for WHOIS
        
        // Check if WHOIS cache exists and is fresh
        if(file_exists($whois_cache_file) && (time() - filemtime($whois_cache_file) < $whois_cache_time)){
            $cached_whois = file_get_contents($whois_cache_file);
            $response = json_decode($cached_whois, true);
            $created_ = isset($response['result']['creation_date']) ? $response['result']['creation_date'] : '';
            $expired_ = isset($response['result']['expiration_date']) ? $response['result']['expiration_date'] : '';
        }else{
            // Fetch from WHOIS API with timeout
            $whois_api = $site_whois;
            $domin = get_domain($_SERVER['SERVER_NAME']);
            
            $curl = curl_init();
        
            curl_setopt_array($curl, array(
              CURLOPT_URL => "https://api.apilayer.com/whois/query?domain=$domin",
              CURLOPT_HTTPHEADER => array(
                "Content-Type: text/plain",
                "apikey: $whois_api"
              ),
              CURLOPT_RETURNTRANSFER => true,
              CURLOPT_ENCODING => "",
              CURLOPT_MAXREDIRS => 10,
              CURLOPT_TIMEOUT => 5, // 5 second timeout
              CURLOPT_CONNECTTIMEOUT => 3, // 3 second connection timeout
              CURLOPT_FOLLOWLOCATION => true,
              CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
              CURLOPT_CUSTOMREQUEST => "GET"
            ));
            
            $content = curl_exec($curl);
            $curl_error = curl_error($curl);
            curl_close($curl);
            
            if($content && empty($curl_error)){
                $response = json_decode($content,true);
                // Save to cache
                @file_put_contents($whois_cache_file, $content);
            }else{
                $response = array();
            }
            
            $created_ = isset($response['result']['creation_date']) ? $response['result']['creation_date'] : '';
            $expired_ = isset($response['result']['expiration_date']) ? $response['result']['expiration_date'] : '';
        }
	    
	    // Note: domain_created and domain_expired columns don't exist in site_options table
	    // Store in variables only, don't update database
	    $created = $created_;
	    $expired = $expired_;
	}else{
        
        $currentDate = date('Y-m-d h:m:s');
        
        if($currentDate > $domain_expired){ 
            // Domain expired, clear values
            $created = '';
    	    $expired = '';
        }else{
            $created = $domain_created;
    	    $expired = $domain_expired;
        }
	}
	
	// Initialize date variables
	$created_date = '';
	$expired_date = '';
	if(!empty($created)){
	    $mycreated = strtotime($created);
        $created_date = date('F d, Y \a\t h:m:s A', $mycreated);
    }
    if(!empty($expired)){
        $myexpired= strtotime($expired);
        $expired_date = date('F d, Y \a\t h:m:s A', $myexpired);
    }
    
    
	$values = array();
	$valid = true;
    
	if($info_row){
	    
	    if($statusCode === 1){
	        
	        $dur = $db->calc_time($MSG);
	        $nday = $dur['days'];
	        $nhour = $dur['hours'];
	        $nminute = $dur['minutes'];
	        
	        if($nday > 1){
	            $dday = 'Days';
	        }else{
	            $dday = 'Day';
	        }
	        
	        if($nhour > 1){
	            $dhour = 'Hours';
	        }else{
	            $dhour = 'Hour';
	        }
	        
	        if($nminute > 1){
	            $dminute = 'Minutes';
	        }else{
	            $dminute = 'Minute';
	        }
	        
	        $duration = $nday.' '.$dday.', '.$nhour.' '.$dhour.' & '.$nminute.' '.$dminute.' Left';
	        
    		$values['licdur'] = $duration;
        }elseif($statusCode === 2){
            $values['licdur'] = $MSG;
        }elseif($statusCode === 3){
            $values['licdur'] = $MSG;
        }
	    
		// Pending reseller applications
		$pr = $db->sql_query("SELECT COUNT(*) as cnt FROM reseller_applications WHERE status='pending'");
		$pr_row = $db->sql_fetchrow($pr);
		$values['pending_reseller'] = $pr_row ? (int)$pr_row['cnt'] : 0;
		// Pending user requests (is_validated=0)
		$pu = $db->sql_query("SELECT COUNT(*) as cnt FROM users WHERE is_validated=0 AND user_level IN ('normal','bulk')");
		$pu_row = $db->sql_fetchrow($pu);
		$values['pending_user'] = $pu_row ? (int)$pu_row['cnt'] : 0;

		$values['reseller'] = $reseller;
		$values['user'] = $user;
		$values['normal'] = $normal;
		$values['trial'] = $trial;
		$values['bulk'] = $bulk;
		$values['online'] = $online;
		$values['servercount'] = $servercount;
		$values['profile_username'] = $my_username;
		$values['profile_upline'] = $my_upline;
		$values['profile_credits'] = $credits;
		$values['activity'] = $activity;
		$values['activity_reseller'] = $activity_reseller;
		$values['activity_user'] = $activity_user;
		$values['servers'] = $servers;
		
		$values['domain_name'] = $domin;
		$values['domain_created'] = $created_date;
		$values['domain_expired'] = $expired_date;
		$values['server_cards'] = $server_cards;
		$values['response'] = 1;
	}else{
		$values['response'] = 2;
	}
	if($valid == false){
		$values['response'] = 0;
	}
	ob_clean();
	header('Content-Type: application/json');
	echo json_encode($values);
