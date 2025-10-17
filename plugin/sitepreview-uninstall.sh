#!/bin/bash
set -euo pipefail

if [[ $EUID -ne 0 ]]; then
    echo "You must run this uninstall script as root."
    exit 1
fi

SCRIPT_DIR=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
PLUGIN_PAYLOAD_DIR="$SCRIPT_DIR/sitepreview"
INSTALL_DIR="/usr/local/cpanel"
THEME_DIR="$INSTALL_DIR/base/frontend/jupiter/sitepreview"
BIN_SCRIPT="$INSTALL_DIR/bin/sitepreview-update.sh"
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

echo "Starting SitePreview cPanel Plugin uninstallation..."

tar -czf "$TEMP_ARCHIVE" -C "$SCRIPT_DIR" sitepreview
/usr/local/cpanel/scripts/uninstall_plugin --theme jupiter "$TEMP_ARCHIVE"

rm -rf "$THEME_DIR"
rm -f "$BIN_SCRIPT"

if [[ -f "$POSTUPCP_FILE" ]]; then
    if sed --version >/dev/null 2>&1; then
        sed -i '/sitepreview-update.sh/d' "$POSTUPCP_FILE"
    else
        sed -i '' '/sitepreview-update.sh/d' "$POSTUPCP_FILE"
    fi
fi

crontab -l 2>/dev/null > "$CRON_TMP" || true
if grep -qF sitepreview-update.sh "$CRON_TMP"; then
    grep -vF sitepreview-update.sh "$CRON_TMP" | crontab -
fi

echo
echo "SitePreview cPanel Plugin uninstallation complete"