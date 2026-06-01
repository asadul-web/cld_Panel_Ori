<?php
// No chkSession() here — this page must be accessible when licence is invalid
global $user, $user_level_2, $user_id_2, $smarty;

if (!is_logged_in($user)) {
    header("Location: /login");
    exit;
}

$lic_status = $_SESSION['lic_status'] ?? 'no_license';

$status_map = [
    'no_license' => ['label' => 'No Licence Found',   'msg' => 'No active licence is registered for this domain. Please activate a licence key to continue using the panel.', 'icon' => 'fas fa-key',        'color' => 'warning'],
    'expired'    => ['label' => 'Licence Expired',     'msg' => 'Your panel licence has expired. Please renew your licence to restore full access.',                              'icon' => 'fas fa-clock',      'color' => 'danger'],
    'blocked'    => ['label' => 'Licence Blocked',     'msg' => 'Your panel licence has been blocked. Please contact support or activate a new licence key.',                     'icon' => 'fas fa-ban',        'color' => 'danger'],
];

$info = $status_map[$lic_status] ?? $status_map['no_license'];

$is_admin = ($user_id_2 == '1' || $user_level_2 == 'superadmin' || $user_level_2 == 'administrator');

$smarty->assign('lic_status', $lic_status);
$smarty->assign('lic_info',   $info);
$smarty->assign('is_admin',   $is_admin);
$smarty->display("license-blocked.tpl");
