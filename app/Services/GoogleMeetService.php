<?php

namespace App\Services;

use App\Models\GoogleIntegration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleMeetService
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const USERINFO_URL = 'https://www.googleapis.com/oauth2/v2/userinfo';
    private const CALENDAR_EVENTS_URL = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';

    public function isConfigured(): bool
    {
        return ! empty(config('services.google.client_id'))
            && ! empty(config('services.google.client_secret'));
    }

    public function getRedirectUri(): string
    {
        $configured = trim((string) config('services.google.redirect'));
        if ($configured !== '') {
            return preg_replace('#(?<!:)//+#', '/', $configured);
        }

        return route('leads.google.auth.callback');
    }

    public function getAuthUrl(string $state = ''): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google OAuth credentials (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET) are not configured in .env.');
        }

        $params = [
            'client_id'     => config('services.google.client_id'),
            'redirect_uri'  => $this->getRedirectUri(),
            'response_type' => 'code',
            'scope'         => 'https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/userinfo.email',
            'access_type'   => 'offline',
            'prompt'        => 'consent',
            'state'         => $state,
        ];

        return self::AUTH_URL . '?' . http_build_query($params);
    }

    public function handleCallback(string $code, User $user): GoogleIntegration
    {
        $response = Http::asForm()->post(self::TOKEN_URL, [
            'code'          => $code,
            'client_id'     => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri'  => $this->getRedirectUri(),
            'grant_type'    => 'authorization_code',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Failed to exchange Google OAuth code: ' . $response->body());
        }

        $tokenData = $response->json();
        $accessToken = $tokenData['access_token'] ?? null;
        if (! $accessToken) {
            throw new RuntimeException('Google did not return an access token.');
        }

        $grantedScopes = (string) ($tokenData['scope'] ?? '');
        if ($grantedScopes !== '' && ! str_contains($grantedScopes, 'calendar')) {
            throw new RuntimeException('Google Calendar permission was not granted. Please reconnect and tick the Google Calendar permission checkbox.');
        }

        $userInfo = Http::withToken($accessToken)->get(self::USERINFO_URL);
        $googleEmail = $userInfo->successful() ? ($userInfo->json('email') ?? null) : null;

        $existing = GoogleIntegration::where('user_id', $user->id)->first();
        $refreshToken = $tokenData['refresh_token'] ?? $existing?->refresh_token;

        return GoogleIntegration::updateOrCreate(
            ['user_id' => $user->id],
            [
                'company_id'    => $user->company_id,
                'google_email'  => $googleEmail ?? $existing?->google_email,
                'access_token'  => $accessToken,
                'refresh_token' => $refreshToken,
                'expires_at'    => now()->addSeconds((int) ($tokenData['expires_in'] ?? 3600)),
            ]
        );
    }

    public function getValidAccessToken(GoogleIntegration $integration): string
    {
        if (! $integration->isExpired()) {
            return $integration->access_token;
        }

        if (empty($integration->refresh_token)) {
            throw new RuntimeException('Google session expired. Please reconnect your Google account.');
        }

        $response = Http::asForm()->post(self::TOKEN_URL, [
            'client_id'     => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'refresh_token' => $integration->refresh_token,
            'grant_type'    => 'refresh_token',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Failed to refresh Google access token. Please reconnect your Google account.');
        }

        $data = $response->json();
        $newToken = $data['access_token'] ?? null;
        if (! $newToken) {
            throw new RuntimeException('Google did not return a refreshed access token.');
        }

        $integration->update([
            'access_token' => $newToken,
            'expires_at'   => now()->addSeconds((int) ($data['expires_in'] ?? 3600)),
        ]);

        return $newToken;
    }

    /**
     * Create a Google Calendar event with a Google Meet video conference link.
     *
     * @return array{event_id: string, meeting_url: string, organizer_email: ?string}
     */
    public function createMeeting(
        GoogleIntegration $integration,
        string $title,
        Carbon $startAt,
        int $durationMinutes = 30,
        ?string $clientEmail = null,
        ?string $agenda = null
    ): array {
        $accessToken = $this->getValidAccessToken($integration);
        $timezone = config('app.timezone', 'Asia/Kolkata');
        $endAt = $startAt->copy()->addMinutes(max(5, $durationMinutes));

        $payload = [
            'summary'     => $title,
            'description' => $agenda ?: '',
            'start'       => [
                'dateTime' => $startAt->copy()->timezone($timezone)->toRfc3339String(),
                'timeZone' => $timezone,
            ],
            'end'         => [
                'dateTime' => $endAt->copy()->timezone($timezone)->toRfc3339String(),
                'timeZone' => $timezone,
            ],
            'conferenceData' => [
                'createRequest' => [
                    'requestId'             => (string) Str::uuid(),
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                ],
            ],
        ];

        if (! empty($clientEmail) && filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            $payload['attendees'] = [
                ['email' => $clientEmail],
            ];
        }

        $query = http_build_query([
            'conferenceDataVersion' => 1,
            'sendUpdates'           => ! empty($payload['attendees']) ? 'all' : 'none',
        ]);

        $response = Http::withToken($accessToken)
            ->post(self::CALENDAR_EVENTS_URL . '?' . $query, $payload);

        if (! $response->successful()) {
            $err = $response->json('error.message') ?? $response->body();
            if (str_contains(strtolower((string) $err), 'insufficient authentication scopes')) {
                throw new RuntimeException('Google Calendar permission is missing. Please click Disconnect, then Connect Google Account again and tick the Google Calendar permission checkbox.');
            }
            throw new RuntimeException('Google Calendar API error: ' . $err);
        }

        $event = $response->json();
        $meetUrl = $event['hangoutLink'] ?? null;

        if (! $meetUrl && ! empty($event['conferenceData']['entryPoints'])) {
            foreach ($event['conferenceData']['entryPoints'] as $ep) {
                if (($ep['entryPointType'] ?? '') === 'video' && ! empty($ep['uri'])) {
                    $meetUrl = $ep['uri'];
                    break;
                }
            }
        }

        if (! $meetUrl) {
            throw new RuntimeException('Google Calendar event was created, but no Google Meet link was returned.');
        }

        return [
            'event_id'        => $event['id'],
            'meeting_url'     => $meetUrl,
            'organizer_email' => $integration->google_email,
        ];
    }

    public function deleteEvent(GoogleIntegration $integration, string $eventId): void
    {
        try {
            $accessToken = $this->getValidAccessToken($integration);
            Http::withToken($accessToken)->delete(self::CALENDAR_EVENTS_URL . '/' . urlencode($eventId));
        } catch (\Throwable $e) {
            // Best-effort cleanup; do not block local deletion
        }
    }
}
