<?php
/**
 * Authentication state. Passwords verified with password_verify; sessions regenerated
 * on privilege change; every row-scoped query goes through repositories, never trust
 * client-supplied user ids.
 */
class Auth
{
    private static ?array $user = null;

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null || !self::check()) {
            return self::$user;
        }
        $repo = new UserRepository();
        $user = $repo->findActive(self::id());
        self::$user = $user;
        if ($user === null) {
            self::logout();
        }
        return self::$user;
    }

    public static function attempt(string $email, string $password): ?string
    {
        $repo = new UserRepository();
        $user = $repo->findByEmail($email);
        if (!$user || $user['status'] !== 'active') {
            return 'No active account matches those credentials.';
        }
        if (!password_verify($password, $user['password_hash'])) {
            return 'No active account matches those credentials.';
        }
        if (password_needs_rehash($user['password_hash'], config('security.password_algo', PASSWORD_DEFAULT))) {
            $repo->updatePasswordHash($user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        self::login($user);
        $repo->recordLogin($user['id']);
        AuditService::log('auth.login', 'user', $user['id'], ['email' => $user['email']]);
        return null;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['login_at'] = time();
        self::$user = $user;
        (new SessionRepository())->touch((int)$user['id'], session_id());
    }

    public static function logout(): void
    {
        if (self::check()) {
            AuditService::log('auth.logout', 'user', self::id());
        }
        self::$user = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $params['path'] ?: '/', $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function roleSlug(): string
    {
        $user = self::user();
        return $user['role_slug'] ?? 'guest';
    }

    public static function can(string $permission): bool
    {
        if (self::roleSlug() === 'admin') {
            return true;
        }
        $user = self::user();
        if (!$user) {
            return false;
        }
        $permissions = $user['permissions'] ?? [];
        return in_array($permission, $permissions, true);
    }

    public static function requireGuest(): void
    {
        if (self::check()) {
            Response::redirect(route('dashboard'));
        }
    }

    public static function clearCache(): void
    {
        self::$user = null;
    }
}
