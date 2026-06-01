<?php
// Xray config.json generator - called by VPS cron every minute
// Usage: xray_auth.php?key=<encrypted_api_key>
// Returns complete xray config.json with all active user UUIDs

error_reporting(0);
require_once '../../includes/functions.php';

// Validate API key — accept both generic DEX keys and server-specific srv_ keys
$key = $_GET['key'] ?? '';
if (empty($key)) {
    http_response_code(403);
    die('Invalid Key');
}

$key_valid = false;

// Check server-specific key first (srv_ keys stored in server_list.api_key)
try {
    $res = $db->sql_query("SELECT server_id FROM server_list WHERE api_key='" . $db->Sanitize($key) . "' LIMIT 1");
    if ($res && $db->sql_fetchrow($res)) {
        $key_valid = true;
    }
} catch (Throwable $e) {}

// Fallback: generic DEX key
if (!$key_valid) {
    try {
        if ($db->decrypt_key($key) === 'DEX') $key_valid = true;
    } catch (Throwable $e) {}
}
if (!$key_valid) {
    try {
        if ($db->decrypt_key2($key) === 'DEX') $key_valid = true;
    } catch (Throwable $e) {}
}

if (!$key_valid) {
    http_response_code(403);
    die('Invalid Key');
}

// Generate UUID from username (deterministic)
function username_to_uuid($username) {
    $hash = md5($username);
    return substr($hash, 0, 8) . '-' . substr($hash, 8, 4) . '-4' . substr($hash, 13, 3) . '-a' . substr($hash, 17, 3) . '-' . substr($hash, 20, 12);
}

// Query active users
$query = $db->sql_query("SELECT user_name, user_pass FROM users WHERE duration > 0 AND is_freeze = 0 AND user_level != 'superadmin' AND user_level != 'developer' AND user_level != 'reseller' ORDER BY user_id DESC");

$vmess_clients = [];
$vless_clients = [];
$trojan_clients = [];
$ss_clients = [];

while ($row = $db->sql_fetchrow($query)) {
    $username = $row['user_name'] ?? '';
    if (empty($username)) continue;
    
    $uuid = username_to_uuid($username);
    
    // Decrypt password for shadowsocks
    $plain_pass = '';
    try {
        $plain_pass = $db->encryptor('decrypt', $row['user_pass'] ?? '');
    } catch (Throwable $e) {}
    if (empty($plain_pass)) $plain_pass = $username;
    
    $vmess_clients[] = [
        'id' => $uuid,
        'alterId' => 0,
        'email' => $username,
        'level' => 0
    ];
    
    $vless_clients[] = [
        'id' => $uuid,
        'email' => $username,
        'level' => 0
    ];
    
    $trojan_clients[] = [
        'password' => $uuid,
        'email' => $username,
        'level' => 0
    ];
}

