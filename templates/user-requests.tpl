<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
<title>{$site_name} — User Requests</title>
<link rel="shortcut icon" href="{$site_logo}" type="image/x-icon">
<link rel="icon" href="{$site_logo}" type="image/x-icon">
{include file='css/head_perf.tpl'}
<link rel="preconnect" href="https://cdnjs.cloudflare.com">
<link rel="stylesheet" href="/dist/modules/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" integrity="sha512-1ycn6IcaQQ40/MKBW2W4Rhis/DbILU74C1vSrLJxCq57o941Ym01SwNsOMqvEBFlcgUa6xLiPY/NS5R+E6ztJQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<link rel="stylesheet" href="/dist/modules/bootstrap-social/bootstrap-social.css">
<link rel="stylesheet" href="/dist/modules/datatables/datatables.min.css">
<link rel="stylesheet" href="/dist/modules/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
<link rel="stylesheet" href="/dist/modules/datatables/Select-1.2.4/css/select.bootstrap4.min.css">
<link rel="stylesheet" href="/dist/sweetalert2/sweetalert2.min.css">
<link rel="stylesheet" href="/dist/css-{$site_theme}/style.css">
<link rel="stylesheet" href="/dist/css-{$site_theme}/components.css">
{include file='css/custom_css.tpl'}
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
{include file='apps/topnav.tpl'}
{include file='apps/sidenav.tpl'}

<div class="main-content">
<section class="section">
<div class="section-header">
<h1><i class="fas fa-user-check"></i> User Requests</h1>
<div class="section-header-breadcrumb">
<div class="breadcrumb-item">Main</div>
<div class="breadcrumb-item">Reseller Manage</div>
<div class="breadcrumb-item active">User Requests</div>
</div>
</div>
<div class="section-body">

<!-- Statistics Cards -->
<div class="row">
<div class="col-lg-4 col-md-6">
<div class="card card-statistic-2 card-warning">
<div class="card-icon shadow-warning bg-warning">
<i class="fas fa-clock"></i>
</div>
<div class="card-wrap">
<div class="card-header">
<h4>Pending Approval</h4>
</div>
<div class="card-body">
{$total_pending}
</div>
</div>
</div>
</div>

<div class="col-lg-4 col-md-6">
<div class="card card-statistic-2 card-info">
<div class="card-icon shadow-info bg-info">
<i class="fas fa-money-bill-wave"></i>
</div>
<div class="card-wrap">
<div class="card-header">
<h4>Payment Pending</h4>
</div>
<div class="card-body">
{$total_payment_pending}
</div>
</div>
</div>
</div>

<div class="col-lg-4 col-md-6">
<div class="card card-statistic-2 card-success">
<div class="card-icon shadow-success bg-success">
<i class="fas fa-check-circle"></i>
</div>
<div class="card-wrap">
<div class="card-header">
<h4>Approved (Recent)</h4>
</div>
<div class="card-body">
{$total_approved}
</div>
</div>
</div>
</div>
</div>

<!-- Tabs -->
<div class="row">
<div class="col-12">
<div class="card">
<div class="card-header">
<h4>User Registration Requests</h4>
</div>
<div class="card-body">
<ul class="nav nav-tabs" id="myTab" role="tablist">
<li class="nav-item">
<a class="nav-link active" id="pending-tab" data-toggle="tab" href="#pending" role="tab">
<i class="fas fa-clock"></i> Pending Approval ({$total_pending})
</a>
</li>
<li class="nav-item">
<a class="nav-link" id="payment-tab" data-toggle="tab" href="#payment" role="tab">
<i class="fas fa-money-bill-wave"></i> Payment Pending ({$total_payment_pending})
</a>
</li>
<li class="nav-item">
<a class="nav-link" id="approved-tab" data-toggle="tab" href="#approved" role="tab">
<i class="fas fa-check-circle"></i> Approved ({$total_approved})
</a>
</li>
<li class="nav-item">
<a class="nav-link" id="create-tab" data-toggle="tab" href="#create-user" role="tab">
<i class="fas fa-user-plus"></i> Create User
</a>
</li>
<li class="nav-item">
<a class="nav-link" id="check-tab" data-toggle="tab" href="#check-user" role="tab">
<i class="fas fa-search"></i> Check User
</a>
</li>
<li class="nav-item">
<a class="nav-link" id="apidocs-tab" data-toggle="tab" href="#api-docs" role="tab">
<i class="fas fa-code"></i> API Docs
</a>
</li>
</ul>

