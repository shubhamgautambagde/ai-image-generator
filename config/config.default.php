<?php
/**
 * Default (non-secret) configuration. Merged beneath config/env.php at boot.
 * Secrets (DB password, APP_KEY, provider keys) live in config/env.php, which the
 * installer generates and which MUST NOT be committed to version control.
 */
return [
    'app' => [
        'name'          => 'PixelForge',
        'tagline'       => 'AI image studio for prompts, styles and private galleries',
        'env'           => getenv('APP_ENV') ?: 'production', // local | testing | production
        'debug'         => false,
        'url'           => getenv('APP_URL') ?: 'http://localhost:8000',
        'timezone'      => 'UTC',
        'locale'        => 'en',
        'currency'      => 'INR',
        'support_email' => 'support@example.test',
        'session_name'  => 'PFSESSID',
        'session_lifetime' => 10800, // seconds
    ],
    'db' => [
        'dsn'      => getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=ai_image_generator;charset=utf8mb4',
        'user'     => getenv('DB_USER') ?: 'ai_app',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset'  => 'utf8mb4',
    ],
    'security' => [
        'password_algo'       => PASSWORD_DEFAULT,
        'bcrypt_cost'         => 10,
        'reset_token_ttl'     => 3600,
        'login_max_attempts'  => 5,
        'login_lock_seconds'  => 900,
        'tickle_max_jobs'     => 2,
    ],
    'uploads' => [
        'allowed_mimes' => ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'],
        'max_bytes'     => 10 * 1024 * 1024,
        'max_dimension' => 2048,
    ],
    'provider' => [
        'default'        => 'sandbox', // sandbox | openai
        'openai_base'    => 'https://api.openai.com/v1',
        'openai_model'   => 'gpt-image-1',
        'request_timeout' => 30,
    ],
    'mail' => [
        'transport' => 'log', // log | mail
        'from'      => 'no-reply@example.test',
    ],
    'paths' => [
        'storage' => dirname(__DIR__) . '/storage',
    ],
];
