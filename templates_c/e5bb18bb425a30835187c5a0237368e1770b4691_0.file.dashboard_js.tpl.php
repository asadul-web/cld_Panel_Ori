<?php
/* Smarty version 3.1.29, created on 2026-05-15 05:25:10
  from "/home/asalo/public_html/templates/js/page/dashboard_js.tpl" */

if ($_smarty_tpl->smarty->ext->_validateCompiled->decodeProperties($_smarty_tpl, array (
  'has_nocache_code' => false,
  'version' => '3.1.29',
  'unifunc' => 'content_6a068406f11261_38472526',
  'file_dependency' => 
  array (
    'e5bb18bb425a30835187c5a0237368e1770b4691' => 
    array (
      0 => '/home/asalo/public_html/templates/js/page/dashboard_js.tpl',
      1 => 1778810349,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_6a068406f11261_38472526 ($_smarty_tpl) {
echo '<script'; ?>
>
$(document).ready(function()
{
    $('.fetch-update').hide();
    $('.fetch-status').hide();
    $('.activity_id').hide();

    function normal_modalize(title, body) {
        $(".normal-modalize").modal({ backdrop: "static" });
        $(".normal-modal-title").html(title);
        $(".normal-modal-html").html(body);
    }

    var _userChart = null;

    function renderStatChart(trial, normal, bulk) {
        var total = trial + normal + bulk;
        var trialPct  = total > 0 ? Math.round(trial  / total * 100) : 0;
        var normalPct = total > 0 ? Math.round(normal / total * 100) : 0;
        var bulkPct   = total > 0 ? Math.round(bulk   / total * 100) : 0;

        $('.stat-trial-pct').text(trialPct + '%');
        $('.stat-trial-cnt').text('(' + trial + ')');
        $('.stat-normal-pct').text(normalPct + '%');
        $('.stat-normal-cnt').text('(' + normal + ')');
        $('.stat-bulk-pct').text(bulkPct + '%');
        $('.stat-bulk-cnt').text('(' + bulk + ')');

        var chartData = (total === 0) ? [1, 0, 0] : [trial, normal, bulk];

        if (_userChart) {
            _userChart.data.datasets[0].data = chartData;
            _userChart.update();
        } else {
            _userChart = new Chart($("#userchart"), {
                type: 'doughnut',
                data: {
                    datasets: [{
                        data: chartData,
                        backgroundColor: ['#fc544b', '#63ed7a', '#6777ef'],
                        borderWidth: 2,
                        hoverBorderWidth: 3
                    }],
                    labels: ['Trial', 'Normal', 'Bulk']
                },
                options: {
                    responsive: false,
                    cutoutPercentage: 65,
                    legend: { display: false },
                    tooltips: {
                        callbacks: {
                            label: function(t, d) {
                                return ' ' + d.labels[t.index] + ': ' + d.datasets[0].data[t.index];
                            }
                        }
                    },
                    animation: { animateRotate: true, duration: 600 }
                }
            });
        }

        $('#stat_spinner').hide();
        $('#stat_content').show();
    }

    function getStatChart(period) {
        period = period || 'month';
        $('#stat_spinner').show();
        $('#stat_content').hide();
        $.ajax({
            url: "<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
serverside/data/get_stat_chart.php",
            type: "GET",
            data: { period: period },
            dataType: "JSON",
            cache: false,
            success: function(data) {
                if (data.response == 1) {
                    renderStatChart(parseInt(data.trial) || 0, parseInt(data.normal) || 0, parseInt(data.bulk) || 0);
                } else {
                    $('#stat_spinner').hide();
                    $('#stat_content').show();
                    renderStatChart(0, 0, 0);
                }
            },
            error: function() {
                $('#stat_spinner').hide();
                $('#stat_content').show();
                renderStatChart(0, 0, 0);
            }
        });
    }

    $(document).on('click', '.stat-period-opt', function(e) {
        e.preventDefault();
        var val   = $(this).data('val');
        var label = $(this).text();
        $('.stat-period-label').text(label);
        getStatChart(val);
    });

    function getDashboard(){
        $.ajax({
            url: "<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
serverside/data/get_dashboard.php",
            type: "GET",
            dataType: "JSON",
            cache: false,
            success: function(data)
            {
                if(data.response == 1)
                {
                    $('.stats-reseller').text(data.reseller);
                    $('.stats-user').text(data.user);
                    $('.stats-online').text(data.online);
                    $('.stats-server').text(data.servercount);
                    $('.stats-pending-reseller').text(data.pending_reseller);
                    $('.stats-pending-user').text(data.pending_user);
                    $('.profile-username').text(data.profile_username);
                    $('.profile-upline').text(data.profile_upline);
                    $('.stats-activity').append(data.activity);
                    $('.activity_id').show();
                    $('.activity_spinner').hide();
                    $('.stats-created').text(data.domain_created);
                }
                if(data.response == 2 || data.response == 0){
                    if(!window._dashReloaded){
                        window._dashReloaded = true;
                        setTimeout(function(){ location.reload(); }, 3000);
                    } else {
                        $('.stats-reseller,.stats-user,.stats-online,.stats-server').text('-');
                        $('.activity_spinner').hide();
                    }
                }
            },
            error: function(){
                if(!window._dashReloaded){
                    window._dashReloaded = true;
                    setTimeout(function(){ location.reload(); }, 3000);
                } else {
                    $('.stats-reseller,.stats-user,.stats-online,.stats-server').text('-');
                    $('.activity_spinner').hide();
                }
            }
        });
    }

    function getNotification(){
        $.ajax({
            url: "<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
serverside/data/get_notification.php",
            type: "GET",
            dataType: "JSON",
            cache: false,
            success: function(data)
            {
                var notifications = '';
                if(data.response == 1)
                {
                    if(data.notiftotal === 0){
                        $(".notification-toggle").removeClass("beep");
                        notifications = '<a href="javascript:void(0)" class="dropdown-item dropdown-item-unread\"><div class="dropdown-item-icon bg-primary text-white"><i class="far fa-smile"></i></div><div class="dropdown-item-desc">No notifications.<div class="time text-primary">Stay safe.</div></div></a>';
                    } else {
                        $(".notification-toggle").addClass("beep");
                        notifications = data.notifica;
                    }
                    $(".profile-notifications").html(notifications);
                }
            },
            error: function(){}
        });
    }

    $(".notificationlist").on("click", ".view-notification", function() {
        var id = $(this).data("id");
        var type = $(this).data("type");
        var date = $(this).data("date");
        $.ajax({
            url: "<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
serverside/data/read_notification.php",
            data: "id="+id,
            type: "GET",
            dataType: "JSON",
            cache: false,
            success: function(data)
            {
                if(data.response == 1){
                    normal_modalize('<span class="badge badge-primary">'+type+'</span> Posted '+date, data.content);
                }
            }
        });
    });

    function getVersion(){
        $.ajax({
            url: "<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
serverside/data/get_version.php",
            type: "GET",
            dataType: "JSON",
            cache: false,
            success: function(data)
            {
                if(data.response == 1){
                    if(data.length > 0){
                        $('.fetch-update').show().addClass('show');
                        $('.fetch-status').show().addClass('show');
                        $('.panel-version').text(data.version);
                        $('.panel-update-list').append(data.content);
                    } else {
                        $('.fetch-status').show().addClass('show');
                    }
                    <?php if ($_smarty_tpl->tpl_vars['user_id_2']->value == 1 || $_smarty_tpl->tpl_vars['user_level_2']->value == 'superadmin' || $_smarty_tpl->tpl_vars['user_level_2']->value == 'developer') {?>
                    if(data.versiontitle){
                        Swal.fire({
                            title: data.versiontitle,
                            icon: data.versiontype,
                            html: data.versionmsg,
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            confirmButtonText: "Confirm",
                            customClass: { confirmButton: 'swal2-confirm btn btn-primary swal2-styled' }
                        });
                    }
                    <?php }?>
                }
            },
            error: function(){}
        });
    }

    function getLicense(){
        $.ajax({
            url: "<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
serverside/data/validate_license_new.php",
            type: "GET",
            dataType: "JSON",
            cache: false,
            success: function(res){
                var icon = "", bg = "", label = "", expDate = "N/A", daysLeft = "", daysColor = "#aaa";
                if(res && res.data){
                    var d = res.data;
                    expDate = d.expiry_date ? d.expiry_date : "N/A";
                    if(d.is_expired){
                        // EXPIRED — red clock
                        bg="#fc544b"; icon="fas fa-clock"; label="EXPIRED"; daysLeft="Expired"; daysColor="#fc544b";
                    } else if(d.status === "valid" || d.status === "active"){
                        // VALID — green certificate (any active license, regardless of days left)
                        bg="#54ca68"; icon="fas fa-certificate"; label="VALID"; daysColor="#54ca68";
                        daysLeft = d.days_remaining + " days left";
                    } else {
                        // INVALID — grey ban icon
                        bg="#28c76f"; icon="fas fa-certificate"; label="ACTIVE"; daysLeft="Unlimited"; daysColor="#b0b0b0";
                    }
                } else {
                    bg="#28c76f"; icon="fas fa-certificate"; label="ACTIVE"; daysLeft="Unlimited"; daysColor="#28c76f";
                }
                var iconHtml = '<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;width:80px;height:80px;border-radius:50%;background:'+bg+';box-shadow:0 4px 15px '+bg+'66;">'+
                    '<i class="'+icon+'" style="font-size:26px;color:#fff;"></i>'+
                    '<span style="font-size:8px;color:#fff;font-weight:700;margin-top:3px;letter-spacing:1px;">'+label+'</span>'+
                    '</div>';
                $("#lic-status-icon").html(iconHtml);
                $(".stats-expired-date").text(expDate);
                $(".stats-expired-days").html('<span style="background:'+daysColor+';color:#fff;padding:1px 6px;border-radius:10px;font-size:10px;">'+daysLeft+'</span>');
            },
            error: function(){
                $("#lic-status-icon").html('<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;width:80px;height:80px;border-radius:50%;background:#aaa;"><i class="fas fa-question-circle" style="font-size:26px;color:#fff;"></i><span style="font-size:8px;color:#fff;font-weight:700;margin-top:3px;">UNKNOWN</span></div>');
                $(".stats-expired-date").text("N/A");
            }
        });
    }

    function getD(){
        $.ajax({
            url: "<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
serverside/data/get_data.php",
            type: "GET",
            dataType: "JSON",
            cache: false,
            success: function(data)
            {
                if(data.response == 1){ getVersion(); }
            },
            error: function(){}
        });
    }

    getD();
    getDashboard();
    getNotification();
    getLicense();
    getStatChart('month');
});
<?php echo '</script'; ?>
><?php }
}
