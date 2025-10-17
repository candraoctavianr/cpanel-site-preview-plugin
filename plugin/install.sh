#!/bin/bash
set -euo pipefail

if [[ $EUID -ne 0 ]]; then
    echo "You must run this installation script as root."
    exit 1
fi

SCRIPT_DIR=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
INSTALL_DIR="/usr/local/cpanel"
THEME_DIR="$INSTALL_DIR/base/frontend/jupiter/sitepreview"

if [[ ! -d "$INSTALL_DIR" ]]; then
    echo "Installation dir not found: $INSTALL_DIR"
    exit 1
fi

for required in sitepreview.php sitepreview.live.php install.json meta.json sitepreview.svg; do
    if [[ ! -f "$SCRIPT_DIR/$required" ]]; then
        echo "Missing required file: $required"
        exit 1
    fi
done

TEMP_ARCHIVE=$(mktemp "/tmp/sitepreview-plugin.XXXXXX.tar.gz")
STAGING_DIR=$(mktemp -d "/tmp/sitepreview-staging.XXXXXX")

cleanup() {
    rm -f "$TEMP_ARCHIVE"
    rm -rf "$STAGING_DIR"
}
trap cleanup EXIT

echo "Starting SitePreview cPanel Plugin installation..."

install -d "$THEME_DIR"
install -m 0644 "$SCRIPT_DIR/sitepreview.php" "$THEME_DIR"
install -m 0644 "$SCRIPT_DIR/sitepreview.live.php" "$THEME_DIR"

cp "$SCRIPT_DIR/install.json" "$STAGING_DIR/install.json"
cp "$SCRIPT_DIR/meta.json" "$STAGING_DIR/meta.json"
cp "$SCRIPT_DIR/sitepreview.svg" "$STAGING_DIR/sitepreview.svg"

tar -czf "$TEMP_ARCHIVE" -C "$STAGING_DIR" .
/usr/local/cpanel/scripts/install_plugin --theme jupiter "$TEMP_ARCHIVE"

echo
echo "SitePreview cPanel Plugin installation complete"