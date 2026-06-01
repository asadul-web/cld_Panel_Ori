<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
$values = array();
if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
}else{
	echo "<script> swal({ title: 'Error!' , text: 'Sorry, you dont have permission to access this page.', button: false, closeOnClickOutside: false, icon: 'error' })  </script>";
	$db->RedirectToURL($db->base_url());
	exit;
}
    $servername = $db->Sanitize(trim($_POST['servername']));
    $serverip = $db->Sanitize(trim($_POST['serverip']));
    $serverpass = $db->Sanitize(trim($_POST['serverpass']));
    $serverpass_raw = trim($_POST['serverpass']); // raw for SSH auth (Sanitize may escape special chars)
    $serveruser = $db->Sanitize(trim($_POST['serveruser']));
    
    $serverport = intval($db->Sanitize(trim($_POST['serverport'] ?? '22'))) ?: 22;
    $servertype = $db->Sanitize(trim($_POST['servertype']));
    
    $servercustomtcp = $db->Sanitize(trim($_POST['servercustomtcp'] ?? ''));
    $servercustomudp = $db->Sanitize(trim($_POST['servercustomudp'] ?? ''));
    $servercustomssl = $db->Sanitize(trim($_POST['servercustomssl'] ?? ''));
    $servercustomvless = $db->Sanitize(trim($_POST['servercustomvless'] ?? '')); // Fix undefined index
    $servercustomntls = $db->Sanitize(trim($_POST['servercustomntls'] ?? ''));
    $serverobfs = $db->Sanitize(trim($_POST['serverobfs'] ?? ''));
    $serverauthstr = $db->Sanitize(trim($_POST['serverauthstr'] ?? ''));
    
    $hysteriatype = $db->Sanitize(trim($_POST['hysteriatype'] ?? ''));
    
    // Initialize domain variables
    $SUB_DOMAIN = '';
    $NS_DOMAIN = '';
    $SUB_DOMAIN_ID = '';
    $NS_DOMAIN_ID = '';
    // For Xray server types (16/17), auto-generate subdomain via Cloudflare (no manual input needed)
    if (in_array(($_POST['servertype'] ?? ''), ['16', '17'])) {
        $dns_query_xray = $db->sql_query("SELECT dns_domain, dns_global, dns_zone, dns_email FROM site_options WHERE id='1'");
        $dns_row_xray   = $db->sql_fetchrow($dns_query_xray);
        if (!empty($dns_row_xray['dns_zone'])) {
            $xray_dns_domain = $db->encryptor2('decrypt', $db->decrypt_key2($dns_row_xray['dns_domain']));
            $xray_dns_zone   = $db->encryptor2('decrypt', $db->decrypt_key2($dns_row_xray['dns_zone']));
            $xray_dns_global = $db->encryptor2('decrypt', $db->decrypt_key2($dns_row_xray['dns_global']));
            $xray_dns_email  = $db->encryptor2('decrypt', $db->decrypt_key2($dns_row_xray['dns_email']));
            $xray_dnshost    = ran_prefix();
            $xray_ch = curl_init();
            $xray_apiURL = json_encode(['type' => 'A', 'name' => $xray_dnshost, 'content' => $_POST['serverip'] ?? '', 'ttl' => 1, 'proxied' => false]);
            curl_setopt($xray_ch, CURLOPT_URL, "https://api.cloudflare.com/client/v4/zones/$xray_dns_zone/dns_records/");
            curl_setopt($xray_ch, CURLOPT_POSTFIELDS, $xray_apiURL);
            curl_setopt($xray_ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($xray_ch, CURLOPT_HTTPHEADER, [
                'X-Auth-Email: ' . $xray_dns_email,
                'X-Auth-Key: '   . $xray_dns_global,
                'Content-Type: application/json'
            ]);
            $xray_cf_content  = curl_exec($xray_ch);
            curl_close($xray_ch);
            $xray_cf_response = json_decode($xray_cf_content, true);
            if (!empty($xray_cf_response['success'])) {
                $SUB_DOMAIN    = $xray_dnshost . '.' . $xray_dns_domain;
                $SUB_DOMAIN_ID = $xray_cf_response['result']['id'] ?? '';
            }
        }
    }

    // For SSH SlowDNS server types (13=debian_ssh_slowdns, 15=debian_ssh_wsssl), auto-create A + NS records via Cloudflare
    if (in_array(($_POST['servertype'] ?? ''), ['13', '15'])) {
        $dns_row_ssh = $db->sql_fetchrow($db->sql_query("SELECT dns_domain, dns_global, dns_zone, dns_email FROM site_options WHERE id='1'"));
        $ssh_cf_zone = $ssh_cf_global = $ssh_cf_email = $ssh_cf_domain = '';
        if (!empty($dns_row_ssh['dns_zone'])) {
            $ssh_cf_domain = $db->encryptor2('decrypt', $db->decrypt_key2($dns_row_ssh['dns_domain']));
            $ssh_cf_zone   = $db->encryptor2('decrypt', $db->decrypt_key2($dns_row_ssh['dns_zone']));
            $ssh_cf_global = $db->encryptor2('decrypt', $db->decrypt_key2($dns_row_ssh['dns_global']));
            $ssh_cf_email  = $db->encryptor2('decrypt', $db->decrypt_key2($dns_row_ssh['dns_email']));
        }
        // Also check cloudflare_domains table for multi-domain support
        if (empty($ssh_cf_zone)) {
            $cf_multi = $db->sql_query("SELECT * FROM cloudflare_domains WHERE is_active=1 LIMIT 1");
            if ($cf_multi && ($cf_mrow = $db->sql_fetchrow($cf_multi))) {
                $ssh_cf_domain = $db->encryptor2('decrypt', $db->decrypt_key2($cf_mrow['domain_name']));
                $ssh_cf_zone   = $db->encryptor2('decrypt', $db->decrypt_key2($cf_mrow['zone_id']));
                $ssh_cf_global = $db->encryptor2('decrypt', $db->decrypt_key2($cf_mrow['global_api']));
                $ssh_cf_email  = $db->encryptor2('decrypt', $db->decrypt_key2($cf_mrow['email']));
            }
        }
        if (!empty($ssh_cf_zone)) {
            $ssh_prefix    = 'ns' . ran_prefix();
            $ssh_ns_host   = $ssh_prefix . '.' . $ssh_cf_domain;   // ns{prefix}.domain.com  (A record)
            $ssh_t_host    = 't'  . substr($ssh_prefix, 2) . '.' . $ssh_cf_domain;  // t{prefix}.domain.com  (NS record)
            $ssh_server_ip = $_POST['serverip'] ?? '';
            $cf_hdr = [
                'X-Auth-Email: ' . $ssh_cf_email,
                'X-Auth-Key: '   . $ssh_cf_global,
                'Content-Type: application/json',
            ];
            // Step 1: A record  ns{prefix}.domain.com → server IP
            $ch_a = curl_init("https://api.cloudflare.com/client/v4/zones/{$ssh_cf_zone}/dns_records/");
            curl_setopt_array($ch_a, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode(['type'=>'A','name'=>$ssh_ns_host,'content'=>$ssh_server_ip,'ttl'=>1,'proxied'=>false]),
                CURLOPT_RETURNTRANSFER => 1,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_HTTPHEADER     => $cf_hdr,
            ]);
            $a_resp = json_decode(curl_exec($ch_a), true);
            curl_close($ch_a);
            $ssh_a_id = $a_resp['result']['id'] ?? '';
            // Step 2: NS record  t{prefix}.domain.com → ns{prefix}.domain.com
            $ch_ns = curl_init("https://api.cloudflare.com/client/v4/zones/{$ssh_cf_zone}/dns_records/");
            curl_setopt_array($ch_ns, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode(['type'=>'NS','name'=>$ssh_t_host,'content'=>$ssh_ns_host,'ttl'=>1]),
                CURLOPT_RETURNTRANSFER => 1,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_HTTPHEADER     => $cf_hdr,
            ]);
            $ns_resp = json_decode(curl_exec($ch_ns), true);
            curl_close($ch_ns);
            if (!empty($a_resp['success']) && !empty($ns_resp['success'])) {
                $NS_DOMAIN    = $ssh_t_host;
                $NS_DOMAIN_ID = $ns_resp['result']['id'] ?? '';
                $SUB_DOMAIN_ID = $ssh_a_id;
            }
        }
    }
    
    // API v2 architecture: no SSH needed
    $sshConnect = true;
    $sshAuth = true;
    
    $key = $db->encryptor('decrypt', $_POST['_key']);
	$get_key = $db->Sanitize($key);
    
    // Getting country code
    $query = @unserialize(file_get_contents('http://ip-api.com/php/'.$serverip));
    if($query && $query['status'] == 'success') {
        $countryCode = $query['countryCode'];
    }else{
        $countryCode = 'PH';
    }

