<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
header('Content-Type: application/json');

$values = array();

try {
    require_once '../../includes/functions.php';

    // Auth check
    if (!isset($user) || !is_logged_in($user)) {
        echo json_encode(['response' => 0, 'msg' => 'Unauthorized']);
        exit;
    }

    if (!isset($user_level_2) || !in_array($user_level_2, ['superadmin', 'developer', 'administrator'])) {
        echo json_encode(['response' => 0, 'msg' => 'Insufficient permissions']);
        exit;
    }

    // Read POST values
    $smtp_host     = trim($_POST['smtp_host']     ?? '');
    $smtp_port     = intval($_POST['smtp_port']    ?? 587);
    $smtp_security = trim($_POST['smtp_security']  ?? 'tls');
    $smtp_username = trim($_POST['smtp_username']  ?? '');
    $smtp_password = trim($_POST['smtp_password']  ?? '');
    $smtp_from_email = trim($_POST['smtp_from_email'] ?? $smtp_username);
    $smtp_from_name  = trim($_POST['smtp_from_name']  ?? 'VPN Panel');

    if (empty($smtp_host) || empty($smtp_username) || empty($smtp_password)) {
        echo json_encode(['response' => 0, 'msg' => 'Please fill in SMTP Host, Username, and Password before testing.']);
        exit;
    }

    // For SSL port 465 we need ssl:// prefix
    $connect_host = $smtp_host;
    if ($smtp_security === 'ssl') {
        $connect_host = 'ssl://' . $smtp_host;
    }

    // ── Connect ──────────────────────────────────────────────────────────────
    $errno  = 0;
    $errstr = '';
    $socket = @stream_socket_client($connect_host . ':' . $smtp_port, $errno, $errstr, 15);

    if (!$socket) {
        echo json_encode([
            'response' => 0,
            'msg'      => 'Cannot connect to ' . $smtp_host . ':' . $smtp_port . ' — ' . $errstr . ' (' . $errno . ')'
        ]);
        exit;
    }

    stream_set_timeout($socket, 15);

    // Helper: read one or multi-line SMTP reply
    function smtp_read($s) {
        $out = '';
        do {
            $line = fgets($s, 1024);
            if ($line === false) break;
            $out .= $line;
        } while (strlen($line) >= 4 && $line[3] === '-');
        return $out;
    }

    // Helper: send command and return reply
    function smtp_cmd($s, $cmd) {
        fwrite($s, $cmd . "\r\n");
        return smtp_read($s);
    }

    // Read greeting
    $greeting = smtp_read($socket);
    if (substr($greeting, 0, 3) !== '220') {
        fclose($socket);
        echo json_encode(['response' => 0, 'msg' => 'Bad server greeting: ' . trim($greeting)]);
        exit;
    }

    // EHLO
    smtp_cmd($socket, 'EHLO localhost');

    // STARTTLS for TLS mode
    if ($smtp_security === 'tls') {
        $r = smtp_cmd($socket, 'STARTTLS');
        if (substr($r, 0, 3) !== '220') {
            fclose($socket);
            echo json_encode(['response' => 0, 'msg' => 'STARTTLS rejected: ' . trim($r)]);
            exit;
        }
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            echo json_encode(['response' => 0, 'msg' => 'TLS negotiation failed. Try port 465 with SSL instead.']);
            exit;
        }
        // Re-EHLO after TLS
        smtp_cmd($socket, 'EHLO localhost');
    }

    // AUTH LOGIN
    $r = smtp_cmd($socket, 'AUTH LOGIN');
    if (substr($r, 0, 3) !== '334') {
        fclose($socket);
        echo json_encode(['response' => 0, 'msg' => 'AUTH LOGIN not accepted: ' . trim($r)]);
        exit;
    }

    // Send username
    $r = smtp_cmd($socket, base64_encode($smtp_username));
    if (substr($r, 0, 3) !== '334') {
        fclose($socket);
        echo json_encode(['response' => 0, 'msg' => 'Username rejected by server: ' . trim($r)]);
        exit;
    }

    // Send password
    $r = smtp_cmd($socket, base64_encode($smtp_password));
    if (substr($r, 0, 3) !== '235') {
        fclose($socket);
        echo json_encode(['response' => 0, 'msg' => 'Authentication failed — wrong email or App Password. Server said: ' . trim($r)]);
        exit;
    }

    // ── Send a real test email ────────────────────────────────────────────────
    $to      = $smtp_username;  // send test to self
    $subject = 'SMTP Test from VPN Panel — ' . date('Y-m-d H:i:s');
    $body    = '<div style="font-family:Arial,sans-serif;max-width:500px;margin:0 auto;background:#f4f6fb;padding:32px;border-radius:8px;">'
             . '<h2 style="color:#1a237e;margin:0 0 12px;">&#x2705; SMTP Test Successful</h2>'
             . '<p style="color:#555;">This email confirms your SMTP settings are working correctly.</p>'
             . '<table style="width:100%;background:#fff;border-radius:6px;padding:16px;font-size:14px;">'
             . '<tr><td style="color:#888;padding:6px;">Host</td><td style="font-weight:700;">' . htmlspecialchars($smtp_host) . ':' . $smtp_port . '</td></tr>'
             . '<tr><td style="color:#888;padding:6px;">Security</td><td style="font-weight:700;">' . strtoupper($smtp_security) . '</td></tr>'
             . '<tr><td style="color:#888;padding:6px;">From</td><td style="font-weight:700;">' . htmlspecialchars($smtp_from_name) . ' &lt;' . htmlspecialchars($smtp_from_email) . '&gt;</td></tr>'
             . '<tr><td style="color:#888;padding:6px;">Sent at</td><td style="font-weight:700;">' . date('Y-m-d H:i:s') . '</td></tr>'
             . '</table></div>';

    $r = smtp_cmd($socket, 'MAIL FROM:<' . $smtp_from_email . '>');
    if (substr($r, 0, 3) !== '250') {
        fclose($socket);
        echo json_encode(['response' => 0, 'msg' => 'MAIL FROM rejected: ' . trim($r)]);
        exit;
    }

    $r = smtp_cmd($socket, 'RCPT TO:<' . $to . '>');
    if (substr($r, 0, 3) !== '250') {
        fclose($socket);
        echo json_encode(['response' => 0, 'msg' => 'RCPT TO rejected: ' . trim($r)]);
        exit;
    }

    $r = smtp_cmd($socket, 'DATA');
    if (substr($r, 0, 3) !== '354') {
        fclose($socket);
        echo json_encode(['response' => 0, 'msg' => 'DATA command failed: ' . trim($r)]);
        exit;
    }

    $headers  = 'From: ' . $smtp_from_name . ' <' . $smtp_from_email . '>' . "\r\n";
    $headers .= 'To: ' . $to . "\r\n";
    $headers .= 'Subject: ' . $subject . "\r\n";
    $headers .= 'MIME-Version: 1.0' . "\r\n";
    $headers .= 'Content-Type: text/html; charset=UTF-8' . "\r\n";
    $headers .= 'Date: ' . date('r') . "\r\n";

    fwrite($socket, $headers . "\r\n" . $body . "\r\n.\r\n");
    $r = smtp_read($socket);
    if (substr($r, 0, 3) !== '250') {
        fclose($socket);
        echo json_encode(['response' => 0, 'msg' => 'Message not accepted by server: ' . trim($r)]);
        exit;
    }

    smtp_cmd($socket, 'QUIT');
    fclose($socket);

    echo json_encode([
        'response' => 1,
        'msg'      => '<strong>SMTP connection successful!</strong><br>'
                    . 'A test email was sent to <strong>' . htmlspecialchars($to) . '</strong>.<br>'
                    . 'Host: ' . htmlspecialchars($smtp_host) . ':' . $smtp_port . ' (' . strtoupper($smtp_security) . ')'
    ]);

} catch (Exception $e) {
    echo json_encode(['response' => 0, 'msg' => 'Server error: ' . $e->getMessage()]);
}
