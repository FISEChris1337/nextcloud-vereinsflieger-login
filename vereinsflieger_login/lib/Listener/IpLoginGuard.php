<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Listener;

use OC\Authentication\Exceptions\PasswordLoginForbiddenException;
use OC\User\LoginException;
use OCA\VereinsfliegerLogin\Service\IpBlocklists;
use OCP\EventDispatcher\{Event, IEventListener};
use OCP\{IL10N, IRequest, IUserSession};
use OCP\User\Events\{BeforeUserLoggedInEvent, BeforeUserLoggedInWithCookieEvent, PostLoginEvent};

final class IpLoginGuard implements IEventListener
{
    public function __construct(private IpBlocklists $lists, private IRequest $request, private IUserSession $users, private IL10N $l10n, private \OCA\VereinsfliegerLogin\Service\LoginAudit $audit)
    {
    }

    public function handle(Event $event): void
    {
        if ((!$event instanceof BeforeUserLoggedInEvent && !$event instanceof BeforeUserLoggedInWithCookieEvent && !$event instanceof PostLoginEvent) || PHP_SAPI === 'cli') {
            return;
        }
        $unavailable = false;
        try {
            $decision = $this->lists->decision($this->request->getRemoteAddress());
            $blocked = $decision['blocked'] ?? false;
        } catch (\Throwable) {
            $blocked = true;
            $unavailable = true;
        }
        if (!$blocked) {
            return;
        }
        $username = $event instanceof PostLoginEvent ? $event->getUser()->getUID() : $event->getUsername();
        $channel = $event instanceof BeforeUserLoggedInWithCookieEvent ? 'remember' : 'native';
        $this->audit->record('login_blocked', 'warning', $username, $this->request->getRemoteAddress(), $unavailable ? 'ip_check_unavailable' : $decision['reason'], $channel, $decision ?? []);
        if ($event instanceof PostLoginEvent) {
            $this->users->setUser(null);
        }
        if ($this->request->getHeader('Authorization') !== '') {
            throw new PasswordLoginForbiddenException();
        }
        throw new LoginException($unavailable
            ? $this->l10n->t('IP protection is temporarily unavailable. Contact your administrator.')
            : $this->l10n->t('Login from this IP address is blocked. Contact your administrator.'));
    }
}
