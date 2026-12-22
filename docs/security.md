# Security review

Checked on 2026-12-05. Tests: `tests/Feature/SecurityTest.php`, `AdminTest.php`, `TripsTest.php`, `AuthTest.php`.

## 1. Secrets

| Check | Result |
|---|---|
| `.env.example` | No secrets: `APP_KEY=` empty, all passwords empty. `APP_DEBUG=true` because it is for your own Mac only. |
| `.env.production.example` | `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, secure cookies. `APP_KEY` empty (run `php artisan key:generate` on the server). |
| `.env.share` (made by `scripts/share.sh`) | `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`. The script **stops** if debug is not false. Never committed. |
| `.gitignore` | `.env`, `.env.backup`, `.env.production`, `.env.share` |
| Git history | Searched every commit (`git log --all -p`) for `APP_KEY=base64:`, private keys, `AKIA…`, `sk_live`, and `password = "…"`. **Nothing found.** The only `.env*` file ever committed is `.env.example`. |

## 2. Routes and middleware

Every route also has the `web` group: session, **CSRF check on POST/PATCH/PUT/DELETE**, `SetLocale`, and `SecurityHeaders`.

**Public routes that write data** are marked ✍️.

| Method | URL | Middleware (beyond `web`) | Who | Notes |
|---|---|---|---|---|
| GET | `/` | – | everyone | |
| GET | `/places`, `/places/{place}` | – | everyone | read only |
| GET | `/plan`, `/plan/result` | – | everyone | read only; builds a plan in memory |
| GET | `/assistant` | – | everyone | |
| POST ✍️ | `/assistant/ask` | `throttle:assistant` (30/min per IP) | everyone | writes to the session (chat history) and to `assistant_gaps` (question text only, no user id, no IP) |
| POST ✍️ | `/assistant/clear` | `throttle:assistant` | everyone | clears the session chat only |
| GET | `/phrases` | – | everyone | |
| GET | `/driver/{destination}` | – | everyone | |
| POST ✍️ | `/trips` | `throttle:trips-save` (20/min per user or IP) | everyone | guest: the plan is kept in the session until login. Logged in: creates a trip (max 50, duplicate check 60 s) |
| GET | `/trips`, `/trips/resume`, `/trips/{trip}` | `auth` | owner | `TripPolicy`: someone else's trip → 404 |
| PATCH | `/trips/{trip}`, `/trips/{trip}/share` | `auth` | owner | `TripPolicy` + Form Request |
| DELETE | `/trips/{trip}` | `auth` | owner | `TripPolicy` |
| GET | `/t/{token}` | `throttle:60,1` | anyone with the link | 40-character random token, read only, `noindex` |
| GET | `/offline` | – | everyone | |
| GET ✍️ | `/lang/{locale}` | `throttle:60,1` | everyone | writes the language to the session (and to `users.locale` if logged in). Only `ar`/`tr`/`en` accepted. A GET with a small side effect: harmless (another site can only change your language). |
| GET | `/register`, `/login` | `guest` | visitors | |
| POST ✍️ | `/register` | `guest`, `throttle:auth-forms` (10/min per IP) | visitors | creates a user. `is_admin` is **not fillable** (test). |
| POST ✍️ | `/login` | `guest`, `throttle:auth-forms` (10/min per IP) | visitors | plus 5 tries/min per email+IP (`LoginRequest`) |
| POST | `/logout` | `auth` | logged in | POST form, so other sites can't log you out |
| GET/POST/PATCH/DELETE | `/admin/...` (all admin routes) | `admin` (EnsureAdmin), `throttle:admin` (120/min) | admins only | non-admins and guests get **404**; `noindex` + `no-store`; every change logged in `admin_actions` |
| GET | `/up` | – | everyone | Laravel health check, shows nothing private |
| any | anything else | fallback | everyone | styled 404 |

There are **no password-reset routes** (not built yet), so there is nothing to rate-limit there.

## 3. Headers (`app/Http/Middleware/SecurityHeaders.php`)

| Header | Value | Why |
|---|---|---|
| `X-Content-Type-Options` | `nosniff` | the browser must not guess file types |
| `X-Frame-Options` | `DENY` | no other site can put TripMate in a frame (click-jacking) |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | a shared link `/t/<token>` is never sent to other sites |
| `Permissions-Policy` | camera, microphone, geolocation, payment, usb off; `screen-wake-lock` and `fullscreen` only for TripMate | the driver card needs wake lock |

**No Content-Security-Policy.** The views use inline `style="…"` and Google Fonts; a strict CSP would break them, and a loose one adds little. Adding a CSP is a future task (it needs every page tested).

## 4. Session cookie

`config/session.php`: `http_only = true`, `same_site = lax`. `secure` comes from `SESSION_SECURE_COOKIE`, and `SecurityHeaders` also turns it on for any https request (tested). The share tunnel and the production example set it to `true`.

## 5. Dependencies

`composer audit` on 2026-12-05: **No security vulnerability advisories found.**

`composer outdated --direct`: `laravel/framework` 13.44.1 → 13.45.0 (minor, safe to update later with `composer update laravel/framework`), `phpunit/phpunit` 12 → 13 (major: **not** updated).

## 6. Demo accounts

The seeders create **no users and no admins** (`SecurityTest::test_seeding_creates_no_users_and_no_admins`). Admins are made only by hand on your own computer: `php artisan admin:make you@example.com`.

## 7. Other protections already in place

- CSRF token on every form (Laravel `web` group).
- Blade `{{ }}` escapes all output; the assistant reply is escaped too.
- Passwords are hashed (bcrypt).
- Validation in Form Requests; admin coordinates must be inside Istanbul.
- Trusted proxies only `127.0.0.1` and `::1` (the local tunnel).
- The service worker never caches `/admin`.
