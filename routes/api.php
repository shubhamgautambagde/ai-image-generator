<?php
/** JSON / AJAX endpoints. CSRF token expected via X-CSRF-Token header or body field. */
return Router::register([
    ['method' => 'POST', 'path' => '/api/jobs', 'name' => 'api.jobs.create', 'auth' => true, 'permission' => 'jobs.create', 'handler' => ['ApiController', 'createJob']],
    ['method' => 'GET', 'path' => '/api/jobs/{id}', 'name' => 'api.jobs.show', 'auth' => true, 'handler' => ['ApiController', 'showJob']],
    ['method' => 'POST', 'path' => '/api/jobs/{id}/retry', 'name' => 'api.jobs.retry', 'auth' => true, 'handler' => ['ApiController', 'retryJob']],
    ['method' => 'POST', 'path' => '/api/jobs/{id}/cancel', 'name' => 'api.jobs.cancel', 'auth' => true, 'handler' => ['ApiController', 'cancelJob']],
    ['method' => 'POST', 'path' => '/api/assets/{id}/favorite', 'name' => 'api.assets.favorite', 'auth' => true, 'permission' => 'assets.favorite.own', 'handler' => ['ApiController', 'toggleFavorite']],
    ['method' => 'POST', 'path' => '/api/assets/{id}/variation', 'name' => 'api.assets.variation', 'auth' => true, 'permission' => 'assets.variation.own', 'handler' => ['ApiController', 'createVariation']],
    ['method' => 'POST', 'path' => '/api/internal/tickle', 'name' => 'api.tickle', 'auth' => true, 'handler' => ['ApiController', 'tickle']],

    // Payment provider webhook: signature verified in controller; CSRF exempt by design.
    ['method' => 'POST', 'path' => '/webhooks/gateway', 'name' => 'webhook.gateway', 'csrf' => false, 'handler' => ['WebhookController', 'gateway']],
]);
