<?php declare(strict_types=1);

namespace MichaBotProtection\ScheduledTask;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use MichaBotProtection\Service\BotProtectionConfig;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * GDPR housekeeping: IP addresses are removed after a short retention
 * period, whole log entries are deleted after the configured lifetime.
 */
#[AsMessageHandler(handles: CleanupTask::class)]
class CleanupTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $exceptionLogger,
        private readonly Connection $connection,
        private readonly BotProtectionConfig $config,
    ) {
        parent::__construct($scheduledTaskRepository, $exceptionLogger);
    }

    public function run(): void
    {
        $retentionDays = max(1, $this->config->getLogRetentionDays());
        $this->connection->executeStatement(
            'DELETE FROM `micha_bot_protection_attempt`
             WHERE `created_at` < DATE_SUB(NOW(), INTERVAL :days DAY)',
            ['days' => $retentionDays],
            ['days' => ParameterType::INTEGER]
        );

        $ipRetentionDays = max(1, $this->config->getIpRetentionDays());
        $this->connection->executeStatement(
            'UPDATE `micha_bot_protection_attempt`
             SET `ip_address` = NULL
             WHERE `ip_address` IS NOT NULL
               AND `created_at` < DATE_SUB(NOW(), INTERVAL :days DAY)',
            ['days' => $ipRetentionDays],
            ['days' => ParameterType::INTEGER]
        );
    }
}
