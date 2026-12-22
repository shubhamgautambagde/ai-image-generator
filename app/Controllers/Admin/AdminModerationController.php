<?php
class AdminModerationController extends Controller
{
    public function index(Request $request): void
    {
        $filters = ['status' => (string)$request->query('status', 'quarantined')];
        $this->view('admin/moderation', [
            'title'  => 'Moderation queue',
            'assets' => (new AssetRepository())->listForModeration($filters, 50, 0),
        ], 'admin');
    }

    public function preview(Request $request, array $vars): void
    {
        $asset = (new AssetRepository())->find((int)$vars['id']);
        if (!$asset) {
            Response::notFound();
        }
        if (!(new StorageService())->stream($asset, true)) {
            Response::notFound();
        }
        exit;
    }

    public function decision(Request $request, array $vars): void
    {
        $asset = (new AssetRepository())->find((int)$vars['id']);
        if (!$asset) {
            Flash::add('error', 'Asset not found.');
            Response::redirect(route('admin.moderation'));
        }
        $decision = (string)$request->input('decision', '');
        $reason = trim((string)$request->input('reason', ''));
        $service = new ModerationService();
        if ($decision === 'approve') {
            $service->approveByAdmin((int)$asset['id'], $this->userId());
            AuditService::log('admin.moderation_approve', 'generated_asset', (int)$asset['id']);
            Flash::add('success', 'Asset approved and visible in the owner’s gallery.');
        } elseif ($decision === 'reject') {
            $service->quarantineAsset((int)$asset['id'], $reason ?: 'Rejected by moderator.', $this->userId());
            AuditService::log('admin.moderation_reject', 'generated_asset', (int)$asset['id']);
            Flash::add('success', 'Asset quarantined from the public/private gallery view.');
        } else {
            Flash::add('error', 'Unknown moderation decision.');
        }
        Response::redirect(route('admin.moderation'));
    }
}
