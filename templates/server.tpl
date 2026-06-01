<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
<title>{$site_name} — {$site_description}</title>
<link rel="shortcut icon" href="{$site_logo}" type="image/x-icon">
<link rel="icon" href="{$site_logo}" type="image/x-icon">
{include file='css/head_perf.tpl'}
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
<link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
<link rel="stylesheet" href="/dist/modules/bootstrap/css/bootstrap.min.css">
<link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'" integrity="sha512-1ycn6IcaQQ40/MKBW2W4Rhis/DbILU74C1vSrLJxCq57o941Ym01SwNsOMqvEBFlcgUa6xLiPY/NS5R+E6ztJQ==" crossorigin="anonymous">
<noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"></noscript>
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/timeago.js/4.0.2/timeago.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<link rel="stylesheet" href="/dist/modules/bootstrap-social/bootstrap-social.css">
<link rel="stylesheet" href="/dist/modules/datatables/datatables.min.css">
<link rel="stylesheet" href="/dist/modules/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
<link rel="stylesheet" href="/dist/modules/datatables/Select-1.2.4/css/select.bootstrap4.min.css">
<link rel="stylesheet" href="/dist/modules/select2.min.css">
<link rel="stylesheet" href="/dist/modules/summernote/summernote-bs4.css">
<link rel="stylesheet" href="/dist/sweetalert2/sweetalert2.min.css">
<link rel="stylesheet" href="/dist/css-{$site_theme}/style.css">
<link rel="stylesheet" href="/dist/css-{$site_theme}/components.css">
{include file='css/custom_css.tpl'}
<style>
/* Ultra Compact Form Styling */
.add-server .form-group {
    margin-bottom: 8px !important;
}

.add-server label {
    font-size: 11px !important;
    font-weight: 400 !important;
    margin-bottom: 3px !important;
    color: #4a5568 !important;
}

.add-server .form-control {
    height: 32px !important;
    padding: 5px 8px !important;
    font-size: 12px !important;
    border-radius: 4px !important;
}

.add-server .btn-add-server {
    height: 36px !important;
    padding: 7px 12px !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    margin-top: 6px !important;
}

.btn-side-action {
    height: 36px !important;
    padding: 7px 12px !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    line-height: 22px !important;
    display: block !important;
}

.add-server h6 {
    margin: 0 !important;
    font-size: 14px !important;
    font-weight: 600 !important;
}

.add-server > div:first-child {
    margin-bottom: 12px !important;
}

/* Reduce card padding */
.add-server {
    padding: 12px !important;
}

/* Override card-body padding for Add Server card - AGGRESSIVE */
.section-body .col-md-3 .card .card-body {
    padding: 12px !important;
}

.section-body .col-md-3 .card {
    margin-bottom: 15px !important;
}

/* Force compact spacing on all elements inside the card */
.col-md-3 .card-body > * {
    margin-bottom: 8px !important;
}

.col-md-3 .card-body > *:last-child {
    margin-bottom: 0 !important;
}

/* Clean Server Type Selector - Ultra Compact */
.select2-container--default .select2-selection--single {
    border: 1px solid #e2e8f0;
    border-radius: 4px;
    height: 40px;
    background: #ffffff;
}

.select2-container--default .select2-selection--single:hover {
    border-color: #6777ef;
}

.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #6777ef;
    box-shadow: 0 0 0 2px rgba(103, 119, 239, 0.1);
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 40px;
    color: #374151;
    font-weight: 400;
    padding-left: 8px;
    padding-right: 26px;
    font-size: 14px;
    display: flex;
    align-items: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 40px;
    right: 5px;
}

.select2-dropdown {
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    margin-top: 2px;
}

.select2-results__options {
    max-height: 250px;
    padding: 2px;
}