<div class="tab-content" id="myTabContent">
<!-- Pending Approval Tab -->
<div class="tab-pane fade show active" id="pending" role="tabpanel">
<div class="table-responsive mt-3">
<table class="table table-striped table-hover" id="pendingTable">
<thead>
<tr>
<th>Username</th>
<th>Full Name</th>
<th>Email</th>
<th>Mobile</th>
<th>Duration</th>
<th>Applied Date</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
{foreach from=$pending_requests item=request}
<tr>
<td><strong>{$request.user_name}</strong></td>
<td>{$request.full_name}</td>
<td>{$request.user_email}</td>
<td>{$request.mobile}</td>
<td>{$request.duration_months} month(s)</td>
<td>{$request.regdate}</td>
<td>
<button class="btn btn-success btn-sm" onclick="approveUser('{$request.user_name}', '{$request.user_id}')">
<i class="fas fa-check"></i> Approve
</button>
<button class="btn btn-danger btn-sm" onclick="rejectUser('{$request.user_name}', '{$request.user_id}')">
<i class="fas fa-times"></i> Reject
</button>
</td>
</tr>
{foreachelse}
<tr>
<td colspan="7" class="text-center">No pending requests</td>
</tr>
{/foreach}
</tbody>
</table>
</div>
</div>

<!-- Payment Pending Tab -->
<div class="tab-pane fade" id="payment" role="tabpanel">
<div class="table-responsive mt-3">
<table class="table table-striped table-hover" id="paymentTable">
<thead>
<tr>
<th>Username</th>
<th>Full Name</th>
<th>Email</th>
<th>Mobile</th>
<th>Duration</th>
<th>Request Date</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
{foreach from=$payment_pending item=request}
<tr>
<td><strong>{$request.user_name}</strong></td>
<td>{$request.full_name}</td>
<td>{$request.user_email}</td>
<td>{$request.mobile}</td>
<td>{$request.duration_months} month(s)</td>
<td>{$request.regdate}</td>
<td>
<button class="btn btn-success btn-sm" onclick="verifyPayment('{$request.user_name}', '{$request.user_id}')">
<i class="fas fa-check-double"></i> Verify Payment
</button>
<button class="btn btn-danger btn-sm" onclick="rejectUser('{$request.user_name}', '{$request.user_id}')">
<i class="fas fa-times"></i> Reject
</button>
</td>
</tr>
{foreachelse}
<tr>
<td colspan="7" class="text-center">No payment pending requests</td>
</tr>
{/foreach}
</tbody>
</table>
</div>
</div>

<!-- Approved Tab -->
<div class="tab-pane fade" id="approved" role="tabpanel">
<div class="table-responsive mt-3">
<table class="table table-striped table-hover" id="approvedTable">
<thead>
<tr>
<th>Username</th>
<th>Full Name</th>
<th>Email</th>
<th>Mobile</th>
<th>Duration</th>
<th>Status</th>
<th>Approved Date</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
{foreach from=$approved_requests item=request}
<tr>
<td><strong>{$request.user_name}</strong></td>
<td>{$request.full_name}</td>
<td>{$request.user_email}</td>
<td>{$request.mobile}</td>
<td>{$request.duration_months} month(s)</td>
<td>
{if $request.is_active == 1}
<span class="badge badge-success">Active</span>
{else}
<span class="badge badge-secondary">Inactive</span>
{/if}
</td>
<td>{$request.regdate}</td>
<td>
<button class="btn btn-info btn-sm" onclick="openRenewModal('{$request.user_name}')">
<i class="fas fa-sync-alt"></i> Renew
</button>
<button class="btn btn-secondary btn-sm" onclick="checkUserStatus('{$request.user_name}')">
<i class="fas fa-info-circle"></i> Status
</button>
</td>
</tr>
{foreachelse}
<tr>
<td colspan="8" class="text-center">No approved requests</td>
</tr>
{/foreach}
</tbody>
</table>
</div>
</div>

<!-- Create User Tab -->
<div class="tab-pane fade" id="create-user" role="tabpanel">
<div class="row mt-3">

