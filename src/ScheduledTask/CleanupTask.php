<?php declare(strict_types=1);

namespace MichaBotProtection\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

class CleanupTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'micha_bot_protection.cleanup';
    }

    public static function getDefaultInterval(): int
    {
        return 86400; // daily
    }
}
