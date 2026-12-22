<?php
/**
 * Orchestrates the core journey: submit → queue → process → moderate → persist asset →
 * download-ready. Credits: reserve (-1) on submit; charge (0) on success confirming the
 * reservation; refund (+1) on failure/rejection/cancel. Retry reuses an un-refunded
 * reservation and only re-reserves after a refund — the no-double-charge rule.
 */
class JobService
{
    public const COST = 1;

    public function submit(int $userId, array $input): array
    {
        $v = Validator::make($input, [
            'prompt_text'     => 'required|min:3|max:1200',
            'negative_prompt' => 'max:600',
            'style'           => 'in:none,photographic,illustration,oil,watercolor,pixel,neon,sketch',
            'aspect_ratio'    => 'in:1:1,3:4,4:3,16:9,9:16',
            'resolution'      => 'int',
            'seed'            => 'int',
            'title'           => 'max:190',
        ])->validate();
        if ($v->fails()) {
            return ['ok' => false, 'errors' => $v->errors()];
        }
        $data = $v->safe(['prompt_text', 'negative_prompt', 'style', 'aspect_ratio', 'resolution', 'seed', 'title']);

        $quota = new QuotaService();
        $plan = $quota->planForUser($userId);
        $preset = (int)($data['resolution'] ?? 1024);
        if (!in_array($preset, [1024, 1536, 2048], true)) {
            $preset = 1024;
        }
        if ($plan && $preset > (int)$plan['max_dimension']) {
            return ['ok' => false, 'errors' => ['resolution' => "Your plan allows a maximum edge of {$plan['max_dimension']}px."]];
        }

        $pdo = Database::pdo();
        $wsRepo = new WorkspaceRepository();
        try {
            $pdo->beginTransaction();
            $ws = $wsRepo->findByOwner($userId);
            if (!$ws) {
                $wsRepo->createForOwner($userId, 'Personal workspace', $plan ? (int)$plan['id'] : null);
                $ws = $wsRepo->findByOwner($userId);
            }
            // Row lock serializes credit checks per user (quota race protection).
            $wsRepo->lockForOwner($userId);
            if (!$quota->canAfford($userId, self::COST)) {
                $pdo->rollBack();
                return ['ok' => false, 'errors' => ['quota' => 'Not enough credits. Check your billing page or choose a smaller request.']];
            }

            $projectRepo = new ProjectRepository();
            $projectId = $projectRepo->create([
                'workspace_id'    => (int)$ws['id'],
                'user_id'         => $userId,
                'title'           => ($data['title'] ?? '') !== '' ? $data['title'] : mb_substr($data['prompt_text'], 0, 80),
                'prompt_text'     => $data['prompt_text'],
                'negative_prompt' => $data['negative_prompt'] ?? '',
                'style'           => $data['style'] ?: 'none',
                'aspect_ratio'    => $data['aspect_ratio'] ?: '1:1',
                'resolution'      => (string)$preset,
                'seed'            => ($data['seed'] ?? '') !== '' ? (int)$data['seed'] : null,
            ]);
            $projectRepo->updateStatus($projectId, 'queued');

            $provider = ProviderManager::current();
            $jobId = (new JobRepository())->create([
                'project_id'      => $projectId,
                'user_id'         => $userId,
                'provider'        => $provider->key(),
                'reserved_credits' => self::COST,
            ]);
            (new CreditRepository())->record($userId, 'reserve', -self::COST, $jobId, 'Credit reserved for generation #' . $jobId);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('job submit failed', ['error' => $e->getMessage()]);
            return ['ok' => false, 'errors' => ['system' => 'Could not queue the job. Please try again.']];
        }

        AuditService::log('job.submit', 'image_job', $jobId, ['provider' => $provider->key()]);
        return ['ok' => true, 'job_id' => $jobId, 'project_id' => $projectId];
    }

