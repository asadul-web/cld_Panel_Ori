<script>
function modalize(title, body)
	{
	    $(".modalize").modal({
            backdrop: 'static',
            keyboard: false  // to prevent closing with Esc button (if you want this too)
        })
        $(".modalize").modal('show');
		$(".modal-title").text(title);
		$(".modal-error").html('');
		$(".modal-html").html(body);
	}
	
function modalMessage(type,title,message){
	$(".modal-body > .modal-error").html('').append('<div class="alert alert-'+type+' alert-has-icon"><div class="alert-icon"><i class="far fa-lightbulb"></i></div><div class="alert-body"><div class="alert-title">'+title+'</div>'+message+'</div></div>').slideDown();
}

function errorMessage(type,title,message){
	$(".errors").html('<div class="alert alert-'+type+' alert-has-icon"><div class="alert-icon"><i class="far fa-lightbulb"></i></div><div class="alert-body"><button class="close" data-dismiss="alert"><span>&times;</span></button><div class="alert-title">'+title+'</div>'+message+'</div></div>').slideDown();
}

function showPopup(type, title, message, extra) {
	$('.modalize').modal('hide');
	$('.normal-modalize').modal('hide');
	$('.modal-backdrop').remove();
	$('body').removeClass('modal-open');
	var msg = message + (extra ? '<br><br>' + extra : '');
	Swal.fire({
		title: title,
		html: msg,
		icon: (type === 'success') ? 'success' : 'error',
		allowOutsideClick: false,
		allowEscapeKey: false,
		confirmButtonText: 'Confirm',
		didOpen: function() { Swal.getConfirmButton().blur(); },
		customClass: { confirmButton: 'swal2-confirm btn btn-primary swal2-styled' }
	});
}

function formatServerType(option) {
    if (!option.id) {
        return option.text;
    }
    
    var $option = $(option.element);
    var text = option.text;
    var os = $option.data('os') || '';
    
    // Determine icon and color based on data-os attribute
    if (os === 'debian') {
        return '<img src="{$base_url}/serverside/uploads/images/debain.png" onerror="this.outerHTML=\'<i class=&quot;fab fa-linux&quot; style=&quot;color:#d63384;margin-right:6px;font-size:16px;&quot;></i>\'" style="width: 28px; height: 28px; margin-right: 8px; border-radius: 50%; vertical-align: middle;">' + text;
    } else if (os === 'ubuntu') {
        return '<i class="fab fa-ubuntu" style="color: #E95420; margin-right: 6px; font-size: 12px;"></i>' + text;
    } else if (os === 'centos') {
        return '<i class="fab fa-centos" style="color: #932279; margin-right: 6px; font-size: 12px;"></i>' + text;
    }
    
    return '<i class="fas fa-server" style="color: #6c757d; margin-right: 6px; font-size: 12px;"></i>' + text;
}

