<?php
/**
 * Register / Upsert Vollam Server Mapping (ADMIN ONLY)
 * --------------------------------------------------------------------------
 * Called by the gen app (or admin tooling) to push real VLESS credentials
 * associated with a VollamId, so that clients calling `resolve_config`
 * can later retrieve them.
 *
 * Request (POST, Bearer admin API key required):
 *   {
 *     "action":      "register_vollam_server",
 *     "items": [
 *       {
 *         "vollam_id":   "a1b2c3d4e5f60718",   // required
 *         "real_uuid":   "5d2b10f0-dabf-...",  // required
 *         "real_host":   "rax1.runutour.info", // required
 *         "real_path":   "vollam",             // optional
 *         "real_port":   443,                  // optional, default 443
 *         "server_id":   12,                   // optional
 *         "server_name": "VOLLAM-TLS"          // optional
 *       },
 *       ...
 *     ]
 *   }
 *
 * The router has already validated the bearer token and populated
 * $keyData, $db and $data before including this file.
 *
 * This endpoint requires an admin / superadmin-level key. The router's
 * `server_api_keys` table does NOT have a role column, so we accept either:
 *   (a) key_type = 'admin'   (if you extend the table), OR
 *   (b) any key that matches an entry in `users.api_key` with
 *       user_level in (administrator, superadmin, developer).
 * --------------------------------------------------------------------------
 */

if (!isset($keyData) || !isset($db)) {
    http_response_code(500);
    exit('Invalid context');
}

// ------------------------------------------------------------
// Admin gate
// ------------------------------------------------------------
$isAdmin = false;

// Accept a server_api_keys entry flagged as admin via key_type
if (!empty($keyData['key_type']) && in_array(strtolower($keyData['key_type']), ['admin', 'superadmin', 'developer'], true)) {
    $isAdmin = true;
}

// Also accept if bearer token belongs to a user with admin-level role
if (!$isAdmin) {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    $bearer = trim(str_replace('Bearer ', '', $authHeader));
    if ($bearer !== '') {
        $q = "SELECT user_level FROM users
              WHERE api_key = '" . $db->Sanitize($bearer) . "'
              AND user_level IN ('administrator','superadmin','developer')
              LIMIT 1";
        $r = $db->sql_query($q);
        if ($r && $db->sql_fetchrow($r)) $isAdmin = true;
    }
}

if (!$isAdmin) {
    apiResponse(false, 'Admin privileges required', null, 403);
}

// ------------------------------------------------------------
// Input
// ------------------------------------------------------------
$items = $data['items'] ?? null;

// Allow single-item shorthand
if (!is_array($items) && isset($data['vollam_id'])) {
    $items = [ $data ];
}

if (!is_array($items) || count($items) === 0) {
    apiResponse(false, 'items array is required', null, 400);
}

$inserted = 0;
$updated  = 0;
$skipped  = [];

foreach ($items as $idx => $it) {
    $vid  = trim($it['vollam_id'] ?? '');
    $uuid = trim($it['real_uuid'] ?? '');
    $host = trim($it['real_host'] ?? '');
    $path = trim($it['real_path'] ?? '');
    $port = intval($it['real_port'] ?? 443);
    $sid  = isset($it['server_id']) && $it['server_id'] !== '' ? intval($it['server_id']) : null;
    $sname= trim($it['server_name'] ?? '');

    if ($vid === '' || $uuid === '' || $host === '') {
        $skipped[] = ['index' => $idx, 'reason' => 'vollam_id, real_uuid, real_host all required'];
        continue;
    }
    if (!preg_match('/^[a-f0-9]{8,64}$/', $vid)) {
        $skipped[] = ['index' => $idx, 'reason' => 'invalid vollam_id format'];
        continue;
    }

    $safeVid   = $db->Sanitize($vid);
    $safeUuid  = $db->Sanitize($uuid);
    $safeHost  = $db->Sanitize($host);
    $safePath  = $db->Sanitize($path);
    $safeSname = $db->Sanitize($sname);
    $sidSql    = ($sid === null) ? 'NULL' : intval($sid);
    $sNameSql  = $sname === '' ? 'NULL' : "'$safeSname'";

    // Does it already exist?
    $exRes = $db->sql_query("SELECT id FROM vollam_server_map WHERE vollam_id='$safeVid' LIMIT 1");
    $exRow = $exRes ? $db->sql_fetchrow($exRes) : null;

    if ($exRow) {
        $db->sql_query(
            "UPDATE vollam_server_map SET
                real_uuid   = '$safeUuid',
                real_host   = '$safeHost',
                real_path   = '$safePath',
                real_port   = $port,
                server_id   = $sidSql,
                server_name = $sNameSql,
                is_active   = 1
             WHERE vollam_id = '$safeVid'"
        );
        $updated++;
    } else {
        $db->sql_query(
            "INSERT INTO vollam_server_map
              (vollam_id, real_uuid, real_host, real_path, real_port, server_id, server_name, is_active)
             VALUES
              ('$safeVid','$safeUuid','$safeHost','$safePath',$port,$sidSql,$sNameSql,1)"
        );
        $inserted++;
    }
}

apiResponse(true, 'Registered', [
    'inserted' => $inserted,
    'updated'  => $updated,
    'skipped'  => $skipped,
    'total'    => count($items),
]);
