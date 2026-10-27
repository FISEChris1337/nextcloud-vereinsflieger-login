<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Service;

use OCP\{IDBConnection};
use Psr\Log\LoggerInterface;

/** App events go to the native logger and, when enabled, to a bounded app-owned journal. */
final class LoginAudit
{
    public const MAX_ROWS = 10000;
    public const PAGE_SIZE = 25;
    public const KEY = 'login_journal';
    private bool $storageFailureReported = false;

    public function __construct(private RuntimeConfig $config, private IDBConnection $db, private LoggerInterface $logger)
    {
    }

    public function settings(): array
    {
        return array_replace(['enabled' => false, 'retentionDays' => 14], json_decode($this->config->get(self::KEY), true, 16, JSON_THROW_ON_ERROR));
    }

    public function save(bool $enabled, int $retentionDays): void
    {
        if (!in_array($retentionDays, [7, 14, 30, 90], true)) {
            throw new ValidationException('Select a log retention of 7, 14, 30 or 90 days.');
        }
        $this->config->set(self::KEY, json_encode(compact('enabled', 'retentionDays'), JSON_THROW_ON_ERROR));
        $this->record($enabled ? 'journal_enabled' : 'journal_disabled', 'info', '', '', '', 'system');
        $this->prune();
    }

    public static function text(string $text, int $limit): string
    {
        return mb_check_encoding($text, 'UTF-8') ? mb_strcut((string)preg_replace('/\p{C}/u', '', trim($text)), 0, $limit, 'UTF-8') : '[invalid UTF-8]';
    }

    /** URLs in logs must not contain feed tokens, user info, queries or fragments. */
    public static function source(string $url): string
    {
        $parts = parse_url($url);
        if (!$parts || empty($parts['host']) || ($parts['scheme'] ?? '') !== 'https') {
            return '';
        }
        return self::text('https://' . $parts['host'] . ($parts['path'] ?? ''), 512);
    }

    public function record(string $event, string $severity, string $username = '', string $ip = '', string $reason = '', string $channel = 'sso', array $match = [], string $detail = ''): void
    {
        $data = ['eventcode' => self::text($event, 48), 'severity' => in_array($severity, ['info', 'warning', 'error'], true) ? $severity : 'warning',
            'channel' => self::text($channel, 16), 'username' => self::text($username, 254),
            'ipaddress' => filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '', 'reason' => self::text($reason, 64),
            'source' => self::source((string)($match['source'] ?? '')), 'network' => self::text((string)($match['network'] ?? ''), 64),
            'detail' => self::text($detail, 128)];
        $this->logger->log($data['severity'], 'Vereinsflieger Login: {eventcode}; account="{username}"; IP={ipaddress}; reason={reason}; list={source}; network={network}; detail={detail}', ['app' => 'vereinsflieger_login'] + $data);
        $this->append($data);
    }

    /** Also used to mirror an existing native log message without logging it twice. */
    public function append(array $data): void
    {
        try {
            if (!$this->settings()['enabled']) {
                return;
            }
            // Only structured, explicitly selected fields. Never store a request or exception object.
            $columns = ['severity' => 8, 'eventcode' => 48, 'channel' => 16, 'username' => 254, 'ipaddress' => 45,
                'reason' => 64, 'source' => 512, 'network' => 64, 'detail' => 128];
            $values = [time()];
            foreach ($columns as $key => $length) {
                $values[] = $key === 'source' ? self::source((string)($data[$key] ?? '')) : self::text((string)($data[$key] ?? ''), $length);
            }
            $this->db->executeStatement('INSERT INTO *PREFIX*vf_login_events (createdat,severity,eventcode,channel,username,ipaddress,reason,source,network,detail) VALUES (?,?,?,?,?,?,?,?,?,?)', $values);
            // MAX(primary key) is an indexed lookup and works across supported databases.
            $r = $this->db->executeQuery('SELECT MAX(id) FROM *PREFIX*vf_login_events');
            $latest = (int)$r->fetchOne();
            $r->closeCursor();
            if ($latest > self::MAX_ROWS) {
                $this->db->executeStatement('DELETE FROM *PREFIX*vf_login_events WHERE id <= ?', [$latest - self::MAX_ROWS]);
            }
        } catch (\Throwable) {
            $this->reportFailure();
        }
    }

    private function reportFailure(): void
    {
        if (!$this->storageFailureReported) {
            $this->storageFailureReported = true;
            $this->logger->warning('App login journal could not be written; native logging remains active.', ['app' => 'vereinsflieger_login']);
        }
    }

    public function prune(): void
    {
        try {
            $this->db->executeStatement('DELETE FROM *PREFIX*vf_login_events WHERE createdat < ?', [time() - $this->settings()['retentionDays'] * 86400]);
        } catch (\Throwable) {
            $this->reportFailure();
        }
    }

    public function page(int $before = 0, string $search = '', string $severity = ''): array
    {
        if ($before < 0 || strlen($search) > 128 || !mb_check_encoding($search, 'UTF-8') || preg_match('/\p{C}/u', $search) || !in_array($severity, ['', 'info', 'warning', 'error'], true)) {
            throw new ValidationException('Invalid log filter.');
        }
        $sql = 'SELECT id,createdat,severity,eventcode,channel,username,ipaddress,reason,source,network,detail FROM *PREFIX*vf_login_events WHERE createdat >= ?';
        $params = [time() - $this->settings()['retentionDays'] * 86400];
        if ($before > 0) {
            $sql .= ' AND id < ?';
            $params[] = $before;
        }
        if ($severity !== '') {
            $sql .= ' AND severity = ?';
            $params[] = $severity;
        }
        if (trim($search) !== '') {
            $needle = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower(trim($search), 'UTF-8')) . '%';
            $predicates = [];
            foreach (['username', 'ipaddress', 'reason', 'source', 'network', 'eventcode'] as $column) {
                $predicates[] = "LOWER($column) LIKE ? ESCAPE '!'";
                $params[] = $needle;
            }
            $sql .= ' AND (' . implode(' OR ', $predicates) . ')';
        }
        $r = $this->db->executeQuery($sql . ' ORDER BY id DESC LIMIT ' . (self::PAGE_SIZE + 1), $params);
        try {
            $items = [];
            while (($row = $r->fetchAssociative()) !== false) {
                $row['id'] = (int)$row['id'];
                $row['createdat'] = (int)$row['createdat'];
                $items[] = $row;
            }
        } finally {
            $r->closeCursor();
        }
        $more = count($items) > self::PAGE_SIZE;
        $items = array_slice($items, 0, self::PAGE_SIZE);
        return ['items' => $items, 'hasMore' => $more, 'nextBefore' => $more ? $items[array_key_last($items)]['id'] : null];
    }
}
