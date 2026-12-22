<?php
/**
 * OpenAI-compatible Images API adapter (HTTPS + cURL, server-side only).
 * Key stored encrypted in settings; never emitted to browser code. Connection test and
 * generate both honor disabled/missing-key state: no success is fabricated.
 */
class OpenAiImagesProvider implements ProviderInterface
{
    public function key(): string
    {
        return 'openai';
    }

    public function label(): string
    {
        return 'OpenAI Images API (gpt-image / DALL·E compatible)';
    }

    private function apiKey(): string
    {
        return (string)SettingsService::get('provider.openai.key', '');
    }

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '' && function_exists('curl_init');
    }

    public function testConnection(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'configured' => false, 'message' => 'API key not configured or cURL unavailable.'];
        }
        $base = rtrim((string)SettingsService::get('provider.openai.base', 'https://api.openai.com/v1'), '/');
        [$status, $body, $error] = $this->request('GET', $base . '/models', null);
        if ($status === 200) {
            return ['ok' => true, 'configured' => true, 'message' => 'Connection verified with the provider.'];
        }
        return [
            'ok' => false,
            'configured' => true,
            'message' => 'Provider returned HTTP ' . $status . ($error ? ' (' . $error . ')' : '') . '. Check the key and plan access.',
        ];
    }

    public function generate(array $params): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error_code' => 'provider_not_configured', 'error_message' => 'No provider API key configured.'];
        }
        $base = rtrim((string)SettingsService::get('provider.openai.base', 'https://api.openai.com/v1'), '/');
        $model = (string)SettingsService::get('provider.openai.model', 'gpt-image-1');
        $size = $this->supportedSize((int)($params['width'] ?? 1024), (int)($params['height'] ?? 1024));

        $prompt = trim(($params['style'] ?? 'none') !== 'none'
            ? 'Style: ' . $params['style'] . '. ' . $params['prompt']
            : (string)$params['prompt']);
        if (!empty($params['negative_prompt'])) {
            $prompt .= '. Avoid: ' . $params['negative_prompt'];
        }

        [$status, $body, $error] = $this->request('POST', $base . '/images/generations', [
            'model' => $model,
            'prompt' => $prompt,
            'n' => 1,
            'size' => $size,
        ]);

        if ($status !== 200) {
            return [
                'ok' => false,
                'error_code' => 'http_' . $status,
                'error_message' => $error ?: 'Provider request failed (HTTP ' . $status . ').',
            ];
        }
        $json = json_decode($body, true);
        $b64 = $json['data'][0]['b64_json'] ?? null;
        if (!$b64) {
            return ['ok' => false, 'error_code' => 'empty_response', 'error_message' => 'Provider returned no image data.'];
        }
        $binary = base64_decode($b64, true);
        if (!$binary || !($info = @getimagesizefromstring($binary))) {
            return ['ok' => false, 'error_code' => 'invalid_image', 'error_message' => 'Provider response was not a valid image.'];
        }
        return [
            'ok' => true,
            'sandbox' => false,
            'binary' => $binary,
            'mime' => $info['mime'],
            'width' => $info[0],
            'height' => $info[1],
            'provider_job_id' => substr($json['id'] ?? ('prov-' . random_token(6)), 0, 190),
        ];
    }

    private function supportedSize(int $w, int $h): string
    {
        if ($w > $h) {
            return '1536x1024';
        }
        if ($h > $w) {
            return '1024x1536';
        }
        return '1024x1024';
    }

    /**
     * cURL call with TLS verification, bounded timeout, and no secret leakage in logs.
     * @return array{0:int,1:string,2:string} status, body, error
     */
    private function request(string $method, string $url, ?array $payload): array
    {
        $ch = curl_init($url);
        $headers = ['Authorization: Bearer ' . $this->apiKey(), 'Content-Type: application/json'];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_TIMEOUT => (int)SettingsService::get('provider.timeout', 30) ?: 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        }
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        return [$status, (string)$body, $error];
    }
}
