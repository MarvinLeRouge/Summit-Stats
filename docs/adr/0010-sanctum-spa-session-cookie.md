# 0010 - Sanctum SPA session cookie for the web app

- Status: Accepted
- Date: 2026-12-14

## Context

The web app authenticated with a Sanctum Bearer token returned by `POST /api/login` and kept in `localStorage`, valid 30 days with no rotation (see [0005](0005-sanctum-single-user-password-auth.md)). Any script running on the page could read it, which the README flagged as a blocker before Phase 2 brings more than one identity. The SPA and the API are served from the same host (nginx behind Traefik), and sessions already live in Redis.

## Decision

Use the Sanctum SPA authentication for the web app:

- `statefulApi()` in `bootstrap/app.php`: requests whose `Origin`/`Referer` matches a stateful domain get the session and the CSRF check. The stateful list includes the host serving the request (`Sanctum::currentRequestHost()`), so the same-origin SPA works on any host (production, local Traefik, CI) without listing it.
- `POST /api/login` opens the session (HttpOnly cookie) and rotates its id; it answers 400 to non-stateful requests. `POST /api/logout` invalidates the session.
- CSRF relies on Laravel 13's `Sec-Fetch-Site: same-origin` check (sent by browsers on same-origin requests), with the `XSRF-TOKEN` cookie and Axios' `X-XSRF-TOKEN` header as fallback.
- The frontend stores no credential. `localStorage` keeps a non-secret "logged in" hint for the router guard; the API stays the authority (401 clears the hint).
- Bearer tokens stay accepted for scripts and the E2E fixture (created by `UserSeeder` or in CI), still subject to `SANCTUM_TOKEN_EXPIRATION`.

## Consequences

- A script injected in the page can no longer steal a credential; it could still act through the session while the page is open, which the strict CSP keeps unlikely.
- The session cookie is `Secure` whenever `APP_URL` is https (`config/session.php`), HttpOnly and `SameSite=Lax`.
- Browsers or extensions that strip `Sec-Fetch-Site` would get 419 on state-changing requests until an `XSRF-TOKEN` round trip (`/sanctum/csrf-cookie`) is added: only modern browsers are targeted.
- Every stateful request, including anonymous ones (failed logins, the Sentry tunnel), starts a Redis session; the route throttles bound that.
- Session lifetime is `SESSION_LIFETIME` (inactivity), the token lifetime problem no longer applies to the web app.
- Login only works from the web app origin. API clients use a seeded Bearer token.
- The E2E suite authenticates with a Bearer header plus the router hint, so it does not hit the 5/min login throttle; the login UI itself is still covered by the auth spec.
