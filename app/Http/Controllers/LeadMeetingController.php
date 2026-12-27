<?php

namespace App\Http\Controllers;

use App\Models\GoogleIntegration;
use App\Models\Lead;
use App\Models\LeadMeeting;
use App\Models\LeadReminder;
use App\Services\ActivityLogger;
use App\Services\DataVisibilityService;
use App\Services\GoogleMeetService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LeadMeetingController extends Controller
{
    public function __construct(
        private readonly DataVisibilityService $visibility,
        private readonly GoogleMeetService $googleMeet,
    ) {}

    public function store(Request $request, Lead $lead)
    {
        abort_unless($this->visibility->canAccessLead($lead), 403);

        $integration = GoogleIntegration::where('user_id', auth()->id())->first();
        if (! $integration) {
            return redirect()
                ->route('leads.show', ['lead' => $lead->id, 'tab' => 'meetings'])
                ->with('error', 'Please connect your Google account first to create a Google Meet link.');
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
            return redirect()
                ->route('leads.show', ['lead' => $lead->id, 'tab' => 'meetings'])
                ->with('error', $e->getMessage());
        }

        $meeting = LeadMeeting::create([
            'company_id'       => $lead->company_id ?? auth()->user()?->company_id,
            'lead_id'          => $lead->id,
            'provider'         => 'google_meet',
            'created_by'       => auth()->id(),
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

        if (class_exists(ActivityLogger::class)) {
            ActivityLogger::log('created', $lead, "Scheduled Google Meet: {$meeting->title}");
        }

        return redirect()
            ->route('leads.show', ['lead' => $lead->id, 'tab' => 'meetings'])
            ->with('success', 'Google Meet link created' . ($clientEmail ? " and calendar invite sent to {$clientEmail}." : '.'));
    }

    public function update(Request $request, Lead $lead, LeadMeeting $meeting)
    {
        abort_unless($this->visibility->canAccessLead($lead), 403);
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
            'updated_by'        => auth()->id(),
        ]);

        if (! empty($data['next_follow_up_at'])) {
            LeadReminder::create([
                'company_id' => $lead->company_id ?? auth()->user()?->company_id,
                'lead_id'    => $lead->id,
                'user_id'    => auth()->id(),
                'title'      => 'Meeting Follow-up: ' . $meeting->title,
                'type'       => 'meeting',
                'remind_at'  => $data['next_follow_up_at'] . ' 10:00:00',
                'notes'      => $data['meeting_notes'] ?? null,
            ]);
        }

        if (class_exists(ActivityLogger::class)) {
            ActivityLogger::log('updated', $lead, "Updated Google Meet ({$meeting->title}) status to {$data['status']}");
        }

        return redirect()
            ->route('leads.show', ['lead' => $lead->id, 'tab' => 'meetings'])
            ->with('success', 'Meeting update saved successfully.');
    }

    public function destroy(Lead $lead, LeadMeeting $meeting)
    {
        abort_unless($this->visibility->canAccessLead($lead), 403);
        abort_unless((int) $meeting->lead_id === (int) $lead->id, 404);

        if (! empty($meeting->google_event_id)) {
            $integration = GoogleIntegration::where('user_id', auth()->id())->first();
            if ($integration) {
                $this->googleMeet->deleteEvent($integration, $meeting->google_event_id);
            }
        }

        $meeting->delete();

        return redirect()
            ->route('leads.show', ['lead' => $lead->id, 'tab' => 'meetings'])
            ->with('success', 'Meeting deleted.');
    }
}
