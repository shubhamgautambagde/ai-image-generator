<?php
/**
 * Selects the active provider. Default = sandbox; 'openai' selected only when its key
 * is configured. Admin UI shows both adapters and their connection state.
 */
class ProviderManager
{
    public static function adapters(): array
    {
        return [new SandboxProvider(), new OpenAiImagesProvider()];
    }

    public static function get(string $key): ?ProviderInterface
    {
        foreach (self::adapters() as $adapter) {
            if ($adapter->key() === $key) {
                return $adapter;
            }
        }
        return null;
    }

    public static function current(): ProviderInterface
    {
        $preferred = (string)SettingsService::get('provider.default', 'sandbox');
        $adapter = self::get($preferred);
        // Return the preferred adapter even when unconfigured: its generate()/test
        // methods then surface the disabled state instead of silently swapping engines.
        return $adapter ?: new SandboxProvider();
    }

    public static function statuses(): array
    {
        $out = [];
        foreach (self::adapters() as $adapter) {
            $out[] = [
                'key' => $adapter->key(),
                'label' => $adapter->label(),
                'configured' => $adapter->isConfigured(),
                'current' => self::current()->key() === $adapter->key(),
            ];
        }
        return $out;
    }
}
