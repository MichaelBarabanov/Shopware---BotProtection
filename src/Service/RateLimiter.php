<?php declare(strict_types=1);

namespace MichaBotProtection\Service;

use Psr\Cache\CacheItemPoolInterface;

/**
 * Fixed window rate limiter with two combined scopes:
 *
 * 1. ip + session: catches a single abusive client without punishing a
 *    whole NAT or company network that shares one IP.
 * 2. ip only, with a generously higher limit (limit * 4): catches
 *    cookie-less bots that get a fresh session on every request and
 *    would never exceed the per session limit.
 *
 * A request is blocked when either scope exceeds its limit. The block
 * ends automatically when the window expires.
 */
class RateLimiter
{
    private const IP_LIMIT_MULTIPLIER = 4;

    public function __construct(
        private readonly CacheItemPoolInterface $cache
    ) {
    }

    public function isLimited(string $endpoint, string $ip, string $sessionId, int $limit, int $windowSeconds): bool
    {
        if ($limit <= 0 || $windowSeconds <= 0) {
            return false;
        }

        $sessionCount = $this->increment($this->buildKey($endpoint, $ip, $sessionId), $windowSeconds);
        $ipCount = $this->increment($this->buildKey($endpoint, $ip, null), $windowSeconds);

        return $sessionCount > $limit || $ipCount > $limit * self::IP_LIMIT_MULTIPLIER;
    }

    private function increment(string $key, int $windowSeconds): int
    {
        $item = $this->cache->getItem($key);
        $data = $item->isHit() ? $item->get() : null;

        if (!\is_array($data) || !\is_int($data['count'] ?? null) || !\is_int($data['reset'] ?? null) || time() > $data['reset']) {
            $data = ['count' => 0, 'reset' => time() + $windowSeconds];
        }

        ++$data['count'];

        $item->set($data);
        $item->expiresAfter(max(1, (int) $data['reset'] - time()));
        $this->cache->save($item);

        return $data['count'];
    }

    private function buildKey(string $endpoint, string $ip, ?string $sessionId): string
    {
        return 'micha_bp_rl_' . md5($endpoint . '|' . $ip . '|' . ($sessionId ?? 'ip_scope'));
    }
}
