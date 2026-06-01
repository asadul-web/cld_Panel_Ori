<?php
/**
 * VPN Panel Pro v2.0 - API Router
 * API-Based Architecture (No SSH2)
 */

error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__, 2) . '/logs/api_v2.log');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once dirname(__DIR__, 2) . '/includes/config.php';

// Simple response helper
function apiResponse($success, $message, $data = null, $code = 200) {
    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'timestamp' => time()
    ]);
    exit;
}

// Get request data
$input = file_get_contents('php://input');
$data = json_decode($input, true) ?? [];
$action = $data['action'] ?? $_GET['action'] ?? '';

// Get authorization header
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
$apiKey = str_replace('Bearer ', '', $authHeader);

// Validate API key
if (empty($apiKey)) {
    apiResponse(false, 'API key required', null, 401);
}

// Determine which API key table to use — cache in session to avoid SHOW TABLES on every request
if (!isset($_SESSION)) { @session_start(); }
if (!isset($_SESSION['_sak_exists'])) {
    $tblRes = $db->sql_query("SHOW TABLES LIKE 'server_api_keys'");
    $_SESSION['_sak_exists'] = ($tblRes && $db->sql_numrows($tblRes) > 0) ? 1 : 0;
}
$useServerApiKeys = (bool)$_SESSION['_sak_exists'];

// Check API key in database
if ($useServerApiKeys) {
    $query = "SELECT id, server_id, key_type, is_active FROM server_api_keys WHERE api_key = '" . $db->Sanitize($apiKey) . "' AND is_active = 1";
} else {
    // Legacy fallback: api_keys (assume active)
    $query = "SELECT id, server_id, 'server' AS key_type, 1 AS is_active FROM api_keys WHERE api_key = '" . $db->Sanitize($apiKey) . "'";
}
$result = $db->sql_query($query);
$keyData = $db->sql_fetchrow($result);

if (!$keyData) {
    apiResponse(false, 'Invalid API key', null, 401);
}

// Update last used
if ($useServerApiKeys) {
    $db->sql_query("UPDATE server_api_keys SET last_used = NOW() WHERE id = " . intval($keyData['id']));
} else {
    $db->sql_query("UPDATE api_keys SET last_used_at = NOW() WHERE id = " . intval($keyData['id']));
}

// Route to appropriate handler
switch ($action) {
    case 'heartbeat':
        require_once __DIR__ . '/endpoints/heartbeat.php';
        break;
    
    case 'poll_tasks':
        require_once __DIR__ . '/endpoints/poll_tasks.php';
        break;
    
    case 'report_task':
        require_once __DIR__ . '/endpoints/report_task.php';
        break;
    
    case 'register_server':
        require_once __DIR__ . '/endpoints/register_server.php';
        break;
    
    case 'get_server_info':
        require_once __DIR__ . '/endpoints/get_server_info.php';
        break;

    case 'resolve_config':
        require_once __DIR__ . '/endpoints/resolve_config.php';
        break;

    case 'register_vollam_server':
        require_once __DIR__ . '/endpoints/register_vollam_server.php';
        break;
    
    default:
        apiResponse(false, 'Unknown action: ' . $action, null, 400);
}
