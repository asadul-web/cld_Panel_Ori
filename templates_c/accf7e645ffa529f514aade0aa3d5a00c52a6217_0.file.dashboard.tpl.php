<?php
/* Smarty version 3.1.29, created on 2026-05-15 05:25:10
  from "/home/asalo/public_html/templates/dashboard.tpl" */

if ($_smarty_tpl->smarty->ext->_validateCompiled->decodeProperties($_smarty_tpl, array (
  'has_nocache_code' => false,
  'version' => '3.1.29',
  'unifunc' => 'content_6a068406edf0f7_48856341',
  'file_dependency' => 
  array (
    'accf7e645ffa529f514aade0aa3d5a00c52a6217' => 
    array (
      0 => '/home/asalo/public_html/templates/dashboard.tpl',
      1 => 1778811885,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
    'file:css/custom_css.tpl' => 1,
    'file:apps/topnav.tpl' => 1,
    'file:apps/sidenav.tpl' => 1,
    'file:js/page/custom_js.tpl' => 1,
    'file:js/page/dashboard_js.tpl' => 1,
    'file:js/page/notification_js.tpl' => 1,
    'file:js/page/search_js.tpl' => 1,
  ),
),false)) {
function content_6a068406edf0f7_48856341 ($_smarty_tpl) {
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
<title><?php echo $_smarty_tpl->tpl_vars['site_name']->value;?>
 — <?php echo $_smarty_tpl->tpl_vars['site_description']->value;?>
</title>
<link rel="shortcut icon" href="<?php echo $_smarty_tpl->tpl_vars['site_logo']->value;?>
" type="image/x-icon">
<link rel="icon" href="<?php echo $_smarty_tpl->tpl_vars['site_logo']->value;?>
" type="image/x-icon">

<!-- Preconnect to external domains for faster loading -->
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
<link rel="preconnect" href="https://cdn.datatables.net" crossorigin>
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
<link rel="dns-prefetch" href="https://fonts.gstatic.com">

<!-- Critical CSS loaded immediately -->
<link rel="stylesheet" href="/dist/modules/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="/dist/css-<?php echo $_smarty_tpl->tpl_vars['site_theme']->value;?>
/style.css">
<link rel="stylesheet" href="/dist/css-<?php echo $_smarty_tpl->tpl_vars['site_theme']->value;?>
/components.css">

<!-- Non-critical CSS deferred -->
<link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'" integrity="sha512-1ycn6IcaQQ40/MKBW2W4Rhis/DbILU74C1vSrLJxCq57o941Ym01SwNsOMqvEBFlcgUa6xLiPY/NS5R+E6ztJQ==" crossorigin="anonymous">
<link rel="preload" href="https://cdn.datatables.net/v/bs4/dt-1.13.6/b-2.4.2/r-2.5.0/sr-1.3.0/datatables.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<link rel="preload" href="/dist/sweetalert2/sweetalert2.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/v/bs4/dt-1.13.6/b-2.4.2/r-2.5.0/sr-1.3.0/datatables.min.css">
    <link rel="stylesheet" href="/dist/sweetalert2/sweetalert2.min.css">
</noscript>
<?php $_smarty_tpl->smarty->ext->_subtemplate->render($_smarty_tpl, "file:css/custom_css.tpl", $_smarty_tpl->cache_id, $_smarty_tpl->compile_id, 0, $_smarty_tpl->cache_lifetime, array(), 0, false);
?>

<style>
.placeholder-loading {
    height: 30px;
    opacity: 0.7;
}

.card-body {
    transition: all 0.3s ease;
}

.stats-reseller, .stats-user, .stats-online, .stats-server {
    font-size: 1.5rem;
    font-weight: bold;
    min-height: 30px;
}

/* Optimize loading animations */
.spinner-border-sm {
    width: 1rem;
    height: 1rem;
}

/* Preload critical elements */
.card-statistic-2 {
    opacity: 1;
    transform: translateY(0);
    transition: opacity 0.3s ease, transform 0.3s ease;
}

/* Simple Header Styling */
.section-header {
    padding: 15px 0;
    margin-bottom: 20px;
}

/* Top 5 Statistics Cards using original template design */
.top5-loading {
    padding: 20px;
    text-align: center;
}

.top5-content .list-group-item {
    border: none;
    border-bottom: 1px solid #f0f0f0;
    padding: 12px 15px;
    transition: background-color 0.2s ease;
}

.top5-content .list-group-item:hover {
    background-color: #f8f9fa;
}

.top5-content .list-group-item:last-child {
    border-bottom: none;
}

.top5-content .badge {
    font-size: 0.75em;
    padding: 4px 8px;
}

.top5-content h6 {
    font-size: 0.9em;
    font-weight: 600;
    margin-bottom: 2px;
}

.top5-content small {
    font-size: 0.75em;
}

/* ===== SERVER STATUS CARDS ===== */
.server-status-section .section-title {
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #6777ef;
    margin-bottom: 12px;
}

.server-card {
    border-radius: 12px;
    border: 1px solid rgba(103,119,239,0.15);
    background: #fff;
    overflow: hidden;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    margin-bottom: 14px;
}

[data-theme="dark"] .server-card {
    background: #252d3d;
    border-color: rgba(255,255,255,0.08);
}

.server-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(103,119,239,0.18);
}

.server-card-header {
    display: flex;
    align-items: center;
    padding: 10px 14px 8px;
    gap: 10px;
    border-bottom: 1px solid rgba(0,0,0,0.05);
}

[data-theme="dark"] .server-card-header {
    border-bottom-color: rgba(255,255,255,0.06);
}

.server-flag {
    width: 28px;
    height: 20px;
    object-fit: cover;
    border-radius: 3px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.2);
    flex-shrink: 0;
}

.server-name {
    font-weight: 700;
    font-size: 0.88rem;
    flex: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.server-status-badge {
    font-size: 0.68rem;
    padding: 2px 8px;
    border-radius: 20px;
    font-weight: 600;
    flex-shrink: 0;
}

.server-status-badge.online  { background: #d4edda; color: #155724; }
.server-status-badge.offline { background: #f8d7da; color: #721c24; }
.server-status-badge.install { background: #fff3cd; color: #856404; }

[data-theme="dark"] .server-status-badge.online  { background: rgba(40,167,69,0.25);  color: #63ed7a; }
[data-theme="dark"] .server-status-badge.offline { background: rgba(220,53,69,0.25);  color: #fc544b; }
[data-theme="dark"] .server-status-badge.install { background: rgba(255,193,7,0.25);  color: #ffd85a; }

.server-card-body {
    padding: 10px 14px 12px;
}

.server-stat-row {
    display: flex;
    gap: 8px;
    margin-bottom: 8px;
}

/* Stat pill */
.server-stat {
    flex: 1;
    text-align: center;
}

.server-stat-label {
    font-size: 0.65rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #aaa;
    margin-bottom: 2px;
    font-weight: 600;
}

.server-stat-value {
    font-size: 0.82rem;
    font-weight: 700;
}

/* Progress bar ring wrapper */
.server-resource {
    margin-bottom: 7px;
}

.server-resource-label {
    display: flex;
    justify-content: space-between;
    font-size: 0.72rem;
    margin-bottom: 3px;
    font-weight: 600;
}

.server-resource-label span:first-child { color: #888; }
.server-resource-label span:last-child  { font-weight: 700; }

.resource-bar {
    height: 6px;
    border-radius: 4px;
    background: rgba(0,0,0,0.07);
    overflow: hidden;
    position: relative;
}

[data-theme="dark"] .resource-bar { background: rgba(255,255,255,0.08); }

.resource-fill {
    height: 100%;
    border-radius: 4px;
    width: 0%;
    transition: width 1.1s cubic-bezier(.4,0,.2,1);
    position: relative;
    overflow: hidden;
}

.resource-fill::after {
    content: '';
    position: absolute;
    top: 0; left: -100%;
    width: 60%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0%   { left: -100%; }
    100% { left: 200%; }
}

.fill-cpu   { background: linear-gradient(90deg, #6777ef, #a855f7); }
.fill-ram   { background: linear-gradient(90deg, #63ed7a, #0ea5e9); }
.fill-disk  { background: linear-gradient(90deg, #fc544b, #fd7e14); }
.fill-bw    { background: linear-gradient(90deg, #ffc107, #ff7043); }

.fill-high  { background: linear-gradient(90deg, #fc544b, #c0392b); }

.server-bw-total {
    font-size: 0.72rem;
    color: #888;
    margin-top: 6px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.server-bw-total strong { color: #6777ef; }

.server-online-count {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.78rem;
    font-weight: 700;
    color: #28a745;
}

.pulse-dot {
    width: 7px; height: 7px;
    border-radius: 50%;
    background: #28a745;
    animation: pulse-anim 1.5s infinite;
    flex-shrink: 0;
}

@keyframes pulse-anim {
    0%,100% { transform: scale(1);   opacity: 1; }
    50%      { transform: scale(1.5); opacity: 0.6; }
}

.no-agent-text {
    font-size: 0.7rem;
    color: #bbb;
    font-style: italic;
}

/* Counter animation */
@keyframes countUp {
    from { opacity: 0; transform: translateY(6px); }
    to   { opacity: 1; transform: translateY(0); }
}

.server-stat-value.animated { animation: countUp 0.5s ease forwards; }

/* skeleton loader for server cards */
.server-skeleton {
    border-radius: 12px;
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 200% 100%;
    animation: skeleton-wave 1.4s infinite;
    height: 140px;
    margin-bottom: 14px;
}

[data-theme="dark"] .server-skeleton {
    background: linear-gradient(90deg, #2a3347 25%, #333d52 50%, #2a3347 75%);
    background-size: 200% 100%;
}

@keyframes skeleton-wave {
    0%   { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

.servers-empty {
    text-align: center;
    padding: 30px 10px;
    color: #bbb;
    font-size: 0.85rem;
}
/* Activity Log Styles */
.activity-list .list-group-item {
    border-left-width: 3px !important;
    padding: 12px 15px;
    transition: all 0.2s ease;
}

.activity-list .list-group-item:hover {
    background-color: #f8f9fa;
    transform: translateX(2px);
}

.activity-list .list-group-item:first-child {
    border-top: none;
}

.activity-list .list-group-item .text-success {
    color: #28a745 !important;
}

.activity-list .list-group-item .text-warning {
    color: #ffc107 !important;
}

.activity-list .list-group-item .text-info {
    color: #17a2b8 !important;
}

.activity-empty {
    padding: 30px 15px;
}

</style>
</head>
<body>

<div class="center" id="loading">
    <div class='building-blocks'>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
    </div>
</div>

<div class="main-wrapper">

<?php $_smarty_tpl->smarty->ext->_subtemplate->render($_smarty_tpl, "file:apps/topnav.tpl", $_smarty_tpl->cache_id, $_smarty_tpl->compile_id, 0, $_smarty_tpl->cache_lifetime, array(), 0, false);
?>

<?php $_smarty_tpl->smarty->ext->_subtemplate->render($_smarty_tpl, "file:apps/sidenav.tpl", $_smarty_tpl->cache_id, $_smarty_tpl->compile_id, 0, $_smarty_tpl->cache_lifetime, array(), 0, false);
?>


<div class="main-content">
<section class="section">
<div class="section-header">
<h1>Dashboard</h1>
<div class="section-header-breadcrumb">
    <div class="breadcrumb-item active">Main</div>
    <div class="breadcrumb-item">Dashboard</div>
</div>
</div>

<div class="section-body">
<?php echo $_smarty_tpl->tpl_vars['mainte']->value;?>


<?php if ($_smarty_tpl->tpl_vars['user_id_2']->value == '1' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'superadmin' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'developer') {?>
<div class="fetch-status alert alert-primary alert-dismissible fade">
    <div class="alert-body">
        <button class="close" data-dismiss="alert"><span>&times;</span></button>
        <div class="alert-title">STATUS</div>
        <hr>
        <strong>DURATION: <br></strong><u><span class="text-uppercase panel-duration"></span></u><br>
        <strong>DOMAIN CREATED: <br></strong><u><span class="text-uppercase stats-created"></span></u><br>
        <strong>DOMAIN EXPIRED: <br></strong><u><span class="text-uppercase stats-expired"></span></u>
    </div>
</div>
<div class="fetch-update alert alert-primary alert-dismissible fade">
<div class="alert-body">
<button class="close" data-dismiss="alert"><span>&times;</span></button>
<i class="fas fa-star-half-alt"></i> What's new on version <code><span class="panel-version"></span></code> :
<ul class="panel-update-list"></ul>
</div>
</div>
<?php }
if ($_smarty_tpl->tpl_vars['user_level_2']->value == 'reseller') {?>
<div class="hero text-white hero-bg-image hero-bg-parallax" style="background-image: url('dist/img/bg.jpg');">
<div class="hero-inner">
<h2>Welcome, <?php echo $_smarty_tpl->tpl_vars['user_name_2']->value;?>
!</h2>
<p class="lead">Thank you for choosing <?php echo $_smarty_tpl->tpl_vars['site_name']->value;?>
 as your vpn service provider.</p>
<div class="mt-4">
<a href="add-user" class="btn btn-outline-white btn-lg btn-icon icon-left"><i class="far fa-user"></i> Create Account</a>
</div>
</div>
</div>
<br>
<?php }?>

<div class="row">
<?php if ($_smarty_tpl->tpl_vars['user_id_2']->value == '1' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'superadmin' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'developer' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'reseller') {?>

<div class="col-lg-3 col-md-3 col-sm-12">
    <div class="card card-statistic-1 card-info">
        <div class="card-icon shadow-info bg-info">
            <i class="fas fa-user-tie"></i>
        </div>
        <div class="card-wrap">
            <div class="card-header"><h4 class="text-info">Reseller</h4></div>
            <div class="card-body stats-reseller"><i class="fas fa-spinner fa-spin"></i></div>
        </div>
    </div>
    <div class="card card-statistic-1 card-success">
        <div class="card-icon shadow-success bg-success">
            <i class="fas fa-users"></i>
        </div>
        <div class="card-wrap">
            <div class="card-header"><h4 class="text-success">Users</h4></div>
            <div class="card-body stats-user"><i class="fas fa-spinner fa-spin"></i></div>
        </div>
    </div>
    <div class="card card-statistic-1 card-warning">
        <div class="card-icon shadow-warning bg-warning">
            <i class="fas fa-signal"></i>
        </div>
        <div class="card-wrap">
            <div class="card-header"><h4 class="text-warning">Online</h4></div>
            <div class="card-body stats-online"><i class="fas fa-spinner fa-spin"></i></div>
        </div>
    </div>
    <?php if ($_smarty_tpl->tpl_vars['user_id_2']->value == '1' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'superadmin' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'developer') {?>
    <div class="card card-statistic-1 card-danger">
        <div class="card-icon shadow-danger bg-danger">
            <i class="fas fa-server"></i>
        </div>
        <div class="card-wrap">
            <div class="card-header"><h4 class="text-danger">Servers</h4></div>
            <div class="card-body stats-server"><i class="fas fa-spinner fa-spin"></i></div>
        </div>
    </div>
    <a href="reseller-applications" style="text-decoration:none;">
    <div class="card card-statistic-1" style="border-top:3px solid #6c5ce7;">
        <div class="card-icon" style="background:#6c5ce7;box-shadow:0 .5rem 1rem rgba(108,92,231,.35);">
            <i class="fas fa-user-clock" style="color:#fff;"></i>
        </div>
        <div class="card-wrap">
            <div class="card-header"><h4 style="color:#6c5ce7;">Pending Reseller</h4></div>
            <div class="card-body stats-pending-reseller"><i class="fas fa-spinner fa-spin"></i></div>
        </div>
    </div>
    </a>
    <a href="user-requests" style="text-decoration:none;">
    <div class="card card-statistic-1" style="border-top:3px solid #0984e3;">
        <div class="card-icon" style="background:#0984e3;box-shadow:0 .5rem 1rem rgba(9,132,227,.35);">
            <i class="fas fa-user-check" style="color:#fff;"></i>
        </div>
        <div class="card-wrap">
            <div class="card-header"><h4 style="color:#0984e3;">Pending User</h4></div>
            <div class="card-body stats-pending-user"><i class="fas fa-spinner fa-spin"></i></div>
        </div>
    </div>
    </a>
    <?php }?>
    <?php if ($_smarty_tpl->tpl_vars['user_level_2']->value == 'reseller') {?>
    <div class="card card-statistic-1 card-info">
        <div class="card-icon shadow-info bg-info">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="card-wrap">
            <div class="card-header"><h4 class="text-info">Reminder</h4></div>
            <div class="card-body"><h5>Secure your account.</h5></div>
        </div>
    </div>
    <?php }?>
</div>

<div class="col-lg-4 col-md-4 col-sm-12">
    <div class="card card-primary">
        <div class="card-header">
            <h2 class="section-title">Recent Activities</h2>
        </div>
        <div class="card-body">
            <div class="text-center activity_spinner">
                <i class="fas fa-spinner fa-spin"></i> Fetching Data
            </div>
            <div class="activity_id" style="display:none;">
                <ul class="list-unstyled list-unstyled-border stats-activity"></ul>
                <div class="text-center pt-1 pb-1">
                    <a href="log-activity" class="btn btn-primary">View All</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="col-lg-5 col-md-5 col-sm-12">
    <div class="card card-primary">
        <div class="card-header"><h2 class="section-title">Profile</h2></div>
        <div class="card-body">
            <div class="card profile-widget">
                <div class="profile-widget-header" style="align-items:center;">
                    <div class="profile-widget-picture" id="lic-status-icon" style="display:flex;align-items:center;justify-content:center;width:80px;height:80px;border-radius:50%;background:#e8eaf6;flex-shrink:0;"><i class="fas fa-spinner fa-spin" style="font-size:28px;color:#aaa;"></i></div>
                    <div class="profile-widget-items" style="align-items:center;margin-top:-28px;">
                        <div class="profile-widget-item">
                            <div class="profile-widget-item-label" style="color:#6777ef;font-weight:600;">USERNAME</div>
                            <div class="profile-widget-item-value profile-username"><i class="fas fa-spinner fa-spin"></i></div>
                        </div>
                        <div class="profile-widget-item">
                            <div class="profile-widget-item-label" style="color:#54ca68;font-weight:600;">UPLINE</div>
                            <div class="profile-widget-item-value profile-upline"><i class="fas fa-spinner fa-spin"></i></div>
                        </div>
                        <div class="profile-widget-item">
                            <div class="profile-widget-item-label" style="color:#fc544b;font-weight:600;">EXPIRY</div>
                            <div class="profile-widget-item-value">
                                <div class="stats-expired-date" style="font-size:12px;font-weight:600;color:#fc544b;"><i class="fas fa-spinner fa-spin"></i></div>
                                <div class="stats-expired-days" style="font-size:10px;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card card-primary">
        <div class="card-header d-flex align-items-center justify-content-between py-3">
            <h2 class="section-title" style="margin:0;font-size:1rem;">Statistics</h2>
            <div class="d-flex align-items-center">
                <div class="dropdown stat-period-dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle stat-period-label" type="button" data-toggle="dropdown" style="font-size:12px;border-radius:20px;padding:3px 12px;">
                        This Month
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item stat-period-opt" data-val="month" href="#">This Month</a>
                        <a class="dropdown-item stat-period-opt" data-val="week" href="#">This Week</a>
                        <a class="dropdown-item stat-period-opt" data-val="all" href="#">All Time</a>
                    </div>
                </div>
                <div class="dropdown ml-2">
                    <button class="btn btn-sm btn-light" type="button" data-toggle="dropdown" style="border-radius:50%;width:28px;height:28px;padding:0;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-ellipsis-v" style="font-size:13px;"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item stat-period-opt" data-val="month" href="#">This Month</a>
                        <a class="dropdown-item stat-period-opt" data-val="week" href="#">This Week</a>
                        <a class="dropdown-item stat-period-opt" data-val="all" href="#">All Time</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="text-center stat_spinner" id="stat_spinner">
                <i class="fas fa-spinner fa-spin"></i> Fetching Data
            </div>
            <div class="stat_content" id="stat_content" style="display:none;">
                <div class="d-flex align-items-center">
                    <div style="position:relative;width:150px;height:150px;flex-shrink:0;">
                        <canvas id="userchart" width="150" height="150"></canvas>
                    </div>
                    <div class="ml-4 flex-grow-1">
                        <div class="d-flex align-items-center mb-3">
                            <span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#fc544b;margin-right:10px;flex-shrink:0;"></span>
                            <span class="flex-grow-1" style="font-weight:600;font-size:0.9rem;">Trial</span>
                            <span class="stat-trial-pct" style="color:#aaa;font-size:0.85rem;min-width:36px;text-align:right;">0%</span>
                            <span class="stat-trial-cnt ml-2" style="color:#aaa;font-size:0.85rem;min-width:32px;">(0)</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#63ed7a;margin-right:10px;flex-shrink:0;"></span>
                            <span class="flex-grow-1" style="font-weight:600;font-size:0.9rem;">Normal</span>
                            <span class="stat-normal-pct" style="color:#aaa;font-size:0.85rem;min-width:36px;text-align:right;">0%</span>
                            <span class="stat-normal-cnt ml-2" style="color:#aaa;font-size:0.85rem;min-width:32px;">(0)</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#6777ef;margin-right:10px;flex-shrink:0;"></span>
                            <span class="flex-grow-1" style="font-weight:600;font-size:0.9rem;">Bulk</span>
                            <span class="stat-bulk-pct" style="color:#aaa;font-size:0.85rem;min-width:36px;text-align:right;">0%</span>
                            <span class="stat-bulk-cnt ml-2" style="color:#aaa;font-size:0.85rem;min-width:32px;">(0)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
<?php }?>
</div>
</section>
</div>
</div>

</div>

<div class="modal fade modalize" role="dialog" aria-labelledby="smallmodal">
<div class="modal-dialog modal-md" role="document">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title"></h5>
<button type="button" class="close" data-dismiss="modal">&times;</button>
</div>
<div class="modal-body">
<div class="modal-error"></div>
<div class="modal-html"></div>
</div>
</div>
</div>
</div>

<div class="modal fade search-modalize" role="dialog" aria-labelledby="smallmodal">
<div class="modal-dialog modal-md search-modal-dialog" role="document">
<div class="modal-content search-modal-content">
<div class="modal-header search-modal-header">
<h5 class="modal-title search-modal-title"></h5>
<button type="button" class="close" data-dismiss="modal">&times;</button>
</div>
<div class="modal-body search-modal-body">
<div class="modal-error search-modal-error"></div>
<div class="modal-html search-modal-html"></div>
</div>
</div>
</div>
</div>

<?php echo '<script'; ?>
 src="/dist/modules/jquery.min.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 src="/dist/js/fetch_ajax_shim.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
>
// Fallback to CDN if local jQuery fails
if (typeof jQuery === 'undefined') {
    document.write('<?php echo '<script'; ?>
 src="https://code.jquery.com/jquery-3.6.0.min.js"><\/script>');
}
<?php echo '</script'; ?>
>
<!-- Critical scripts loaded immediately -->
<?php echo '<script'; ?>
 src="/dist/modules/popper.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 src="/dist/modules/bootstrap/js/bootstrap.min.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 src="/dist/js/stisla.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 src="/dist/js/lazy-load.js"><?php echo '</script'; ?>
>

<!-- Non-critical scripts deferred for faster page load -->
<?php echo '<script'; ?>
 defer src="/dist/modules/tooltip.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 defer src="/dist/modules/nicescroll/jquery.nicescroll.min.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 defer src="/dist/modules/moment.min.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 defer src="/dist/sweetalert2/sweetalert2.min.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 defer src="/dist/modules/time.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 defer src="/dist/modules/chart.min.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 defer src="https://cdn.datatables.net/v/bs4/dt-1.13.6/b-2.4.2/r-2.5.0/sl-1.7.0/datatables.min.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 defer src="https://cdn.jsdelivr.net/npm/clipboard@2.0.11/dist/clipboard.min.js"><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 defer src="/dist/js/scripts.js"><?php echo '</script'; ?>
>
<?php $_smarty_tpl->smarty->ext->_subtemplate->render($_smarty_tpl, "file:js/page/custom_js.tpl", $_smarty_tpl->cache_id, $_smarty_tpl->compile_id, 0, $_smarty_tpl->cache_lifetime, array(), 0, false);
?>

<?php $_smarty_tpl->smarty->ext->_subtemplate->render($_smarty_tpl, "file:js/page/dashboard_js.tpl", $_smarty_tpl->cache_id, $_smarty_tpl->compile_id, 0, $_smarty_tpl->cache_lifetime, array(), 0, false);
?>

<?php $_smarty_tpl->smarty->ext->_subtemplate->render($_smarty_tpl, "file:js/page/notification_js.tpl", $_smarty_tpl->cache_id, $_smarty_tpl->compile_id, 0, $_smarty_tpl->cache_lifetime, array(), 0, false);
?>

<?php $_smarty_tpl->smarty->ext->_subtemplate->render($_smarty_tpl, "file:js/page/search_js.tpl", $_smarty_tpl->cache_id, $_smarty_tpl->compile_id, 0, $_smarty_tpl->cache_lifetime, array(), 0, false);
?>


<!-- Vanilla JS Logout Handler (Fallback) -->
<?php echo '<script'; ?>
>
document.addEventListener('DOMContentLoaded', function() {
    // Find all logout buttons
    const logoutButtons = document.querySelectorAll('.btn-logout');
    logoutButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();

            // Check if SweetAlert2 is available
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    text: "Are you sure you want to logout?",
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    imageUrl: "<?php echo $_smarty_tpl->tpl_vars['site_logo']->value;?>
",
                    imageWidth: 150,
                    imageHeight: 150,
                    imageAlt: "Custom image",
                    showCancelButton: true,
                    confirmButtonText: "Confirm",
                    didOpen: function () {
                        Swal.getConfirmButton().blur()
                    },
                    customClass: {
                        confirmButton: 'swal2-confirm btn btn-primary swal2-styled',
                        cancelButton: 'swal2-confirm btn btn-danger swal2-styled'
                    }
                }).then(function(result) {
                    if (result.isConfirmed) {
                        window.location.href = "<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
logout";
                    }
                });
            } else {
                if (confirm('Are you sure you want to logout?')) {
                    window.location.href = "<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
logout";
                }
            }
        });
    });
});


<?php echo '</script'; ?>
>

<!-- Security Protection Script -->
<?php echo '<script'; ?>
 src="<?php echo $_smarty_tpl->tpl_vars['security_protection_js']->value;?>
"><?php echo '</script'; ?>
>

</body>
</html>

<?php }
}
