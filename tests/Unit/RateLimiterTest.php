<?php declare(strict_types=1);

namespace MichaBotProtection\Tests\Unit;

use MichaBotProtection\Service\RateLimiter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

class RateLimiterTest extends TestCase
{
    private const WINDOW = 900;

    private RateLimiter $rateLimiter;

    protected function setUp(): void
    {
        $this->rateLimiter = new RateLimiter(new ArrayAdapter());
    }

    public function testAllowsRequestsUpToTheLimit(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            static::assertFalse(
                $this->rateLimiter->isLimited('contact_form', '10.0.0.1', 'session-a', 5, self::WINDOW),
                sprintf('Request %d should be allowed', $i + 1)
            );
        }
    }

    public function testBlocksRequestAboveTheLimit(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->rateLimiter->isLimited('contact_form', '10.0.0.1', 'session-a', 5, self::WINDOW);
        }

        static::assertTrue(
            $this->rateLimiter->isLimited('contact_form', '10.0.0.1', 'session-a', 5, self::WINDOW)
        );
    }

    public function testDifferentSessionsOnSameIpAreNotPunishedByEachOther(): void
    {
        // two colleagues behind the same NAT ip, both stay under their session limit
        for ($i = 0; $i < 4; ++$i) {
            $this->rateLimiter->isLimited('contact_form', '10.0.0.1', 'session-a', 5, self::WINDOW);
        }

        static::assertFalse(
            $this->rateLimiter->isLimited('contact_form', '10.0.0.1', 'session-b', 5, self::WINDOW)
        );
    }

    public function testCookielessBotFloodIsCaughtByIpScope(): void
    {
        $limit = 5;
        $ipWideLimit = $limit * 4;

        // a bot without cookies gets a fresh session id on every request
        for ($i = 0; $i < $ipWideLimit; ++$i) {
            $this->rateLimiter->isLimited('newsletter', '10.0.0.99', 'fresh-session-' . $i, $limit, self::WINDOW);
        }

        static::assertTrue(
            $this->rateLimiter->isLimited('newsletter', '10.0.0.99', 'fresh-session-final', $limit, self::WINDOW)
        );
    }

    public function testEndpointsAreLimitedIndependently(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->rateLimiter->isLimited('login', '10.0.0.1', 'session-a', 5, self::WINDOW);
        }

        static::assertFalse(
            $this->rateLimiter->isLimited('contact_form', '10.0.0.1', 'session-a', 5, self::WINDOW)
        );
    }

    public function testDifferentIpsAreLimitedIndependently(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->rateLimiter->isLimited('login', '10.0.0.1', 'session-a', 5, self::WINDOW);
        }

        static::assertFalse(
            $this->rateLimiter->isLimited('login', '10.0.0.2', 'session-b', 5, self::WINDOW)
        );
    }

    public function testZeroLimitDisablesTheCheck(): void
    {
        for ($i = 0; $i < 100; ++$i) {
            static::assertFalse(
                $this->rateLimiter->isLimited('contact_form', '10.0.0.1', 'session-a', 0, self::WINDOW)
            );
        }
    }
}
