<?php
class AdminDashboardController extends Controller
{
    public function index(): void
    {
        $this->view('admin/dashboard', [
            'title'        => 'Admin overview',
            'userCount'    => (int)(new UserRepository())->count(),
            'jobCounts'    => (new JobRepository())->statusCounts(),
            'quarantined'  => count((new AssetRepository())->listForModeration(['status' => 'quarantined'], 50, 0)),
            'providers'    => ProviderManager::statuses(),
            'recentFailed' => (new JobRepository())->listAdmin(['status' => 'failed'], 8, 0),
            'recentRejected' => (new JobRepository())->listAdmin(['status' => 'rejected'], 8, 0),
        ], 'admin');
    }
}
