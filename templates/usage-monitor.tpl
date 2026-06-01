<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
<title>{$site_name} — Usage Monitor</title>
<link rel="shortcut icon" href="{$site_logo}" type="image/x-icon">
{include file='css/head_perf.tpl'}
<link rel="stylesheet" href="/dist/modules/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" crossorigin="anonymous">
<link rel="stylesheet" href="/dist/modules/datatables/datatables.min.css">
<link rel="stylesheet" href="/dist/modules/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
<link rel="stylesheet" href="/dist/sweetalert2/sweetalert2.min.css">
<link rel="stylesheet" href="/dist/css-{$site_theme}/style.css">
<link rel="stylesheet" href="/dist/css-{$site_theme}/components.css">
{include file='css/custom_css.tpl'}
<style>
{literal}
/* ── Protocol summary cards ──────────────────────────────────────── */
.proto-card { border-radius: 10px; padding: 14px 16px; margin-bottom: 12px; background:#fff; transition:box-shadow .2s,transform .2s; }
.proto-card:hover { box-shadow:0 4px 18px rgba(0,0,0,.1); transform:translateY(-2px); }
.proto-badge { font-size: 11px; padding: 3px 8px; border-radius: 12px; }

/* ── Live pulsing dot ────────────────────────────────────────────── */
.live-dot { width:8px; height:8px; border-radius:50%; display:inline-block; margin-right:5px; }
.live-dot.green { background:#28a745; animation: glow-pulse 1.5s infinite; }
@keyframes glow-pulse {
  0%,100% { box-shadow:0 0 0 0 rgba(40,167,69,.5); opacity:1; }
  50%      { box-shadow:0 0 0 5px rgba(40,167,69,0); opacity:.7; }
}

/* ── Server cards ────────────────────────────────────────────────── */
.srv-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(280px,1fr)); gap:16px; }
.srv-card {
  border-radius:12px;
  border:1px solid #e9ecef;
  border-top:4px solid var(--sc,#6c757d);
  background:#fff;
  padding:0;
  overflow:hidden;
  transition:box-shadow .25s,transform .2s;
  display:flex; flex-direction:column;
}
.srv-card:hover { box-shadow:0 6px 24px rgba(0,0,0,.1); transform:translateY(-3px); }
.srv-card-head { padding:14px 16px 10px; border-bottom:1px solid #f4f4f4; }
.srv-card-body { padding:12px 16px; flex:1; }
.srv-card-foot { padding:10px 16px; background:#fafafa; border-top:1px solid #f0f0f0; }

.srv-name { font-weight:700; font-size:13px; color:#2d3436; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.srv-ip   { font-size:11px; color:#999; font-family:monospace; }

.srv-status { display:inline-flex; align-items:center; gap:5px; }
.srv-status-dot {
  width:9px; height:9px; border-radius:50%; flex-shrink:0;
}
.srv-status-dot.online {
  background:#28a745;
  animation: srv-ring 2s ease-in-out infinite;
}
.srv-status-dot.offline { background:#dc3545; }
@keyframes srv-ring {
  0%   { box-shadow:0 0 0 0   rgba(40,167,69,.5); }
  70%  { box-shadow:0 0 0 8px rgba(40,167,69,0);   }
  100% { box-shadow:0 0 0 0   rgba(40,167,69,0);   }
}

.srv-count-block { text-align:center; }
.srv-count-num {
  font-size:32px; font-weight:800; line-height:1;
  color: var(--sc,#6c757d);
}
.srv-count-lbl { font-size:10px; color:#aaa; text-transform:uppercase; letter-spacing:.6px; margin-top:2px; }

.srv-user-dots { display:flex; flex-wrap:wrap; gap:4px; margin-top:8px; min-height:16px; }
.srv-udot {
  width:8px; height:8px; border-radius:50%;
  background: var(--sc,#6c757d); opacity:.75;
  animation: dot-pop .4s ease backwards;
}
@keyframes dot-pop { from { transform:scale(0); opacity:0; } to { transform:scale(1); opacity:.75; } }

/* bandwidth bars inside server card */
.bw-row { display:flex; align-items:center; gap:8px; margin-bottom:6px; }
.bw-row:last-child { margin-bottom:0; }
.bw-arrow { font-size:12px; font-weight:800; width:14px; flex-shrink:0; }
.bw-track { flex:1; background:#eee; border-radius:4px; height:6px; overflow:hidden; }
.bw-fill {
  height:100%; border-radius:4px;
  animation: bar-in .9s cubic-bezier(.22,1,.36,1) backwards;
}
.bw-fill.up   { background:linear-gradient(90deg,#28a745,#20c997); }
.bw-fill.down { background:linear-gradient(90deg,#007bff,#17a2b8); }
@keyframes bar-in { from { width:0 !important; } }
.bw-val { font-size:11px; font-weight:600; min-width:52px; text-align:right; }

/* ── Bandwidth user list ─────────────────────────────────────────── */
.bw-toolbar { display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; gap:10px; }
.bw-user-list { display:flex; flex-direction:column; gap:8px; }
.bw-user-row {
  display:flex; align-items:center; gap:12px;
  padding:12px 14px;
  border:1px solid #e9ecef;
  border-left:4px solid var(--uc,#6c757d);
  border-radius:10px;
  background:#fff;
  transition:box-shadow .2s,transform .15s;
}
.bw-user-row:hover { box-shadow:0 3px 14px rgba(0,0,0,.08); transform:translateX(3px); }
.bw-avatar {
  width:40px; height:40px; border-radius:10px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
  font-size:13px; font-weight:800; color:#fff;
  background: var(--uc,#6c757d);
}
.bw-uname  { font-weight:700; font-size:13px; color:#2d3436; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.bw-total-num { font-size:20px; font-weight:800; color:var(--uc,#6c757d); line-height:1; white-space:nowrap; }
.bw-total-lbl { font-size:10px; color:#aaa; text-align:right; }

/* ── Live connections table ──────────────────────────────────────── */
#table-live thead th { border-top:none; font-size:11px; text-transform:uppercase; letter-spacing:.5px; color:#888; font-weight:700; }
#table-live tbody tr { transition:background .15s; }
#table-live tbody tr:hover { background:rgba(0,123,255,.04) !important; }
.usr-cell { display:inline-flex; align-items:center; gap:6px; }
.usr-dot  { width:7px; height:7px; border-radius:50%; background:#28a745; animation:srv-ring 2s ease-in-out infinite; flex-shrink:0; }
.ip-mono  { font-family:monospace; font-size:12px; color:#555; }
.data-arrow { animation:flow .7s alternate infinite; }
@keyframes flow { from{opacity:.4;transform:translateX(-2px)} to{opacity:1;transform:translateX(2px)} }
.ts-cell  { font-size:11px; color:#aaa; white-space:nowrap; }
{/literal}
</style>
</head>
<body>

<div class="main-wrapper">
{include file='apps/topnav.tpl'}
{include file='apps/sidenav.tpl'}

<div class="main-content">
<section class="section">
<div class="section-header">
    <h1><i class="fas fa-chart-bar text-primary mr-2"></i>Usage Monitor</h1>
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item active"><a href="dashboard">Dashboard</a></div>
        <div class="breadcrumb-item">Usage Monitor</div>
    </div>
</div>

<div class="section-body">

<!-- Summary Cards -->
<div class="row" id="summary-cards">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4><i class="fas fa-chart-pie mr-2"></i>Protocol Summary</h4>
                <button class="btn btn-sm btn-outline-primary" id="btn-refresh-summary">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
            <div class="card-body" id="summary-body">
                <div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Tabs -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" id="usageTabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#tab-live" id="link-live">
                            <span class="live-dot green"></span> Live Connections
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#tab-bandwidth" id="link-bw">
                            <i class="fas fa-database mr-1"></i> Bandwidth Usage
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#tab-server" id="link-server">
                            <i class="fas fa-server mr-1"></i> Server Usage
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">

                    <!-- Live Connections Tab -->
                    <div class="tab-pane active" id="tab-live">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <small class="text-muted">Auto-refreshes every 30 seconds. Shows users active in last 30 minutes.</small>
                            <button class="btn btn-sm btn-outline-success" id="btn-refresh-live">
                                <i class="fas fa-sync-alt"></i> Refresh Now
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped table-sm" id="table-live" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Protocol</th>
                                        <th>Server</th>
                                        <th>Client IP</th>
                                        <th>Upload</th>
                                        <th>Download</th>
                                        <th>Status</th>
                                        <th>Last Seen</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Bandwidth Tab -->
                    <div class="tab-pane" id="tab-bandwidth">
                        <div id="bw-cards-container">
                            <div class="text-center py-5">
                                <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                                <div class="text-muted mt-2" style="font-size:13px;">Loading bandwidth data&hellip;</div>
                            </div>
                        </div>
                    </div>

                    <!-- Server Usage Tab -->
                    <div class="tab-pane" id="tab-server">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <small class="text-muted"><i class="fas fa-circle text-success mr-1" style="font-size:8px;"></i>All servers — live connections &amp; bandwidth totals.</small>
                            <button class="btn btn-sm btn-outline-secondary" id="btn-refresh-server">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        </div>
                        <div id="server-cards-container">
                            <div class="text-center py-5">
                                <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                                <div class="text-muted mt-2" style="font-size:13px;">Loading servers&hellip;</div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

</div><!-- /section-body -->
</section>
</div><!-- /main-content -->

<script src="/dist/modules/jquery.min.js"></script>
<script src="/dist/modules/popper.js"></script>
<script src="/dist/modules/tooltip.js"></script>
<script src="/dist/modules/bootstrap/js/bootstrap.min.js"></script>
<script src="/dist/modules/nicescroll/jquery.nicescroll.min.js"></script>
<script src="/dist/modules/moment.min.js"></script>
<script src="/dist/js/stisla.js"></script>
<script src="/dist/modules/datatables/datatables.min.js"></script>
<script src="/dist/modules/datatables/DataTables-1.10.16/js/dataTables.bootstrap4.min.js"></script>
<script src="/dist/sweetalert2/sweetalert2.min.js"></script>
<script src="/dist/js/scripts.js"></script>
{include file='js/page/custom_js.tpl'}
{include file='js/page/usage_monitor_js.tpl'}
<!-- Security Protection Script -->
<script src="{$security_protection_js}"></script>
</body>
</html>