// Map $servertype values to $service (ONLY scripts in VPN Server Script folder)
$serviceMap = [
    '1'  => 'debian_aio',
    '2'  => 'debian_hysteria',
    '3'  => 'debian_hysteria_free',
    '4'  => 'debian_openconnect_http',
    '5'  => 'debian_openconnect_ws',
    '6'  => 'debian_openconnect_wsssl',
    '7'  => 'debian_openvpn_http',
    '8'  => 'debian_openvpn_ws',
    '9'  => 'debian_openvpn_wsssl',
    '10' => 'debian_psiphon',
    '11' => 'debian_socksip',
    '12' => 'debian_ssh_http',
    '13' => 'debian_ssh_slowdns',
    '14' => 'debian_ssh_ws',
    '15' => 'debian_ssh_wsssl',
    '16' => 'debian_xray',
    '17' => 'debian_xray_vless',
];

// Use map or fallback to 'na'
$service = isset($serviceMap[$servertype]) ? $serviceMap[$servertype] : 'na';

// Map hysteria_type
$hysteriaMap = [
    '1' => 'default',
    '2' => 'zivpn',
];

$hysteriatype = isset($hysteriaMap[$hysteriatype]) ? $hysteriaMap[$hysteriatype] : ($hysteriatype ?: 'default');

    
    if(isset($_POST['submitted'])  == 'add_server'){
        $valid = true;

        
        if(isset($serviceMap[$servertype])){
            if(empty($servername)){
            	$errormsg[] = '<li>Enter server name.</li>';
                $valid = false;
            }
            
            if(empty($serverip)){
            	$errormsg[] = '<li>Enter server ip.</li>';
                $valid = false;
            }
            
            if(!preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\z/', $serverip)){
                $errormsg[] = '<li>Invalid server ip.</li>';
                $valid = false;
            }
            
            if(!$sshConnect){
                $errormsg[] = '<li>Maybe your server is down or Wrong server information!</li>';
                $valid = false;
            }
            
            if(!$sshAuth){
                $errormsg[] = '<li>Server authentication failed!</li>';
                $valid = false;
            }
            
            if(empty($serverpass)){
            	$errormsg[] = '<li>Enter server pass.</li>';
                $valid = false;
            }
            
            if(empty($serveruser)){
            	$errormsg[] = '<li>Enter server user.</li>';
                $valid = false;
            }
            
            if(empty($serverport)){
            	$errormsg[] = '<li>Enter server port.</li>';
                $valid = false;
            }
            
            if(empty($servertype)){
            	$errormsg[] = '<li>Enter server type.</li>';
                $valid = false;
            }
            
            //Custom Ports Here
            $skipPortValidation = in_array($servertype, ['2', '3', '4', '5', '6', '10', '11', '12', '13', '14', '15', '16', '17']);
            
            if(!$skipPortValidation && empty($servercustomtcp)){
            	$errormsg[] = '<li>Enter custom tcp port.</li>';
                $valid = false;
            }
            
            if(!$skipPortValidation && empty($servercustomudp)){
                $errormsg[] = '<li>Enter custom udp port.</li>';
                $valid = false;
            }
            
            if(!$skipPortValidation && empty($servercustomssl)){
                $errormsg[] = '<li>Enter custom ssl port.</li>';
                $valid = false;
            }
            
            if(!$skipPortValidation && empty($serverobfs)){
                $errormsg[] = '<li>Enter custom hysteria obfs.</li>';
                $valid = false;
            }
            
            $server_qry = $db->sql_query("SELECT server_ip FROM server_list WHERE server_ip='$serverip'");
        	$server_chk = $db->sql_numrows($server_qry);
        	if($server_chk > 0){
                $errormsg[] = '<li>Server IP is already in database record.</li>';
                $valid = false;
        	}
            
          
            
            if(!$skipPortValidation){
            if($servertype == '1'){
                if($servercustomtcp == '8080' || $servercustomtcp == '442' || $servercustomtcp == '3128' || $servercustomtcp == '443' || $servercustomtcp == '53' || $servercustomtcp == '2222' || $servercustomtcp == '5666'){
                	$errormsg[] = '<li>This tcp port '.$servercustomtcp.' is not allowed.</li>';
                    $valid = false;
                }
                
                if($servercustomudp == '8080' || $servercustomudp == '442' || $servercustomudp == '3128' || $servercustomudp == '443' || $servercustomudp == '53' || $servercustomtcp == '2222' || $servercustomtcp == '5666'){
                	$errormsg[] = '<li>This udp port '.$servercustomudp.' is not allowed.</li>';
                    $valid = false;
                }
            }else{
                if($servercustomtcp == '8080' || $servercustomtcp == '3128' || $servercustomtcp == '443'){
                	$errormsg[] = '<li>This tcp port '.$servercustomtcp.' is not allowed.</li>';
                    $valid = false;
                }
                
                if($servercustomudp == '8080' || $servercustomudp == '3128' || $servercustomudp == '443'){
                	$errormsg[] = '<li>This udp port '.$servercustomudp.' is not allowed.</li>';
                    $valid = false;
                }
            }
            }
            
            //Conflict TCP Ports Here
            
            if(!$skipPortValidation && $servercustomtcp == $servercustomudp){
                    $errormsg[] = '<li>Cannot set same port number on tcp and udp.</li>';
                    $valid = false;
                }
            
            if(!$skipPortValidation && $servercustomtcp == $servercustomssl){
                    $errormsg[] = '<li>Cannot set same port number on tcp and ssl.</li>';
                    $valid = false;
                }
            
            //Conflict UDP Ports Here
            
            if(!$skipPortValidation && $servercustomudp == $servercustomssl){
                    $errormsg[] = '<li>Cannot set same port number on udp and ssl.</li>';
                    $valid = false;
                }
                
            //Conflict SSL Ports Here
            
            if(!$skipPortValidation && ($servertype == '13' || $servertype == '5')){
                
                if($servercustomtcp == $servercustomvless){
                        $errormsg[] = '<li>Cannot set same port number on tcp and vless.</li>';
                        $valid = false;
                    }
                
                if($servercustomudp == $servercustomvless){
                        $errormsg[] = '<li>Cannot set same port number on udp and vless.</li>';
                        $valid = false;
                    }
                    
                if($servercustomssl == $servercustomvless){
                        $errormsg[] = '<li>Cannot set same port number on ssl and vless.</li>';
                        $valid = false;
                    }
            }else{
                
            }
            
            //Ports max length
            
            if(!$skipPortValidation && (strlen($servercustomtcp) > 4 || strlen($servercustomtcp) < 3)){
                $errormsg[] = '<li>Servertcp port should be a 3-4 digit port.</li>';
                $valid = false;
            }
            
            if(!$skipPortValidation && (strlen($servercustomudp) > 4 || strlen($servercustomudp) < 2)){
                $errormsg[] = '<li>Serverudp port should be a 2-4 digit port.</li>';
                $valid = false;
            }
            
            if(!$skipPortValidation && (strlen($servercustomssl) > 4 || strlen($servercustomssl) < 3)){
                $errormsg[] = '<li>Serverssl port should be a 3-4 digit port.</li>';
                $valid = false;
            }
            
            if($servertype == 2 || $servertype == 9 || $servertype == 12){
            $serverudp = $servercustomtcp;
            $valid = true;
            }else{
            $serverudp = $servercustomudp;
            if(!$skipPortValidation && $servercustomudp < 53){
                $errormsg[] = '<li>Port is not allowed lower than 53 udp.</li>';
                $valid = false;
            } 
            }
            
            if($service == 'debian_aio' || $service == 'ubuntu_aio' || $service == 'ubuntu_ultimate'){                                        //if AIO or Ultimate
                $dns_query = $db->sql_query("SELECT dns_domain, dns_global, dns_zone, dns_email FROM site_options");
                $dns_row = $db->sql_fetchrow($dns_query);
                    
                $cf_domain = $dns_row['dns_domain'];
                $cloudflaredomain = $db->decrypt_key2($cf_domain);
                $dns_domain = $db->encryptor2('decrypt', $cloudflaredomain);
                	
                $cf_zone = $dns_row['dns_zone'];
                $cloudflarezone = $db->decrypt_key2($cf_zone);
                $dns_zone = $db->encryptor2('decrypt', $cloudflarezone);
                	
                $cf_global = $dns_row['dns_global'];
                $cloudflareglobal = $db->decrypt_key2($cf_global);
                $dns_global = $db->encryptor2('decrypt', $cloudflareglobal);
                	
                $cf_email = $dns_row['dns_email'];
                $cloudflareemail = $db->decrypt_key2($cf_email);
                $dns_email = $db->encryptor2('decrypt', $cloudflareemail);
                    
                //Generating A Record
                $dnshost = ran_prefix();
                $dns_type = 'A';
                $dns_ttl = 1;
                $dns_proxied = false;
                    
                $ch = curl_init();		
                $apiURL = json_encode(  array( "type"=> $dns_type, "name" => $dnshost, "content" => $serverip, "ttl" => $dns_ttl, "proxied" => $dns_proxied ));
                curl_setopt( $ch, CURLOPT_POSTFIELDS, $apiURL );
                curl_setopt($ch, CURLOPT_URL, "https://api.cloudflare.com/client/v4/zones/$dns_zone/dns_records/");
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                curl_setopt($ch, CURLOPT_VERBOSE, 1);
                curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'X-Auth-Email: '.$dns_email.'',
                'X-Auth-Key: '.$dns_global.'',
                'Cache-Control: no-cache',
                // 'Content-Type: multipart/form-data; charset=utf-8',
                'Content-Type:application/json',
                'purge_everything: true'
                ));
                $content  = curl_exec($ch);
                curl_close($ch);
                /* PARSING RESPONSE */
                $response = json_decode($content,true);
                /* RETURN */
                    
                if($response['success'] == true){
                    $SUB_DOMAIN = $dnshost.'.'.$dns_domain;
                    
                    $SUB_DOMAIN_ID = $response['result']['id'];
                        
                    //Generating NS Record
                 	$dnshost1 = ran_prefix();
                    $dns_type1 = 'NS';
                    $dns_ttl1 = 1;
                        
                    $ch = curl_init();		
                    $apiURL = json_encode(  array( "type"=> $dns_type1, "name" => $dnshost1, "content" => $SUB_DOMAIN, "ttl" => $dns_ttl1 ));
                    curl_setopt( $ch, CURLOPT_POSTFIELDS, $apiURL );
                    curl_setopt($ch, CURLOPT_URL, "https://api.cloudflare.com/client/v4/zones/$dns_zone/dns_records/");
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                    curl_setopt($ch, CURLOPT_VERBOSE, 1);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                    'X-Auth-Email: '.$dns_email.'',
                    'X-Auth-Key: '.$dns_global.'',
                    'Cache-Control: no-cache',
                    // 'Content-Type: multipart/form-data; charset=utf-8',
                    'Content-Type:application/json',
                    'purge_everything: true'
                    ));
                    $content  = curl_exec($ch);
                    curl_close($ch);
                    /* PARSING RESPONSE */
                    $response = json_decode($content,true);
                    /* RETURN */
                        
                    if($response['success'] == true){
                        $NS_DOMAIN = $dnshost1.'.'.$dns_domain;
                        
                        $NS_DOMAIN_ID = $response['result']['id'];

                    }else{
                        $errormsg[] = '<li>Failed creating NS Record, Please re-install the server.</li>';
                        $valid = false;
                    }
                }else{
                    $errormsg[] = '<li>Failed creating A Record, Please re-install the server.</li>';
                    $valid = false;
                }
            }else{
                
            }	      
        }elseif($servertype == '7'){  // Note: type 31/32 (XRAY) handled above via $skipPortValidation
            if(empty($servername)){
            	$errormsg[] = '<li>Enter server name.</li>';
                $valid = false;
            }
            
            if(empty($serverip)){
            	$errormsg[] = '<li>Enter server ip.</li>';
                $valid = false;
            }
            
            if(!preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\z/', $serverip)){
                $errormsg[] = '<li>Invalid server ip.</li>';
                $valid = false;
            }
            
            if(!$sshConnect){
                $errormsg[] = '<li>Maybe your server is down or Wrong server information!</li>';
                $valid = false;
            }
            
            if(!$sshAuth){
                $errormsg[] = '<li>Server authentication failed!</li>';
                $valid = false;
            }
            
            if(empty($serverpass)){
            	$errormsg[] = '<li>Enter server pass.</li>';
                $valid = false;
            }
            
            if(empty($serveruser)){
            	$errormsg[] = '<li>Enter server user.</li>';
                $valid = false;
            }
            
            if(empty($serverport)){
            	$errormsg[] = '<li>Enter server port.</li>';
                $valid = false;
            }
            
            $server_qry = $db->sql_query("SELECT server_ip FROM server_list WHERE server_ip='$serverip'");
        	$server_chk = $db->sql_numrows($server_qry);
        	if($server_chk > 0){
                $errormsg[] = '<li>Server IP is already in database record.</li>';
                $valid = false;
        	}
        	
            $dns_query = $db->sql_query("SELECT dns_domain, dns_global, dns_zone, dns_email FROM site_options WHERE id='1'");
            $dns_row = $db->sql_fetchrow($dns_query);
                    
            $cf_domain = $dns_row['dns_domain'];
            $cloudflaredomain = $db->decrypt_key2($cf_domain);
            $dns_domain = $db->encryptor2('decrypt', $cloudflaredomain);
                	
            $cf_zone = $dns_row['dns_zone'];
            $cloudflarezone = $db->decrypt_key2($cf_zone);
            $dns_zone = $db->encryptor2('decrypt', $cloudflarezone);
                	
            $cf_global = $dns_row['dns_global'];
            $cloudflareglobal = $db->decrypt_key2($cf_global);
            $dns_global = $db->encryptor2('decrypt', $cloudflareglobal);
                	
            $cf_email = $dns_row['dns_email'];
            $cloudflareemail = $db->decrypt_key2($cf_email);
            $dns_email = $db->encryptor2('decrypt', $cloudflareemail);
                    
            //Generating A Record
            $dnshost = ran_prefix();
            $dns_type = 'A';
            $dns_ttl = 1;
            $dns_proxied = false;
                    
            $ch = curl_init();		
            $apiURL = json_encode(  array( "type"=> $dns_type, "name" => $dnshost, "content" => $serverip, "ttl" => $dns_ttl, "proxied" => $dns_proxied ));
            curl_setopt( $ch, CURLOPT_POSTFIELDS, $apiURL );
            curl_setopt($ch, CURLOPT_URL, "https://api.cloudflare.com/client/v4/zones/$dns_zone/dns_records/");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_VERBOSE, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'X-Auth-Email: '.$dns_email.'',
            'X-Auth-Key: '.$dns_global.'',
            'Cache-Control: no-cache',
            // 'Content-Type: multipart/form-data; charset=utf-8',
            'Content-Type:application/json',
            'purge_everything: true'
            ));
            $content  = curl_exec($ch);
            curl_close($ch);
            /* PARSING RESPONSE */
            $response = json_decode($content,true);
            /* RETURN */
                    
            if($response['success'] == true){
                $SUB_DOMAIN = $dnshost.'.'.$dns_domain;
                
                $SUB_DOMAIN_ID = $response['result']['id'];
            }else{
                $errormsg[] = '<li>Failed creating A Record, Please re-install the server.</li>';
                $valid = false;
            }
        }elseif($servertype == '41' || $servertype == '42' || $servertype == '43'){
            if(empty($servername)){
            	$errormsg[] = '<li>Enter server name.</li>';
                $valid = false;
            }
            
            if(empty($serverip)){
            	$errormsg[] = '<li>Enter server ip.</li>';
                $valid = false;
            }
            
            if(!preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\z/', $serverip)){
                $errormsg[] = '<li>Invalid server ip.</li>';
                $valid = false;
            }
            
            if(!$sshConnect){
                $errormsg[] = '<li>Maybe your server is down or Wrong server information!</li>';
                $valid = false;
            }
            
            if(!$sshAuth){
                $errormsg[] = '<li>Server authentication failed!</li>';
                $valid = false;
            }
            
            if(empty($serverpass)){
            	$errormsg[] = '<li>Enter server pass.</li>';
                $valid = false;
            }
            
            if(empty($serveruser)){
            	$errormsg[] = '<li>Enter server user.</li>';
                $valid = false;
            }
            
            if(empty($serverport)){
            	$errormsg[] = '<li>Enter server port.</li>';
                $valid = false;
            }
            
            if(empty($serverobfs)){
                $errormsg[] = '<li>Enter custom hysteria obfs.</li>';
                $valid = false;
            }
            
            $server_qry = $db->sql_query("SELECT server_ip FROM server_list WHERE server_ip='$serverip'");
        	$server_chk = $db->sql_numrows($server_qry);
        	if($server_chk > 0){
                $errormsg[] = '<li>Server IP is already in database record.</li>';
                $valid = false;
        	}
        	
        }elseif($servertype == '51'){
            if(empty($servername)){
            	$errormsg[] = '<li>Enter server name.</li>';
                $valid = false;
            }
            
            if(empty($serverip)){
            	$errormsg[] = '<li>Enter server ip.</li>';
                $valid = false;
            }
            
            if(!preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\z/', $serverip)){
                $errormsg[] = '<li>Invalid server ip.</li>';
                $valid = false;
            }
            
            if(!$sshConnect){
                $errormsg[] = '<li>Maybe your server is down or Wrong server information!</li>';
                $valid = false;
            }
            
            if(!$sshAuth){
                $errormsg[] = '<li>Server authentication failed!</li>';
                $valid = false;
            }
            
            if(empty($serverpass)){
            	$errormsg[] = '<li>Enter server pass.</li>';
                $valid = false;
            }
            
            if(empty($serveruser)){
            	$errormsg[] = '<li>Enter server user.</li>';
                $valid = false;
            }
            
            if(empty($serverport)){
            	$errormsg[] = '<li>Enter server port.</li>';
                $valid = false;
            }
            
            $server_qry = $db->sql_query("SELECT server_ip FROM server_list WHERE server_ip='$serverip'");
        	$server_chk = $db->sql_numrows($server_qry);
        	if($server_chk > 0){
                $errormsg[] = '<li>Server IP is already in database record.</li>';
                $valid = false;
        	}
        	
        }elseif($servertype == '81' || $servertype == '91'){
            if(empty($servername)){
            	$errormsg[] = '<li>Enter server name.</li>';
                $valid = false;
            }
            
            if(empty($serverip)){
            	$errormsg[] = '<li>Enter server ip.</li>';
                $valid = false;
            }
            
            if(!preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\z/', $serverip)){
                $errormsg[] = '<li>Invalid server ip.</li>';
                $valid = false;
            }
            
            if(!$sshConnect){
                $errormsg[] = '<li>Maybe your server is down or Wrong server information!</li>';
                $valid = false;
            }
            
            if(!$sshAuth){
                $errormsg[] = '<li>Server authentication failed!</li>';
                $valid = false;
            }
            
            if(empty($serverpass)){
            	$errormsg[] = '<li>Enter server pass.</li>';
                $valid = false;
            }
            
            if(empty($serveruser)){
            	$errormsg[] = '<li>Enter server user.</li>';
                $valid = false;
            }
            
            if(empty($serverport)){
            	$errormsg[] = '<li>Enter server port.</li>';
                $valid = false;
            }
            
            $server_qry = $db->sql_query("SELECT server_ip FROM server_list WHERE server_ip='$serverip'");
        	$server_chk = $db->sql_numrows($server_qry);
        	if($server_chk > 0){
                $errormsg[] = '<li>Server IP is already in database record.</li>';
                $valid = false;
        	}
        	
            $dns_query = $db->sql_query("SELECT dns_domain, dns_global, dns_zone, dns_email FROM site_options WHERE id='1'");
            $dns_row = $db->sql_fetchrow($dns_query);
                    
            $cf_domain = $dns_row['dns_domain'];
            $cloudflaredomain = $db->decrypt_key2($cf_domain);
            $dns_domain = $db->encryptor2('decrypt', $cloudflaredomain);
                	
            $cf_zone = $dns_row['dns_zone'];
            $cloudflarezone = $db->decrypt_key2($cf_zone);
            $dns_zone = $db->encryptor2('decrypt', $cloudflarezone);
                	
            $cf_global = $dns_row['dns_global'];
            $cloudflareglobal = $db->decrypt_key2($cf_global);
            $dns_global = $db->encryptor2('decrypt', $cloudflareglobal);
                	
            $cf_email = $dns_row['dns_email'];
            $cloudflareemail = $db->decrypt_key2($cf_email);
            $dns_email = $db->encryptor2('decrypt', $cloudflareemail);
                    
            //Generating A Record
            $dnshost = ran_prefix();
            $dns_type = 'A';
            $dns_ttl = 1;
            $dns_proxied = false;
                    
            $ch = curl_init();		
            $apiURL = json_encode(  array( "type"=> $dns_type, "name" => $dnshost, "content" => $serverip, "ttl" => $dns_ttl, "proxied" => $dns_proxied ));
            curl_setopt( $ch, CURLOPT_POSTFIELDS, $apiURL );
            curl_setopt($ch, CURLOPT_URL, "https://api.cloudflare.com/client/v4/zones/$dns_zone/dns_records/");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_VERBOSE, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'X-Auth-Email: '.$dns_email.'',
            'X-Auth-Key: '.$dns_global.'',
            'Cache-Control: no-cache',
            // 'Content-Type: multipart/form-data; charset=utf-8',
            'Content-Type:application/json',
            'purge_everything: true'
            ));
            $content  = curl_exec($ch);
            curl_close($ch);
            /* PARSING RESPONSE */
            $response = json_decode($content,true);
            /* RETURN */
                    
            if($response['success'] == true){
                $SUB_DOMAIN = $dnshost.'.'.$dns_domain;
                
                $SUB_DOMAIN_ID = $response['result']['id'];
            }else{
                $errormsg[] = '<li>Failed creating A Record, Please re-install the server.</li>';
                $valid = false;
            }
        }elseif($servertype == '61' || $servertype == '62' || $servertype == '63'){
            if(empty($servername)){
            	$errormsg[] = '<li>Enter server name.</li>';
                $valid = false;
            }
            
            if(empty($serverip)){
            	$errormsg[] = '<li>Enter server ip.</li>';
                $valid = false;
            }
            
            if(!preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\z/', $serverip)){
                $errormsg[] = '<li>Invalid server ip.</li>';
                $valid = false;
            }
            
            if(!$sshConnect){
                $errormsg[] = '<li>Maybe your server is down or Wrong server information!</li>';
                $valid = false;
            }
            
            if(!$sshAuth){
                $errormsg[] = '<li>Server authentication failed!</li>';
                $valid = false;
            }
            
            if(empty($serverpass)){
            	$errormsg[] = '<li>Enter server pass.</li>';
                $valid = false;
            }
            
            if(empty($serveruser)){
            	$errormsg[] = '<li>Enter server user.</li>';
                $valid = false;
            }
            
            if(empty($serverport)){
            	$errormsg[] = '<li>Enter server port.</li>';
                $valid = false;
            }
            
            if(empty($serverobfs)){
                $errormsg[] = '<li>Enter custom hysteria obfs.</li>';
                $valid = false;
            }
            
            if(empty($serverauthstr)){
                $errormsg[] = '<li>Enter custom hysteria authstr.</li>';
                $valid = false;
            }
            
            $server_qry = $db->sql_query("SELECT server_ip FROM server_list WHERE server_ip='$serverip'");
        	$server_chk = $db->sql_numrows($server_qry);
        	if($server_chk > 0){
                $errormsg[] = '<li>Server IP is already in database record.</li>';
                $valid = false;
        	}
        }
        
