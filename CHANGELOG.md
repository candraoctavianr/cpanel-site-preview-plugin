# Changelog

## 2.1.0 (26 December 2026)

- Improve the page layout
- Use the full width of cPanel

## 2.0.1 (26 December 2026)

- New look for the page, with your domains in a clear list and one button each.
- Links you already made stay at hand, so you do not have to make them twice.
- Plain reasons when a preview is not possible, for example when a domain sends its visitors to another website.

## 2.0.0 (26 December 2026)

- Previews are made by the public API of seakses.com.
- Free mode without an account, and Pro mode with your own API key: 7 days, 30 days or no end date, passwords, and your own preview domain.
- The API key is kept in a file only root can read. Users of the server cannot see it.
- Users can only preview domains on their own account. The server looks up the address itself.
- One script installs, updates and removes the plugin.
- `site-preview-plugin` on the server changes the mode, the domain and the updates.
- Daily check for a stable release, with a checksum and a way back when an update fails.
- New page in cPanel, with search for accounts with many domains.
- Version 1 is replaced, together with its weekly update job.
