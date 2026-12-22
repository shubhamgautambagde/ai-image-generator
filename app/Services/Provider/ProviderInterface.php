<?php
interface ProviderInterface
{
    public function key(): string;

    public function label(): string;

    public function isConfigured(): bool;

    public function testConnection(): array;

    /**
     * @param array $params {prompt, negative_prompt, style, aspect, width, height, seed}
     * @return array {ok, sandbox?, binary?, mime?, width?, height?, provider_job_id?, error_code?, error_message?}
     */
    public function generate(array $params): array;
}
