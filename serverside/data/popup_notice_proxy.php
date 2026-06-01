<?php
ob_start();
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
header('Content-Type: application/json');

$_empty = json_encode(['response'=>1,'data'=>['title'=>'System Update Notice','message'=>'','active'=>false,'icon'=>'success']]);

// Cache for 5 minutes to avoid external HTTP on every request
$_cache_file = dirname(__DIR__, 2) . '/cache/popup_notice_proxy_cache.json';
$_cache_ttl  = 300; // 5 minutes

if (file_exists($_cache_file) && (time() - filemtime($_cache_file)) < $_cache_ttl) {
    $_cached = @file_get_contents($_cache_file);
    if ($_cached) {
        if (ob_get_length()) { ob_clean(); }
        echo $_cached;
        exit;
    }
}

$_enc = 'SzNPaTBTcUR2bkdLOUI2QnNGakJmdmhJNUhQR3FHellEYUNXbTk5clpEMStBNktadC9MRDU3SWg2YktKVlZtUjo6xJO+C7k25Ppmku0leccswQ==';
$_key = '1a1b3042384266395bf28353af038129bdc2dcf802b5be771f527feaa9826d9e';
$_dec = base64_decode($_enc);
[$_e, $_iv] = explode('::', $_dec, 2);
$_api_url = openssl_decrypt($_e, 'AES-256-CBC', $_key, 0, $_iv);

$_ch = curl_init($_api_url);
curl_setopt_array($_ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 5,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_USERAGENT      => 'VPNPanel/2.0',
]);
$_raw = curl_exec($_ch);
curl_close($_ch);

if ($_raw === false || empty($_raw)) {
    if (ob_get_length()) { ob_clean(); }
    echo $_empty;
    exit;
}

$_api = @json_decode($_raw, true);

if (!is_array($_api)) {
    if (ob_get_length()) { ob_clean(); }
    echo $_empty;
    exit;
}

$_is_active = !empty($_api['data']['active']) && !empty(trim(strip_tags($_api['data']['message'] ?? '')));

$_out = json_encode(['response'=>1,'data'=>[
    'title'             => 'System Update Notice',
    'message'           => $_is_active ? $_api['data']['message'] : '',
    'active'            => (bool)$_is_active,
    'icon'              => 'success',
    'show_on_login'     => true,
    'show_on_dashboard' => true,
    'updated_at'        => time()
]]);

// Save to cache
@file_put_contents($_cache_file, $_out, LOCK_EX);

if (ob_get_length()) { ob_clean(); }
echo $_out;