<!-- Create Trial User -->
<div class="col-md-6">
<div class="card">
<div class="card-header bg-warning text-white">
<h5 class="mb-0"><i class="fas fa-clock"></i> Create Trial User <small class="ml-2">(2 Hours Free)</small></h5>
</div>
<div class="card-body">
<form id="trialForm">
<div class="form-group">
<label>Username <small class="text-muted">(min 5 chars, letters/numbers only)</small></label>
<input type="text" class="form-control" id="trial_username" placeholder="e.g. testuser1" required>
</div>
<div class="form-group">
<label>Password <small class="text-muted">(min 5 chars)</small></label>
<input type="text" class="form-control" id="trial_password" placeholder="e.g. pass123" required>
</div>
<button type="button" class="btn btn-warning btn-block" onclick="createTrialUser()">
<i class="fas fa-user-plus"></i> Create Trial User (2h Free)
</button>
</form>
<div id="trial_result" class="mt-3"></div>
</div>
</div>
</div>

<!-- Create Normal User -->
<div class="col-md-6">
<div class="card">
<div class="card-header bg-primary text-white">
<h5 class="mb-0"><i class="fas fa-user-check"></i> Create Normal User <small class="ml-2">(Pending Approval)</small></h5>
</div>
<div class="card-body">
<form id="normalForm">
<div class="form-group">
<label>Username</label>
<input type="text" class="form-control" id="normal_username" placeholder="Username" required>
</div>
<div class="form-group">
<label>Password</label>
<input type="text" class="form-control" id="normal_password" placeholder="Password" required>
</div>
<div class="form-group">
<label>Full Name</label>
<input type="text" class="form-control" id="normal_fullname" placeholder="Full Name" required>
</div>
<div class="form-group">
<label>Mobile <small class="text-muted">(min 10 digits)</small></label>
<input type="text" class="form-control" id="normal_mobile" placeholder="e.g. 05012345678" required>
</div>
<div class="form-group">
<label>Email</label>
<input type="email" class="form-control" id="normal_email" placeholder="user@example.com" required>
</div>
<div class="form-group">
<label>Duration (months) <small class="text-muted">(1-12)</small></label>
<select class="form-control" id="normal_duration">
<option value="1">1 Month</option>
<option value="2">2 Months</option>
<option value="3">3 Months</option>
<option value="6">6 Months</option>
<option value="12">12 Months</option>
</select>
</div>
<button type="button" class="btn btn-primary btn-block" onclick="createNormalUser()">
<i class="fas fa-user-plus"></i> Create Normal User
</button>
</form>
<div id="normal_result" class="mt-3"></div>
</div>
</div>
</div>

</div>
</div>

<!-- Check User Tab -->
<div class="tab-pane fade" id="check-user" role="tabpanel">
<div class="mt-3">
<div class="card">
<div class="card-header">
<h5 class="mb-0"><i class="fas fa-search"></i> Check User Status</h5>
</div>
<div class="card-body">
<div class="input-group mb-3">
<input type="text" class="form-control" id="check_username" placeholder="Enter username to check...">
<div class="input-group-append">
<button class="btn btn-primary" onclick="checkUserLookup()">
<i class="fas fa-search"></i> Check
</button>
</div>
</div>
<div id="check_user_result"></div>
</div>
</div>
</div>
</div>

<!-- API Docs Tab -->
<div class="tab-pane fade" id="api-docs" role="tabpanel">
<div class="mt-3">

<div class="alert alert-info">
<i class="fas fa-info-circle"></i> <strong>API Endpoint:</strong> <code>{$base_url}api/app_user_api.php</code> &mdash; All requests are <strong>POST</strong> with <code>Content-Type: application/json</code>. Include your <code>api_key</code> in every request.
</div>

<div class="row">

<div class="col-md-6 mb-3">
<div class="card border-warning">
<div class="card-header bg-warning text-white"><i class="fas fa-clock"></i> create_trial &mdash; 2-Hour Free Trial</div>
<div class="card-body">
<p class="text-muted small">Creates an immediately active trial user with 2 hours access. No approval needed.</p>
<strong>Request:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "action": "create_trial",
  "api_key": "YOUR_API_KEY",
  "username": "testuser1",
  "password": "pass123"
}{/literal}</pre>
<strong>Response:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "response": 1,
  "status": "success",
  "data": {
    "username": "testuser1",
    "user_type": "trial",
    "duration_hours": 2,
    "expiry_date": "2025-01-01 14:00:00"
  }
}{/literal}</pre>
<strong class="text-danger">Validation:</strong><br>
<small>• username: min 5 chars, letters/numbers only<br>• password: min 5 chars</small>
</div>
</div>
</div>

