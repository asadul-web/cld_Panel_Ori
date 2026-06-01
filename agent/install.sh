#!/bin/bash
###############################################################################
# VPN Panel Pro - Server Agent Installer
# Auto-detects panel domain
# No SSH2 Required - Pure API Communication
###############################################################################

set -e

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

echo -e "${GREEN}╔════════════════════════════════════════╗${NC}"
echo -e "${GREEN}║  VPN Panel Pro - Agent Installer      ║${NC}"
echo -e "${GREEN}╚════════════════════════════════════════╝${NC}"

# Parse arguments
PANEL_URL=""
API_KEY=""

while [[ $# -gt 0 ]]; do
    case $1 in
        --panel-url=*)
            PANEL_URL="${1#*=}"
            shift
            ;;
        --api-key=*)
            API_KEY="${1#*=}"
            shift
            ;;
        *)
            shift
            ;;
    esac
done

# Validate inputs
if [ -z "$PANEL_URL" ] || [ -z "$API_KEY" ]; then
    echo -e "${RED}Error: Missing required parameters${NC}"
    echo "Usage: bash install.sh --panel-url=https://YOUR-DOMAIN --api-key=srv_xxxxx"
    exit 1
fi

echo -e "${YELLOW}Panel URL: $PANEL_URL${NC}"
echo -e "${YELLOW}API Key: ${API_KEY:0:20}...${NC}"

# Detect OS
if [ -f /etc/debian_version ]; then
    OS="debian"
    PKG_MANAGER="apt-get"
elif [ -f /etc/redhat-release ]; then
    OS="centos"
    PKG_MANAGER="yum"
else
    echo -e "${RED}Unsupported OS${NC}"
    exit 1
fi

echo -e "${GREEN}✓ Detected OS: $OS${NC}"

# Install dependencies
echo -e "${YELLOW}Installing dependencies...${NC}"
$PKG_MANAGER update -y -qq
$PKG_MANAGER install -y curl jq bc cron 2>/dev/null || $PKG_MANAGER install -y curl jq bc cronie

# Create agent directory
AGENT_DIR="/opt/vpn-panel-agent"
mkdir -p $AGENT_DIR
cd $AGENT_DIR

echo -e "${GREEN}✓ Dependencies installed${NC}"

# Create agent script
echo -e "${YELLOW}Creating agent daemon...${NC}"

cat > agent.sh << 'AGENT_SCRIPT'
#!/bin/bash
###############################################################################
# VPN Panel Agent - Task Executor
###############################################################################

PANEL_URL="__PANEL_URL__"
API_KEY="__API_KEY__"
POLL_INTERVAL=10
LOG_FILE="/var/log/vpn-panel-agent.log"

log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"
}

# Check if a systemd service is active
check_service() {
    systemctl is-active "$1" 2>/dev/null | grep -q "^active$" && echo "active" || echo "inactive"
}

