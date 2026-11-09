# Changelog

## Unreleased

Add a configurable default time zone for new SSO accounts and fill missing time zones for existing linked accounts after their next completed login.

Describe optional IP protection, HTTPS blocklists, whitelisting and the parallel app login log in the German and English App Store descriptions.

## 0.6.9

- Add optional IP-based protection for Vereinsflieger or all native Nextcloud logins, with priority whitelisting, manual IPv4/IPv6/CIDR blocks, scheduled HTTPS feeds, last-valid snapshots, source-aware IP testing and a command-line recovery switch. Protection is disabled by default, with Vereinsflieger-only scope selected.
- Show IPv4/IPv6 entry counts per feed and in total, offer preset refresh intervals and optionally notify administrators after consecutive download failures. Include an IPv64 recommendation with its component lists and source overview.
- Add an optional app-owned login journal between Roles and Maintenance while retaining native logging, with source/CIDR evidence for refusals, search, severity filters and configurable bounded retention.
- Share runtime policy and snapshot generations through the database so cron and web workers immediately use updated lists and whitelist settings.
- Add a collapsible, locally bundled What’s new / Changelog section in Maintenance, with German and English highlights for the current and recent versions.
- Clarify group mapping warnings and distinguish an empty warning list from a search without matching accounts in German and English.

## 0.6.8

- Display the club's received role catalog once per exact role name, with role search and bounded pagination. Replace the per-account role snapshot panel.
- Link directly to the source repository and local login, and display the configured Nextcloud remember-cookie lifetime with a documentation link.
- Improve German and English App Store descriptions and include login, role mapping and account migration screenshots.
- Link App Store feedback to the bug-report and feature-request forms, and provide direct administration documentation.

## 0.6.7

Fix unresolved placeholders in admin pagination, login-pause countdowns, mapping warnings and configuration-check results. Use native Nextcloud JavaScript translation parameters for German and English.

## 0.6.6

Paginate saved identities, confirmed role snapshots, group synchronization warnings and active login pauses in the admin interface. Add account/IP search, bounded scrolling panels and local date formatting. Preserve complete account links and the latest role snapshot per account.

## 0.6.5 — Initial release

Initial community integration for Vereinsflieger sign-in, stable account linking, optional migration and member provisioning, role-to-group mapping, native Nextcloud sessions and two-factor authentication, configurable API protection, and German/English administration.
