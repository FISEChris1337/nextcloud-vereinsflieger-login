<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Service;

/** Canonical binary-prefix index. Matching never enumerates addresses in a subnet. */
final class IpNetworks
{
    public const MAX_BYTES = 8388608;
    public const MAX_ENTRIES = 200000;

    public static function address(string $ip): string
    {
        $binary = @inet_pton($ip);
        if ($binary === false) {
            throw new \InvalidArgumentException('Invalid IP address');
        }
        // Reverse proxies can report IPv4-mapped IPv6 addresses.
        if (strlen($binary) === 16 && substr($binary, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            $binary = substr($binary, 12);
        }
        return $binary;
    }

    private static function mask(string $binary, int $bits): string
    {
        $bytes = intdiv($bits, 8);
        $tail = $bits % 8;
        return substr($binary, 0, $bytes)
            . ($tail ? chr(ord($binary[$bytes]) & (255 << (8 - $tail))) : '')
            . str_repeat("\0", strlen($binary) - $bytes - ($tail ? 1 : 0));
    }

    public static function parse(string $text, int $limit = self::MAX_ENTRIES): array
    {
        if (strlen($text) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('List is too large');
        }
        if (preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $text)) {
            throw new \InvalidArgumentException('Control characters in list');
        }
        $index = [];
        $count = 0;
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $text)) as $line) {
            $line = trim(explode('#', $line, 2)[0]);
            if ($line === '') {
                continue;
            }
            if (++$count > $limit || strlen($line) > 80) {
                throw new \InvalidArgumentException('Too many entries or an invalid entry');
            }
            $parts = explode('/', $line);
            $raw = @inet_pton($parts[0]);
            if ($raw === false || count($parts) > 2 || (isset($parts[1]) && !preg_match('/^(0|[1-9][0-9]{0,2})$/D', $parts[1]))) {
                throw new \InvalidArgumentException('Invalid IP or CIDR');
            }
            $bits = isset($parts[1]) ? (int)$parts[1] : strlen($raw) * 8;
            if ($bits > strlen($raw) * 8) {
                throw new \InvalidArgumentException('Invalid prefix length');
            }
            // Normalize mapped networks only when their prefix describes IPv4.
            $binary = self::address($parts[0]);
            if (strlen($binary) !== strlen($raw)) {
                if ($bits < 96) {
                    throw new \InvalidArgumentException('Ambiguous mapped IPv6 network');
                }
                $bits -= 96;
            }
            $network = self::mask($binary, $bits);
            $index[strlen($binary)][$bits][bin2hex($network)] = inet_ntop($network) . '/' . $bits;
        }
        return $index;
    }

    public static function match(array $index, string $ip): ?string
    {
        $binary = self::address($ip);
        foreach ($index[strlen($binary)] ?? [] as $bits => $networks) {
            $found = $networks[bin2hex(self::mask($binary, (int)$bits))] ?? null;
            if ($found !== null) {
                return $found;
            }
        }
        return null;
    }

    public static function counts(array $index): array
    {
        return ['ipv4' => self::count([4 => $index[4] ?? []]), 'ipv6' => self::count([16 => $index[16] ?? []])];
    }

    public static function count(array $index): int
    {
        $count = 0;
        foreach ($index as $family) {
            foreach ($family as $networks) {
                $count += count($networks);
            }
        }
        return $count;
    }
}
