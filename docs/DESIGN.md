# AI Image Generator — Technical Design Document

> Companion to `005-AI-Image-Generator.md` (implementation brief). This document is the
> **Phase 1 (Discovery)** deliverable: product scope, page map, data model, role matrix,
> state transitions, and phased plan. All code lives under the project root described in
> the brief (section 5). Stack: Core PHP 8.1+ (tested on 8.1; recommended 8.3+),
> MySQL 8 / MariaDB 10.6+, HTML5, native CSS3, vanilla ES6 JavaScript, PDO prepared statements.

---

## 1. Product scope

### 1.1 In scope (MVP)

| Module | MVP behavior |
|---|---|
| Prompt composer | Structured form: free-text prompt, negative prompt, style preset, aspect ratio, resolution preset, seed (optional). Client-side validation; server-side authoritative validation. |
| Style & aspect controls | Preset styles (none, photographic, illustration, oil, watercolor, pixel, neon, sketch); aspects 1:1, 3:4, 4:3, 16:9, 9:16; max size enforced by plan quota. |
| Generation queue | Jobs with lifecycle `queued → processing → succeeded / failed / rejected / cancelled`; visible progress to owner; admin sees global queue and service alerts. |
| Private galleries | Per-user gallery of own approved assets; filter by style, aspect, date, favorites; pagination; search by prompt text. |
| Favorites & variations | Favorite toggle; "create variation" clones job with prompt modifier (e.g. `variation: ` suffix) and new seed; variation records parent asset. |
| Download options | Download original PNG/JPEG; server enforces MIME/dimension whitelist and ownership; download counter; generated at safe private path, streamed, never web-served. |
| Moderation & quota dashboard | Rule-based local moderation + provider moderation field when connected; rejected output quarantined (hidden from gallery, visible to admins); per-user quota/credit usage and admin dashboard. |
| Accounts & billing skeleton | Registration/login/logout/password reset; free plan quota; plan comparison page; credit ledger history; payment gateway **disabled state** until an owner-selected gateway + keys are configured (no fake transactions). |
| Admin area | Dashboard metrics, user management, job queue oversight, moderation review, provider/connection settings, plan & quota settings, audit log. |

### 1.2 Explicitly out of scope (documented limitations)

