<?php
/**
 * First-line moderation: keyword policy scan on the prompt (server-side), asset state
 * transitions (pending → approved / quarantined), and audit events. Provider-side
 * moderation fields, when the connected API returns them, are recorded verbatim.
 */
class ModerationService
{
    private const DEFAULT_BLOCKLIST = [
        'child exploitation', 'csam', 'nonconsensual intimate', 'explicit sexual content',
        'graphic gore', 'illegal weapons manufacturing', 'real person deepfake harassment',
    ];

    public function blocklist(): array
    {
        $stored = SettingsService::get('moderation.blocklist', null);
        if (is_array($stored) && $stored) {
            return $stored;
        }
        return self::DEFAULT_BLOCKLIST;
    }

    public function scanText(string $text): array
    {
        $haystack = mb_strtolower($text);
        $hits = [];
        foreach ($this->blocklist() as $term) {
            $term = mb_strtolower(trim($term));
            if ($term !== '' && mb_strpos($haystack, $term) !== false) {
                $hits[] = $term;
            }
        }
        return ['passes' => $hits === [], 'hits' => $hits, 'rule' => 'keyword_blocklist'];
    }

    public function promptPasses(string $prompt): bool
    {
        return $this->scanText($prompt)['passes'];
    }

    public function rejectPrompt(int $jobId, string $prompt): void
    {
        $scan = $this->scanText($prompt);
        (new ModerationRepository())->record(
            null, $jobId, 'keyword_blocklist', 'reject',
            'Blocked terms: ' . implode(', ', $scan['hits']), Auth::id()
        );
    }

    public function approveAsset(int $assetId, ?int $jobId, string $rule): void
    {
        (new AssetRepository())->setModerationStatus($assetId, 'approved');
        (new ModerationRepository())->record($assetId, $jobId, $rule, 'approve', 'Auto-approved under local policy.', Auth::id());
    }

    /** Admin (or auto) rejection: asset hidden from gallery, visible in moderation queue. */
    public function quarantineAsset(int $assetId, string $reason, ?int $actorId, string $rule = 'manual_review'): void
    {
        (new AssetRepository())->setModerationStatus($assetId, 'quarantined');
        (new ModerationRepository())->record($assetId, null, $rule, 'reject', $reason, $actorId);
    }

    public function approveByAdmin(int $assetId, ?int $actorId): void
    {
        (new AssetRepository())->setModerationStatus($assetId, 'approved');
        (new ModerationRepository())->record($assetId, null, 'manual_review', 'approve', 'Approved by moderator.', $actorId);
    }
}
