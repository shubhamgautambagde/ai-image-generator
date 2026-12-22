# Deployment Guide

App: PixelForge AI Image Generator (plain PHP + MySQL, no framework).

## 1. Server requirements

| Component | Requirement |
|---|---|
| PHP | 8.1 minimum; **8.3+ recommended**. Extensions: `pdo_mysql`, `gd`, `curl`, `mbstring`, `json`, `fileinfo`, `openssl`; recommended `intl` |
| Database | MySQL 8.0+ or MariaDB 10.6+, InnoDB, `utf8mb4` / `utf8mb4_unicode_ci` |
| Web server | Apache 2.4 with `mod_rewrite`, or Nginx with PHP-FPM |
| Directories writable | `storage/private/`, `storage/logs/`, `config/` (installer only; lock down after) |
| Network | Outbound HTTPS (port 443) only when the OpenAI provider adapter is enabled |

Verify PHP before installation:

```bash
php -v
php -m | grep -E 'pdo_mysql|gd|curl|mbstring|openssl|fileinfo|json'
```

## 2. Filesystem layout and document root

Upload the project so that **`public/` is the web document root**. All other directories (`app/`, `storage/`, `config/`, `database/`, `install/`, `scripts/`) must live outside the document root or be denied by the web server.

```
/path/to/app/
├── app/ config/ database/ docs/ install/ routes/ scripts/ storage/ tests/
└── public/                 # ← document root points here
    ├── index.php
    ├── install.php
    └── assets/
```

Generated images are stored under `storage/private/` (year/month subdirectories) and streamed through authenticated PHP routes; they are never served by a static URL.

## 3. Apache (shared hosting / cPanel)

`public/.htaccess` is provided. Ensure:

1. `AllowOverride All` for the public directory (or host the app where `.htaccess` is honored).
2. `mod_rewrite` enabled.
3. Document root set to `public/`. On hosts that only allow the domain root to map to `public_html`, upload the app one level up and symlink or copy:

   ```
   public_html -> /path/to/app/public
   ```

   The project-root `.htaccess` denies direct access when narrowing the document root is not possible; `install/.htaccess` and `public/.htaccess` add extra denial rules for `.sql`, `.md`, `.log`, `.lock` and dotfiles.

Recommended VirtualHost:

```apache
<VirtualHost *:443>
    ServerName example.com
    DocumentRoot /path/to/app/public

    <Directory /path/to/app/public>
        AllowOverride All
        Require all granted
        Options -Indexes -ExecCGI
    </Directory>

    # Deny direct access to anything outside public/
    <Directory /path/to/app>
        Require all denied
    </Directory>

    SSLEngine on
    SSLCertificateFile      /etc/ssl/.../fullchain.pem
    SSLCertificateKeyFile   /etc/ssl/.../privkey.pem
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
</VirtualHost>
```

## 4. Nginx + PHP-FPM

```nginx
server {
    listen 443 ssl http2;
    server_name example.com;
    root /path/to/app/public;
    index index.php;

    # Private storage and code are outside root; extra defense in depth:
    location ^~ /storage/ { deny all; return 404; }
    location ~* \.(sql|md|log|lock|json)$ { deny all; return 404; }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    ssl_certificate     /etc/ssl/.../fullchain.pem;
    ssl_certificate_key /etc/ssl/.../privkey.pem;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
}
```

PHP also applies CSP, frame-deny and nosniff headers (`app/Core/SecurityHeaders.php`); the server headers are belt-and-braces.

## 5. cPanel / shared-hosting procedure

1. **PHP version:** Select PHP 8.1+ (prefer 8.3) in *MultiPHP Manager*; enable extensions `pdo_mysql, gd, curl, mbstring, json, fileinfo, openssl`.
2. **Database:** MySQL Databases → create `ai_image_generator`, create user `ai_app` with a strong password, grant **all privileges only on that database** (least privilege). Note the host (often `localhost` or `127.0.0.1`).
3. **Upload files:** Extract the ZIP one level above `public_html`; point the domain document root to the `public/` folder, or symlink `public_html` → `public`.
4. **Permissions:** `storage/private` and `storage/logs` writable (typically `755` / files `644`; PHP runs as the hosting user). `config/env.php` should be `600`.
5. **Run installer:**
   - Browser: `https://domain.example/install.php`, follow the wizard (requirements check → DB credentials → admin account → schema import → lock).
   - CLI alternative: `php scripts/install.php --db-dsn "mysql:host=localhost;dbname=ai_image_generator;charset=utf8mb4" --db-user ai_app --db-pass '...' --admin-email admin@... --admin-password '...'`
6. **HTTPS:** Enable AutoSSL/Let’s Encrypt; redirect HTTP → HTTPS; the app sends HSTS automatically once `HTTPS` is detected.
7. **Cron:** *Cron Jobs* → every minute queue worker, daily cleanup (section 6). Shared hosts without cron can use the `/api/internal/tickle` progressive drain; it is rate-limited and only processes a small batch per request.
8. **Email:** Change `mail.transport` from `log` to `mail` (or an SMTP-ready wrapper) before exposing password reset; verify the from-address.
9. **Provider (optional):** Admin → Settings → enter the OpenAI Images key; it is encrypted at rest. Leave empty to stay in labeled sandbox mode.
10. **Post-install:** Delete `public/install.php` after verification (or rely on `install/.lock`, which already returns 403); remove the demo account; set `app.debug=false`.

### Shared-hosting constraints (stated honestly)

- Long-running provider calls and high queue throughput require a real queue runner; shared PHP-FPM processes timeout (often 30–60 s), so large batches are drained incrementally via cron/tickle.
- Outbound TLS to provider APIs may be blocked on some plans; the admin “Test connection” reports that failure instead of claiming success.
- Object storage (S3) and Redis queues are not included in this release.

## 6. Cron entries

```cron
# Queue worker — every minute
* * * * * cd /path/to/app && php scripts/cron/worker.php >> storage/logs/cron.log 2>&1

# Housekeeping — daily 03:30
30 3 * * * cd /path/to/app && php scripts/cron/cleanup.php >> storage/logs/cron.log 2>&1
```

The worker uses a file lock (`storage/private/tmp/worker.lock`) to avoid overlapping batches; stale locks older than 4 minutes are ignored.

## 7. Applying schema changes / migrations

Baseline: `database/schema.sql`; numbered files under `database/migrations/` apply in filename order. On MySQL:

```bash
mysql -u ai_app -p ai_image_generator < database/migrations/002_your_change.sql
```

Never silently drop tables during an upgrade; take a backup first (see `docs/release_checklist.md`).

## 8. Hardening checklist

- `config/env.php` excluded from VCS and readable only by the web user (`chmod 600`).
- `app.debug=false` in production; errors are logged, never printed.
- `install/.lock` present; `public/install.php` removed if the host allows.
- `storage/private/` not web-reachable; download/preview routes enforce ownership.
- HTTPS only; secure cookie flag applied automatically behind HTTPS.
- Database account scoped to one database; no FILE/SUPER privileges.
- Rotate `app_key` and provider secrets on staff turnover; secrets are encrypted via `Crypto` but the key protects all ciphertext.
