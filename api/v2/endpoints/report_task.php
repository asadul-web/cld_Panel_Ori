<?php
/**
 * Report Task Endpoint - Task Execution Result
 */

if (!isset($keyData) || !isset($db)) {
    http_response_code(500);
    exit('Invalid context');
}

$serverId = $keyData['server_id'];
$taskId = intval($data['task_id'] ?? 0);
$status = $data['status'] ?? 'failed';
$output = $data['output'] ?? '';
$errorMessage = $data['error'] ?? '';

if (!$taskId) {
    apiResponse(false, 'Task ID required', null, 400);
}

// Validate status
$validStatuses = ['completed', 'failed', 'cancelled'];
if (!in_array($status, $validStatuses)) {
    $status = 'failed';
}

// Update task status
$query = "
    UPDATE server_tasks 
    SET status = '" . $db->Sanitize($status) . "', 
        output = '" . $db->Sanitize($output) . "', 
        error_message = '" . $db->Sanitize($errorMessage) . "', 
        completed_at = NOW()
    WHERE task_id = $taskId AND server_id = $serverId
";

if ($db->sql_query($query)) {
    // Log the result
    $logType = ($status === 'completed') ? 'success' : 'error';
    $logMessage = "Task #$taskId $status";
    
    $db->sql_query("
        INSERT INTO server_logs (server_id, log_type, message, details)
        VALUES ($serverId, '$logType', '" . $db->Sanitize($logMessage) . "', '" . $db->Sanitize($output) . "')
    ");
    
    apiResponse(true, 'Task result recorded', [
        'task_id' => $taskId,
        'status' => $status
    ]);
} else {
    apiResponse(false, 'Failed to update task', null, 500);
}
