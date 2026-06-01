<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once 'config.php';
mysqli_report(MYSQLI_REPORT_OFF);

if($db->get_client_ip() == 'UNKNOWN'){
	$premium = $db->sql_query("SELECT server_ip, status, port_ssh, port_tcp FROM server_list ORDER BY server_name ASC");
	while($premium_row = $db->sql_fetchrow($premium))
	{
		$server_ip     = $premium_row['server_ip'];
		$server_status = intval($premium_row['status']);
		$port_ssh      = intval($premium_row['port_ssh'] ?? 22);
		$port_tcp      = intval($premium_row['port_tcp'] ?? 0);
		if ($port_ssh < 1 || $port_ssh > 65535) { $port_ssh = 22; }

		// Skip servers that are restarting or installing
		if ($server_status == 98 || $server_status == 99) { continue; }

		$is_up = false;
		foreach ([80, $port_ssh, $port_tcp] as $_port) {
			if ($_port < 1 || $_port > 65535) { continue; }
			$fp = @fsockopen($server_ip, $_port, $errno, $errstr, 2);
			if ($fp) { @fclose($fp); $is_up = true; break; }
		}

		if ($is_up) {
			$db->sql_query("UPDATE server_list SET status = '1', installation_status = 'active' WHERE server_ip = '" . addslashes($server_ip) . "'");
		} else {
			// Server unreachable — set offline and clear stale connected user counts
			$db->sql_query("UPDATE server_list SET status = '0', online = 0, hysteria_online = 0, ssh_online = 0 WHERE server_ip = '" . addslashes($server_ip) . "'");
		}
	}
}
