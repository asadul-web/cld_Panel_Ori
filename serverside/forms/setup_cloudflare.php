<?php
ob_start();
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
if ($user_id_2 != 1 && $user_level_2 != 'superadmin') {
    echo json_encode(['response' => 2, 'msg' => 'Permission denied']);
    exit;
}

$values = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dns_domain = trim($_POST['dns_domain'] ?? '');
    $dns_zone   = trim($_POST['dns_zone']   ?? '');
    $dns_global = trim($_POST['dns_global'] ?? '');
    $dns_email  = trim($_POST['dns_email']  ?? '');

    if (empty($dns_domain) || empty($dns_zone) || empty($dns_global) || empty($dns_email)) {
        echo json_encode(['response' => 3, 'msg' => 'All fields are required.']);
        exit;
    }

    $enc_domain = $db->encrypt_key2($db->encryptor2('encrypt', $dns_domain));
    $enc_zone   = $db->encrypt_key2($db->encryptor2('encrypt', $dns_zone));
    $enc_global = $db->encrypt_key2($db->encryptor2('encrypt', $dns_global));
    $enc_email  = $db->encrypt_key2($db->encryptor2('encrypt', $dns_email));

    $result = $db->sql_query("UPDATE site_options SET
        dns_domain='".$db->SanitizeForSQL($enc_domain)."',
        dns_zone='".$db->SanitizeForSQL($enc_zone)."',
        dns_global='".$db->SanitizeForSQL($enc_global)."',
        dns_email='".$db->SanitizeForSQL($enc_email)."'
        WHERE id=1");

    if ($result) {
        echo json_encode(['response' => 1, 'msg' => 'Cloudflare DNS settings saved for domain: ' . htmlspecialchars($dns_domain)]);
    } else {
        echo json_encode(['response' => 2, 'msg' => 'Database update failed.']);
    }
    exit;
}

// GET — return current saved domain (decrypted, no keys exposed)
$opt = $db->sql_fetchrow($db->sql_query("SELECT dns_domain FROM site_options WHERE id=1"));
$saved_domain = '';
if ($opt && !empty($opt['dns_domain'])) {
    $saved_domain = $db->encryptor2('decrypt', $db->decrypt_key2($opt['dns_domain']));
}
echo json_encode(['response' => 1, 'saved_domain' => $saved_domain]);
