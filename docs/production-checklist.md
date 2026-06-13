# Production Checklist

## Critical (must have before go-live)

- Rotate all Stripe, Twilio and SMTP secrets if they were ever exposed.
- Use production-only .env values on server (never commit .env).
- Enable HTTPS and valid TLS certificate.
- Set FORCE_HTTPS=1 in production.
- Set SESSION_IDLE_TIMEOUT and SESSION_ABSOLUTE_TIMEOUT.
- Configure Stripe webhook secret and endpoint in Stripe dashboard.
- Verify webhook signature check works in production.
- Set `APP_TRUSTED_PROXIES` only when the app is behind a trusted reverse proxy.
- Run the one-off schema migration script before going live if the database was created from an older dump.
- Restrict database user permissions to minimum required.
- Enable automatic database backups and test restore procedure.
- Ensure error logs are stored outside web root when possible.

## Recommended (first week after go-live)

- Add automated security updates for OS and PHP packages.
- Add uptime monitoring and 5xx alerts.
- Add failed login alert threshold for brute-force detection.
- Review CSP report-only mode before tightening further.
- Add WAF / reverse proxy protections.
- Restrict admin area by IP or VPN.

## Operational validation

- Test login, registration, payment creation, webhook, and payment success flow.
- Test rejected/failed payment flow.
- Test session expiration behavior.
- Test rate limits on login and payment endpoints.
- Verify rate limiting with and without `X-Forwarded-For` behind the trusted proxy.
- Confirm `audit_log` is populated for admin changes and payment events.
- Test CSRF rejection on missing/invalid token.
