# PixelForge — AI Image Generator (Core PHP + MySQL)

A self-hosted, prompt-based AI image generation web application built with **plain PHP 8.1+ (8.3 recommended), MySQL 8 / MariaDB 10.6+, semantic HTML5, native CSS3 and vanilla ES6 JavaScript**. No framework, no Composer, no React/Vue, no Tailwind, no Docker.

The end-to-end journey implemented here is: **sign up → spend 1 credit → submit a prompt → queue with progress polling → provider generation → moderation → private gallery → favorites / variations → download**, with plans, a disabled-but-honest billing gateway, admin moderation and a quota dashboard.

> **Honesty note on providers and payments.** The built-in `sandbox` provider renders a labeled placeholder PNG with GD and always carries the visible watermark `SANDBOX PREVIEW - LOCAL PLACEHOLDER, NOT AI-GENERATED`. The OpenAI Images adapter is real cURL code but stays **disabled without a configured key** and never fabricates a success. The payment gateway integration state machine exists (plans, subscriptions, ledger, webhook signature verification), but checkout renders a disabled “gateway not configured” state; no real charge can occur without live credentials.

---

## 1. Feature summary

| Area | What is implemented |
|---|---|
| Public site | Home, Features, Pricing, FAQ, Contact (validated, logged), Privacy, Terms, `robots.txt`, `sitemap.xml` |
| Accounts | Register, login, logout, forgot/reset password (hashed tokens, TTL), session regeneration, login rate limiting, profile, password change, data export request, account deletion request |
| Generation | Prompt, style, aspect ratio, resolution; credit reservation ledger; queued/processing/succeeded/failed/rejected/cancelled states; progress polling; retry; cancel with refund; variations from an existing asset |
| Private gallery | Per-user gallery, asset detail, inline preview, authenticated download (attachment/inline), favorites, collections with add/remove |
| Credits & plans | Free / Pro / Studio plans; signed-int credit ledger (`reserve −1`, `charge 0` on success, `refund +1` on failure/rejection/cancel); plan max-resolution enforcement; signup grant; activation records `payment_captured = false` until a verified webhook |
| Moderation | Keyword policy rejection before spend; asset moderation states `pending / approved / quarantined`; admin approve/quarantine decisions with audit events |
| Admin | Dashboard totals, user suspend/activate, job retry/cancel, moderation queue, provider test connection, settings (encrypted secrets), plan editor, audit log |
| Security | PDO prepared statements everywhere; CSRF tokens on state-changing requests; password `password_hash`; AES-256-CBC + HMAC provider-secret encryption; CSP / nosniff / frame-deny / HSTS headers; file upload MIME + dimension validation; path-traversal guard; per-tenant ownership checks; rate limiter; audit log |
| Ops | Web installer wizard and CLI installer; schema import; reference seeds; queue worker cron; housekeeping cron; optional `/api/internal/tickle` drain for hosts without cron; demo-data seeder |

## 2. Requirements

- PHP **8.1+** (brief recommends 8.3+; code keeps 8.1-compatible syntax) with extensions: `pdo_mysql`, `gd`, `curl`, `mbstring`, `json`, `fileinfo`, `openssl` (optional: `intl` for native currency formatting; a safe fallback is used when absent)
- MySQL 8.0+ or MariaDB 10.6+, InnoDB, `utf8mb4`
- Apache `mod_rewrite` (provided `.htaccess`) or Nginx equivalent (see `docs/deployment.md`)
- Writable: `storage/private/`, `storage/logs/`, `config/` (installer only)

## 3. Quick start (local / CLI)

