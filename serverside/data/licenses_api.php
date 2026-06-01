<?php
ob_start();
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
header('Content-Type: application/json');

$licenses_file = __DIR__ . '/../../includes/backup/licenses.json';

// Get requesting domain — strip port, lowercase
$domain = strtolower(trim($_GET['domain'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost')));
$domain = preg_replace('/:\d+$/', '', $domain);

// Load license data
$licenses = [];
if (file_exists($licenses_file)) {
    $raw = file_get_contents($licenses_file);
    $licenses = json_decode($raw, true);
    if (!is_array($licenses)) $licenses = [];
}

$now = time();
$matched     = null;
$matched_idx = null;

// Priority: exact domain match first, then unbound (empty domain)
foreach ($licenses as $idx => $lic) {
    if (($lic['status'] ?? '') !== 'active') continue;
    if (!empty($lic['expires_at']) && intval($lic['expires_at']) < $now) continue;

    $lic_domain = strtolower(trim($lic['domain'] ?? ''));

    if ($lic_domain === $domain) {
        $matched     = $lic;
        $matched_idx = $idx;
        break; // exact match wins
    }
    if ($lic_domain === '' && $matched_idx === null) {
        $matched     = $lic;
        $matched_idx = $idx;
    }
}

if ($matched === null) {
    if (ob_get_length()) ob_clean();
    echo json_encode(['status' => 'blocked', 'msg' => 'No valid license found for domain: ' . $domain]);
    exit;
}

// Bind an unbound license to this domain (first-use domain lock)
if (empty($licenses[$matched_idx]['domain'])) {
    $licenses[$matched_idx]['domain'] = $domain;
    @file_put_contents($licenses_file, json_encode($licenses, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $matched['domain'] = $domain;
}

if (ob_get_length()) ob_clean();
echo json_encode([
    'status'     => 'valid',
    'key'        => $matched['key'] ?? '',
    'domain'     => $matched['domain'],
    'expires_at' => $matched['expires_at'] ?? null,
]);