# Send heartbeat with service statuses
send_heartbeat() {
    local cpu=$(top -bn1 | grep "Cpu(s)" | awk '{print $2}' | cut -d'%' -f1 2>/dev/null || echo "0")
    local mem=$(free | grep Mem | awk '{printf("%.2f", $3/$2 * 100.0)}' 2>/dev/null || echo "0")
    local disk=$(df -h / | awk 'NR==2 {print $5}' | sed 's/%//' 2>/dev/null || echo "0")
    
    # Check service statuses
    local hysteria_st=$(check_service hysteria-server.service)
    local openvpn_tcp=$(check_service openvpn@server2.service)
    local openvpn_udp=$(check_service openvpn@server.service)
    local stunnel_st=$(check_service stunnel4.service)
    local squid_st=$(check_service squid.service)
    [ "$squid_st" = "inactive" ] && squid_st=$(check_service squid3.service)
    local ssh_st=$(check_service ssh.service)
    local dropbear_st=$(check_service dropbear.service)
    local xray_st=$(check_service xray.service)
    local xray_domain=$(cat /etc/xray/.domain 2>/dev/null | head -1 | tr -d '\n' || echo "")
    local xray_tls_port=$(grep xray_tls_port /root/.ports 2>/dev/null | cut -d= -f2 || echo "443")
    local xray_ntls_port=$(grep xray_ntls_port /root/.ports 2>/dev/null | cut -d= -f2 || echo "80")
    local xray_vmess_fn=$(grep '^vmess=' /root/.ports 2>/dev/null | cut -d= -f2 || echo "vmess_config")
    local xray_vless_fn=$(grep '^vless=' /root/.ports 2>/dev/null | cut -d= -f2 || echo "vless_config")
    local xray_trojan_fn=$(grep '^trojan=' /root/.ports 2>/dev/null | cut -d= -f2 || echo "trojan_config")
    local xray_ss_fn=$(grep '^ss=' /root/.ports 2>/dev/null | cut -d= -f2 || echo "ss_config")
    
    # Count online users (OpenVPN)
    local ovpn_online=0
    if [ -f /var/log/openvpn/status.log ]; then
        ovpn_online=$(grep -c "^CLIENT_LIST" /var/log/openvpn/status.log 2>/dev/null || echo "0")
    fi
    
    # System info
    local os_info=$(lsb_release -d 2>/dev/null | cut -f2 || cat /etc/os-release 2>/dev/null | grep PRETTY_NAME | cut -d'"' -f2 || echo "Unknown")
    local mem_info="$(free -m | awk 'NR==2{print $3}')MB / $(free -m | awk 'NR==2{print $2}')MB"
    local disk_info=$(df -h / | awk 'NR==2{print $3" / "$2}' 2>/dev/null || echo "Unknown")
    local uptime_info=$(uptime -p 2>/dev/null || echo "Unknown")
    local cpu_model=$(grep "model name" /proc/cpuinfo 2>/dev/null | head -1 | cut -d: -f2 | xargs || echo "Unknown")
    local bandwidth=$(vnstat --oneline 2>/dev/null | cut -d';' -f11 || echo "N/A")
    
    # Get ports from .ports file
    local hysteria_port=$(grep hysteria_port /root/.ports 2>/dev/null | cut -d= -f2 || echo "5666")
    local ssh_port=$(grep ssh_port /root/.ports 2>/dev/null | cut -d= -f2 || echo "22")
    local dropbear_port=$(grep dropbear_port /root/.ports 2>/dev/null | cut -d= -f2 || echo "0")
    
    curl -s -X POST "${PANEL_URL}/api/v1/endpoints/server.php" \
        -H "Content-Type: application/json" \
        -H "Authorization: Bearer ${API_KEY}" \
        -d "{\"action\":\"heartbeat\",\"cpu\":\"$cpu\",\"memory\":\"$mem\",\"disk\":\"$disk\",\"services\":{\"hysteria\":\"$hysteria_st\",\"openvpn_tcp\":\"$openvpn_tcp\",\"openvpn_udp\":\"$openvpn_udp\",\"stunnel\":\"$stunnel_st\",\"squid\":\"$squid_st\",\"ssh\":\"$ssh_st\",\"dropbear\":\"$dropbear_st\",\"xray\":\"$xray_st\"},\"info\":{\"os\":\"$os_info\",\"memory\":\"$mem_info\",\"disk\":\"$disk_info\",\"uptime\":\"$uptime_info\",\"cpu_model\":\"$cpu_model\",\"bandwidth\":\"$bandwidth\",\"online\":$ovpn_online,\"hysteria_port\":\"$hysteria_port\",\"ssh_port\":\"$ssh_port\",\"dropbear_port\":\"$dropbear_port\",\"xray_domain\":\"$xray_domain\",\"xray_tls_port\":\"$xray_tls_port\",\"xray_ntls_port\":\"$xray_ntls_port\",\"xray_vmess\":\"$xray_vmess_fn\",\"xray_vless\":\"$xray_vless_fn\",\"xray_trojan\":\"$xray_trojan_fn\",\"xray_ss\":\"$xray_ss_fn\"}}" \
        >/dev/null 2>&1
}

