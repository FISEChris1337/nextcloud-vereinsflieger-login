<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Service;

use OCP\Files\{IAppData, NotFoundException};
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\{ICacheFactory};
use Psr\Log\LoggerInterface;

final class IpBlocklists
{
    private const STATE = 'ip_blocklist_state';

    public function __construct(
        private IpBlocklistSettings $settings,
        private RuntimeConfig $config,
        private IAppData $appData,
        private ICacheFactory $cacheFactory,
        private IpListDownloader $downloader,
        private IpBlocklistMail $mail,
        private LoggerInterface $logger,
        private ?LoginAudit $audit = null
    ) {
    }

    private function states(): array
    {
        return json_decode($this->config->get(self::STATE), true, 64, JSON_THROW_ON_ERROR);
    }

    private function folder(): ISimpleFolder
    {
        try {
            return $this->appData->getFolder('ip-blocklists');
        } catch (NotFoundException) {
            return $this->appData->newFolder('ip-blocklists');
        }
    }

    public function status(): array
    {
        $data = $this->settings->read();
        $states = $this->states();
        $data['totals'] = ['ipv4' => 0, 'ipv6' => 0, 'entries' => 0];
        foreach ($data['sources'] as &$source) {
            $source['status'] = $states[$source['id']] ?? [];
            if (!isset($source['status']['ipv4']) && isset($source['status']['snapshot'])) {
                $index = json_decode($this->folder()->getFile($source['status']['snapshot'])->getContent(), true, 64, JSON_THROW_ON_ERROR);
                $source['status'] = array_replace($source['status'], IpNetworks::counts($index));
                unset($index);
            }
            foreach (['ipv4', 'ipv6', 'entries'] as $key) {
                $data['totals'][$key] += (int)($source['status'][$key] ?? 0);
            }
            unset($source['status']['snapshot'], $source['status']['previous'], $source['status']['mailRecipients']);
        }
        return $data;
    }

    /** Pure local lookup: no network requests or provider calls in a login path. */
    public function test(string $ip): array
    {
        $ip = inet_ntop(IpNetworks::address($ip));
        $settings = $this->settings->read();
        $states = $this->states();
        if (($net = IpNetworks::match(IpNetworks::parse($settings['allow'], 2000), $ip)) !== null) {
            return ['blocked' => false, 'reason' => 'whitelist', 'network' => $net];
        }
        if (($net = IpNetworks::match(IpNetworks::parse($settings['deny'], 2000), $ip)) !== null) {
            return ['blocked' => true, 'reason' => 'manual', 'network' => $net];
        }
        $cache = $this->cacheFactory->createLocal('vf-ip-blocklists');
        $key = hash('sha256', $ip . json_encode([$settings['sources'], array_column($states, 'snapshot')], JSON_THROW_ON_ERROR));
        $cached = $cache->get($key);
        if (is_array($cached)) {
            return $cached;
        }
        foreach ($settings['sources'] as $source) {
            $snapshot = $states[$source['id']]['snapshot'] ?? null;
            if (!$source['enabled'] || !$snapshot) {
                continue;
            }
            // A missing/corrupt stored snapshot must be visible; never silently treat it as an empty list.
            $index = json_decode($this->folder()->getFile($snapshot)->getContent(), true, 64, JSON_THROW_ON_ERROR);
            if (($net = IpNetworks::match($index, $ip)) !== null) {
                $result = ['blocked' => true, 'reason' => 'source', 'network' => $net, 'source' => $source['url']];
                $cache->set($key, $result, 300);
                return $result;
            }
            unset($index);
        }
        $result = ['blocked' => false, 'reason' => 'unlisted', 'network' => null];
        $cache->set($key, $result, 300);
        return $result;
    }

    public function blocked(string $ip, string $path = 'native'): bool
    {
        return $this->decision($ip, $path)['blocked'] ?? false;
    }

    public function decision(string $ip, string $path = 'native'): ?array
    {
        $settings = $this->settings->read();
        if (!$settings['enabled'] || ($path !== 'sso' && $settings['scope'] !== 'all')) {
            return null;
        }
        return $this->test($ip);
    }

