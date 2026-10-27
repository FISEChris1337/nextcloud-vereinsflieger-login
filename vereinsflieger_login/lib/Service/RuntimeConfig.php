<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Service;

use OCP\DB\Exception;
use OCP\IDBConnection;

/** Shared authority for cron and web workers; intentionally outside the local AppConfig cache. */
final class RuntimeConfig
{
    public function __construct(private IDBConnection $db)
    {
    }

    public function get(string $key, string $default = '{}'): string
    {
        $result = $this->db->executeQuery('SELECT runtimevalue FROM *PREFIX*vf_login_runtime WHERE runtimekey = ?', [$key]);
        try {
            $value = $result->fetchOne();
            return $value === false ? $default : (string)$value;
        } finally {
            $result->closeCursor();
        }
    }

    public function set(string $key, string $value): void
    {
        $changed = $this->db->executeStatement('UPDATE *PREFIX*vf_login_runtime SET runtimevalue = ? WHERE runtimekey = ?', [$value, $key]);
        if ($changed > 0) {
            return;
        }
        try {
            $this->db->executeStatement('INSERT INTO *PREFIX*vf_login_runtime (runtimekey,runtimevalue) VALUES (?,?)', [$key, $value]);
        } catch (Exception $e) {
            if ($e->getReason() !== Exception::REASON_UNIQUE_CONSTRAINT_VIOLATION) {
                throw $e;
            }
            // Another writer inserted first, or the previous UPDATE already held the same value.
            $this->db->executeStatement('UPDATE *PREFIX*vf_login_runtime SET runtimevalue = ? WHERE runtimekey = ?', [$value, $key]);
        }
    }
}
