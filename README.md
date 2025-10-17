# SitePreview cPanel Plugin

## Overview
SitePreview lets cPanel users generate temporary preview links for hosted domains, making it easier to validate content before DNS changes propagate. This repository ships the UI assets and a single installer script that registers the plugin with cPanel.

## Requirements
- Root shell access on a cPanel/WHM server (tested with 110.0 build 5)
- `/usr/local/cpanel/scripts/install_plugin` available
- Outbound HTTPS access to `developers.candraoctavianr.com` so the UI can request preview links
- Standard UNIX utilities (`tar`, `mktemp`, `install`, `curl`)

## Repository Layout
- `plugin/install.sh` – Installs the plugin assets and registers them with cPanel
- `plugin/sitepreview.php` – Shared helper functions for the UI component
- `plugin/sitepreview.live.php` – cPanel frontend code served inside the Jupiter theme
- `plugin/install.json` – Plugin registration manifest
- `plugin/meta.json` – Metadata generated for the plugin package
- `plugin/sitepreview.svg` – Icon displayed in the cPanel interface

## Installation
Run the installer as `root` so it can copy files into `/usr/local/cpanel` and register the plugin:

```bash
sudo bash plugin/install.sh
```

The script will:
- Copy the PHP frontend and helper into `base/frontend/jupiter/sitepreview`
- Package `install.json`, `meta.json`, and `sitepreview.svg` into a temporary archive
- Register the plugin with `/usr/local/cpanel/scripts/install_plugin`

## Updating or Removing
To update the plugin, rerun the installer after replacing the files in this repository with the desired version. To uninstall, manually remove the installed files and run `/usr/local/cpanel/scripts/uninstall_plugin` with the same archive layout.

## Packaging for Distribution
When distributing the plugin as an archive, bundle the repository contents and instruct users to run `plugin/install.sh`. The installer creates the temporary archive required by `install_plugin`, so a pre-built `sitepreview.tar.gz` is unnecessary.

## License
Copyright © 2025 Candra Octavian R. All rights reserved. Redistribution or modification is prohibited without explicit permission.