<?php
// SMTP Helper functions for the reseller system - Updated to use Gmail SMTP

// Load Gmail SMTP helper
require_once dirname(__FILE__) . '/gmail_smtp_helper.php';

function sendEmailWithSMTP($to_email, $to_name, $subject, $body, $is_html = true) {
    global $db;

    // Load SMTP settings from database
    $smtp_settings = array();
    $settings_result = $db->sql_query("SELECT setting_name, setting_value FROM reseller_settings WHERE setting_name LIKE 'smtp_%'");
    if($settings_result) {
        while($setting = $db->sql_fetchrow($settings_result)) {
            $smtp_settings[$setting['setting_name']] = $setting['setting_value'];
        }
    }

    $smtp_host     = !empty($smtp_settings['smtp_host'])       ? $smtp_settings['smtp_host']     : 'smtp.gmail.com';
    $smtp_port     = !empty($smtp_settings['smtp_port'])        ? intval($smtp_settings['smtp_port']) : 587;
    $smtp_security = !empty($smtp_settings['smtp_security'])    ? $smtp_settings['smtp_security'] : 'tls';
    $smtp_username = !empty($smtp_settings['smtp_username'])    ? $smtp_settings['smtp_username'] : '';
    $smtp_password = !empty($smtp_settings['smtp_password'])    ? $smtp_settings['smtp_password'] : '';
    $from_email    = !empty($smtp_settings['smtp_from_email'])  ? $smtp_settings['smtp_from_email'] : $smtp_username;
    $from_name     = !empty($smtp_settings['smtp_from_name'])   ? $smtp_settings['smtp_from_name']  : 'VPN Panel';

    // Use SMTP if credentials are configured (smtp_enabled flag optional)
    if(!empty($smtp_username) && !empty($smtp_password)) {

        $result = sendGmailSMTP($smtp_username, $smtp_password, $to_email, $subject, $body, $smtp_host, $smtp_port, $smtp_security);

        if($result === "SUCCESS") {
            return true;
        }

        error_log("SMTP send failed to $to_email: $result");
        return false;
    }

    // Fallback: PHP mail()
    $headers  = "From: $from_name <$from_email>\r\n";
    $headers .= $is_html ? "Content-Type: text/html; charset=UTF-8\r\n" : "Content-Type: text/plain; charset=UTF-8\r\n";
    return mail($to_email, $subject, $body, $headers);
}

function getEmailSettings() {
    global $db;
    
    $settings = array();
    $settings_query = "SELECT setting_name, setting_value FROM reseller_settings";
    $settings_result = $db->sql_query($settings_query);
    
    if($settings_result) {
        while($setting = $db->sql_fetchrow($settings_result)) {
            $settings[$setting['setting_name']] = $setting['setting_value'];
        }
    }
    
    return $settings;
}
