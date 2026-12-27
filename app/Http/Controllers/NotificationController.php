<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\Push\FcmPushService;
use App\Services\Push\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markAsRead(Request $request, string $notificationId): RedirectResponse
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $notificationId)
            ->firstOrFail();

        if (! $notification->read_at) {
            $notification->markAsRead();
        }

        return redirect()->to($notification->data['action_url'] ?? url()->previous());
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        $branchData = \App\Services\NotificationService::getBranchFilteredNotifications($user, 100);
        $notifications = $branchData['filtered_notifications'] ?? collect();

        foreach ($notifications as $notification) {
            if (! $notification->read_at) {
                $notification->markAsRead();
            }
        }

        return back()->with('success', 'Notifications marked as read.');
    }

    public function vapidPublicKey(): JsonResponse
    {
        return response()->json([
            'publicKey' => config('services.webpush.public_key'),
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:2048'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:512'],
            'keys.auth' => ['required', 'string', 'max:512'],
            'contentEncoding' => ['nullable', 'string', 'max:32'],
        ]);

        $endpoint = $validated['endpoint'];

        $subscription = PushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $endpoint)],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['contentEncoding'] ?? 'aesgcm',
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'id' => $subscription->id,
        ]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048'],
        ]);

        $deleted = PushSubscription::where('user_id', $request->user()->id)
            ->where('endpoint_hash', hash('sha256', $validated['endpoint']))
            ->delete();

        return response()->json([
            'success' => true,
            'removed' => $deleted > 0,
        ]);
    }

    public function sendTestPush(Request $request, WebPushService $webPush, FcmPushService $fcmPush): JsonResponse
    {
        $user = $request->user();
        $payload = [
            'title' => 'MyAgenci Push Enabled',
            'body' => 'Push notifications are active on this device.',
            'url' => url('/'),
            'module' => 'system',
            'notification_type' => 'push_test',
            'priority' => 'high',
        ];

        $webSent = $webPush->sendToUser($user, $payload);
        $fcmSent = $fcmPush->sendToUser($user, $payload);

        return response()->json([
            'success' => true,
            'web_sent' => $webSent,
            'fcm_sent' => $fcmSent,
        ]);
    }
}
