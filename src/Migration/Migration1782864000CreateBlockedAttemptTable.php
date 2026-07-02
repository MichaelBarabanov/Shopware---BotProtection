<?php declare(strict_types=1);

namespace MichaBotProtection\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1782864000CreateBlockedAttemptTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1782864000;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `micha_bot_protection_attempt` (
                `id` BINARY(16) NOT NULL,
                `endpoint` VARCHAR(64) NOT NULL,
                `reason` VARCHAR(32) NOT NULL,
                `ip_address` VARCHAR(45) NULL,
                `session_hash` VARCHAR(64) NULL,
                `user_agent` VARCHAR(255) NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                KEY `idx.micha_bp.created_at` (`created_at`),
                KEY `idx.micha_bp.endpoint` (`endpoint`)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
        ');
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
