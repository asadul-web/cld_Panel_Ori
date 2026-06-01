<?php
// Serve VPN install scripts with DB credentials injected
// Usage: get_script.php?name=debian_ovpnws&tcp=1194&udp=1194&ssl=443&obfs=&hysteria=default&subdomain=&nsdomain=
// This serves as both primary and fallback script source

error_reporting(0);
require_once 'includes/db_config.php';
require_once 'includes/mysql.class.php';
require_once 'includes/panel_url.php';
$db = new mysql_db();
$db->InitDB($DB_host, $DB_user, $DB_pass, $DB_name);

$name = $_GET['name'] ?? '';
$port_tcp = $_GET['tcp'] ?? '';
$port_udp = $_GET['udp'] ?? '';
$port_ssl = $_GET['ssl'] ?? '';
$obfs = $_GET['obfs'] ?? '';
$hysteria = $_GET['hysteria'] ?? 'default';
$SUB_DOMAIN = $_GET['subdomain'] ?? '';
$NS_DOMAIN = $_GET['nsdomain'] ?? '';
$port_vless = (!isset($_GET['vless']) || $_GET['vless'] === '') ? '8444' : trim($_GET['vless']);
$port_ntls = (!isset($_GET['ntls']) || $_GET['ntls'] === '') ? '80' : trim($_GET['ntls']);

// Sanitize: only allow alphanumeric, underscore, hyphen
if (!preg_match('/^[a-zA-Z0-9_-]+$/', $name)) {
    http_response_code(400);
    die('Invalid script name');
}

// Local raw script is PRIMARY source (avoids downloading combined scripts with third-party credentials)
// GitHub is FALLBACK only when local file is missing
$localPath = __DIR__ . '/VPN Server script & Repo/vpn server script/' . $name;
$rawScript = false;
if (file_exists($localPath)) {
    $rawScript = file_get_contents($localPath);
}

// GitHub fallback: only if local file doesn't exist
if ($rawScript === false || trim($rawScript) === '') {
    $git_q = $db->sql_query("SELECT github_username, github_repo, github_branch, github_token FROM site_options WHERE id='1' LIMIT 1");
    $git_r = $db->sql_fetchrow($git_q);
    $gh_user   = trim($git_r['github_username'] ?? '');
    $gh_branch_raw = trim($git_r['github_branch'] ?? '');
    $gh_token  = trim($git_r['github_token'] ?? '');

    // Always use the raw-script source repo, NOT the combined-script repo
    // push.php uploads combined (credentialed) scripts to github_repo — avoid that
    $externalScriptUrl = "https://raw.githubusercontent.com/vollams/server_script/main/{$name}";

    $ctxOpts = ['http' => ['timeout' => 20, 'ignore_errors' => false]];
    if (!empty($gh_token)) {
        $ctxOpts['http']['header'] = "Authorization: token {$gh_token}\r\n";
    }
    $rawScript = @file_get_contents($externalScriptUrl, false, stream_context_create($ctxOpts));
    // If source repo has empty file, try combined from push target with refreshed creds
    if ((!$rawScript || trim($rawScript) === '') && isset($git_r)) {
        $fbRepo = trim($git_r['github_repo'] ?? '');
        $fbBranch = trim($git_r['github_branch'] ?? 'server_script') ?: 'server_script';
        if (!empty($gh_user) && !empty($fbRepo) && !empty($gh_token)) {
            $fbCtx = stream_context_create(['http' => ['timeout' => 15, 'ignore_errors' => true, 'header' => "Authorization: token {$gh_token}\r\n"]]);
            $fbRaw = @file_get_contents("https://raw.githubusercontent.com/{$gh_user}/{$fbRepo}/{$fbBranch}/{$name}", false, $fbCtx);
            if (!empty($fbRaw) && strlen($fbRaw) > 200) {
                $fbPanelUrl = rtrim(get_panel_url(), '/');
                $fbHost = $DB_ip ?? $DB_host;
                $fbKey  = (!empty($_GET['apikey'])) ? trim($_GET['apikey']) : $db->encrypt_key('DEX');
                $fbRaw  = str_replace("\r\n", "\n", $fbRaw);
                $fbRaw  = preg_replace('/^HOST=\'[^\']*\';/m',     "HOST='$fbHost';",       $fbRaw);
                $fbRaw  = preg_replace('/^USER=\'[^\']*\';/m',     "USER='$DB_user';",      $fbRaw);
                $fbRaw  = preg_replace('/^PASS=\'[^\']*\';/m',     "PASS='$DB_pass';",      $fbRaw);
                $fbRaw  = preg_replace('/^DBNAME=\'[^\']*\';/m',   "DBNAME='$DB_name';",    $fbRaw);
                $fbRaw  = preg_replace('/^API_KEY=\'[^\']*\'/m',    "API_KEY='$fbKey'",      $fbRaw);
                $fbRaw  = preg_replace('/^API_LINK=\'[^\']*\';/m', "API_LINK='$fbPanelUrl/api/authentication';", $fbRaw);
                $fbRaw  = preg_replace('/^PANEL_URL=\'[^\']*\';/m',"PANEL_URL='$fbPanelUrl';",  $fbRaw);
                header('Content-Type: text/plain');
                header('Content-Disposition: inline; filename="' . $name . '"');
                echo $fbRaw;
                exit;
            }
        }
    }
}

