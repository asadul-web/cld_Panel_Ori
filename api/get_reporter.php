<?php
/**
 * Serves the vpn_reporter bash script to VPS servers.
 * Download: curl -fsSL 'https://PANEL_URL/api/get_reporter.php' -o /usr/local/bin/vpn_reporter
 */
header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: inline; filename="vpn_reporter"');
// No auth required — script contains no sensitive data
?>
#!/bin/bash
# VPN Usage Reporter — Vollam Panel
# Collects OpenVPN TCP/UDP + Xray stats and reports to panel every 2 minutes
# Install cron: (crontab -l 2>/dev/null | grep -v vpn_reporter; echo '*/2 * * * * /usr/local/bin/vpn_reporter >> /var/log/vpn-reporter.log 2>&1') | crontab -

source /etc/.db-base 2>/dev/null

PANEL_URL="${PANEL_URL:-}"
API_KEY="${API_KEY:-}"

if [ -z "$PANEL_URL" ] || [ -z "$API_KEY" ]; then
    echo "[reporter] ERROR: PANEL_URL or API_KEY missing in /etc/.db-base"
    exit 1
fi

SERVER_IP=$(curl -s -4 --max-time 5 ifconfig.me 2>/dev/null || hostname -I | awk '{print $1}')

CONNECTIONS="[]"
CONN_COUNT=0

add_conn() {
    local usr="$1" proto="$2" bup="$3" bdn="$4" cip="$5" stat="${6:-connected}"
    [ -z "$usr" ] && return
    [[ "$bup" =~ ^[0-9]+$ ]] || bup=0
    [[ "$bdn" =~ ^[0-9]+$ ]] || bdn=0
    local entry
    entry=$(printf '{"username":"%s","protocol":"%s","bytes_up":%s,"bytes_down":%s,"client_ip":"%s","status":"%s"}' \
        "$usr" "$proto" "$bup" "$bdn" "${cip:-}" "$stat")
    if [ "$CONNECTIONS" = "[]" ]; then
        CONNECTIONS="[$entry]"
    else
        CONNECTIONS="${CONNECTIONS%]},$entry]"
    fi
    CONN_COUNT=$((CONN_COUNT + 1))
}

# ── OpenVPN status parser ──────────────────────────────────────────────────────
parse_ovpn() {
    local logfile="$1" proto="$2"
    [ -f "$logfile" ] || return
    local in_list=0
    while IFS=',' read -r cn real virt br bs ts; do
        [[ "$cn" == "CLIENT LIST" ]]   && { in_list=1; continue; }
        [[ "$cn" == "ROUTING TABLE" ]] && { in_list=0; continue; }
        [[ "$cn" == "GLOBAL STATS" ]]  && { in_list=0; continue; }
        [ "$in_list" -eq 0 ] && continue
        [[ "$cn" == "Common Name" ]]   && continue
        [ -z "$cn" ] && continue
        add_conn "$cn" "$proto" "${bs:-0}" "${br:-0}" "${real%%:*}" "connected"
    done < "$logfile"
}

parse_ovpn "/etc/openvpn/server/openvpn-status.log"     "openvpn_tcp"
parse_ovpn "/etc/openvpn/server/openvpn-status-udp.log" "openvpn_udp"
parse_ovpn "/etc/openvpn/openvpn-status.log"            "openvpn_tcp"

# ── Xray stats via gRPC API ────────────────────────────────────────────────────
XRAY_BIN="/usr/local/bin/xray"
if [ -x "$XRAY_BIN" ]; then
    XRAY_RAW=$("$XRAY_BIN" api statsquery --server="127.0.0.1:62789" --reset 2>/dev/null)
    if [ -n "$XRAY_RAW" ] && command -v python3 &>/dev/null; then
        while IFS='|' read -r xusr xup xdn; do
            [ -z "$xusr" ] && continue
            add_conn "$xusr" "xray_vless" "${xup:-0}" "${xdn:-0}" "" "connected"
        done < <(python3 -c "
import json, sys, collections
try:
    data = json.loads(sys.argv[1])
except Exception:
    sys.exit(0)
u = collections.defaultdict(lambda: [0,0])
for s in data.get('stat', []):
    parts = s.get('name','').split('>>>')
    if len(parts) < 4: continue
    nm, d, val = parts[1], parts[3], int(s.get('value',0) or 0)
    if d == 'uplink':   u[nm][0] += val
    elif d == 'downlink': u[nm][1] += val
for nm,(up,dn) in u.items():
    print(nm+'|'+str(up)+'|'+str(dn))
" "$XRAY_RAW" 2>/dev/null)
    fi
fi

# ── POST to panel ──────────────────────────────────────────────────────────────
PAYLOAD="{\"server_ip\":\"$SERVER_IP\",\"timestamp\":$(date +%s),\"connections\":$CONNECTIONS}"
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X POST "${PANEL_URL}/api/usage/report.php" \
    -H "Authorization: Bearer $API_KEY" \
    -H "Content-Type: application/json" \
    -d "$PAYLOAD" --max-time 15 2>/dev/null)

echo "[$(date '+%Y-%m-%d %H:%M:%S')] reporter: sent $CONN_COUNT connections → HTTP $HTTP_CODE"
