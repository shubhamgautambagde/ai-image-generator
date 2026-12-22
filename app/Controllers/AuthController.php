<?php
class AuthController extends Controller
{
    public function showRegister(): void
    {
        Auth::requireGuest();
        $this->view('auth/register', ['title' => 'Create your account', 'old' => $this->oldInput()], 'auth');
    }

    public function submitRegister(Request $request): void
    {
        Auth::requireGuest();
        $v = Validator::make($request->input(), [
            'full_name' => 'required|max:120',
            'email'     => 'required|email|max:190',
            'password'  => 'required|min:8|max:120',
            'password_confirm' => 'required|max:120',
            'timezone'  => 'max:64',
        ])->validate();
        $data = $v->safe(['full_name', 'email', 'password', 'password_confirm', 'timezone']);

        if ($v->fails() || ($data['password'] ?? '') !== ($data['password_confirm'] ?? '')) {
            if (!$v->fails()) {
                Flash::add('error', 'Password confirmation does not match.');
            } else {
                Flash::add('error', $v->firstError());
            }
            $this->keepOld(['full_name' => $data['full_name'] ?? '', 'email' => $data['email'] ?? '', 'timezone' => $data['timezone'] ?? '']);
            Response::redirect(route('register'));
        }

        $userRepo = new UserRepository();
        if ($userRepo->findByEmail($data['email'])) {
            Flash::add('error', 'An account with that email already exists. Try signing in instead.');
            Response::redirect(route('register'));
        }

        try {
            $userId = $userRepo->create(
                $data['email'],
                password_hash($data['password'], Config::get('security.password_algo', PASSWORD_DEFAULT), ['cost' => Config::get('security.bcrypt_cost', 10)]),
                $data['full_name'],
                in_array($data['timezone'] ?? '', DateTimeZone::listIdentifiers()) ? $data['timezone'] : 'UTC',
                'en'
            );
            (new RoleRepository())->assign($userId, 'member');
            (new WorkspaceRepository())->createForOwner($userId, $data['full_name'] . '’s workspace');
            (new BillingService())->grantSignupCredits($userId);
            $user = $userRepo->findActive($userId);
            Auth::login($user);
            AuditService::log('auth.register', 'user', $userId);
            Flash::add('success', 'Welcome to PixelForge! Your free credits are ready.');
            Response::redirect(route('dashboard'));
        } catch (Throwable $e) {
            Logger::error('registration failed', ['error' => $e->getMessage()]);
            Flash::add('error', 'We could not create your account. Please review the details and try again.');
            Response::redirect(route('register'));
        }
    }

    public function showLogin(): void
    {
        Auth::requireGuest();
        $this->view('auth/login', ['title' => 'Sign in', 'old' => $this->oldInput()], 'auth');
    }

    public function submitLogin(Request $request): void
    {
        Auth::requireGuest();
        $key = 'login:' . mb_strtolower((string)$request->input('email', '')) . ':' . $request->ip();
        if (RateLimiter::tooMany($key, (int)Config::get('security.login_max_attempts', 5), (int)Config::get('security.login_lock_seconds', 900))) {
            Flash::add('error', 'Too many sign-in attempts. Please wait a few minutes before retrying.');
            Response::redirect(route('login'));
        }
        $email = (string)$request->input('email', '');
        $password = (string)$request->input('password', '');
        $error = Auth::attempt($email, $password);
        if ($error) {
            RateLimiter::hit($key);
            Flash::add('error', $error);
            $this->keepOld(['email' => $email]);
            Response::redirect(route('login'));
        }
        RateLimiter::reset($key);
        Response::redirect(route('dashboard'));
    }

    public function logout(Request $request): void
    {
        Auth::logout();
        Flash::add('info', 'You have been signed out.');
        Response::redirect(route('home'));
    }

    public function showForgot(): void
    {
        Auth::requireGuest();
        $this->view('auth/forgot', ['title' => 'Reset your password'], 'auth');
    }

    public function submitForgot(Request $request): void
    {
        Auth::requireGuest();
        $key = 'forgot:' . $request->ip();
        if (RateLimiter::tooMany($key, 5, 900)) {
            Flash::add('error', 'Too many requests. Please try later.');
            Response::redirect(route('forgot'));
        }
        RateLimiter::hit($key);
        $email = mb_strtolower(trim((string)$request->input('email', '')));
        $user = (new UserRepository())->findByEmail($email);
        if ($user && $user['status'] === 'active') {
            $token = random_token(24);
            (new PasswordResetRepository())->create((int)$user['id'], $token);
            $link = rtrim((string)Config::get('app.url'), '/') . route('reset') . '?token=' . $token;
            Mailer::send($user['email'], 'Reset your PixelForge password',
                "Hello {$user['full_name']},\n\nUse this link to reset your password (valid 60 minutes):\n{$link}\n\nIf you did not request this, ignore the email.\n");
            AuditService::log('auth.password_reset_request', 'user', (int)$user['id']);
        }
        // Generic response prevents account enumeration.
        Flash::add('success', 'If that account exists, a reset link has been sent to its email address.');
        Response::redirect(route('login'));
    }

    public function showReset(Request $request): void
    {
        Auth::requireGuest();
        $token = (string)$request->query('token', '');
        $valid = (new PasswordResetRepository())->findValid($token) !== null;
        $this->view('auth/reset', ['title' => 'Choose a new password', 'token' => $token, 'tokenValid' => $valid], 'auth');
    }

    public function submitReset(Request $request): void
    {
        Auth::requireGuest();
        $token = (string)$request->input('token', '');
        $repo = new PasswordResetRepository();
        $row = $repo->findValid($token);
        if (!$row) {
            Flash::add('error', 'This reset link is invalid or has expired. Request a new one.');
            Response::redirect(route('forgot'));
        }
        $v = Validator::make($request->input(), ['password' => 'required|min:8|max:120'])->validate();
        if ($v->fails() || ($request->input('password') !== $request->input('password_confirm'))) {
            Flash::add('error', $v->fails() ? $v->firstError() : 'Password confirmation does not match.');
            Response::redirect(route('reset') . '?token=' . urlencode($token));
        }
        $userRepo = new UserRepository();
        $userRepo->updatePasswordHash((int)$row['user_id'], password_hash((string)$request->input('password'), PASSWORD_DEFAULT));
        $repo->markUsed((int)$row['id']);
        $repo->invalidateAllForUser((int)$row['user_id']);
        Database::pdo()->prepare('DELETE FROM sessions WHERE user_id = ?')->execute([(int)$row['user_id']]);
        AuditService::log('auth.password_reset_complete', 'user', (int)$row['user_id']);
        Flash::add('success', 'Password updated. Please sign in with your new password.');
        Response::redirect(route('login'));
    }
}
