<?php
error_reporting(0);
ini_set('display_errors', '0');

header('Content-Type: application/json');

// Block direct access
if (basename($_SERVER['SCRIPT_FILENAME']) === 'ovh_root.php') {
    echo json_encode(['response' => 2, 'msg' => 'Direct access denied.']);
    exit;
}

$ip   = trim($_POST['ip']   ?? '');
$user = trim($_POST['user'] ?? '');
$pass = trim($_POST['pass'] ?? '');

if (empty($ip) || empty($user) || empty($pass)) {
    echo json_encode(['response' => 2, 'msg' => 'All fields are required.']);
    exit;
}

if (!filter_var($ip, FILTER_VALIDATE_IP)) {
    echo json_encode(['response' => 2, 'msg' => 'Invalid IP address.']);
    exit;
}

// Commands to enable root SSH login and set password
$escapedPass = str_replace("'", "'\\''", $pass);
$commands = "echo 'root:{$escapedPass}' | chpasswd; "
          . "sed -i 's/^#*PermitRootLogin.*/PermitRootLogin yes/' /etc/ssh/sshd_config; "
          . "sed -i 's/^#*PasswordAuthentication.*/PasswordAuthentication yes/' /etc/ssh/sshd_config; "
          . "systemctl restart sshd 2>/dev/null || service ssh restart 2>/dev/null; "
          . "echo done";

$connected = false;
$errorMsg  = 'Could not connect via SSH. Check IP address and credentials.';

// Try phpseclib3
$phpseclibAutoload = '';
foreach ([
    dirname(__DIR__, 2) . '/includes/phpseclib/vendor/autoload.php',
    dirname(__DIR__, 2) . '/vendor/autoload.php',
] as $_p) {
    if (file_exists($_p)) { $phpseclibAutoload = $_p; break; }
}

if ($phpseclibAutoload) {
    require_once $phpseclibAutoload;
    if (class_exists('phpseclib3\Net\SSH2')) {
        try {
            $ssh = new \phpseclib3\Net\SSH2($ip, 22, 15);
            if ($ssh->login($user, $pass)) {
                $ssh->exec($commands);
                $connected = true;
            } else {
                $errorMsg = 'Authentication failed. Check username and password.';
            }
        } catch (Exception $e) {
            $errorMsg = 'Connection error: ' . $e->getMessage();
        }
    }
}

// Fallback: ssh2 PHP extension
if (!$connected && function_exists('ssh2_connect')) {
    $conn = @ssh2_connect($ip, 22, ['hostkey' => 'ssh-rsa,ssh-dss']);
    if ($conn && @ssh2_auth_password($conn, $user, $pass)) {
        $stream = @ssh2_exec($conn, $commands);
        if ($stream) {
            stream_set_blocking($stream, true);
            stream_get_contents($stream);
            $connected = true;
        }
    } else {
        $errorMsg = 'Authentication failed. Check username and password.';
    }
}

// Fallback: sshpass + system ssh (if available on server)
if (!$connected) {
    $sshpassPath = trim(@shell_exec('which sshpass 2>/dev/null'));
    if (!empty($sshpassPath)) {
        $cmd = sprintf(
            '%s -p %s ssh -o StrictHostKeyChecking=no -o ConnectTimeout=10 %s@%s %s 2>&1',
            escapeshellarg($sshpassPath),
            escapeshellarg($pass),
            escapeshellarg($user),
            escapeshellarg($ip),
            escapeshellarg($commands)
        );
        $output = @shell_exec($cmd);
        if ($output !== null && strpos($output, 'done') !== false) {
            $connected = true;
        } elseif (strpos((string)$output, 'Permission denied') !== false) {
            $errorMsg = 'Authentication failed. Check username and password.';
        }
    }
}

echo json_encode([
    'response' => $connected ? 1 : 2,
    'msg'      => $connected ? 'Root access enabled successfully.' : $errorMsg
]);
