<?php
class AccountController extends Controller
{
    public function profile(): void
    {
        $this->view('app/account', [
            'title'    => 'Profile settings',
            'user'     => Auth::user(),
            'timezones' => DateTimeZone::listIdentifiers(),
        ], 'app');
    }

    public function updateProfile(Request $request): void
    {
        $v = Validator::make($request->input(), [
            'full_name' => 'required|max:120',
            'timezone'  => 'max:64',
            'locale'    => 'in:en,de,es,fr,it',
        ])->validate();
        if ($v->fails()) {
            Flash::add('error', $v->firstError());
            Response::redirect(route('account'));
        }
        $data = $v->safe(['full_name', 'timezone', 'locale']);
        if (!in_array($data['timezone'] ?? 'UTC', DateTimeZone::listIdentifiers(), true)) {
            $data['timezone'] = 'UTC';
        }
        (new UserRepository())->updateProfile($this->userId(), $data);
        Auth::clearCache();
        Flash::add('success', 'Profile updated.');
        Response::redirect(route('account'));
    }

    public function security(): void
    {
        $sessions = Database::pdo()->prepare(
            'SELECT id, ip, user_agent, last_activity_at, expires_at FROM sessions WHERE user_id = ? ORDER BY last_activity_at DESC'
        );
        $sessions->execute([$this->userId()]);
        $this->view('app/security', [
            'title'    => 'Security & sessions',
            'sessions' => $sessions->fetchAll(),
            'currentSession' => session_id(),
        ], 'app');
    }

    public function updatePassword(Request $request): void
    {
        $user = Auth::user();
        if (!password_verify((string)$request->input('current_password', ''), $user['password_hash'])) {
            Flash::add('error', 'Your current password is not correct.');
            Response::redirect(route('security'));
        }
        $v = Validator::make($request->input(), ['password' => 'required|min:8|max:120'])->validate();
        if ($v->fails() || $request->input('password') !== $request->input('password_confirm')) {
            Flash::add('error', $v->fails() ? $v->firstError() : 'New password confirmation does not match.');
            Response::redirect(route('security'));
        }
        (new UserRepository())->updatePasswordHash($this->userId(), password_hash((string)$request->input('password'), PASSWORD_DEFAULT));
        (new PasswordResetRepository())->invalidateAllForUser($this->userId());
        AuditService::log('auth.password_change', 'user', $this->userId());
        Flash::add('success', 'Password changed. Other active sessions were kept; contact support if you see unknown activity.');
        Response::redirect(route('security'));
    }

    public function requestExport(): void
    {
        $path = (new ExportService())->write($this->userId());
        Flash::add('success', 'Your data export was generated (JSON). It is stored privately and listed in your account records.');
        Logger::info('account export written', ['user' => $this->userId(), 'path' => basename($path)]);
        Response::redirect(route('account'));
    }

    public function requestDelete(Request $request): void
    {
        if ($request->input('confirm_delete') !== 'yes') {
            Flash::add('error', 'Please confirm account deletion to continue.');
            Response::redirect(route('account'));
        }
        (new UserRepository())->softDelete($this->userId());
        AuditService::log('account.delete_requested', 'user', $this->userId());
        Auth::logout();
        Flash::add('info', 'Your account has been deactivated. Contact support within the retention window to request recovery.');
        Response::redirect(route('home'));
    }
}
