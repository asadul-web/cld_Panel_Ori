<?php
/**
 * Poll Tasks Endpoint - Get Pending Tasks for Server
 */

if (!isset($keyData) || !isset($db)) {
    http_response_code(500);
    exit('Invalid context');
}

$serverId = $keyData['server_id'];
if (!$serverId) {
    apiResponse(false, 'Server ID not found for this API key', null, 400);
}

// Get pending tasks for this server (ordered by priority)
$query = "
    SELECT task_id, task_type, command, parameters, priority
    FROM server_tasks
    WHERE server_id = $serverId AND status = 'pending'
    ORDER BY priority DESC, created_at ASC
    LIMIT 5
";

$result = $db->sql_query($query);

$tasks = [];
while ($row = $db->sql_fetchrow($result)) {
    $tasks[] = [
        'task_id' => $row['task_id'],
        'task_type' => $row['task_type'],
        'command' => $row['command'],
        'parameters' => json_decode($row['parameters'], true)
    ];
    
    // Mark as processing
    $db->sql_query("UPDATE server_tasks SET status = 'processing', started_at = NOW() WHERE task_id = " . intval($row['task_id']));
}

if (empty($tasks)) {
    apiResponse(true, 'No pending tasks', ['tasks' => []]);
} else {
    apiResponse(true, 'Tasks retrieved', ['tasks' => $tasks]);
}
