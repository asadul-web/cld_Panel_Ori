<?php
/* Smarty version 3.1.29, created on 2026-05-15 05:25:10
  from "/home/asalo/public_html/templates/apps/sidenav.tpl" */

if ($_smarty_tpl->smarty->ext->_validateCompiled->decodeProperties($_smarty_tpl, array (
  'has_nocache_code' => false,
  'version' => '3.1.29',
  'unifunc' => 'content_6a068406efc1b4_01412668',
  'file_dependency' => 
  array (
    'e07151b6ffa4cd272f65694d1c8012dffbd2c44f' => 
    array (
      0 => '/home/asalo/public_html/templates/apps/sidenav.tpl',
      1 => 1778811877,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_6a068406efc1b4_01412668 ($_smarty_tpl) {
?>
<div class="main-sidebar sidebar-style-2">
<aside id="sidebar-wrapper">

<div class="sidebar-brand mt-2">
<a href="/">
<?php echo $_smarty_tpl->tpl_vars['s_logo']->value;?>

<span 
   class="animate-charcter" 
   data-text="<?php echo $_smarty_tpl->tpl_vars['site_name']->value;?>
"
><?php echo $_smarty_tpl->tpl_vars['site_name']->value;?>
</span>
</a>
</div>

<div class="sidebar-brand sidebar-brand-sm">
    <a href="/"><?php echo $_smarty_tpl->tpl_vars['t_logo']->value;?>
</a>
</div>

<ul class="sidebar-menu">
<?php if ($_smarty_tpl->tpl_vars['user_id_2']->value == '1' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'superadmin' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'reseller') {?>
<li class="menu-header">Main</li>
<li class="<?php echo $_smarty_tpl->tpl_vars['dashboard_active']->value;?>
"><a class="nav-link" href="dashboard"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
<li class="dropdown <?php echo $_smarty_tpl->tpl_vars['create_active']->value;?>
">
<a href="" class="nav-link has-dropdown"><i class="fas fa-user-plus"></i><span>Create</span></a>
<ul class="dropdown-menu">
<li class="<?php echo $_smarty_tpl->tpl_vars['create_user_active']->value;?>
"><a class="nav-link" href="add-user">User</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['create_reseller_active']->value;?>
"><a class="nav-link" href="add-reseller">Reseller</a></li>
</ul>
</li>
<li class="dropdown <?php echo $_smarty_tpl->tpl_vars['manage_active']->value;?>
">
<a href="" class="nav-link has-dropdown"><i class="fas fa-users-cog"></i><span>Manage</span></a>
<ul class="dropdown-menu">
<li class="<?php echo $_smarty_tpl->tpl_vars['manage_user_active']->value;?>
"><a class="nav-link" href="view-user">User List</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['manage_reseller_active']->value;?>
"><a class="nav-link" href="view-reseller">Reseller List</a></li>
</ul>
</li>
<li class="dropdown <?php echo $_smarty_tpl->tpl_vars['logs_active']->value;?>
">
<a href="" class="nav-link has-dropdown"><i class="fas fa-clipboard-list"></i><span>Logs</span></a>
<ul class="dropdown-menu">
<li class="<?php echo $_smarty_tpl->tpl_vars['logs_activity_active']->value;?>
"><a class="nav-link" href="log-activity">Activity Log</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['logs_bulk_active']->value;?>
"><a class="nav-link" href="log-bulk">Bulk Log</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['logs_credit_active']->value;?>
"><a class="nav-link" href="log-credit">Credits Log</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['logs_deleted_active']->value;?>
"><a class="nav-link" href="log-deleted">Deleted Log</a></li>
</ul>
</li>
<li><a class="nav-link" href="privacy-policy"><i class="fas fa-shield-alt"></i> <span>Privacy Policy</span></a></li>
<?php }
if ($_smarty_tpl->tpl_vars['user_id_2']->value == '1' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'superadmin' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'administrator') {?>
<li class="menu-header">Panel</li>
<li class="<?php echo $_smarty_tpl->tpl_vars['server_active']->value;?>
"><a class="nav-link" href="server"><i class="fas fa-server"></i> <span>Servers</span></a></li>
<li class="<?php echo (($tmp = @$_smarty_tpl->tpl_vars['usage_active']->value)===null||$tmp==='' ? '' : $tmp);?>
"><a class="nav-link" href="usage-monitor"><i class="fas fa-chart-bar"></i> <span>Usage Monitor</span></a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['dns_active']->value;?>
"><a class="nav-link" href="dns"><i class="fas fa-cloud"></i> <span>Dns</span></a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['application_active']->value;?>
"><a class="nav-link" href="application"><i class="fab fa-android"></i> <span>Application</span></a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['notification_active']->value;?>
"><a class="nav-link" href="notification"><i class="fas fa-bell"></i> <span>Notification</span></a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['json_active']->value;?>
"><a class="nav-link" href="json"><i class="fas fa-code"></i> <span>Json</span></a></li>
<li class="dropdown <?php echo $_smarty_tpl->tpl_vars['ads_active']->value;?>
">
<a href="" class="nav-link has-dropdown"><i class="fas fa-ad"></i><span>Ads Manager</span></a>
<ul class="dropdown-menu">
<li class="<?php echo $_smarty_tpl->tpl_vars['ads_manage_active']->value;?>
"><a class="nav-link" href="ads-manage">Ads</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['ads_view_active']->value;?>
"><a class="nav-link" href="ads-view">Ads View</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['ads_revenue_active']->value;?>
"><a class="nav-link" href="ads-revenue">Revenue</a></li>
</ul>
</li>
<li class="dropdown <?php echo $_smarty_tpl->tpl_vars['reseller_management_active']->value;?>
">
<a href="" class="nav-link has-dropdown"><i class="fas fa-handshake"></i><span>Reseller Manage</span></a>
<ul class="dropdown-menu">
<li class="<?php echo $_smarty_tpl->tpl_vars['reseller_applications_active']->value;?>
"><a class="nav-link" href="reseller-applications">Applications</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['user_requests_active']->value;?>
"><a class="nav-link" href="user-requests">User Requests</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['reseller_settings_active']->value;?>
"><a class="nav-link" href="reseller-settings">Settings</a></li>
</ul>
</li>
<li class="dropdown <?php echo $_smarty_tpl->tpl_vars['bulk_email_active']->value;?>
">
<a href="" class="nav-link has-dropdown"><i class="fas fa-envelope"></i><span>Bulk Email</span></a>
<ul class="dropdown-menu">
<li class="<?php echo $_smarty_tpl->tpl_vars['email_subscribers_active']->value;?>
"><a class="nav-link" href="email-subscribers">Subscribers</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['email_campaigns_active']->value;?>
"><a class="nav-link" href="email-campaigns">Campaigns</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['email_templates_active']->value;?>
"><a class="nav-link" href="email-templates">Templates</a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['bulk_email_settings_active']->value;?>
"><a class="nav-link" href="bulk-email-settings">Settings</a></li>
</ul>
</li>
<li class="<?php echo $_smarty_tpl->tpl_vars['setting_active']->value;?>
"><a class="nav-link" href="settings"><i class="fas fa-cog"></i> <span>Settings</span></a></li>

<div class="mt-4 mb-4 p-3 hide-sidebar-mini">
<a href="javascript:void(0)" class="btn btn-primary btn-block btn-icon-split" style="white-space: initial;">
<i class="fas fa-rocket"></i> FIGHTER V2Ray
</a>
</div>
          
<?php }
if ($_smarty_tpl->tpl_vars['user_id_2']->value == '2' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'developer') {?>
<li class="menu-header">Main</li>
<li class="<?php echo $_smarty_tpl->tpl_vars['dashboard_active']->value;?>
"><a class="nav-link" href="dashboard"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
<li class="menu-header">Developer</li>
<li class="<?php if (isset($_smarty_tpl->tpl_vars['cloudflare_domains_active']->value)) {
echo $_smarty_tpl->tpl_vars['cloudflare_domains_active']->value;
}?>"><a class="nav-link" href="cloudflare-domains"><i class="fab fa-cloudflare"></i> <span>Cloudflare Domains</span></a></li>
<li class="<?php echo $_smarty_tpl->tpl_vars['devsetting_active']->value;?>
"><a class="nav-link" href="developer-settings"><i class="fas fa-cog"></i> <span>Settings</span></a></li>
<?php }?>
</ul>
</aside>
</div>

<a class="faz-lang" href="#" onclick="toggleLangPicker(event); return false;" title="Translate" style="display:flex;align-items:center;justify-content:center;"><i class="fas fa-globe" style="margin:0;padding:0;line-height:1;"></i></a>
<div id="langPickerPopup" class="notranslate" translate="no"></div>
<div id="google_translate_element"></div>
<a class="faz" href="#" onclick="return false;" type="button" data-theme-toggle><i id="xtoggle"></i></a><?php }
}