- Real third-party model output when no API key is configured. The build ships a clearly
  labeled **local sandbox renderer** (GD procedural placeholder, watermarked "SANDBOX
  PREVIEW — NOT AI OUTPUT") so the full workflow runs without credentials; it never
  pretends to be a provider result.
- Real payment capture. `DisabledGateway` + webhook verification skeleton only;
  hosted-checkout integration is a documented backlog item per chosen gateway.
- Team workspaces multi-admin collaboration beyond data model: every record is scoped to
  an owner workspace; membership table exists but MVP ships owner-only access checks.
- Native mobile apps, email marketing, public community feed, public asset sharing links.

### 1.3 Key assumptions (recorded, not overpromised)

1. One registered user = one personal workspace (`workspaces.owner_id = users.id`).
2. Guests may read public pages only; generation requires an account (creates history,
   enables quota accounting; the brief permits optional accounts but quota/credits and
   private persistence make auth the safe default).
3. Provider adapter shipped: OpenAI Images-compatible (`images/generations`) HTTPS API.
   Other providers are adapter backlog; connection test and disabled state covered.
4. Time is stored UTC (`TIMESTAMP UTC`); display timezone comes from user settings,
   default `UTC`.
5. Billing model: free tier with monthly credit allowance; paid plans configurable in
   admin (name, monthly price, currency, credit quota, max dimensions). Prices stored
   `DECIMAL(10,2)` with separate `currency_code CHAR(3)`.

---

## 2. Page map, menus and permissions

### 2.1 Route table (method, path, auth, permission, purpose)

| Method | Path | Auth | Permission | View / action |
|---|---|---|---|---|
| GET | `/` | guest | — | Landing page (public) |
| GET | `/features` | guest | — | Feature overview |
| GET | `/pricing` | guest | — | Plan comparison, CTA to register |
| GET | `/faq` | guest | — | FAQ accordion |
| GET | `/contact` | guest | — | Contact page |
| POST | `/contact` | guest | rate-limited | Submit contact message (stored/email-logged) |
| GET | `/privacy` | guest | — | Placeholder marked "for owner review" |
| GET | `/terms` | guest | — | Placeholder marked "for owner review" |
| GET | `/robots.txt` | guest | — | Sitemap/robots rules |
| GET | `/sitemap.xml` | guest | — | Public pages only |
| GET | `/register` | guest | — | Registration form |
| POST | `/register` | guest | rate-limited | Create account + personal workspace |
| GET | `/login` | guest | — | Login form |
| POST | `/login` | guest | rate-limited | Authenticate, rotate session |
| POST | `/logout` | any | CSRF | Destroy session |
| GET | `/forgot-password` | guest | — | Request reset token |
| POST | `/forgot-password` | guest | rate-limited | Issue reset token (logged/emailed) |
| GET | `/reset-password?token=` | guest | — | Reset form (validates token) |
| POST | `/reset-password` | guest | rate-limited | Set new password, invalidate tokens |
| GET | `/dashboard` | member | — | Metrics from real DB data |
| GET | `/studio` | member | — | Prompt composer + recent jobs |
| POST | `/api/jobs` | member | CSRF, quota | Create project + queued job, reserve credits |
| GET | `/api/jobs/{id}` | owner | — | Poll job status/progress (JSON) |
| GET | `/jobs` | member | — | User's generation queue list |
| GET | `/jobs/{id}` | owner | — | Job detail + progress + result |
| POST | `/api/jobs/{id}/retry` | owner | — | Retry failed job; no double charge when refunded |
| GET | `/gallery` | member | — | Private gallery; filters, search, pagination |
| GET | `/gallery/{id}` | owner | — | Asset detail, metadata, moderation status |
| POST | `/api/assets/{id}/favorite` | owner | CSRF | Toggle favorite |
| POST | `/api/assets/{id}/variation` | owner | CSRF, quota | Queue a variation job |
| GET | `/download/{id}` | owner | — | Stream asset (ownership + MIME/dimension check) |
| GET | `/collections` | member | — | Collections list |
| POST | `/collections` | member | CSRF | Create collection |
| POST | `/collections/{id}/items` | owner | CSRF | Add asset to collection |
| DELETE | `/collections/{id}` | owner | CSRF | Delete empty/owner collection |
| GET | `/billing` | member | — | Plan, credit balance, ledger history |
| GET | `/account` | member | — | Profile settings (name, email, timezone, locale) |
| POST | `/account` | member | CSRF | Update profile |
| GET | `/account/security` | member | — | Change password, active sessions list |
| POST | `/account/security/password` | member | CSRF | Change password, rotate others |
| POST | `/account/export` | member | CSRF | Request data export (email/archive link logged) |
| POST | `/account/delete` | member | CSRF, confirm | Schedule account deletion (soft status + retention) |
| GET | `/admin` | admin | `admin.view` | Operational dashboard |
| GET | `/admin/users` | admin | `admin.users` | User table, filters |
| POST | `/admin/users/{id}/status` | admin | `admin.users` | Suspend/activate (never delete directly) |
| GET | `/admin/jobs` | admin | `admin.jobs` | Queue oversight, retry, cancel |
| GET | `/admin/moderation` | admin | `admin.moderation` | Quarantined/pending review list |
| POST | `/admin/moderation/{id}/decision` | admin | `admin.moderation` | Approve / reject (quarantine) |
| GET | `/admin/settings` | admin | `admin.settings` | Brand, quota, provider keys, gateway config |
| POST | `/admin/settings/provider/test` | admin | `admin.settings` | Connection test (redacted result) |
| GET | `/admin/plans` | admin | `admin.plans` | Plan CRUD (prices, credits, limits) |
| GET | `/admin/audit` | admin | `admin.audit` | Audit log with filters |
| POST | `/webhooks/gateway` | — | signature verify | Payment webhook receiver (no-op unless configured) |
| CLI | `scripts/cron/worker.php` | CLI | — | Drain queue; process due jobs |
| CLI | `scripts/cron/cleanup.php` | CLI | — | Retention cleanup of expired tokens/logs/tmp |

### 2.2 Navigation

- **Public header:** Logo, Features, Pricing, FAQ, Contact, Login / Register.
- **App header (member):** Studio, Gallery, Jobs, Collections, Billing; user menu
  (Account, Security, Logout).
- **Admin sidebar:** Dashboard, Users, Jobs, Moderation, Plans, Settings, Audit.
- Public and authenticated layouts are separate templates; admin uses a third layout.

### 2.3 State transitions (jobs)

```
queued ──worker pick up──▶ processing ──success────────────▶ succeeded
  │                           │                                   │
  │                           ├──moderation reject──▶ rejected (quarantined assets)
  │                           └──provider/network fail──▶ failed
  │                                                          │
  └──owner/admin cancel────▶ cancelled                      └──retry──▶ queued (credit rule:
     (queued only)                                                refunded jobs charge again
                                                                  atomically; charged jobs
                                                                  retry without new charge)
```

**Asset moderation states:** `pending → approved | quarantined`. Only `approved` assets
appear in owner gallery; quarantined assets render for admins with warning chrome.

**Credit ledger event types:** `reserve` (job queued), `charge` (job succeeded),
`refund` (job failed/rejected/cancelled while reserved), `grant` (plan signup/top-up),
`adjust` (admin manual). Balance = sum; quota check uses a row-locked transaction to
prevent races.

---

## 3. Data model (MySQL 8 / InnoDB / utf8mb4)

### 3.1 Entity relationship summary

- `users 1—1 workspaces` (personal); `workspaces 1—n image_projects`
- `users 1—n image_projects`; `image_projects 1—n image_jobs`
- `image_jobs 1—1 generated_assets` (success); `generated_assets 0—n asset_variants`
  (self-referential: `asset_variants.parent_asset_id`, `asset_variants.child_asset_id`)
- `users n—m generated_assets` via favorites (`asset_favorites`) and collections pivot
  `collection_assets`
- `generated_assets 1—n moderation_events`; `image_jobs 1—n moderation_events`
- `users 1—n credit_ledger`; `plans 1—n subscriptions`; `subscriptions 1—n payment_transactions`
- `users n—m roles` via `user_roles`; `roles n—m permissions` via `role_permissions`
- `webhook_events`, `job_queue`, `audit_logs`, `notifications`, `settings`,
  `password_reset_tokens`, `sessions` are supporting/shared tables.

### 3.2 Table dictionary (key columns)

| Table | Purpose | Key columns / statuses |
|---|---|---|
| `users` | Accounts | `id, email unique, password_hash, full_name, status(active/suspended/deleted), timezone, locale, created_at, last_login_at` |
| `roles` | RBAC roles | `id, slug(guest/member/admin), name` |
| `permissions` | Permission catalogue | `id, slug, description` |
| `role_permissions` | Grant map | `role_id, permission_id` PK pair |
| `user_roles` | Assignment | `user_id, role_id` PK pair |
| `sessions` | DB session store | `id(=session id), user_id, ip, ua, expires_at`; garbage collected |
| `password_reset_tokens` | Reset flow | `id, user_id, token_hash, expires_at, used_at` |
| `workspaces` | Owner scope | `id, owner_user_id unique, name, plan_id, created_at` |
| `plans` | Monetization catalogue | `id, slug, name, price_monthly DECIMAL(10,2), currency_code CHAR(3), monthly_credits INT, max_aspect JSON?, enabled, sort` |
| `subscriptions` | Current entitlement | `id, user_id, plan_id, status(active/past_due/cancelled), current_period_end, cancelled_at` |
| `payment_transactions` | Ledger of payments | `id, user_id, provider, provider_ref, amount DECIMAL(10,2), currency_code, status(pending/succeeded/failed/refunded), raw_payload_hash, created_at`; **no card data** |
| `credit_ledger` | Credit movements | `id, user_id, job_id nullable, event_type, amount INT(signed), balance_after INT, reason, created_at` |
| `image_projects` | Prompt compositions | `id, workspace_id, user_id, title, prompt_text, negative_prompt, style, aspect_ratio, resolution, seed nullable, status(draft/queued/done/failed), created_at` |
| `image_jobs` | Generation jobs | `id, project_id, user_id, provider, provider_job_id nullable, status, attempts INT, reserved_credits INT, error_code, error_message, queued_at, started_at, finished_at` |
| `generated_assets` | Results | `id, job_id, user_id, project_id, storage_path, original_name, mime_type, width, height, file_size, moderation_status(pending/approved/quarantined), is_favorite, downloads_count, checksum, created_at` |
| `asset_variants` | Variation links | `id, parent_asset_id, child_asset_id, prompt_modifier, created_at`; unique pair |
| `collections` | User groups | `id, user_id, name, visibility(private), created_at` |
| `collection_assets` | Pivot | `collection_id, asset_id, added_at` PK pair |
| `moderation_events` | Audit of moderation | `id, asset_id nullable, job_id nullable, rule_name, verdict(approve/reject/review_required), reason, actor_user_id nullable, created_at` |
| `settings` | Config (brand, quotas, provider) | `key, value, type, group, updated_at`; secrets stored encrypted-at-rest via `APP_KEY` |
| `audit_logs` | Security/business audit | `id, actor_user_id nullable, action, subject_type, subject_id, ip, detail JSON, created_at` |
| `notifications` | In-app messages | `id, user_id, type, title, body, read_at, created_at` |
| `job_queue` | Generic queue (emails, retries) | `id, queue, payload JSON, run_after, attempts, locked_until, last_error, created_at` |
| `webhook_events` | Idempotency for provider/gateway callbacks | `id, provider, event_ref unique, payload_hash, status, received_at, processed_at` |

### 3.3 Indexing and integrity rules

- Foreign keys on all parent-child relations; `ON DELETE RESTRICT` for records with
  history; soft status (`deleted`) for users/collections instead of destructive deletes.
- Indexes: `(user_id, status, created_at)` on jobs/assets; `(workspace_id, created_at)`
  on projects; unique `(parent_asset_id, child_asset_id)`; unique `event_ref` on webhooks.
- Money: `DECIMAL(10,2)` + `currency_code`; credits: signed `INT` ledger entries.
- All ownership queries carry `user_id = :currentUserId` (workspace-derived); IDOR checks
  centralized in repository `assertOwner()`.

---

## 4. Role & permission matrix

| Capability | guest | member | admin |
|---|---|---|---|
| View public pages, pricing, FAQ, contact | ✅ | ✅ | ✅ |
| Register, login, reset own password | ✅ | — | — |
| Create jobs, consume quota, view own gallery | ❌ | ✅ | ✅ |
| Favorite, vary, download own assets, manage own collections | ❌ | ✅ | ✅ |
| View own billing/ledger, request export, delete own account | ❌ | ✅ | ✅ |
| View any user/job/asset for moderation | ❌ | ❌ | ✅ (no private profile export beyond needed fields) |
| Retry/cancel any job; quarantine/approve assets | ❌ | own jobs only | ✅ |
| Manage users (suspend/activate), plans, provider keys, quotas | ❌ | ❌ | ✅ |
| Read audit log; test provider connection; purge old queue rows | ❌ | ❌ | ✅ |

Permission slugs: `dashboard.view`, `jobs.create`, `jobs.retry.own`, `gallery.view.own`,
`assets.download.own`, `collections.manage.own`, `billing.view.own`,
`account.manage.own`, `admin.view`, `admin.users`, `admin.jobs`, `admin.moderation`,
`admin.settings`, `admin.plans`, `admin.audit`. Middleware enforces permission per route;
object-level ownership checked in the service layer.

---

## 5. Architecture and request flow

```
Browser ──HTTPS──▶ public/index.php (front controller, .htaccess rewrites)
                      ├─ Bootstrap: config, environment, error handling, DB PDO
                      ├─ Middleware stack: security headers → session → CSRF → auth → permission
                      ├─ Router (routes/web.php + routes/api.php) → Controller
                      ├─ Services (Job, Quota, Provider, Moderation, Storage, Billing)
                      ├─ Models/Repositories (PDO, prepared statements)
                      └─ Views (server-rendered PHP templates + layout; progressive JS)
Storage: storage/private/... outside web root; assets streamed via authenticated download route.
```

- State-changing browser routes require CSRF token; JSON routes require same token via
  `X-CSRF-Token` header from Fetch.
- Provider secrets live in `settings` (encrypted), never in browser JS; logs redact keys.
- Worker: `scripts/cron/worker.php` runs every minute via cron; shared hosts without cron
  can rely on the rate-limited `POST /api/internal/tickle` invoked by the studio page,
  which drains a few queued jobs per request (documented fallback).

---

## 6. Implementation phases (mapped to brief §11)

1. **Discovery** — this document; environment/extension checklist; assumptions log.
2. **Foundation** — skeleton, bootstrap, DB layer, sessions/auth, RBAC middleware, installer.
3. **Interface** — public/app/admin layouts, CSS design system, shared form/table/flash partials.
4. **Core product** — studio, queue, jobs, gallery, favorites, variations, download, collections; end-to-end happy/failure paths.
5. **Integrations & jobs** — provider adapter + connection test, sandbox renderer, worker/tickle, webhook idempotency, retry/backoff, disabled states.
6. **Commercial ops** — plans, ledger, quota enforcement, disabled gateway + webhook skeleton, billing page.
7. **Quality** — `php -l`, native PHP test suite against MySQL, acceptance cases (§12), responsive/accessibility pass, security fixtures.
8. **Release** — README, install guide (cPanel + manual), cron guide, backup/restore checklist, known limitations, version tag.
9. **Backlog** — ranked upgrade list (real gateway, extra providers, team roles, public sharing, email digest).

## 7. Mandatory acceptance cases — design trace

| Brief §12 case | Implementation point |
|---|---|
| Retry failed provider jobs without double charging | `JobService::retry()`: if latest ledger row for job is `refund`, new `reserve` occurs inside one locked transaction; otherwise existing reservation is reused; `credit_ledger` rows auditable. |
| Quarantine rejected output | Moderation verdict `reject` sets `generated_assets.moderation_status = quarantined`; gallery query filters `approved`; admin route renders quarantined items; `moderation_events` row written. |
| Deny other-user gallery access | `AssetRepository::assertOwner()` + middleware; `/gallery/{id}`, `/download/{id}`, variation/favorite endpoints return 403; tested with second user fixture. |
| Validate MIME and dimensions | `StorageService::store()` uses `finfo` + `getimagesize()`; allowed list `image/png, image/jpeg, image/webp`; rejects SVG/HTML/executable; records width/height; download route revalidates header vs DB record. |
