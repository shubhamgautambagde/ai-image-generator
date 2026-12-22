<?php
class JobController extends Controller
{
    public function index(Request $request): void
    {
        $filters = ['status' => $request->query('status', '')];
        $filters = array_filter($filters);
        $this->view('app/jobs', [
            'title'  => 'My generations',
            'jobs'   => (new JobRepository())->listForUser($this->userId(), $filters, 30, 0),
            'filters' => $filters,
        ], 'app');
    }

    public function detail(Request $request, array $vars): void
    {
        $job = (new JobRepository())->findOwned((int)$vars['id'], $this->userId());
        if (!$job) {
            Response::forbidden();
        }
        $asset = (new AssetRepository())->findByJob((int)$job['id']);
        $variants = $asset ? (new AssetRepository())->variantsOf((int)$asset['id']) : [];
        $this->view('app/job-detail', [
            'title'    => 'Generation #' . $job['id'],
            'job'      => $job,
            'asset'    => $asset,
            'variants' => $variants,
        ], 'app');
    }

    public function download(Request $request, array $vars): void
    {
        $assetRepo = new AssetRepository();
        $asset = $assetRepo->findOwned((int)$vars['id'], $this->userId());
        if (!$asset || $asset['moderation_status'] !== 'approved') {
            Response::forbidden();
        }
        if (!(new StorageService())->stream($asset, false)) {
            Response::notFound();
        }
        $assetRepo->incrementDownloads((int)$asset['id']);
        AuditService::log('asset.download', 'generated_asset', (int)$asset['id']);
        exit;
    }

    public function webRetry(Request $request, array $vars): void
    {
        $result = (new JobService())->retry((int)$vars['id'], $this->userId());
        Flash::add($result['ok'] ? 'success' : 'error', $result['message'] ?? ($result['ok'] ? 'Job requeued.' : 'Retry failed.'));
        Response::redirect(route('job.detail', ['id' => $vars['id']]));
    }

    public function webCancel(Request $request, array $vars): void
    {
        $result = (new JobService())->cancel((int)$vars['id'], $this->userId());
        Flash::add($result['ok'] ? 'success' : 'error', $result['message'] ?? ($result['ok'] ? 'Job cancelled; credit refunded.' : 'Cancel failed.'));
        Response::redirect(route('job.detail', ['id' => $vars['id']]));
    }

    public function preview(Request $request, array $vars): void
    {
        $assetRepo = new AssetRepository();
        $asset = $assetRepo->findOwned((int)$vars['id'], $this->userId());
        if (!$asset || $asset['moderation_status'] !== 'approved') {
            Response::forbidden();
        }
        if (!(new StorageService())->stream($asset, true)) {
            Response::notFound();
        }
        exit;
    }
}
