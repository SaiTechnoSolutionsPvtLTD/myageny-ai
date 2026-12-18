<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\Push\FcmPushService;
use App\Services\Push\WebPushService;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class PushChannel
{
    public function __construct(
        private readonly FcmPushService $fcmPush,
        private readonly WebPushService $webPush,
    ) {
    }

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User) {
            return;
        }

        $payload = method_exists($notification, 'toPush')
            ? $notification->toPush($notifiable)
            : (method_exists($notification, 'toArray') ? $notification->toArray($notifiable) : []);

        if (! is_array($payload) || empty($payload)) {
            return;
        }

        try {
            $this->webPush->sendToUser($notifiable, $payload);
        } catch (Throwable $e) {
            Log::warning('WebPush channel error.', [
                'user_id' => $notifiable->id,
                'error' => $e->getMessage(),
            ]);
        }

        try {
            $this->fcmPush->sendToUser($notifiable, $payload);
        } catch (Throwable $e) {
            Log::warning('FCM push channel error.', [
                'user_id' => $notifiable->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
