# API and Role Reference

## 1. Conventions

- Base URL: the application root (e.g. `https://your-domain.example`).
- HTML pages use form posts with the hidden field `csrf_token` (rendered by `Csrf::field()`).
- JSON/Fetch endpoints accept the CSRF token either as body field `csrf_token` or header **`X-CSRF-Token`** (case-insensitive).
- Authenticated endpoints rely on the session cookie (`PFSESSID`, `HttpOnly`, `SameSite=Lax`); there is no public token API in this release.
- JSON envelope:

```json
{ "ok": true,  "data": { }, "message": "..." }
{ "ok": false, "error": { "code": "validation", "message": "..." }, "data": null }
```

- Status codes: `200` OK, `302` browser redirect, `401` unauthenticated (JSON), `403` forbidden, `404` not found, `419` CSRF invalid (JSON), `422` validation/business rule, `500` server error.
- All database access uses PDO prepared statements; user output is escaped at the view layer.

## 2. JSON endpoints (`routes/api.php`)

| Method | Path | Auth | Permission | Purpose / input |
|---|---|---|---|---|
| POST | `/api/jobs` | yes | `jobs.create` | Submit a generation job. JSON/form: `prompt_text` (required, ≤500), `style`, `aspect_ratio` (`1:1`,`3:4`,`4:3`,`16:9`,`9:16`), `resolution` (plan max enforced), `project_title?` |
| GET | `/api/jobs/{id}` | yes | owner | Poll job status/progress; includes asset payload when ready |
| POST | `/api/jobs/{id}/retry` | yes | `jobs.retry.own` | Re-queue a failed/rejected job; recharges a credit only after the previous reservation was refunded |
| POST | `/api/jobs/{id}/cancel` | yes | owner | Cancel a queued job and refund its reserved credit |
| POST | `/api/assets/{id}/favorite` | yes | `assets.favorite.own` | Toggle favorite; returns `{favorite: bool}` |
| POST | `/api/assets/{id}/variation` | yes | `assets.variation.own` | Queue a variation; body `modifier` (≤255); returns new `job_id` and `parent_asset_id` |
| POST | `/api/internal/tickle` | yes | — | Host without cron: drain a small batch (rate-limited) |
| POST | `/webhooks/gateway` | no (signature) | — | Payment provider webhook; verifies `X-Signature` HMAC and dedupes on `(provider, event_ref)`; returns `gateway_disabled` when no gateway is configured |

### Job payload (`data.job`)

```json
{
  "id": 2,
  "status": "succeeded",
  "progress": 100,
  "prompt": "Smoke test harbor at golden hour",
  "error": "",
  "provider": "sandbox",
  "queued_at": "2026-12-22 07:04:06",
  "asset": {
    "id": 2,
    "url": "/download/2",
    "width": 1024, "height": 1024,
    "mime": "image/png",
    "favorite": false
  }
}
```

`status`: `queued | processing | succeeded | failed | rejected | cancelled`. Progress values are client-side hints (12 queued, 55 processing, 100 succeeded).

## 3. Key browser routes (`routes/web.php`)

Public: `GET /`, `/features`, `/pricing`, `/faq`, `/contact`, `/privacy`, `/terms`, `/robots.txt`, `/sitemap.xml`; `POST /contact` (CSRF).

Auth: `GET/POST /register`, `GET/POST /login`, `POST /logout`, `GET/POST /forgot-password`, `GET/POST /reset-password`.

Member app:

| Route | Permission |
|---|---|
| `GET /dashboard` | authenticated |
| `GET /studio` | `jobs.create` |
| `GET /jobs`, `GET /jobs/{id}` | authenticated |
| `POST /jobs/{id}/retry`, `POST /jobs/{id}/cancel` | owner |
| `GET /gallery`, `GET /gallery/{id}` | `gallery.view.own` |
| `GET /download/{id}`, `GET /preview/{id}` | `assets.download.own` |
| `GET/POST /collections`, `POST /collections/{id}/items`, `DELETE /collections/{id}` | `collections.manage.own` |
| `GET /billing`, `POST /billing/activate` | `billing.view.own` |
| `GET/POST /account`, `GET /account/security`, `POST /account/security/password`, `POST /account/export`, `POST /account/delete` | `account.manage.own` |

