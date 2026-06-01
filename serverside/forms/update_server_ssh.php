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
	$values['response'] = 2;
	$values['msg'] = 'Permission denied.';
	echo json_encode($values);
	exit;
}

$key = $db->encryptor('decrypt', $_POST['_key']);
$get_key = $db->Sanitize($key);

$serverip    = $db->Sanitize(trim($_POST['serverip'] ?? ''));
$server_user = $db->Sanitize(trim($_POST['server_user'] ?? ''));
$server_pass = $db->Sanitize(trim($_POST['server_pass'] ?? ''));

if(isset($_POST['submitted']) == 'update_ssh'){
    if($get_key == 'firenetdev'){

        $valid = true;

        if(empty($serverip)){
            $errormsg[] = 'Server IP is required.';
            $valid = false;
        }
        if(empty($server_user)){
            $errormsg[] = 'SSH username is required.';
            $valid = false;
        }
        if(empty($server_pass)){
            $errormsg[] = 'SSH password is required.';
            $valid = false;
        }

        if($valid){
            // Verify credentials via SSH before saving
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

            $portRow = $db->sql_fetchrow($db->sql_query("SELECT port_ssh FROM server_list WHERE server_ip='".$db->SanitizeForSQL($serverip)."' LIMIT 1"));
            $sshPort = intval($portRow['port_ssh'] ?? 22) ?: 22;

            if(!empty($phpseclibAutoload)){
                try {
                    $ssh = new \phpseclib3\Net\SSH2($serverip, $sshPort);
                    $ssh->setTimeout(12);
                    if(!$ssh->login($server_user, $server_pass)){
                        $values['response'] = 2;
                        $values['msg'] = 'SSH login failed for <strong>'.$server_user.'@'.$serverip.'</strong>. Check username/password.';
                        echo json_encode($values);
                        exit;
                    }
                } catch(\Exception $e){
                    $values['response'] = 2;
                    $values['msg'] = 'Cannot connect to <strong>'.$serverip.':'.$sshPort.'</strong> — '.htmlspecialchars($e->getMessage());
                    echo json_encode($values);
                    exit;
                }
            }

            $update = $db->sql_query(
                "UPDATE server_list SET server_user='".$db->SanitizeForSQL($server_user)."', server_pass='".$db->SanitizeForSQL($server_pass)."' WHERE server_ip='".$db->SanitizeForSQL($serverip)."'"
            );

            if($update){
                $values['response'] = 1;
                $values['msg'] = 'SSH credentials updated for <strong>'.$serverip.'</strong>. Restart should now work.';
            }else{
                $values['response'] = 2;
                $values['msg'] = 'Database update failed.';
            }
        }else{
            $values['response'] = 3;
            $values['errormsg'] = implode(' ', $errormsg);
        }
    }else{
        $values['response'] = 2;
        $values['msg'] = 'Site key invalid!';
    }
}
echo json_encode($values);