.select2-container--default .select2-results__option {
    padding: 8px 12px;
    font-size: 15px;
    border-radius: 3px;
    margin-bottom: 0;
    color: #374151;
    line-height: 1.6;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.select2-container--default .select2-results__option i,
.select2-container--default .select2-results__option .fas,
.select2-container--default .select2-results__option .far {
    font-size: 16px;
    margin-right: 8px;
}

.select2-container--default .select2-results__option--highlighted {
    background: #f0f4ff;
    color: #4f46e5;
}

.select2-container--default .select2-results__option[aria-selected=true] {
    background: #6777ef;
    color: #ffffff;
}

.select2-container--default .select2-results__option[aria-selected=true] i {
    color: #ffffff !important;
}

/* Professional Protocol Status Card Design - Panel v9 Style */
.protocol-status-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1rem 1.25rem;
    margin-bottom: 0.75rem;
    border-radius: 10px;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border: 2px solid transparent;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.protocol-status-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    bottom: 0;
    width: 4px;
    background: var(--protocol-color);
    transition: width 0.3s ease;
}

.protocol-status-card:hover {
    transform: translateX(3px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
    border-color: var(--protocol-color);
}

.protocol-status-card:hover::before { width: 6px; }

.protocol-card-success { --protocol-color: #28a745; }
.protocol-card-danger { --protocol-color: #dc3545; }
.protocol-card-warning { --protocol-color: #ffc107; }

.protocol-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, var(--protocol-color), var(--protocol-color));
    flex-shrink: 0;
}

.protocol-icon i {
    font-size: 1.5rem;
    color: #ffffff !important;
}

.protocol-info { flex: 1; min-width: 0; }

.protocol-name {
    font-size: 0.95rem;
    font-weight: 700;
    color: #2d3748;
    margin-bottom: 0.25rem;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.protocol-port {
    font-size: 0.8rem;
    font-weight: 600;
    color: #6c757d;
    text-transform: uppercase;
}

.protocol-status {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 0.9rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    flex-shrink: 0;
}

.protocol-status.status-success {
    background: linear-gradient(135deg, rgba(40, 167, 69, 0.15), rgba(32, 201, 151, 0.15));
    color: #28a745;
    border: 1.5px solid rgba(40, 167, 69, 0.3);
}

.protocol-status.status-danger {
    background: linear-gradient(135deg, rgba(220, 53, 69, 0.15), rgba(231, 76, 60, 0.15));
    color: #dc3545;
    border: 1.5px solid rgba(220, 53, 69, 0.3);
}

.protocol-status i { font-size: 0.9rem; }

@keyframes protocolPulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}

.protocol-status.status-success i {
    animation: protocolPulse 2s ease-in-out infinite;
}

/* XRAY Configuration Card Design */
.xray-config-card {
    margin-bottom: 1.5rem;
    padding: 1.5rem;
    border-radius: 12px;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border: 2px solid #e9ecef;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
}

.xray-config-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
    border-color: #6777ef;
}

.xray-config-header {
    font-size: 1.1rem;
    font-weight: 700;
    color: #2d3748;
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid #e9ecef;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.xray-config-header i {
    color: #6777ef;
    font-size: 1.2rem;
}

.xray-config-url {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    border: 1px solid #e9ecef;
    word-break: break-all;
}

.xray-config-url code {
    font-size: 0.9rem;
    color: #495057;
    font-family: 'Courier New', monospace;
    background: transparent;
    padding: 0;
}

.xray-config-card .btn {
    font-weight: 600;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-size: 0.9rem;
}

.xray-config-card .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
}

.xray-config-card .btn i {
    margin-right: 0.5rem;
}

/* Professional Server Statistics Modal Design - Panel v9 Style */
.stats-info-card {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    padding: 1.25rem;
    margin-bottom: 1rem;
    border-radius: 12px;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border: none;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.stats-info-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(180deg, var(--card-color-start), var(--card-color-end));
    transition: width 0.3s ease;
}

