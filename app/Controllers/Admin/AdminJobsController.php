<?php
class AdminJobsController extends Controller
{
    public function index(Request $request): void
    {
        $filters = ['status' => (string)$request->query('status', '')];
        $filters = array_filter($filters);
        $this->view('admin/jobs', [
            'title'   => 'Generation queue',
            'jobs'    => (new JobRepository())->listAdmin($filters, 50, 0),
            'counts'  => (new JobRepository())->statusCounts(),
            'filters' => $filters,
        ], 'admin');
    }

    public function retry(Request $request, array $vars): void
    {
        $result = (new JobService())->adminRetry((int)$vars['id']);
        Flash::add($result['ok'] ? 'success' : 'error', $result['message'] ?? ($result['ok'] ? 'Job requeued.' : 'Retry failed.'));
        Response::redirect(route('admin.jobs'));
    }

    public function cancel(Request $request, array $vars): void
    {
        $result = (new JobService())->adminCancel((int)$vars['id']);
        Flash::add($result['ok'] ? 'success' : 'error', $result['message'] ?? ($result['ok'] ? 'Job cancelled and reserved credit refunded.' : 'Cancel failed.'));
        Response::redirect(route('admin.jobs'));
    }
}
