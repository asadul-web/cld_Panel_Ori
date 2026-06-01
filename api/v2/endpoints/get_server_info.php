<?php
/**
 * Get Server Info Endpoint - Returns server configuration
 */

if (!isset($keyData) || !isset($db)) {
    http_response_code(500);
    exit('Invalid context');
}

$serverId = $keyData['server_id'];
if (!$serverId) {
    apiResponse(false, 'Server ID not found for this API key', null, 400);
}

// Get server information
$query = "SELECT 
    s.server_id,
    s.server_name,
    s.server_ip,
    s.server_type,
    s.server_port_tcp,
    s.server_port_udp,
    s.server_port_ssl,
    s.github_script_url,
    s.installation_status,
    s.agent_installed,
    a.agent_version,
    a.status as agent_status,
    a.last_heartbeat
FROM server_list s
LEFT JOIN server_agent_status a ON s.server_id = a.server_id
WHERE s.server_id = $serverId";

$result = $db->sql_query($query);
$serverInfo = $db->sql_fetchrow($result);

if (!$serverInfo) {
    apiResponse(false, 'Server not found', null, 404);
}

apiResponse(true, 'Server info retrieved', [
    'server_id' => $serverInfo['server_id'],
    'server_name' => $serverInfo['server_name'],
    'server_ip' => $serverInfo['server_ip'],
    'server_type' => $serverInfo['server_type'],
    'ports' => [
        'tcp' => $serverInfo['server_port_tcp'],
        'udp' => $serverInfo['server_port_udp'],
        'ssl' => $serverInfo['server_port_ssl']
    ],
    'github_script_url' => $serverInfo['github_script_url'],
    'installation_status' => $serverInfo['installation_status'],
    'agent_installed' => (bool)$serverInfo['agent_installed'],
    'agent_version' => $serverInfo['agent_version'],
    'agent_status' => $serverInfo['agent_status'],
    'last_heartbeat' => $serverInfo['last_heartbeat']
]);
