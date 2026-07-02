<?php declare(strict_types=1);

namespace MichaBotProtection\Service;

use MichaBotProtection\Core\Content\BlockedAttempt\BlockedAttemptCollection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

class BlockedAttemptLogger
{
    /**
     * @param EntityRepository<BlockedAttemptCollection> $attemptRepository
     */
    public function __construct(
        private readonly EntityRepository $attemptRepository
    ) {
    }

    public function log(string $endpoint, string $reason, ?string $ip, ?string $sessionId, ?string $userAgent): void
    {
        try {
            $this->attemptRepository->create([
                [
                    'id' => Uuid::randomHex(),
                    'endpoint' => mb_substr($endpoint, 0, 64),
                    'reason' => mb_substr($reason, 0, 32),
                    'ipAddress' => $ip !== null ? mb_substr($ip, 0, 45) : null,
                    // never store the raw session id, a hash is enough to correlate attempts
                    'sessionHash' => $sessionId !== null && $sessionId !== '' ? hash('sha256', $sessionId) : null,
                    'userAgent' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
                ],
            ], Context::createDefaultContext());
        } catch (\Throwable) {
            // logging must never break the storefront request
        }
    }
}
