# Vereinsflieger Login

Log in to Nextcloud with your Vereinsflieger credentials and map club roles to Nextcloud groups.

Independent community app. **Not an official Vereinsflieger product.**

- Link existing accounts to a stable Vereinsflieger ID, manually or through an explicitly enabled email migration.
- Optionally create accounts for new members and import their first name, last name and email.
- Update verified first and last names on linked accounts after login.
- Map received roles to selected groups while preserving local memberships and admin rights.
- Protect local emergency accounts and prevent linked SSO accounts from using local account passwords.
- Use Nextcloud sessions, “Remember me” and app passwords, with Vereinsflieger and native Nextcloud two-factor authentication.
- Configure login limits and API budgets from a German or English admin interface.

Requires Nextcloud 33–35, PHP 8.3 or later and HTTPS for Vereinsflieger login.

## IP protection and login logs

Since version 0.6.9, optional IP protection can reject login attempts from blocked addresses before contacting Vereinsflieger. It is **disabled by default**, with **Vereinsflieger only** as the default scope. Administrators can also extend protection to native Nextcloud logins, including app-password authentication.

- Download IPv4, IPv6 and CIDR blocklists from HTTPS URLs at selectable intervals of 1–24 hours or 2–7 days.
- Add manual IP/network blocks and a whitelist that takes priority over both manual and downloaded blocks.
- Test an IP address against the saved rules and lists, showing its matching network and source. View IPv4/IPv6 entry counts per list.
- Keep the last valid list when a download fails, with optional administrator emails after repeated download failures.
- Record blocked attempts in the normal Nextcloud log. Enable the optional app login log for a parallel admin view, including the matching source and network, without requiring access to Nextcloud's log-reader app.

Already active browser sessions remain active. List updates require regular Nextcloud cron execution. Behind a reverse proxy, configure Nextcloud's trusted proxies correctly so protection uses the real client IP. The whitelist does not bypass passwords or two-factor authentication.

See the [IP protection guide](docs/IP_BLOCKLISTS.md) for setup, list formats, scope and recovery, and the [app login log guide](docs/LOGIN_LOG.md) for the optional log view.

[Installation](docs/INSTALLATION.md) · [Configuration](docs/CONFIGURATION.md) · [License](LICENSE) · [Third-party notices](vereinsflieger_login/THIRD_PARTY_NOTICES.md)

[Feature requests](https://github.com/FISEChris1337/nextcloud-vereinsflieger-login/issues/new?template=feature_request.yml) · [Bug reports](https://github.com/FISEChris1337/nextcloud-vereinsflieger-login/issues/new?template=bug_report.yml)
