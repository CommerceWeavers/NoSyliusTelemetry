<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Sylius\Telemetry\EventListener;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Index;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;

/**
 * Copy of the listener from sylius/telemetry 1.1.1 (MIT). It sends no data.
 *
 * Sylius core (2.2.14 and newer) registers it as the "sylius.listener.telemetry_index_schema"
 * service. It keeps the IDX_TELEMETRY_ORDER_STATS index (added by core migrations) in the
 * generated schema, so doctrine:schema:validate and doctrine:migrations:diff do not try to drop it.
 * Sylius 2.2.13 and older shipped the same logic in core.
 *
 * @internal
 */
final class TelemetryIndexSchemaListener
{
    private const TABLE_NAME = 'sylius_order';

    private const INDEX_NAME = 'IDX_TELEMETRY_ORDER_STATS';

    public function __construct(private Connection $connection)
    {
    }

    public function postGenerateSchema(GenerateSchemaEventArgs $args): void
    {
        $schema = $args->getSchema();

        if (!$schema->hasTable(self::TABLE_NAME)) {
            return;
        }

        $dbIndex = $this->findIndexInDatabase();

        if ($dbIndex === null) {
            return;
        }

        $table = $schema->getTable(self::TABLE_NAME);

        if ($table->hasIndex(self::INDEX_NAME)) {
            return;
        }

        $table->addIndex(
            $dbIndex->getColumns(),
            $dbIndex->getName(),
            $dbIndex->getFlags(),
            $dbIndex->getOptions(),
        );
    }

    private function findIndexInDatabase(): ?Index
    {
        try {
            // DBAL 2.x: getSchemaManager(); DBAL 3.x and 4.x: createSchemaManager().
            if (method_exists($this->connection, 'createSchemaManager')) {
                $dbIndexes = $this->connection->createSchemaManager()->listTableIndexes(self::TABLE_NAME);
            } else {
                /** @phpstan-ignore-next-line */
                $dbIndexes = $this->connection->getSchemaManager()->listTableIndexes(self::TABLE_NAME);
            }
        } catch (\Throwable) {
            return null;
        }

        $dbIndexes = array_change_key_case($dbIndexes);

        return $dbIndexes[strtolower(self::INDEX_NAME)] ?? null;
    }
}
