<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/logs/push_api.log');

require_once '../includes/db_config.php';
require_once '../includes/mysql.class.php';
$db = new mysql_db();
$db->InitDB($DB_host, $DB_user, $DB_pass, $DB_name);

// Fetch git + site credentials from DB (no Smarty/full-panel stack needed)
$_opt = $db->sql_fetchrow($db->sql_query("SELECT github_username, github_token, github_repo, github_branch, panel_api_url FROM site_options WHERE id='1'"));
$git_username  = trim($_opt['github_username'] ?? '');
$git_token     = trim($_opt['github_token'] ?? '');
$git_repo      = trim($_opt['github_repo'] ?? '');
$git_branch    = trim($_opt['github_branch'] ?? 'server_script') ?: 'server_script';
// $site_url = github repo name (used as push target), same logic as functions.php line 706
$site_url      = !empty($git_repo) ? $git_repo : str_replace('www.', '', $_SERVER['HTTP_HOST'] ?? 'localhost');

// Encrypt helper: load just the mysql class (encrypt_key is on $db)
$api_key_enc = $db->encrypt_key('DEX');

$githubAvailable = !empty($git_username) && !empty($git_token);

if (empty($DB_ip) || empty($DB_user) || empty($DB_name)) {
    $error = 'Database configuration missing.';
    echo json_encode(['error' => $error]);
    exit;
}

if (!function_exists('pushFile')) {
function pushFile($username, $token, $repo, $branch, $path, $b64data) {
    $ch1 = curl_init("https://api.github.com/repos/$repo/branches/$branch");
    curl_setopt($ch1, CURLOPT_HTTPHEADER, ['User-Agent: Php/Automated']);
    curl_setopt($ch1, CURLOPT_USERPWD, "$username:$token");
    curl_setopt($ch1, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch1, CURLOPT_RETURNTRANSFER, true);
    $data1 = json_decode(curl_exec($ch1), true);
    curl_close($ch1);
    $sha = '';
    if (!empty($data1['commit']['commit']['tree']['url'])) {
        $ch2 = curl_init($data1['commit']['commit']['tree']['url']);
        curl_setopt($ch2, CURLOPT_HTTPHEADER, ['User-Agent: Php/Automated']);
        curl_setopt($ch2, CURLOPT_USERPWD, "$username:$token");
        curl_setopt($ch2, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        $data2 = json_decode(curl_exec($ch2), true);
        curl_close($ch2);
        foreach (($data2['tree'] ?? []) as $file) {
            if ($file['path'] === $path) { $sha = $file['sha']; break; }
        }
    }
    $payload = json_encode(['path' => $path, 'branch' => $branch, 'message' => 'Automated update', 'content' => $b64data, 'sha' => $sha]);
    $ch3 = curl_init("https://api.github.com/repos/$repo/contents/$path");
    curl_setopt($ch3, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'User-Agent: Php/Automated']);
    curl_setopt($ch3, CURLOPT_USERPWD, "$username:$token");
    curl_setopt($ch3, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch3, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch3, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch3, CURLOPT_POSTFIELDS, $payload);
    $putResp = curl_exec($ch3);
    $putCode = curl_getinfo($ch3, CURLINFO_HTTP_CODE);
    curl_close($ch3);
    error_log('[push.php] pushFile PUT '.$path.' → HTTP '.$putCode.' resp: '.substr($putResp,0,200));
    return true;
}
}

