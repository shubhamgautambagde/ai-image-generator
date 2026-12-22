-- =====================================================================
-- AI Image Generator — MySQL 8 / MariaDB 10.6+ baseline schema
-- Engine InnoDB, utf8mb4 / utf8mb4_unicode_ci. All timestamps stored UTC.
-- Money: DECIMAL(10,2) + separate currency_code. Credits: signed INT ledger.
-- Execute as the least-privilege app user:
--   mysql -u app_user -p ai_image_generator < database/schema.sql
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Identity, RBAC, sessions
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email           VARCHAR(190) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  full_name       VARCHAR(120) NOT NULL DEFAULT '',
  status          ENUM('active','suspended','deleted') NOT NULL DEFAULT 'active',
  email_verified_at TIMESTAMP NULL DEFAULT NULL,
  timezone        VARCHAR(64) NOT NULL DEFAULT 'UTC',
  locale          VARCHAR(16) NOT NULL DEFAULT 'en',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  last_login_at   TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
  id          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug        VARCHAR(40) NOT NULL,
  name        VARCHAR(80) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
  id          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug        VARCHAR(80) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_permissions_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id       TINYINT UNSIGNED NOT NULL,
  permission_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  KEY fk_rp_permission (permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, role_id),
  KEY fk_ur_role (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sessions (
  id              VARCHAR(128) NOT NULL,
  user_id         BIGINT UNSIGNED NULL,
  ip              VARCHAR(45) NOT NULL DEFAULT '',
  user_agent      VARCHAR(255) NOT NULL DEFAULT '',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_activity_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  expires_at      INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_sessions_user (user_id),
  KEY idx_sessions_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NOT NULL,
  token_hash VARCHAR(64) NOT NULL,
  expires_at TIMESTAMP NOT NULL,
  used_at    TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reset_token_hash (token_hash),
  KEY idx_reset_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Workspaces, plans, billing skeleton
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS workspaces (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  owner_user_id BIGINT UNSIGNED NOT NULL,
  name          VARCHAR(120) NOT NULL,
  plan_id       SMALLINT UNSIGNED NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_workspace_owner (owner_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plans (
  id               SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug             VARCHAR(40) NOT NULL,
  name             VARCHAR(80) NOT NULL,
  description      VARCHAR(500) NOT NULL DEFAULT '',
  price_monthly    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency_code    CHAR(3) NOT NULL DEFAULT 'INR',
  monthly_credits  INT NOT NULL DEFAULT 0,
  max_dimension    INT NOT NULL DEFAULT 1024,
  enabled          TINYINT(1) NOT NULL DEFAULT 1,
  sort_order       INT NOT NULL DEFAULT 0,
  features         JSON NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_plans_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscriptions (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id             BIGINT UNSIGNED NOT NULL,
  plan_id             SMALLINT UNSIGNED NOT NULL,
  status              ENUM('active','past_due','cancelled') NOT NULL DEFAULT 'active',
  current_period_end  TIMESTAMP NULL DEFAULT NULL,
  cancelled_at        TIMESTAMP NULL DEFAULT NULL,
  created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sub_user (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_transactions (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      BIGINT UNSIGNED NOT NULL,
  provider     VARCHAR(40) NOT NULL DEFAULT 'manual',
  provider_ref VARCHAR(190) NULL,
  amount       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency_code CHAR(3) NOT NULL DEFAULT 'INR',
  status       ENUM('pending','succeeded','failed','refunded') NOT NULL DEFAULT 'pending',
  payload_hash CHAR(64) NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_txn_user (user_id, status),
  UNIQUE KEY uq_txn_provider_ref (provider, provider_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS credit_ledger (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        BIGINT UNSIGNED NOT NULL,
  job_id         BIGINT UNSIGNED NULL,
  event_type     ENUM('reserve','charge','refund','grant','adjust','expire') NOT NULL,
  amount         INT NOT NULL,
  balance_after  INT NOT NULL DEFAULT 0,
  reason         VARCHAR(190) NOT NULL DEFAULT '',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ledger_user (user_id, created_at),
  KEY idx_ledger_job (job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Core product: projects, jobs, assets, variants, collections
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS image_projects (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id    BIGINT UNSIGNED NOT NULL,
  user_id         BIGINT UNSIGNED NOT NULL,
  title           VARCHAR(190) NOT NULL DEFAULT '',
  prompt_text     TEXT NOT NULL,
  negative_prompt TEXT NOT NULL DEFAULT '',
  style           VARCHAR(40) NOT NULL DEFAULT 'none',
  aspect_ratio    VARCHAR(10) NOT NULL DEFAULT '1:1',
  resolution      VARCHAR(10) NOT NULL DEFAULT '1024',
  seed            BIGINT NULL,
  status          ENUM('draft','queued','done','failed') NOT NULL DEFAULT 'draft',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_project_user (user_id, created_at),
  KEY idx_project_workspace (workspace_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS image_jobs (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id     BIGINT UNSIGNED NOT NULL,
  user_id        BIGINT UNSIGNED NOT NULL,
  provider       VARCHAR(30) NOT NULL DEFAULT 'sandbox',
  provider_job_id VARCHAR(190) NULL,
  status         ENUM('queued','processing','succeeded','failed','rejected','cancelled') NOT NULL DEFAULT 'queued',
  attempts       INT NOT NULL DEFAULT 0,
  reserved_credits INT NOT NULL DEFAULT 0,
  parent_asset_id BIGINT UNSIGNED NULL,
  variation_modifier VARCHAR(255) NOT NULL DEFAULT '',
  error_code     VARCHAR(60) NULL,
  error_message  VARCHAR(500) NOT NULL DEFAULT '',
  queued_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  started_at     TIMESTAMP NULL DEFAULT NULL,
  finished_at    TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_job_user_status (user_id, status, queued_at),
  KEY idx_job_project (project_id),
  KEY idx_job_status_queue (status, queued_at),
  KEY idx_job_parent (parent_asset_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS generated_assets (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id            BIGINT UNSIGNED NOT NULL,
  project_id        BIGINT UNSIGNED NOT NULL,
  user_id           BIGINT UNSIGNED NOT NULL,
  storage_path      VARCHAR(255) NOT NULL,
  original_name     VARCHAR(190) NOT NULL,
  mime_type         VARCHAR(40) NOT NULL,
  width             INT NOT NULL DEFAULT 0,
  height            INT NOT NULL DEFAULT 0,
  file_size         BIGINT NOT NULL DEFAULT 0,
  moderation_status ENUM('pending','approved','quarantined') NOT NULL DEFAULT 'pending',
  is_favorite       TINYINT(1) NOT NULL DEFAULT 0,
  downloads_count   INT NOT NULL DEFAULT 0,
  checksum          CHAR(64) NULL,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_asset_job (job_id),
  KEY idx_asset_user_mod (user_id, moderation_status, created_at),
  KEY idx_asset_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asset_variants (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_asset_id  BIGINT UNSIGNED NOT NULL,
  child_asset_id   BIGINT UNSIGNED NOT NULL,
  prompt_modifier  VARCHAR(255) NOT NULL DEFAULT '',
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_variant_pair (parent_asset_id, child_asset_id),
  KEY idx_variant_child (child_asset_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS collections (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     BIGINT UNSIGNED NOT NULL,
  name        VARCHAR(120) NOT NULL,
  visibility  ENUM('private') NOT NULL DEFAULT 'private',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_collection_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS collection_assets (
  collection_id BIGINT UNSIGNED NOT NULL,
  asset_id      BIGINT UNSIGNED NOT NULL,
  added_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (collection_id, asset_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS moderation_events (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  asset_id      BIGINT UNSIGNED NULL,
  job_id        BIGINT UNSIGNED NULL,
  rule_name     VARCHAR(60) NOT NULL,
  verdict       ENUM('approve','reject','review_required') NOT NULL,
  reason        VARCHAR(500) NOT NULL DEFAULT '',
  actor_user_id BIGINT UNSIGNED NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_mod_asset (asset_id),
  KEY idx_mod_job (job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Platform support
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
  skey       VARCHAR(80) NOT NULL,
  svalue     MEDIUMTEXT NULL,
  stype      VARCHAR(16) NOT NULL DEFAULT 'string',
  secret     TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (skey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_user_id BIGINT UNSIGNED NULL,
  action        VARCHAR(120) NOT NULL,
  subject_type  VARCHAR(60) NOT NULL DEFAULT '',
  subject_id    BIGINT UNSIGNED NULL,
  ip            VARCHAR(45) NOT NULL DEFAULT '',
  detail        JSON NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_actor (actor_user_id),
  KEY idx_audit_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NOT NULL,
  type       VARCHAR(40) NOT NULL,
  title      VARCHAR(160) NOT NULL,
  body       VARCHAR(1000) NOT NULL DEFAULT '',
  read_at    TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_user_unread (user_id, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_queue (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  queue        VARCHAR(40) NOT NULL DEFAULT 'default',
  payload      JSON NOT NULL,
  run_after    TIMESTAMP NULL DEFAULT NULL,
  attempts     INT NOT NULL DEFAULT 0,
  locked_until TIMESTAMP NULL DEFAULT NULL,
  last_error   VARCHAR(500) NOT NULL DEFAULT '',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_queue_due (queue, run_after, locked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_events (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  provider     VARCHAR(40) NOT NULL,
  event_ref    VARCHAR(190) NOT NULL,
  payload_hash CHAR(64) NOT NULL,
  status       ENUM('received','processed','failed') NOT NULL DEFAULT 'received',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_webhook_ref (provider, event_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  rl_key       VARCHAR(150) NOT NULL,
  hits         INT NOT NULL DEFAULT 1,
  blocked_until INT NOT NULL DEFAULT 0,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (rl_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Foreign keys (added after tables; RESTRICT preserves audit history)
-- ---------------------------------------------------------------------
ALTER TABLE role_permissions
  ADD CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE;

ALTER TABLE user_roles
  ADD CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE;

ALTER TABLE password_reset_tokens
  ADD CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

ALTER TABLE workspaces
  ADD CONSTRAINT fk_ws_owner FOREIGN KEY (owner_user_id) REFERENCES users (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_ws_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE SET NULL;

ALTER TABLE subscriptions
  ADD CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_sub_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE RESTRICT;

ALTER TABLE payment_transactions
  ADD CONSTRAINT fk_txn_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

ALTER TABLE credit_ledger
  ADD CONSTRAINT fk_ledger_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

ALTER TABLE image_projects
  ADD CONSTRAINT fk_project_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_project_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE;

ALTER TABLE image_jobs
  ADD CONSTRAINT fk_job_project FOREIGN KEY (project_id) REFERENCES image_projects (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_job_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

ALTER TABLE generated_assets
  ADD CONSTRAINT fk_asset_job FOREIGN KEY (job_id) REFERENCES image_jobs (id) ON DELETE RESTRICT,
  ADD CONSTRAINT fk_asset_project FOREIGN KEY (project_id) REFERENCES image_projects (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_asset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

ALTER TABLE asset_variants
  ADD CONSTRAINT fk_variant_parent FOREIGN KEY (parent_asset_id) REFERENCES generated_assets (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_variant_child FOREIGN KEY (child_asset_id) REFERENCES generated_assets (id) ON DELETE CASCADE;

ALTER TABLE collections
  ADD CONSTRAINT fk_collection_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

ALTER TABLE collection_assets
  ADD CONSTRAINT fk_ca_collection FOREIGN KEY (collection_id) REFERENCES collections (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_ca_asset FOREIGN KEY (asset_id) REFERENCES generated_assets (id) ON DELETE CASCADE;

ALTER TABLE moderation_events
  ADD CONSTRAINT fk_mod_asset FOREIGN KEY (asset_id) REFERENCES generated_assets (id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_mod_job FOREIGN KEY (job_id) REFERENCES image_jobs (id) ON DELETE SET NULL;

ALTER TABLE notifications
  ADD CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;