    public function processOne(array $job): array
    {
        $jobs = new JobRepository();
        $jobs->markProcessing((int)$job['id']);
        $moderation = new ModerationService();

        // Policy scan before spending a provider call.
        if (!$moderation->promptPasses((string)$job['prompt_text'])) {
            $jobs->finish((int)$job['id'], 'rejected', 'policy_keyword', 'Prompt matched a blocked content-policy term.');
            $moderation->rejectPrompt((int)$job['id'], (string)$job['prompt_text']);
            $this->refundIfReserved($job);
            (new ProjectRepository())->updateStatus((int)$job['project_id'], 'failed');
            NotificationService::push((int)$job['user_id'], 'job.rejected', 'Generation rejected',
                'Your prompt was rejected under content policy and the reserved credit was refunded.');
            return ['ok' => false, 'reason' => 'rejected'];
        }

        $quota = new QuotaService();
        $plan = $quota->planForUser((int)$job['user_id']);
        [$w, $h] = QuotaService::aspectDimensions(
            (string)$job['aspect_ratio'],
            (int)$job['resolution'],
            (int)$quota->maxDimension($plan)
        );

        $provider = ProviderManager::current();
        $result = $provider->generate([
            'prompt'          => (string)$job['prompt_text'],
            'negative_prompt' => (string)($job['negative_prompt'] ?? ''),
            'style'           => (string)$job['style'],
            'aspect'          => (string)$job['aspect_ratio'],
            'width'           => $w,
            'height'          => $h,
            'seed'            => $job['seed'] !== null ? (int)$job['seed'] : null,
        ]);

        if (empty($result['ok'])) {
            $jobs->finish(
                (int)$job['id'], 'failed',
                $result['error_code'] ?? 'provider_error',
                $result['error_message'] ?? 'Provider request failed.'
            );
            $this->refundIfReserved($job);
            (new ProjectRepository())->updateStatus((int)$job['project_id'], 'failed');
            NotificationService::push((int)$job['user_id'], 'job.failed', 'Generation failed',
                'Your image could not be generated: ' . ($result['error_message'] ?? 'provider error'));
            return ['ok' => false, 'reason' => 'failed', 'error' => $result['error_message'] ?? ''];
        }

        $meta = (new StorageService())->store($result['binary'], $result['mime'], (int)$job['id'], (int)$job['user_id']);
        if (!$meta) {
            $jobs->finish((int)$job['id'], 'failed', 'storage_error', 'Generated data failed validation or storage.');
            $this->refundIfReserved($job);
            (new ProjectRepository())->updateStatus((int)$job['project_id'], 'failed');
            return ['ok' => false, 'reason' => 'storage'];
        }

        $assetId = (new AssetRepository())->create([
            'job_id'       => (int)$job['id'],
            'project_id'   => (int)$job['project_id'],
            'user_id'      => (int)$job['user_id'],
            'storage_path' => $meta['storage_path'],
            'original_name' => $meta['original_name'],
            'mime_type'    => $meta['mime_type'],
            'width'        => $meta['width'],
            'height'       => $meta['height'],
            'file_size'    => $meta['file_size'],
            'checksum'     => $meta['checksum'],
        ]);

        $rule = !empty($result['sandbox']) ? 'sandbox_labeled_placeholder' : 'local_policy';
        $moderation->approveAsset($assetId, (int)$job['id'], $rule);

        if (!empty($result['provider_job_id'])) {
            $jobs->recordProviderId((int)$job['id'], (string)$result['provider_job_id']);
        }
        $jobs->finish((int)$job['id'], 'succeeded');
        (new CreditRepository())->record((int)$job['user_id'], 'charge', 0, (int)$job['id'],
            'Reservation consumed for successful generation.');
        (new ProjectRepository())->updateStatus((int)$job['project_id'], 'done');

        // Link variation parent when this job was created from an existing asset.
        if (!empty($job['parent_asset_id'])) {
            (new AssetRepository())->recordVariant(
                (int)$job['parent_asset_id'], $assetId, (string)($job['variation_modifier'] ?? '')
            );
        }

        NotificationService::push((int)$job['user_id'], 'job.succeeded', 'Image ready',
            'Your image was generated and added to your private gallery.');
        return ['ok' => true, 'asset_id' => $assetId, 'sandbox' => !empty($result['sandbox'])];
    }

    public function processNext(int $limit = 5): array
    {
        $summary = ['processed' => 0, 'succeeded' => 0, 'failed' => 0, 'rejected' => 0];
        foreach ((new JobRepository())->nextDue($limit) as $job) {
            try {
                $result = $this->processOne($job);
                $summary['processed']++;
                if (!empty($result['ok'])) {
                    $summary['succeeded']++;
                } elseif (($result['reason'] ?? '') === 'rejected') {
                    $summary['rejected']++;
                } else {
                    $summary['failed']++;
                }
            } catch (Throwable $e) {
                Logger::error('worker exception', ['job' => $job['id'], 'error' => $e->getMessage()]);
                (new JobRepository())->finish((int)$job['id'], 'failed', 'exception', $e->getMessage());
                $this->refundIfReserved($job);
                $summary['processed']++;
                $summary['failed']++;
            }
        }
        return $summary;
    }

