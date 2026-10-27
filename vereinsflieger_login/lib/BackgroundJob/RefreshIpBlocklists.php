<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\BackgroundJob;

use OCA\VereinsfliegerLogin\Service\IpBlocklists;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

final class RefreshIpBlocklists extends TimedJob
{
    public function __construct(ITimeFactory $time, private IpBlocklists $lists, private \OCA\VereinsfliegerLogin\Service\LoginAudit $audit)
    {
        parent::__construct($time);
        $this->setInterval(300);
    }

    protected function run($argument): void
    {
        $this->lists->refresh();
        $this->audit->prune();
    }
}
