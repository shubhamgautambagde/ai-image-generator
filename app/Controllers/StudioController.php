<?php
class StudioController extends Controller
{
    public const STYLES = [
        'none' => 'No style', 'photographic' => 'Photographic', 'illustration' => 'Illustration',
        'oil' => 'Oil painting', 'watercolor' => 'Watercolor', 'pixel' => 'Pixel art',
        'neon' => 'Neon glow', 'sketch' => 'Pencil sketch',
    ];

    public const ASPECTS = [
        '1:1' => 'Square 1:1', '3:4' => 'Portrait 3:4', '4:3' => 'Landscape 4:3',
        '16:9' => 'Wide 16:9', '9:16' => 'Story 9:16',
    ];

    public const RESOLUTIONS = [1024 => 'Standard (~1k edge)', 1536 => 'High (~1.5k edge)', 2048 => 'Ultra (~2k edge)'];

    public function show(): void
    {
        $userId = $this->userId();
        $this->view('app/studio', [
            'title'      => 'Studio',
            'styles'     => self::STYLES,
            'aspects'    => self::ASPECTS,
            'resolutions' => self::RESOLUTIONS,
            'balance'    => (new CreditRepository())->balance($userId),
            'plan'       => (new BillingService())->currentPlan($userId),
            'recentJobs' => (new JobRepository())->listForUser($userId, [], 8, 0),
            'providers'  => ProviderManager::statuses(),
            'sandbox'    => ProviderManager::current()->key() === 'sandbox',
        ], 'app');
    }
}
