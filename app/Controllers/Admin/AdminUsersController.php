<?php
class AdminUsersController extends Controller
{
    public function index(Request $request): void
    {
        $filters = [
            'q'      => trim((string)$request->query('q', '')),
            'status' => (string)$request->query('status', ''),
        ];
        $filters = array_filter($filters);
        $this->view('admin/users', [
            'title'   => 'Users',
            'users'   => (new UserRepository())->list($filters, 50, 0),
            'filters' => $filters,
        ], 'admin');
    }

    public function setStatus(Request $request, array $vars): void
    {
        $targetId = (int)$vars['id'];
        if ($targetId === $this->userId()) {
            Flash::add('error', 'You cannot change your own status from this screen.');
            Response::redirect(route('admin.users'));
        }
        $status = (string)$request->input('status', '');
        if (!in_array($status, ['active', 'suspended'], true)) {
            Flash::add('error', 'Invalid status.');
            Response::redirect(route('admin.users'));
        }
        $user = (new UserRepository())->findActive($targetId);
        if (!$user) {
            Flash::add('error', 'User not found.');
            Response::redirect(route('admin.users'));
        }
        (new UserRepository())->setStatus($targetId, $status);
        AuditService::log('admin.user_status', 'user', $targetId, ['status' => $status]);
        Flash::add('success', "User #{$targetId} set to {$status}.");
        Response::redirect(route('admin.users'));
    }
}
