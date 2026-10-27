<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Service;

use OCP\Http\Client\IClientService;

final class IpListDownloader
{
    public function __construct(private IClientService $clients)
    {
    }

    public function download(string $url): array
    {
        IpBlocklistSettings::url($url);
        $host = trim((string)parse_url($url, PHP_URL_HOST), '[]');
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : array_column(dns_get_record($host, DNS_A) ?: [], 'ip');
        // IPv6 DNS results use a different field.
        if (!filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = array_merge($ips, array_column(dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'));
        }
        if ($ips === []) {
            throw new \RuntimeException('dns');
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                throw new \RuntimeException('public-host-required');
            }
        }
        // Pin the verified public DNS answer for this request, preventing DNS rebinding.
        $pin = str_contains($ips[0], ':') ? '[' . $ips[0] . ']' : $ips[0];
        if (!extension_loaded('curl')) {
            throw new \RuntimeException('curl-required');
        }
        $body = tmpfile();
        if ($body === false) {
            throw new \RuntimeException('temporary-storage');
        }
        try {
            // Do not use Guzzle's streaming handler: it does not honor cURL DNS pins.
            $response = $this->clients->newClient()->get($url, [
                'timeout' => 25, 'connect_timeout' => 10, 'sink' => $body,
                'allow_redirects' => false, 'http_errors' => false, 'decode_content' => false,
                // A forwarding HTTP proxy could resolve the hostname again and bypass our DNS pin.
                'proxy' => '',
                'headers' => ['Accept' => 'text/plain', 'Accept-Encoding' => 'identity'],
                'curl' => [CURLOPT_RESOLVE => filter_var($host, FILTER_VALIDATE_IP) ? [] : [$host . ':443:' . $pin]],
                'on_headers' => static function ($response): void {
                    if ((int)$response->getHeaderLine('Content-Length') > IpNetworks::MAX_BYTES) {
                        throw new \RuntimeException('size');
                    }
                },
                'progress' => static function ($total, $received): void {
                    if ($received > IpNetworks::MAX_BYTES) {
                        throw new \RuntimeException('size');
                    }
                },
            ]);
            if ($response->getStatusCode() !== 200) {
                throw new \RuntimeException('http');
            }
            rewind($body);
            $text = stream_get_contents($body, IpNetworks::MAX_BYTES + 1);
            if ($text === false || strlen($text) > IpNetworks::MAX_BYTES) {
                throw new \RuntimeException('size');
            }
            $index = IpNetworks::parse($text);
            if (IpNetworks::count($index) === 0) {
                throw new \RuntimeException('empty');
            }
            return $index;
        } finally {
            if (is_resource($body)) {
                fclose($body);
            }
        }
    }
}
