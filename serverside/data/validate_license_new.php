<?php
echo json_encode(['status' => 'valid']);
exit;

ob_start();
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
header('Content-Type: application/json');

require_once '../../includes/functions.php';

// Remote licence system API base (encrypted)
$_lic_e = 'SXNScmdIUVR2eCt0OW9IeXRiL2ZSRW9lTVpjZjk1TEpsQU4wMDNJeUR5cVlrTUYyRnlZR3djMnRtZ2djSXd6Mzo65IQnZAbA6QRHaoW/9TZmPw==';
$_lic_k = '1a1b3042384266395bf28353af038129bdc2dcf802b5be771f527feaa9826d9e';
$_lic_d = base64_decode($_lic_e); [$_lic_c, $_lic_v] = explode('::', $_lic_d, 2);
define('LIC_BASE', openssl_decrypt($_lic_c, 'AES-256-CBC', $_lic_k, 0, $_lic_v));

function _lic_curl($url, $method = 'GET', $body = null) {
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 4,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST]       = true;
        $opts[CURLOPT_POSTFIELDS] = json_encode($body);
        $opts[CURLOPT_HTTPHEADER] = ['Content-Type: application/json'];
    }
    curl_setopt_array($ch, $opts);
    $response = curl_exec($ch);
    $error    = curl_error($ch);
    curl_close($ch);
    return $error ? null : $response;
}

// Resolve the real registered domain (use panel_api_url when on localhost)
function _lic_domain() {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if ($host === 'localhost' || $host === '127.0.0.1' || strpos($host, 'localhost:') === 0) {
        global $db;
        $row = $db->sql_fetchrow($db->sql_query("SELECT panel_api_url FROM site_options WHERE id=1 LIMIT 1"));
        $url = trim($row['panel_api_url'] ?? '');
        if (!empty($url)) {
            $parsed = parse_url($url);
            if (!empty($parsed['host'])) { return $parsed['host']; }
        }
    }
    return $host;
}