```bash
# 1. Create the database and a least-privilege user (example names; adjust)
mysql -u root -e "CREATE DATABASE ai_image_generator CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'ai_app'@'127.0.0.1' IDENTIFIED BY 'choose-a-strong-password';
  GRANT ALL PRIVILEGES ON ai_image_generator.* TO 'ai_app'@'127.0.0.1'; FLUSH PRIVILEGES;"

# 2. Run the CLI installer (writes config/env.php, imports schema + seeds, creates admin, locks installer)
php scripts/install.php \
  --db-dsn "mysql:host=127.0.0.1;dbname=ai_image_generator;charset=utf8mb4" \
  --db-user ai_app --db-pass "choose-a-strong-password" \
  --admin-email admin@example.test --admin-password "StrongPass123!" \
  --admin-name "Site Admin" --app-url "http://127.0.0.1:8000"

# 3. (Optional) fictional demo member account with one sandbox image
php scripts/seed_demo.php

# 4. Built-in dev server (production uses Apache/Nginx + public/ as document root)
php -S 127.0.0.1:8000 -t public public/index.php

# 5. Queue worker (every minute in cron; see docs/deployment.md)
php scripts/cron/worker.php
```

Web wizard equivalent: visit `/install.php` after uploading files; it checks PHP version/extensions, DB connectivity and writable storage, imports the schema, creates the administrator and writes `install/.lock`. After a successful install the wizard returns **403** until the lock file is intentionally removed.

### Demo data

`php scripts/seed_demo.php` creates `demo@example.test` with a randomly generated password printed once (fictional data only; delete the account before any public deployment). The admin created by the installer is the first `admin` role user.

## 4. Configuration without secrets

- `config/config.default.php` — non-secret defaults, safe to commit.
- `config/config.example.php` — template for `config/env.php` (no real secrets).
- `config/env.php` — **generated by the installer, never committed**; holds DB credentials, `app_key` and (later) encrypted provider secrets. `chmod 600`.

Provider keys are stored in the `settings` table with the `secret=1` flag and encrypted at rest via `Crypto` (AES-256-CBC + HMAC-SHA256); logs redact secret values.

## 5. Directory structure

```
ai-image-generator/
├── public/                  # ONLY directory exposed to the web (document root)
│   ├── index.php            # front controller
│   ├── install.php          # web wizard (locked after install)
│   └── assets/{css,js}/
├── app/
│   ├── Bootstrap.php
│   ├── Core/                # Application, Router, Database, Request/Response,
│   │                        # View, Csrf, Auth, Crypto, SecurityHeaders, ...
│   ├── Services/            # Quota, Job, Billing, Moderation, Storage, Export, ...
│   │   └── Provider/        # ProviderInterface, SandboxProvider, OpenAiImagesProvider, Manager
│   ├── Models/              # PDO repositories (prepared statements)
│   ├── Controllers/         # Public, Auth, Dashboard, Studio, Job, Gallery, ...
│   │   └── Admin/
│   ├── Validation/          # Validator
│   ├── Middleware/
│   └── Views/               # layouts/ public/ auth/ app/ admin/ partials/
├── routes/                  # web.php, api.php (explicit route tables)
├── database/
│   ├── schema.sql           # full InnoDB / utf8mb4 schema
│   ├── seeds/reference.sql  # roles, permissions, plans, base settings
│   └── migrations/001_baseline.sql
├── install/Installer.php    # shared web/CLI installer logic
├── scripts/
│   ├── install.php          # CLI installer
│   ├── seed_demo.php
│   └── cron/{worker,cleanup}.php
├── storage/
│   ├── private/             # generated assets (NOT web-accessible; streamed by PHP)
│   └── logs/
├── tests/                   # unit + integration suite and runner
├── docs/                    # DESIGN.md, deployment.md, api.md, release_checklist.md
└── config/
```

## 6. Database design

See `docs/DESIGN.md` for the page map, ER summary, table dictionary and role matrix. Key tables: `users`, `roles`, `permissions`, `role_permissions`, `user_roles`, `sessions`, `password_reset_tokens`, `workspaces`, `plans`, `subscriptions`, `payment_transactions`, `credit_ledger`, `image_projects`, `image_jobs`, `generated_assets`, `asset_variants`, `collections`, `collection_assets`, `moderation_events`, `settings`, `audit_logs`, `notifications`, `job_queue`, `webhook_events`, `rate_limits`.

