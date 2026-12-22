# Test Results

## Environment

| Item | Value observed in build environment |
|---|---|
| OS | Ubuntu 22.04 (Linux container) |
| PHP | 8.1.2 CLI (NTS); code targets 8.1+ syntax, brief recommends 8.3+ |
| PHP extensions loaded | `curl`, `fileinfo`, `gd`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `sqlite3` |
| Optional extension | `intl` not installed — `money_format()` uses the guarded sprintf fallback (no fatal) |
| Database | MariaDB 10.6.23 (MySQL-compatible; PDO `mysql` driver, InnoDB, `utf8mb4`) |
| Test database | `ai_test` (rebuilt from schema + reference seeds on every integration run) |
| App database | `ai_image_generator` (installed via `scripts/install.php`; demo seed loaded) |

## How to run

```bash
php tests/run.php
# Optional integration overrides:
TEST_DSN="mysql:host=127.0.0.1;dbname=ai_test;charset=utf8mb4" \
TEST_DB_USER=ai_app TEST_DB_PASSWORD=secret php tests/run.php
```

The runner performs three stages:

1. **Syntax lint** — `php -l` over every `.php` file in `app/`, `public/`, `scripts/`, `install/`, `tests/`.
2. **Unit tests** — validator rules, AES/HMAC crypto round-trip/tamper detection, moderation keyword policy, quota aspect-ratio dimensions, password hashing verification.
3. **Integration lifecycle** — rebuilds `ai_test`, then exercises the mandatory acceptance cases against real PDO tables and the services/queues.

## Observed result (latest run)

```
== Syntax lint: PASS (5 dirs scanned)

== Unit + integration assertions: 47 passed, 0 failed
== Integration: ran (ai_test rebuilt and exercised)

RESULT: PASS
```

Exit code: `0`. To preserve a transcript: `php tests/run.php | tee tests/last_run.txt` (the transcript file is excluded from the release ZIP).

## Coverage map to brief §12 mandatory cases

| Mandatory acceptance case | Test / evidence |
|---|---|
| Retry failed provider jobs without double charging | `LifecycleTest::testFailureRefundAndRetryNoDoubleCharge` — missing-provider job fails, refund recorded, retry accepted with `recharged=true`; exactly two `reserve` entries (original + post-refund retry) |
| Quarantine rejected output | `LifecycleTest::testQuarantineFlow` — asset moves to `quarantined`, excluded from owner gallery, present in moderation queue, approval/rejection events recorded |
| Deny other-user gallery access | `LifecycleTest::testCrossUserDenial` — `findOwned` null for second user; gallery rows exclude the asset; job record not resolvable across users |
| Validate MIME and dimensions | `LifecycleTest::testMimeValidation` — HTML and plain-text payloads rejected by `StorageService`; dimension caps enforced in `QuotaService`/`StorageService` (unit: dimension mapping) |
| Policy rejection before spend | `LifecycleTest::testPolicyRejection` — keyword-blocked prompt ends `rejected`, no asset row, reservation refunded |
| Happy path ledger | `testHappyPath` — reserve −1, success nets balance −1, approved PNG with real width/height and `image/png` MIME |

Additional automated coverage: prepared-statement repository design (code review), CSRF enforcement in `Application::runRoute`, password hash/verify, crypto tamper detection, provider unconfigured failure path, queue worker CLI execution, cleanup CLI execution.

## Manual / end-to-end smoke evidence (dev server)

`php -S 127.0.0.1:8000` smoke checks after installer + demo seed:

- Public pages `200`: `/`, `/features`, `/pricing`, `/faq`, `/contact`, `/privacy`, `/terms`, `/robots.txt`, `/sitemap.xml`.
- Auth pages `200`; registration POST `302 → /dashboard`; member pages `200`: `/dashboard`, `/studio`, `/jobs`, `/gallery`, `/collections`, `/billing`, `/account`, `/account/security`.
- JSON flow: `POST /api/jobs → succeeded`, `GET /api/jobs/{id}`, favorite toggle `favorite=true`, variation queued with `parent_asset_id`, `POST /api/internal/tickle` processed the variation to success.
- `GET /download/{id}` returns `image/png`, `Content-Disposition: attachment`, valid 1024×1024 PNG; gallery lists the asset.
- Admin login → `200` on `/admin`, `/admin/users`, `/admin/jobs`, `/admin/moderation`, `/admin/settings`, `/admin/plans`, `/admin/audit`.
- `GET /install.php` returns `403` while `install/.lock` exists.

## Skipped / not-exercised items (and why)

| Item | Status / reason |
|---|---|
| Live OpenAI Images API calls | Skipped: no production API key in this environment; adapter returns `provider_not_configured` and failure path is tested instead. No fabricated success. |
| Real payment capture / card processing | By design: gateway disabled; plans, ledger and signature-verified webhook code paths present but not connected to a live processor. |
| SMTP delivery | Skipped: mail transport is `log`; reset-token logic is unit-adjacent through repository/service code; configure transport before production. |
| Multi-server queue scaling / S3 / Redis | Out of scope for this release (known limitations, README §10). |
| Visual browser automation at breakpoints | Recorded as manual checklist in `tests/manual_qa.md`; CSS breakpoints exist at 375 / 768 / 1440 reference widths. |
| External provider concurrency load | Not benchmarked; worker batch size and file lock are documented in `docs/deployment.md`. |

## Failure handling notes

- Any lint error or failed assertion makes the runner exit `1`; CI can use `php tests/run.php` as the gate.
- The integration suite drops and recreates only `ai_test`; it never touches `ai_image_generator`.
- Secrets are never printed in tests; fixtures use fictional emails (`@example.test`) and generated local passwords.
