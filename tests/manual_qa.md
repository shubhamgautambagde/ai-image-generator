# Manual QA Checklist

Run against a clean install (`php scripts/install.php` + `php scripts/seed_demo.php`). Automated results live in `tests/results.md`; this sheet records the human/browser checks required by brief §12. Mark each item `PASS / FAIL / N/A` with the date and operator.

## 1. Build and routes

- [ ] Installer requirements page shows PHP version, extensions and writable directories as OK.
- [ ] Clean install completes: schema imported, reference seeds present, admin created, `install/.lock` written.
- [ ] `GET /install.php` returns **403** after lock; remove `public/install.php` on production if permitted.
- [ ] Public routes return `200`: `/`, `/features`, `/pricing`, `/faq`, `/contact`, `/privacy`, `/terms`, `/robots.txt`, `/sitemap.xml`.
- [ ] Guest visiting `/studio`, `/dashboard`, `/gallery`, `/billing` is redirected to login.
- [ ] Login with wrong password shows an error and does not grant a session; 5 failures within the window triggers the rate-limit message.
- [ ] Registration validation: short password, mismatched confirm, invalid email each render inline errors and repopulate safe fields.
- [ ] Forgot-password submits (log transport writes the reset record/email file); reset link expires after TTL.
- [ ] Logout clears the session; back/forward cannot reach authenticated pages without re-login.

## 2. Generation journey

- [ ] Studio form renders prompt, style, aspect ratio and resolution controls; plan max resolution is respected.
- [ ] Submitting a valid prompt creates a queued job; progress polling updates status without page reload.
- [ ] Sandbox image visibly carries the `SANDBOX PREVIEW - LOCAL PLACEHOLDER, NOT AI-GENERATED` label.
- [ ] Succeeded job opens on job detail with dimensions, MIME and download button.
- [ ] Download attachment has a sensible filename and `image/png`; preview route streams inline with restrictive headers.
- [ ] Favorite toggle updates state without reload; favorited asset appears in favorites view/filter.
- [ ] Variation submit creates a new job linked to `parent_asset_id`; it appears in the gallery after processing.
- [ ] Cancel queued job refunds the reserved credit; failed/rejected job retry does not charge twice (ledger checked).
- [ ] Balance on dashboard/billing reconciles with `credit_ledger` (reserve −1, charge 0 on success, refund +1).

## 3. Moderation and ownership

- [ ] Policy-blocked prompt words end in `rejected`, no asset file, ledger refunded.
- [ ] Quarantined asset disappears from the owner gallery but remains visible in the admin moderation queue.
- [ ] Direct URL to another user's job/asset/download returns 404/403; no record existence leakage.
- [ ] HTML/text file payloads are rejected at upload/storage validation; oversized dimensions rejected.
- [ ] Admin suspend/activate changes user status; audit log records the decision.

## 4. Billing and settings (disabled-honest mode)

- [ ] Pricing page lists Free / Pro / Studio with credits and max resolution; no fake “buy” success.
- [ ] Billing page shows current plan, balance and ledger history; activation action states the gateway is not configured (`payment_captured=false`).
- [ ] Admin plan editor saves plan prices/credits/max dimensions; prices format without `intl` (sprintf fallback).
- [ ] Provider test connection with an empty key reports “not configured”; unknown provider reports `unknown_provider`.
- [ ] Webhook without valid HMAC returns `bad_signature`; duplicate `event_ref` is ignored; disabled gateway returns `gateway_disabled`.

## 5. Security posture (manual inspection + probes)

- [ ] CSRF: state-changing form/JSON POST without a token returns 419/error; token rotates with session regeneration on login.
- [ ] Reflected XSS: submit `<script>alert(1)</script>` in prompt/contact/profile fields; output is escaped (no script execution).
- [ ] Stored XSS: favorite names/collection names render escaped on every later page.
- [ ] SQL injection: classic payloads in login email and search/filter inputs fail safely (prepared statements); no SQL error in response.
- [ ] Direct access attempts to `storage/private/...`, `config/env.php`, `.sql`, `.md` files return 403/404.
- [ ] Response headers present: `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`; HSTS on HTTPS.
- [ ] Cookies: `HttpOnly`, `SameSite=Lax`, `Secure` behind HTTPS.
- [ ] Logs redact passwords, API keys and secrets (inspect `storage/logs/` after a failed provider test).

## 6. Responsive and usability

Viewport checks (browser device toolbar): **375×667** phone, **768×1024** tablet, **1440×900** desktop.

- [ ] Header collapses to the toggle menu below 768 px; menu opens/closes; nav links reachable by keyboard.
- [ ] Studio form, job cards, gallery grid and admin tables reflow without horizontal scroll at 375 px.
- [ ] Focus states visible; all controls operable with Tab/Enter; modal/dialog alternatives use simple pages.
- [ ] Empty states present: no jobs, no favorites, no collections, no results after quarantine; each has a primary action.
- [ ] Error pages: 404 and 403 render branded pages with a return link; 500 in production shows a generic message (no stack trace).
- [ ] Footer links, privacy/terms and contact form behave; external links use safe rel attributes where applicable.

## 7. Operations

- [ ] `php scripts/cron/worker.php` exits 0 and reports a JSON summary; overlapping runs skip via file lock.
- [ ] `php scripts/cron/cleanup.php` removes expired sessions/tokens and old temp files; log line emitted.
- [ ] Backup: `mysqldump` completes and restores into a scratch database; `storage/private/` and `config/env.php` snapshot verified.
- [ ] Rotate: `app_key` and provider secret handling documented; encrypted values cannot be read without the key.
- [ ] Production mode: `app.debug=false`, no demo accounts, wizard removed/locked, cron logging to `storage/logs/cron.log`.

## Results summary

| Suite | Result | Date | Operator |
|---|---|---|---|
| Automated (`php tests/run.php`) | PASS — 47 assertions, lint clean (see `tests/results.md`) | 2026-12-22 | build agent |
| Browser smoke (dev server) | Public/auth/app/admin routes and JSON job flow verified (see `tests/results.md` §Manual) | 2026-12-22 | build agent |
| Visual breakpoint walkthrough | Remains operator checklist above before production sign-off | — | — |
