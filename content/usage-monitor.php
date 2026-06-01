<?php
chkSession();
if ($user_id_2 != 1 && $user_level_2 != 'superadmin') {
    header("Location: /dashboard");
    exit;
}
$smarty->assign('usage_active', 'active');
$smarty->display("usage-monitor.tpl");
