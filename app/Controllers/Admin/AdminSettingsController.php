<?php
class AdminSettingsController extends Controller
{
    public function index(): void
    {
        $this->view('admin/settings', [
            'title'      => 'Settings',
            'brand'      => [
                'name'     => SettingsService::get('brand.name', Config::get('app.name')),
                'tagline'  => SettingsService::get('brand.tagline', Config::get('app.tagline')),
                'color'    => SettingsService::get('brand.color', '#4f46e5'),
            ],
            'provider'   => [
                'default'   => SettingsService::get('provider.default', 'sandbox'),
                'openai_base' => SettingsService::get('provider.openai.base', 'https://api.openai.com/v1'),
                'openai_model' => SettingsService::get('provider.openai.model', 'gpt-image-1'),
                'openai_key_set' => (string)SettingsService::get('provider.openai.key', '') !== '',
            ],
            'gateway'    => [
                'provider' => SettingsService::get('gateway.provider', ''),
                'secret_set' => (string)SettingsService::get('gateway.webhook_secret', '') !== '',
            ],
            'blocklist'  => (new ModerationService())->blocklist(),
            'statuses'   => ProviderManager::statuses(),
            'gatewayStatus' => (new BillingService())->gatewayStatus(),
        ], 'admin');
    }

    public function save(Request $request): void
    {
        $s = new SettingsService();
        $s->set('brand.name', trim((string)$request->input('brand_name', '')), 'string');
        $s->set('brand.tagline', trim((string)$request->input('brand_tagline', '')), 'string');
        $color = (string)$request->input('brand_color', '#4f46e5');
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $s->set('brand.color', $color, 'string');
        }

        $default = (string)$request->input('provider_default', 'sandbox');
        if (in_array($default, ['sandbox', 'openai'], true)) {
            $s->set('provider.default', $default, 'string');
        }
        $s->set('provider.openai.base', rtrim((string)$request->input('openai_base', 'https://api.openai.com/v1'), '/'), 'string');
        $s->set('provider.openai.model', trim((string)$request->input('openai_model', 'gpt-image-1')), 'string');
        $apiKey = trim((string)$request->input('openai_key', ''));
        if ($apiKey !== '') {
            $s->set('provider.openai.key', $apiKey, 'string', true);
        }

        $s->set('gateway.provider', trim((string)$request->input('gateway_provider', '')), 'string');
        $gwSecret = trim((string)$request->input('gateway_webhook_secret', ''));
        if ($gwSecret !== '') {
            $s->set('gateway.webhook_secret', $gwSecret, 'string', true);
        }

        $lines = preg_split('/\r?\n/', (string)$request->input('blocklist', ''));
        $terms = array_values(array_filter(array_map('trim', (array)$lines), fn($t) => $t !== ''));
        $s->set('moderation.blocklist', $terms, 'json');

        AuditService::log('admin.settings.update', 'setting', null);
        Flash::add('success', 'Settings saved. Secrets are stored encrypted and never shown again in full.');
        Response::redirect(route('admin.settings'));
    }

    public function testProvider(Request $request): void
    {
        $key = (string)$request->input('provider', ProviderManager::current()->key());
        $adapter = ProviderManager::get($key);
        if (!$adapter) {
            Response::fail('unknown_provider', 'Unknown provider adapter.', 400);
        }
        $result = $adapter->testConnection();
        AuditService::log('admin.provider_test', 'provider', null, ['key' => $key, 'ok' => $result['ok']]);
        if (empty($result['ok'])) {
            Response::fail('connection_failed', $result['message'] ?? 'Connection test failed.', 422, $result);
        }
        Response::ok($result, $result['message'] ?? 'Connection OK.');
    }
}
