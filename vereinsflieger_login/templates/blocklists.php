<?php
/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);
\OCP\Util::addScript('vereinsflieger_login', 'blocklists');
\OCP\Util::addStyle('vereinsflieger_login', 'blocklists');
?>
<section class="vf-card" id="vf-ip-protection">
    <h3><?php p($l->t('IP protection for Nextcloud logins')); ?></h3>
    <p><?php p($l->t('Block login attempts from listed IP addresses and networks. Whitelist entries always take precedence. Existing browser sessions remain active.')); ?></p>
    <form id="vf-ip-form">
        <label class="vf-check"><input type="checkbox" name="ipEnabled"><?php p($l->t('Enable IP login protection')); ?></label>
        <label><?php p($l->t('Protection scope')); ?><select name="ipScope"><option value="sso"><?php p($l->t('Vereinsflieger login only')); ?></option><option value="all"><?php p($l->t('All Nextcloud logins (including app passwords)')); ?></option></select></label>
        <p class="vf-hint"><?php p($l->t('All logins covers native password authentication, app-password authentication and remembered logins. Public links and already active browser sessions are not blocked. Independent third-party authentication must be checked separately.')); ?></p>
        <label><?php p($l->t('Whitelist — always allow these IPs and networks')); ?><textarea name="ipAllow" rows="5" maxlength="65536" spellcheck="false" placeholder="192.0.2.10&#10;2001:db8:1234::/48"></textarea></label>
        <label><?php p($l->t('Manual blocklist')); ?><textarea name="ipDeny" rows="5" maxlength="65536" spellcheck="false" placeholder="198.51.100.23&#10;203.0.113.0/24"></textarea></label>
        <p class="vf-hint"><?php p($l->t('One IPv4, IPv6 or CIDR network per line. Comments start with #. Whitelisting overrides manual and downloaded blocks, but does not bypass passwords or two-factor authentication.')); ?></p>
        <h4><?php p($l->t('Downloaded HTTPS blocklists')); ?></h4>
        <p class="vf-ip-recommendation" id="vf-ip-recommendation">
            <strong><?php p($l->t('Recommended blocklist')); ?> · IPv64</strong>
            <a href="https://ipv64.net/blocklists/ipv64_blocklist_all.txt" target="_blank" rel="noopener noreferrer">https://ipv64.net/blocklists/ipv64_blocklist_all.txt</a>
            <span><?php p($l->t('According to IPv64, includes Spamhaus DROP, FireHOL Level 1, DShield, Blocklist.de, Tor exit nodes and other Tor nodes.')); ?></span>
            <a href="https://ipv64.net/v64_blocklists" target="_blank" rel="noopener noreferrer"><?php p($l->t('Source overview at IPv64')); ?></a>
        </p>
        <p id="vf-ip-totals" class="vf-ip-totals"></p>
        <p class="vf-hint"><?php p($l->t('IPv4 and IPv6 counts refer to entries: each IP or CIDR network counts once per list. Totals add all configured lists; entries repeated in different lists count again.')); ?></p>
        <p class="vf-hint"><?php p($l->t('Each list has its own interval. Downloads run through Nextcloud background jobs; configure cron for reliable updates. Failed or invalid downloads never replace the last valid list. Downloads continue while login protection is disabled.')); ?></p>
        <div id="vf-ip-sources"></div>
        <button type="button" id="vf-ip-add"><?php p($l->t('Add HTTPS list')); ?></button>
        <label class="vf-check"><input type="checkbox" name="ipNotify"><?php p($l->t('Email administrators after repeated download failures')); ?></label>
        <label><?php p($l->t('Consecutive failures per list before email')); ?><input type="number" name="ipThreshold" min="1" max="100" value="3" required></label>
        <p class="vf-hint"><?php p($l->t('Default: 3. One notification per administrator and failure episode, reset after a successful download. Requires working Nextcloud email and email addresses on administrator accounts. Failed mail delivery is shown and retried at the next download.')); ?></p>
        <button type="submit" class="primary"><?php p($l->t('Save IP protection')); ?></button>
    </form>
    <hr>
    <h4><?php p($l->t('Test an IP address')); ?></h4>
    <p class="vf-hint"><?php p($l->t('Tests saved settings and downloaded snapshots, even when protection is disabled. A single IP also matches a containing CIDR network. Save edits first.')); ?></p>
    <form id="vf-ip-test-form" class="vf-list-toolbar"><input name="ip" required maxlength="45" aria-label="<?php p($l->t('IP address')); ?>" placeholder="203.159.90.184"><button type="submit"><?php p($l->t('Check IP')); ?></button></form>
    <p id="vf-ip-test-result" role="status" aria-live="polite"></p>
    <p id="vf-ip-message" role="status" aria-live="polite"><?php p($l->t('Loading IP protection settings…')); ?></p>
</section>
