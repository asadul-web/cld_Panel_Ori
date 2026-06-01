<?php
/**
 * Agent Bootstrap — Auto-install endpoint
 * VPS runs: curl -fsSL https://PANEL/agent/bootstrap.php | bash
 * Panel detects VPS IP, returns install.sh with API key pre-embedded.
 */
error_reporting(0);
ini_set('display_errors', '0');

ob_start();
require_once dirname(__DIR__) . '/includes/api_bootstrap.php';
ob_end_clean();

// Detect caller IP (the VPS that is calling this endpoint)
$caller_ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
$caller_ip = trim(explode(',', $caller_ip)[0]);

// Build panel URL
$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$panel_url = rtrim($scheme . '://' . $host, '/');

// Look up server by IP
$server_query = $db->sql_query("SELECT s.server_id FROM server_list s WHERE s.server_ip = '" . $db->SanitizeForSQL($caller_ip) . "' LIMIT 1");

if (!$server_query || $db->sql_numrows($server_query) === 0) {
    // IP not found — return error as shell comment so bash shows it
    header('Content-Type: text/plain');
    echo "#!/bin/bash\n";
    echo "echo 'ERROR: VPS IP $caller_ip not found in panel. Add this server first.'\n";
    echo "exit 1\n";
    exit;
}

$server = $db->sql_fetchrow($server_query);
$server_id = intval($server['server_id']);

// Get API key
$key_query = $db->sql_query("SELECT api_key FROM server_api_keys WHERE server_id = $server_id AND is_active = 1 AND key_type = 'server' LIMIT 1");

if (!$key_query || $db->sql_numrows($key_query) === 0) {
    header('Content-Type: text/plain');
    echo "#!/bin/bash\n";
    echo "echo 'ERROR: No API key for server_id $server_id. Delete and re-add the server.'\n";
    echo "exit 1\n";
    exit;
}

$key_row  = $db->sql_fetchrow($key_query);
$api_key  = $key_row['api_key'];

// Read install.sh and embed panel_url + api_key by replacing the empty defaults
$install_sh = file_get_contents(__DIR__ . '/install.sh');

// install.sh sets: PANEL_URL="" and API_KEY="" near the top — replace with real values
// Argument parsing still runs but finds no args, so these defaults stay in effect
$install_sh = str_replace('PANEL_URL=""', 'PANEL_URL=' . escapeshellarg($panel_url), $install_sh);
$install_sh = str_replace('API_KEY=""',   'API_KEY='   . escapeshellarg($api_key),   $install_sh);

header('Content-Type: text/plain; charset=utf-8');
echo $install_sh;