// Build xray server config
$config = [
    'log' => [
        'access' => '/var/log/xray/access.log',
        'error' => '/var/log/xray/error.log',
        'loglevel' => 'warning'
    ],
    'stats' => new stdClass(),
    'api' => [
        'tag' => 'api',
        'services' => ['StatsService']
    ],
    'policy' => [
        'levels' => [
            '0' => [
                'statsUserUplink' => true,
                'statsUserDownlink' => true
            ]
        ],
        'system' => [
            'statsInboundUplink' => true,
            'statsInboundDownlink' => true,
            'statsOutboundUplink' => true,
            'statsOutboundDownlink' => true
        ]
    ],
    'inbounds' => [
        // API inbound
        [
            'listen' => '127.0.0.1',
            'port' => 62789,
            'protocol' => 'dokodemo-door',
            'settings' => ['address' => '127.0.0.1'],
            'tag' => 'api'
        ],
        // VMess WS TLS
        [
            'listen' => '127.0.0.1',
            'port' => 23456,
            'protocol' => 'vmess',
            'settings' => [
                'clients' => $vmess_clients
            ],
            'streamSettings' => [
                'network' => 'ws',
                'wsSettings' => ['path' => '/vmess']
            ],
            'sniffing' => [
                'enabled' => true,
                'destOverride' => ['http', 'tls']
            ],
            'tag' => 'vmess-in'
        ],
        // VLess WS TLS
        [
            'listen' => '127.0.0.1',
            'port' => 24456,
            'protocol' => 'vless',
            'settings' => [
                'clients' => $vless_clients,
                'decryption' => 'none'
            ],
            'streamSettings' => [
                'network' => 'ws',
                'wsSettings' => ['path' => '/vlessws']
            ],
            'sniffing' => [
                'enabled' => true,
                'destOverride' => ['http', 'tls']
            ],
            'tag' => 'vless-in'
        ],
        // Trojan WS TLS
        [
            'listen' => '127.0.0.1',
            'port' => 25456,
            'protocol' => 'trojan',
            'settings' => [
                'clients' => $trojan_clients
            ],
            'streamSettings' => [
                'network' => 'ws',
                'wsSettings' => ['path' => '/trojan-ws']
            ],
            'sniffing' => [
                'enabled' => true,
                'destOverride' => ['http', 'tls']
            ],
            'tag' => 'trojan-in'
        ],
        // Shadowsocks
        [
            'listen' => '127.0.0.1',
            'port' => 30000,
            'protocol' => 'shadowsocks',
            'settings' => [
                'method' => 'aes-128-gcm',
                'password' => !empty($vmess_clients) ? $vmess_clients[0]['id'] : 'default',
                'network' => 'tcp,udp'
            ],
            'streamSettings' => [
                'network' => 'ws',
                'wsSettings' => ['path' => '/ss-ws']
            ],
            'tag' => 'ss-in'
        ],
        // VMess gRPC
        [
            'listen' => '127.0.0.1',
            'port' => 31234,
            'protocol' => 'vmess',
            'settings' => [
                'clients' => $vmess_clients
            ],
            'streamSettings' => [
                'network' => 'grpc',
                'grpcSettings' => ['serviceName' => 'vmess-grpc']
            ],
            'tag' => 'vmess-grpc-in'
        ],
        // VLess gRPC
        [
            'listen' => '127.0.0.1',
            'port' => 32345,
            'protocol' => 'vless',
            'settings' => [
                'clients' => $vless_clients,
                'decryption' => 'none'
            ],
            'streamSettings' => [
                'network' => 'grpc',
                'grpcSettings' => ['serviceName' => 'vless-grpc']
            ],
            'tag' => 'vless-grpc-in'
        ],
        // Trojan gRPC
        [
            'listen' => '127.0.0.1',
            'port' => 33456,
            'protocol' => 'trojan',
            'settings' => [
                'clients' => $trojan_clients
            ],
            'streamSettings' => [
                'network' => 'grpc',
                'grpcSettings' => ['serviceName' => 'trojan-grpc']
            ],
            'tag' => 'trojan-grpc-in'
        ],
        // Shadowsocks gRPC
        [
            'listen' => '127.0.0.1',
            'port' => 30300,
            'protocol' => 'shadowsocks',
            'settings' => [
                'method' => 'aes-128-gcm',
                'password' => !empty($vmess_clients) ? $vmess_clients[0]['id'] : 'default',
                'network' => 'tcp,udp'
            ],
            'streamSettings' => [
                'network' => 'grpc',
                'grpcSettings' => ['serviceName' => 'ss-grpc']
            ],
            'tag' => 'ss-grpc-in'
        ]
    ],
    'outbounds' => [
        [
            'protocol' => 'freedom',
            'settings' => new stdClass(),
            'tag' => 'direct'
        ],
        [
            'protocol' => 'blackhole',
            'settings' => new stdClass(),
            'tag' => 'block'
        ]
    ],
    'routing' => [
        'rules' => [
            [
                'inboundTag' => ['api'],
                'outboundTag' => 'api',
                'type' => 'field'
            ],
            [
                'ip' => ['geoip:private'],
                'outboundTag' => 'block',
                'type' => 'field'
            ],
            [
                'outboundTag' => 'direct',
                'type' => 'field',
                'network' => 'tcp,udp'
            ]
        ]
    ]
];

header('Content-Type: application/json');
echo json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
