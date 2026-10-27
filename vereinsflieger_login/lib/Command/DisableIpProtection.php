<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Command;

use OCA\VereinsfliegerLogin\Service\IpBlocklistSettings;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class DisableIpProtection extends Command
{
    public function __construct(private IpBlocklistSettings $settings)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('vereinsflieger:ip-protection:disable')
            ->setDescription('Disable IP login protection, preserving sources and manual lists.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $settings = $this->settings->read();
        $settings['enabled'] = false;
        $this->settings->save($settings);
        $output->writeln('IP login protection disabled. Sources, manual lists and other login settings are preserved.');
        return self::SUCCESS;
    }
}
