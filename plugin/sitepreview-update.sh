#!/bin/bash
set -euo pipefail

if [[ $EUID -ne 0 ]]; then
	echo "You must run this update script as root."
	exit 1
fi

WORKDIR=$(mktemp -d "/tmp/sitepreview-update.XXXXXX")
ARCHIVE="$WORKDIR/sitepreview-cpanel-plugin.tar.gz"

cleanup() {
	rm -rf "$WORKDIR"
}
trap cleanup EXIT

echo "Downloading latest SitePreview cPanel Plugin package..."
curl -fsSL -o "$ARCHIVE" "https://developers.candraoctavianr.com/plugins/sitepreview-cpanel-plugin.tar.gz"

echo "Extracting package..."
tar -xzf "$ARCHIVE" -C "$WORKDIR"

if [[ -x "$WORKDIR/sitepreview-cpanel-plugin/plugin/sitepreview-install.sh" ]]; then
	bash "$WORKDIR/sitepreview-cpanel-plugin/plugin/sitepreview-install.sh"
elif [[ -x "$WORKDIR/sitepreview-cpanel-plugin/sitepreview-install.sh" ]]; then
	bash "$WORKDIR/sitepreview-cpanel-plugin/sitepreview-install.sh"
else
	echo "Unable to locate installer inside extracted archive."
	exit 1
fi