<div class="col-md-6 mb-3">
<div class="card border-primary">
<div class="card-header bg-primary text-white"><i class="fas fa-user-plus"></i> create_normal &mdash; Normal User Registration</div>
<div class="card-body">
<p class="text-muted small">Registers a normal user (inactive until admin approves). Appears in Pending Approval tab.</p>
<strong>Request:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "action": "create_normal",
  "api_key": "YOUR_API_KEY",
  "username": "john123",
  "password": "pass123",
  "full_name": "John Doe",
  "mobile": "05012345678",
  "email": "john@example.com",
  "duration_months": 1
}{/literal}</pre>
<strong>Response:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "response": 1,
  "status": "success",
  "data": {
    "username": "john123",
    "status": "pending_approval"
  }
}{/literal}</pre>
<strong class="text-danger">Validation:</strong><br>
<small>• username: min 5 chars<br>• mobile: min 10 digits<br>• email: valid format<br>• duration_months: 1-12</small>
</div>
</div>
</div>

<div class="col-md-6 mb-3">
<div class="card border-info">
<div class="card-header bg-info text-white"><i class="fas fa-sync-alt"></i> renew_user &mdash; Subscription Renewal</div>
<div class="card-body">
<p class="text-muted small">Submits a renewal request (pending payment verification). Appears in Payment Pending tab.</p>
<strong>Request:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "action": "renew_user",
  "api_key": "YOUR_API_KEY",
  "username": "john123",
  "duration_months": 1,
  "payment_reference": "PAY-ABC123"
}{/literal}</pre>
<strong>Response:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "response": 1,
  "status": "success",
  "data": {
    "username": "john123",
    "status": "pending_payment_verification"
  }
}{/literal}</pre>
<strong class="text-danger">Validation:</strong><br>
<small>• username: must exist as normal/bulk user<br>• payment_reference: required<br>• duration_months: 1-12</small>
</div>
</div>
</div>

<div class="col-md-6 mb-3">
<div class="card border-secondary">
<div class="card-header bg-secondary text-white"><i class="fas fa-search"></i> check_user &mdash; User Status Check</div>
<div class="card-body">
<p class="text-muted small">Check the current status, expiry and details of any user. No admin key required if you pass any valid key.</p>
<strong>Request:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "action": "check_user",
  "api_key": "YOUR_API_KEY",
  "username": "john123"
}{/literal}</pre>
<strong>Response:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "response": 1,
  "data": {
    "account_status": "active",
    "expiry_date": "2025-02-01 00:00:00",
    "time_remaining_hours": 720.5,
    "is_active": true
  }
}{/literal}</pre>
<strong>Status values:</strong><br>
<small><code>active</code> / <code>pending_approval</code> / <code>pending_payment</code> / <code>frozen</code> / <code>inactive</code></small>
</div>
</div>
</div>

<div class="col-md-6 mb-3">
<div class="card border-success">
<div class="card-header bg-success text-white"><i class="fas fa-check"></i> approve_user &mdash; Approve Pending User (Admin)</div>
<div class="card-body">
<p class="text-muted small">Activates a user with <code>is_validated=0</code>. Admin/superadmin/developer API key required.</p>
<strong>Request:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "action": "approve_user",
  "api_key": "ADMIN_API_KEY",
  "username": "john123"
}{/literal}</pre>
<strong>Response:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "response": 1,
  "status": "success",
  "message": "User approved and activated successfully"
}{/literal}</pre>
</div>
</div>
</div>

<div class="col-md-6 mb-3">
<div class="card border-danger">
<div class="card-header bg-danger text-white"><i class="fas fa-check-double"></i> verify_payment &mdash; Verify Payment (Admin)</div>
<div class="card-body">
<p class="text-muted small">Verifies payment and activates/renews a user with <code>is_validated=2</code>. Resets <code>regdate</code> to now. Admin key required.</p>
<strong>Request:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "action": "verify_payment",
  "api_key": "ADMIN_API_KEY",
  "username": "john123"
}{/literal}</pre>
<strong>Response:</strong>
<pre class="bg-dark text-light p-2 rounded small mt-1">{literal}{
  "response": 1,
  "status": "success",
  "data": {
    "expiry_date": "2025-02-01 00:00:00",
    "renewed_at": "2025-01-01 10:00:00"
  }
}{/literal}</pre>
</div>
</div>
</div>