{literal}
// Installer Information Database — sourced from actual script files in script&repo/server_data/
var installerInfo = {
    '1':  { name: 'OpenVPN AIO',         os: [{label:'Debian', type:'debian'}], protocols: ['OpenVPN', 'Hysteria v1', 'XRAY VLESS', 'SSH', 'SlowDNS'],          ports: 'TCP:1194, UDP:110, SSL:443, Hysteria:5666, XRAY:Auto, SSH:22, Dropbear:441, SlowDNS:2222',  features: ['All-in-One Multi-Protocol', 'OpenVPN TCP+UDP+SSL', 'Hysteria v1 UDP', 'XRAY VLESS', 'SSH+Dropbear', 'SlowDNS', 'Squid:8080'] },
    '2':  { name: 'Hysteria (UDP)',       os: [{label:'Debian', type:'debian'}], protocols: ['Hysteria v1'],                                                      ports: 'UDP:5666, Range:10000-50000',                                                               features: ['Hysteria v1 Protocol', 'UDP-based QUIC', 'OBFS Obfuscation', 'Port Range Forwarding', 'Squid:8080'] },
    '3':  { name: 'Hysteria Free',        os: [{label:'Debian', type:'debian'}], protocols: ['Hysteria v1'],                                                      ports: 'UDP:5666, Range:10000-50000',                                                               features: ['Hysteria v1 Protocol', 'Free Auth String', 'UDP-based QUIC', 'OBFS Obfuscation', 'Squid:8080'] },
    '4':  { name: 'OpenConnect (HTTP)',   os: [{label:'Debian', type:'debian'}], protocols: ['OpenConnect', 'FreeRADIUS'],                                        ports: 'TCP:PORT_TCP, UDP:PORT_TCP, HTTP:80, Squid:8080',                                           features: ['OpenConnect SSL VPN', 'Cisco AnyConnect Compatible', 'FreeRADIUS Auth', 'HTTP Proxy:80', 'Squid:8080'] },
    '5':  { name: 'OpenConnect (WS)',     os: [{label:'Debian', type:'debian'}], protocols: ['OpenConnect', 'WebSocket', 'FreeRADIUS'],                           ports: 'TCP:PORT_TCP, WS:80, Squid:8080',                                                           features: ['OpenConnect SSL VPN', 'WebSocket Tunneling', 'Cisco AnyConnect Compatible', 'FreeRADIUS Auth', 'Squid:8080'] },
    '6':  { name: 'OpenConnect (WS+SSL)',  os: [{label:'Debian', type:'debian'}], protocols: ['OpenConnect', 'WebSocket', 'SSL', 'FreeRADIUS'],                   ports: 'TCP:PORT_TCP, WSS:443, Squid:8080',                                                         features: ['OpenConnect SSL VPN', 'WebSocket+SSL', 'DPI Bypass', 'Cisco AnyConnect Compatible', 'Squid:8080'] },
    '7':  { name: 'OpenVPN (HTTP)',       os: [{label:'Debian', type:'debian'}], protocols: ['OpenVPN', 'Hysteria v1'],                                           ports: 'TCP:PORT_TCP, UDP:PORT_UDP, SSL:PORT_SSL, Dropbear:442, HTTP:80, Hysteria:5666',            features: ['OpenVPN TCP+UDP+SSL', 'HTTP Proxy:80', 'Stunnel SSL', 'Dropbear:442', 'Hysteria v1 Bonus'] },
    '8':  { name: 'OpenVPN (WS)',         os: [{label:'Debian', type:'debian'}], protocols: ['OpenVPN', 'WebSocket', 'Hysteria v1'],                              ports: 'TCP:PORT_TCP, UDP:PORT_UDP, SSL:PORT_SSL, WS:80, Hysteria:5666',                            features: ['OpenVPN TCP+UDP+SSL', 'WebSocket Tunneling', 'Stunnel SSL', 'DPI Evasion', 'Hysteria v1 Bonus'] },
    '9':  { name: 'OpenVPN (WS+SSL)',     os: [{label:'Debian', type:'debian'}], protocols: ['OpenVPN', 'WebSocket', 'SSL', 'Hysteria v1'],                       ports: 'TCP:PORT_TCP, UDP:PORT_UDP, SSL:PORT_SSL, WSS:443, Hysteria:5666',                          features: ['OpenVPN TCP+UDP+SSL', 'WebSocket+SSL', 'Maximum Security', 'Firewall Bypass', 'Hysteria v1 Bonus'] },
    '10': { name: 'Psiphon',              os: [{label:'Debian', type:'debian'}], protocols: ['Psiphon', 'SSH', 'OSSH', 'MEEK-HTTPS'],                            ports: 'SSH:80, OSSH:53, MEEK-HTTPS:443, Web:8616, Squid:8080',                                    features: ['Psiphon Protocol', 'Censorship Bypass', 'SSH Obfuscated (OSSH)', 'Meek-HTTPS:443', 'Squid:8080'] },
    '11': { name: 'SocksIP (UDP)',        os: [{label:'Debian', type:'debian'}], protocols: ['UDP (all ports)'],                                                  ports: 'UDP:1-65535, SSH:22, Squid:8080',                                                           features: ['Full UDP Port Forwarding', 'All Ports 1-65535', 'IP Spoofing Bypass', 'SSH Access:22', 'Squid:8080'] },
    '12': { name: 'SSH (HTTP)',           os: [{label:'Debian', type:'debian'}], protocols: ['SSH', 'Dropbear', 'Hysteria v1', 'SlowDNS'],                        ports: 'SSH:22, Dropbear:442, SSL:PORT_SSL, HTTP:80, SlowDNS:2222, Hysteria:5666',                  features: ['SSH Tunneling', 'HTTP Proxy:80', 'Dropbear:442', 'Stunnel SSL', 'SlowDNS:2222', 'Hysteria v1 Bonus'] },
    '13': { name: 'SSH (SlowDNS)',        os: [{label:'Debian', type:'debian'}], protocols: ['SSH', 'SlowDNS', 'Dropbear', 'Hysteria v1'],                        ports: 'SSH:22, Dropbear:441, SlowDNS:2222, DNS:5300, SSL:PORT_SSL, Hysteria:5666',                 features: ['SlowDNS Tunneling', 'SSH via DNS:5300', 'Dropbear:441', 'Bypass DPI', 'Hysteria v1 Bonus'] },
    '14': { name: 'SSH (WS)',             os: [{label:'Debian', type:'debian'}], protocols: ['SSH', 'WebSocket', 'Dropbear', 'SlowDNS', 'Hysteria v1'],           ports: 'SSH:22, WS:80, WSS:443, Dropbear:441, SlowDNS:2222, Hysteria:5666',                        features: ['WebSocket SSH', 'WS+SSL Tunneling', 'Dropbear:441', 'SlowDNS:2222', 'Hysteria v1 Bonus'] },
    '15': { name: 'SSH (WS+SSL)',         os: [{label:'Debian', type:'debian'}], protocols: ['SSH', 'WebSocket', 'SSL', 'Dropbear', 'SlowDNS', 'Hysteria v1'],   ports: 'SSH:22, WSS:443, Dropbear:441, SlowDNS:2222, Hysteria:5666',                               features: ['WebSocket+SSL SSH', 'Maximum Encryption', 'Dropbear:441', 'SlowDNS:2222', 'Hysteria v1 Bonus'] },
    '17': { name: 'XRAY VLESS',           os: [{label:'Debian', type:'debian'}], protocols: ['VLESS WS'],                                                        ports: 'VLESS-TLS:443, VLESS-NonTLS:80, Squid:8080',                                               features: ['VLESS Protocol', 'WS Transport', 'TLS + Non-TLS Inbounds', 'Auto Cloudflare Domain', 'Xray-core v25.3.6'] }
};

