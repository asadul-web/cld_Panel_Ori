<?php
/* Smarty version 3.1.29, created on 2026-05-15 05:25:10
  from "/home/asalo/public_html/templates/apps/topnav.tpl" */

if ($_smarty_tpl->smarty->ext->_validateCompiled->decodeProperties($_smarty_tpl, array (
  'has_nocache_code' => false,
  'version' => '3.1.29',
  'unifunc' => 'content_6a068406eedf32_50966044',
  'file_dependency' => 
  array (
    'fb1b5b892181d49839bb615f31b1a23b0b2dc0c5' => 
    array (
      0 => '/home/asalo/public_html/templates/apps/topnav.tpl',
      1 => 1764601520,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_6a068406eedf32_50966044 ($_smarty_tpl) {
?>
<div class="navbar-bg"></div>
<nav class="navbar navbar-expand-lg main-navbar">

<form class="form-inline mr-auto">
<ul class="navbar-nav mr-auto  mr-3">
<li><a href="#" data-toggle="sidebar" class="nav-link nav-link-lg"><i class="fas fa-bars"></i></a></li>
<li><a href="#" data-toggle="search" class="nav-link nav-link-lg d-sm-none"><i class="fas fa-search"></i></a></li>
</ul>
<div class="search-element">
            <input class="form-control data-search" type="search" placeholder="Search" aria-label="Search" data-width="250">
            <button class="btn" type="button"><i class="fas fa-search" id="icon-fa"></i></button>
            <div class="search-backdrop"></div>
            <div class="search-result d-none">
              <div class="search-header">
                Result
              </div>
              <div class="search--item">
                
              </div>
            </div>
          </div>
        </form>


<ul class="navbar-nav navbar-right">

<li class="dropdown dropdown-list-toggle"><a href="#" data-toggle="dropdown" class="nav-link notification-toggle nav-link-lg"><i class="far fa-bell"></i></a>
<div class="dropdown-menu dropdown-list dropdown-menu-right">
<div class="dropdown-header">Notifications</div>
<div class=" dropdown-list-icons notice-dropdown notificationlist">
<div class="profile-notifications"></div>
</div>
</div>
</li>

<li class="dropdown"><a href="#" data-toggle="dropdown" class="nav-link dropdown-toggle nav-link-lg nav-link-user">
<?php echo $_smarty_tpl->tpl_vars['avatar']->value;?>

<div class="d-sm-none d-lg-inline-block">Hi, <?php echo $_smarty_tpl->tpl_vars['user_name_2']->value;?>
</div></a>
<div class="dropdown-menu dropdown-menu-right">
<a href="profile-settings" class="dropdown-item has-icon">
<i class="fas fa-user-cog"></i> Profile
</a>
<div class="dropdown-divider"></div>
<a href="<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
logout" class="dropdown-item has-icon text-danger btn-logout">
<i class="fas fa-sign-out-alt"></i> Logout
</a>
</div>
</li>

</ul>
</nav><?php }
}
