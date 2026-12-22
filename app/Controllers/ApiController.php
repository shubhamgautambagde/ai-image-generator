<?php
/** JSON endpoints used by progressive-enhancement Fetch calls. */
class ApiController extends Controller
{
    public function createJob(Request $request): void
    {
        $service = new JobService();
        $result = $service->submit($this->userId(), $request->input());
        if (empty($result['ok'])) {
            $errors = $result['errors'] ?? ['system' => 'Validation failed.'];
            Response::fail('validation', reset($errors) ?: 'Validation failed.', 422, $errors);
        }
        // Sandbox demo path: process inline so the result appears without cron;
        // real providers are processed by the worker/tickle to keep requests fast.
        if (ProviderManager::current()->key() === 'sandbox') {
            try {
                $service->processNext(1);
            } catch (Throwable $e) {
                Logger::error('inline sandbox processing failed', ['error' => $e->getMessage()]);
            }
        }
        $job = (new JobRepository())->findOwned((int)$result['job_id'], $this->userId());
        Response::ok(['job' => $this->jobPayload($job)], 'Generation queued.');
    }

    public function showJob(Request $request, array $vars): void
    {
        $job = (new JobRepository())->findOwned((int)$vars['id'], $this->userId());
        if (!$job) {
            Response::fail('not_found', 'Job not found.', 404);
        }
        Response::ok(['job' => $this->jobPayload($job)]);
    }

    public function retryJob(Request $request, array $vars): void
    {
        $result = (new JobService())->retry((int)$vars['id'], $this->userId());
        if (empty($result['ok'])) {
            Response::fail($result['code'] ?? 'retry_failed', $result['message'] ?? 'Retry failed.', 422);
        }
        Response::ok(['job_id' => $result['job_id'], 'recharged' => $result['recharged'] ?? false], 'Job queued for retry.');
    }

    public function cancelJob(Request $request, array $vars): void
    {
        $result = (new JobService())->cancel((int)$vars['id'], $this->userId());
        if (empty($result['ok'])) {
            Response::fail($result['code'] ?? 'cancel_failed', $result['message'] ?? 'Cancel failed.', 422);
        }
        Response::ok(['job_id' => $result['job_id']], 'Job cancelled and reserved credit refunded.');
    }

    public function toggleFavorite(Request $request, array $vars): void
    {
        $repo = new AssetRepository();
        $asset = $repo->findOwned((int)$vars['id'], $this->userId());
        if (!$asset) {
            Response::fail('not_found', 'Image not found.', 404);
        }
        $favorite = $repo->toggleFavorite((int)$asset['id'], $this->userId());
        AuditService::log($favorite ? 'asset.favorite' : 'asset.unfavorite', 'generated_asset', (int)$asset['id']);
        Response::ok(['favorite' => $favorite]);
    }

    public function createVariation(Request $request, array $vars): void
    {
        $modifier = mb_substr(trim((string)$request->input('modifier', '')), 0, 255);
        $result = (new JobService())->variation((int)$vars['id'], $this->userId(), $modifier);
        if (empty($result['ok'])) {
            Response::fail($result['code'] ?? 'variation_failed', $result['message'] ?? 'Variation could not be queued.', 422, $result['errors'] ?? null);
        }
        Response::ok(['job_id' => $result['job_id'], 'parent_asset_id' => $result['parent_asset_id'] ?? null], 'Variation queued.');
    }

    public function tickle(Request $request): void
    {
        $summary = (new JobService())->processNext((int)Config::get('security.tickle_max_jobs', 2));
        Response::ok($summary, 'Queue drained.');
    }

    private function jobPayload(?array $job): ?array
    {
        if (!$job) {
            return null;
        }
        $asset = (new AssetRepository())->findByJob((int)$job['id']);
        $progress = match ($job['status']) {
            'queued' => 12,
            'processing' => 55,
            'succeeded' => 100,
            default => 0,
        };
        return [
            'id'          => (int)$job['id'],
            'status'      => $job['status'],
            'progress'    => $progress,
            'prompt'      => $job['prompt_text'] ?? '',
            'error'       => $job['error_message'] ?? '',
            'provider'    => $job['provider'],
            'queued_at'   => $job['queued_at'],
            'asset'       => $asset ? [
                'id'       => (int)$asset['id'],
                'url'      => route('download', ['id' => $asset['id']]),
                'width'    => (int)$asset['width'],
                'height'   => (int)$asset['height'],
                'mime'     => $asset['mime_type'],
                'favorite' => (bool)$asset['is_favorite'],
            ] : null,
        ];
    }
}