</div>

<div class="card mt-2">
<div class="card-header"><i class="fas fa-key"></i> Your Admin API Key</div>
<div class="card-body">
<div class="input-group">
<input type="text" class="form-control font-weight-bold" value="{$api_key}" id="adminApiKeyDisplay" readonly>
<div class="input-group-append">
<button class="btn btn-outline-secondary" onclick="copyAdminKey()">
<i class="fas fa-copy"></i> Copy
</button>
</div>
</div>
<small class="text-muted">Use this key as <code>api_key</code> in all API requests from your admin account.</small>
</div>
</div>

</div>
</div>

</div>
</div>
</div>
</div>
</div>

<!-- Renew User Modal -->
<div class="modal fade" id="renewModal" tabindex="-1" role="dialog">
<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header bg-info text-white">
<h5 class="modal-title"><i class="fas fa-sync-alt"></i> Renew User Subscription</h5>
<button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
</div>
<div class="modal-body">
<div class="form-group">
<label>Username</label>
<input type="text" class="form-control" id="renew_username" readonly>
</div>
<div class="form-group">
<label>Payment Reference</label>
<input type="text" class="form-control" id="renew_payment_ref" placeholder="e.g. PAY-ABC123 or bank ref#">
</div>
<div class="form-group">
<label>Duration (months)</label>
<select class="form-control" id="renew_duration">
<option value="1">1 Month</option>
<option value="2">2 Months</option>
<option value="3">3 Months</option>
<option value="6">6 Months</option>
<option value="12">12 Months</option>
</select>
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
<button type="button" class="btn btn-info" onclick="submitRenewal()">
<i class="fas fa-sync-alt"></i> Submit Renewal
</button>
</div>
</div>
</div>
</div>

<!-- Check User Status Modal -->
<div class="modal fade" id="checkUserModal" tabindex="-1" role="dialog">
<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title"><i class="fas fa-search"></i> User Status</h5>
<button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
</div>
<div class="modal-body" id="checkUserModalBody">Loading...</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
</div>
</div>
</div>
</div>

</div>
</section>
</div>
</div>

<script src="/dist/modules/jquery.min.js"></script>
<script src="/dist/js/fetch_ajax_shim.js"></script>
<script src="/dist/modules/popper.js"></script>
<script src="/dist/modules/tooltip.js"></script>
<script src="/dist/modules/bootstrap/js/bootstrap.min.js"></script>
<script src="/dist/modules/nicescroll/jquery.nicescroll.min.js"></script>
<script src="/dist/modules/moment.min.js"></script>
<script src="/dist/js/stisla.js"></script>
<script src="/dist/modules/datatables/datatables.min.js"></script>
<script src="/dist/modules/datatables/DataTables-1.10.16/js/dataTables.bootstrap4.min.js"></script>
<script src="/dist/sweetalert2/sweetalert2.all.min.js"></script>
<script src="/dist/js/scripts.js"></script>
{include file='js/page/custom_js.tpl'}

<script>
$(document).ready(function() {
    $('#pendingTable').DataTable({
        "order": [[5, "desc"]]
    });
    $('#paymentTable').DataTable({
        "order": [[5, "desc"]]
    });
    $('#approvedTable').DataTable({
        "order": [[6, "desc"]]
    });
});

function approveUser(username, userId) {
    Swal.fire({
        title: 'Approve User?',
        text: 'Approve registration for: ' + username,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Approve!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '/api/app_user_api.php',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    action: 'approve_user',
                    api_key: '{$api_key}',
                    username: username
                }),
                success: function(response) {
                    if (response.response == 1) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Approved!',
                            text: 'User has been approved successfully.',
                            timer: 2000
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error!', 'Failed to approve user', 'error');
                }
            });
        }
    });
}

function verifyPayment(username, userId) {
    Swal.fire({
        title: 'Verify Payment?',
        text: 'Verify payment and activate user: ' + username,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Verify!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '/api/app_user_api.php',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    action: 'verify_payment',
                    api_key: '{$api_key}',
                    username: username
                }),
                success: function(response) {
                    if (response.response == 1) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Payment Verified!',
                            text: 'User has been activated successfully.',
                            timer: 2000
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error!', 'Failed to verify payment', 'error');
                }
            });
        }
    });
}

