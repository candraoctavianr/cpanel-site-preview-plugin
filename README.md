# SitePreview cPanel Plugin

## Overview
SitePreview lets cPanel users generate temporary preview links for hosted domains, making it easier to validate content before DNS changes propagate. The scripts in this repository install the UI integration, schedule automated refreshes, and register the plugin with cPanel.

## Requirements
- Root shell access on a cPanel/WHM server (tested with 110.0 build 5)
- `/usr/local/cpanel/scripts/install_plugin` and `/usr/local/cpanel/scripts/uninstall_plugin` available
- Outbound HTTPS access to `developers.candraoctavianr.com` for update checks
- Standard UNIX utilities (`tar`, `mktemp`, `install`, `curl`)

## Repository Layout
- `plugin/sitepreview-install.sh` – Installs the plugin assets and registers them with cPanel
- `plugin/sitepreview-update.sh` – Fetches the latest release archive and re-runs the installer
- `plugin/sitepreview-uninstall.sh` – Removes the plugin assets, cron entry, and cPanel registration
- `plugin/sitepreview.php` – Shared helper functions for the UI component
- `plugin/sitepreview.live.php` – cPanel frontend code served inside the Jupiter theme
- `plugin/sitepreview/` – Metadata consumed by `install_plugin` (`install.json`, `meta.json`, `sitepreview.svg`)

## Installation
The installer must run as `root` so it can copy files into `/usr/local/cpanel` and register the plugin.

```bash
sudo bash plugin/sitepreview-install.sh
```

The script will:
- Copy the PHP frontend and helper into `base/frontend/jupiter/sitepreview`
- Install the auto-update helper in `/usr/local/cpanel/bin/sitepreview-update.sh`
- Register the plugin metadata with cPanel by packaging `plugin/sitepreview/`
- Append an entry to `/scripts/postupcp` and schedule a weekly cron job (`4:03 every Sunday`)

## Running Updates
The installer deploys `/usr/local/cpanel/bin/sitepreview-update.sh`, which downloads the latest published archive and re-runs the installer. You can trigger it manually at any time:

```bash
sudo bash /usr/local/cpanel/bin/sitepreview-update.sh
```

Automated updates happen weekly through cron and after each `/scripts/upcp` run.

## Uninstallation
To remove the plugin and clean up hooks created during installation:

```bash
sudo bash plugin/sitepreview-uninstall.sh
```

The uninstall script unregisters the plugin, removes the UI files, deletes the updater binary, and purges any cron or `postupcp` entries referencing the updater.

## Packaging for Distribution
When distributing the plugin as an archive, bundle the repository contents and instruct users to run `plugin/sitepreview-install.sh`. The installer creates the temporary archive required by `install_plugin`, so a pre-built `sitepreview.tar.gz` is no longer necessary.

## License
Copyright © 2025 Candra Octavian R. All rights reserved. Redistribution or modification is prohibited without explicit permission.