.stats-info-card:hover {
    transform: translateX(5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.stats-info-card:hover::before {
    width: 6px;
}

.stats-card-primary { --card-color-start: #6777ef; --card-color-end: #4f5bd5; }
.stats-card-info { --card-color-start: #17a2b8; --card-color-end: #3498db; }
.stats-card-success { --card-color-start: #28a745; --card-color-end: #20c997; }
.stats-card-warning { --card-color-start: #ffc107; --card-color-end: #ff9800; }
.stats-card-danger { --card-color-start: #dc3545; --card-color-end: #e74c3c; }
.stats-card-purple { --card-color-start: #9b59b6; --card-color-end: #8e44ad; }

.stats-info-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, var(--card-color-start), var(--card-color-end));
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
    flex-shrink: 0;
    position: relative;
    overflow: hidden;
}

.stats-info-icon::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    transform: rotate(45deg);
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
    100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
}

.stats-info-icon i {
    font-size: 1.75rem;
    color: #ffffff;
    z-index: 1;
    position: relative;
}

.stats-info-content { flex: 1; min-width: 0; }
.stats-info-label {
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6c757d;
    margin-bottom: 0.35rem;
}

.stats-info-value {
    font-size: 1.1rem;
    font-weight: 700;
    color: #2d3748;
    word-break: break-word;
}

/* Modal Enhancement - Full Height */
.modal-dialog {
    max-width: 500px;
    margin: 1rem auto;
}

.modal-content {
    min-height: calc(100vh - 2rem);
    max-height: calc(100vh - 2rem);
    display: flex;
    flex-direction: column;
}

.modal-body {
    flex: 1;
    overflow-y: auto;
    padding: 1.5rem;
}

.modal-header {
    flex-shrink: 0;
    background: linear-gradient(135deg, #6777ef 0%, #4f5bd5 100%);
    color: #ffffff;
    border: none;
    padding: 1rem 1.5rem;
}

.modal-header .modal-title {
    color: #ffffff;
    font-weight: 700;
}

.modal-header .close {
    color: #ffffff;
    opacity: 0.8;
    text-shadow: none;
}

.modal-header .close:hover {
    opacity: 1;
}

.modal-body::-webkit-scrollbar { width: 8px; }
.modal-body::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
.modal-body::-webkit-scrollbar-thumb { background: linear-gradient(180deg, #6777ef, #4f5bd5); border-radius: 10px; }
.modal-body::-webkit-scrollbar-thumb:hover { background: linear-gradient(180deg, #4f5bd5, #3d4ab8); }

/* Stats Grid Layout */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1rem;
}

/* Form Control Stats Style */
.modal-html .form-group { margin-bottom: 0.75rem; }

.modal-html .form-control[readonly] {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.25rem;
    border-radius: 10px;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border: none;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.modal-html .form-control[readonly]::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #6777ef, #4f5bd5);
    transition: width 0.3s ease;
}

.modal-html .form-control[readonly]:hover {
    transform: translateX(3px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
}

.modal-html .form-control[readonly]:hover::before { width: 6px; }

.modal-html .form-control[readonly] b {
    font-size: 0.85rem;
    font-weight: 700;
    color: #2d3748;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.modal-html .form-control[readonly] .text-success {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 0.9rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: linear-gradient(135deg, rgba(40, 167, 69, 0.15), rgba(32, 201, 151, 0.15));
    color: #28a745 !important;
    border: 1.5px solid rgba(40, 167, 69, 0.3);
}

.modal-html .form-control[readonly] .text-danger {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 0.9rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: linear-gradient(135deg, rgba(220, 53, 69, 0.15), rgba(231, 76, 60, 0.15));
    color: #dc3545 !important;
    border: 1.5px solid rgba(220, 53, 69, 0.3);
}

.modal-html .btn-primary {
    background: linear-gradient(135deg, #6777ef 0%, #4f5bd5 100%);
    border: none;
    border-radius: 10px;
    padding: 12px 24px;
    font-weight: 600;
    margin-top: 1rem;
    box-shadow: 0 4px 15px rgba(103, 119, 239, 0.3);
    transition: all 0.3s ease;
}

.modal-html .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(103, 119, 239, 0.4);
}

@media (max-width: 768px) {
    .modal-html .form-control[readonly] { padding: 0.875rem 1rem; gap: 0.75rem; }
    .modal-html .form-control[readonly] b { font-size: 0.75rem; }
}

/* Installer Information Card */
.installer-info-card {
    background: linear-gradient(135deg, #f8f9ff 0%, #e8f2ff 100%);
    border: 2px solid #e3ebf0;
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 12px;
    box-shadow: 0 2px 8px rgba(103, 119, 239, 0.1);
    transition: all 0.3s ease;
}

.installer-info-card:hover {
    border-color: #6777ef;
    box-shadow: 0 4px 15px rgba(103, 119, 239, 0.2);
}

.installer-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px solid #e3ebf0;
}

.installer-header i {
    color: #6777ef;
    font-size: 14px;
}

.installer-name {
    font-weight: 600;
    color: #2d3748;
    font-size: 13px;
}

.installer-details {
    display: grid;
    gap: 6px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 11px;
}

.info-label {
    font-weight: 600;
    color: #4a5568;
    min-width: 85px;
}

.info-value {
    color: #2d3748;
    font-weight: 500;
    text-align: right;
    flex: 1;
    margin-left: 8px;
}

.os-badge {
    display: inline-block;
    padding: 2px 6px;
    border-radius: 12px;
    font-size: 9px;
    font-weight: 600;
    margin-right: 4px;
    text-transform: uppercase;
}

.os-debian { background: #ffe6ee; color: #d63384; }
.os-ubuntu { background: #fff3cd; color: #b45309; }
.os-centos { background: #e7e3ff; color: #6f42c1; }

.protocol-badge {
    display: inline-block;
    padding: 2px 5px;
    border-radius: 8px;
    font-size: 9px;
    font-weight: 600;
    margin-right: 3px;
    background: #e8f5e8;
    color: #2e7d32;
}

.feature-tag {
    display: inline-block;
    padding: 2px 5px;
    border-radius: 8px;
    font-size: 9px;
    font-weight: 600;
    margin-right: 3px;
    background: #fff3e0;
    color: #e65100;
}

/* Make modal with more comfortable height */
.modal-header {
    background-color: #f8f9fa !important;
    background-image: none !important;
    background: #f8f9fa !important;
    color: #495057 !important;
    border-bottom: 1px solid #dee2e6 !important;
    padding: 12px 15px !important;
    min-height: auto !important;
}

.modal-title {
    color: #495057 !important;
    font-size: 1rem !important;
    margin: 0 !important;
    line-height: 1.4 !important;
}

.modal-header .close {
    color: #495057 !important;
    opacity: 0.5 !important;
    font-size: 1.2rem !important;
    padding: 0 !important;
    margin: 0 !important;
}

.modal-header .close:hover {
    color: #000 !important;
    opacity: 0.75 !important;
}

.modal-body {
    padding: 15px !important;
    min-height: auto !important;
}

.modal-body p {
    margin-bottom: 12px !important;
    font-size: 0.9rem !important;
    line-height: 1.4 !important;
}

.modal-body .form-group {
    margin-bottom: 12px !important;
}

.modal-body .btn {
    padding: 8px 16px !important;
    font-size: 0.9rem !important;
    min-height: auto !important;
}

.modal-content {
    min-height: auto !important;
}

/* Allow text selection everywhere on this page */
.modal-body,
.modal-html,
.protocol-status-card,
.protocol-name,
.protocol-port,
.stats-info-card,
.stats-info-value,
.stats-info-label,
.form-control[readonly],
.modal-body .form-group,
.modal-body b,
.modal-body span,
.section-body table td,
.section-body table th,
.xray-config-card,
.xray-config-url code {
    -webkit-user-select: text !important;
    -moz-user-select: text !important;
    -ms-user-select: text !important;
    user-select: text !important;
    cursor: text;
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
{include file='apps/topnav.tpl'}
{include file='apps/sidenav.tpl'}

<div class="main-content">
<section class="section">
<div class="section-header">
<h1>Server Management</h1>
</div>
<div class="section-body">
<div class="row">
<div class="col-md-3">
<div class="card">
<div class="bg-primary" style="height:3px; border-radius:4px 4px 0 0;"></div>
<div class="card-body">
<div class="section-error">
<div class="errors"></div>
</div>
<div class="alert alert-warning text-center add-server-alert d-none" role="alert">
<i class="fas fa-exclamation-triangle"></i>
<br>
<strong>SERVER INSTALLER IS UNDER MAINTENANCE<br>please try again later. </strong>
</div>

<div class="alert alert-info add-server-message d-none" role="alert">
<div class="add-server-content"> <i class="fas fa-exclamation-triangle"></i> 
<strong>You selected <code>V2RAY</code> installer, make sure you have a v2ray supported app.</strong>
</div>
</div>

<div class="alert alert-success add-ultimate-message d-none" role="alert">
<div class="add-ultimate-content">
<i class="fas fa-rocket"></i> 
<strong>Ubuntu Ultimate - All Protocols Installer</strong>
<button class="btn btn-sm btn-primary copy-all-ports float-right" style="margin-top: -5px;" title="Click to copy all protocol info">
<i class="fas fa-copy"></i> Copy All Info
</button>
<br>
<small>This installer includes:</small>
<div id="ultimate-protocols-info" style="margin-top: 10px; font-size: 12px;">
<strong>VPN Protocols:</strong><br>
• OpenVPN - TCP:1194 | UDP:110 | SSL:443<br>
• Hysteria 2 - UDP:36712<br>
• TUIC - UDP:36713<br>
• Xray REALITY - TLS:443 | NTLS:80<br>
• NaiveProxy - HTTPS:443<br>
• Brook - TCP/UDP:9999<br>
• SlowDNS - DNS:53 | NS:5300<br>
• Squid Proxy - HTTP:8080 | SOCKS:3128<br>
• Stunnel - SSL:444,777<br>
• SSH Tunnel - SSH:22 | Dropbear:109,143<br>
<br>
<strong>Optimizations:</strong><br>
✅ BBR TCP Congestion Control<br>
✅ High-Speed Network Tuning<br>
✅ Fast Authentication Sync<br>
✅ Automatic Service Monitoring
</div>
</div>
</div>

<!-- Add Server Header -->
<div style="margin-bottom: 12px;">
<span class="bg-primary text-white" style="padding: 2px 8px; border-radius: 8px; font-size: 10px; font-weight: 500;">Add Server</span>
</div>

<form action="" class="add-server d-none" autocomplete="off">
<input type="hidden" name="submitted" name="submitted" value="add_server">
<input type="hidden" name="_key" id="_key" value="{$firenet_encrypt}">

<!-- Hidden fields with default values -->
<input id="serveruser" type="hidden" name="serveruser" value="root">
<input id="servertcp" type="hidden" name="servercustomtcp" value="1194">
<input id="serverudp" type="hidden" name="servercustomudp" value="110">
<input id="serverssl" type="hidden" name="servercustomssl" value="443">
<input id="serverauthstr" type="hidden" name="serverauthstr" value="vollam">
<input id="serverobfs" type="hidden" name="serverobfs" value="vollam">

<!-- Visible fields only -->
<div class="form-group">
<label for="servername">Server Name</label>
<input id="servername" type="text" class="form-control servername" name="servername" tabindex="1" required="">
</div>

<div class="form-group">
<label for="serverip">Server Host/Ip</label>
<input id="serverip" type="text" class="form-control serverip" name="serverip" tabindex="1" required="">
</div>

<div class="form-group">
<label for="serverpass">Server Root Password <small class="text-muted">(used for SSH auto-install)</small></label>
<input id="serverpass" type="text" class="form-control serverpass" name="serverpass" tabindex="1" required="">
</div>

<div class="form-group">
<label for="serverport">SSH Port <small class="text-muted">(default: 22)</small></label>
<input id="serverport" type="number" class="form-control" name="serverport" value="22" min="1" max="65535" tabindex="1">
</div>

<div class="form-group">
<label for="hysteriatype">Hysteria Type</label>
<select class="form-control" id="hysteriatype" name="hysteriatype">
<option value="1" class="text-primary" selected>DEFAULT V1</option>
<option value="2" class="text-primary">ZIVPN V1</option>
</select>
</div>

<!-- Installer Information Display -->
<div class="installer-info-card d-none" id="installer-info">
<div class="installer-header">
<i class="fas fa-info-circle"></i>
<span class="installer-name">Installer Information</span>
</div>
<div class="installer-details">
<div class="info-row">
<span class="info-label">Supported OS:</span>
<span class="info-value" id="supported-os">-</span>
</div>
<div class="info-row">
<span class="info-label">Protocols:</span>
<span class="info-value" id="protocols">-</span>
</div>
<div class="info-row">
<span class="info-label">Default Ports:</span>
<span class="info-value" id="default-ports">-</span>
</div>
<div class="info-row">
<span class="info-label">Features:</span>
<span class="info-value" id="features">-</span>
</div>
</div>
</div>

<div class="form-group">
<label for="servertype-new">Server Type</label>
<select class="form-control select2-server-type" id="servertype-new" name="servertype">
<option value="1" selected data-os="debian">OpenVPN AIO</option>
<option value="2" data-os="debian">Hysteria (UDP)</option>
<option value="3" data-os="debian">Hysteria Free</option>
<option value="4" data-os="debian">OpenConnect (HTTP)</option>
<option value="5" data-os="debian">OpenConnect (WS)</option>
<option value="6" data-os="debian">OpenConnect (WS+SSL)</option>
<option value="7" data-os="debian">OpenVPN (HTTP)</option>
<option value="8" data-os="debian">OpenVPN (WS)</option>
<option value="9" data-os="debian">OpenVPN (WS+SSL)</option>
<option value="10" data-os="debian">Psiphon</option>
<option value="11" data-os="debian">SocksIP (UDP)</option>
<option value="12" data-os="debian">SSH (HTTP)</option>
<option value="13" data-os="debian">SSH (SlowDNS)</option>
<option value="14" data-os="debian">SSH (WS)</option>
<option value="15" data-os="debian">SSH (WS+SSL)</option>
<option value="17" data-os="debian">XRAY VLESS</option>
</optgroup>
</select>
</div>


<div class="form-group">
<button type="submit" class="btn btn-primary btn-block btn-add-server" tabindex="4">Install</button>
</div>
</form>
</div>
</div>
<div class="card">
<div class="bg-primary" style="height:3px; border-radius:4px 4px 0 0;"></div>
<div class="card-body">
<a href="https://m.do.co/c/vpnpanel" target="_blank" class="btn btn-primary btn-block btn-side-action mb-2">
<i class="fas fa-cloud"></i> Digital Ocean (200$ Free Credit)
</a>
<button type="button" class="btn btn-primary btn-block btn-side-action mb-2" data-toggle="modal" data-target="#ovhRootModal">
OVH Root
</button>
<a href="https://gitlab.com/azimaxus/vpnscript/-/raw/main/client_DEBIAN.ovpn?inline=false" target="_blank" class="btn btn-primary btn-block btn-side-action">OVPN Config</a>
</div>
</div>
</div>
<div class="col-md-9">
<div class="card">
<div class="bg-primary" style="height:3px; border-radius:4px 4px 0 0;"></div>
<div class="card-body">
<!-- Server List Header -->
<div style="margin-bottom: 15px;">
<span class="bg-primary text-white" style="padding: 2px 8px; border-radius: 8px; font-size: 10px; font-weight: 500;">Server List</span>
</div>
<div class="alert alert-primary" role="alert" style="border-radius: 8px;">
<strong>SERVER STATUS INDICATOR</strong>
<ul style="margin-bottom: 0;">
<li><code style="background: rgba(255,255,255,0.2); color: #ffffff; padding: 2px 6px; border-radius: 3px;">ACTIVE</code> - <small>ALL SERVICE GOOD, TOTAL USER WILL SHOW SOMETIME LET THE SERVER DO HIS WORK AND WAIT.</small></li>
<li><code style="background: rgba(255,255,255,0.2); color: #ffffff; padding: 2px 6px; border-radius: 3px;">INACTIVE</code> - <small>SOME SERVICE IS NOT GOOD, RESTART THE SERVER.</small></li>
<li><code style="background: rgba(255,255,255,0.2); color: #ffffff; padding: 2px 6px; border-radius: 3px;">OFFLINE</code> - <small>VPS PROVIDER SHUTDOWN THE SERVER OR DELETED OR DISABLED IT, GET A NEW SERVER.</small></li>
</ul> 
</div>
<div class="d-flex align-items-center justify-content-between mb-2" style="min-height:36px;">
<span class="text-muted" style="font-size:12px;"><span class="bulk-selected-count"></span></span>
<button class="btn btn-danger btn-sm btn-multi-delete d-none" style="border-radius:4px;padding:5px 14px;font-size:12px;font-weight:600;">
<i class="fa fa-trash-alt text-white mr-1"></i><span class="text-white">Delete Selected (<span class="bulk-count">0</span>)</span>
</button>
</div>
<div class="table-responsive">
<table class="table table-listserver" style="width: 100%">
<thead>
<tr>
<th>    
<div class="custom-checkbox custom-control">
<input type="checkbox" class="custom-control-input checkbox-parent" id="checkbox-all">
<label for="checkbox-all" class="custom-control-label">&nbsp;</label>
</div>
</th>
<th>Name</th>
<th>Service</th>
<th>Status</th>
<th>Location</th>
<th>Action</th>
</tr>
</thead>
</table>
</div>
</div>
</div>
</div>
</div>
</div>
</section>
</div>

<div class="modal fade modalize" role="dialog" aria-labelledby="smallmodal">
<div class="modal-dialog modal-sm" role="document">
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

<script src="/dist/modules/jquery.min.js"></script>
<script src="/dist/js/fetch_ajax_shim.js"></script>
<script src="/dist/modules/popper.js"></script>
<script src="/dist/modules/tooltip.js"></script>
<script src="/dist/modules/bootstrap/js/bootstrap.min.js"></script>
<script src="/dist/modules/nicescroll/jquery.nicescroll.min.js"></script>
<script src="/dist/modules/moment.min.js"></script>
<script src="/dist/sweetalert2/sweetalert2.min.js"></script>
<script src="/dist/modules/time.js"></script>
<script src="/dist/js/stisla.js"></script>

<script src="/dist/modules/chart.min.js"></script>
<script src="/dist/modules/datatables/datatables.min.js"></script>
<script src="/dist/modules/datatables/DataTables-1.10.16/js/dataTables.bootstrap4.min.js"></script>
<script src="/dist/modules/datatables/Select-1.2.4/js/dataTables.select.min.js"></script>
<script src="/dist/modules/select2.full.min.js"></script>
<script src="/dist/modules/jquery-ui/jquery-ui.min.js"></script>

<script src="/dist/bootstrap/assets/jqueryform/jquery.form.js"></script>
<script src="/dist/modules/summernote/summernote-bs4.min.js"></script>

<script src="/dist/js/clipboard.min.js"></script>
<script src="/dist/js/scripts.js"></script>
<script src="/dist/js/custom-select.js"></script>
{include file='js/page/custom_js.tpl'}
{include file='js/page/notification_js.tpl'}
<!-- OVH Root Modal -->
<div class="modal fade" id="ovhRootModal" tabindex="-1" role="dialog" aria-hidden="true">
<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title">OVH Root</h5>
<button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
</div>
<div class="modal-body">
<div class="alert alert-primary mb-3">
Make sure you've already changed the default password in the terminal after setting up the server.
</div>
<form id="ovhRootForm" autocomplete="off">
<div class="form-group">
<label>IP Address</label>
<input type="text" class="form-control" id="ovh_ip" placeholder="0.0.0.0" required>
</div>
<div class="form-group">
<label>Username</label>
<input type="text" class="form-control" id="ovh_user" placeholder="Enter username" required>
</div>
<div class="form-group">
<label>Password</label>
<div class="input-group">
<input type="password" class="form-control" id="ovh_pass" placeholder="Enter password" required>
<div class="input-group-append">
<button type="button" class="btn btn-outline-secondary" id="toggleOvhPass" tabindex="-1">
<i class="fas fa-eye" id="toggleOvhPassIcon"></i>
</button>
</div>
</div>
</div>
<div id="ovhRootError" class="alert alert-danger d-none"></div>
<button type="submit" class="btn btn-primary btn-block btn-ovh-confirm">Confirm</button>
</form>
</div>
</div>
</div>
</div>

{include file='js/page/server_js.tpl'}
{include file='js/page/search_js.tpl'}

<!-- Security Protection Script -->
<script src="{$security_protection_js}"></script>

<script>
// Force clear cache and reload Select2
$(document).ready(function() {
    setTimeout(function() {
        $('#servertype').select2('destroy');
        $('#servertype').select2({
            templateResult: formatServerType,
            templateSelection: formatServerType,
            escapeMarkup: function(m) { return m; }
        });
    }, 500);
});

// SSH Credentials edit button
$(document).on("click", ".btn-server-ssh", function(e) {
    var serverip   = $(this).data("ip");
    var servername = $(this).data("name");
    Swal.fire({
        title: '<i class="fas fa-key"></i> SSH Credentials',
        html: '<p style="font-size:13px;margin-bottom:12px">Update SSH login for <code>' + servername + ' (' + serverip + ')</code></p>'
            + '<input id="ssh-user" class="swal2-input" placeholder="SSH Username (e.g. azimaxus)" style="font-size:13px">'
            + '<input id="ssh-pass" type="password" class="swal2-input" placeholder="SSH Password" style="font-size:13px">',
        showCancelButton: true,
        confirmButtonText: 'Save & Verify',
        cancelButtonText: 'Cancel',
        allowOutsideClick: false,
        customClass: {
            confirmButton: 'swal2-confirm btn btn-warning swal2-styled',
            cancelButton:  'swal2-confirm btn btn-secondary swal2-styled'
        },
        preConfirm: function() {
            var u = document.getElementById('ssh-user').value.trim();
            var p = document.getElementById('ssh-pass').value.trim();
            if (!u || !p) { Swal.showValidationMessage('Username and password are required.'); return false; }
            return { user: u, pass: p };
        }
    }).then(function(res) {
        if (res.isConfirmed) {
            Swal.fire({ title: 'Verifying...', html: 'Checking SSH login on <code>' + serverip + '</code>...', allowOutsideClick: false, showConfirmButton: false, didOpen: function() { Swal.showLoading(); } });
            $.ajax({
                type: 'POST',
                url: '{$base_url}serverside/forms/update_server_ssh.php',
                data: { _key: '{$firenet_encrypt}', submitted: 'update_ssh', serverip: serverip, server_user: res.value.user, server_pass: res.value.pass },
                dataType: 'JSON',
                cache: false,
                success: function(data) {
                    if (data.response == 1) { Swal.fire({ icon: 'success', title: 'Updated', html: data.msg }); }
                    if (data.response == 2) { Swal.fire({ icon: 'error',   title: 'Error',   html: data.msg }); }
                    if (data.response == 3) { Swal.fire({ icon: 'warning', title: 'Validation', html: data.errormsg }); }
                },
                error: function() { Swal.fire({ icon: 'error', title: 'Failed', text: 'AJAX request failed.' }); }
            });
        }
    });
});
</script>
</body>
</html>