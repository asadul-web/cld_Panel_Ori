<?php
ob_start();
header('Content-Type: application/json');
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';

$api_key = $db->Sanitize(trim($_REQUEST['key']    ?? ''));
$domain  = $db->Sanitize(trim($_REQUEST['domain'] ?? ''));
$ip      = $db->Sanitize(trim($_REQUEST['ip']     ?? ''));

if (empty($api_key) || empty($domain) || empty($ip)) {
    echo json_encode(['response' => 0, 'msg' => 'Missing required parameters: key, domain, ip']);
    exit;
}

if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
    echo json_encode(['response' => 0, 'msg' => 'Invalid IP address format']);
    exit;
}

// Validate API key — same DEX-type check as xray_vless.php
try {
    $d = $db->decrypt_key($api_key);
    if ($d !== 'DEX') {
        $d2 = $db->decrypt_key2($api_key);
        if ($d2 !== 'DEX') {
            echo json_encode(['response' => 0, 'msg' => 'Invalid API key']);
            exit;
        }
    }
} catch (Throwable $e) {
    echo json_encode(['response' => 0, 'msg' => 'Invalid API key']);
    exit;
}

// Parse domain: "sub.example.com" → hostname="sub", root="example.com"
$domain_lower = strtolower(trim($domain));
$parts        = explode('.', $domain_lower);

if (count($parts) < 3) {
    echo json_encode(['response' => 0, 'msg' => 'Domain must be a subdomain e.g. server1.yourdomain.com']);
    exit;
}

$root_domain = implode('.', array_slice($parts, -2));  // e.g. "example.com"
$hostname    = implode('.', array_slice($parts, 0, -2)); // e.g. "server1"

// --- Find matching Cloudflare credentials ---
$cf_zone = $cf_global = $cf_email = $cf_domain = '';
$cf_row  = null;

// Try cloudflare_domains table first (multi-domain support)
$cf_q = $db->sql_query("SELECT * FROM cloudflare_domains WHERE is_active = 1");
while ($row = $db->sql_fetchrow($cf_q)) {
    $dec = $db->encryptor2('decrypt', $db->decrypt_key2($row['domain_name']));
    if (strtolower(trim($dec)) === $root_domain) {
        $cf_zone   = $db->encryptor2('decrypt', $db->decrypt_key2($row['zone_id']));
        $cf_global = $db->encryptor2('decrypt', $db->decrypt_key2($row['global_api']));
        $cf_email  = $db->encryptor2('decrypt', $db->decrypt_key2($row['email']));
        $cf_domain = $dec;
        $cf_row    = $row;
        break;
    }
}

// Fallback: site_options global DNS setting
if (empty($cf_zone)) {
    $opt = $db->sql_fetchrow($db->sql_query("SELECT dns_domain, dns_zone, dns_global, dns_email FROM site_options WHERE id=1"));
    if ($opt && !empty($opt['dns_zone'])) {
        $cf_domain_dec = $db->encryptor2('decrypt', $db->decrypt_key2($opt['dns_domain']));
        if (strtolower(trim($cf_domain_dec)) === $root_domain) {
            $cf_zone   = $db->encryptor2('decrypt', $db->decrypt_key2($opt['dns_zone']));
            $cf_global = $db->encryptor2('decrypt', $db->decrypt_key2($opt['dns_global']));
            $cf_email  = $db->encryptor2('decrypt', $db->decrypt_key2($opt['dns_email']));
            $cf_domain = $cf_domain_dec;
        }
    }
}

if (empty($cf_zone)) {
    echo json_encode(['response' => 0, 'msg' => "No Cloudflare config found for: {$root_domain}. Add it under DNS Settings."]);
    exit;
}

$full_record = $hostname . '.' . $cf_domain;

// Check if A record already exists
$chk = curl_init("https://api.cloudflare.com/client/v4/zones/{$cf_zone}/dns_records?type=A&name=" . urlencode($full_record));
curl_setopt_array($chk, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER     => [
        "X-Auth-Email: {$cf_email}",
        "X-Auth-Key: {$cf_global}",
        "Content-Type: application/json",
    ],
]);
$existing    = json_decode(curl_exec($chk), true);
curl_close($chk);
$existing_id = $existing['result'][0]['id'] ?? null;

// Build payload
$payload = json_encode([
    'type'    => 'A',
    'name'    => $full_record,
    'content' => $ip,
    'ttl'     => 1,
    'proxied' => false,
]);

if ($existing_id) {
    $ch = curl_init("https://api.cloudflare.com/client/v4/zones/{$cf_zone}/dns_records/{$existing_id}");
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
} else {
    $ch = curl_init("https://api.cloudflare.com/client/v4/zones/{$cf_zone}/dns_records/");
    curl_setopt($ch, CURLOPT_POST, true);
}

curl_setopt_array($ch, [
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER     => [
        "X-Auth-Email: {$cf_email}",
        "X-Auth-Key: {$cf_global}",
        "Content-Type: application/json",
    ],
]);
$result = json_decode(curl_exec($ch), true);
curl_close($ch);

if ($result['success'] ?? false) {
    $record_id = $result['result']['id'];
    $action    = $existing_id ? 'updated' : 'created';

    if (!$existing_id && $cf_row) {
        $db->sql_query("INSERT IGNORE INTO dns
            (record_id, host_name, domain_name, ip_address, record_type, status, global_api, zone_id, email)
            VALUES
            ('".$db->SanitizeForSQL($record_id)."',
             '".$db->SanitizeForSQL($full_record)."',
             '".$db->SanitizeForSQL($cf_row['domain_name'])."',
             '".$db->SanitizeForSQL($ip)."',
             'A', 1,
             '".$db->SanitizeForSQL($cf_row['global_api'])."',
             '".$db->SanitizeForSQL($cf_row['zone_id'])."',
             '".$db->SanitizeForSQL($cf_row['email'])."')");
    }

    echo json_encode(['response' => 1, 'msg' => "DNS A record {$action}: {$full_record} → {$ip}"]);
} else {
    $error = $result['errors'][0]['message'] ?? 'Cloudflare API error';
    echo json_encode(['response' => 0, 'msg' => $error]);
}
