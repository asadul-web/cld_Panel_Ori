<?php
/**
 * VPN Panel Pro - Server Agent API Endpoint
 * Handles agent communication: heartbeat, task polling, task reporting
 */

error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__, 3) . '/logs/agent_api.log');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Use lightweight bootstrap - only DB, no Smarty/security/themes
ob_start();
require_once dirname(__DIR__, 3) . '/includes/api_bootstrap.php';
ob_end_clean();

// Get JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Get Authorization header
$headers = getallheaders();
$auth_header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
$api_key = '';

if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
    $api_key = trim($matches[1]);
}

// Validate API key first (before logging to avoid ghost-agent log spam)
if (empty($api_key)) {
    echo json_encode(['error' => 'API key required', 'code' => 'NO_API_KEY'], JSON_UNESCAPED_SLASHES);
    exit;
}

// Get server by API key
$server_query = $db->sql_query("SELECT s.*, a.api_key 
    FROM server_list s 
    JOIN server_api_keys a ON s.server_id = a.server_id 
    WHERE a.api_key = '{$db->SanitizeForSQL($api_key)}' 
    AND a.is_active = 1 
    LIMIT 1");

if (!$server_query || $db->sql_numrows($server_query) === 0) {
    // Log only once per hour per key to avoid spam from deleted-server agents
    $cacheKey = sys_get_temp_dir() . '/inv_key_' . substr(md5($api_key), 0, 8);
    if (!file_exists($cacheKey) || (time() - filemtime($cacheKey)) > 3600) {
        error_log("Invalid API key rejected (logged once/hour): " . substr($api_key, 0, 20) . '...');
        @touch($cacheKey);
    }
    echo json_encode(['error' => 'Invalid API key', 'code' => 'INVALID_KEY'], JSON_UNESCAPED_SLASHES);
    exit;
}

$server = $db->sql_fetchrow($server_query);
$server_id = $server['server_id'];

// Handle actions
$action = $data['action'] ?? '';

switch ($action) {
    case 'heartbeat':
        // Update agent status
        $cpu = floatval($data['cpu'] ?? 0);
        $memory = floatval($data['memory'] ?? 0);
        $disk = floatval($data['disk'] ?? 0);
        
        // Check if agent status exists
        $check = $db->sql_query("SELECT id FROM server_agent_status WHERE server_id = $server_id");
        
        if ($check && $db->sql_numrows($check) > 0) {
            $db->sql_query("UPDATE server_agent_status SET 
                last_heartbeat = NOW(),
                status = 'online',
                cpu_usage = $cpu,
                memory_usage = $memory,
                disk_usage = $disk,
                updated_at = NOW()
                WHERE server_id = $server_id");
        } else {
            $db->sql_query("INSERT INTO server_agent_status 
                (server_id, agent_version, last_heartbeat, status, cpu_usage, memory_usage, disk_usage, updated_at) 
                VALUES ($server_id, '2.0', NOW(), 'online', $cpu, $memory, $disk, NOW())");
        }
        
        // Update server status to active
        $db->sql_query("UPDATE server_list SET status = 1 WHERE server_id = $server_id");
        
        // Update service statuses from agent
        $services = $data['services'] ?? [];
        if (!empty($services)) {
            $hysteria_st = $db->SanitizeForSQL($services['hysteria'] ?? '');
            $tcp_st = $db->SanitizeForSQL($services['openvpn_tcp'] ?? '');
            $udp_st = $db->SanitizeForSQL($services['openvpn_udp'] ?? '');
            $ssl_st = $db->SanitizeForSQL($services['stunnel'] ?? '');
            $squid_st = $db->SanitizeForSQL($services['squid'] ?? '');
            $ssh_st = $db->SanitizeForSQL($services['ssh'] ?? '');
            $dropbear_st = $db->SanitizeForSQL($services['dropbear'] ?? '');
            $xray_st = $db->SanitizeForSQL($services['xray'] ?? '');
            
            $db->sql_query("UPDATE server_list SET 
                hysteria_status = '$hysteria_st',
                tcp_status = '$tcp_st',
                udp_status = '$udp_st',
                ssl_status = '$ssl_st',
                squid_status = '$squid_st',
                ssh_status = '$ssh_st',
                dropbear_status = '$dropbear_st',
                socket_status = '$ssh_st',
                xray_status = '$xray_st'
                WHERE server_id = $server_id");
        }
        
        // Update system info from agent
        $info = $data['info'] ?? [];
        if (!empty($info)) {
            $os = $db->SanitizeForSQL($info['os'] ?? '');
            $mem_info = $db->SanitizeForSQL($info['memory'] ?? '');
            $disk_info = $db->SanitizeForSQL($info['disk'] ?? '');
            $uptime_info = $db->SanitizeForSQL($info['uptime'] ?? '');
            $cpu_model = $db->SanitizeForSQL($info['cpu_model'] ?? '');
            $bandwidth = $db->SanitizeForSQL($info['bandwidth'] ?? '');
            $online = intval($info['online'] ?? 0);
            $hysteria_port = $db->SanitizeForSQL($info['hysteria_port'] ?? '5666');
            $ssh_port = $db->SanitizeForSQL($info['ssh_port'] ?? '22');
            $dropbear_port = $db->SanitizeForSQL($info['dropbear_port'] ?? '0');
            $xray_domain = $db->SanitizeForSQL($info['xray_domain'] ?? '');
            $xray_tls_port = $db->SanitizeForSQL($info['xray_tls_port'] ?? '443');
            $xray_ntls_port = $db->SanitizeForSQL($info['xray_ntls_port'] ?? '80');
            $xray_vmess_fn = $db->SanitizeForSQL($info['xray_vmess'] ?? '');
            $xray_vless_fn = $db->SanitizeForSQL($info['xray_vless'] ?? '');
            $xray_trojan_fn = $db->SanitizeForSQL($info['xray_trojan'] ?? '');
            $xray_ss_fn = $db->SanitizeForSQL($info['xray_ss'] ?? '');
            
            $xray_domain_sql = !empty($xray_domain) ? ", auth_str = '$xray_domain'" : '';
            $xray_links_sql = '';
            if (!empty($xray_vmess_fn)) $xray_links_sql .= ", xray_vmess = '$xray_vmess_fn'";
            if (!empty($xray_vless_fn)) $xray_links_sql .= ", xray_vless = '$xray_vless_fn'";
            if (!empty($xray_trojan_fn)) $xray_links_sql .= ", xray_trojan = '$xray_trojan_fn'";
            if (!empty($xray_ss_fn)) $xray_links_sql .= ", xray_ss = '$xray_ss_fn'";
            $db->sql_query("UPDATE server_list SET 
                os = '$os',
                distro = '$os',
                memory = '$mem_info',
                disk = '$disk_info',
                uptime = '$uptime_info',
                cpu_model = '$cpu_model',
                bandwidth = '$bandwidth',
                online = $online,
                hysteria_port = '$hysteria_port',
                ssh_port = '$ssh_port',
                dropbear_port = '$dropbear_port',
                xray_tls = '$xray_tls_port',
                xray_ntls = '$xray_ntls_port'
                $xray_domain_sql
                $xray_links_sql,
                last_sync = NOW()
                WHERE server_id = $server_id");
        }
        
        echo json_encode(['success' => true, 'message' => 'Heartbeat received'], JSON_UNESCAPED_SLASHES);
        break;
        
    case 'poll_tasks':
        // Get pending tasks for this server
        $tasks_query = $db->sql_query("SELECT task_id, task_type, command, parameters, priority 
            FROM server_tasks 
            WHERE server_id = $server_id 
            AND status = 'pending' 
            ORDER BY priority DESC, created_at ASC 
            LIMIT 10");
        
        $tasks = [];
        if ($tasks_query && $db->sql_numrows($tasks_query) > 0) {
            while ($task = $db->sql_fetchrow($tasks_query)) {
                $tasks[] = [
                    'task_id' => $task['task_id'],
                    'type' => $task['task_type'],
                    'command' => $task['command']
                ];
                
                // Mark as processing
                $db->sql_query("UPDATE server_tasks SET 
                    status = 'processing', 
                    started_at = NOW() 
                    WHERE task_id = {$task['task_id']}");
            }
        }
        
        error_log("Polled tasks for server $server_id: " . count($tasks) . " tasks");
        echo json_encode(['success' => true, 'tasks' => $tasks, 'count' => count($tasks)], JSON_UNESCAPED_SLASHES);
        break;
        
    case 'report_task':
        // Update task status
        $task_id = intval($data['task_id'] ?? 0);
        $status = $db->SanitizeForSQL($data['status'] ?? 'completed');
        $output = $db->SanitizeForSQL($data['output'] ?? '');
        
        if ($task_id > 0) {
            $db->sql_query("UPDATE server_tasks SET 
                status = '$status',
                output = '$output',
                completed_at = NOW()
                WHERE task_id = $task_id 
                AND server_id = $server_id");
            
            // Update server status based on install_protocol task result
            $tq = $db->sql_fetchrow($db->sql_query("SELECT task_type FROM server_tasks WHERE task_id = $task_id LIMIT 1"));
            if (($tq['task_type'] ?? '') === 'install_protocol') {
                if ($status === 'completed') {
                    $db->sql_query("UPDATE server_list SET status = 1, installation_status = 'completed' WHERE server_id = $server_id");
                    error_log("Server $server_id activated after successful install");
                } else {
                    $db->sql_query("UPDATE server_list SET installation_status = 'failed' WHERE server_id = $server_id");
                    error_log("Server $server_id install FAILED");
                }
            }
            
            error_log("Task $task_id reported as $status");
            echo json_encode(['success' => true, 'message' => 'Task status updated'], JSON_UNESCAPED_SLASHES);
        } else {
            error_log("ERROR: Invalid task_id");
            echo json_encode(['error' => 'Invalid task_id'], JSON_UNESCAPED_SLASHES);
        }
        break;
        
    case 'register':
        // Agent registration (optional)
        $agent_version = $data['version'] ?? '2.0';
        $hostname = $data['hostname'] ?? '';
        
        $db->sql_query("UPDATE server_list SET 
            status = 1,
            last_check = NOW()
            WHERE server_id = $server_id");
        
        error_log("Agent registered for server $server_id");
        echo json_encode(['success' => true, 'message' => 'Agent registered', 'server_id' => $server_id], JSON_UNESCAPED_SLASHES);
        break;
        
    default:
        error_log("ERROR: Unknown action: $action");
        echo json_encode(['error' => 'Unknown action', 'code' => 'INVALID_ACTION'], JSON_UNESCAPED_SLASHES);
        break;
}

error_log("=== Request completed ===\n");
