# Changelog

## 1.1.0 (2026-07-06)

### Added
- Honeypot field, rate limiting and time based validation now also protect the password recovery form ("forgot password"), a common target for spam and email enumeration

## 1.0.0 (2026-07-02)

### Added
- Honeypot field for contact form, newsletter signup, registration and login (hidden via off-screen positioning, not display:none)
- Rate limiting per endpoint with combined IP and session scope to avoid false positives in NAT and company networks
- Time based form validation with HMAC signed timestamps that work together with HTTP caching (no session storage)
- Admin dashboard under Settings with blocked request statistics, 14 day chart, list of recent blocked attempts and inline plugin configuration
- Optional AI threat analysis powered by Claude (only aggregated counts are transferred, no personal data)
- Dedicated database table for blocked attempts (micha_bot_protection_attempt)
- Daily scheduled task for GDPR compliant cleanup: IP addresses removed after 7 days, log entries deleted after 30 days (both configurable)
- Unit tests for the core detection logic (rate limiter, time validation, honeypot)
