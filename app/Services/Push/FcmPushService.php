<?php

namespace App\Services\Push;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FcmPushService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const TOKEN_URI = 'https://oauth2.googleapis.com/token';

    public function sendToUser(User $user, array $payload): int
    {
        $tokens = $user->deviceTokens()
            ->where('is_active', true)
            ->get();

        if ($tokens->isEmpty()) {
            return 0;
        }

        return $this->sendToTokens($tokens, $payload);
    }

    /**
     * @param iterable<DeviceToken> $tokens
     */
    public function sendToTokens(iterable $tokens, array $payload): int
    {
        if (! config('services.fcm.enabled', true)) {
            return 0;
        }

        $credentials = $this->loadCredentials();
        if (! $credentials) {
            return 0;
        }

        $projectId = config('services.fcm.project_id') ?: ($credentials['project_id'] ?? null);
        if (! $projectId) {
            Log::warning('FCM push skipped: missing FCM_PROJECT_ID.');
            return 0;
        }

        $accessToken = $this->getAccessToken($credentials);
        if (! $accessToken) {
            return 0;
        }

        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $title = (string) ($payload['title'] ?? 'MyAgenci Notification');
        $body = (string) ($payload['body'] ?? ($payload['message'] ?? 'You have a new update.'));
        $priority = strtolower((string) ($payload['priority'] ?? 'high')) === 'low' ? 'NORMAL' : 'HIGH';
        $data = $this->stringifyData($payload);

        $sent = 0;

        foreach ($tokens as $deviceToken) {
            if (! $deviceToken instanceof DeviceToken || empty($deviceToken->token)) {
                continue;
            }

            try {
                $response = Http::withToken($accessToken)
                    ->timeout(10)
                    ->post($endpoint, [
                        'message' => [
                            'token' => $deviceToken->token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => $data,
                            'android' => [
                                'priority' => $priority,
                                'notification' => [
                                    'sound' => 'default',
                                ],
                            ],
                            'apns' => [
                                'payload' => [
                                    'aps' => [
                                        'sound' => 'default',
                                    ],
                                ],
                            ],
                        ],
                    ]);

                if ($response->successful()) {
                    $deviceToken->forceFill(['last_used_at' => now()])->save();
                    $sent++;
                    continue;
                }

                $errorBody = $response->json();
                $errorStatus = $errorBody['error']['status'] ?? '';
                $errorMessage = $errorBody['error']['message'] ?? $response->body();

                if ($this->isUnregisteredResponse($response->status(), (string) $errorStatus, (string) $errorMessage)) {
                    $deviceToken->forceFill(['is_active' => false])->save();
                    Log::info('Deactivated stale FCM device token.', ['device_token_id' => $deviceToken->id]);
                } else {
                    Log::warning('FCM push delivery failed.', [
                        'device_token_id' => $deviceToken->id,
                        'status' => $response->status(),
                        'error' => $errorMessage,
                    ]);
                }
            } catch (Throwable $e) {
                Log::warning('FCM push request exception.', [
                    'device_token_id' => $deviceToken->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $sent;
    }

    private function loadCredentials(): ?array
    {
        $configuredPath = config('services.fcm.credentials');
        if (empty($configuredPath)) {
            return null;
        }

        $path = $this->resolvePath((string) $configuredPath);
        if (! file_exists($path) || ! is_readable($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
            Log::warning('FCM push skipped: invalid Firebase service account JSON.', ['path' => $path]);
            return null;
        }

        return $decoded;
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path)) {
            return $path;
        }

        return base_path($path);
    }

    private function getAccessToken(array $credentials): ?string
    {
        $cacheKey = 'fcm_oauth_access_token_' . md5((string) ($credentials['client_email'] ?? 'default'));

        return Cache::remember($cacheKey, 3000, function () use ($credentials) {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => self::SCOPE,
                'aud' => self::TOKEN_URI,
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signingInput = $header . '.' . $claims;
            $signature = '';

            if (! openssl_sign($signingInput, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                Log::error('FCM push failed: unable to sign Google OAuth JWT.');
                return null;
            }

            $jwt = $signingInput . '.' . $this->base64UrlEncode($signature);

            $response = Http::asForm()
                ->timeout(10)
                ->post(self::TOKEN_URI, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (! $response->successful()) {
                Log::error('FCM OAuth token exchange failed.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }

            return $response->json('access_token');
        });
    }

    private function stringifyData(array $payload): array
    {
        $fields = [
            'title' => $payload['title'] ?? 'Notification',
            'body' => $payload['body'] ?? ($payload['message'] ?? ''),
            'module' => $payload['module'] ?? '',
            'notification_type' => $payload['notification_type'] ?? '',
            'request_type' => $payload['request_type'] ?? '',
            'request_id' => $payload['request_id'] ?? '',
            'action_url' => $payload['url'] ?? ($payload['action_url'] ?? ''),
            'priority' => $payload['priority'] ?? 'medium',
        ];

        $result = [];
        foreach ($fields as $key => $value) {
            if ($value !== null && $value !== '') {
                $result[$key] = is_scalar($value) ? (string) $value : json_encode($value);
            }
        }

        return $result;
    }

    private function isUnregisteredResponse(int $httpStatus, string $errorStatus, string $errorMessage): bool
    {
        if ($httpStatus === 404 || $errorStatus === 'UNREGISTERED') {
            return true;
        }

        return $errorStatus === 'INVALID_ARGUMENT'
            && str_contains(strtolower($errorMessage), 'registration token');
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
