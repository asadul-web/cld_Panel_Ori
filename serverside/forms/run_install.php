<?php
/**
 * run_install.php — Direct VPN Install via SSH
 * SSH to VPS, fire single background curl|bash command, return immediately.
 */
set_time_limit(60);
error_reporting(0);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
header('Content-Type: application/json');

$server_id = intval($_POST['server_id'] ?? 0);
if (!$server_id) {
    echo json_encode(['response' => 2, 'msg' => 'Invalid server ID.']);
    exit;
}

// Load server info
$sq = $db->sql_query("SELECT s.*, k.api_key 
    FROM server_list s 
    LEFT JOIN server_api_keys k ON k.server_id = s.server_id AND k.is_active = 1 AND k.key_type = 'server'
    WHERE s.server_id = $server_id LIMIT 1");

if (!$sq || $db->sql_numrows($sq) === 0) {
    echo json_encode(['response' => 2, 'msg' => 'Server not found.']);
    exit;
}
$server    = $db->sql_fetchrow($sq);
$serverip  = $server['server_ip'];
$serverport= intval($server['port_ssh'] ?? $server['server_port'] ?? 22) ?: 22;
$serveruser= $server['server_user'] ?? 'root';
$serverpass= (string)($server['server_pass'] ?? '');
$servertype= intval($server['server_type'] ?? 1);
$apiKey    = $server['api_key'] ?? '';

// Map servertype → script name
$serviceMap = [
    1=>'debian_aio', 2=>'debian_hysteria', 3=>'debian_hysteria',
    4=>'debian_aio', 5=>'debian_aio',      6=>'debian_aio',
    7=>'debian_aio', 8=>'debian_aio',      9=>'debian_aio',
    17=>'debian_xray_vless',
];
$service = $serviceMap[$servertype] ?? 'debian_aio';

// Panel URL (for get_script.php endpoint)
$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$panelUrl = rtrim($scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), '/');
$optRow   = $db->sql_fetchrow($db->sql_query("SELECT panel_api_url FROM site_options WHERE id=1 LIMIT 1"));
if (!empty($optRow['panel_api_url'])) { $panelUrl = rtrim($optRow['panel_api_url'], '/'); }

// Build the get_script.php URL — panel injects DB credentials before serving script
$scriptEndpoint = $panelUrl . '/get_script.php?name=' . urlencode($service)
    . '&tcp='  . urlencode($server['port_tcp']  ?? '1194')
    . '&udp='  . urlencode($server['port_udp']  ?? '110')
    . '&ssl='  . urlencode($server['port_ssl']  ?? '443')
    . '&obfs=' . urlencode($server['server_obfs'] ?? 'vollam');

// Pre-check: verify get_script.php returns a valid bash script before sending to VPS
$checkScript = @file_get_contents($scriptEndpoint, false, stream_context_create(['http'=>['timeout'=>15,'ignore_errors'=>true]]));
if ($checkScript === false || strlen(trim($checkScript)) < 20 || strpos($checkScript,'#!/bin/bash') === false) {
    $previewMsg = htmlspecialchars(substr((string)$checkScript, 0, 200));
    echo json_encode(['response'=>2,'msg'=>
        'get_script.php did not return a valid bash script for <code>'.$service.'</code>.<br>'
       .'<small>URL tried: '.htmlspecialchars($scriptEndpoint).'</small><br>'
       .'<small>Response preview: '.$previewMsg.'</small><br>'
       .'<strong>Fix:</strong> Configure GitHub username/repo in panel Settings, or ensure the <code>'.$service.'</code> script exists in your GitHub repo.'
    ]);
    exit;
}

// Load phpseclib
$phpseclibLoaded = false;
foreach ([
    dirname(__DIR__,2).'/includes/phpseclib/vendor/autoload.php',
    dirname(__DIR__,2).'/vendor/autoload.php',
] as $_p) {
    if (!$phpseclibLoaded && file_exists($_p)) {
        @include_once $_p;
        if (class_exists('\\phpseclib3\\Net\\SSH2')) { $phpseclibLoaded = true; break; }
    }
}
if (!$phpseclibLoaded) {
    echo json_encode(['response'=>2,'msg'=>'phpseclib not found. Run setup_phpseclib.php?confirm=yes first.']);
    exit;
}

