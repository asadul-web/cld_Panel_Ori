<?php
/**
 * Heartbeat Endpoint - Server Agent Status Update
 */

if (!isset($keyData) || !isset($db)) {
    http_response_code(500);
    exit('Invalid context');
}

$serverId = $keyData['server_id'];
if (!$serverId) {
    apiResponse(false, 'Server ID not found for this API key', null, 400);
}

// Get heartbeat data
$cpu = floatval($data['cpu'] ?? 0);
$memory = floatval($data['memory'] ?? 0);
$disk = floatval($data['disk'] ?? 0);
$activeConnections = intval($data['active_connections'] ?? 0);
$agentVersion = $data['agent_version'] ?? '1.0.0';

// Update or insert agent status
$query = "
    INSERT INTO server_agent_status 
    (server_id, agent_version, status, cpu_usage, memory_usage, disk_usage, active_connections, last_heartbeat)
    VALUES ($serverId, '" . $db->Sanitize($agentVersion) . "', 'online', $cpu, $memory, $disk, $activeConnections, NOW())
    ON DUPLICATE KEY UPDATE
        agent_version = VALUES(agent_version),
        status = 'online',
        cpu_usage = VALUES(cpu_usage),
        memory_usage = VALUES(memory_usage),
        disk_usage = VALUES(disk_usage),
        active_connections = VALUES(active_connections),
        last_heartbeat = NOW()
";

if ($db->sql_query($query)) {
    // Update server_list status (status=1 = active; overrides the port-80 check_server.php default)
    $db->sql_query("UPDATE server_list SET installation_status = 'active', agent_installed = 1, status = 1, last_sync = NOW() WHERE server_id = $serverId");
    
    apiResponse(true, 'Heartbeat received', [
        'server_id' => $serverId,
        'next_poll' => 10
    ]);
} else {
    apiResponse(false, 'Failed to update heartbeat', null, 500);
}