if ($rawScript === false || trim($rawScript) === '' || strpos($rawScript, '404') === 0) {
    http_response_code(404);
    $triedUrl = isset($externalScriptUrl) ? $externalScriptUrl : 'local only';
    die("Script not found: $name (tried: $triedUrl and local fallback)");
}

// n_monitor reads /etc/.db-base at runtime — serve as-is with no credential injection
if ($name === 'n_monitor') {
    header('Content-Type: text/plain');
    header('Content-Disposition: inline; filename="n_monitor"');
    echo str_replace(["\r\n", "\r"], "\n", $rawScript);
    exit;
}

// Get panel URL and site_url
$panelUrl = get_panel_url();
$site_url_row = $db->sql_fetchrow($db->sql_query("SELECT github_repo FROM site_options WHERE id='1'"));
$site_url = !empty($site_url_row['github_repo']) ? $site_url_row['github_repo'] : str_replace("www.", "", $_SERVER['SERVER_NAME'] ?? 'localhost');

// Accept server-specific API key passed from add_server.php; fall back to generic key
$api_key_enc = (!empty($_GET['apikey'])) ? trim($_GET['apikey']) : $db->encrypt_key('DEX');

// Build script header with DB credentials (same as push.php)
$scriptContent  = "#!/bin/bash" . PHP_EOL;
$scriptContent .= "# Script Variables" . PHP_EOL;
// Use $DB_ip for remote VPS connections (not $DB_host which is localhost)
$remote_db_host = $DB_ip ?? $DB_host;
$scriptContent .= "HOST='$remote_db_host';" . PHP_EOL;
$scriptContent .= "USER='$DB_user';" . PHP_EOL;
$scriptContent .= "PASS='$DB_pass';" . PHP_EOL;
$scriptContent .= "DBNAME='$DB_name';" . PHP_EOL;

// Create database config for VPN panel integration
$scriptContent .= "mkdir -p /etc/xray /etc/vollam /root" . PHP_EOL;
$scriptContent .= "cat > /etc/.db-base << 'DBEOF'" . PHP_EOL;
$scriptContent .= "HOST='$remote_db_host'" . PHP_EOL;
$scriptContent .= "USER='$DB_user'" . PHP_EOL;
$scriptContent .= "PASS='$DB_pass'" . PHP_EOL;
$scriptContent .= "DBNAME='$DB_name'" . PHP_EOL;
$scriptContent .= "API_KEY='$api_key_enc'" . PHP_EOL;
$scriptContent .= "PANEL_URL='$panelUrl'" . PHP_EOL;
$scriptContent .= "API_LINK='$panelUrl/api/authentication'" . PHP_EOL;
$scriptContent .= "DB='$DB_name'" . PHP_EOL;
$scriptContent .= "DBEOF" . PHP_EOL;
$scriptContent .= "chmod 600 /etc/.db-base" . PHP_EOL;
$scriptContent .= "cp /etc/.db-base /root/.db-base" . PHP_EOL;
$scriptContent .= "cp /etc/.db-base /etc/xray/.db-base 2>/dev/null || true" . PHP_EOL;
$scriptContent .= "cp /etc/.db-base /etc/openvpn/login/config.sh 2>/dev/null || true" . PHP_EOL . PHP_EOL;

// Setup web server for server info
$scriptContent .= "mkdir -p /root/.web" . PHP_EOL;
$scriptContent .= "cat > /etc/systemd/system/serverinfo.service << 'SRVEOF'" . PHP_EOL;
$scriptContent .= "[Unit]" . PHP_EOL;
$scriptContent .= "Description=Server Info Web Server" . PHP_EOL;
$scriptContent .= "After=network.target" . PHP_EOL . PHP_EOL;
$scriptContent .= "[Service]" . PHP_EOL;
$scriptContent .= "Type=simple" . PHP_EOL;
$scriptContent .= "WorkingDirectory=/root/.web" . PHP_EOL;
$scriptContent .= "ExecStart=/usr/bin/php -S 0.0.0.0:5623 -t /root/.web/" . PHP_EOL;
$scriptContent .= "Restart=always" . PHP_EOL;
$scriptContent .= "RestartSec=3" . PHP_EOL . PHP_EOL;
$scriptContent .= "[Install]" . PHP_EOL;
$scriptContent .= "WantedBy=multi-user.target" . PHP_EOL;
$scriptContent .= "SRVEOF" . PHP_EOL;
$scriptContent .= "systemctl daemon-reload" . PHP_EOL;
$scriptContent .= "systemctl enable serverinfo" . PHP_EOL;
$scriptContent .= "systemctl start serverinfo" . PHP_EOL;
$scriptContent .= "iptables -I INPUT -p tcp --dport 5623 -j ACCEPT 2>/dev/null || true" . PHP_EOL;
$scriptContent .= "mkdir -p /etc/iptables" . PHP_EOL;
$scriptContent .= "iptables-save > /etc/iptables/rules.v4 2>/dev/null || true" . PHP_EOL . PHP_EOL;

