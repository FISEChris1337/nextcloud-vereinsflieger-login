# IP blocklists

Configure **IP protection for Nextcloud logins** in the Vereinsflieger Login admin page. This feature is independent of the Vereinsflieger AppKey and is disabled by default, with **Vereinsflieger only** as the default scope. Save its settings separately from the existing SSO settings.

The whitelist is checked first and overrides both manual and downloaded blocks. Enter one IPv4, IPv6 or CIDR network per line; `#` starts a comment. Both manual lists accept up to 2000 entries. A whitelist entry grants no account privileges and never bypasses password checks or two-factor authentication.

The IP test uses the saved whitelist, manual rules and downloaded snapshots even while protection is disabled. Enter an individual address: it also matches a containing network, and the result identifies the matching CIDR and source. It reports the first matching source, rather than enumerating every overlapping list.

Each list displays IPv4, IPv6 and total entry counts. One address or CIDR network is one entry; these are not counts of all addresses covered by a subnet. Aggregate figures add all configured downloaded lists, including disabled lists with retained snapshots; an entry repeated across lists contributes once per list.

## Scope

- **Vereinsflieger only:** rejects SSO submissions before contacting the provider and checks again when completing a pending SSO login.
- **All Nextcloud logins:** also guards native pre-login, remembered-login and post-login events, including app-password authentication on WebDAV/API. An app-password client may authenticate on each request and therefore lose access immediately from a blocked address. Already active browser sessions are not terminated. Public shares and unrelated page requests are not an IP firewall. Independent authentication providers which bypass native events require separate compatibility checks.

Use Nextcloud's `trusted_proxies` configuration correctly. Addresses come exclusively from `IRequest::getRemoteAddress()`; this app does not parse or trust arbitrary forwarded headers. A network block affects every address in that subnet and every account using those addresses, including administrators. Existing local-account and SSO account restrictions remain in effect. CLI administration remains available.

## HTTPS sources and scheduling

Configure up to ten distinct HTTPS URLs, each with an enabled switch and a preset interval of 1–24 hours or 2–7 days. The stored value remains minutes, but arbitrary values are not accepted by the save endpoint. Downloads run independently of the login-protection switch, so sources can be checked before activation. Background cron must run regularly; the application checks due lists every five minutes. An interval is a minimum between attempts, not an exact wall-clock guarantee. The manual download button uses the saved URL. Saving validates the URL; the complete feed format is validated during download, with no request on each keystroke.

A complete, nonempty, valid download replaces the old snapshot only after the new snapshot has been stored and verified. Download failures, malformed/empty content and storage failures preserve the last valid snapshot and increase that source's consecutive-failure counter. Other lists remain independent. The admin page shows entries, last attempt, last success, consecutive failures and notification delivery state. Disabled or removed sources do not participate in matching. Replacing a URL cannot inherit the previous URL's contents. Current and previous snapshots are retained; unreferenced generations expire after ten minutes, including snapshots of removed sources.

No list download happens during login. Snapshots live in Nextcloud's private application data. Source settings and snapshot metadata use the app-owned `vf_login_runtime` database table, read freshly by web and cron workers. They deliberately bypass Nextcloud's local AppConfig cache so a background update cannot leave web workers using an old snapshot or whitelist. A migration imports the previous development candidate's own settings once. Lookups use a binary prefix index and an optional local result cache. They never enumerate all addresses of a subnet. Cache keys include source generations; whitelist and manual entries are evaluated before any cached download result. Missing/corrupt snapshots fail closed for protected login attempts; an administrator's existing browser session can still repair the configuration.

Blocked attempts are recorded in the normal Nextcloud logger with account input, IP, reason, matching source and network. The optional [app login log](LOGIN_LOG.md) provides a parallel admin view without needing access to Nextcloud's log-reader app.

## Download security

URLs require HTTPS on port 443, without embedded credentials, fragments or control characters. TLS certificate checking uses Nextcloud's native HTTP client and trusted certificate bundle. Redirects are rejected, including redirects to HTTPS. Every resolved IPv4/IPv6 destination must be globally routable. Local, private, link-local, reserved and CGNAT targets are rejected before making a request.

The chosen public DNS answer is pinned with cURL for the actual transfer. The Guzzle streaming handler and forwarding HTTP proxies are disabled for these downloads because they could bypass that pin. Thus servers requiring an outbound HTTP proxy cannot fetch these lists directly. DNS errors or altered DNS answers do not disable certificate validation. cURL is required. Requests have a 10-second connection timeout and a 25-second total timeout. Responses are bounded to 8 MiB and 200000 input entries; compressed payloads are not decompressed. Only HTTP 200 with valid IP/CIDR text is accepted. HTML, executable statements and control characters are rejected. Content is never executed or passed to a shell. Comments are ignored as data. Untrusted admin-page values use escaped templates or DOM text/value assignments.

A compromised publisher can still publish syntactically valid but inappropriate IP ranges: validation cannot establish whether a listed network is actually malicious. A trusted whitelist and testing before activation address accidental lockouts. A successful empty feed is deliberately treated as a failure; disable/remove the source to stop using its old entries.

## Optional admin mail

Mail is off by default. The threshold defaults to **three consecutive failed attempts per source** and is configurable from 1–100. A successful download resets the episode. Each enabled admin account with an email address is notified once per episode; partial delivery retains delivered UIDs so only outstanding recipients are retried. SMTP failure is shown separately and retried after the next failed download. Missing admin email addresses or unavailable mail transport cannot erase download counters or stored snapshots. No message is sent per blocked login.

## Recovery

An existing browser admin session can disable protection or whitelist the management address. For command-line recovery, run as the web-server account from the Nextcloud directory:

```sh
php occ vereinsflieger:ip-protection:disable
```

This preserves downloaded source settings, whitelist, manual blocks and unrelated SSO settings. Back up the database and application data together. Disabling/uninstalling this app also removes its enforcement; the feature is not a replacement for a reverse-proxy firewall or Nextcloud's own brute-force protection.

Production deployment and release signing are separate steps.