if(isset($_GET['ip']) && isset($_GET['service'])){
 	$port_tcp = strip_tags(trim($_GET['tcp'] ?? ''));
 	$port_udp = strip_tags(trim($_GET['udp'] ?? ''));
 	$port_ssl = strip_tags(trim($_GET['ssl'] ?? ''));
 	$port_vless = strip_tags(trim($_GET['vless'] ?? ''));
 	$obfs = strip_tags(trim($_GET['obfs'] ?? ''));
 	$authstr = strip_tags(trim($_GET['authstr'] ?? ''));
 	$hysteria = strip_tags(trim($_GET['hysteria'] ?? ''));
 	$service = strip_tags(trim($_GET['service']));
 	$serverip = strip_tags(trim($_GET['ip']));
    
    $SUB_DOMAIN = strip_tags(trim($_GET['subdomain'] ?? ''));
    $NS_DOMAIN = strip_tags(trim($_GET['nsdomain'] ?? ''));
    
 	if (empty($serverip) || empty($service)) {
    echo json_encode(['error' => 'Server IP or service type is missing.']);
    exit;
} else {
    $validServices = [
        'debian_aio', 'debian_hysteria', 'debian_hysteria_free',
        'debian_openconnect_http', 'debian_openconnect_ws', 'debian_openconnect_wsssl',
        'debian_openvpn_http', 'debian_openvpn_ws', 'debian_openvpn_wsssl',
        'debian_psiphon', 'debian_socksip',
        'debian_ssh_http', 'debian_ssh_slowdns', 'debian_ssh_ws', 'debian_ssh_wsssl',
        'debian_xray', 'debian_xray_vless'
    ];
    
    // Enhanced database config setup function (injected into all scripts)
    $dbConfigSetup = PHP_EOL . "# Create database config for VPN panel integration" . PHP_EOL;
    $dbConfigSetup .= "mkdir -p /etc/xray /etc/vollam /root" . PHP_EOL;
    $dbConfigSetup .= "cat > /etc/.db-base << 'DBEOF'" . PHP_EOL;
    $dbConfigSetup .= "HOST='$DB_ip'" . PHP_EOL;
    $dbConfigSetup .= "USER='$DB_user'" . PHP_EOL;
    $dbConfigSetup .= "PASS='$DB_pass'" . PHP_EOL;
    $dbConfigSetup .= "DBNAME='$DB_name'" . PHP_EOL;
    // Use server-specific API key (from server_api_keys) so the monitor authenticates correctly
    $srvKeyRow = $db->sql_fetchrow($db->sql_query(
        "SELECT a.api_key FROM server_list s
         JOIN server_api_keys a ON s.server_id = a.server_id
         WHERE s.server_ip = '" . $db->SanitizeForSQL($serverip) . "' AND a.is_active = 1
         LIMIT 1"
    ));
    $api_key_enc = !empty($srvKeyRow['api_key']) ? $srvKeyRow['api_key'] : $db->encrypt_key('DEX');
    $dbConfigSetup .= "API_KEY='$api_key_enc'" . PHP_EOL;
    // Get panel URL — prefer current HTTP_HOST so moving to a new domain works without
    // manually updating site_options.panel_api_url first.
    $_puScheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $_puHost    = $_SERVER['HTTP_HOST'] ?? '';
    $_puIsReal  = $_puHost && strpos($_puHost, '.') !== false &&
                  !in_array(strtolower(explode(':', $_puHost)[0]), ['localhost', '127.0.0.1', '::1']);
    if ($_puIsReal) {
        $panelApiUrl = $_puScheme . '://' . $_puHost;
    } else {
        $panelUrlRow3 = $db->sql_fetchrow($db->sql_query("SELECT panel_api_url FROM site_options WHERE id='1'"));
        $panelApiUrl = $panelUrlRow3['panel_api_url'] ?? $site_url;
    }
    $dbConfigSetup .= "PANEL_URL='$panelApiUrl'" . PHP_EOL;
    $dbConfigSetup .= "DB='$DB_name'" . PHP_EOL;
    $dbConfigSetup .= "DBEOF" . PHP_EOL;
    $dbConfigSetup .= "chmod 600 /etc/.db-base" . PHP_EOL;
    $dbConfigSetup .= "cp /etc/.db-base /root/.db-base" . PHP_EOL;
    $dbConfigSetup .= "cp /etc/.db-base /etc/xray/.db-base 2>/dev/null || true" . PHP_EOL;
    $dbConfigSetup .= "cp /etc/.db-base /etc/openvpn/login/config.sh 2>/dev/null || true" . PHP_EOL . PHP_EOL;
    
    // Add web server setup for server.txt
    $dbConfigSetup .= "# Setup web server for server info" . PHP_EOL;
    $dbConfigSetup .= "mkdir -p /var/www/html" . PHP_EOL;
    $dbConfigSetup .= "cat > /etc/systemd/system/serverinfo.service << 'SRVEOF'" . PHP_EOL;
    $dbConfigSetup .= "[Unit]" . PHP_EOL;
    $dbConfigSetup .= "Description=Server Info Web Server" . PHP_EOL;
    $dbConfigSetup .= "After=network.target" . PHP_EOL . PHP_EOL;
    $dbConfigSetup .= "[Service]" . PHP_EOL;
    $dbConfigSetup .= "Type=simple" . PHP_EOL;
    $dbConfigSetup .= "WorkingDirectory=/root/.web" . PHP_EOL;
    $dbConfigSetup .= "ExecStart=/usr/bin/php -S 0.0.0.0:5623 -t /root/.web/" . PHP_EOL;
    $dbConfigSetup .= "Restart=always" . PHP_EOL;
    $dbConfigSetup .= "RestartSec=3" . PHP_EOL . PHP_EOL;
    $dbConfigSetup .= "[Install]" . PHP_EOL;
    $dbConfigSetup .= "WantedBy=multi-user.target" . PHP_EOL;
    $dbConfigSetup .= "SRVEOF" . PHP_EOL;
    $dbConfigSetup .= "systemctl daemon-reload" . PHP_EOL;
    $dbConfigSetup .= "systemctl enable serverinfo" . PHP_EOL;
    $dbConfigSetup .= "systemctl start serverinfo" . PHP_EOL . PHP_EOL;
    
    if (in_array($service, $validServices)) {
        $scriptContent  = "#!/bin/bash" . PHP_EOL;
        $scriptContent .= "# Script Variables" . PHP_EOL;
        $scriptContent .= "HOST='$DB_ip';" . PHP_EOL;
        $scriptContent .= "USER='$DB_user';" . PHP_EOL;
        $scriptContent .= "PASS='$DB_pass';" . PHP_EOL;
        $scriptContent .= "DBNAME='$DB_name';" . PHP_EOL;
        $scriptContent .= $dbConfigSetup;
        $scriptContent .= "PORT_TCP='$port_tcp';" . PHP_EOL;
        $scriptContent .= "PORT_UDP='$port_udp';" . PHP_EOL;
        $scriptContent .= "PORT_SSL='$port_ssl';" . PHP_EOL;
        $scriptContent .= "OBFS='$obfs';" . PHP_EOL;
        $scriptContent .= "HYSTERIA_TYPE='$hysteria';" . PHP_EOL;
        
        // Xray specific services
        if (in_array($service, ['debian_xray', 'debian_xray_vless'])) {
            $scriptContent .= "API_LINK='" . rtrim($panelApiUrl, '/') . "/api/authentication';" . PHP_EOL;
            $scriptContent .= "API_KEY='$api_key_enc';" . PHP_EOL;
            $scriptContent .= "DOMAIN=$SUB_DOMAIN" . PHP_EOL;
            $scriptContent .= "NS=$NS_DOMAIN" . PHP_EOL;
            $port_vless_val = (!empty($port_vless) && $port_vless !== 'None') ? $port_vless : '443';
            $scriptContent .= "PORT_VLESS='$port_vless_val';" . PHP_EOL;
            $scriptContent .= "PORT_NTLS='8082';" . PHP_EOL;
        }

        // AIO service
        if (in_array($service, ['debian_aio'])) {
            $scriptContent .= "API_LINK='" . rtrim($panelApiUrl, '/') . "/api/authentication';" . PHP_EOL;
            $scriptContent .= "API_KEY='$api_key_enc';" . PHP_EOL;
            $scriptContent .= "DOMAIN=$SUB_DOMAIN" . PHP_EOL;
            $scriptContent .= "NS=$NS_DOMAIN" . PHP_EOL;
            $port_vless_val = (!empty($port_vless) && $port_vless !== 'None') ? $port_vless : '443';
            $scriptContent .= "PORT_VLESS='$port_vless_val';" . PHP_EOL;
            $scriptContent .= "PORT_NTLS='8082';" . PHP_EOL;
        }
        
    } else {
        echo "Error: Unknown service type '$service'";
        exit;
    }
    
    // Read base script: LOCAL panel files are PRIMARY source (all scripts available)
    // Fallback: GitHub server_script repo (NOT site_url/runutour.com repo)
    $localScriptPath  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'VPN Server script & Repo' . DIRECTORY_SEPARATOR . 'vpn server script' . DIRECTORY_SEPARATOR . $service;
    $localScriptPath2 = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'VPN Server script & Repo' . DIRECTORY_SEPARATOR . 'vpn server script' . DIRECTORY_SEPARATOR . $service;
    $data = false;
    if (file_exists($localScriptPath)) {
        $data = file_get_contents($localScriptPath);
    } elseif (file_exists($localScriptPath2)) {
        $data = file_get_contents($localScriptPath2);
    }
    
    if (empty($data) && $githubAvailable) {
        // Fallback: GitHub server_script repo (source repo, main/master branch)
        $source_branches = ['main', 'master'];
        foreach ($source_branches as $branch) {
            $download_url = "https://raw.githubusercontent.com/{$git_username}/server_script/{$branch}/{$service}";
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $download_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: token {$git_token}"]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $data = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (!empty($data) && $http_code == 200) {
                break;
            }
            $data = false;
        }
    }
    
    // Last resort: combined script from push target (refresh creds in-place)
    if (empty($data) && $githubAvailable && !empty($site_url)) {
        $chFb = curl_init("https://raw.githubusercontent.com/{$git_username}/{$site_url}/{$git_branch}/{$service}");
        curl_setopt($chFb, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($chFb, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($chFb, CURLOPT_HTTPHEADER, ["Authorization: token {$git_token}", "User-Agent: Php/Automated"]);
        curl_setopt($chFb, CURLOPT_TIMEOUT, 15);
        $fbData = curl_exec($chFb);
        $fbCode = curl_getinfo($chFb, CURLINFO_HTTP_CODE);
        curl_close($chFb);
        if (!empty($fbData) && $fbCode == 200 && strlen($fbData) > 200) {
            $fbData = str_replace("\r\n", "\n", $fbData);
            $fbData = preg_replace('/^HOST=\'[^\']*\';/m',      "HOST='$DB_ip';",         $fbData);
            $fbData = preg_replace('/^USER=\'[^\']*\';/m',      "USER='$DB_user';",       $fbData);
            $fbData = preg_replace('/^PASS=\'[^\']*\';/m',      "PASS='$DB_pass';",       $fbData);
            $fbData = preg_replace('/^DBNAME=\'[^\']*\';/m',    "DBNAME='$DB_name';",     $fbData);
            $fbData = preg_replace('/^API_KEY=\'[^\']*\'/m',      "API_KEY='$api_key_enc'", $fbData);
            $panelApiUrlClean = rtrim($panelApiUrl, '/');
            $fbData = preg_replace('/^API_LINK=\'[^\']*\';/m',  "API_LINK='$panelApiUrlClean/api/authentication';", $fbData);
            $fbData = preg_replace('/^PANEL_URL=\'[^\']*\';/m', "PANEL_URL='$panelApiUrl';", $fbData);
            error_log("[push.php] Combined fallback used for $service (" . strlen($fbData) . " bytes)");
            pushFile("$git_username","$git_token","$git_username/$site_url","$git_branch","$service",base64_encode($fbData));
            echo 'Success';
            exit;
        }
    }

    if (empty($data)) {
        $error = "Error: Script '{$service}' not found locally or on GitHub. Add it to panel's 'VPN Server Script' folder.";
        echo $error;
        exit;
    }
    
    // Combine DB config + base script
    $combinedScript = $scriptContent.$data;
    
    // Convert to Unix line endings (remove \r characters)
    $combinedScript = str_replace("\r\n", "\n", $combinedScript);
    $combinedScript = str_replace("\r", "\n", $combinedScript);

    // ── Always apply socks.py dual-mode fix ──────────────────────────────
    if (strpos($combinedScript, 'self.client.sendall(RESPONSE)') !== false
        && strpos($combinedScript, '_is_http') === false) {
        $socksOld = "        self.client.sendall(RESPONSE)\n        self.client_buffer = b''";
        $socksNew = "        # Conditional HTTP 101: WebSocket=101, plain SSL=forward buffer directly\n" .
                    "        _fb = self.client_buffer[:8].upper() if self.client_buffer else b''\n" .
                    "        _is_http = (b'GET ' in _fb or b'POST' in _fb or b'HEAD ' in _fb or\n" .
                    "                    b'CONN' in _fb or b'HTTP' in _fb)\n" .
                    "        if _is_http:\n" .
                    "            self.client.sendall(RESPONSE)\n" .
                    "            self.client_buffer = b''\n" .
                    "        else:\n" .
                    "            if self.client_buffer:\n" .
                    "                self.target.sendall(self.client_buffer)\n" .
                    "            self.client_buffer = b''";
        $combinedScript = str_replace($socksOld, $socksNew, $combinedScript);
    }

    // ── Always fix rc.local regex ────────────────────────────────────────
    $combinedScript = str_replace(
        'grep -oP "(?<\\"api_key\\":\\")',
        'grep -oP "(?<=\\"api_key\\":\\")',
        $combinedScript
    );
    
    // Encode for GitHub upload
    $contentScript = base64_encode($combinedScript);
    
    // Push combined script to GitHub repository (agent fallback download source)
    // Only if GitHub credentials are configured
    if ($githubAvailable && !empty($site_url)) {
        pushFile("$git_username","$git_token","$git_username/$site_url","$git_branch","$service","$contentScript");
    }
    
    echo 'Success';
    
 	}
 }else{
 	echo json_encode(['error' => 'Request was denied. Missing required parameters.']);
}
