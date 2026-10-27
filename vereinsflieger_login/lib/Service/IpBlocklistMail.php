<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Service;

use OCP\{IGroupManager, IL10N};
use OCP\Mail\IMailer;

final class IpBlocklistMail
{
    public function __construct(private IMailer $mailer, private IGroupManager $groups, private IL10N $l10n)
    {
    }

    /** Return delivered admin UIDs, allowing partial delivery to resume without duplicates. */
    public function send(array $source, array $state): array
    {
        $sent = $state['mailRecipients'] ?? [];
        $errors = false;
        $recipients = 0;
        foreach ($this->groups->get('admin')?->getUsers() ?? [] as $user) {
            if (!$user->isEnabled() || !$user->getEMailAddress()) {
                continue;
            }
            ++$recipients;
            if (in_array($user->getUID(), $sent, true)) {
                continue;
            }
            try {
                $message = $this->mailer->createMessage();
                $message->setFrom([\OCP\Util::getDefaultEmailAddress('no-reply') => 'Nextcloud']);
                $message->setTo([$user->getEMailAddress() => $user->getDisplayName()]);
                $message->setSubject($this->l10n->t('Nextcloud IP blocklist: download repeatedly failed'));
                $message->setPlainBody($this->l10n->t('The IP blocklist %s failed to download %s times in a row. The last valid list remains active. Last success (UTC): %s. Please check the list in the Vereinsflieger Login admin settings.', [$source['url'], (string)$state['failures'], empty($state['lastSuccess']) ? '-' : gmdate('Y-m-d H:i:s', $state['lastSuccess'])]));
                if ($this->mailer->send($message) !== []) {
                    throw new \RuntimeException('mail');
                }
                $sent[] = $user->getUID();
            } catch (\Throwable) {
                $errors = true;
            }
        }
        return ['mailRecipients' => $sent, 'mailError' => $errors || $recipients === 0,
            'mailNotified' => !$errors && $recipients > 0];
    }
}
