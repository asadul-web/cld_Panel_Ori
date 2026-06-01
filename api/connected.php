<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../includes/functions.php';

// Validate inputs
if (!isset($_GET['ip']) || empty($_GET['ip'])) {
    echo 'failed';
    exit;
}

$ip = trim($_GET['ip']);
$total = isset($_GET['total']) ? (int)$_GET['total'] : 0;

// Validate IP format
if (!filter_var($ip, FILTER_VALIDATE_IP)) {
    echo 'failed';
    exit;
}
$ip = $db->Sanitize($ip);

// Update server online count and mark as active (status=1) so it leaves INSTALLING state
$sql = "UPDATE server_list SET online='$total', last_update=NOW(), status=1 WHERE server_ip='$ip'";
$qry = $db->sql_query($sql);

if ($qry) {
    echo 'success';
} else {
    echo 'failed';
}
