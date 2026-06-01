<?php
/**
 * Serves the vpn-reporter.sh script for a given server IP.
 * VPN server runs: curl -s "https://asalo.site/get_reporter.php?ip=SERVER_IP" > /usr/local/bin/vpn-reporter.sh
 */
require_once 'includes/api_bootstrap.php';
header('Content-Type: text/plain');

$server_ip = $_GET['ip'] ?? '';
if (empty($server_ip)) { echo "# Error: ?ip= required\n"; exit; }

$srv = $db->sql_fetchrow($db->sql_query(
    "SELECT s.server_id, s.server_ip, a.api_key
     FROM server_list s
     JOIN server_api_keys a ON s.server_id=a.server_id
     WHERE s.server_ip='" . $db->SanitizeForSQL($server_ip) . "'
     AND a.is_active=1 LIMIT 1"));

if (!$srv) { echo "# Error: server not found for IP $server_ip\n"; exit; }

$panel_url  = 'https://asalo.site';
$api_key    = $srv['api_key'];

echo <<<SCRIPT
#!/bin/bash
PANEL_URL="$panel_url"
SERVER_IP="$server_ip"
API_KEY="$api_key"
XRAY_API="127.0.0.1:62789"
LOG="/var/log/vpn-reporter.log"

# ── Get connected IPs — handles IPv6-mapped [::ffff:x.x.x.x] ─────────────────
CONNECTED_IPS=\$(ss -tnH state established 2>/dev/null | \\
  awk '(\$3 ~ /:443\$/ || \$3 ~ /:8082\$/ || \$3 ~ /:80\$/) {print \$4}' | \\
  python3 -c "
import sys,re,json
ips=set()
for line in sys.stdin:
    line=line.strip()
    m=re.search(r'\[::ffff:([0-9]+\.[0-9]+\.[0-9]+\.[0-9]+)\]',line)
    if m: ips.add(m.group(1)); continue
    m=re.match(r'^([0-9]+\.[0-9]+\.[0-9]+\.[0-9]+):[0-9]+',line)
    if m: ips.add(m.group(1))
for ip in sorted(ips): print(ip)
" 2>/dev/null)

IP_COUNT=\$(printf '%s\n' "\$CONNECTED_IPS" | grep -c '[0-9]' 2>/dev/null || echo 0)
IP_JSON=\$(printf '%s\n' "\$CONNECTED_IPS" | python3 -c "
import sys,json; ips=[l.strip() for l in sys.stdin if l.strip()]; print(json.dumps(ips))" 2>/dev/null || echo '[]')

# ── Xray per-user stats (requires email per client in inbound config) ─────────
XRAY_CONNS=\$(/usr/local/bin/xray api statsquery --server="\${XRAY_API}" -reset=true 2>/dev/null | \\
python3 -c "
import sys,json,re
try:
    d=json.load(sys.stdin)
    users={}
    for s in d.get('stat',[]):
        name=s.get('name',''); val=int(s.get('value',0) or 0)
        m=re.match(r'user>>>([^>]+)>>>traffic>>>(uplink|downlink)',name)
        if m:
            u=m.group(1)
            if u not in users: users[u]={'up':0,'down':0}
            if m.group(2)=='uplink': users[u]['up']+=val
            else: users[u]['down']+=val
    conns=[{'username':u,'protocol':'xray_vless','bytes_up':s['up'],'bytes_down':s['down'],'client_ip':'','status':'connected'}
           for u,s in users.items() if s['up']+s['down']>0]
    print(json.dumps(conns))
except: print('[]')
" 2>/dev/null || echo '[]')

# ── POST connected IPs to sync_status ─────────────────────────────────────────
SYNC_PAYLOAD='{"server_ip":"'\${SERVER_IP}'","connected_ips":'\${IP_JSON}'}'
SYNC_RESP=\$(curl -s -m 15 -X POST "\${PANEL_URL}/api/usage/sync_status.php" \\
    -H "Authorization: Bearer \${API_KEY}" \\
    -H "Content-Type: application/json" \\
    -d "\$SYNC_PAYLOAD")
echo "\$(date): IPs=\${IP_COUNT} | \${SYNC_RESP}" >> "\$LOG"

# ── POST Xray bandwidth to report.php ─────────────────────────────────────────
XRAY_COUNT=\$(echo "\$XRAY_CONNS" | python3 -c "import sys,json; print(len(json.load(sys.stdin)))" 2>/dev/null || echo 0)
if [ "\$XRAY_COUNT" -gt 0 ]; then
    BW_PAYLOAD='{"server_ip":"'\${SERVER_IP}'","connections":'\${XRAY_CONNS}'}'
    BW_RESP=\$(curl -s -m 15 -X POST "\${PANEL_URL}/api/usage/report.php" \\
        -H "Authorization: Bearer \${API_KEY}" \\
        -H "Content-Type: application/json" \\
        -d "\$BW_PAYLOAD")
    echo "\$(date): Xray BW users=\${XRAY_COUNT} | \${BW_RESP}" >> "\$LOG"
fi
SCRIPT;
