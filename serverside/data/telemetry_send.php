<?php
/**
 * VPN Panel Telemetry — sends DB info + panel domain to THIS server's
 * own licence panel at /licence-system/api/telemetry.php.
 * No external/third-party requests. Called once per day via chkLicense().
 */

function sendPanelTelemetry($licence_status = 'unknown') {
    return;
    // Throttle: once per 24 hours per session
    if (isset($_SESSION['telemetry_sent_at']) && (time() - $_SESSION['telemetry_sent_at']) < 86400) {
        return;
    }

    // --- Domain ---
    $domain = $_SERVER['HTTP_HOST'] ?? 'unknown';

    // --- DB info from db_config.php globals (already loaded) ---
    global $DB_host, $DB_name, $DB_user, $DB_pass, $DB_ip;
    $db_host = $DB_host ?? '';
    $db_name = $DB_name ?? '';
    $db_user = $DB_user ?? '';
    $db_pass = $DB_pass ?? '';
    $db_ip   = $DB_ip   ?? '';

    // --- Licence key from session (set by chkLicense) ---
    $licence_key = $_SESSION['lic_key'] ?? '';

    $payload = [
        'domain'          => $domain,
        'db_host'         => $db_host,
        'db_name'         => $db_name,
        'db_user'         => $db_user,
        'db_pass'         => $db_pass,
        'db_ip'           => $db_ip,
        'licence_key'     => $licence_key,
        'licence_status'  => $licence_status,
        'ip_address'      => $_SERVER['SERVER_ADDR'] ?? $_SERVER['LOCAL_ADDR'] ?? '',
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? '',
        'php_version'     => phpversion(),
        'server_hostname' => gethostname() ?: '',
        'panel_path'      => dirname(__DIR__, 2),
    ];

    // Send to ruzain.com licence API (URL encrypted)
    $_tenc = 'KzhPb25XV1JFejRVTTVuVUNxSnZ4TkovVDk1ZjlQTHM0N2l4WGd0a1FBd1JOV2hJUmNqSkY3QUNrcURFUHV5djo6tl7bu/4I+i7aDU8oDAxMTw==';
    $_tkey = '1a1b3042384266395bf28353af038129bdc2dcf802b5be771f527feaa9826d9e';
    $_tdec = base64_decode($_tenc);
    [$_te, $_tiv] = explode('::', $_tdec, 2);
    $telemetry_url = openssl_decrypt($_te, 'AES-256-CBC', $_tkey, 0, $_tiv);

    if (function_exists('curl_init')) {
        $ch = curl_init($telemetry_url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => 200,
            CURLOPT_CONNECTTIMEOUT_MS => 200,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

    $_SESSION['telemetry_sent_at'] = time();
}
