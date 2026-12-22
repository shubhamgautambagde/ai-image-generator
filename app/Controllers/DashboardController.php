<?php
class DashboardController extends Controller
{
    public function index(): void
    {
        $userId = $this->userId();
        $assets = new AssetRepository();
        $jobs = new JobRepository();
        $this->view('app/dashboard', [
            'title'      => 'Dashboard',
            'assetStats' => $assets->dashboardCounts($userId),
            'jobCounts'  => $jobs->statusCounts(),
            'recentJobs' => $jobs->listForUser($userId, [], 6, 0),
            'balance'    => (new CreditRepository())->balance($userId),
            'plan'       => (new BillingService())->currentPlan($userId),
            'notifications' => (new NotificationRepository())->listForUser($userId, 5),
        ], 'app');
    }
}