# Poll for tasks
poll_tasks() {
    local response=$(curl -s -X POST "${PANEL_URL}/api/v1/endpoints/server.php" \
        -H "Content-Type: application/json" \
        -H "Authorization: Bearer ${API_KEY}" \
        -d '{"action":"poll_tasks"}' 2>/dev/null)
    
    printf '%s\n' "$response"
}

# Execute task
execute_task() {
    local task_id=$1
    local command=$2
    
    log "Executing task #$task_id"
    
    # Execute command
    output=$(eval "$command" 2>&1)
    exit_code=$?
    
    # Report result
    local status="completed"
    if [ $exit_code -ne 0 ]; then
        status="failed"
        log "Task #$task_id failed with exit code $exit_code"
    else
        log "Task #$task_id completed successfully"
    fi
    
    curl -s -X POST "${PANEL_URL}/api/v1/endpoints/server.php" \
        -H "Content-Type: application/json" \
        -H "Authorization: Bearer ${API_KEY}" \
        -d "{\"action\":\"report_task\",\"task_id\":$task_id,\"status\":\"$status\",\"output\":\"$(echo "$output" | head -c 500)\"}" \
        >/dev/null 2>&1
}

log "Agent started - Panel: $PANEL_URL"

# Main loop
while true; do
    # Send heartbeat every 30 seconds
    if [ $((SECONDS % 30)) -eq 0 ]; then
        send_heartbeat
    fi
    
    # Poll for tasks
    tasks=$(poll_tasks)
    
    if printf '%s\n' "$tasks" | grep -q "task_id"; then
        log "Tasks received, processing..."
        # Parse and execute tasks
        printf '%s\n' "$tasks" | jq -c '.tasks[]' 2>/dev/null | while IFS= read -r task; do
            task_id=$(printf '%s\n' "$task" | jq -r '.task_id' 2>/dev/null)
            command=$(printf '%s\n' "$task" | jq -r '.command' 2>/dev/null)
            
            if [ ! -z "$task_id" ] && [ "$task_id" != "null" ]; then
                execute_task "$task_id" "$command" &
            fi
        done
    fi
    
    sleep $POLL_INTERVAL
done
AGENT_SCRIPT

# Replace placeholders
sed -i "s|__PANEL_URL__|$PANEL_URL|g" agent.sh
sed -i "s|__API_KEY__|$API_KEY|g" agent.sh
chmod +x agent.sh

echo -e "${GREEN}✓ Agent script created${NC}"

# Create systemd service
echo -e "${YELLOW}Creating systemd service...${NC}"

cat > /etc/systemd/system/vpn-panel-agent.service << 'SERVICE'
[Unit]
Description=VPN Panel Pro Agent
After=network.target

[Service]
Type=simple
User=root
WorkingDirectory=/opt/vpn-panel-agent
ExecStart=/bin/bash /opt/vpn-panel-agent/agent.sh
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
SERVICE

# Enable and start/restart service (restart applies new API key if already running)
systemctl daemon-reload
systemctl enable vpn-panel-agent
systemctl restart vpn-panel-agent

echo -e "${GREEN}✓ Service installed and started${NC}"

# Verify
sleep 2
if systemctl is-active --quiet vpn-panel-agent; then
    echo -e "${GREEN}╔════════════════════════════════════════╗${NC}"
    echo -e "${GREEN}║  ✓ Installation Successful!           ║${NC}"
    echo -e "${GREEN}╚════════════════════════════════════════╝${NC}"
    echo ""
    echo -e "${YELLOW}Agent Status:${NC}"
    systemctl status vpn-panel-agent --no-pager -l
    echo ""
    echo -e "${YELLOW}View logs:${NC} journalctl -u vpn-panel-agent -f"
    echo -e "${YELLOW}Stop agent:${NC} systemctl stop vpn-panel-agent"
    echo -e "${YELLOW}Restart agent:${NC} systemctl restart vpn-panel-agent"
else
    echo -e "${RED}✗ Service failed to start${NC}"
    journalctl -u vpn-panel-agent -n 20 --no-pager
    exit 1
fi
