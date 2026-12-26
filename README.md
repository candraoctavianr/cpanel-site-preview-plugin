# Site Preview for cPanel

Your hosting customers see a website on your server before its domain points there. They open **Site Preview** in cPanel, choose a domain and get a link that works for anyone, without a DNS change or an edit of the hosts file.

The links are made and served by [seakses.com](https://seakses.com/site-preview).

## Free and Pro

| | Free | Pro |
| --- | --- | --- |
| Account needed | No | seakses.com Pro or Team / Agency |
| Links work for | 24 hours | 24 hours, 7 days, 30 days or no end date |
| Password on a link | No | Yes |
| Your own preview domain | No | With Team / Agency |
| New links | 5 a minute, 30 an hour for the whole server | 20 a minute, 150 an hour, more with Team / Agency |

The plugin itself is free and open source in both modes. Plans are on [seakses.com/pricing](https://seakses.com/pricing).

## What you need

- cPanel & WHM with the Jupiter theme. Tested on version 140 with AlmaLinux 10
- Root access over SSH
- Outgoing HTTPS to `seakses.com`, and to `github.com` for updates
- Websites that answer on a public address of this server, on port 80 or 443

## Install

```bash
curl -fsSL https://github.com/candraoctavianr/cpanel-site-preview-plugin/releases/latest/download/cpanel-site-preview-plugin.tar.gz | tar -xz
cd cpanel-site-preview-plugin
bash install.sh
```

The installer asks for Free or Pro. For Pro it asks for an API key, which you make in your [seakses account](https://seakses.com/account). Leave the key empty to stay on Free.

Without questions:

```bash
bash install.sh --free
bash install.sh --key-file /root/seakses.key
```

Site Preview then stands under **Domains** in cPanel. To offer it in some packages only, use the feature "Site Preview" in WHM, Feature Manager.

## Change the mode later

On the server, as root:

```bash
site-preview-plugin status
site-preview-plugin mode               # choose Free or Pro
site-preview-plugin mode free
site-preview-plugin mode pro           # asks for the key
site-preview-plugin domain preview.yourbrand.com
site-preview-plugin domain default
```

Your own domain must be verified in your seakses account first.

## Updates

Once a day the server looks for a new stable release here. Pre-releases are left out. The download is compared with its checksum, and when an update fails the version before it is put back. Your mode and key stay.

```bash
site-preview-plugin update --check     # only look
site-preview-plugin update             # update now
site-preview-plugin auto-update off    # update by hand from now on
```

The log is `/var/log/site-preview-plugin.log`.

An update runs as root, as every cPanel plugin does. Switch automatic updates off if you want to read each release first.

## Remove

```bash
site-preview-plugin uninstall
```

or `bash install.sh --uninstall` from the package. This removes the page, the settings and the stored key. Links that were already made work until they end.

## Where things are

| Path | What |
| --- | --- |
| `/usr/local/cpanel/base/frontend/jupiter/sitepreview/` | The page in cPanel |
| `/usr/local/cpanel/Cpanel/API/SeaksesSitePreview.pm` | UAPI functions, run as the user |
| `/usr/local/cpanel/bin/admin/Seakses/` | The part that runs as root and reads the key |
| `/etc/site-preview-plugin.conf` | Mode, key and settings, for root only |
| `/etc/cron.d/site-preview-plugin` | The daily check |
| `/usr/local/site-preview-plugin/` | A copy for repairs after a cPanel update |

## What is sent

For each preview, seakses.com gets the domain, the server address, the chosen lifetime and the password if there is one. With Pro, also your API key. Nothing is sent before someone makes a preview.

## Problems

- **"Many previews were made on this server just now"**: the limit in the table above is reached. It is counted for the whole server.
- **"seakses.com did not answer"**: check outgoing HTTPS with `curl -I https://seakses.com`.
- **The preview shows another website**: the server has no website for that domain on its public address yet.
- **Site Preview is missing in cPanel**: turn the feature on in WHM, Feature Manager, or run `site-preview-plugin update`, which also puts missing files back.

Found something else? [Open an issue](https://github.com/candraoctavianr/cpanel-site-preview-plugin/issues). Never post your API key. Report a security problem privately at [seakses.com/contact](https://seakses.com/contact).

## License

[Apache License 2.0](LICENSE). The font Instrument Sans has its own license, the [SIL Open Font License](licenses/InstrumentSans-OFL.txt). cPanel and WHM are trademarks of WebPros International. This plugin is not made or endorsed by them.