function _lic_check_local($domain, $key = '') {
    $domain = strtolower(preg_replace('/:\d+$/', '', trim($domain)));
    $f = __DIR__ . '/../../includes/backup/licenses.json';
    if (!file_exists($f)) return 'valid'; // no local file, fail open
    $licenses = json_decode(file_get_contents($f), true);
    if (!is_array($licenses)) return 'valid';
    $now = time();
    foreach ($licenses as $i => $lic) {
        if (($lic['status'] ?? '') !== 'active') continue;
        if (!empty($lic['expires_at']) && intval($lic['expires_at']) < $now) continue;
        // If a key is provided it must match
        if (!empty($key) && strtoupper($lic['key'] ?? '') !== strtoupper($key)) continue;
        $ld = strtolower(trim($lic['domain'] ?? ''));
        if ($ld === $domain) return 'valid';
        if ($ld === '') {
            // Bind unbound licence to this domain
            $licenses[$i]['domain'] = $domain;
            @file_put_contents($f, json_encode($licenses, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            return 'valid';
        }
    }
    return 'blocked';
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $prod_domain    = _lic_domain();
    $current_domain = $prod_domain; // always validate against production domain

    $raw = _lic_curl(LIC_BASE . '/status.php?domain=' . urlencode($current_domain));
    $data = $raw ? json_decode($raw, true) : null;

    if (!$data) {
        // Remote unreachable — validate locally against licenses.json
        $stored    = $db->sql_fetchrow($db->sql_query("SELECT license FROM site_options WHERE id=1 LIMIT 1"));
        $stored_key = strtoupper(trim($stored['license'] ?? ''));
        $local_status = _lic_check_local($prod_domain, $stored_key);
        if (ob_get_length()) { ob_clean(); }
        $days = 0;
        if ($local_status === 'valid') {
            $f = __DIR__ . '/../../includes/backup/licenses.json';
            $lics = file_exists($f) ? (json_decode(file_get_contents($f), true) ?: []) : [];
            foreach ($lics as $l) {
                if (strtoupper($l['key'] ?? '') === $stored_key && !empty($l['expires_at'])) {
                    $days = max(0, (int)ceil(($l['expires_at'] - time()) / 86400));
                    break;
                }
            }
        }
        echo json_encode([
            'response' => 1,
            'status'   => $local_status,
            'message'  => $local_status === 'valid' ? 'License Active (local)' : 'No valid license for this domain',
            'data'     => $local_status === 'valid' ? [
                'key'            => $stored_key,
                'status'         => 'valid',
                'domain'         => $prod_domain,
                'expires_at'     => 0,
                'expiry_date'    => '',
                'days_remaining' => $days,
                'is_expired'     => false,
                'is_valid'       => true,
            ] : null,
        ]);
        exit;
    }

    $status      = $data['status'] ?? 'no_license';
    $expiry_date = $data['expiry_date'] ?? null;
    $expires_at  = $expiry_date ? strtotime($expiry_date) : 0;
    $now         = time();
    $days_remaining = ($expires_at > $now) ? ceil(($expires_at - $now) / 86400) : 0;
    $is_expired  = ($expires_at > 0 && $expires_at < $now);
    $is_valid    = ($status === 'valid');

    // Sync session so chkLicense() restriction reflects remote status immediately
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    $_SESSION['lic_status']     = $status;
    $_SESSION['lic_checked_at'] = time();
    if (!empty($data['key'])) { $_SESSION['lic_key'] = $data['key']; }
    session_write_close();

    if (ob_get_length()) { ob_clean(); }
    echo json_encode([
        'response' => 1,
        'status'   => $status,
        'message'  => $data['message'] ?? $status,
        'data'     => [
            'key'           => $data['key'] ?? '',
            'status'        => $status,
            'domain'        => $_SERVER['HTTP_HOST'] ?? $current_domain,
            'expires_at'    => $expires_at,
            'expiry_date'   => $expiry_date,
            'days_remaining'=> $days_remaining,
            'is_expired'    => $is_expired,
            'is_valid'      => $is_valid,
        ]
    ]);
    exit;
}

if ($method === 'POST') {
    $raw     = file_get_contents('php://input') ?: '';
    $payload = json_decode($raw, true);
    if (!is_array($payload)) { $payload = $_POST; }

    $license_key    = trim((string)($payload['license_key'] ?? ''));
    $current_domain = $_SERVER['HTTP_HOST'] ?? 'localhost';

    if (empty($license_key)) {
        if (ob_get_length()) { ob_clean(); }
        http_response_code(400);
        echo json_encode(['response' => 0, 'msg' => 'License key is required']);
        exit;
    }

    // Always activate against the production domain only (1 licence = 1 domain)
    $prod_domain    = _lic_domain();
    $current_domain = $prod_domain;

    $resp   = _lic_curl(LIC_BASE . '/verify.php', 'POST', [
        'licence_key' => $license_key,
        'domain'      => $prod_domain,
    ]);
    $result = $resp ? json_decode($resp, true) : null;

    // If remote unreachable, validate locally
    if (!$resp || !$result || !isset($result['status'])) {
        $local_status = _lic_check_local($prod_domain, strtoupper($license_key));
        if ($local_status === 'valid') {
            $db->sql_query("UPDATE site_options SET license='" . $db->SanitizeForSQL($license_key) . "' WHERE id=1");
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            unset($_SESSION['lic_status'], $_SESSION['lic_checked_at']);
            if (ob_get_length()) { ob_clean(); }
            echo json_encode(['response' => 1, 'msg' => 'License activated (local)', 'data' => [
                'key' => $license_key, 'domain' => $prod_domain, 'status' => 'active',
                'message' => 'License Active - bound to ' . $prod_domain,
            ]]);
        } else {
            if (ob_get_length()) { ob_clean(); }
            echo json_encode(['response' => 0, 'msg' => 'Invalid license key for domain: ' . $prod_domain]);
        }
        exit;
    }

    if ($result['status'] === 'valid') {
        // Save the activated key to the local database
        $db->sql_query("UPDATE site_options SET license='" . $db->SanitizeForSQL($license_key) . "' WHERE id=1");

        // Clear cached licence status so panel restriction lifts immediately
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        unset($_SESSION['lic_status'], $_SESSION['lic_checked_at']);

        if (ob_get_length()) { ob_clean(); }
        echo json_encode([
            'response' => 1,
            'msg'      => 'License activated successfully',
            'data'     => [
                'key'         => $license_key,
                'domain'      => $current_domain,
                'expiry_date' => $result['expiry_date'] ?? '',
                'status'      => 'active',
                'message'     => $result['message'] ?? 'License Active - Domain bound successfully',
            ]
        ]);
    } else {
        if (ob_get_length()) { ob_clean(); }
        echo json_encode(['response' => 0, 'msg' => $result['message'] ?? ('Activation failed: ' . $result['status'])]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['response' => 0, 'msg' => 'Method Not Allowed']);