    public function retry(int $jobId, int $userId): array
    {
        $jobs = new JobRepository();
        $job = $jobs->findOwned($jobId, $userId);
        if (!$job) {
            return ['ok' => false, 'code' => 'not_found', 'message' => 'Job not found.'];
        }
        if (!in_array($job['status'], ['failed', 'rejected'], true)) {
            return ['ok' => false, 'code' => 'invalid_state', 'message' => 'Only failed or rejected jobs can be retried.'];
        }

        $credits = new CreditRepository();
        $last = $credits->lastEntryForJob($jobId);
        $recharged = false;
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            (new WorkspaceRepository())->lockForOwner($userId);
            // Double-charge guard: re-reserve only after a previous refund.
            if (!$last || $last['event_type'] !== 'refund') {
                // Existing reservation still covers this retry.
            } else {
                if (!(new QuotaService())->canAfford($userId, self::COST)) {
                    $pdo->rollBack();
                    return ['ok' => false, 'code' => 'quota', 'message' => 'Not enough credits to retry this job.'];
                }
                $credits->record($userId, 'reserve', -self::COST, $jobId, 'Re-reserved credits after prior refund.');
                $recharged = true;
            }
            $stmt = $pdo->prepare(
                "UPDATE image_jobs SET status = 'queued', error_code = NULL, error_message = '', queued_at = UTC_TIMESTAMP()
                 WHERE id = ? AND user_id = ?"
            );
            $stmt->execute([$jobId, $userId]);
            (new ProjectRepository())->updateStatus((int)$job['project_id'], 'queued');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('job retry failed', ['job' => $jobId, 'error' => $e->getMessage()]);
            return ['ok' => false, 'code' => 'system', 'message' => 'The retry could not be queued.'];
        }
        AuditService::log('job.retry', 'image_job', $jobId, ['recharged' => $recharged]);
        return ['ok' => true, 'job_id' => $jobId, 'recharged' => $recharged];
    }

    public function cancel(int $jobId, int $userId): array
    {
        $jobs = new JobRepository();
        $job = $jobs->findOwned($jobId, $userId);
        if (!$job) {
            return ['ok' => false, 'code' => 'not_found', 'message' => 'Job not found.'];
        }
        if ($job['status'] !== 'queued') {
            return ['ok' => false, 'code' => 'invalid_state', 'message' => 'Only queued jobs can be cancelled.'];
        }
        $this->refundIfReserved($job);
        $jobs->finish($jobId, 'cancelled', 'cancelled_by_user', 'Cancelled before processing.');
        (new ProjectRepository())->updateStatus((int)$job['project_id'], 'failed');
        AuditService::log('job.cancel', 'image_job', $jobId);
        return ['ok' => true, 'job_id' => $jobId];
    }

    public function adminCancel(int $jobId): array
    {
        $jobs = new JobRepository();
        $job = $jobs->find($jobId);
        if (!$job) {
            return ['ok' => false, 'code' => 'not_found', 'message' => 'Job not found.'];
        }
        if ($job['status'] !== 'queued') {
            return ['ok' => false, 'code' => 'invalid_state', 'message' => 'Only queued jobs can be cancelled.'];
        }
        $this->refundIfReserved($job);
        $jobs->finish($jobId, 'cancelled', 'cancelled_by_admin', 'Cancelled by administrator.');
        (new ProjectRepository())->updateStatus((int)$job['project_id'], 'failed');
        AuditService::log('job.admin_cancel', 'image_job', $jobId);
        return ['ok' => true, 'job_id' => $jobId];
    }

    public function adminRetry(int $jobId): array
    {
        $jobs = new JobRepository();
        $job = $jobs->find($jobId);
        if (!$job) {
            return ['ok' => false, 'code' => 'not_found', 'message' => 'Job not found.'];
        }
        if (!in_array($job['status'], ['failed', 'rejected'], true)) {
            return ['ok' => false, 'code' => 'invalid_state', 'message' => 'Only failed or rejected jobs can be retried.'];
        }
        Database::pdo()->prepare(
            "UPDATE image_jobs SET status = 'queued', error_code = NULL, error_message = '', queued_at = UTC_TIMESTAMP() WHERE id = ?"
        )->execute([$jobId]);
        (new ProjectRepository())->updateStatus((int)$job['project_id'], 'queued');
        AuditService::log('job.admin_retry', 'image_job', $jobId);
        return ['ok' => true, 'job_id' => $jobId];
    }

    public function variation(int $assetId, int $userId, string $modifier): array
    {
        $assets = new AssetRepository();
        $asset = $assets->findOwned($assetId, $userId);
        if (!$asset) {
            return ['ok' => false, 'code' => 'not_found', 'message' => 'Asset not found or not yours.'];
        }
        $job = (new JobRepository())->find((int)$asset['job_id']);
        $project = (new ProjectRepository())->find((int)$job['project_id']);
        $prompt = $project['prompt_text'];
        if (trim($modifier) !== '') {
            $prompt .= ' — variation: ' . trim($modifier);
        }
        $result = $this->submit($userId, [
            'prompt_text'     => $prompt,
            'style'           => $project['style'],
            'aspect_ratio'    => $project['aspect_ratio'],
            'resolution'      => (string)$project['resolution'],
            'negative_prompt' => $project['negative_prompt'],
            'title'           => 'Variation of #' . $assetId,
        ]);
        if (!empty($result['ok'])) {
            $pdo = Database::pdo();
            $stmt = $pdo->prepare('UPDATE image_jobs SET parent_asset_id = ?, variation_modifier = ? WHERE id = ?');
            $stmt->execute([$assetId, mb_substr($modifier, 0, 255), $result['job_id']]);
            $result['parent_asset_id'] = $assetId;
            $result['modifier'] = $modifier;
        }
        return $result;
    }

    private function refundIfReserved(array $job): void
    {
        $credits = new CreditRepository();
        $last = $credits->lastEntryForJob((int)$job['id']);
        if ($last && $last['event_type'] === 'reserve') {
            $credits->record((int)$job['user_id'], 'refund', self::COST, (int)$job['id'],
                'Credits refunded; job did not produce an approved result.');
        }
    }
}
