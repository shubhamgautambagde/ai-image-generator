-- Reference seed data: roles, permissions, plans, base settings.
-- No live credentials. Demo users are created by scripts/seed_demo.php (hashes generated at runtime).

-- Roles
INSERT INTO roles (slug, name, description) VALUES
 ('guest', 'Guest', 'Public visitor, read-only marketing pages'),
 ('member', 'Member', 'Registered user with own gallery and quota'),
 ('admin', 'Administrator', 'Operational management and moderation')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Permissions
INSERT INTO permissions (slug, description) VALUES
 ('dashboard.view', 'View personal dashboard'),
 ('jobs.create', 'Submit generation jobs'),
 ('jobs.retry.own', 'Retry own failed jobs'),
 ('gallery.view.own', 'View own approved gallery'),
 ('assets.download.own', 'Download own approved assets'),
 ('assets.favorite.own', 'Favorite own assets'),
 ('assets.variation.own', 'Create variations of own assets'),
 ('collections.manage.own', 'Manage own collections'),
 ('billing.view.own', 'View own billing and ledger'),
 ('account.manage.own', 'Manage own profile and security'),
 ('admin.view', 'Access admin overview'),
 ('admin.users', 'Manage user accounts'),
 ('admin.jobs', 'Oversee the job queue'),
 ('admin.moderation', 'Moderate quarantined assets'),
 ('admin.settings', 'Change operational settings and provider keys'),
 ('admin.plans', 'Manage plans and entitlements'),
 ('admin.audit', 'Read audit log')
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- Member grants
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.slug = 'member' AND p.slug IN (
 'dashboard.view','jobs.create','jobs.retry.own','gallery.view.own','assets.download.own',
 'assets.favorite.own','assets.variation.own','collections.manage.own','billing.view.own','account.manage.own')
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Administrator grants (all permissions)
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.slug = 'admin'
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Plans (prices/credits are configurable; values are fictional defaults)
INSERT INTO plans (slug, name, description, price_monthly, currency_code, monthly_credits, max_dimension, enabled, sort_order, features) VALUES
 ('free', 'Free', 'Starter credits to try the studio', 0.00, 'INR', 20, 1024, 1, 1,
  JSON_ARRAY('20 credits / month','Standard resolutions','Private gallery','Favorites and variations')),
 ('pro', 'Pro', 'For designers and advertisers', 999.00, 'INR', 300, 1536, 1, 2,
  JSON_ARRAY('300 credits / month','High resolutions','Priority queue','Email support')),
 ('studio', 'Studio', 'High-volume creative teams', 2499.00, 'INR', 900, 2048, 1, 3,
  JSON_ARRAY('900 credits / month','Ultra resolutions','Admin tools','Priority support'))
ON DUPLICATE KEY UPDATE
 name = VALUES(name), price_monthly = VALUES(price_monthly), monthly_credits = VALUES(monthly_credits),
 max_dimension = VALUES(max_dimension), enabled = VALUES(enabled);

-- Base settings (non-secret)
INSERT INTO settings (skey, svalue, stype, secret) VALUES
 ('brand.name', 'PixelForge', 'string', 0),
 ('brand.tagline', 'AI image studio for prompts, styles and private galleries', 'string', 0),
 ('brand.color', '#4f46e5', 'string', 0),
 ('provider.default', 'sandbox', 'string', 0),
 ('provider.openai.model', 'gpt-image-1', 'string', 0),
 ('provider.openai.base', 'https://api.openai.com/v1', 'string', 0),
 ('moderation.blocklist', JSON_ARRAY(
   'child exploitation','csam','nonconsensual intimate','explicit sexual content',
   'graphic gore','illegal weapons manufacturing','real person deepfake harassment'), 'json', 0)
ON DUPLICATE KEY UPDATE svalue = VALUES(svalue), stype = VALUES(stype);