try {
    $ssh = new \phpseclib3\Net\SSH2($serverip, $serverport);
    $ssh->setTimeout(30); // Just for connect+login, command fires and returns fast

    if (!$ssh->login($serveruser, $serverpass)) {
        echo json_encode(['response'=>2,'msg'=>'SSH login failed for '.$serveruser.'@'.$serverip.':'.$serverport.'. Check password in server settings.']);
        exit;
    }

    // Build wrapper script that:
    //  1. Runs the VPN install (script already on VPS from base64 write below)
    //  2. Notifies panel when done → marks server ACTIVE (no agent needed)
    //  3. Installs the agent for future monitoring/heartbeats
    $wrapperScript = "#!/bin/bash\n"
        . "PANEL_URL=" . escapeshellarg($panelUrl) . "\n"
        . "API_KEY="   . escapeshellarg($apiKey)   . "\n"
        . "LOG=/tmp/vpn_panel_install.log\n"
        . "echo '[wrapper] Starting VPN install' >> \$LOG\n"
        . "bash /tmp/vpn_panel_install.sh >> \$LOG 2>&1\n"
        . "EXIT_CODE=\$?\n"
        . "echo '[wrapper] VPN install exit code: '\$EXIT_CODE >> \$LOG\n"
        . "# Notify panel regardless of exit code\n"
        . "curl -s -X POST \"\${PANEL_URL}/agent/notify_install.php\" "
        .     "-d \"api_key=\${API_KEY}&status=completed\" "
        .     "-o /tmp/notify_result.txt 2>&1 || true\n"
        . "cat /tmp/notify_result.txt >> \$LOG 2>/dev/null\n"
        . "# Install agent for future monitoring\n"
        . "wget -qO /tmp/agent_install.sh \"\${PANEL_URL}/agent/install.sh\" 2>>\$LOG "
        .     "&& bash /tmp/agent_install.sh --panel-url=\"\${PANEL_URL}\" --api-key=\"\${API_KEY}\" >>/tmp/agent_install.log 2>&1 || true\n"
        . "echo '[wrapper] Done' >> \$LOG\n";

    // Write script files via SFTP (binary protocol, no Linux ARG_MAX/argument-length limits)
    // Huge base64 echo args silently fail in SSH exec when > ~128KB
    if (!class_exists('\phpseclib3\Net\SFTP')) {
        echo json_encode(['response'=>2,'msg'=>'phpseclib SFTP class not found.']);
        exit;
    }
    $sftp = new \phpseclib3\Net\SFTP($serverip, $serverport);
    $sftp->setTimeout(120);
    if (!$sftp->login($serveruser, $serverpass)) {
        echo json_encode(['response'=>2,'msg'=>'SFTP login failed for '.$serverip.'. Check server credentials.']);
        exit;
    }
    if (!$sftp->put('/tmp/vpn_panel_install.sh', $checkScript)) {
        echo json_encode(['response'=>2,'msg'=>'SFTP: could not write /tmp/vpn_panel_install.sh on VPS. Disk full?']);
        exit;
    }
    if (!$sftp->put('/tmp/vpn_wrapper.sh', $wrapperScript)) {
        echo json_encode(['response'=>2,'msg'=>'SFTP: could not write /tmp/vpn_wrapper.sh on VPS.']);
        exit;
    }

    // Files are on VPS — run tiny chmod+nohup command via SSH exec
    $runCmd = 'chmod +x /tmp/vpn_panel_install.sh /tmp/vpn_wrapper.sh'
            . ' && nohup bash /tmp/vpn_wrapper.sh > /tmp/vpn_panel_install.log 2>&1 </dev/null &'
            . ' && echo VPN_PID_$!';
    $output = $ssh->exec($runCmd);
    $pid    = '';
    if (preg_match('/VPN_PID_(\d+)/', $output, $m)) { $pid = $m[1]; }

    $db->sql_query("UPDATE server_list SET installation_status='installing' WHERE server_id=$server_id");

    echo json_encode([
        'response' => 1,
        'msg' => '<li>&#10003; Install started on <code>'.htmlspecialchars($serverip).'</code></li>'
               . '<li>VPN script sent directly via SSH. Installing in background.</li>'
               . ($pid ? '<li>Background PID: '.$pid.'</li>' : '<li style="color:orange">No PID returned — check SSH connection.</li>')
               . '<li>Server will go <strong>ACTIVE</strong> automatically when install completes (10-30 min).</li>'
               . '<li><small>Log: <code>tail -f /tmp/vpn_panel_install.log</code> on VPS</small></li>'
    ]);

} catch (\Throwable $e) {
    echo json_encode(['response'=>2,'msg'=>'SSH error: '.htmlspecialchars($e->getMessage())]);
}