function showInstallerInfo(serverType) {
    var info = installerInfo[serverType];
    if (!info) {
        $('#installer-info').addClass('d-none');
        return;
    }
    
    // Update installer name
    $('.installer-name').text(info.name + ' Information');
    
    // Update supported OS with version-aware badges
    var osHtml = '';
    info.os.forEach(function(osObj) {
        var osClass = 'os-' + osObj.type;
        osHtml += '<span class="os-badge ' + osClass + '">' + osObj.label + '</span>';
    });
    $('#supported-os').html(osHtml);
    
    // Update protocols with badges
    var protocolHtml = '';
    info.protocols.forEach(function(protocol) {
        protocolHtml += '<span class="protocol-badge">' + protocol + '</span>';
    });
    $('#protocols').html(protocolHtml);
    
    // Update ports
    $('#default-ports').text(info.ports);
    
    // Update features with tags
    var featureHtml = '';
    info.features.forEach(function(feature) {
        featureHtml += '<span class="feature-tag">' + feature + '</span>';
    });
    $('#features').html(featureHtml);
    
    // Show the info card
    $('#installer-info').removeClass('d-none');
}
{/literal}

function get_permission() {
	$.ajax({
        url: "{$base_url}serverside/data/get_updates.php",
        type: "GET",
        dataType: "JSON",
		cache: false,
        success: function(data)
        {
            if(data.allowinstall == false){
				$(".add-server-alert").removeClass('d-none')
			}else{
				$(".add-server").removeClass('d-none')
			}
        },
        error: function (jqXHR, textStatus, errorThrown)
        {
            swal('Failed', 'Failed getting data from AJAX.', 'warning', {
                button: false,
                closeOnClickOutside: false,
                timer: 3000
            }).then(() => {
                location.reload()
            });
        },
        complete: function(){

		}
    });
}

