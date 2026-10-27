# App login log

The **App login log** panel sits between **Roles** and **Maintenance**. It optionally stores a parallel copy of this app's events. Its admin-only view does not read Nextcloud's log files or require permission to use the Nextcloud log-reader app. Native Nextcloud logging continues at its configured level, whether parallel recording is enabled or disabled. The app cannot override provider restrictions on other apps' logs.

## Recording and display

Recording is disabled on a fresh installation. Enabling it starts collecting new events; earlier native logs are not imported. Turning it off stops new parallel records while retaining existing records until expiry. Changing this switch never changes Nextcloud's system log level. Successful logins are informational events, so a native log configured for warnings/errors may omit them while the enabled app journal retains them.

The panel includes saved retention (7, 14, 30 or 90 days; default 14), an account/IP/reason/list search, severity filters and bounded cursor pagination of 25 events. It stores at most 10000 recent events. Expired entries are hidden immediately and removed by the periodic background job; the row cap is enforced while writing. The same job runs even with no configured feeds. If journal storage fails, the native logger remains active and authentication decisions are unaffected by the journal failure.

Events include successful SSO completion, rejected SSO credentials/input and API limits, blocked login attempts, incomplete/native-session failures, feed download results and failed feed-notification delivery. Linked accounts using an impermissible native password are recorded as requiring SSO. Native IP refusals are included when all-login protection is selected. Unrelated core/third-party events are not copied.

IP refusals identify the source address, the supplied account name, the SSO/native/remembered route, manual or downloaded block, matching feed and CIDR. An unverified login name is not evidence that a real account exists or that its owner made the attempt. Whitelisting affects the IP decision only; credential/2FA checks remain in force. A grant is logged after completed SSO authentication, not merely after the password step before native 2FA.

## Data and permissions

Events use the app-owned `vf_login_events` table. The recording preference uses `vf_login_runtime`, independently of worker-local AppConfig caches. All journal endpoints retain the framework's login, administrator, completed-2FA and CSRF checks. Filters use bound parameters with literal SQL wildcard escaping, and output is rendered as text. No passwords, session/authentication tokens, request objects, response bodies or complete exception traces are copied. Feed URLs in events omit URL credentials, query parameters and fragments; only fixed error/stage codes and exception class names are retained. Do not embed access credentials in feed URL paths.

The journal uses native database APIs and private app data, not shell commands or server log permissions. A managed provider still needs to allow installing the signed app and its standard database migrations. Back up the database and application data together. Journal data includes personal identifiers such as login names and IPs; choose retention suitable for your installation.

## Development acceptance

Test native and parallel logging independently: with recording disabled, a blocked login must still appear natively and must not create a new journal row. With recording enabled, it must appear in both. Use clearly marked test accounts and temporary test feeds; restore the actual policy and remove test users afterward. A client IP must be confirmed blocked before submitting simulated credentials, so a simulated blacklist test cannot reach the real provider. Do not spoof forwarded headers as a substitute for a controlled fixture.

Verify source changes across separate CLI/cron and web processes, both scopes, whitelist precedence, IPv4/IPv6 counts, CSRF/admin checks and German/English rendering on each supported Nextcloud major version. Exercise ordinary locally rejected input without real provider calls. Disposable `TEST_...` examples may remain in a development journal when explicitly requested by the operator.
