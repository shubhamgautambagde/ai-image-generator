<?php
/**
 * Plan/credit entitlement. Credits are consumed per generation; balance comes from the
 * signed ledger. Plan caps maximum image dimension; cost of one generation = 1 credit.
 */
class QuotaService
{
    public const CREDITS_PER_JOB = 1;

    public function planForUser(int $userId): ?array
    {
        $ws = (new WorkspaceRepository())->findByOwner($userId);
        if (!$ws || !$ws['plan_id']) {
            return (new PlanRepository())->findBySlug('free');
        }
        return (new PlanRepository())->find((int)$ws['plan_id']);
    }

    public function balance(int $userId): int
    {
        return (new CreditRepository())->balance($userId);
    }

    public function canAfford(int $userId, int $cost = self::CREDITS_PER_JOB): bool
    {
        return $this->balance($userId) >= $cost;
    }

    public function maxDimension(?array $plan = null): int
    {
        $plan = $plan ?: $this->planForUser(Auth::id() ?? 0);
        return (int)($plan['max_dimension'] ?? 1024);
    }

    public static function aspectDimensions(string $aspect, int $presetLongEdge, int $cap): array
    {
        $map = [
            '1:1'  => [1, 1],
            '3:4'  => [3, 4],
            '4:3'  => [4, 3],
            '16:9' => [16, 9],
            '9:16' => [9, 16],
        ];
        [$rw, $rh] = $map[$aspect] ?? [1, 1];
        $long = min($presetLongEdge, $cap);
        if ($rw >= $rh) {
            $w = $long;
            $h = (int)round($long * $rh / $rw);
        } else {
            $h = $long;
            $w = (int)round($long * $rw / $rh);
        }
        // Even dimensions, minimum 256.
        $w = max(256, (int)$w & ~1);
        $h = max(256, (int)$h & ~1);
        return [$w, $h];
    }
}
