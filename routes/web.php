<?php
/**
 * Browser routes. Handler: [ControllerClass, method]. Options:
 *   auth => bool, permission => slug, csrf => bool (default true).
 */
return Router::register([
    // ---- Public site ----
    ['method' => 'GET', 'path' => '/', 'name' => 'home', 'handler' => ['PublicController', 'home']],
    ['method' => 'GET', 'path' => '/features', 'name' => 'features', 'handler' => ['PublicController', 'features']],
    ['method' => 'GET', 'path' => '/pricing', 'name' => 'pricing', 'handler' => ['PublicController', 'pricing']],
    ['method' => 'GET', 'path' => '/faq', 'name' => 'faq', 'handler' => ['PublicController', 'faq']],
    ['method' => 'GET', 'path' => '/contact', 'name' => 'contact', 'handler' => ['PublicController', 'contact']],
    ['method' => 'POST', 'path' => '/contact', 'name' => 'contact.submit', 'handler' => ['PublicController', 'submitContact'], 'csrf' => true],
    ['method' => 'GET', 'path' => '/privacy', 'name' => 'privacy', 'handler' => ['PublicController', 'privacy']],
    ['method' => 'GET', 'path' => '/terms', 'name' => 'terms', 'handler' => ['PublicController', 'terms']],
    ['method' => 'GET', 'path' => '/robots.txt', 'name' => 'robots', 'handler' => ['PublicController', 'robots']],
    ['method' => 'GET', 'path' => '/sitemap.xml', 'name' => 'sitemap', 'handler' => ['PublicController', 'sitemap']],

    // ---- Auth ----
    ['method' => 'GET', 'path' => '/register', 'name' => 'register', 'handler' => ['AuthController', 'showRegister']],
    ['method' => 'POST', 'path' => '/register', 'name' => 'register.submit', 'handler' => ['AuthController', 'submitRegister']],
    ['method' => 'GET', 'path' => '/login', 'name' => 'login', 'handler' => ['AuthController', 'showLogin']],
    ['method' => 'POST', 'path' => '/login', 'name' => 'login.submit', 'handler' => ['AuthController', 'submitLogin']],
    ['method' => 'POST', 'path' => '/logout', 'name' => 'logout', 'handler' => ['AuthController', 'logout']],
    ['method' => 'GET', 'path' => '/forgot-password', 'name' => 'forgot', 'handler' => ['AuthController', 'showForgot']],
    ['method' => 'POST', 'path' => '/forgot-password', 'name' => 'forgot.submit', 'handler' => ['AuthController', 'submitForgot']],
    ['method' => 'GET', 'path' => '/reset-password', 'name' => 'reset', 'handler' => ['AuthController', 'showReset']],
    ['method' => 'POST', 'path' => '/reset-password', 'name' => 'reset.submit', 'handler' => ['AuthController', 'submitReset']],

    // ---- App (members) ----
    ['method' => 'GET', 'path' => '/dashboard', 'name' => 'dashboard', 'auth' => true, 'handler' => ['DashboardController', 'index']],
    ['method' => 'GET', 'path' => '/studio', 'name' => 'studio', 'auth' => true, 'permission' => 'jobs.create', 'handler' => ['StudioController', 'show']],
    ['method' => 'GET', 'path' => '/jobs', 'name' => 'jobs', 'auth' => true, 'handler' => ['JobController', 'index']],
    ['method' => 'GET', 'path' => '/jobs/{id}', 'name' => 'job.detail', 'auth' => true, 'handler' => ['JobController', 'detail']],
    ['method' => 'POST', 'path' => '/jobs/{id}/retry', 'name' => 'job.retry', 'auth' => true, 'handler' => ['JobController', 'webRetry']],
    ['method' => 'POST', 'path' => '/jobs/{id}/cancel', 'name' => 'job.cancel', 'auth' => true, 'handler' => ['JobController', 'webCancel']],
    ['method' => 'GET', 'path' => '/gallery', 'name' => 'gallery', 'auth' => true, 'permission' => 'gallery.view.own', 'handler' => ['GalleryController', 'index']],
    ['method' => 'GET', 'path' => '/gallery/{id}', 'name' => 'asset.detail', 'auth' => true, 'handler' => ['GalleryController', 'detail']],
    ['method' => 'GET', 'path' => '/collections', 'name' => 'collections', 'auth' => true, 'handler' => ['CollectionController', 'index']],
    ['method' => 'POST', 'path' => '/collections', 'name' => 'collections.create', 'auth' => true, 'handler' => ['CollectionController', 'create']],
    ['method' => 'POST', 'path' => '/collections/{id}/items', 'name' => 'collections.item.add', 'auth' => true, 'handler' => ['CollectionController', 'addItem']],
    ['method' => 'DELETE', 'path' => '/collections/{id}', 'name' => 'collections.delete', 'auth' => true, 'handler' => ['CollectionController', 'delete']],
    ['method' => 'GET', 'path' => '/download/{id}', 'name' => 'download', 'auth' => true, 'permission' => 'assets.download.own', 'handler' => ['JobController', 'download']],
    ['method' => 'GET', 'path' => '/preview/{id}', 'name' => 'asset.preview', 'auth' => true, 'permission' => 'assets.download.own', 'handler' => ['JobController', 'preview']],
    ['method' => 'GET', 'path' => '/billing', 'name' => 'billing', 'auth' => true, 'permission' => 'billing.view.own', 'handler' => ['BillingController', 'index']],
    ['method' => 'POST', 'path' => '/billing/activate', 'name' => 'billing.activate', 'auth' => true, 'handler' => ['BillingController', 'activate']],
    ['method' => 'GET', 'path' => '/account', 'name' => 'account', 'auth' => true, 'permission' => 'account.manage.own', 'handler' => ['AccountController', 'profile']],
    ['method' => 'POST', 'path' => '/account', 'name' => 'account.update', 'auth' => true, 'handler' => ['AccountController', 'updateProfile']],
    ['method' => 'GET', 'path' => '/account/security', 'name' => 'security', 'auth' => true, 'handler' => ['AccountController', 'security']],
    ['method' => 'POST', 'path' => '/account/security/password', 'name' => 'password.update', 'auth' => true, 'handler' => ['AccountController', 'updatePassword']],
    ['method' => 'POST', 'path' => '/account/export', 'name' => 'account.export', 'auth' => true, 'handler' => ['AccountController', 'requestExport']],
    ['method' => 'POST', 'path' => '/account/delete', 'name' => 'account.delete', 'auth' => true, 'handler' => ['AccountController', 'requestDelete']],

    // ---- Admin ----
    ['method' => 'GET', 'path' => '/admin', 'name' => 'admin.dashboard', 'auth' => true, 'permission' => 'admin.view', 'handler' => ['AdminDashboardController', 'index']],
    ['method' => 'GET', 'path' => '/admin/users', 'name' => 'admin.users', 'auth' => true, 'permission' => 'admin.users', 'handler' => ['AdminUsersController', 'index']],
    ['method' => 'POST', 'path' => '/admin/users/{id}/status', 'name' => 'admin.users.status', 'auth' => true, 'permission' => 'admin.users', 'handler' => ['AdminUsersController', 'setStatus']],
    ['method' => 'GET', 'path' => '/admin/jobs', 'name' => 'admin.jobs', 'auth' => true, 'permission' => 'admin.jobs', 'handler' => ['AdminJobsController', 'index']],
    ['method' => 'POST', 'path' => '/admin/jobs/{id}/retry', 'name' => 'admin.jobs.retry', 'auth' => true, 'permission' => 'admin.jobs', 'handler' => ['AdminJobsController', 'retry']],
    ['method' => 'POST', 'path' => '/admin/jobs/{id}/cancel', 'name' => 'admin.jobs.cancel', 'auth' => true, 'permission' => 'admin.jobs', 'handler' => ['AdminJobsController', 'cancel']],
    ['method' => 'GET', 'path' => '/admin/moderation', 'name' => 'admin.moderation', 'auth' => true, 'permission' => 'admin.moderation', 'handler' => ['AdminModerationController', 'index']],
    ['method' => 'GET', 'path' => '/admin/assets/{id}/preview', 'name' => 'admin.asset.preview', 'auth' => true, 'permission' => 'admin.moderation', 'handler' => ['AdminModerationController', 'preview']],
    ['method' => 'POST', 'path' => '/admin/moderation/{id}/decision', 'name' => 'admin.moderation.decision', 'auth' => true, 'permission' => 'admin.moderation', 'handler' => ['AdminModerationController', 'decision']],
    ['method' => 'GET', 'path' => '/admin/settings', 'name' => 'admin.settings', 'auth' => true, 'permission' => 'admin.settings', 'handler' => ['AdminSettingsController', 'index']],
    ['method' => 'POST', 'path' => '/admin/settings', 'name' => 'admin.settings.save', 'auth' => true, 'permission' => 'admin.settings', 'handler' => ['AdminSettingsController', 'save']],
    ['method' => 'POST', 'path' => '/admin/settings/provider/test', 'name' => 'admin.settings.test', 'auth' => true, 'permission' => 'admin.settings', 'handler' => ['AdminSettingsController', 'testProvider']],
    ['method' => 'GET', 'path' => '/admin/plans', 'name' => 'admin.plans', 'auth' => true, 'permission' => 'admin.plans', 'handler' => ['AdminPlansController', 'index']],
    ['method' => 'POST', 'path' => '/admin/plans/{id}', 'name' => 'admin.plans.save', 'auth' => true, 'permission' => 'admin.plans', 'handler' => ['AdminPlansController', 'save']],
    ['method' => 'GET', 'path' => '/admin/audit', 'name' => 'admin.audit', 'auth' => true, 'permission' => 'admin.audit', 'handler' => ['AdminAuditController', 'index']],
]);
