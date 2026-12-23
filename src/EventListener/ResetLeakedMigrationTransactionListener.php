<?php

declare(strict_types=1);

namespace App\EventListener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Connection;
use Doctrine\Migrations\Event\MigrationsEventArgs;
use Doctrine\Migrations\Event\MigrationsVersionEventArgs;
use Doctrine\Migrations\Events;

/**
 * MySQL and MariaDB implicitly commit on DDL, so Doctrine Migrations can leave
 * the DBAL nesting level above zero after PDO is no longer in a transaction.
 * Closing the connection resets that leaked state before later work, such as
 * fixture loading in the same process, starts nested savepoints.
 */
#[AsDoctrineListener(event: Events::onMigrationsVersionExecuted)]
#[AsDoctrineListener(event: Events::onMigrationsMigrated)]
final class ResetLeakedMigrationTransactionListener
{
    public function onMigrationsVersionExecuted(MigrationsVersionEventArgs $args): void
    {
        $this->resetIfTransactionLeaked($args->getConnection());
    }

    public function onMigrationsMigrated(MigrationsEventArgs $args): void
    {
        $this->resetIfTransactionLeaked($args->getConnection());
    }

    private function resetIfTransactionLeaked(Connection $connection): void
    {
        if (!$connection->isTransactionActive()) {
            return;
        }

        $nativeConnection = $connection->getNativeConnection();
        if (!$nativeConnection instanceof \PDO || $nativeConnection->inTransaction()) {
            return;
        }

        $connection->close();
    }
}
