<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\IDBConnection;
use OCP\Migration\{IOutput, SimpleMigrationStep};

final class Version000601Date20261027000000 extends SimpleMigrationStep
{
    public function __construct(private IDBConnection $db)
    {
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        $schema = $schemaClosure();
        if (!$schema->hasTable('vf_login_runtime')) {
            $table = $schema->createTable('vf_login_runtime');
            $table->addColumn('runtimekey', 'string', ['notnull' => true, 'length' => 64]);
            $table->addColumn('runtimevalue', 'text', ['notnull' => true, 'length' => 16777215]);
            $table->setPrimaryKey(['runtimekey']);
        }
        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void
    {
        foreach (['ip_blocklists', 'ip_blocklist_state', 'login_journal'] as $key) {
            $exists = $this->db->executeQuery('SELECT runtimekey FROM *PREFIX*vf_login_runtime WHERE runtimekey = ?', [$key]);
            $present = $exists->fetchOne();
            $exists->closeCursor();
            if ($present !== false) {
                continue;
            }
            // Import actual database values once, never a worker's stale AppConfig cache.
            $result = $this->db->executeQuery('SELECT configvalue FROM *PREFIX*appconfig WHERE appid = ? AND configkey = ?', ['vereinsflieger_login', $key]);
            $value = $result->fetchOne();
            $result->closeCursor();
            $this->db->executeStatement('INSERT INTO *PREFIX*vf_login_runtime (runtimekey,runtimevalue) VALUES (?,?)', [$key, $value === false ? '{}' : (string)$value]);
        }
    }
}