- Money: `DECIMAL(10,2)`; credits: signed `INT` ledger entries (no mutable balance column).
- Timestamps: `UTC_TIMESTAMP()`; application timezone UTC by default.
- Migrations: `database/migrations/001_baseline.sql` mirrors `schema.sql`; apply changes as numbered files and document them in `docs/deployment.md`.

## 7. Queue processing

- **Cron (recommended):** `* * * * * cd /path/to/ai-image-generator && php scripts/cron/worker.php >> storage/logs/cron.log 2>&1`
- **Housekeeping (daily):** `30 3 * * * cd /path/to/ai-image-generator && php scripts/cron/cleanup.php >> storage/logs/cron.log 2>&1`
- **No-cron shared hosting:** the studio page calls the rate-limited `POST /api/internal/tickle` endpoint, which drains a small batch per request; sandbox jobs also process inline on submit.

## 8. Testing

```bash
php tests/run.php
```

The runner: (1) `php -l` on every PHP file under `app/ public/ scripts/ install/ tests/`, (2) unit tests (validator, crypto, moderation keywords, quota dimensions, password hashing), (3) the MySQL integration lifecycle suite against `ai_test` (rebuilds the database and exercises the mandatory acceptance cases). Exact output is recorded in `tests/results.md`; manual UI checks in `tests/manual_qa.md`.

## 9. Backup and release checklist

See `docs/release_checklist.md` for the step-by-step backup/restore procedure, pre-release checks (installer lock, disabled debug, removed demo data, HTTPS headers, cron logs) and rollback notes.

## 10. Known limitations (honest status)

- **No real image provider output by default.** Sandbox placeholders are labeled; OpenAI adapter requires a key and external network access and has not been billed-tested against a live account.
- **Payments are not live.** Plans and ledger logic are complete; checkout and webhook handling exist but the gateway reports “not configured”; no card data is collected.
- **Email uses log transport** by default; configure SMTP/mail transport before production password resets.
- **No horizontal queue scaling**; one-file-lock worker batch model suits small/medium usage; heavy provider workloads need a dedicated queue runner.
- **PHP 8.1 used in the build environment**; code avoids 8.3-only syntax, but production should target 8.3+ per the brief.
- Search, bulk tagging, social sharing and image-editing tools are out of scope for this release.

## 11. Prioritized roadmap

1. Live provider adapter hardening (retries, timeouts, size quotas, usage dashboards) and real provider acceptance tests with recorded fixtures.
2. Real payment provider integration (Stripe-style webhook completion, invoice emails, proration) behind the existing ledger.
3. SMTP queue mailer, email verification, stronger password-policy UI.
4. Multi-asset batches, aspect-ratio presets library, prompt history search and bulk collections.
5. Background queue daemon (Redis/Beanstalk) and object storage (S3-compatible) driver.
6. Accessibility audit pass, i18n framework, and admin analytics charts.

## 12. Documentation index

- `docs/DESIGN.md` — scope, page/route map, data model, role matrix, phases, acceptance trace.
- `docs/deployment.md` — Apache/Nginx, HTTPS, cPanel/shared hosting, cron, hardening.
- `docs/api.md` — HTTP route reference, JSON envelope, permission matrix, error codes.
- `docs/release_checklist.md` — release, backup/restore and rollback checklist.
- `tests/results.md`, `tests/manual_qa.md` — automated results and manual QA record.

---

## Demo & pricing note

A static preview page lives in `demo/index.html` (GitHub Pages: https://shubhamgautambagde.github.io/ai-image-generator/demo/). It is a demo only — the full PHP + MySQL app needs its own hosting. Plan seed prices are in INR: Free ₹0, Pro ₹999/month, Studio ₹2,499/month.