function createTrialUser() {
    var username = $('#trial_username').val().trim();
    var password = $('#trial_password').val().trim();
    if (!username || !password) { $('#trial_result').html('<div class="alert alert-danger">Username and password are required.</div>'); return; }
    $('#trial_result').html('<div class="text-muted"><i class="fas fa-spinner fa-spin"></i> Creating...</div>');
    $.ajax({
        url: '/api/app_user_api.php',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ action: 'create_trial', api_key: '{$api_key}', username: username, password: password }),
        success: function(r) {
            if (r.response == 1) {
                $('#trial_result').html('<div class="alert alert-success"><strong>&#10003; Trial user created!</strong><br>Username: <code>'+r.data.username+'</code><br>Expires: '+r.data.expiry_date+'</div>');
                $('#trialForm')[0].reset();
            } else {
                var errs = (r.errors||[]).join('<br>');
                $('#trial_result').html('<div class="alert alert-danger">'+(errs||r.message)+'</div>');
            }
        },
        error: function() { $('#trial_result').html('<div class="alert alert-danger">Request failed.</div>'); }
    });
}

function createNormalUser() {
    var payload = {
        action: 'create_normal',
        api_key: '{$api_key}',
        username: $('#normal_username').val().trim(),
        password: $('#normal_password').val().trim(),
        full_name: $('#normal_fullname').val().trim(),
        mobile: $('#normal_mobile').val().trim(),
        email: $('#normal_email').val().trim(),
        duration_months: parseInt($('#normal_duration').val())
    };
    if (!payload.username || !payload.password || !payload.full_name || !payload.mobile || !payload.email) {
        $('#normal_result').html('<div class="alert alert-danger">All fields are required.</div>'); return;
    }
    $('#normal_result').html('<div class="text-muted"><i class="fas fa-spinner fa-spin"></i> Creating...</div>');
    $.ajax({
        url: '/api/app_user_api.php',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(payload),
        success: function(r) {
            if (r.response == 1) {
                $('#normal_result').html('<div class="alert alert-success"><strong>&#10003; User created!</strong><br>Username: <code>'+r.data.username+'</code><br>Status: <strong>Pending Approval</strong> — check the Pending tab.</div>');
                $('#normalForm')[0].reset();
            } else {
                var errs = (r.errors||[]).join('<br>');
                $('#normal_result').html('<div class="alert alert-danger">'+(errs||r.message)+'</div>');
            }
        },
        error: function() { $('#normal_result').html('<div class="alert alert-danger">Request failed.</div>'); }
    });
}

function checkUserLookup() {
    var username = $('#check_username').val().trim();
    if (!username) return;
    $('#check_user_result').html('<div class="text-muted"><i class="fas fa-spinner fa-spin"></i> Checking...</div>');
    $.ajax({
        url: '/api/app_user_api.php',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ action: 'check_user', api_key: '{$api_key}', username: username }),
        success: function(r) {
            if (r.response == 1) {
                var d = r.data;
                var statusBadge = { active:'success', pending_approval:'warning', pending_payment:'info', frozen:'secondary', inactive:'danger' }[d.account_status] || 'secondary';
                $('#check_user_result').html(
                    '<div class="card"><div class="card-body">'+
                    '<h5>'+d.username+' <span class="badge badge-'+statusBadge+'">'+d.account_status.replace(/_/g,' ')+'</span></h5>'+
                    '<table class="table table-sm table-bordered mt-2">'+
                    '<tr><th>Full Name</th><td>'+d.full_name+'</td></tr>'+
                    '<tr><th>Email</th><td>'+d.email+'</td></tr>'+
                    '<tr><th>Mobile</th><td>'+d.mobile+'</td></tr>'+
                    '<tr><th>User Type</th><td>'+d.user_type+'</td></tr>'+
                    '<tr><th>Active</th><td>'+(d.is_active?'<span class="badge badge-success">Yes</span>':'<span class="badge badge-danger">No</span>')+'</td></tr>'+
                    '<tr><th>Frozen</th><td>'+(d.is_frozen?'<span class="badge badge-warning">Yes</span>':'No')+'</td></tr>'+
                    '<tr><th>Expiry Date</th><td>'+d.expiry_date+'</td></tr>'+
                    '<tr><th>Time Remaining</th><td>'+d.time_remaining_hours+' hours</td></tr>'+
                    '<tr><th>Status Message</th><td>'+d.status_message+'</td></tr>'+
                    '</table></div></div>'
                );
            } else {
                $('#check_user_result').html('<div class="alert alert-danger">'+r.message+'</div>');
            }
        },
        error: function() { $('#check_user_result').html('<div class="alert alert-danger">Request failed.</div>'); }
    });
}

