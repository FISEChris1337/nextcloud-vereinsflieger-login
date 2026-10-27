<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Service;

use OCP\Lock\ILockingProvider;

final class IpBlocklistSettings
{
    public const APP = 'vereinsflieger_login';
    public const KEY = 'ip_blocklists';
    public const LOCK = 'vereinsflieger_login/ip-blocklists';
    public const DEFAULTS = ['enabled' => false, 'scope' => 'sso', 'allow' => '', 'deny' => '',
        'notifyAdmins' => false, 'mailAfterFailures' => 3, 'sources' => []];

    public function __construct(private RuntimeConfig $config, private ILockingProvider $locks)
    {
    }

    public function read(): array
    {
        return array_replace(self::DEFAULTS, json_decode($this->config->get(self::KEY), true, 64, JSON_THROW_ON_ERROR));
    }

    public static function url(string $url): string
    {
        $parts = parse_url($url);
        if (strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f]/', $url) || !$parts ||
            ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']) ||
            (isset($parts['port']) && $parts['port'] !== 443)) {
            throw new ValidationException('Use an HTTPS URL without credentials or fragments, on port 443.');
        }
        $host = trim($parts['host'], '[]');
        if (!filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new ValidationException('Invalid list hostname.');
        }
        return $url;
    }

    public function save(array $input): void
    {
        $data = self::DEFAULTS;
        foreach (['enabled', 'notifyAdmins'] as $key) {
            if (isset($input[$key]) && !is_bool($input[$key])) {
                throw new ValidationException('Invalid blocklist settings.');
            }
            $data[$key] = $input[$key] ?? false;
        }
        $data['scope'] = $input['scope'] ?? 'sso';
        if (!in_array($data['scope'], ['sso', 'all'], true)) {
            throw new ValidationException('Invalid blocklist settings.');
        }
        $threshold = filter_var($input['mailAfterFailures'] ?? 3, FILTER_VALIDATE_INT);
        if ($threshold === false || $threshold < 1 || $threshold > 100) {
            throw new ValidationException('Mail threshold must be between 1 and 100 consecutive failures.');
        }
        $data['mailAfterFailures'] = $threshold;
        foreach (['allow', 'deny'] as $key) {
            $text = $input[$key] ?? '';
            if (!is_string($text) || strlen($text) > 65536) {
                throw new ValidationException('Manual lists must contain valid IPv4, IPv6 or CIDR entries, one per line (maximum 2000 entries).');
            }
            try {
                IpNetworks::parse($text, 2000);
            } catch (\InvalidArgumentException) {
                throw new ValidationException('Manual lists must contain valid IPv4, IPv6 or CIDR entries, one per line (maximum 2000 entries).');
            }
            $data[$key] = trim($text);
        }
        $sources = $input['sources'] ?? [];
        if (!is_array($sources) || count($sources) > 10) {
            throw new ValidationException('Configure at most 10 HTTPS lists.');
        }
        $ids = [];
        foreach ($sources as $source) {
            if (!is_array($source) || !is_string($source['url'] ?? null) || !is_bool($source['enabled'] ?? true)) {
                throw new ValidationException('Invalid blocklist settings.');
            }
            $url = self::url(trim($source['url']));
            $id = hash('sha256', $url);
            $minutes = filter_var($source['intervalMinutes'] ?? 120, FILTER_VALIDATE_INT);
            $allowed = array_merge(range(60, 1440, 60), range(2880, 10080, 1440));
            if ($minutes === false || !in_array($minutes, $allowed, true) || isset($ids[$id])) {
                throw new ValidationException('Use unique URLs and select an interval from 1–24 hours or 2–7 days.');
            }
            $ids[$id] = true;
            $data['sources'][] = ['id' => $id, 'url' => $url, 'enabled' => $source['enabled'] ?? true, 'intervalMinutes' => $minutes];
        }
        $this->locked(function () use ($data): void {
            $this->config->set(self::KEY, json_encode($data, JSON_THROW_ON_ERROR));
        });
    }

    public function locked(callable $operation): mixed
    {
        $this->locks->acquireLock(self::LOCK, ILockingProvider::LOCK_EXCLUSIVE);
        try {
            return $operation();
        } finally {
            $this->locks->releaseLock(self::LOCK, ILockingProvider::LOCK_EXCLUSIVE);
        }
    }
}
