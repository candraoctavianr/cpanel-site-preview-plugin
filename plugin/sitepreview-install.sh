#!/bin/bash
set -euo pipefail

if [[ $EUID -ne 0 ]]; then
    echo "You must run this installation script as root."
    exit 1
fi

SCRIPT_DIR=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
PLUGIN_PAYLOAD_DIR="$SCRIPT_DIR/sitepreview"
INSTALL_DIR="/usr/local/cpanel"
THEME_DIR="$INSTALL_DIR/base/frontend/jupiter/sitepreview"
BIN_DIR="$INSTALL_DIR/bin"
POSTUPCP_FILE="/scripts/postupcp"

if [[ ! -d "$INSTALL_DIR" ]]; then
    echo "Installation dir not found: $INSTALL_DIR"
    exit 1
fi

if [[ ! -d "$PLUGIN_PAYLOAD_DIR" ]]; then
    echo "Plugin payload not found at: $PLUGIN_PAYLOAD_DIR"
    exit 1
fi

TEMP_ARCHIVE=$(mktemp "/tmp/sitepreview-plugin.XXXXXX.tar.gz")
CRON_TMP=$(mktemp "/tmp/sitepreview-cron.XXXXXX")

cleanup() {
    rm -f "$TEMP_ARCHIVE" "$CRON_TMP"
}
trap cleanup EXIT

echo "Starting SitePreview cPanel Plugin installation..."

install -d "$THEME_DIR"
install -m 0644 "$SCRIPT_DIR/sitepreview.php" "$THEME_DIR"
install -m 0644 "$SCRIPT_DIR/sitepreview.live.php" "$THEME_DIR"
install -m 0755 "$SCRIPT_DIR/sitepreview-update.sh" "$BIN_DIR/sitepreview-update.sh"

tar -czf "$TEMP_ARCHIVE" -C "$SCRIPT_DIR" sitepreview
/usr/local/cpanel/scripts/install_plugin --theme jupiter "$TEMP_ARCHIVE"

if [[ -f "$POSTUPCP_FILE" ]]; then
    if ! grep -qF sitepreview-update.sh "$POSTUPCP_FILE"; then
        echo "bash $BIN_DIR/sitepreview-update.sh" >> "$POSTUPCP_FILE"
    fi
else
    echo "bash $BIN_DIR/sitepreview-update.sh" > "$POSTUPCP_FILE"
fi

crontab -l 2>/dev/null > "$CRON_TMP" || true
if ! grep -qF sitepreview-update.sh "$CRON_TMP"; then
    echo "4 3 * * 0 bash $BIN_DIR/sitepreview-update.sh >/dev/null 2>&1" >> "$CRON_TMP"
    crontab "$CRON_TMP"
fi

echo
echo "SitePreview cPanel Plugin installation complete"