Admin:

| Route | Permission |
|---|---|
| `GET /admin` | `admin.view` |
| `GET /admin/users`, `POST /admin/users/{id}/status` | `admin.users` |
| `GET /admin/jobs`, `POST /admin/jobs/{id}/retry`, `POST /admin/jobs/{id}/cancel` | `admin.jobs` |
| `GET /admin/moderation`, `GET /admin/assets/{id}/preview`, `POST /admin/moderation/{id}/decision` | `admin.moderation` |
| `GET /admin/settings`, `POST /admin/settings`, `POST /admin/settings/provider/test` | `admin.settings` |
| `GET /admin/plans`, `POST /admin/plans/{id}` | `admin.plans` |
| `GET /admin/audit` | `admin.audit` |

## 4. Role and permission matrix

| Slug | Guest | Member | Admin |
|---|:-:|:-:|:-:|
| View public pages, FAQ, pricing, contact | ✅ | ✅ | ✅ |
| Register / login / password reset | ✅ | — | — |
| `dashboard.view` | ❌ | ✅ | ✅ |
| `jobs.create` | ❌ | ✅ | ✅ |
| `jobs.retry.own` | ❌ | own records | own + any |
| `gallery.view.own` | ❌ | own records | all (via moderation) |
| `assets.download.own` | ❌ | own records | preview moderation queue |
| `assets.favorite.own` | ❌ | own records | ✅ |
| `assets.variation.own` | ❌ | own records | ✅ |
| `collections.manage.own` | ❌ | own records | ✅ |
| `billing.view.own` | ❌ | ✅ | ✅ |
| `account.manage.own` | ❌ | own account | own account |
| `admin.view` / `admin.users` | ❌ | ❌ | ✅ |
| `admin.jobs` | ❌ | ❌ | ✅ |
| `admin.moderation` | ❌ | ❌ | ✅ |
| `admin.settings` / `admin.plans` | ❌ | ❌ | ✅ |
| `admin.audit` | ❌ | ❌ | ✅ |

Ownership checks are performed in the repositories (`findOwned($id, $userId)`) as well as the route permission layer; a missing record returns 404 instead of 403 to avoid existence leakage.

## 5. Business-rule error codes

| Code | Meaning |
|---|---|
| `csrf_invalid` | CSRF token missing/expired (419) |
| `unauthenticated` | Session required (401 JSON) |
| `forbidden` | Authenticated but lacking permission (403) |
| `not_found` | Record missing, deleted, or not owned |
| `validation` | Invalid field values; `data` carries field messages (422) |
| `quota` | Insufficient credit balance for submit/retry |
| `invalid_state` | Transition not allowed from current job status |
| `provider_not_configured` | Adapter enabled but no key; job fails honestly without fabricating output |
| `gateway_disabled` | Payment webhook received but gateway not configured |
| `bad_signature` | Webhook HMAC verification failed |
| `unknown_provider` / `connection_failed` | Admin provider test: unknown adapter or network/credential failure |
| `system` | Unexpected internal error; details in `storage/logs/` |

## 6. Provider adapter contract

`app/Services/Provider/ProviderInterface.php`:

- `key(): string` — adapter identifier.
- `isConfigured(): bool`.
- `test(): array` — connectivity/credential report (never throws a fake success).
- `generate(array $job, array $spec): array` — returns `['path' => ..., 'mime' => ..., 'width' => ..., 'height' => ..., 'provider_ref' => null]` or throws with a business code.

`SandboxProvider` draws a labeled PNG locally with GD; `OpenAiImagesProvider` calls `{openai_base}/images/generations` with TLS verification and a timeout; unconfigured it reports `provider_not_configured`.

## 7. Webhook security

- Method `POST`, JSON body, header `X-Signature: sha256=...` computed over the raw body with the gateway secret.
- Replay protection: unique `(provider, event_ref)` enforced in `webhook_events`.
- Completion transitions credit grants only after signature verification; a disabled gateway rejects with `gateway_disabled` and records an audit entry.
