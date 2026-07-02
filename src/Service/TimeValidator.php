<?php declare(strict_types=1);

namespace MichaBotProtection\Service;

/**
 * Stateless "how long was the form open" check. A signed timestamp is
 * rendered into the form and verified on submit. Because the token is
 * self-contained (HMAC signed with the app secret) it works together
 * with HTTP caching, no session storage is involved.
 *
 * There is deliberately no maximum age: a token coming from a cached
 * page can be hours old, which must never count as bot behaviour.
 */
class TimeValidator
{
    final public const FIELD_NAME = 'micha_bp_token';

    public function __construct(
        private readonly string $appSecret
    ) {
    }

    public function generateToken(?int $timestamp = null): string
    {
        $payload = (string) ($timestamp ?? time());
        $signature = hash_hmac('sha256', $payload, $this->appSecret);

        return base64_encode($payload . '.' . $signature);
    }

    /**
     * A missing or tampered token counts as "too fast": every legitimate
     * submit goes through a form we rendered, so a valid token is present.
     * Direct POSTs from scripts have no token at all.
     */
    public function isSubmittedTooFast(?string $token, int $minSeconds, ?int $now = null): bool
    {
        $now ??= time();
        $timestamp = $this->extractTimestamp($token, $now);

        if ($timestamp === null) {
            return true;
        }

        return ($now - $timestamp) < $minSeconds;
    }

    private function extractTimestamp(?string $token, int $now): ?int
    {
        if (!\is_string($token) || $token === '') {
            return null;
        }

        $decoded = base64_decode($token, true);
        if ($decoded === false || !str_contains($decoded, '.')) {
            return null;
        }

        [$payload, $signature] = explode('.', $decoded, 2);

        $expected = hash_hmac('sha256', $payload, $this->appSecret);
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        if (!ctype_digit($payload)) {
            return null;
        }

        $timestamp = (int) $payload;

        // allow a small clock skew, anything further in the future is tampered
        if ($timestamp <= 0 || $timestamp > $now + 60) {
            return null;
        }

        return $timestamp;
    }
}