$(document).ready(function()
{
    get_permission();

    // Initialize Select2 for Server Type dropdown with Panel v9 styling
    $('.select2-server-type').select2({
        placeholder: 'Select Server Type',
        allowClear: false,
        width: '100%',
        minimumResultsForSearch: Infinity,
        templateResult: formatServerType,
        templateSelection: formatServerType,
        escapeMarkup: function(markup) {
            return markup;
        }
    });
    
    // Show info for default selected installer
    setTimeout(function() {
        var defaultValue = $('#servertype-new').val();
        if (defaultValue) {
            showInstallerInfo(defaultValue);
        }
    }, 500);

    $.fn.dataTable.ext.errMode = () => swal('Failed', 'Failed getting data from AJAX.', 'warning', {
        button: false,
        closeOnClickOutside: false,
        timer: 3000
    }).then(() => {
        location.reload()
    });
	var table = $('.table-listserver').dataTable({
        "bProcessing": false,
        "bServerSide": true,
        "ajax": {
            "url": "/server-serverside",
            "type": "POST"
        },
        "order": [[ 0, "desc" ]],
        "language": {                
                "infoFiltered": ""
            },
        columnDefs: [
            {
              width: '1%',
              targets: 0,
            },
            {
              width: '10%',
              targets: 1,
            },
            {
              width: '10%',
              targets: 2,
            },
            {
              width: '10%',
              targets: 3,
            },
            {
              width: '10%',
              targets: 4,
            },
            {
              width: '10%',
              targets: 5,
            },
            {
              orderable: false,
              targets: 0,
            },
            {
              orderable: true,
              targets: 1,
            },
            {
              orderable: false,
              targets: 2,
            },
            {
              orderable: true,
              targets: 3,
            },
            {
              orderable: false,
              targets: 4,
            },
            {
              orderable: false,
              targets: 5,
            },
        ],
	});

	// ── Bulk Select / Delete ──────────────────────────────────────────────────
	var result = [];

	function updateBulkActions() {
		var count = result.length;
		$('.btn-multi-delete').toggleClass('d-none', count === 0);
		$('.bulk-count').text(count);
		$('.bulk-selected-count').text(count > 0 ? count + ' server(s) selected' : '');
	}

	// Re-apply checked state after every DataTable redraw (pagination / reload)
	table.api().on('draw', function() {
		$('.checkbox-child').each(function() {
			$(this).prop('checked', result.indexOf($(this).val()) !== -1);
		});
		var total = $('.checkbox-child').length;
		var checked = $('.checkbox-child:checked').length;
		$('#checkbox-all').prop('checked', total > 0 && total === checked);
	});

	// Select-all checkbox in table header
	$(document).on('change', '#checkbox-all', function() {
		var isChecked = $(this).prop('checked');
		result = [];
		$('.checkbox-child').each(function() {
			$(this).prop('checked', isChecked);
			if (isChecked) result.push($(this).val());
		});
		updateBulkActions();
	});

	// Individual row checkbox
	$('.table-listserver').on('change', '.checkbox-child', function() {
		var ip = $(this).val();
		if ($(this).prop('checked')) {
			if (result.indexOf(ip) === -1) result.push(ip);
		} else {
			var idx = result.indexOf(ip);
			if (idx !== -1) result.splice(idx, 1);
			$('#checkbox-all').prop('checked', false);
		}
		updateBulkActions();
	});
	// ─────────────────────────────────────────────────────────────────────────

	let servertcp = $("#servertcp")
	let serverudp = $("#serverudp")
	let serverssl = $("#serverssl")
	let servervless = $("#servervless")
	let servertype = $("#servertype-new")
	let hysteriatype = $("#hysteriatype")
	let serverobfs = $("#serverobfs")
	let serverauthstr = $("#serverauthstr")
	let v2rayalert = $(".add-server-message")
	let ultimatealert = $(".add-ultimate-message")
    
    servertcp.prop("readonly", false)
	serverudp.prop("readonly", false)
	serverssl.prop("readonly", false)
	servervless.prop("readonly", true)
	hysteriatype.prop("disabled", false)
	serverobfs.prop("readonly", false)
	serverauthstr.prop("readonly", true)
	servertcp.val('1194')
	serverudp.val('110')
	serverssl.val('443')
	servervless.val('None')
	serverobfs.val('vollam')
	serverauthstr.val('None')
			
	servertype.change(function (){
		// Show installer information
		showInstallerInfo(servertype.val());
		
		// AIO (1) - TCP+UDP+SSL configurable
		if(servertype.val() === "1"){
			servertcp.prop("readonly", false)
			serverudp.prop("readonly", false)
			serverssl.prop("readonly", false)
			servervless.prop("readonly", false)
			hysteriatype.prop("disabled", false)
			serverobfs.prop("readonly", false)
			serverauthstr.prop("readonly", true)
			servertcp.val('1194')
			serverudp.val('110')
			serverssl.val('443')
			servervless.val('443')
			serverobfs.val('vollam')
			serverauthstr.val('None')
			v2rayalert.addClass('d-none');
			ultimatealert.addClass('d-none');
		// Hysteria (2,3) - No ports, OBFS configurable
		}else if(servertype.val() === "2" || servertype.val() === "3"){
			servertcp.prop("readonly", true)
			serverudp.prop("readonly", true)
			serverssl.prop("readonly", true)
			servervless.prop("readonly", true)
			hysteriatype.prop("disabled", false)
			serverobfs.prop("readonly", false)
			serverauthstr.prop("readonly", servertype.val() === "2")
			servertcp.val('None')
			serverudp.val('None')
			serverssl.val('None')
			servervless.val('None')
			serverobfs.val('vollam')
			serverauthstr.val(servertype.val() === "3" ? 'vollam' : 'None')
			v2rayalert.addClass('d-none');
			ultimatealert.addClass('d-none');
		// OpenConnect HTTP/WS/WSSSL (4,5,6) - TCP+SSL only
		}else if(servertype.val() === "4" || servertype.val() === "5" || servertype.val() === "6"){
			servertcp.prop("readonly", false)
			serverudp.prop("readonly", true)
			serverssl.prop("readonly", false)
			servervless.prop("readonly", true)
			hysteriatype.prop("disabled", false)
			serverobfs.prop("readonly", false)
			serverauthstr.prop("readonly", true)
			servertcp.val('1194')
			serverudp.val('None')
			serverssl.val('443')
			servervless.val('None')
			serverobfs.val('vollam')
			serverauthstr.val('None')
			v2rayalert.addClass('d-none');
			ultimatealert.addClass('d-none');
		// OpenVPN HTTP/WS/WSSSL (7,8,9) - TCP+UDP+SSL configurable
		}else if(servertype.val() === "7" || servertype.val() === "8" || servertype.val() === "9"){
			servertcp.prop("readonly", false)
			serverudp.prop("readonly", false)
			serverssl.prop("readonly", false)
			servervless.prop("readonly", true)
			hysteriatype.prop("disabled", false)
			serverobfs.prop("readonly", false)
			serverauthstr.prop("readonly", true)
			servertcp.val('1194')
			serverudp.val('110')
			serverssl.val('443')
			servervless.val('None')
			serverobfs.val('vollam')
			serverauthstr.val('None')
			v2rayalert.addClass('d-none');
			ultimatealert.addClass('d-none');
		// Psiphon, SocksIP, SSH variants (10,11,12,13,14,15) - No ports
		}else if(servertype.val() === "10" || servertype.val() === "11" || servertype.val() === "12" || servertype.val() === "13" || servertype.val() === "14" || servertype.val() === "15"){
			servertcp.prop("readonly", true)
			serverudp.prop("readonly", true)
			serverssl.prop("readonly", true)
			servervless.prop("readonly", true)
			hysteriatype.prop("disabled", true)
			serverobfs.prop("readonly", true)
			serverauthstr.prop("readonly", true)
			servertcp.val('None')
			serverudp.val('None')
			serverssl.val('None')
			servervless.val('None')
			serverobfs.val('None')
			serverauthstr.val('None')
			var insName = installerInfo[servertype.val()] ? installerInfo[servertype.val()].name : 'this';
			v2rayalert.find('.add-server-content').html('<i class="fas fa-exclamation-triangle"></i> <strong>You selected <code>'+insName+'</code> installer, make sure you have a '+insName+' supported app.</strong>');
			v2rayalert.removeClass('d-none');
			ultimatealert.addClass('d-none');
		// XRAY VLESS (17) - No ports, domain auto-generated via Cloudflare
		}else if(servertype.val() === "17"){
			servertcp.prop("readonly", true)
			serverudp.prop("readonly", true)
			serverssl.prop("readonly", true)
			servervless.prop("readonly", true)
			hysteriatype.prop("disabled", true)
			serverobfs.prop("readonly", true)
			serverauthstr.prop("readonly", true)
			servertcp.val('None')
			serverudp.val('None')
			serverssl.val('None')
			servervless.val('None')
			serverobfs.val('None')
			serverauthstr.val('None')
			v2rayalert.find('.add-server-content').html('<i class="fas fa-exclamation-triangle"></i> <strong>You selected <code>XRAY VLESS</code> installer, make sure you have a v2ray/xray supported app.</strong>');
			v2rayalert.removeClass('d-none');
			ultimatealert.addClass('d-none');
		// Default/Unknown - Lock all fields
		}else{
			servertcp.prop("readonly", true)
			serverudp.prop("readonly", true)
			serverssl.prop("readonly", true)
			servervless.prop("readonly", true)
			hysteriatype.prop("disabled", true)
			serverobfs.prop("readonly", true)
			serverauthstr.prop("readonly", true)
			servertcp.val('None')
			serverudp.val('None')
			serverssl.val('None')
			servervless.val('None')
			hysteriatype.val('None')
			serverobfs.val('None')
			serverauthstr.val('None')
			v2rayalert.addClass('d-none');
			ultimatealert.addClass('d-none');
		}
	})
	
	var $form = $('.add-server');
	$form.ajaxForm({
		type: "POST",
		url: "{$base_url}serverside/forms/add_server.php",
		data: $form.serialize(),
		dataType: "JSON",
		cache: false,
		beforeSend: function() {
			$(".btn-add-server").addClass("btn-progress")
		},
		success: function(data){
			if(data.response == 1){
    			showPopup('success', 'Success', data.msg);
    			$(".add-server").trigger("reset");
    			table.DataTable().ajax.reload();
    			// Poll for agent connection if bootstrap flow (not SSH)
    			setTimeout(function(){
    				var $status = $('#agent-wait-status');
    				if ($status.length) {
    					var sid = $status.data('serverid');
    					var pollCount = 0;
    					var poller = setInterval(function(){
    						pollCount++;
    						$.get('{$base_url}serverside/data/check_agent.php?server_id=' + sid, function(r){
    							if (r && r.connected) {
    								clearInterval(poller);
    								$('#agent-wait-status').css('background','#d4edda').css('color','#155724')
    									.html('&#10003; Agent connected! VPN installing via API...');
    								setTimeout(function(){ table.DataTable().ajax.reload(); }, 3000);
    							}
    						}).fail(function(){});
    						if (pollCount >= 60) { clearInterval(poller); }
    					}, 10000);
    				}
    			}, 500);
    		}
    		if(data.response == 2){
    			showPopup('error', 'Failed', data.msg);
    		}
    		if(data.response == 3){
    			showPopup('error', 'Failed', data.errormsg);
    		}
		},
		error: function(jqXHR, textStatus, errorThrown) {
		    gen_user()
			swal('Failed', 'Failed getting data from AJAX.', 'warning', {
                button: false,
                closeOnClickOutside: false,
                timer: 3000
            }).then(() => {
                location.reload()
            });
		},
		complete: function(){
			$(".btn-add-server").removeClass("btn-progress")
			$(".add-server").trigger("reset");
			v2rayalert.addClass('d-none');
			ultimatealert.addClass('d-none');
		}
	});
	
	$(".btn-reset").click(function(){
		$(".add-server").trigger("reset");
	})
	
	//status
	$(".table-listserver").on("click", ".btn-server-stats", function(e)
	{
		let template_html = ''
        let serverip = $(this).data("ip");
        modalize('Statistics', 'Getting information...');
		
        $.ajax({
            url: "{$base_url}serverside/data/get_server.php",
            data: "server_ip="+serverip,
            type: "GET",
            dataType: "JSON",
    		cache: false,
            success: function(data)
            {
    			if(data.response == 1){
        		    template_html = (data.proto||'') +
        		                    (data.ipaddress||'') +
        		                    (data.bandwidth||'') +
        		                    (data.distro||'') +
        		                    (data.cpu_model||'') +
        		                    (data.memory||'') +
        		                    (data.disk||'') +
        		                    (data.uptime||'') +
        		                    (data.ssh_status||'') +
        		                    (data.dropbear_status||'') +
        		                    (data.slowdns_status||'') +
        		                    (data.hysteria_status||'') +
        		                    (data.xray_tls||'') +
        		                    (data.xray_ntls||'') +
        		                    (data.tcp_status||'') +
        		                    (data.udp_status||'') +
        		                    (data.tcpssl||'') +
        		                    (data.udpssl||'') +
        		                    (data.socksip_status||'') +
        		                    (data.squid3||'') +
        		                    (data.httpstatus||'') +
        		                    (data.svrinfo||'') +
        		                    (data.vmess_link||'') +
        		                    (data.vless_link||'') +
        		                    (data.trojan_link||'') +
        		                    (data.ss_link||'') +
        		                    (data.slowdns_link||'')
    			    modalize('Statistics', template_html);
    			}
    			if(data.response == 2){
    				modalize('Oops...', `<div class="alert alert-danger" role="alert">`+(data.msg||'')+`</div>`);
    			}
    			if(data.response == 3){
    				modalize('Oops...', `<div class="alert alert-danger" role="alert">`+(data.errormsg||'')+`</div>`);
    			}
            },
            error: function (jqXHR, textStatus, errorThrown)
            {
                swal('Failed', 'Failed getting data from AJAX.', 'warning', {
                    button: false,
                    closeOnClickOutside: false,
                    timer: 3000
                }).then(() => {
                    location.reload()
                });
            },
            complete: function(){
            }
        });
	})

	//reset
	$(".table-listserver").on("click", ".btn-server-restart", function(e)
	{
		let serverip = $(this).data("ip");
		let servername = $(this).data("name");
		Swal.fire({
			title: 'Restart Server?',
			html: 'Are you sure you want to restart server <code>' + servername + '</code>?',
			icon: 'warning',
			showCancelButton: true,
			confirmButtonText: 'Restart',
			cancelButtonText: 'Cancel',
			allowOutsideClick: false,
			didOpen: function() { Swal.getConfirmButton().blur(); },
			customClass: {
				confirmButton: 'swal2-confirm btn btn-warning swal2-styled',
				cancelButton: 'swal2-confirm btn btn-secondary swal2-styled'
			}
		}).then(function(res) {
			if (res.isConfirmed) {
				Swal.fire({ title: 'Restarting...', html: 'Please wait...', allowOutsideClick: false, showConfirmButton: false, didOpen: function() { Swal.showLoading(); } });
				$.ajax({
					type: 'POST',
					url: '{$base_url}serverside/forms/restart_server.php',
					data: { _key: '{$firenet_encrypt}', submitted: 'server_restart', serverip: serverip, servername: servername },
					dataType: 'JSON',
					cache: false,
					success: function(data) {
						if (data.response == 1) { showPopup('success', 'Success', data.msg); }
						if (data.response == 2) { showPopup('error', 'Error', data.msg); }
						if (data.response == 3) { showPopup('error', 'Error', data.errormsg); }
					},
					error: function() { showPopup('error', 'Failed', 'Failed getting data from AJAX.'); },
					complete: function() { $('.table-listserver').DataTable().ajax.reload(null, false); }
				});
			}
		});
	})

	//delete
	$(".table-listserver").on("click", ".btn-server-delete", function(e)
	{
		let serverip = $(this).data("ip");
		let servername = $(this).data("name");
		let servertype = $(this).data("type");
		Swal.fire({
			title: 'Delete Server?',
			html: '<code>' + servertype + ' — ' + servername + ' — ' + serverip + '</code><br><br><small style="color:orange">The DNS RECORDS of this server will be deleted automatically.</small>',
			icon: 'warning',
			showCancelButton: true,
			confirmButtonText: 'Confirm',
			cancelButtonText: 'Cancel',
			allowOutsideClick: false,
			didOpen: function() { Swal.getConfirmButton().blur(); },
			customClass: {
				confirmButton: 'swal2-confirm btn btn-danger swal2-styled',
				cancelButton: 'swal2-confirm btn btn-secondary swal2-styled'
			}
		}).then(function(res) {
			if (res.isConfirmed) {
				Swal.fire({ title: 'Deleting...', html: 'Please wait...', allowOutsideClick: false, showConfirmButton: false, didOpen: function() { Swal.showLoading(); } });
				$.ajax({
					type: 'POST',
					url: '{$base_url}serverside/forms/delete_server.php',
					data: { _key: '{$firenet_encrypt}', submitted: 'server_delete', serverip: serverip, servername: servername },
					dataType: 'JSON',
					cache: false,
					success: function(data) {
						if (data.response == 1) { showPopup('success', 'Success', data.msg); }
						if (data.response == 2) { showPopup('error', 'Error', data.msg); }
						if (data.response == 3) { showPopup('error', 'Error', data.errormsg); }
					},
					error: function() { showPopup('error', 'Failed', 'Failed getting data from AJAX.'); },
					complete: function() { $('.table-listserver').DataTable().ajax.reload(null, false); }
				});
			}
		});
	})

	//Multiple Delete
	$('.btn-multi-delete').click(function () {
		if (!result || result.length === 0) {
			showPopup('error', 'No Selection', 'Please select at least one server to delete.');
			return;
		}
		Swal.fire({
			title: 'Delete Server(s)?',
			html: '<strong>Are you sure you want to delete these servers?</strong><br><br><span style="color:red">' + result.join('<br>') + '</span><br><br><small style="color:orange">The DNS RECORDS of the IPs listed above will be deleted automatically.</small>',
			icon: 'warning',
			showCancelButton: true,
			confirmButtonText: 'Confirm',
			cancelButtonText: 'Cancel',
			allowOutsideClick: false,
			didOpen: function() { Swal.getConfirmButton().blur(); },
			customClass: {
				confirmButton: 'swal2-confirm btn btn-danger swal2-styled',
				cancelButton: 'swal2-confirm btn btn-secondary swal2-styled'
			}
		}).then(function(res) {
			if (res.isConfirmed) {
				Swal.fire({ title: 'Deleting...', html: 'Please wait...', allowOutsideClick: false, showConfirmButton: false, didOpen: function() { Swal.showLoading(); } });
				$.ajax({
					type: 'POST',
					url: '{$base_url}serverside/forms/delete_server_plus.php',
					data: { _key: '{$firenet_encrypt}', submitted: 'server_delete', serverxlist: result.toString() },
					dataType: 'JSON',
					cache: false,
					success: function(data) {
						if (data.response == 1) { showPopup('success', 'Success', data.msg); }
						if (data.response == 2) { showPopup('error', 'Error', data.msg); }
						if (data.response == 3) { showPopup('error', 'Error', data.errormsg); }
					},
					error: function() { showPopup('error', 'Failed', 'Failed getting data from AJAX.'); },
					complete: function() {
						$('.table-listserver').DataTable().ajax.reload(null, false);
						result.length = 0;
						$('.checkbox-parent').prop('checked', false);
					}
				});
			}
		});
	})

	// Edit SSH Credentials
	$(".table-listserver").on("click", ".btn-server-ssh", function(e) {
		let serverip   = $(this).data("ip");
		let servername = $(this).data("name");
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
				if(!u || !p){
					Swal.showValidationMessage('Username and password are required.');
					return false;
				}
				return { user: u, pass: p };
			}
		}).then(function(res) {
			if(res.isConfirmed){
				Swal.fire({ title: 'Verifying...', html: 'Checking SSH login on <code>' + serverip + '</code>...', allowOutsideClick: false, showConfirmButton: false, didOpen: function() { Swal.showLoading(); } });
				$.ajax({
					type: 'POST',
					url: '{$base_url}serverside/forms/update_server_ssh.php',
					data: { _key: '{$firenet_encrypt}', submitted: 'update_ssh', serverip: serverip, server_user: res.value.user, server_pass: res.value.pass },
					dataType: 'JSON',
					cache: false,
					success: function(data) {
						if(data.response == 1){ showPopup('success', 'Updated', data.msg); }
						if(data.response == 2){ showPopup('error', 'Error', data.msg); }
						if(data.response == 3){ showPopup('error', 'Validation', data.errormsg); }
					},
					error: function(){ showPopup('error', 'Failed', 'AJAX request failed.'); }
				});
			}
		});
	});

	function checkServer(){
        $.ajax({
            url: '../serverside/data/check_server.php',
            data: "key={$firenet_encrypt}",
            success: function(data) {
                $('.table-listserver').DataTable().ajax.reload();
                result.length = 0;
                $(".checkbox-parent").prop('checked',false)
            }
        });
    }
    
    setInterval(function () {
        checkServer();
    }, 30000);
    
    checkServer();
    
});
</script>