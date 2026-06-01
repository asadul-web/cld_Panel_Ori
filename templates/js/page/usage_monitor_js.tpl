<script>
$(document).ready(function() {

    var base = '{$base_url}';
{literal}
    // ── Protocol colour map ───────────────────────────────────────────────────
    var protoColor = {
        'OPENVPN TCP':     '#28a745', 'OPENVPN UDP':     '#20c997',
        'SSH WS':          '#007bff', 'SSH SSL':         '#17a2b8',
        'SSH HTTP':        '#6610f2', 'SSH SLOWDNS':     '#6f42c1',
        'XRAY VMESS':      '#fd7e14', 'XRAY VLESS':      '#e83e8c',
        'XRAY TROJAN':     '#dc3545', 'XRAY SS':         '#ffc107',
        'OPENCONNECT WS':  '#343a40', 'OPENCONNECT SSL': '#495057',
        'HYSTERIA':        '#6f42c1', 'ALL-IN-ONE':       '#6f42c1',
        'OPENVPN':         '#28a745', 'XRAY':            '#fd7e14',
        'SSH':             '#007bff', 'OPENCONNECT':     '#17a2b8',
        'SOCKSIP':         '#343a40', 'PSIPHON':         '#20c997',
    };
    function getColor(p) { return protoColor[(p||'').toUpperCase()] || '#6c757d'; }

    // ── Parse human-readable byte string ─────────────────────────────────────
    function parseHB(str) {
        var m = String(str||'').match(/([\d.]+)\s*(B|KB|MB|GB|TB)/i);
        if (!m) return 0;
        var mul = {B:1,KB:1024,MB:1048576,GB:1073741824,TB:1099511627776};
        return parseFloat(m[1]) * (mul[m[2].toUpperCase()]||1);
    }

    function pct(val,max){ return !max ? 4 : Math.max(4,Math.min(97,Math.round(val/max*97))); }

    function timeAgo(ts) {
        if (!ts||ts==='-') return '-';
        var diff = Math.floor((Date.now()-new Date(ts))/1000);
        if (diff < 60)   return diff+'s ago';
        if (diff < 3600) return Math.floor(diff/60)+'m ago';
        return Math.floor(diff/3600)+'h ago';
    }

    // ════════════════════════════════════════════════════════════════════════
    // PROTOCOL SUMMARY CARDS
    // ════════════════════════════════════════════════════════════════════════
    function loadSummary() {
        $.get(base+'serverside/data/get_usage_data.php',{tab:'summary'},function(res){
            var html='';
            if(!res.summary||res.summary.length===0){
                html='<p class="text-muted text-center py-3">No bandwidth data yet.</p>';
            } else {
                var maxB=Math.max.apply(null,res.summary.map(function(s){return s.bytes||0;}))||1;
                html+='<div class="row">';
                $.each(res.summary,function(i,s){
                    var lc=res.live[s.protocol]||0, c=getColor(s.protocol), pw=pct(s.bytes||0,maxB);
                    html+='<div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">'
                        +'<div class="proto-card" style="border-left:4px solid '+c+'">'
                        +'<div class="d-flex justify-content-between align-items-start mb-1">'
                        +'<span style="font-size:10px;font-weight:800;color:'+c+';letter-spacing:.4px;">'+s.protocol+'</span>'
                        +(lc>0?'<span class="badge badge-success proto-badge"><span class="live-dot green" style="width:5px;height:5px;margin-right:3px;"></span>'+lc+'</span>':'')
                        +'</div>'
                        +'<div style="font-size:20px;font-weight:800;margin:4px 0;color:#2d3436;">'+s.total+'</div>'
                        +'<div style="background:#eee;border-radius:3px;height:3px;margin:5px 0;">'
                        +'<div style="width:'+pw+'%;height:100%;background:'+c+';border-radius:3px;animation:bar-in .9s cubic-bezier(.22,1,.36,1) backwards;"></div>'
                        +'</div>'
                        +'<div style="font-size:10px;color:#aaa;">'+s.users+' users</div>'
                        +'</div></div>';
                });
                html+='</div>';
            }
            $('#summary-body').html(html);
        },'json').fail(function(){ $('#summary-body').html('<p class="text-danger">Failed to load summary.</p>'); });
    }

    // ════════════════════════════════════════════════════════════════════════
    // LIVE CONNECTIONS — enhanced DataTable
    // ════════════════════════════════════════════════════════════════════════
    var dtLive=null;
    function initLiveTable(){
        if(dtLive){dtLive.ajax.reload(null,false);return;}
        dtLive=$('#table-live').DataTable({
            processing:true,
            ajax:{url:base+'serverside/data/get_usage_data.php',data:{tab:'live'},dataSrc:'data'},
            columns:[
                {title:'User',render:function(d){
                    return '<span class="usr-cell"><span class="usr-dot"></span><strong style="font-size:12px;">'+d+'</strong></span>';
                }},
                {title:'Protocol',render:function(d){
                    var c=getColor(d);
                    return '<span style="display:inline-block;padding:2px 9px;border-radius:10px;background:'+c+'18;color:'+c+';font-size:10px;font-weight:800;border:1px solid '+c+'44;">'+d+'</span>';
                }},
                {title:'Server',render:function(d){
                    return '<span style="font-size:12px;color:#555;"><i class="fas fa-server mr-1" style="color:#bbb;font-size:10px;"></i>'+d+'</span>';
                }},
                {title:'Client IP',render:function(d){return '<span class="ip-mono">'+d+'</span>';}},
                {title:'Upload',render:function(d){
                    return '<span style="color:#28a745;font-weight:700;font-size:12px;"><i class="fas fa-arrow-up data-arrow mr-1" style="font-size:9px;"></i>'+d+'</span>';
                }},
                {title:'Download',render:function(d){
                    return '<span style="color:#007bff;font-weight:700;font-size:12px;"><i class="fas fa-arrow-down data-arrow mr-1" style="font-size:9px;"></i>'+d+'</span>';
                }},
                {title:'Status',className:'text-center',render:function(d){return d;}},
                {title:'Last Seen',render:function(d){
                    return '<span class="ts-cell" title="'+d+'"><i class="fas fa-clock mr-1"></i>'+timeAgo(d)+'</span>';
                }},
            ],
            order:[[7,'desc']],pageLength:25,responsive:true,
            language:{emptyTable:'<div class="text-center py-3 text-muted"><i class="fas fa-plug fa-2x mb-2 d-block"></i>No active connections right now.</div>'},
        });
    }

    // ════════════════════════════════════════════════════════════════════════
    // BANDWIDTH — dynamic card list
    // ════════════════════════════════════════════════════════════════════════
    function loadBwCards(){
        var $c=$('#bw-cards-container');
        $c.html('<div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><div class="text-muted mt-2" style="font-size:13px;">Loading&hellip;</div></div>');
        $.ajax({
            url: base+'serverside/data/get_usage_data.php',
            data: {tab:'bandwidth'}, dataType:'json', timeout:15000,
            error: function(xhr,status){
                var msg=status==='timeout'?'Request timed out — try refreshing.':'Server error: '+xhr.status+' — '+xhr.responseText.substring(0,300);
                $c.html('<div class="alert alert-warning m-0"><strong>'+msg+'</strong></div>');
            },
            success: function(res){
            if(!res||!res.data||res.data.length===0){
                $c.html('<div class="text-center py-5 text-muted"><i class="fas fa-database fa-3x mb-3 d-block" style="opacity:.3;"></i>No bandwidth data yet.</div>');
                return;
            }
            var maxUp=0,maxDn=0;
            $.each(res.data,function(i,r){
                var u=parseHB(r[3]),d=parseHB(r[4]);
                if(u>maxUp)maxUp=u; if(d>maxDn)maxDn=d;
            });
            var html='<div class="bw-toolbar">'
                +'<div class="d-flex align-items-center" style="gap:8px;">'
                +'<input type="text" id="bw-search" class="form-control form-control-sm" style="max-width:220px;" placeholder="&#128269; Search user...">'
                +'<button class="btn btn-sm btn-outline-primary" id="btn-refresh-bw"><i class="fas fa-sync-alt"></i> Refresh</button>'
                +'</div>'
                +'<span class="text-muted" style="font-size:12px;white-space:nowrap;"><i class="fas fa-users mr-1"></i>'+res.data.length+' users</span>'
                +'</div>';
            html+='<div class="bw-user-list">';
            $.each(res.data,function(i,r){
                var username=r[0],proto=r[1],total=r[2],upload=r[3],download=r[4];
                var color=getColor(proto),initials=(username||'?').substring(0,2).toUpperCase();
                var upPct=pct(parseHB(upload),maxUp),dnPct=pct(parseHB(download),maxDn);
                html+='<div class="bw-user-row" style="--uc:'+color+';" data-user="'+(username||'').toLowerCase()+'">'
                    +'<div class="bw-avatar">'+initials+'</div>'
                    +'<div style="flex:1;min-width:0;">'
                    +'<div class="d-flex justify-content-between align-items-center mb-1" style="gap:6px;">'
                    +'<span class="bw-uname">'+username+'</span>'
                    +'<span style="display:inline-block;padding:2px 8px;border-radius:10px;background:'+color+'18;color:'+color+';font-size:10px;font-weight:800;border:1px solid '+color+'44;white-space:nowrap;">'+proto+'</span>'
                    +'</div>'
                    +'<div class="bw-row"><span class="bw-arrow" style="color:#28a745;">↑</span>'
                    +'<div class="bw-track"><div class="bw-fill up" style="width:'+upPct+'%;"></div></div>'
                    +'<span class="bw-val" style="color:#28a745;">'+upload+'</span></div>'
                    +'<div class="bw-row"><span class="bw-arrow" style="color:#007bff;">↓</span>'
                    +'<div class="bw-track"><div class="bw-fill down" style="width:'+dnPct+'%;"></div></div>'
                    +'<span class="bw-val" style="color:#007bff;">'+download+'</span></div>'
                    +'</div>'
                    +'<div style="text-align:right;padding-left:8px;flex-shrink:0;">'
                    +'<div class="bw-total-num">'+total+'</div>'
                    +'<div class="bw-total-lbl">total</div>'
                    +'</div></div>';
            });
            html+='</div>';
            $c.html(html);
            $('#bw-search').on('input',function(){
                var q=$(this).val().toLowerCase();
                $('.bw-user-row').each(function(){$(this).toggle(!q||$(this).data('user').indexOf(q)!==-1);});
            });
            $('#btn-refresh-bw').off('click').on('click',function(){loadBwCards();});
        }});
    }

    // ════════════════════════════════════════════════════════════════════════
    // SERVER CARDS — dynamic grid
    // ════════════════════════════════════════════════════════════════════════
    var protoColour={'All-in-One':'#6f42c1','OpenVPN':'#28a745','Xray':'#fd7e14','SSH':'#007bff','OpenConnect':'#17a2b8','Hysteria':'#e83e8c','SocksIP':'#343a40','Psiphon':'#20c997'};

    function loadServerCards(){
        var $c=$('#server-cards-container');
        $c.html('<div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><div class="text-muted mt-2" style="font-size:13px;">Loading servers&hellip;</div></div>');
        $.ajax({
            url: base+'serverside/data/get_usage_data.php',
            data: {tab:'server'}, dataType:'json', timeout:15000,
            error: function(xhr,status){
                var msg=status==='timeout'?'Request timed out — try refreshing.':'Server error: '+xhr.status+' — '+xhr.responseText.substring(0,300);
                $c.html('<div class="alert alert-warning m-0"><strong>'+msg+'</strong></div>');
            },
            success: function(res){
            if(!res||!res.data||res.data.length===0){
                $c.html('<div class="text-center py-5 text-muted"><i class="fas fa-server fa-3x mb-3 d-block" style="opacity:.3;"></i>No servers found. Add servers via the Servers menu.</div>');
                return;
            }
            var maxUp=0,maxDn=0;
            $.each(res.data,function(i,s){
                var u=parseHB(s[7]),d=parseHB(s[8]);
                if(u>maxUp)maxUp=u; if(d>maxDn)maxDn=d;
            });
            var html='<div class="srv-grid">';
            $.each(res.data,function(i,s){
                var flag=s[0],name=s[1],ip=s[2],proto=s[3];
                var live=parseInt(s[4])||0,users=parseInt(s[5])||0;
                var total=s[6],upload=s[7],download=s[8],status=s[9];
                var isOnline=(status==='online');
                var color=protoColour[proto]||getColor(proto.toUpperCase())||'#6c757d';
                var upPct=pct(parseHB(upload),maxUp),dnPct=pct(parseHB(download),maxDn);

                var flagHtml=flag
                    ?'<img src="https://flagcdn.com/20x15/'+flag.toLowerCase()+'.png" class="mr-2" style="border-radius:2px;border:1px solid #ddd;vertical-align:middle;" onerror="this.style.display=\'none\'">'
                    :'<i class="fas fa-globe mr-2" style="color:#bbb;"></i>';

                var protoBadge=proto
                    ?'<span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:10px;font-weight:800;background:'+color+'18;color:'+color+';border:1px solid '+color+'44;">'+proto+'</span>'
                    :'';

                var dots='';
                var showN=Math.min(live,24);
                for(var di=0;di<showN;di++){
                    dots+='<div class="srv-udot" style="animation-delay:'+(di*35)+'ms;"></div>';
                }
                if(live>24) dots+='<span style="font-size:9px;color:#aaa;align-self:center;margin-left:2px;">+'+(live-24)+'</span>';

                html+='<div class="srv-card" style="--sc:'+color+';border-top-color:'+color+';">'

                    // Head
                    +'<div class="srv-card-head">'
                    +'<div class="d-flex justify-content-between align-items-center">'
                    +'<div class="srv-name d-flex align-items-center" style="flex:1;min-width:0;">'+flagHtml+'<span title="'+name+'">'+name+'</span></div>'
                    +'<div class="srv-status ml-2">'
                    +'<div class="srv-status-dot '+(isOnline?'online':'offline')+'"></div>'
                    +'<span style="font-size:11px;font-weight:700;color:'+(isOnline?'#28a745':'#dc3545')+'">'+(isOnline?'Online':'Offline')+'</span>'
                    +'</div></div>'
                    +'<div class="d-flex justify-content-between align-items-center mt-1">'
                    +'<span class="srv-ip">'+ip+'</span>'+protoBadge
                    +'</div></div>'

                    // Body: counters + dots
                    +'<div class="srv-card-body">'
                    +'<div class="d-flex align-items-stretch mb-2" style="gap:10px;">'
                    +'<div class="srv-count-block" style="flex:1;padding:8px;border-radius:8px;background:'+color+'0e;border:1px solid '+color+'22;">'
                    +'<div class="srv-count-num">'+live+'</div>'
                    +'<div class="srv-count-lbl"><i class="fas fa-bolt mr-1" style="font-size:8px;"></i>Live Now</div>'
                    +'</div>'
                    +'<div class="srv-count-block" style="flex:1;padding:8px;border-radius:8px;background:#f4f6fb;border:1px solid #e9ecef;">'
                    +'<div style="font-size:32px;font-weight:800;line-height:1;color:#495057;">'+users+'</div>'
                    +'<div class="srv-count-lbl"><i class="fas fa-users mr-1" style="font-size:8px;"></i>Total Users</div>'
                    +'</div></div>'
                    +(live>0?'<div class="srv-user-dots">'+dots+'</div>':'')
                    +'</div>'

                    // Foot: bandwidth bars
                    +'<div class="srv-card-foot">'
                    +'<div class="bw-row"><span class="bw-arrow" style="color:#28a745;">↑</span>'
                    +'<div class="bw-track"><div class="bw-fill up" style="width:'+upPct+'%;"></div></div>'
                    +'<span class="bw-val" style="color:#28a745;">'+upload+'</span></div>'
                    +'<div class="bw-row"><span class="bw-arrow" style="color:#007bff;">↓</span>'
                    +'<div class="bw-track"><div class="bw-fill down" style="width:'+dnPct+'%;"></div></div>'
                    +'<span class="bw-val" style="color:#007bff;">'+download+'</span></div>'
                    +'<div class="d-flex justify-content-between align-items-center mt-2" style="padding-top:6px;border-top:1px solid #eee;">'
                    +'<span style="font-size:12px;color:#555;">Total: <strong style="color:'+color+';">'+total+'</strong></span>'
                    +'<span style="font-size:10px;color:#bbb;"><i class="fas fa-sync-alt mr-1"></i>live</span>'
                    +'</div></div>'

                    +'</div>';
            });
            html+='</div>';
            $c.html(html);
        }});
    }

    // ════════════════════════════════════════════════════════════════════════
    // INIT & AUTO-REFRESH
    // ════════════════════════════════════════════════════════════════════════
    loadSummary();
    initLiveTable();
    var bwLoaded=false, srvLoaded=false;
    $('a[href="#tab-bandwidth"]').on('shown.bs.tab click',function(){
        if(!bwLoaded){ bwLoaded=true; loadBwCards(); }
    });
    $('a[href="#tab-server"]').on('shown.bs.tab click',function(){
        if(!srvLoaded){ srvLoaded=true; loadServerCards(); }
    });

    $('#btn-refresh-summary').on('click',function(){
        $('#summary-body').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i></div>');
        loadSummary();
    });
    $('#btn-refresh-live').on('click',function(){ if(dtLive)dtLive.ajax.reload(null,false); });
    $('#btn-refresh-server').on('click',function(){ srvLoaded=true; loadServerCards(); });

    setInterval(function(){
        var active=$('#usageTabs .nav-link.active').attr('href');
        if(active==='#tab-live'      && dtLive) dtLive.ajax.reload(null,false);
        if(active==='#tab-server')              loadServerCards();
        if(active==='#tab-bandwidth')           loadBwCards();
    },30000);
    setInterval(function(){loadSummary();},60000);

});
{/literal}
</script>
