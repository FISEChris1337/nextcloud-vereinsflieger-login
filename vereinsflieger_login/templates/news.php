<?php
/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);
?>
<details class="vf-news" id="vf-news">
    <summary><span><?php p($l->t('What’s new / Changelog')); ?></span><span class="vf-news-caption"><?php p($l->t('Changes included in this app version')); ?></span></summary>
    <div class="vf-news-content">
        <article class="vf-news-release" aria-labelledby="vf-news-0610">
            <h4 id="vf-news-0610">0.6.10-dev.2</h4>
            <ul><li><strong><?php p($l->t('New')); ?></strong> <?php p($l->t('Configurable default time zone for new SSO accounts and existing accounts without a personal time zone.')); ?></li></ul>
        </article>
        <article class="vf-news-release" aria-labelledby="vf-news-069">
            <h4 id="vf-news-069">0.6.9</h4>
            <ul>
                <li><strong><?php p($l->t('New')); ?></strong> <?php p($l->t('IP protection for Vereinsflieger or all native Nextcloud logins: HTTPS blocklists, manual IPs and networks, priority whitelist and source-aware IP testing. Disabled by default.')); ?></li>
                <li><strong><?php p($l->t('New')); ?></strong> <?php p($l->t('Optional app login log with search, severity filters and configurable retention. Native Nextcloud logging continues in parallel.')); ?></li>
                <li><strong><?php p($l->t('Improved')); ?></strong> <?php p($l->t('IPv4 and IPv6 entry counts per list and in total, preset refresh intervals and clearer group mapping warnings.')); ?></li>
                <li><strong><?php p($l->t('Fixed')); ?></strong> <?php p($l->t('Blocklist updates are shared immediately between background jobs and web requests.')); ?></li>
            </ul>
        </article>
        <article class="vf-news-release" aria-labelledby="vf-news-068">
            <h4 id="vf-news-068">0.6.8</h4>
            <ul>
                <li><strong><?php p($l->t('Improved')); ?></strong> <?php p($l->t('Received club roles appear once per role name, with search and pagination.')); ?></li>
                <li><strong><?php p($l->t('New')); ?></strong> <?php p($l->t('Direct links to local login and source code, plus the server’s Remember me cookie lifetime.')); ?></li>
            </ul>
        </article>
        <article class="vf-news-release" aria-labelledby="vf-news-067">
            <h4 id="vf-news-067">0.6.7</h4>
            <ul><li><strong><?php p($l->t('Fixed')); ?></strong> <?php p($l->t('German and English labels correctly display page numbers, login pauses and configuration check results.')); ?></li></ul>
        </article>
    </div>
</details>
