<?php
mysqli_report(MYSQLI_REPORT_OFF);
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
    $serverip = $db->Sanitize(trim($_POST['serverip']));
    
    $key = $db->encryptor('decrypt', $_POST['_key']);
	$get_key = $db->Sanitize($key);
    
    $sql = "SELECT * FROM server_list WHERE server_ip='$serverip'";
    $qry = $db->sql_query("$sql") OR die();
	$row = $db->sql_fetchrow($qry);
	
	// Get SSH credentials from database
	$server_user = $row['server_user'] ?? 'root';
	$server_pass = $row['server_pass'] ?? '';
	$server_id = $row['server_id'];
	$server_ssh_port = intval($row['port_ssh'] ?? $row['ssh_port'] ?? 22) ?: 22;
    
    if(isset($_POST['submitted'])  == 'server_restart'){
        if($get_key == 'firenetdev'){
            
            $sshSuccess = false;
            $sshOutput = '';
            $rebootCmd = 'reboot';
            // Use sudo for non-root users; pass password via stdin for sudo -S
            $sudoReboot = !empty($server_pass)
                ? 'echo ' . escapeshellarg($server_pass) . ' | sudo -S reboot 2>&1'
                : 'sudo reboot 2>&1';

            // Method 0: Agent task (queued for agent if running on VPS)
            $db->sql_query("INSERT INTO server_tasks (server_id, task_type, command, status, priority, created_by) VALUES ($server_id, 'restart', 'reboot', 'pending', 1, $user_id_2)");

            // Method 1: phpseclib (pure PHP, most compatible)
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
            if (!empty($phpseclibAutoload)) {
                try {
                    $ssh = new \phpseclib3\Net\SSH2($serverip, $server_ssh_port);
                    $ssh->setTimeout(15);
                    if ($ssh->login($server_user, $server_pass)) {
                        $out = $ssh->exec($sudoReboot);
                        $sshSuccess = true;
                        $sshOutput = 'SSH reboot sent via phpseclib' . ($out ? ': '.$out : '');
                    } else {
                        $sshOutput = 'phpseclib: authentication failed';
                    }
                } catch (\Exception $e) {
                    $sshOutput = $e->getMessage();
                }
            }
            
            // Method 2: PHP ssh2 extension
            if (function_exists('ssh2_connect')) {
                $connection = @ssh2_connect($serverip, $server_ssh_port);
                if ($connection && @ssh2_auth_password($connection, $server_user, $server_pass)) {
                    @ssh2_exec($connection, 'reboot &');
                    $sshSuccess = true;
                    $sshOutput = 'SSH reboot sent via ssh2';
                }
            }
            
            // Method 3: SSH_ASKPASS_REQUIRE=force (modern OpenSSH, no DISPLAY/setsid)
            if (function_exists('exec') && !empty($server_pass)) {
                $homeDir = getenv('HOME');
                if ($homeDir && is_dir($homeDir) && is_writable($homeDir)) {
                    $askpass = $homeDir . '/.ap_' . bin2hex(random_bytes(4));
                } else {
                    $parentDir = dirname(__DIR__, 2);
                    $askpass = $parentDir . '/.ap_' . bin2hex(random_bytes(4));
                }
                file_put_contents($askpass, "#!/bin/sh\necho " . escapeshellarg($server_pass) . "\n");
                chmod($askpass, 0700);
                $sshOpts = '-p ' . $server_ssh_port . ' -o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o ConnectTimeout=10 -o NumberOfPasswordPrompts=1 -o PasswordAuthentication=yes -o PubkeyAuthentication=no';
                $sshExec = 'SSH_ASKPASS=' . escapeshellarg($askpass) . ' SSH_ASKPASS_REQUIRE=force ssh ' . $sshOpts . ' ' . escapeshellarg($server_user . '@' . $serverip) . ' "reboot &" 2>&1';
                $outputLines = [];
                exec($sshExec, $outputLines, $returnCode);
                $sshOutput = implode("\n", $outputLines) ?: $sshOutput;
                @unlink($askpass);
                if ($returnCode === 0) {
                    $sshSuccess = true;
                }
            }
            
            if($sshSuccess){
                $restart = $db->sql_query("UPDATE server_list SET status='98' WHERE server_ip='$serverip'");
                if($restart){
                    $success_message = 'Server '.$serverip.' is restarting.';
                    $values['response'] = 1;
                    $values['msg'] = $success_message;
                }else{
                    $error_message = 'Restarting server failed!';
                    $values['response'] = 2;
                    $values['msg'] = $error_message;
                }
            }else{
                $error_message = 'Restarting server failed! ' . htmlspecialchars(substr($sshOutput, 0, 200));
                $values['response'] = 2;
                $values['msg'] = $error_message;
            }
        }else{
            $error_message = 'Site key invalid!';
            $values['response'] = 2;
            $values['msg'] = $error_message;
        }
    }
    echo json_encode($values);
