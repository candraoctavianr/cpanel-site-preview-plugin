#!/usr/bin/env bash
# Installs, updates or removes Site Preview for cPanel.
#   ./install.sh                  asks for the mode
#   ./install.sh --free           Free mode, no questions
#   ./install.sh --key-file FILE  Pro mode, with the API key in the first line of FILE
#   ./install.sh --update         keeps the current mode, no questions (used by the updater)
#   ./install.sh --uninstall      removes everything, settings and key included
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"

CP=/usr/local/cpanel
HOME_DIR=/usr/local/site-preview-plugin
CONFIG=/etc/site-preview-plugin.conf
COMMAND=/usr/local/sbin/site-preview-plugin
CRON=/etc/cron.d/site-preview-plugin
PHP=$CP/3rdparty/bin/php
PERL=$CP/3rdparty/bin/perl
stop() { echo "Error: $*" >&2; exit 1; }

mode=ask key_file=
while [ $# -gt 0 ]; do
    case "$1" in
        --free) mode=free ;;
        --key-file) mode=key; key_file="${2:-}"; shift ;;
        --update) mode=keep ;;
        --uninstall) mode=remove ;;
        -h|--help) sed -n '2,7s/^# \{0,1\}//p' "$0"; exit 0 ;;
        *) stop "unknown option $1" ;;
    esac
    shift
done

[ "$(id -u)" = 0 ] || stop "run this as root"
[ -x "$CP/scripts/install_plugin" ] || stop "cPanel was not found on this server"
[ -d "$CP/base/frontend/jupiter" ] || stop "the Jupiter theme was not found"
[ "$mode" != key ] || [ -r "$key_file" ] || stop "cannot read the key file"
version="$(head -1 VERSION)"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

# Version 1 kept a key in a file every customer could read, and an updater that fetched it again each week.
forget_version_1() {
    rm -f "$CP/base/frontend/jupiter/sitepreview/sitepreview.php" "$CP/bin/sitepreview-update.sh"
    if crontab -l 2>/dev/null | grep -qF "$CP/bin/sitepreview-update.sh"; then
        crontab -l | { grep -vF "$CP/bin/sitepreview-update.sh" || true; } | crontab -
    fi
    if [ -f "$CP/scripts/postupcp" ] && grep -qF "$CP/bin/sitepreview-update.sh" "$CP/scripts/postupcp"; then
        sed -i "\#$CP/bin/sitepreview-update.sh#d" "$CP/scripts/postupcp"
    fi
}

remove() {
    forget_version_1
    tar -czf "$work/plugin.tar.gz" -C src/plugin install.json sitepreview.svg
    "$CP/scripts/uninstall_plugin" --theme jupiter "$work/plugin.tar.gz" > /dev/null 2>&1 || echo "cPanel had no such plugin registered"
    # cPanel can leave these two behind, and the menu would still show the icon.
    rm -f "$CP/base/frontend/jupiter/dynamicui/dynamicui_sitepreview.conf" "$CP/base/frontend/jupiter/assets/application_icons/sitepreview.svg"

    rm -f "$CRON" "$CONFIG" "$COMMAND" /var/log/site-preview-plugin.log
    rm -f "$CP/Cpanel/API/SeaksesSitePreview.pm" "$CP/bin/admin/Seakses/SitePreview" "$CP/bin/admin/Seakses/SitePreview.conf"
    rmdir "$CP/bin/admin/Seakses" 2>/dev/null || true
    rm -rf /usr/local/cpanel/base/frontend/jupiter/sitepreview
    cd /
    rm -rf /usr/local/site-preview-plugin
    echo "Site Preview was removed. Previews that were already made work until they end."
}
if [ "$mode" = remove ]; then remove; exit 0; fi

# Look at everything before touching the server.
"$PHP" -l src/jupiter/sitepreview.live.php >/dev/null || stop "the page has a syntax error"
"$PERL" -I"$CP" -c src/admin/SitePreview 2>/dev/null || stop "this cPanel version is not supported"
"$PERL" -I"$CP" -c src/api/SeaksesSitePreview.pm 2>/dev/null || stop "this cPanel version is not supported"
bash -n src/site-preview-plugin

echo "Installing Site Preview for cPanel $version"

forget_version_1

install -D -m 0644 src/api/SeaksesSitePreview.pm "$CP/Cpanel/API/SeaksesSitePreview.pm"
install -d -m 0755 "$CP/bin/admin/Seakses"
install -m 0644 src/admin/SitePreview.conf "$CP/bin/admin/Seakses/SitePreview.conf"
install -m 0700 src/admin/SitePreview "$CP/bin/admin/Seakses/SitePreview"
install -D -m 0644 src/jupiter/sitepreview.live.php "$CP/base/frontend/jupiter/sitepreview/sitepreview.live.php"
install -m 0644 src/jupiter/instrument-sans.woff2 "$CP/base/frontend/jupiter/sitepreview/instrument-sans.woff2"

tar -czf "$work/plugin.tar.gz" -C src/plugin install.json sitepreview.svg
"$CP/scripts/install_plugin" --theme jupiter "$work/plugin.tar.gz" > "$work/log" 2>&1 || { cat "$work/log" >&2; stop "cPanel did not accept the plugin"; }

# A copy stays here, to repair the files after a cPanel update and to uninstall.
if [ "$(pwd -P)" != "$HOME_DIR" ]; then
    install -d -m 0755 "$HOME_DIR"
    cp -R install.sh VERSION src "$HOME_DIR/"
fi
install -m 0755 src/site-preview-plugin "$COMMAND"

if [ ! -f "$CONFIG" ]; then
    (umask 077; printf 'mode=free\napi_key=\npreview_domain=\nauto_update=on\n' > "$CONFIG")
    [ "$mode" != keep ] || mode=free
fi
chown root:root "$CONFIG"
chmod 0600 "$CONFIG"

# Every server asks at its own time of day.
if [ ! -f "$CRON" ]; then
    printf '# Site Preview for cPanel: daily check for a stable release\nPATH=/usr/sbin:/usr/bin:/sbin:/bin\n%d %d * * * root %s update --cron >> /var/log/site-preview-plugin.log 2>&1\n' \
        "$((RANDOM % 60))" "$((RANDOM % 24))" "$COMMAND" > "$CRON"
    chmod 0644 "$CRON"
fi

case "$mode" in
    free) "$COMMAND" mode free ;;
    key) "$COMMAND" mode pro --key-file "$key_file" || { echo "The plugin is installed in $("$COMMAND" status | sed -n 's/^Mode *//p') mode. Try the key again with: site-preview-plugin mode pro"; exit 1; } ;;
    ask) "$COMMAND" mode ;;
esac

echo
"$COMMAND" status
echo
echo "Done. Your users find Site Preview under Domains in cPanel."
echo "Change the mode at any time with: site-preview-plugin mode"
echo "Remove it with: site-preview-plugin uninstall"
