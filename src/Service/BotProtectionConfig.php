<?php declare(strict_types=1);

namespace MichaBotProtection\Service;

use Shopware\Core\System\SystemConfig\SystemConfigService;

class BotProtectionConfig
{
    private const DOMAIN = 'MichaBotProtection.config.';

    private const RATE_LIMIT_DEFAULTS = [
        'contact_form' => 5,
        'newsletter' => 5,
        'login' => 10,
        'register' => 5,
        'password_recovery' => 5,
    ];

    private const RATE_LIMIT_KEYS = [
        'contact_form' => 'contactFormLimit',
        'newsletter' => 'newsletterLimit',
        'login' => 'loginLimit',
        'register' => 'registerLimit',
        'password_recovery' => 'passwordRecoveryLimit',
    ];

    public function __construct(
        private readonly SystemConfigService $systemConfigService
    ) {
    }

    public function isHoneypotEnabled(?string $salesChannelId = null): bool
    {
        return $this->getBool('honeypotEnabled', true, $salesChannelId);
    }

    public function isTimeValidationEnabled(?string $salesChannelId = null): bool
    {
        return $this->getBool('timeValidationEnabled', true, $salesChannelId);
    }

    public function getMinFormSeconds(?string $salesChannelId = null): int
    {
        return $this->getInt('minFormSeconds', 3, $salesChannelId);
    }

    public function isRateLimitEnabled(?string $salesChannelId = null): bool
    {
        return $this->getBool('rateLimitEnabled', true, $salesChannelId);
    }

    public function getRateLimitWindowMinutes(?string $salesChannelId = null): int
    {
        return $this->getInt('rateLimitWindowMinutes', 15, $salesChannelId);
    }

    public function getRateLimit(string $endpoint, ?string $salesChannelId = null): int
    {
        $configKey = self::RATE_LIMIT_KEYS[$endpoint] ?? null;
        $default = self::RATE_LIMIT_DEFAULTS[$endpoint] ?? 5;

        if ($configKey === null) {
            return $default;
        }

        return $this->getInt($configKey, $default, $salesChannelId);
    }

    public function getLogRetentionDays(): int
    {
        return $this->getInt('logRetentionDays', 30, null);
    }

    public function getIpRetentionDays(): int
    {
        return $this->getInt('ipRetentionDays', 7, null);
    }

    public function getClaudeApiKey(): string
    {
        $value = $this->systemConfigService->get(self::DOMAIN . 'claudeApiKey');

        return \is_string($value) ? trim($value) : '';
    }

    private function getBool(string $key, bool $default, ?string $salesChannelId): bool
    {
        $value = $this->systemConfigService->get(self::DOMAIN . $key, $salesChannelId);

        return $value === null ? $default : (bool) $value;
    }

    private function getInt(string $key, int $default, ?string $salesChannelId): int
    {
        $value = $this->systemConfigService->get(self::DOMAIN . $key, $salesChannelId);

        if ($value === null || !\is_numeric($value)) {
            return $default;
        }

        return (int) $value;
    }
}
