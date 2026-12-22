<div align="center">

# 🖼️ PixelForge — AI Image Generator

### Type a prompt. Forge the image.

A self-hosted, prompt-based AI image generation studio — queued generation with
progress polling, a private gallery with favorites and collections, variations,
credit-based plans with automatic refunds, built-in moderation, and a full admin
console. Plain PHP + MySQL, no framework, no build step.

[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL 8 / MariaDB](https://img.shields.io/badge/MySQL-8%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Live Demo](https://img.shields.io/badge/Live%20Demo-Try%20it%20now-2ea44f)](https://shubhamgautambagde.github.io/ai-image-generator/demo/)
[![No framework](https://img.shields.io/badge/Framework-None%20%C2%B7%20Vanilla%20JS-f7df1e)](#-tech-stack)

</div>

---

## 🚀 Live Demo

### 👉 [**Try the interactive demo**](https://shubhamgautambagde.github.io/ai-image-generator/demo/)

A working interactive demo — try the tools in your browser: write a prompt, pick a
style (Photoreal, Illustration, Anime, 3D Render) and aspect ratio (16:9, 1:1, 9:16,
4:3), generate preview artwork, and build your own gallery with favorites. No
sign-up, nothing to install.

> The demo is a static page (`demo/index.html`) that runs entirely in your browser.
> The full PHP + MySQL application runs on your own hosting — see [Installation](#-installation).

---

## ✨ Features

### 🎨 Prompt studio & queued generation
- Prompt, style, aspect ratio and resolution controls, with per-plan max-resolution enforcement
- Job lifecycle: queued → processing → succeeded / failed / rejected / cancelled, with progress polling, retry, and cancel-with-refund
- Variations generated from an existing asset

### 🖼️ Private gallery
- Per-user gallery with asset detail and inline preview
- Authenticated downloads (attachment/inline) — assets are streamed by PHP from private storage, never web-accessible
- Favorites and collections with add/remove

### 💳 Credits & plans
- Signed credit ledger: reserve −1 on submit, charge on success, **automatic +1 refund on failure, rejection or cancel**
- Free / Pro / Studio plans, signup grant, quota dashboard and usage history
- Activation records `payment_captured = false` until a verified gateway webhook

### 🛡️ Moderation built in
- Keyword policy check rejects disallowed prompts *before* any credit is spent
- Asset moderation states (`pending / approved / quarantined`) with admin approve/quarantine decisions and audit events

### 👤 Accounts & admin
- Register, login/logout, forgot/reset password (hashed tokens with TTL), session regeneration, login rate limiting, profile, password change, data-export and account-deletion requests
- Admin: dashboard totals, user suspend/activate, job retry/cancel, moderation queue, provider test connection, settings with encrypted secrets, plan editor, audit log
- Public site included: home, features, pricing, FAQ, contact, privacy, terms, `robots.txt`, `sitemap.xml`

---

## 🛠 Tech Stack

| Layer | Technology |
|---|---|
| Backend | Plain PHP 8.1+ (8.3 recommended), no framework, no Composer |
| Database | MySQL 8 / MariaDB 10.6+, InnoDB, `utf8mb4`, PDO prepared statements |
| Frontend | Semantic HTML5, native CSS3, vanilla ES6 JavaScript |
| Providers | Built-in labeled sandbox provider (GD) + OpenAI Images adapter (cURL), disabled without a key |
| Jobs | Cron queue worker + housekeeping; optional no-cron drain endpoint for shared hosting |
| Hosting | Apache `mod_rewrite` or Nginx; cPanel/shared-hosting friendly |

---

## 💰 Pricing

Default plan catalogue, priced in ₹ and editable any time in the admin plan editor:

|  | **Free** | **Pro** ⭐ Most popular | **Studio** |
|---|---|---|---|
| Price | **₹0** / month | **₹999** / month | **₹2,499** / month |
| Credits | 20 / month | 300 / month | 900 / month |
| Max image size | 1024 px | 1536 px | 2048 px |
| Extras | Private gallery, favorites & variations, auto-refund on failed jobs | Collections & variations, quota dashboard & ledger, priority queue, email support | Everything in Pro, room for heavy daily output, priority support |

---

## 📦 Installation

### Requirements
- PHP **8.1+** (8.3 recommended; code keeps 8.1-compatible syntax) with extensions:
  `pdo_mysql`, `gd`, `curl`, `mbstring`, `json`, `fileinfo`, `openssl`
  (optional: `intl` for native currency formatting, with a safe fallback)
- MySQL 8.0+ or MariaDB 10.6+, InnoDB, `utf8mb4`
- Apache `mod_rewrite` (provided `.htaccess`) or Nginx equivalent (see `docs/deployment.md`)
- Writable: `storage/private/`, `storage/logs/`, `config/` (installer only)

### Quick start (CLI)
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

**Web wizard:** visit `/install.php` after uploading files. It checks PHP
version/extensions, DB connectivity and writable storage, imports the schema,
creates the administrator and writes `install/.lock`. After a successful install
the wizard returns **403** until the lock file is intentionally removed.

`php scripts/seed_demo.php` creates `demo@example.test` with a randomly generated
password printed once (fictional data only; delete the account before any public
deployment). The admin created by the installer is the first `admin` role user.

### Configuration (no secrets in git)
- `config/config.default.php` — non-secret defaults, safe to commit
- `config/config.example.php` — template for `config/env.php` (no real secrets)
- `config/env.php` — **generated by the installer, never committed**; holds DB credentials, `app_key` and encrypted provider secrets. `chmod 600`.

Provider keys are stored in the `settings` table with the `secret=1` flag and
encrypted at rest (AES-256-CBC + HMAC-SHA256); logs redact secret values.

### Queue processing
- **Cron (recommended):** `* * * * * cd /path/to/ai-image-generator && php scripts/cron/worker.php >> storage/logs/cron.log 2>&1`
- **Housekeeping (daily):** `30 3 * * * cd /path/to/ai-image-generator && php scripts/cron/cleanup.php >> storage/logs/cron.log 2>&1`
- **No-cron shared hosting:** the studio page calls the rate-limited `POST /api/internal/tickle` endpoint, which drains a small batch per request; sandbox jobs also process inline on submit.

---

## 🧪 Demo vs. Full App — Honest Limits

- **No real AI images by default.** The built-in `sandbox` provider renders a labeled
  placeholder PNG with GD, always carrying the visible watermark
  `SANDBOX PREVIEW - LOCAL PLACEHOLDER, NOT AI-GENERATED`. The OpenAI Images adapter
  is real cURL code but stays **disabled without a configured key** and never
  fabricates a success. It has not been billed-tested against a live account.
- **Payments are not live.** Plans, subscriptions, ledger and webhook signature
  verification exist, but checkout renders a disabled “gateway not configured” state;
  no real charge can occur without live credentials, and no card data is collected.
- **Email uses log transport by default** — configure SMTP/mail transport before
  production password resets.
- **No horizontal queue scaling** — the one-file-lock worker suits small/medium usage;
  heavy provider workloads need a dedicated queue runner.
- The browser demo generates preview artwork locally in JavaScript; it does not call
  an AI provider and does not save anything server-side.
- Search, bulk tagging, social sharing and image-editing tools are out of scope for this release.

---

## 📁 Project Structure

```
ai-image-generator/
├── public/                  # ONLY directory exposed to the web (document root)
│   ├── index.php            # front controller
│   ├── install.php          # web wizard (locked after install)
│   └── assets/{css,js}/
├── app/
│   ├── Core/                # Application, Router, Database, Csrf, Auth, Crypto, SecurityHeaders…
│   ├── Services/            # Quota, Job, Billing, Moderation, Storage, Export…
│   │   └── Provider/        # ProviderInterface, SandboxProvider, OpenAiImagesProvider, Manager
│   ├── Models/              # PDO repositories (prepared statements)
│   ├── Controllers/         # Public, Auth, Dashboard, Studio, Job, Gallery… + Admin/
│   ├── Validation/          # Validator
│   ├── Middleware/
│   └── Views/               # layouts/ public/ auth/ app/ admin/ partials/
├── routes/                  # web.php, api.php (explicit route tables)
├── database/
│   ├── schema.sql           # full InnoDB / utf8mb4 schema
│   ├── seeds/reference.sql  # roles, permissions, plans, base settings
│   └── migrations/001_baseline.sql
├── demo/index.html          # interactive static demo (GitHub Pages)
├── install/Installer.php    # shared web/CLI installer logic
├── scripts/                 # install.php, seed_demo.php, cron/{worker,cleanup}.php
├── storage/
│   ├── private/             # generated assets (NOT web-accessible; streamed by PHP)
│   └── logs/
├── tests/                   # unit + integration suite and runner
├── docs/                    # DESIGN.md, deployment.md, api.md, release_checklist.md
└── config/
```

Run the tests with `php tests/run.php` (PHP lint, unit tests, and the MySQL
integration lifecycle suite; exact output in `tests/results.md`, manual UI checks
in `tests/manual_qa.md`). Key tables and design notes: `docs/DESIGN.md`.

---

## 🔐 Security Notes

- PDO prepared statements everywhere; per-tenant ownership checks on every asset and job
- CSRF tokens on state-changing requests; passwords via `password_hash`; session regeneration and login rate limiting
- Provider secrets encrypted at rest (AES-256-CBC + HMAC-SHA256), redacted from logs
- CSP, `nosniff`, frame-deny and HSTS headers; file-upload MIME + dimension validation; path-traversal guard
- Moderation keyword check runs before credits are spent; full audit log of admin and moderation actions
- Money in `DECIMAL(10,2)`; credits as signed ledger entries (no mutable balance column)

---

## 🗺️ Owner Setup Checklist & Roadmap

Before charging real users, the owner still needs to:

- [ ] Add a real image-provider API key in Admin → Settings and run the provider test connection
- [ ] Integrate a live payment gateway behind the existing ledger/webhook flow
- [ ] Configure SMTP/mail transport for password resets
- [ ] Delete the demo account, confirm the installer lock, disable debug, serve over HTTPS
- [ ] Schedule worker + housekeeping cron jobs; follow `docs/release_checklist.md` for backup/restore

Roadmap: provider adapter hardening (retries, timeouts, usage dashboards), real
payment integration with invoices/proration, SMTP queue mailer and email
verification, multi-asset batches and prompt-history search, background queue
daemon + object storage, accessibility audit and admin analytics.

Docs: `docs/DESIGN.md` · `docs/deployment.md` · `docs/api.md` · `docs/release_checklist.md`

---

<div align="center">

**Built by Shubham Bagde** · [Live Demo](https://shubhamgautambagde.github.io/ai-image-generator/demo/) · [Source](https://github.com/shubhamgautambagde/ai-image-generator)

</div>