/////////////////////////////////////////////////////        
        
        
        
        
        if($valid){
            if($get_key == 'firenetdev'){
                
                // Ensure serverudp is set
                if(!isset($serverudp)) {
                    $serverudp = $servercustomudp ?? '';
                }
                
                // Resolve panel base URL — always prefer current HTTP_HOST so moving to a new domain
                // works without updating site_options.panel_api_url first.
                $_rpScheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $_rpHost     = $_SERVER['HTTP_HOST'] ?? '';
                $_rpRealHost = $_rpHost && strpos($_rpHost, '.') !== false &&
                               !in_array(strtolower(explode(':', $_rpHost)[0]), ['localhost', '127.0.0.1', '::1']);
                if ($_rpRealHost) {
                    $resolvedPanelUrl = $_rpScheme . '://' . $_rpHost;
                } else {
                    $panelUrlRow = $db->sql_fetchrow($db->sql_query("SELECT panel_api_url FROM site_options WHERE id='1'"));
                    $fallbackUrl = $_rpScheme . '://' . ($_rpHost ?: 'localhost');
                    $resolvedPanelUrl = rtrim($panelUrlRow['panel_api_url'] ?? $fallbackUrl, '/');
                }
                $api_url = $resolvedPanelUrl."/api/push.php?tcp=$servercustomtcp&udp=$serverudp&ssl=$servercustomssl&vless=$servercustomvless&obfs=$serverobfs&authstr=$serverauthstr&hysteria=$hysteriatype&subdomain=$SUB_DOMAIN&nsdomain=$NS_DOMAIN&service=$service&ip=$serverip";
            
            $ch2 = curl_init($api_url);
            curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch2, CURLOPT_HEADER, 0);
            curl_setopt($ch2, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch2, CURLOPT_SSL_VERIFYHOST, false);
            $create_script = curl_exec($ch2);
            $curl_error = curl_error($ch2);
            $http_code = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
            curl_close($ch2);
            
                        if($create_script && $http_code == 200){

                    // For Xray types (16/17), store the subdomain in auth_str so stats popup can show it
                    $insert_auth_str = (in_array($servertype, ['16','17']) && !empty($SUB_DOMAIN))
                        ? $SUB_DOMAIN
                        : $serverauthstr;
                    // ── SSH Credential Pre-Check ─────────────────────────────────────────
                    // Validate SSH login BEFORE inserting server. Wrong password = error returned,
                    // no server record created.
                    // ─────────────────────────────────────────────────────────────────────────
                    $_prePhpseclib = '';
                    foreach ([
                        dirname(__DIR__, 2) . '/includes/phpseclib/vendor/autoload.php',
                        dirname(__DIR__, 2) . '/vendor/autoload.php',
                    ] as $_pp) {
                        if (!$_prePhpseclib && file_exists($_pp)) {
                            try { @include_once $_pp; } catch(\Throwable $_ex) {}
                            if (class_exists('\phpseclib3\Net\SSH2')) { $_prePhpseclib = $_pp; }
                        }
                    }
                    if (!empty($_prePhpseclib)) {
                        try {
                            $_preSSH = new \phpseclib3\Net\SSH2($serverip, $serverport);
                            $_preSSH->setTimeout(15);
                            if (!$_preSSH->login($serveruser, $serverpass_raw)) {
                                echo json_encode(['response' => 2, 'msg' => 'SSH authentication failed for <strong>'.$serverip.'</strong>. Check the SSH username and password and try again.']);
                                exit;
                            }
                        } catch (\Exception $_preE) {
                            echo json_encode(['response' => 2, 'msg' => 'Cannot connect to VPS <strong>'.$serverip.':'.$serverport.'</strong> &mdash; ' . htmlspecialchars($_preE->getMessage()) . '. Check IP/port and firewall.']);
                            exit;
                        }
                    }
                    // ─────────────────────────────────────────────────────────────────────────

                    // Map servertype to proto string for get_server.php
                    $protoInsertMap = [
                        '1'=>'aio','2'=>'hysteria','3'=>'hysteria',
                        '4'=>'openconnect','5'=>'openconnect','6'=>'openconnect',
                        '7'=>'openvpn','8'=>'openvpn','9'=>'openvpn',
                        '10'=>'psiphon','11'=>'socksip',
                        '12'=>'ssh','13'=>'ssh','14'=>'ssh','15'=>'ssh',
                        '16'=>'xray','17'=>'xray',
                    ];
                    $proto_val = $protoInsertMap[$servertype] ?? 'unknown';

                    // Insert minimal server record (compatible with legacy schema)
                    $insert_sql = "INSERT INTO server_list 
                            (server_name, server_ip, server_user, server_pass, flag, a_id, ns_id, auth_str, port_tcp, port_udp, port_ssh, protocol, proto, status)
                            VALUES
                            ('".$db->SanitizeForSQL($servername)."','".$db->SanitizeForSQL($serverip)."','".$db->SanitizeForSQL($serveruser)."',
                            '".$db->SanitizeForSQL($serverpass)."','".$db->SanitizeForSQL($countryCode)."','".$db->SanitizeForSQL($SUB_DOMAIN_ID)."','".$db->SanitizeForSQL($NS_DOMAIN_ID)."','".$db->SanitizeForSQL($insert_auth_str)."','".$db->SanitizeForSQL($servercustomtcp)."',
                            '".$db->SanitizeForSQL(isset($serverudp)?$serverudp:$servercustomudp)."','".$db->SanitizeForSQL($serverport)."',
                            '".$db->SanitizeForSQL($servertype)."','".$db->SanitizeForSQL($proto_val)."',99)";

                    $result = $db->sql_query($insert_sql);

                    if($result){
                        // New API key for agent
                        $serverId = $db->sql_nextid();
                        $apiKey = 'srv_'.bin2hex(random_bytes(32));
                        try { $db->sql_query("INSERT INTO server_api_keys (server_id, api_key, key_type, permissions, is_active, created_at) VALUES ($serverId, '".$db->SanitizeForSQL($apiKey)."', 'server', '{\"server_management\":true}', 1, NOW())"); } catch(\Throwable $_tc) {}
                        $apiKeyId = $db->sql_nextid();

                        // Optional new columns (if present)
                        // GitHub script URL + token
                        $git_q = $db->sql_query("SELECT github_username, github_repo, github_branch, github_token FROM site_options WHERE id='1'");
                        $git_r = $db->sql_fetchrow($git_q);
                        $gh_user = $git_r['github_username'] ?? '';
                        $gh_repo = $git_r['github_repo'] ?? '';
                        $gh_branch = $git_r['github_branch'] ?? 'server_script';
                        $git_token = $git_r['github_token'] ?? '';
                        $github_script_url = '';
                        if(!empty($gh_user) && !empty($gh_repo)){
                            $github_script_url = "https://raw.githubusercontent.com/{$gh_user}/{$gh_repo}/{$gh_branch}/{$service}";
                        } elseif(!empty($gh_user)) {
                            // No repo configured — fall back to canonical source repo (mirrors get_script.php)
                            $github_script_url = "https://raw.githubusercontent.com/{$gh_user}/server_script/main/{$service}";
                        }

                        // Use resolved panel URL (from site_options or fallback)
                        $panelUrl = $resolvedPanelUrl;
                        // Panel serves scripts with DB credentials injected (primary fallback)
                        $udpVal = isset($serverudp)?$serverudp:($servercustomudp ?? '');
                        $panelScriptUrl = "{$panelUrl}/get_script.php?name=" . urlencode($service) 
                            . "&tcp=" . urlencode($servercustomtcp ?? '')
                            . "&udp=" . urlencode($udpVal)
                            . "&ssl=" . urlencode($servercustomssl ?? '')
                            . "&obfs=" . urlencode($serverobfs ?? '')
                            . "&hysteria=" . urlencode($hysteriatype ?? 'default')
                            . "&subdomain=" . urlencode($SUB_DOMAIN ?? '')
                            . "&nsdomain=" . urlencode($NS_DOMAIN ?? '')
                            . "&vless=" . urlencode(!empty($servercustomvless) ? $servercustomvless : '443')
                            . "&ntls=" . urlencode(!empty($servercustomntls) ? $servercustomntls : '80')
                            . "&apikey=" . urlencode($apiKey);
                        $installCmd = "wget -O /tmp/agent_install.sh {$panelUrl}/agent/install.sh && sed -i 's/\\r\$//g' /tmp/agent_install.sh && bash /tmp/agent_install.sh --panel-url={$panelUrl} --api-key={$apiKey}";

                        // Try to update enhanced columns if they exist
                        try { $db->sql_query("UPDATE server_list SET api_key_id=$apiKeyId WHERE server_id=$serverId"); } catch(\Throwable $_tc) {}
                        try { $db->sql_query("UPDATE server_list SET installation_status='pending' WHERE server_id=$serverId"); } catch(\Throwable $_tc) {}
                        try { $db->sql_query("UPDATE server_list SET agent_installed=0 WHERE server_id=$serverId"); } catch(\Throwable $_tc) {}
                        try { $db->sql_query("UPDATE server_list SET install_command='".$db->SanitizeForSQL($installCmd)."' WHERE server_id=$serverId"); } catch(\Throwable $_tc) {}
                        if(!empty($github_script_url)){
                            try { $db->sql_query("UPDATE server_list SET github_script_url='".$db->SanitizeForSQL($github_script_url)."' WHERE server_id=$serverId"); } catch(\Throwable $_tc) {}
                        }

                        // Create initial install task for agent to execute
                        $parameters = json_encode([
                            'service' => $service,
                            'tcp' => $servercustomtcp,
                            'udp' => isset($serverudp)?$serverudp:$servercustomudp,
                            'ssl' => $servercustomssl,
                            'github_url' => $github_script_url
                        ]);
                        // Build VPN install command: panel is PRIMARY (always has all scripts + injects DB credentials)
                        // Validate downloaded file starts with #! to guard against Cloudflare HTML or error pages
                        $cmd = "(curl -fsSL '{$panelScriptUrl}' -o /tmp/vpn_install.sh && head -c5 /tmp/vpn_install.sh | grep -q '^#!')";
                        if(!empty($github_script_url)){
                            if(!empty($git_token)){
                                $cmd .= " || curl -fsSL -H 'Authorization: token {$git_token}' '{$github_script_url}' -o /tmp/vpn_install.sh";
                            } else {
                                $cmd .= " || curl -fsSL '{$github_script_url}' -o /tmp/vpn_install.sh";
                            }
                        }
                        $cmd .= " && chmod +x /tmp/vpn_install.sh && sed -i 's/\\r\$//g' /tmp/vpn_install.sh && bash /tmp/vpn_install.sh";
                        try { $db->sql_query("INSERT INTO server_tasks (server_id, task_type, command, parameters, status, priority, created_by) VALUES ($serverId, 'install_protocol', '".$db->SanitizeForSQL($cmd)."', '".$db->SanitizeForSQL($parameters)."', 'pending', 10, $user_id_2)"); } catch(\Throwable $_tc) {}

                        // ── SSH Auto-Install ────────────────────────────────────────────────────
                        // Panel downloads complete VPN script (credentials already injected by
                        // get_script.php), then pushes it to the VPS using multiple small
                        // phpseclib exec() calls (64 KB each) — no wget, no SFTP, no size limits.
                        // ────────────────────────────────────────────────────────────────────────
                        @set_time_limit(120); // chunked SSH writes need time
                        $autoVpnScript = '';

                        // ── 1st: Panel get_script.php via cURL (SSL-safe loopback, works when allow_url_fopen=Off) ─
                        $chScript = curl_init($panelScriptUrl);
                        curl_setopt_array($chScript, [
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_TIMEOUT        => 25,
                            CURLOPT_SSL_VERIFYPEER => false,
                            CURLOPT_SSL_VERIFYHOST => false,
                            CURLOPT_FOLLOWLOCATION => true,
                        ]);
                        $autoVpnScript = (string)curl_exec($chScript);
                        $scriptCurlErr = curl_error($chScript);
                        curl_close($chScript);
                        if (!empty($autoVpnScript) && strpos($autoVpnScript, '#!/bin/bash') !== false) {
                            error_log("VPN script loaded from get_script.php cURL");
                        } else {
                            error_log("get_script.php cURL failed: " . $scriptCurlErr . " | response head: " . substr($autoVpnScript, 0, 120));
                            $autoVpnScript = '';
                        }

                        // ── 2nd: GitHub direct via cURL ───────────────────────────────────────────
                        if (empty($autoVpnScript) && !empty($github_script_url)) {
                            $chGh = curl_init($github_script_url);
                            $ghHeaders = ['User-Agent: VPNPanel/2.0'];
                            if (!empty($git_token)) { $ghHeaders[] = "Authorization: token {$git_token}"; }
                            curl_setopt_array($chGh, [
                                CURLOPT_RETURNTRANSFER => true,
                                CURLOPT_TIMEOUT        => 20,
                                CURLOPT_SSL_VERIFYPEER => false,
                                CURLOPT_SSL_VERIFYHOST => false,
                                CURLOPT_HTTPHEADER     => $ghHeaders,
                            ]);
                            $autoVpnScript = (string)curl_exec($chGh);
                            curl_close($chGh);
                            if (!empty($autoVpnScript) && strpos($autoVpnScript, '#!/bin/bash') !== false) {
                                error_log("VPN script loaded from GitHub direct");
                            } else {
                                error_log("GitHub direct fetch failed: " . substr($autoVpnScript, 0, 120));
                                $autoVpnScript = '';
                            }
                        }

                        // ── 3rd: Local filesystem fallback (last resort) ──────────────────────────
                        if (empty($autoVpnScript) || strpos($autoVpnScript, '#!/bin/bash') === false) {
                            $localRaw = dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . 'VPN Server script & Repo' . DIRECTORY_SEPARATOR . 'vpn server script' . DIRECTORY_SEPARATOR . $service;
                            if (file_exists($localRaw)) {
                                $rawScriptContent = file_get_contents($localRaw);
                                $remote_db_host   = $DB_ip ?? $DB_host;
                                $srvApiRow    = $db->sql_fetchrow($db->sql_query("SELECT a.api_key FROM server_list s JOIN server_api_keys a ON s.server_id=a.server_id WHERE s.server_ip='" . $db->SanitizeForSQL($serverip) . "' AND a.is_active=1 LIMIT 1"));
                                $api_key_local = !empty($srvApiRow['api_key']) ? $srvApiRow['api_key'] : ($apiKey ?? $db->encrypt_key('DEX'));
                                $hdr  = "#!/bin/bash" . PHP_EOL;
                                $hdr .= "HOST='{$remote_db_host}';" . PHP_EOL;
                                $hdr .= "USER='{$DB_user}';" . PHP_EOL;
                                $hdr .= "PASS='{$DB_pass}';" . PHP_EOL;
                                $hdr .= "DBNAME='{$DB_name}';" . PHP_EOL;
                                $hdr .= "mkdir -p /etc/xray /etc/vollam /root" . PHP_EOL;
                                $hdr .= "cat > /etc/.db-base << 'DBEOF'" . PHP_EOL;
                                $hdr .= "HOST='{$remote_db_host}'" . PHP_EOL;
                                $hdr .= "USER='{$DB_user}'" . PHP_EOL;
                                $hdr .= "PASS='{$DB_pass}'" . PHP_EOL;
                                $hdr .= "DBNAME='{$DB_name}'" . PHP_EOL;
                                $hdr .= "API_KEY='{$api_key_local}'" . PHP_EOL;
                                $hdr .= "PANEL_URL='{$panelUrl}'" . PHP_EOL;
                                $hdr .= "DB='{$DB_name}'" . PHP_EOL;
                                $hdr .= "DBEOF" . PHP_EOL;
                                $hdr .= "chmod 600 /etc/.db-base" . PHP_EOL;
                                $hdr .= "cp /etc/.db-base /root/.db-base" . PHP_EOL;
                                $hdr .= "cp /etc/.db-base /etc/xray/.db-base 2>/dev/null || true" . PHP_EOL;
                                $hdr .= "cp /etc/.db-base /etc/openvpn/login/config.sh 2>/dev/null || true" . PHP_EOL . PHP_EOL;
                                $hdr .= "PORT_TCP='{$servercustomtcp}';" . PHP_EOL;
                                $hdr .= "PORT_UDP='" . (isset($serverudp) ? $serverudp : ($servercustomudp ?? '')) . "';" . PHP_EOL;
                                $hdr .= "PORT_SSL='{$servercustomssl}';" . PHP_EOL;
                                $hdr .= "OBFS='" . ($serverobfs ?? '') . "';" . PHP_EOL;
                                $hdr .= "HYSTERIA_TYPE='" . ($hysteriatype ?? 'default') . "';" . PHP_EOL;
                                if ($service === 'debian_aio') {
                                    $pv = (!empty($servercustomvless) && $servercustomvless !== 'None') ? $servercustomvless : '443';
                                    $hdr .= "API_LINK='{$panelUrl}/api/authentication';" . PHP_EOL;
                                    $hdr .= "API_KEY='{$api_key_local}';" . PHP_EOL;
                                    $hdr .= "DOMAIN={$SUB_DOMAIN}" . PHP_EOL;
                                    $hdr .= "NS={$NS_DOMAIN}" . PHP_EOL;
                                    $hdr .= "PORT_VLESS='{$pv}';" . PHP_EOL;
                                    $hdr .= "PORT_NTLS='" . (!empty($servercustomntls) ? $servercustomntls : '80') . "';" . PHP_EOL;
                                }
                                $autoVpnScript = str_replace("\r\n", "\n", $hdr . PHP_EOL . $rawScriptContent);
                                error_log("VPN script loaded from local filesystem fallback: $localRaw");
                            }
                        }
                        // ─────────────────────────────────────────────────────────────────────────

                        $sshOutput  = '';
                        $sshSuccess = false;

                        // Method 0: phpseclib — chunked push (most reliable on cPanel)
                        $phpseclibAutoload = '';
                        foreach ([
                            dirname(__DIR__, 2) . '/includes/phpseclib/vendor/autoload.php',
                            dirname(__DIR__, 2) . '/vendor/autoload.php',
                        ] as $_p) {
                            if (!$phpseclibAutoload && file_exists($_p)) {
                                try { @include_once $_p; } catch(\Throwable $_ex) {}
                                if (class_exists('\phpseclib3\Net\SSH2')) { $phpseclibAutoload = $_p; }
                            }
                        }
                        if (!$sshSuccess && !empty($phpseclibAutoload)) {
                            $scriptReady = !empty($autoVpnScript) && strpos($autoVpnScript, '#!/bin/bash') !== false;
                            // Use semicolons so VOLLAM_SZ_ always echoes regardless of chmod/sed result
                            // Also install panel agent in background so cpu_model/bandwidth/distro populate via heartbeat
                            $agentBg = '; (wget -qO /tmp/vollam_agent.sh '
                                . escapeshellarg("{$panelUrl}/agent/install.sh")
                                . ' && sed -i \'s/\r//g\' /tmp/vollam_agent.sh'
                                . ' && bash /tmp/vollam_agent.sh'
                                . ' --panel-url=' . escapeshellarg($panelUrl)
                                . ' --api-key=' . escapeshellarg($apiKey)
                                . ' >> /tmp/vollam_agent.log 2>&1) &';
                            $runCmd = 'VSIZ=$(wc -c < /tmp/vollam_vpn.sh 2>/dev/null || echo 0)'
                                    . '; echo VOLLAM_SZ_$VSIZ'
                                    . '; chmod +x /tmp/vollam_vpn.sh'
                                    . '; sed -i "s/\r//g" /tmp/vollam_vpn.sh'
                                    . '; nohup bash /tmp/vollam_vpn.sh > /tmp/vollam_vpn.log 2>&1 </dev/null &'
                                    . ' VPN_BG=$!; echo VPNAUTO_PID_$VPN_BG'
                                    . $agentBg;

                            // ── Method A: SFTP binary put (most reliable — no shell/base64 at all) ──
                            if ($scriptReady && class_exists('\phpseclib3\Net\SFTP')) {
                                try {
                                    $sftp = new \phpseclib3\Net\SFTP($serverip, $serverport);
                                    $sftp->setTimeout(90);
                                    if ($sftp->login($serveruser, $serverpass_raw)) {
                                        error_log("SSH Method A: SFTP login OK for $serverip, uploading " . strlen($autoVpnScript) . " bytes");
                                        if ($sftp->put('/tmp/vollam_vpn.sh', $autoVpnScript)) {
                                            error_log("SSH Method A: SFTP put OK — running script on $serverip");
                                            // Script on VPS — now run it via SSH
                                            $ssh2 = new \phpseclib3\Net\SSH2($serverip, $serverport);
                                            $ssh2->setTimeout(30);
                                            if ($ssh2->login($serveruser, $serverpass_raw)) {
                                                $sshOutput  = $ssh2->exec($runCmd);
                                                $sshSuccess = true;
                                                error_log("SSH Method A: exec output: " . trim($sshOutput));
                                            } else {
                                                error_log("SSH Method A: second SSH login failed for $serverip");
                                            }
                                        } else {
                                            error_log("SSH Method A: SFTP put FAILED for $serverip");
                                        }
                                    } else {
                                        error_log("SSH Method A: SFTP login failed for $serverip — will try Method B");
                                    }
                                } catch (Exception $e) {
                                    error_log("SSH Method A exception for $serverip: " . $e->getMessage());
                                }
                            }

                            // ── Method B: chunked printf via SSH (fallback if SFTP unavailable) ──
                            if (!$sshSuccess) {
                                error_log("SSH Method B: starting chunked SSH upload for $serverip");
                                try {
                                    $ssh = new \phpseclib3\Net\SSH2($serverip, $serverport);
                                    $ssh->setTimeout(90);
                                    if ($ssh->login($serveruser, $serverpass_raw)) {
                                        if ($scriptReady) {
                                            // Pipe each base64 chunk directly through base64 -d → script file
                                            // No intermediate .b64 file — avoids two-step failure point.
                                            // 16384 is divisible by 4 so each chunk decodes cleanly.
                                            $b64    = base64_encode($autoVpnScript);
                                            $chunks = str_split($b64, 16384); // 16 KB, aligned to base64 4-byte boundary
                                            $ssh->exec("printf '%s' " . escapeshellarg($chunks[0]) . " | base64 -d > /tmp/vollam_vpn.sh");
                                            foreach (array_slice($chunks, 1) as $_chunk) {
                                                $ssh->exec("printf '%s' " . escapeshellarg($_chunk) . " | base64 -d >> /tmp/vollam_vpn.sh");
                                            }
                                            $sshOutput = $ssh->exec($runCmd);
                                            error_log("SSH Method B: exec output: " . trim($sshOutput));
                                        } else {
                                            $agentCmd  = "wget -qO /tmp/vollam_agent.sh " . escapeshellarg("{$panelUrl}/agent/install.sh")
                                                . " && bash /tmp/vollam_agent.sh --panel-url=" . escapeshellarg($panelUrl)
                                                . " --api-key=" . escapeshellarg($apiKey) . " >> /tmp/vollam_agent.log 2>&1";
                                            $sshOutput = $ssh->exec($agentCmd);
                                            error_log("SSH Method B (agent): exec output: " . substr(trim($sshOutput), 0, 200));
                                        }
                                        $sshSuccess = true;
                                    } else {
                                        $sshOutput = 'phpseclib: authentication failed';
                                        error_log("SSH Method B: login failed for $serverip");
                                    }
                                } catch (Exception $e) {
                                    $sshOutput = $e->getMessage();
                                }
                            }
                        }

                        if ($sshSuccess) {
                            try { $db->sql_query("UPDATE server_list SET installation_status='installing', agent_installed=1 WHERE server_id=$serverId"); } catch(\Throwable $_tc) {}
                            $vpnPid  = '';
                            $vpnSize = '';
                            if (preg_match('/VPNAUTO_PID_(\d+)/', $sshOutput, $pm)) { $vpnPid  = $pm[1]; }
                            if (preg_match('/VOLLAM_SZ_(\d+)/',   $sshOutput, $sm)) { $vpnSize = $sm[1]; }
                            error_log("SSH install result for $serverip: size=$vpnSize PID=$vpnPid rawOutput=" . trim($sshOutput));
                            $scriptSent = !empty($autoVpnScript) && strpos($autoVpnScript,'#!/bin/bash') !== false;
                            $debugOut   = htmlspecialchars(substr(trim($sshOutput), 0, 400));
                            $success_message = '<li>Server <code>'.$servername.'</code> added successfully!</li>'
                                             . ($scriptSent && $vpnSize
                                                 ? '<li>&#10003; VPN script on VPS &mdash; <strong>'.number_format((int)$vpnSize).' bytes</strong>, installing in background</li>'
                                                 : ($scriptSent
                                                     ? '<li style="color:orange">&#9888; Script piped but VPS did not confirm write. VPS output: <code>'.$debugOut.'</code></li>'
                                                     : '<li style="color:orange">&#9888; VPN script could not be fetched from GitHub &mdash; check site_options GitHub settings</li>'))
                                             . '<li>&#10003; Server goes <strong>ACTIVE</strong> automatically when install completes (10&ndash;30 min)</li>'
                                             . ($vpnPid  ? '<li><small>Install PID: '.$vpnPid.'</small></li>' : '')
                                             . ($vpnSize ? '<li><small>Log on VPS: <code>tail -f /tmp/vollam_vpn.log</code></small></li>' : '');
                        } else {
                            error_log("SSH auto-install skipped/failed for $serverip | Output: " . substr($sshOutput, 0, 300));
                            $bootstrapUrl = $panelUrl . '/agent/bootstrap.php';
                            $bootstrapCmd = 'curl -fsSL ' . $bootstrapUrl . ' | bash';
                            $bootstrapCmdJs = json_encode($bootstrapCmd);
                            $success_message = '<li>Server <code>'.$servername.'</code> added successfully!</li>'
                                             . '<li>&#10003; VPN install task ready &mdash; auto-starts when agent connects.</li>'
                                             . '<li style="margin-top:10px"><strong>Run this ONE command on your VPS console:</strong></li>'
                                             . '<pre style="white-space:pre-wrap;word-break:break-all;background:#111;color:#0f0;padding:10px;font-size:12px;border-radius:4px;margin:6px 0">'
                                             . htmlspecialchars($bootstrapCmd)
                                             . '</pre>'
                                             . '<button onclick="navigator.clipboard.writeText('.$bootstrapCmdJs.').then(function(){this.textContent=\'&#10003; Copied!\';this.style.background=\'#28a745\';},function(){}).call(this);return false;" '
                                             . 'style="width:100%;padding:8px;background:#6777ef;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:13px;font-weight:600;margin-bottom:8px">'
                                             . '&#128203; Copy Command</button>'
                                             . '<div id="agent-wait-status" data-serverid="'.$serverId.'" style="padding:8px;background:#f8f9fa;border-radius:4px;font-size:12px;color:#555;text-align:center">'
                                             . '&#9203; Waiting for agent to connect... (auto-detects)</div>';
                        }
                        
                        $values['response'] = 1;
                        $values['msg'] = $success_message;
                    }else{
                        $error_message = 'Server adding failed!';
                        $values['response'] = 2;
                        $values['msg'] = $error_message;
                    }
                }else{
                    $error_details = '';
                    if($curl_error){
                        $error_details = ' cURL Error: ' . $curl_error;
                    }elseif($http_code != 200){
                        $error_details = ' HTTP Code: ' . $http_code;
                    }elseif(empty($create_script)){
                        $error_details = ' API returned empty response';
                    }else{
                        // Try to decode JSON response for better error message
                        $api_response = json_decode($create_script, true);
                        if($api_response && isset($api_response['error'])){
                            $error_details = ' API Error: ' . $api_response['error'];
                        }else{
                            $error_details = ' API Response: ' . substr($create_script, 0, 200);
                        }
                    }
                    $error_message = 'Server adding failed! API script generation error.' . $error_details;
                    $values['response'] = 2;
                    $values['msg'] = $error_message;
                }
            }else{
                $error_message = 'Site key invalid!';
                $values['response'] = 2;
                $values['msg'] = $error_message;
            }
        }else{
            $values['response'] = 3;
            $errors = implode('',$errormsg);
            $values['errormsg'] = $errors;
        }
    }
    echo json_encode($values);
