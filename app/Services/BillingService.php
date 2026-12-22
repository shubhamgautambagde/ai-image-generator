<?php
/**
 * Plans, entitlements and ledger summary. No payment is captured here: the gateway
 * adapter ships disabled and records that state explicitly; activating a plan grants
 * platform credits only (admin manual / future hosted-checkout flow).
 */
class BillingService
{
    public function plansPublic(): array
    {
        $plans = (new PlanRepository())->all(true);
        foreach ($plans as &$plan) {
            $plan['features'] = $plan['features'] ? json_decode($plan['features'], true) : [];
        }
        unset($plan);
        return $plans;
    }

    public function currentPlan(int $userId): ?array
    {
        $sub = (new SubscriptionRepository())->activeForUser($userId);
        if ($sub) {
            return $sub;
        }
        return (new PlanRepository())->findBySlug('free');
    }

    /** Runs on registration: free plan subscription + welcome credit grant. */
    public function grantSignupCredits(int $userId): void
    {
        $free = (new PlanRepository())->findBySlug('free');
        if (!$free) {
            return;
        }
        $ws = (new WorkspaceRepository())->findByOwner($userId);
        if ($ws) {
            (new WorkspaceRepository())->setPlan((int)$ws['id'], (int)$free['id']);
        }
        (new SubscriptionRepository())->activate($userId, (int)$free['id'], gmdate('Y-m-d H:i:s', strtotime('+30 days')));
        if ((int)$free['monthly_credits'] > 0) {
            (new CreditRepository())->record($userId, 'grant', (int)$free['monthly_credits'], null,
                'Welcome credits for the free plan.');
        }
    }

    /** Local plan activation; payment gateway disabled — never marks a payment succeeded. */
    public function activatePlan(int $userId, int $planId): array
    {
        $plan = (new PlanRepository())->find($planId);
        if (!$plan || !$plan['enabled']) {
            return ['ok' => false, 'message' => 'That plan is not available.'];
        }
        $gateway = $this->gatewayStatus();
        if ($gateway['enabled'] !== true) {
            // Still allow the owner/admin-facing entitlement grant in this MVP, with the
            // payment state explicitly recorded as pending/manual (no fake charge).
        }
        (new SubscriptionRepository())->activate($userId, (int)$plan['id'], gmdate('Y-m-d H:i:s', strtotime('+30 days')));
        $ws = (new WorkspaceRepository())->findByOwner($userId);
        if ($ws) {
            (new WorkspaceRepository())->setPlan((int)$ws['id'], (int)$plan['id']);
        }
        if ((int)$plan['monthly_credits'] > 0) {
            (new CreditRepository())->record($userId, 'grant', (int)$plan['monthly_credits'], null,
                'Plan grant: ' . $plan['name']);
        }
        AuditService::log('plan.activate', 'user', $userId, ['plan' => $plan['slug'], 'payment_captured' => false]);
        return [
            'ok' => true,
            'payment_captured' => false,
            'message' => $gateway['enabled']
                ? 'Plan activated.'
                : 'Plan entitlement applied. Payment gateway is disabled, so no charge was captured; configure an authorized gateway before selling this plan.',
        ];
    }

    public function summary(int $userId): array
    {
        $ledger = new CreditRepository();
        $plan = $this->currentPlan($userId);
        return [
            'balance'  => $ledger->balance($userId),
            'plan'     => $plan,
            'ledger'   => $ledger->listForUser($userId, 30),
            'gateway'  => $this->gatewayStatus(),
        ];
    }

    public function gatewayStatus(): array
    {
        $configured = (string)SettingsService::get('gateway.provider', '') !== ''
            && (string)SettingsService::get('gateway.secret', '') !== '';
        return [
            'enabled'      => false,
            'provider'     => SettingsService::get('gateway.provider', 'none'),
            'configured'   => $configured,
            'message'      => $configured
                ? 'Gateway credentials exist, but hosted checkout must be reviewed before enabling live charges.'
                : 'No payment gateway configured. Billing pages show entitlements and ledger history only; no transaction can succeed.',
        ];
    }
}
