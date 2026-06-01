<?php
// Xray VLESS config.json generator - called by VPS cron every minute
// Usage: xray_vless.php?key=<encrypted_api_key>&domain=<domain>
// Returns complete xray vless config.json with all active user UUIDs

error_reporting(0);
require_once '../../includes/functions.php';

// Validate API key — accept both generic DEX keys and server-specific srv_ keys
$key = $_GET['key'] ?? '';
if (empty($key)) {
    http_response_code(403);
    die('Invalid Key');
}

$key_valid = false;
$server_row = null;

// Check server-specific key first (srv_ keys stored in server_list.api_key)
try {
    $res = $db->sql_query("SELECT * FROM server_list WHERE api_key='" . $db->Sanitize($key) . "' LIMIT 1");
    if ($res && $row = $db->sql_fetchrow($res)) {
        $key_valid = true;
        $server_row = $row;
    }
} catch (Throwable $e) {}

// Fallback: generic DEX key
if (!$key_valid) {
    try {
        $d = $db->decrypt_key($key);
        if ($d === 'DEX') $key_valid = true;
    } catch (Throwable $e) {}
}
if (!$key_valid) {
    try {
        $d2 = $db->decrypt_key2($key);
        if ($d2 === 'DEX') $key_valid = true;
    } catch (Throwable $e) {}
}

if (!$key_valid) {
    http_response_code(403);
    die('Invalid Key');
}

// Get domain from parameter or fall back to server hostname from server_list
$domain = trim($_GET['domain'] ?? '');
if (empty($domain) && $server_row) {
    $domain = $server_row['server_domain'] ?? $server_row['server_hostname'] ?? $server_row['server_ip'] ?? '';
}

// Generate UUID from username (deterministic)
function username_to_uuid($username) {
    $hash = md5($username);
    return substr($hash, 0, 8) . '-' . substr($hash, 8, 4) . '-4' . substr($hash, 13, 3) . '-a' . substr($hash, 17, 3) . '-' . substr($hash, 20, 12);
}

// Query active users
$query = $db->sql_query("SELECT user_name, user_pass FROM users WHERE duration > 0 AND is_freeze = 0 AND user_level != 'superadmin' AND user_level != 'developer' AND user_level != 'reseller' ORDER BY user_id DESC");

$vless_clients = [];

while ($row = $db->sql_fetchrow($query)) {
    $username = $row['user_name'] ?? '';
    if (empty($username)) continue;
    
    $uuid = username_to_uuid($username);
    
    $vless_clients[] = [
        'id' => $uuid,
        'email' => $username,
        'level' => 0
    ];
}

// If no users, add a default placeholder
if (empty($vless_clients)) {
    $vless_clients[] = [
        'id' => 'f4d36e7e-c9e4-4f83-9f9b-2c3e8f7a6b5d',
        'email' => 'default@vless'
    ];
}

// Build xray vless server config
$config = [
    'api' => [
        'services' => [
            'HandlerService',
            'LoggerService',
            'StatsService'
        ],
        'tag' => 'api'
    ],
    'inbounds' => [
        // API inbound
        [
            'listen' => '127.0.0.1',
            'port' => 62789,
            'protocol' => 'dokodemo-door',
            'settings' => [
                'address' => '127.0.0.1'
            ],
            'tag' => 'api'
        ],
        // VLESS Non-TLS (Port 80)
        [
            'listen' => null,
            'port' => 80,
            'protocol' => 'vless',
            'settings' => [
                'clients' => $vless_clients,
                'decryption' => 'none'
            ],
            'streamSettings' => [
                'network' => 'ws',
                'security' => 'none',
                'wsSettings' => [
                    'acceptProxyProtocol' => false,
                    'path' => '/vollam',
                    'host' => $domain
                ]
            ],
            'sniffing' => [
                'enabled' => true,
                'destOverride' => ['http', 'tls']
            ]
        ],
        // VLESS TLS (Port 443)
        [
            'listen' => null,
            'port' => 443,
            'protocol' => 'vless',
            'settings' => [
                'clients' => $vless_clients,
                'decryption' => 'none'
            ],
            'streamSettings' => [
                'network' => 'ws',
                'security' => 'tls',
                'tlsSettings' => [
                    'serverName' => $domain,
                    'certificates' => [
                        [
                            'certificateFile' => '/etc/xray/vollam.crt',
                            'keyFile' => '/etc/xray/vollam.key'
                        ]
                    ],
                    'alpn' => ['http/1.1']
                ],
                'wsSettings' => [
                    'acceptProxyProtocol' => false,
                    'path' => '/vollam',
                    'host' => $domain
                ]
            ],
            'sniffing' => [
                'enabled' => true,
                'destOverride' => ['http', 'tls']
            ]
        ]
    ],
    'outbounds' => [
        [
            'protocol' => 'freedom',
            'settings' => [
                'domainStrategy' => 'AsIs'
            ]
        ]
    ],
    'stats' => (object)[],
    'policy' => [
        'levels' => (object)[
            '0' => [
                'handshake' => 2,
                'connIdle' => 120,
                'statsUserDownlink' => true,
                'statsUserUplink' => true
            ]
        ],
        'system' => [
            'statsInboundUplink' => true,
            'statsInboundDownlink' => true,
            'statsOutboundUplink' => true,
            'statsOutboundDownlink' => true
        ]
    ],
    'routing' => [
        'rules' => [
            [
                'type' => 'field',
                'inboundTag' => ['api'],
                'outboundTag' => 'api'
            ]
        ]
    ]
];

header('Content-Type: application/json');
echo json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
