<?php

namespace App\Services\Push;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class WebPushService
{
    public function sendToUser(User $user, array $payload): int
    {
        $subscriptions = $user->pushSubscriptions()->get();
        if ($subscriptions->isEmpty()) {
            return 0;
        }

        return $this->sendToSubscriptions($subscriptions, $payload);
    }

    /**
     * @param iterable<PushSubscription> $subscriptions
     */
    public function sendToSubscriptions(iterable $subscriptions, array $payload): int
    {
        if (! config('services.webpush.enabled', true)) {
            return 0;
        }

        $publicKey = config('services.webpush.public_key');
        $privateKey = config('services.webpush.private_key');

        if (empty($publicKey) || empty($privateKey)) {
            return 0;
        }

        $subject = config('services.webpush.subject') ?: 'mailto:admin@myagenci.ai';

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => $subject,
                    'publicKey' => $publicKey,
                    'privateKey' => $privateKey,
                ],
            ]);
            $webPush->setReuseVAPIDHeaders(true);
        } catch (Throwable $e) {
            Log::warning('WebPush initialization failed.', ['error' => $e->getMessage()]);
            return 0;
        }

        $encodedPayload = json_encode($this->formatWebPayload($payload));
        $byEndpoint = [];

        foreach ($subscriptions as $sub) {
            if (! $sub instanceof PushSubscription || empty($sub->endpoint)) {
                continue;
            }

            $byEndpoint[$sub->endpoint] = $sub;

            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aesgcm',
                ]),
                $encodedPayload,
                [
                    'TTL' => 86400,
                    'urgency' => 'high',
                ]
            );
        }

        if ($byEndpoint === []) {
            return 0;
        }

        $sent = 0;

        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getEndpoint();
            $model = $byEndpoint[$endpoint] ?? null;

            if ($report->isSuccess()) {
                if ($model) {
                    $model->forceFill(['last_used_at' => now()])->save();
                }
                $sent++;
                continue;
            }

            if ($report->isSubscriptionExpired()) {
                if ($model) {
                    $model->delete();
                }
                continue;
            }

            Log::warning('WebPush delivery failed.', [
                'endpoint' => $endpoint,
                'reason' => $report->getReason(),
            ]);
        }

        return $sent;
    }

    private function formatWebPayload(array $payload): array
    {
        $icon = $payload['icon'] ?? asset('images/de5a089ae19a67b2b6f7f59203abf1b0ba0f9474.png');

        $baseTag = (string) ($payload['tag'] ?? ($payload['notification_type'] ?? 'myagenci-notification'));
        $uniqueTag = $baseTag . (! empty($payload['request_id']) ? '-' . $payload['request_id'] : '') . '-' . time();

        return [
            'title' => (string) ($payload['title'] ?? 'MyAgenci Notification'),
            'body' => (string) ($payload['body'] ?? ($payload['message'] ?? 'You have a new update.')),
            'icon' => $icon,
            'badge' => $payload['badge'] ?? $icon,
            'tag' => $uniqueTag,
            'data' => [
                'url' => $payload['url'] ?? ($payload['action_url'] ?? url('/')),
                'module' => $payload['module'] ?? null,
                'notification_type' => $payload['notification_type'] ?? null,
                'request_type' => $payload['request_type'] ?? null,
                'request_id' => $payload['request_id'] ?? null,
            ],
        ];
    }
}
