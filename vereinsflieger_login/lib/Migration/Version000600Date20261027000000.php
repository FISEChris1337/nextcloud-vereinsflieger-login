<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\{IOutput, SimpleMigrationStep};

final class Version000600Date20261027000000 extends SimpleMigrationStep
{
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        $schema = $schemaClosure();
        if (!$schema->hasTable('vf_login_events')) {
            $table = $schema->createTable('vf_login_events');
            $table->addColumn('id', 'bigint', ['autoincrement' => true, 'notnull' => true]);
            $table->addColumn('createdat', 'bigint', ['notnull' => true]);
            foreach (['severity' => 8, 'eventcode' => 48, 'channel' => 16, 'username' => 254,
                'ipaddress' => 45, 'reason' => 64, 'source' => 512, 'network' => 64, 'detail' => 128] as $name => $length) {
                $table->addColumn($name, 'string', ['notnull' => true, 'length' => $length, 'default' => '']);
            }
            $table->setPrimaryKey(['id']);
            $table->addIndex(['createdat'], 'vf_event_age');
        }
        return $schema;
    }
}
