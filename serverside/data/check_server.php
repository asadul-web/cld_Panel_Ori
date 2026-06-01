<?php
ob_start();
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
set_time_limit(60);
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
$values = array();
if($user_id_2 == 1 || $user_level_2 == 'superadmin' || $user_level_2 == 'developer'){
}else{
	echo "<script> swal({ title: 'Error!' , text: 'Sorry, you dont have permission to access this page.', button: false, closeOnClickOutside: false, icon: 'error' })  </script>";
	$db->RedirectToURL($db->base_url());
	exit;
}
    // Port check ALL servers — including those with users (deleted VPS keeps stale user counts)
    $server = $db->sql_query("SELECT server_ip, status, port_ssh, port_tcp FROM server_list LIMIT 30");
	while($server_row = $db->sql_fetchrow($server))
	{
		$server_ip     = $server_row['server_ip'];
		$server_status = intval($server_row['status']);
		$port_ssh      = intval($server_row['port_ssh'] ?? 22);
		$port_tcp      = intval($server_row['port_tcp'] ?? 0);
		if ($port_ssh < 1 || $port_ssh > 65535) { $port_ssh = 22; }

		$is_up = false;
		foreach ([80, $port_ssh, $port_tcp] as $_port) {
		    if ($_port < 1 || $_port > 65535) { continue; }
		    $fp = @fsockopen($server_ip, $_port, $errno, $errstr, 1);
		    if ($fp) { @fclose($fp); $is_up = true; break; }
		}

		if ($is_up) {
		    // Port responded — server is active (covers: installing done, reboot complete, or normal)
		    $db->sql_query("UPDATE server_list SET status = '1', installation_status = 'active' WHERE server_ip = '" . addslashes($server_ip) . "'");
		} elseif ($server_status == 98 || $server_status == 99) {
		    // Still restarting/installing and not yet reachable — leave status unchanged
		} else {
		    // Server unreachable — set offline and clear stale connected user counts
		    $db->sql_query("UPDATE server_list SET status = '0', online = 0, hysteria_online = 0, ssh_online = 0 WHERE server_ip = '" . addslashes($server_ip) . "'");
		}
	}
