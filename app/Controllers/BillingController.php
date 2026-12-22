<?php
class BillingController extends Controller
{
    public function index(): void
    {
        $service = new BillingService();
        $summary = $service->summary($this->userId());
        $this->view('app/billing', [
            'title'    => 'Billing & credits',
            'summary'  => $summary,
            'plans'    => $service->plansPublic(),
        ], 'app');
    }

    public function activate(Request $request): void
    {
        $planId = (int)$request->input('plan_id', 0);
        $result = (new BillingService())->activatePlan($this->userId(), $planId);
        Flash::add($result['ok'] ? 'success' : 'error', $result['message']);
        Response::redirect(route('billing'));
    }
}
