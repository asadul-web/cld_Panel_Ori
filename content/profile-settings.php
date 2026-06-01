<?php
chkSession();

$smarty->assign('firenet_encrypt', $db->encryptor('encrypt', 'firenetdev'));
$smarty->display("profile-settings.tpl");
