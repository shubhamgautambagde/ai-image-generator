<?php
/**
 * Payment provider webhook receiver. The live gateway is disabled in this MVP; the
 * endpoint still enforces signature verification and idempotency so enabling a hosted
 * checkout later does not reopen replay or forged-callback risks.
 */
class WebhookController extends Controller
{
    public function gateway(Request $request): void
    {
        $secret = (string)SettingsService::get('gateway.webhook_secret', '');
        if ($secret === '') {
            Response::fail('gateway_disabled', 'No webhook secret configured; callbacks ignored.', 503);
        }
        $raw = file_get_contents('php://input') ?: '';
        $signature = (string)$request->header('X-Signature', '');
        $expected = hash_hmac('sha256', $raw, $secret);
        if ($signature === '' || !hash_equals($expected, $signature)) {
            Logger::warning('webhook signature mismatch');
            Response::fail('bad_signature', 'Signature verification failed.', 403);
        }

        $payload = json_decode($raw, true) ?: [];
        $eventRef = (string)($payload['id'] ?? hash('sha256', $raw));
        $repo = new WebhookRepository();
        if ($repo->seen('gateway', $eventRef)) {
            Response::ok(['duplicate' => true, 'received' => true]);
        }
        $eventId = $repo->record('gateway', $eventRef, hash('sha256', $raw));

        // No transaction mutation while the gateway itself is disabled; record and ack.
        $repo->markProcessed($eventId);
        Logger::info('webhook received (gateway disabled; no transaction created)', ['ref' => $eventRef]);
        Response::ok(['received' => true, 'id' => $eventId]);
    }
}