function checkUserStatus(username) {
    $('#checkUserModalBody').html('<i class="fas fa-spinner fa-spin"></i> Loading...');
    $('#checkUserModal').modal('show');
    $.ajax({
        url: '/api/app_user_api.php',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ action: 'check_user', api_key: '{$api_key}', username: username }),
        success: function(r) {
            if (r.response == 1) {
                var d = r.data;
                var statusBadge = { active:'success', pending_approval:'warning', pending_payment:'info', frozen:'secondary', inactive:'danger' }[d.account_status] || 'secondary';
                $('#checkUserModalBody').html(
                    '<h5>'+d.username+' <span class="badge badge-'+statusBadge+'">'+d.account_status.replace(/_/g,' ')+'</span></h5>'+
                    '<table class="table table-sm table-bordered">'+
                    '<tr><th>Full Name</th><td>'+d.full_name+'</td></tr>'+
                    '<tr><th>Email</th><td>'+d.email+'</td></tr>'+
                    '<tr><th>Mobile</th><td>'+d.mobile+'</td></tr>'+
                    '<tr><th>User Type</th><td>'+d.user_type+'</td></tr>'+
                    '<tr><th>Active</th><td>'+(d.is_active?'<span class="badge badge-success">Yes</span>':'<span class="badge badge-danger">No</span>')+'</td></tr>'+
                    '<tr><th>Expiry</th><td>'+d.expiry_date+'</td></tr>'+
                    '<tr><th>Remaining</th><td>'+d.time_remaining_hours+' hours</td></tr>'+
                    '</table>'
                );
            } else {
                $('#checkUserModalBody').html('<div class="alert alert-danger">'+r.message+'</div>');
            }
        },
        error: function() { $('#checkUserModalBody').html('<div class="alert alert-danger">Failed to fetch user info.</div>'); }
    });
}

function copyAdminKey() {
    navigator.clipboard.writeText(document.getElementById('adminApiKeyDisplay').value).then(function() {
        Swal.fire({
            icon: 'success',
            title: 'Copied!',
            timer: 1000,
            showConfirmButton: false
        });
    });
}

function openRenewModal(username) {
    $('#renew_username').val(username);
    $('#renew_payment_ref').val('');
    $('#renew_duration').val('1');
    $('#renewModal').modal('show');
}

function submitRenewal() {
    var username = $('#renew_username').val();
    var payRef = $('#renew_payment_ref').val().trim();
    var duration = parseInt($('#renew_duration').val());
    if (!payRef) { Swal.fire('Error', 'Payment reference is required.', 'error'); return; }
    $.ajax({
        url: '/api/app_user_api.php',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ action: 'renew_user', api_key: '{$api_key}', username: username, duration_months: duration, payment_reference: payRef }),
        success: function(r) {
            $('#renewModal').modal('hide');
            if (r.response == 1) {
                Swal.fire({ icon: 'success', title: 'Renewal Submitted!', text: 'Renewal for '+username+' is now pending payment verification.', timer: 2500 }).then(() => location.reload());
            } else {
                var errs = (r.errors||[]).join('\n');
                Swal.fire('Error', errs||r.message, 'error');
            }
        },
        error: function() { Swal.fire('Error', 'Request failed.', 'error'); }
    });
}

function rejectUser(username, userId) {
    Swal.fire({
        title: 'Reject User?',
        text: 'This will delete the user: ' + username,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, Reject!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '/serverside/forms/user/delete_user.php',
                type: 'POST',
                data: {
                    user_id: userId
                },
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Rejected!',
                        text: 'User request has been rejected.',
                        timer: 2000
                    }).then(() => {
                        location.reload();
                    });
                },
                error: function() {
                    Swal.fire('Error!', 'Failed to reject user', 'error');
                }
            });
        }
    });
}
</script>


<!-- Security Protection Script -->
<script src="{$security_protection_js}"></script>
</body>
</html>
