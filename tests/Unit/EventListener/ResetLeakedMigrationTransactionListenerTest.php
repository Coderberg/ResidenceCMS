<?php

declare(strict_types=1);

namespace App\Tests\Unit\EventListener;

use App\EventListener\ResetLeakedMigrationTransactionListener;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\Event\MigrationsEventArgs;
use Doctrine\Migrations\Metadata\MigrationPlanList;
use Doctrine\Migrations\MigratorConfiguration;
use Doctrine\Migrations\Version\Direction;
use PHPUnit\Framework\TestCase;

final class ResetLeakedMigrationTransactionListenerTest extends TestCase
{
    public function testResetsLeakedTransactionState(): void
    {
        if (!\extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is required for this test.');
        }

        $connection = $this->createSqliteConnection();
        $connection->beginTransaction();
        $nativeConnection = $connection->getNativeConnection();
        $this->assertInstanceOf(\PDO::class, $nativeConnection);
        $nativeConnection->commit();

        $this->assertTrue($connection->isTransactionActive());
        $this->assertFalse($nativeConnection->inTransaction());

        $listener = new ResetLeakedMigrationTransactionListener();
        $listener->onMigrationsMigrated($this->createMigratedEventArgs($connection));

        $this->assertFalse($connection->isTransactionActive());
        $this->assertSame(1, (int) $connection->fetchOne('SELECT 1'));
    }

    public function testKeepsHealthyTransactionState(): void
    {
        if (!\extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is required for this test.');
        }

        $connection = $this->createSqliteConnection();
        $connection->beginTransaction();

        $listener = new ResetLeakedMigrationTransactionListener();
        $listener->onMigrationsMigrated($this->createMigratedEventArgs($connection));

        $nativeConnection = $connection->getNativeConnection();
        $this->assertInstanceOf(\PDO::class, $nativeConnection);
        $this->assertTrue($connection->isTransactionActive());
        $this->assertTrue($nativeConnection->inTransaction());

        $connection->rollBack();
    }

    private function createSqliteConnection(): Connection
    {
        return DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
    }

    private function createMigratedEventArgs(Connection $connection): MigrationsEventArgs
    {
        return new MigrationsEventArgs(
            $connection,
            new MigrationPlanList([], Direction::UP),
            new MigratorConfiguration(),
        );
    }
}