// Port configuration
$scriptContent .= "PORT_TCP='$port_tcp';" . PHP_EOL;
$scriptContent .= "PORT_UDP='$port_udp';" . PHP_EOL;
$scriptContent .= "PORT_SSL='$port_ssl';" . PHP_EOL;
$scriptContent .= "OBFS='$obfs';" . PHP_EOL;
$scriptContent .= "HYSTERIA_TYPE='$hysteria';" . PHP_EOL;

// API credentials — injected for ALL service types so auth cron works everywhere
$scriptContent .= "API_LINK='$panelUrl/api/authentication';" . PHP_EOL;
$scriptContent .= "API_KEY='$api_key_enc';" . PHP_EOL;

// Deploy VPN usage reporter (from panel — supports OpenVPN + Xray)
$gh_base = 'https://raw.githubusercontent.com/vollams/openvpn/refs/heads/main';
$scriptContent .= PHP_EOL;
$scriptContent .= "# Ensure PANEL_URL and API_KEY are in .db-base (used by vpn_reporter)" . PHP_EOL;
$scriptContent .= "grep -q \"PANEL_URL=\" /etc/.db-base 2>/dev/null || echo \"PANEL_URL='$panelUrl'\" >> /etc/.db-base" . PHP_EOL;
$scriptContent .= PHP_EOL;
$scriptContent .= "# Install vpn_reporter from panel (includes Xray support)" . PHP_EOL;
$scriptContent .= "(curl -fsSL '$panelUrl/api/get_reporter.php' -o /usr/local/bin/vpn_reporter \\" . PHP_EOL;
$scriptContent .= " && chmod +x /usr/local/bin/vpn_reporter \\" . PHP_EOL;
$scriptContent .= " && echo 'vpn_reporter OK') || \\" . PHP_EOL;
$scriptContent .= "(curl -fsSL '$gh_base/vpn_reporter' -o /usr/local/bin/vpn_reporter \\" . PHP_EOL;
$scriptContent .= " && chmod +x /usr/local/bin/vpn_reporter \\" . PHP_EOL;
$scriptContent .= " && echo 'vpn_reporter fallback OK') || echo 'vpn_reporter skipped'" . PHP_EOL;
$scriptContent .= PHP_EOL;
$scriptContent .= "# Register cron: vpn_reporter every 2 min" . PHP_EOL;
$scriptContent .= "(crontab -l 2>/dev/null | grep -v 'vpn-reporter\|vpn_reporter'; \\" . PHP_EOL;
$scriptContent .= " echo '*/2 * * * * /usr/local/bin/vpn_reporter >> /var/log/vpn-reporter.log 2>&1') | crontab -" . PHP_EOL;
$scriptContent .= PHP_EOL;

// AIO specific
$aioServices = ['debian_aio'];
if (in_array($name, $aioServices)) {
    $scriptContent .= "DOMAIN=$SUB_DOMAIN" . PHP_EOL;
    $scriptContent .= "NS=$NS_DOMAIN" . PHP_EOL;
    $scriptContent .= "PORT_VLESS='$port_vless';" . PHP_EOL;
    $scriptContent .= "PORT_NTLS='$port_ntls';" . PHP_EOL;
    $scriptContent .= "VMESS_LINK='vmess_config';" . PHP_EOL;
    $scriptContent .= "VLESS_LINK='vless_config';" . PHP_EOL;
    $scriptContent .= "TROJAN_LINK='trojan_config';" . PHP_EOL;
    $scriptContent .= "SS_LINK='ss_config';" . PHP_EOL;
}

// Xray specific
$xrayServices = ['debian_xray', 'debian_xray_vless'];
if (in_array($name, $xrayServices)) {
    $scriptContent .= "DOMAIN=$SUB_DOMAIN" . PHP_EOL;
    $scriptContent .= "NS=$NS_DOMAIN" . PHP_EOL;
    $scriptContent .= "PORT_VLESS='$port_vless';" . PHP_EOL;
    $scriptContent .= "PORT_NTLS='$port_ntls';" . PHP_EOL;
    $scriptContent .= "VMESS_LINK='vmess_config';" . PHP_EOL;
    $scriptContent .= "VLESS_LINK='vless_config';" . PHP_EOL;
    $scriptContent .= "TROJAN_LINK='trojan_config';" . PHP_EOL;
    $scriptContent .= "SS_LINK='ss_config';" . PHP_EOL;
}

