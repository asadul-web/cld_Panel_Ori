<?php
/**
 * VPN Panel Pro - API v1 Router
 * Routes requests to appropriate endpoints
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Simple router - redirect to endpoints
$path = $_SERVER['REQUEST_URI'] ?? '';

if (strpos($path, '/api/v1/endpoints/') !== false) {
    // Already at endpoint, let it handle
    echo json_encode(['error' => 'Direct endpoint access']);
} else {
    echo json_encode([
        'status' => 'ok',
        'version' => '1.0',
        'message' => 'VPN Panel API v1',
        'endpoints' => [
            '/api/v1/endpoints/server.php' => 'Server agent communication'
        ]
    ]);
}
