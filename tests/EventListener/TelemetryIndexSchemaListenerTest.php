<?php

declare(strict_types=1);

namespace Sylius\Telemetry\Tests\EventListener;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use PHPUnit\Framework\TestCase;
use Sylius\Telemetry\EventListener\TelemetryIndexSchemaListener;

final class TelemetryIndexSchemaListenerTest extends TestCase
{
    private const INDEX_NAME = 'IDX_TELEMETRY_ORDER_STATS';

    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->connection->executeStatement(
            'CREATE TABLE sylius_order (id INTEGER PRIMARY KEY, checkout_completed_at DATETIME, checkout_state VARCHAR(255), payment_state VARCHAR(255))',
        );
    }

    /**
     * Sylius 1.14.x: the migration creates the index, but the Order mapping does not declare it.
     * Without the listener, schema:validate fails and migrations:diff generates "DROP INDEX".
     */
    public function testItKeepsTheIndexFromTheDatabaseWhenTheMappingDoesNotDeclareIt(): void
    {
        $this->createIndexInDatabase();
        $schema = $this->schemaFromMapping(withIndex: false);

        $this->postGenerateSchema($schema);

        $index = $schema->getTable('sylius_order')->getIndex(self::INDEX_NAME);
        self::assertSame(['checkout_completed_at', 'checkout_state', 'payment_state'], $index->getColumns());
    }

    /** Sylius 2.2.x: the Order mapping already declares the index, so the listener changes nothing. */
    public function testItChangesNothingWhenTheMappingAlreadyDeclaresTheIndex(): void
    {
        $this->createIndexInDatabase();
        $schema = $this->schemaFromMapping(withIndex: true);
        $indexesBefore = $schema->getTable('sylius_order')->getIndexes();

        $this->postGenerateSchema($schema);

        self::assertEquals($indexesBefore, $schema->getTable('sylius_order')->getIndexes());
    }

    public function testItAddsNoIndexWhenTheDatabaseHasNone(): void
    {
        $schema = $this->schemaFromMapping(withIndex: false);

        $this->postGenerateSchema($schema);

        self::assertFalse($schema->getTable('sylius_order')->hasIndex(self::INDEX_NAME));
    }

    public function testItDoesNothingWhenTheSchemaHasNoOrderTable(): void
    {
        $this->createIndexInDatabase();
        $schema = new Schema();

        $this->postGenerateSchema($schema);

        self::assertFalse($schema->hasTable('sylius_order'));
    }

    private function createIndexInDatabase(): void
    {
        $this->connection->executeStatement(
            'CREATE INDEX ' . self::INDEX_NAME . ' ON sylius_order (checkout_completed_at, checkout_state, payment_state)',
        );
    }

    private function schemaFromMapping(bool $withIndex): Schema
    {
        $schema = new Schema();
        $table = $schema->createTable('sylius_order');
        $table->addColumn('id', 'integer');
        $table->addColumn('checkout_completed_at', 'datetime', ['notnull' => false]);
        $table->addColumn('checkout_state', 'string', ['length' => 255]);
        $table->addColumn('payment_state', 'string', ['length' => 255]);

        if ($withIndex) {
            $table->addIndex(['checkout_completed_at', 'checkout_state', 'payment_state'], self::INDEX_NAME);
        }

        return $schema;
    }

    private function postGenerateSchema(Schema $schema): void
    {
        (new TelemetryIndexSchemaListener($this->connection))->postGenerateSchema(
            new GenerateSchemaEventArgs($this->createStub(EntityManagerInterface::class), $schema),
        );
    }
}
