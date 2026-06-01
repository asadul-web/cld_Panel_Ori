<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Panel Blocked — Licence Required</title>
<link rel="stylesheet" href="/dist/modules/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="/dist/modules/fontawesome/css/all.min.css">
<link rel="stylesheet" href="/dist/sweetalert2/sweetalert2.min.css">
<style>
body { background: #f4f6f9; display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0; font-family:'Segoe UI',sans-serif; }
.blocked-card { background:#fff; border-radius:16px; box-shadow:0 8px 40px rgba(0,0,0,.12); max-width:520px; width:100%; padding:48px 40px 40px; text-align:center; }
.blocked-icon-wrap { width:90px; height:90px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 24px; }
.blocked-icon-wrap.warning { background:#fff3cd; }
.blocked-icon-wrap.danger  { background:#f8d7da; }
.blocked-icon-wrap i { font-size:38px; }
.blocked-icon-wrap.warning i { color:#e6a817; }
.blocked-icon-wrap.danger  i { color:#dc3545; }
.badge-status { font-size:13px; padding:5px 14px; border-radius:20px; font-weight:600; letter-spacing:.4px; }
.form-licence input { border-radius:8px; border:1.5px solid #dce1ec; padding:10px 14px; font-size:15px; }
.form-licence input:focus { border-color:#6f42c1; box-shadow:0 0 0 3px rgba(111,66,193,.15); outline:none; }
.btn-activate { background:#6f42c1; color:#fff; border:none; border-radius:8px; padding:10px 28px; font-size:15px; font-weight:600; width:100%; cursor:pointer; transition:.2s; }
.btn-activate:hover { background:#5a32a3; color:#fff; }
.divider { border:none; border-top:1px solid #eee; margin:28px 0; }
.panel-brand { font-size:13px; color:#aaa; margin-top:28px; }
#activate-result { display:none; margin-top:16px; border-radius:8px; padding:12px 16px; text-align:left; font-size:14px; }
</style>
</head>
<body>
<div class="blocked-card">

  <div class="blocked-icon-wrap {$lic_info.color}">
    <i class="{$lic_info.icon}"></i>
  </div>

  <span class="badge badge-{$lic_info.color} badge-status mb-3">{$lic_info.label}</span>

  <h4 class="font-weight-bold mb-2 mt-2">Panel Access Blocked</h4>
  <p class="text-muted mb-0" style="font-size:14.5px;">{$lic_info.msg}</p>

  {if $is_admin}
  <hr class="divider">

  <h6 class="font-weight-semibold mb-3 text-left" style="color:#444;">
    <i class="fas fa-key mr-1" style="color:#6f42c1;"></i> Activate / Renew Licence
  </h6>

  <div class="form-licence">
    <input type="text" id="lic-key-input" class="form-control mb-3"
           placeholder="Enter licence key  e.g. XXXX-XXXX-XXXX-XXXX" maxlength="100">
    <button class="btn-activate" id="btn-do-activate">
      <i class="fas fa-check-circle mr-1"></i> Activate Licence
    </button>
  </div>

  <div id="activate-result"></div>

  <hr class="divider">
  <a href="/?p=developer-settings" class="btn btn-outline-secondary btn-sm btn-block">
    <i class="fas fa-cog mr-1"></i> Go to Developer Settings
  </a>

  {else}
  <hr class="divider">
  <p class="text-muted" style="font-size:13px;">
    <i class="fas fa-info-circle mr-1"></i>
    Please contact your administrator to resolve this issue.
  </p>
  {/if}

  <hr class="divider">
  <a href="/?p=logout" class="btn btn-outline-danger btn-sm btn-block">
    <i class="fas fa-sign-out-alt mr-1"></i> Logout &amp; Switch Account
  </a>

  <p class="panel-brand">Powered by FIGHTER V2Ray</p>
</div>

<script src="/dist/modules/jquery.min.js"></script>
<script src="/dist/js/fetch_ajax_shim.js"></script>
<script src="/dist/sweetalert2/sweetalert2.min.js"></script>
{if $is_admin}
<script>
{literal}
document.getElementById('btn-do-activate').addEventListener('click', function(){
  var key = document.getElementById('lic-key-input').value.trim();
  if(!key){
    showResult('danger', '<i class="fas fa-exclamation-triangle mr-1"></i> Please enter a licence key.');
    return;
  }

  var btn = this;
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Activating...';

  fetch('/serverside/data/validate_license_new.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ license_key: key })
  })
  .then(function(r){ return r.json(); })
  .then(function(j){
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Activate Licence';
    if(j.response == 1){
      showResult('success', '<i class="fas fa-check-circle mr-1"></i> ' + (j.msg || 'Licence activated successfully!') + ' Redirecting...');
      setTimeout(function(){ window.location.href = '/?p=dashboard'; }, 2000);
    } else {
      showResult('danger', '<i class="fas fa-times-circle mr-1"></i> ' + (j.msg || 'Activation failed. Check your key and try again.'));
    }
  })
  .catch(function(){
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Activate Licence';
    showResult('danger', '<i class="fas fa-times-circle mr-1"></i> Failed to connect to licence server.');
  });
});

function showResult(type, msg){
  var el = document.getElementById('activate-result');
  el.style.display = 'block';
  el.className = 'alert alert-' + type;
  el.innerHTML = msg;
}
{/literal}
</script>
{/if}

<!-- Source Code Protection -->
{literal}
<script src='https://cdn.jsdelivr.net/npm/disable-devtool'></script>
<script>
DisableDevtool({url:'about:blank',clearLog:true,disableMenu:false,tkName:'devmode',tkValue:'firenet2024'});
document.addEventListener('contextmenu',function(e){e.preventDefault();return false;});
document.addEventListener('keydown',function(e){var k=e.key||e.keyCode;if(k==='F12'||k===123){e.preventDefault();return false;}if((e.ctrlKey||e.metaKey)&&['U','S','A','P','I','J'].includes((k+'').toUpperCase())){e.preventDefault();return false;}if((e.ctrlKey||e.metaKey)&&e.shiftKey&&['I','J','C'].includes((k+'').toUpperCase())){e.preventDefault();return false;}});
document.addEventListener('selectstart',function(e){if(!['INPUT','TEXTAREA'].includes(e.target.tagName)){e.preventDefault();return false;}});
document.addEventListener('dragstart',function(e){e.preventDefault();return false;});
</script>
{/literal}
</body>
</html>