// Psiphon specific
$psiphonServices = ['debian_psiphon'];
if (in_array($name, $psiphonServices)) {
    $scriptContent .= "DOMAIN='" . $SUB_DOMAIN . "';" . PHP_EOL;
}

// SSH SlowDNS specific — inject NS domain so install_slowdns uses auto-created Cloudflare NS record
$sshSlowdnsServices = ['debian_ssh_slowdns', 'debian_ssh_wsssl'];
if (in_array($name, $sshSlowdnsServices)) {
    $scriptContent .= "NS=" . $NS_DOMAIN . PHP_EOL;
}

// Cloudflare DNS credentials injection (Xray + AIO need to create A record before SSL issuance)
$cfServices = ['debian_xray', 'debian_xray_vless', 'debian_aio'];
if (in_array($name, $cfServices) && !empty($SUB_DOMAIN)) {
    $cf_zone_id = '';
    $cf_api_key = '';
    $cf_email   = '';
    // Extract base domain: server1.example.com -> example.com
    $domain_parts = explode('.', $SUB_DOMAIN);
    if (count($domain_parts) >= 2) {
        $base_domain = implode('.', array_slice($domain_parts, -2));
        $safe_base   = $db->Sanitize($base_domain);
        // Try cloudflare_domains table first
        $cf_qry = @$db->sql_query("SELECT zone_id, global_api, email FROM cloudflare_domains WHERE domain_name='$safe_base' AND is_active=1 LIMIT 1");
        if ($cf_qry && ($cf_row = $db->sql_fetchrow($cf_qry))) {
            $cf_zone_id = $db->encryptor2('decrypt', $db->decrypt_key2($cf_row['zone_id']));
            $cf_api_key = $db->encryptor2('decrypt', $db->decrypt_key2($cf_row['global_api']));
            $cf_email   = $db->encryptor2('decrypt', $db->decrypt_key2($cf_row['email']));
        }
        // Fallback: site_options global DNS setting
        if (empty($cf_zone_id)) {
            $opt = $db->sql_fetchrow($db->sql_query("SELECT dns_domain, dns_zone, dns_global, dns_email FROM site_options WHERE id=1"));
            if ($opt && !empty($opt['dns_zone'])) {
                $opt_domain = $db->encryptor2('decrypt', $db->decrypt_key2($opt['dns_domain']));
                if (strtolower(trim($opt_domain)) === strtolower($base_domain)) {
                    $cf_zone_id = $db->encryptor2('decrypt', $db->decrypt_key2($opt['dns_zone']));
                    $cf_api_key = $db->encryptor2('decrypt', $db->decrypt_key2($opt['dns_global']));
                    $cf_email   = $db->encryptor2('decrypt', $db->decrypt_key2($opt['dns_email']));
                }
            }
        }
    }
    $scriptContent .= "CF_ZONE_ID='$cf_zone_id';" . PHP_EOL;
    $scriptContent .= "CF_API_KEY='$cf_api_key';" . PHP_EOL;
    $scriptContent .= "CF_EMAIL='$cf_email';" . PHP_EOL;
}

// Combine injected variables with downloaded script
$combinedScript = $scriptContent . $rawScript;

// Convert to Unix line endings
$combinedScript = str_replace("\r\n", "\n", $combinedScript);
$combinedScript = str_replace("\r", "\n", $combinedScript);

// ── Always apply socks.py dual-mode fix (WebSocket→101, plain SSL tunnel→forward directly) ──
// This runs regardless of whether the script came from local files or GitHub fallback.
if (strpos($combinedScript, 'self.client.sendall(RESPONSE)') !== false
    && strpos($combinedScript, '_is_http') === false) {
    $socksOld = "        self.client.sendall(RESPONSE)\n        self.client_buffer = b''";
    $socksNew = "        # Conditional HTTP 101: WebSocket=101, plain SSL tunnel=forward buffer directly\n" .
                "        _fb = self.client_buffer[:8].upper() if self.client_buffer else b''\n" .
                "        _is_http = (b'GET ' in _fb or b'POST' in _fb or b'HEAD' in _fb or\n" .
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

// ── Always fix rc.local API key regex (lookbehind broken in old scripts) ──
$combinedScript = str_replace(
    'grep -oP "(?<\\"api_key\\":\\")',
    'grep -oP "(?<=\\"api_key\\":\\")',
    $combinedScript
);

header('Content-Type: text/plain');
header('Content-Disposition: inline; filename="' . $name . '"');
echo $combinedScript;
