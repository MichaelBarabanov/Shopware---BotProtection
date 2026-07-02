<?php declare(strict_types=1);

namespace MichaBotProtection\Tests\Unit;

use MichaBotProtection\Service\TimeValidator;
use PHPUnit\Framework\TestCase;

class TimeValidatorTest extends TestCase
{
    private const SECRET = 'test-secret-for-unit-tests';
    private const MIN_SECONDS = 3;

    private TimeValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new TimeValidator(self::SECRET);
    }

    public function testValidTokenOlderThanMinimumPasses(): void
    {
        $now = 1_700_000_100;
        $token = $this->validator->generateToken($now - 10);

        static::assertFalse($this->validator->isSubmittedTooFast($token, self::MIN_SECONDS, $now));
    }

    public function testSubmissionFasterThanMinimumIsBlocked(): void
    {
        $now = 1_700_000_100;
        $token = $this->validator->generateToken($now - 1);

        static::assertTrue($this->validator->isSubmittedTooFast($token, self::MIN_SECONDS, $now));
    }

    public function testSubmissionExactlyAtMinimumPasses(): void
    {
        $now = 1_700_000_100;
        $token = $this->validator->generateToken($now - self::MIN_SECONDS);

        static::assertFalse($this->validator->isSubmittedTooFast($token, self::MIN_SECONDS, $now));
    }

    public function testMissingTokenIsBlocked(): void
    {
        static::assertTrue($this->validator->isSubmittedTooFast(null, self::MIN_SECONDS));
        static::assertTrue($this->validator->isSubmittedTooFast('', self::MIN_SECONDS));
    }

    public function testTamperedTimestampIsBlocked(): void
    {
        $now = 1_700_000_100;
        $token = $this->validator->generateToken($now - 100);

        $decoded = base64_decode($token, true);
        static::assertIsString($decoded);

        [, $signature] = explode('.', $decoded, 2);
        $tampered = base64_encode(($now - 5000) . '.' . $signature);

        static::assertTrue($this->validator->isSubmittedTooFast($tampered, self::MIN_SECONDS, $now));
    }

    public function testTokenSignedWithDifferentSecretIsBlocked(): void
    {
        $now = 1_700_000_100;
        $foreignValidator = new TimeValidator('other-secret');
        $foreignToken = $foreignValidator->generateToken($now - 100);

        static::assertTrue($this->validator->isSubmittedTooFast($foreignToken, self::MIN_SECONDS, $now));
    }

    public function testGarbageTokenIsBlocked(): void
    {
        static::assertTrue($this->validator->isSubmittedTooFast('not-base64!!', self::MIN_SECONDS));
        static::assertTrue($this->validator->isSubmittedTooFast(base64_encode('no-separator'), self::MIN_SECONDS));
    }

    public function testFutureTimestampIsBlocked(): void
    {
        $now = 1_700_000_100;
        $futureToken = $this->validator->generateToken($now + 3600);

        static::assertTrue($this->validator->isSubmittedTooFast($futureToken, self::MIN_SECONDS, $now));
    }

    public function testOldTokenFromCachedPageStillPasses(): void
    {
        $now = 1_700_000_100;
        $oldToken = $this->validator->generateToken($now - 86400);

        static::assertFalse($this->validator->isSubmittedTooFast($oldToken, self::MIN_SECONDS, $now));
    }
}
