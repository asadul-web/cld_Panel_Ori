<?php
/**
 * Resolve Config Endpoint
 * --------------------------------------------------------------------------
 * Called by VPN app (or any authenticated client) to translate a vollam
 * placeholder identifier into the real VLESS credentials.
 *
 * Request (POST, Bearer API key required by router):
 *   {
 *     "action":    "resolve_config",
 *     "vollam_id": "a1b2c3d4e5f60718"          // required
 *   }
 *
 * Response (on success):
 *   {
 *     "success": true,
 *     "message": "Resolved",
 *     "data": {
 *       "vollam_id": "a1b2c3d4e5f60718",
 *       "uuid":      "5d2b10f0-dabf-491a-aa05-333b183f3764",
 *       "host":      "rax1.runutour.info",
 *       "path":      "vollam",
 *       "port":      443,
 *       "server_id": 12
 *     }
 *   }
 *
 * The router (api/v2/index.php) has already validated the bearer key and
 * populated $keyData and $db before including this file.
 * --------------------------------------------------------------------------
 */

if (!isset($keyData) || !isset($db)) {
    http_response_code(500);
    exit('Invalid context');
}

// Input — router parsed $data from POST body; fall back to query string.
$vollamId = trim($data['vollam_id'] ?? $_GET['vollam_id'] ?? '');

if ($vollamId === '') {
    apiResponse(false, 'vollam_id is required', null, 400);
}

// Reject obviously malformed IDs (gen app produces 16 lowercase hex).
if (!preg_match('/^[a-f0-9]{8,64}$/', $vollamId)) {
    apiResponse(false, 'Invalid vollam_id format', null, 400);
}

// ------------------------------------------------------------
// Simple per-key rate limit: max 60 resolves / minute
// ------------------------------------------------------------
$apiKeyId = intval($keyData['id'] ?? 0);
if ($apiKeyId > 0) {
    $rlQuery = "SELECT COUNT(*) AS n FROM vollam_resolve_log
                WHERE api_key_id = $apiKeyId
                  AND created_at >= (NOW() - INTERVAL 1 MINUTE)";
    $rlRes = $db->sql_query($rlQuery);
    $rlRow = $rlRes ? $db->sql_fetchrow($rlRes) : null;
    if ($rlRow && intval($rlRow['n']) > 60) {
        apiResponse(false, 'Rate limit exceeded, slow down', null, 429);
    }
}

// ------------------------------------------------------------
// Lookup
// ------------------------------------------------------------
$safeId = $db->Sanitize($vollamId);
$query = "SELECT vollam_id, real_uuid, real_host, real_path, real_port, server_id, server_name, is_active
          FROM vollam_server_map
          WHERE vollam_id = '$safeId'
          LIMIT 1";
$res = $db->sql_query($query);
$row = $res ? $db->sql_fetchrow($res) : null;

if (!$row) {
    apiResponse(false, 'Unknown vollam_id', null, 404);
}
if (intval($row['is_active']) !== 1) {
    apiResponse(false, 'Config disabled', null, 403);
}

// ------------------------------------------------------------
// Log (best-effort, never fatal)
// ------------------------------------------------------------
$clientIp = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
$clientIp = explode(',', $clientIp)[0];
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
$logSql = "INSERT INTO vollam_resolve_log (vollam_id, api_key_id, client_ip, ua)
           VALUES ('$safeId', $apiKeyId,
                   '" . $db->Sanitize($clientIp) . "',
                   '" . $db->Sanitize($ua) . "')";
@$db->sql_query($logSql);

// ------------------------------------------------------------
// Respond
// ------------------------------------------------------------
apiResponse(true, 'Resolved', [
    'vollam_id' => $row['vollam_id'],
    'uuid'      => $row['real_uuid'],
    'host'      => $row['real_host'],
    'path'      => $row['real_path'],
    'port'      => intval($row['real_port']),
    'server_id' => $row['server_id'] !== null ? intval($row['server_id']) : null,
]);