    /** Refresh one source per lock; changing URLs cannot reuse the old URL's data. */
    public function refresh(?string $id = null, bool $force = false): void
    {
        $sources = $this->settings->read()['sources'];
        foreach ($sources as $source) {
            if ($id !== null && $id !== $source['id']) {
                continue;
            }
            $this->settings->locked(function () use ($source, $force): void {
                $settings = $this->settings->read();
                $current = array_column($settings['sources'], null, 'id')[$source['id']] ?? null;
                if (!$current || !$current['enabled']) {
                    return;
                }
                $states = $this->states();
                $state = $states[$source['id']] ?? [];
                $now = time();
                if (!$force && $now < ($state['lastAttempt'] ?? 0) + $current['intervalMinutes'] * 60) {
                    return;
                }
                $state['lastAttempt'] = $now;
                try {
                    $index = $this->downloader->download($current['url']);
                    $file = $source['id'] . '-' . bin2hex(random_bytes(12)) . '.json';
                    // Write and validate the entire new snapshot before publishing its pointer.
                    $json = json_encode($index, JSON_THROW_ON_ERROR);
                    $stored = $this->folder()->newFile($file, $json);
                    if (!hash_equals(hash('sha256', $json), hash('sha256', $stored->getContent()))) {
                        throw new \RuntimeException('storage');
                    }
                    $state = ['lastAttempt' => $now, 'lastSuccess' => $now, 'failures' => 0,
                        'entries' => IpNetworks::count($index), 'snapshot' => $file,
                        'previous' => $state['snapshot'] ?? null,
                        'error' => false, 'mailNotified' => false, 'mailError' => false, 'mailRecipients' => []];
                    $state = array_replace($state, IpNetworks::counts($index));
                    $this->audit?->record('download_success', 'info', '', '', '', 'system', ['source' => $current['url']]);
                } catch (\Throwable) {
                    $state['failures'] = min(1000000, ($state['failures'] ?? 0) + 1);
                    $state['error'] = true;
                    // Do not log HTTP exceptions or response bodies (URLs may contain access tokens).
                    $this->logger->warning('IP blocklist refresh failed; retaining last valid snapshot.', ['app' => IpBlocklistSettings::APP, 'sourceId' => $source['id']]);
                    $this->audit?->append(['eventcode' => 'download_failed', 'severity' => 'warning', 'channel' => 'system', 'source' => $current['url'], 'reason' => 'last_valid_retained']);
                }
                // Persist the failure counter before attempting mail; SMTP failure cannot lose it.
                $states[$source['id']] = $state;
                $this->config->set(self::STATE, json_encode($states, JSON_THROW_ON_ERROR));
                if ($settings['notifyAdmins'] && ($state['failures'] ?? 0) >= $settings['mailAfterFailures'] && empty($state['mailNotified'])) {
                    $state = array_replace($state, $this->mail->send($current, $state));
                    $states[$source['id']] = $state;
                    $this->config->set(self::STATE, json_encode($states, JSON_THROW_ON_ERROR));
                    if ($state['mailError']) {
                        $this->audit?->record('mail_failed', 'warning', '', '', '', 'system', ['source' => $current['url']]);
                    }
                }
            });
        }
        $this->settings->locked(function (): void {
            $states = $this->states();
            $active = array_fill_keys(array_column($this->settings->read()['sources'], 'id'), true);
            $states = array_intersect_key($states, $active);
            $this->config->set(self::STATE, json_encode($states, JSON_THROW_ON_ERROR));
            // Keep current and previous snapshots; allow ten minutes for readers of older generations.
            $live = array_filter(array_merge(array_column($states, 'snapshot'), array_column($states, 'previous')));
            foreach ($this->folder()->getDirectoryListing() as $old) {
                if (preg_match('/^[a-f0-9]{64}-[a-f0-9]{24}\.json$/D', $old->getName()) && !in_array($old->getName(), $live, true) && $old->getMTime() < time() - 600) {
                    $old->delete();
                }
            }
        });
    }
}
