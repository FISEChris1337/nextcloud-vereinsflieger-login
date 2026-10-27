<?php
/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);
\OCP\Util::addScript('vereinsflieger_login', 'journal');
?>
<section class="vf-card" id="vf-journal">
    <h3><?php p($l->t('App login log')); ?></h3>
    <p><?php p($l->t('Optionally keep a parallel log of this app’s events. Native Nextcloud logging remains active at its configured log level. No access to the Nextcloud log viewer is required.')); ?></p>
    <label class="vf-check"><input type="checkbox" id="vf-journal-enabled"><?php p($l->t('Also record app events here from now on')); ?></label>
    <label><?php p($l->t('Log retention')); ?><select id="vf-journal-retention"><?php foreach ([7, 14, 30, 90] as $days) { ?><option value="<?php p($days); ?>"><?php p($l->t('%s days', [$days])); ?></option><?php } ?></select></label>
    <p class="vf-hint"><?php p($l->t('Stores at most 10000 events. Includes usernames, IP addresses, reasons and matching lists/networks, without passwords or tokens. Existing events remain visible when recording is switched off and expire after the selected retention. Earlier Nextcloud logs are not imported.')); ?></p>
    <button type="button" id="vf-journal-save"><?php p($l->t('Save app log settings')); ?></button>
    <div class="vf-list-toolbar">
        <input id="vf-journal-search" maxlength="128" placeholder="<?php p($l->t('Search account, IP, reason or list')); ?>" aria-label="<?php p($l->t('Search app log')); ?>">
        <select id="vf-journal-severity" aria-label="<?php p($l->t('Log level')); ?>"><option value=""><?php p($l->t('All levels')); ?></option><option value="info"><?php p($l->t('Information')); ?></option><option value="warning"><?php p($l->t('Warning')); ?></option><option value="error"><?php p($l->t('Error')); ?></option></select>
        <button type="button" id="vf-journal-refresh"><?php p($l->t('Refresh log')); ?></button>
    </div>
    <div id="vf-journal-items" class="vf-list-viewport" tabindex="0" aria-label="<?php p($l->t('App login log')); ?>"></div>
    <div class="vf-list-navigation"><button type="button" id="vf-journal-prev"><?php p($l->t('Previous')); ?></button><span id="vf-journal-page"></span><button type="button" id="vf-journal-next"><?php p($l->t('Next')); ?></button></div>
    <p id="vf-journal-message" role="status" aria-live="polite"></p>
</section>
