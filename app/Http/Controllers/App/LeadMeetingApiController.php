<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\GoogleIntegration;
use App\Models\Lead;
use App\Models\LeadMeeting;
use App\Models\LeadReminder;
use App\Services\ActivityLogger;
use App\Services\DataVisibilityService;
use App\Services\GoogleMeetService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LeadMeetingApiController extends Controller
{
    public function __construct(
        private readonly DataVisibilityService $visibility,
        private readonly GoogleMeetService $googleMeet,
    ) {}

    public function index(Request $request, Lead $lead): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->visibility->canAccessLead($lead, $user), 403);

        $meetings = $lead->meetings()
            ->with(['creator:id,name', 'updater:id,name'])
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->get();

        $integration = GoogleIntegration::where('user_id', $user->id)->first();
        $configured = $this->googleMeet->isConfigured();

        return response()->json([
            'status' => true,
            'data'   => [
                'meetings'               => $meetings->map(fn (LeadMeeting $m) => self::formatMeeting($m))->values(),
                'meetings_count'         => $meetings->count(),
                'google_meet_configured' => $configured,
                'google_connected'       => (bool) $integration,
                'google_email'           => $integration?->google_email,
                'google_auth_url'        => $configured
                    ? route('leads.google.auth.redirect', [
                        'return_to' => route('leads.show', ['lead' => $lead->id, 'tab' => 'meetings']),
                    ])
                    : null,
                'can_manage_meetings'    => (bool) ($user->can('leads.view') || $user->hasAdminLikeRole()),
            ],
        ]);
    }

    public function store(Request $request, Lead $lead): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->visibility->canAccessLead($lead, $user), 403);

        $integration = GoogleIntegration::where('user_id', $user->id)->first();
        if (! $integration) {
            return response()->json([
                'status'  => false,
                'code'    => 'GOOGLE_NOT_CONNECTED',
                'message' => 'Please connect your Google account first to create a Google Meet link.',
                'google_auth_url' => $this->googleMeet->isConfigured()
                    ? route('leads.google.auth.redirect', [
                        'return_to' => route('leads.show', ['lead' => $lead->id, 'tab' => 'meetings']),
                    ])
                    : null,
            ], 422);
        }

        $data = $request->validate([
            'title'            => ['required', 'string', 'max:255'],
            'scheduled_at'     => ['nullable', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:480'],
            'client_email'     => ['nullable', 'email', 'max:255'],
            'agenda'           => ['nullable', 'string', 'max:2000'],
        ]);

        $startAt = ! empty($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : now();
        $duration = (int) ($data['duration_minutes'] ?? 30);
        $clientEmail = $data['client_email'] ?? $lead->email;

        try {
            $created = $this->googleMeet->createMeeting(
                $integration,
                $data['title'],
                $startAt,
                $duration,
                $clientEmail,
                $data['agenda'] ?? null
            );
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $meeting = LeadMeeting::create([
            'company_id'       => $lead->company_id ?? $user->company_id,
            'lead_id'          => $lead->id,
            'provider'         => 'google_meet',
            'created_by'       => $user->id,
            'title'            => $data['title'],
            'room_name'        => 'gmeet-' . $lead->id . '-' . Str::lower(Str::random(8)),
            'google_event_id'  => $created['event_id'],
            'organizer_email'  => $created['organizer_email'],
            'client_email'     => $clientEmail,
            'meeting_url'      => $created['meeting_url'],
            'scheduled_at'     => $startAt,
            'duration_minutes' => $duration,
            'status'           => 'scheduled',
            'agenda'           => $data['agenda'] ?? null,
        ]);

        $meeting->load(['creator:id,name', 'updater:id,name']);

        if (class_exists(ActivityLogger::class)) {
            ActivityLogger::log('created', $lead, "Scheduled Google Meet: {$meeting->title}");
        }

        return response()->json([
            'status'  => true,
            'message' => 'Google Meet link created' . ($clientEmail ? " and calendar invite sent to {$clientEmail}." : '.'),
            'data'    => self::formatMeeting($meeting),
        ], 201);
    }

    public function update(Request $request, Lead $lead, LeadMeeting $meeting): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->visibility->canAccessLead($lead, $user), 403);
        abort_unless((int) $meeting->lead_id === (int) $lead->id, 404);

        $data = $request->validate([
            'status'            => ['required', 'string', Rule::in(array_keys(LeadMeeting::STATUSES))],
            'meeting_notes'     => ['nullable', 'string', 'max:5000'],
            'next_follow_up_at' => ['nullable', 'date'],
        ]);

        $meeting->update([
            'status'            => $data['status'],
            'meeting_notes'     => $data['meeting_notes'] ?? $meeting->meeting_notes,
            'next_follow_up_at' => $data['next_follow_up_at'] ?? null,
            'completed_at'      => $data['status'] === 'completed' ? now() : $meeting->completed_at,
            'updated_by'        => $user->id,
        ]);

        if (! empty($data['next_follow_up_at'])) {
            $followUpDate = Carbon::parse($data['next_follow_up_at'])->format('Y-m-d');
            LeadReminder::create([
                'company_id' => $lead->company_id ?? $user->company_id,
                'lead_id'    => $lead->id,
                'user_id'    => $user->id,
                'title'      => 'Meeting Follow-up: ' . $meeting->title,
                'type'       => 'meeting',
                'remind_at'  => $followUpDate . ' 10:00:00',
                'notes'      => $data['meeting_notes'] ?? null,
            ]);
        }

        $meeting->load(['creator:id,name', 'updater:id,name']);

        if (class_exists(ActivityLogger::class)) {
            ActivityLogger::log('updated', $lead, "Updated Google Meet ({$meeting->title}) status to {$data['status']}");
        }

        return response()->json([
            'status'  => true,
            'message' => 'Meeting update saved successfully.',
            'data'    => self::formatMeeting($meeting),
        ]);
    }

    public function destroy(Request $request, Lead $lead, LeadMeeting $meeting): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->visibility->canAccessLead($lead, $user), 403);
        abort_unless((int) $meeting->lead_id === (int) $lead->id, 404);

        if (! empty($meeting->google_event_id)) {
            $integration = GoogleIntegration::where('user_id', $user->id)->first();
            if ($integration) {
                $this->googleMeet->deleteEvent($integration, $meeting->google_event_id);
            }
        }

        $meeting->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Meeting deleted.',
        ]);
    }

    public static function formatMeeting(LeadMeeting $m): array
    {
        $meta = $m->status_meta;
        return [
            'id'                    => $m->id,
            'lead_id'               => $m->lead_id,
            'provider'              => $m->provider,
            'title'                 => $m->title,
            'room_name'             => $m->room_name,
            'google_event_id'       => $m->google_event_id,
            'organizer_email'       => $m->organizer_email,
            'client_email'          => $m->client_email,
            'meeting_url'           => $m->meeting_url,
            'scheduled_at'          => $m->scheduled_at?->toIso8601String(),
            'scheduled_at_display'  => $m->scheduled_at?->format('d M Y, h:i A'),
            'duration_minutes'      => (int) ($m->duration_minutes ?? 30),
            'status'                => $m->status,
            'status_label'          => $meta['label'] ?? ucfirst(str_replace('_', ' ', (string) $m->status)),
            'agenda'                => $m->agenda,
            'meeting_notes'         => $m->meeting_notes,
            'next_follow_up_at'     => $m->next_follow_up_at?->format('Y-m-d'),
            'next_follow_up_display'=> $m->next_follow_up_at?->format('d M Y'),
            'completed_at'          => $m->completed_at?->toIso8601String(),
            'completed_at_display'  => $m->completed_at?->format('d M Y, h:i A'),
            'creator'               => $m->creator ? ['id' => $m->creator->id, 'name' => $m->creator->name] : null,
            'updater'               => $m->updater ? ['id' => $m->updater->id, 'name' => $m->updater->name] : null,
            'created_at'            => $m->created_at?->toIso8601String(),
        ];
    }
}
