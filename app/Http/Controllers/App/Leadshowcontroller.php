<?php

// ================================================================
// FILE: app/Http/Controllers/App/LeadShowController.php
// Handles all sub-resource actions on a Lead for the mobile app:
//   Call Updates, Reminders, Products, Product Payments, Quotations
// ================================================================

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadCallUpdate;
use App\Models\LeadProduct;
use App\Models\Product;
use App\Models\LeadProductPayment;
use App\Models\LeadReminder;
use App\Models\LeadProductPriceRequest;
use App\Models\Quotation;
use App\Models\QuotationSetting;
use App\Models\QuotationItem;
use App\Services\ActivityLogger;
use App\Services\DataVisibilityService;
use App\Services\QuotationNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Barryvdh\DomPDF\Facade\Pdf;
use Throwable;

#[OA\Tag(name: "Lead Sub-Resources", description: "Call updates, reminders, products, payments, and quotations on a lead")]

class LeadShowController extends Controller
{
    public function __construct(private readonly DataVisibilityService $visibility) {}

    // ════════════════════════════════════════════════════════════════
    // CALL UPDATES
    // ════════════════════════════════════════════════════════════════

    #[OA\Post(
        path: "/api/mobile/leads/{lead}/calls",
        summary: "Add a call update to a lead",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead", in: "path", required: true, description: "Lead ID", schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["called_at", "call_type", "outcome"],
                properties: [
                    new OA\Property(property: "called_at",         type: "string", format: "date-time", example: "2027-01-15T10:30:00"),
                    new OA\Property(property: "call_type",         type: "string", enum: ["outgoing", "incoming", "missed"], example: "outgoing"),
                    new OA\Property(property: "duration_minutes",  type: "integer", nullable: true, example: 15),
                    new OA\Property(property: "outcome",           type: "string", example: "interested", description: "Key from LeadCallUpdate::OUTCOMES"),
                    new OA\Property(property: "notes",             type: "string", nullable: true, example: "Customer wants demo next week"),
                    new OA\Property(property: "next_follow_up",    type: "string", format: "date", nullable: true, example: "2027-01-22"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Call update created",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Call update added successfully."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 401, description: "Unauthenticated", content: new OA\JsonContent(ref: "#/components/schemas/UnauthenticatedResponse")),
            new OA\Response(response: 404, description: "Lead not found",   content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 422, description: "Validation error", content: new OA\JsonContent(ref: "#/components/schemas/ValidationErrorResponse")),
        ]
    )]

    public function storeCall(Request $request, Lead $lead): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        $data = $request->validate([
            // call_type / duration_minutes / client-supplied called_at are no
            // longer required — web dropped them from the schema. Kept nullable
            // here only so older app builds mid-rollout don't hard-fail.
            'call_type'                => ['nullable', 'in:outgoing,incoming,missed'],
            'duration_minutes'         => ['nullable', 'integer', 'min:0'],
            'outcome'                  => ['required'],
            // Matches the key the Flutter form already sends today
            // (outcome_subcategory_id) — no app-side payload change needed.
            'outcome_subcategory_id'   => ['required'],
            'notes'                    => ['nullable', 'string', 'max:1000'],
            'next_follow_up'           => ['nullable', 'date', 'after_or_equal:today'],
            'followup_time'            => ['nullable'],
            'reminder_remarks'         => ['nullable', 'string', 'max:500'],
        ]);

        $data['lead_id']             = $lead->id;
        // Server time, not client time — same as web. Avoids device-clock/
        // timezone drift landing in call history.
        $data['called_at']           = now();
        $data['outcome_subcategory'] = $data['outcome_subcategory_id'];
        unset($data['outcome_subcategory_id']);
        $data['user_id']             = $request->user()->id;
        $data['company_id']          = $lead->company_id;

        $call = LeadCallUpdate::create($data);
        $call->load(['outCome', 'outComeSubCategory']);

        ActivityLogger::logCallUpdate('create', $call, $lead, $request->user());

        if (! empty($request->next_follow_up)) {
            $reminderTitle = trim((string) $request->reminder_remarks);
            if ($reminderTitle === '') {
                $reminderTitle = 'Follow-up Call: ' . ($request->outcome ?: 'Lead Follow-up');
            }

            \App\Models\LeadReminder::create([
                'lead_id'        => $lead->id,
                'user_id'        => $request->user()->id,
                'title'          => \Illuminate\Support\Str::limit($reminderTitle, 150),
                'description'    => $request->notes ? \Illuminate\Support\Str::limit((string) $request->notes, 500) : null,
                'remind_at'      => $request->next_follow_up,
                'remainder_time' => $request->followup_time ?: '10:00:00',
                'type'           => 'follow_up',
                'priority'       => 'high',
            ]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Call update added successfully.',
            'data'    => $this->formatCall($call),
        ], 201);
    }

    #[OA\Put(
        path: "/api/mobile/leads/{lead}/calls/{call}",
        summary: "Update a call update",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead", in: "path", required: true, description: "Lead ID",        schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "call", in: "path", required: true, description: "Call Update ID", schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["outcome", "outcome_subcategory_id"],
                properties: [
                    new OA\Property(property: "outcome",                 type: "string", example: "interested", description: "Key from LeadCallUpdate::OUTCOMES"),
                    new OA\Property(property: "outcome_subcategory_id",  type: "string"),
                    new OA\Property(property: "notes",                   type: "string", nullable: true, example: "Customer wants demo next week"),
                    new OA\Property(property: "next_follow_up",          type: "string", format: "date", nullable: true, example: "2027-01-22"),
                    new OA\Property(property: "followup_time",           type: "string", nullable: true, example: "10:30:00"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Call update updated",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Call update updated successfully."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden",       content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found",       content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 422, description: "Validation error", content: new OA\JsonContent(ref: "#/components/schemas/ValidationErrorResponse")),
        ]
    )]
    public function updateCall(Request $request, Lead $lead, LeadCallUpdate $call): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);
        abort_if($call->lead_id !== $lead->id, 403, 'Call does not belong to this lead.');

        $data = $request->validate([
            'outcome'                => ['required'],
            'outcome_subcategory_id' => ['required'],
            'notes'                  => ['nullable', 'string', 'max:1000'],
            'next_follow_up'         => ['nullable', 'date'],
            'followup_time'          => ['nullable'],
            'reminder_remarks'       => ['nullable', 'string', 'max:500'],
        ]);

        $call->update([
            'outcome'             => $data['outcome'],
            'outcome_subcategory' => $data['outcome_subcategory_id'],
            'notes'               => $data['notes'] ?? null,
            'next_follow_up'      => $data['next_follow_up'] ?: null,
            'followup_time'       => $data['followup_time'] ?: null,
        ]);
        $call->load(['outCome', 'outComeSubCategory']);

        ActivityLogger::logCallUpdate('update', $call, $lead, $request->user());

        // Mirrors web's updateCall(): editing a call can also raise a new
        // follow-up reminder, same as creating one does, when a follow-up
        // date is (re)selected and the user typed a reminder title for it.
        if (! empty($data['next_follow_up']) && ! empty($data['reminder_remarks'])) {
            \App\Models\LeadReminder::create([
                'lead_id'        => $lead->id,
                'user_id'        => $request->user()->id,
                'title'          => \Illuminate\Support\Str::limit(trim($data['reminder_remarks']), 150),
                'description'    => $data['notes'] ? \Illuminate\Support\Str::limit((string) $data['notes'], 500) : null,
                'remind_at'      => $data['next_follow_up'],
                'remainder_time' => $data['followup_time'] ?: '10:00:00',
                'type'           => 'follow_up',
                'priority'       => 'high',
            ]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Call update updated successfully.',
            'data'    => $this->formatCall($call->fresh()),
        ]);
    }

    #[OA\Delete(
        path: "/api/mobile/leads/{lead}/calls/{call}",
        summary: "Delete a call update",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead", in: "path", required: true, description: "Lead ID",        schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "call", in: "path", required: true, description: "Call Update ID", schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Call deleted",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Call record removed."),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden",       content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found",       content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
        ]
    )]
    public function destroyCall(Lead $lead, LeadCallUpdate $call): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, request()->user()), 403);

        abort_if($call->lead_id !== $lead->id, 403, 'Call does not belong to this lead.');

        $call->load(['outCome', 'outComeSubCategory']);
        ActivityLogger::logCallUpdate('delete', $call, $lead, request()->user());

        $call->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Call record removed.',
        ]);
    }

    // ════════════════════════════════════════════════════════════════
    // REMINDERS
    // ════════════════════════════════════════════════════════════════

    #[OA\Post(
        path: "/api/mobile/leads/{lead}/reminders",
        summary: "Add a reminder to a lead",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead", in: "path", required: true, description: "Lead ID", schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["title", "remind_at", "type", "priority"],
                properties: [
                    new OA\Property(property: "title",       type: "string",  example: "Follow up call with Ravi"),
                    new OA\Property(property: "description", type: "string",  nullable: true, example: "Discuss bulk order pricing"),
                    new OA\Property(property: "remind_at",   type: "string",  format: "date-time", example: "2027-01-20T09:00:00"),
                    new OA\Property(property: "type",        type: "string",  enum: ["follow_up", "meeting", "call", "email", "demo", "other"], example: "call"),
                    new OA\Property(property: "priority",    type: "string",  enum: ["low", "medium", "high"], example: "medium"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Reminder created",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Reminder set successfully."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 401, description: "Unauthenticated", content: new OA\JsonContent(ref: "#/components/schemas/UnauthenticatedResponse")),
            new OA\Response(response: 404, description: "Lead not found",  content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 422, description: "Validation error", content: new OA\JsonContent(ref: "#/components/schemas/ValidationErrorResponse")),
        ]
    )]
    public function storeReminder(Request $request, Lead $lead): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        $data = $request->validate([
            'title'          => ['required', 'string', 'max:150'],
            'description'    => ['nullable', 'string', 'max:500'],
            'remind_at'      => ['required', 'date', 'after:now'],
            'type'           => ['required', 'in:' . implode(',', array_keys(LeadReminder::TYPES))],
            'priority'       => ['required', 'in:low,medium,high'],
            // Optional here (unlike the web form's separate date+time inputs,
            // the app's picker sends one combined remind_at) — derived below
            // when omitted so the row is still fully populated the same way
            // web's is. Kept nullable/optional rather than required so this
            // doesn't become a breaking change for the existing app build.
            'remainder_time' => ['nullable'],
        ]);

        $data['lead_id'] = $lead->id;
        $data['user_id'] = auth()->id();

        // The app's Set Reminder form only has a single combined date+time
        // picker (remind_at carries both), unlike the web form's separate
        // date/time inputs — so remainder_time is never sent from the app.
        // Derive it from remind_at's own time-of-day here so the stored row
        // ends up exactly as populated as a web-created one: both
        // LeadReminder::type_label-style displays (web's Tasks page, this
        // app's own new Reminders & Tasks screen) read remainder_time
        // separately from remind_at, and would otherwise show a blank/
        // fallback time for every reminder created from the app.
        if (empty($data['remainder_time'])) {
            $data['remainder_time'] = \Carbon\Carbon::parse($data['remind_at'])->format('H:i:s');
        }

        $reminder = LeadReminder::create($data);
        $reminder->load('user:id,name');

        return response()->json([
            'status'  => true,
            'message' => 'Reminder set successfully.',
            'data'    => $this->formatReminder($reminder),
        ], 201);
    }

    #[OA\Patch(
        path: "/api/mobile/leads/{lead}/reminders/{reminder}/complete",
        summary: "Mark a reminder as completed",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead",     in: "path", required: true, description: "Lead ID",     schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "reminder", in: "path", required: true, description: "Reminder ID", schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Reminder completed",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Reminder marked as completed."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
        ]
    )]
    public function completeReminder(Lead $lead, LeadReminder $reminder): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, request()->user()), 403);

        abort_if($reminder->lead_id !== $lead->id, 403, 'Reminder does not belong to this lead.');
        $reminder->update(['is_completed' => true, 'completed_at' => now()]);
        $reminder->load('user:id,name');

        return response()->json([
            'status'  => true,
            'message' => 'Reminder marked as completed.',
            'data'    => $this->formatReminder($reminder),
        ]);
    }

    #[OA\Delete(
        path: "/api/mobile/leads/{lead}/reminders/{reminder}",
        summary: "Delete a reminder",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead",     in: "path", required: true, description: "Lead ID",     schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "reminder", in: "path", required: true, description: "Reminder ID", schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Reminder deleted",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Reminder removed."),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
        ]
    )]
    public function destroyReminder(Lead $lead, LeadReminder $reminder): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, request()->user()), 403);

        abort_if($reminder->lead_id !== $lead->id, 403, 'Reminder does not belong to this lead.');
        $reminder->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Reminder removed.',
        ]);
    }

    public function updateReminder(Request $request, Lead $lead, LeadReminder $reminder): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, request()->user()), 403);
        abort_if($reminder->lead_id !== $lead->id, 403, 'Reminder does not belong to this lead.');

        $data = $request->validate([
            'title'          => ['sometimes', 'required', 'string', 'max:150'],
            'description'    => ['nullable', 'string', 'max:500'],
            'remind_at'      => ['sometimes', 'required', 'date'],
            'type'           => ['sometimes', 'required', 'in:' . implode(',', array_keys(LeadReminder::TYPES))],
            'priority'       => ['sometimes', 'required', 'in:low,medium,high'],
            'remainder_time' => ['nullable'],
            'is_completed'   => ['nullable', 'boolean'],
        ]);

        if (!empty($data['remind_at']) && empty($data['remainder_time'])) {
            $data['remainder_time'] = \Carbon\Carbon::parse($data['remind_at'])->format('H:i:s');
        }

        if (isset($data['is_completed'])) {
            $data['completed_at'] = $data['is_completed'] ? now() : null;
        }

        $reminder->update($data);
        $reminder->load('user:id,name');

        return response()->json([
            'status'  => true,
            'message' => 'Reminder updated successfully.',
            'data'    => $this->formatReminder($reminder),
        ]);
    }

    public function verifyReminder(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $reminder = LeadReminder::with('lead')->find($id);

        if (!$reminder) {
            return response()->json([
                'status'  => false,
                'message' => 'Reminder not found or deleted.',
                'data'    => [
                    'id'     => $id,
                    'exists' => false,
                    'status' => 'deleted',
                ],
            ], 200);
        }

        // Verify access: user owns reminder or has access to its lead
        $hasAccess = ($reminder->user_id === $user->id) ||
            ($reminder->lead && $this->visibility->canAccessLead($reminder->lead, $user));

        if (!$hasAccess) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized access to reminder.',
            ], 403);
        }

        $statusStr = $reminder->is_completed ? 'completed' : ($reminder->is_overdue ? 'overdue' : 'pending');
        $lead = $reminder->lead;
        $companyName = $lead?->company_name;
        $contactName = $lead?->contact_name;
        $leadName = ($companyName && trim($companyName) !== '' && trim($companyName) !== '-')
            ? trim($companyName)
            : ($contactName && trim($contactName) !== '' ? trim($contactName) : null);

        return response()->json([
            'status'  => true,
            'message' => 'Reminder verified.',
            'data'    => [
                'id'             => $reminder->id,
                'exists'         => true,
                'lead_id'        => $reminder->lead_id,
                'lead_name'      => $leadName,
                'company_name'   => $companyName,
                'contact_name'   => $contactName,
                'client_name'    => $contactName,
                'title'          => $reminder->title,
                'description'    => $reminder->description,
                'remind_at'      => $reminder->remind_at?->format('Y-m-d H:i:s'),
                'remainder_time' => optional($reminder->remainder_time)->format('H:i:s'),
                'type'           => $reminder->type,
                'priority'       => $reminder->priority,
                'is_completed'   => (bool) $reminder->is_completed,
                'completed_at'   => $reminder->completed_at?->format('Y-m-d H:i:s'),
                'is_overdue'     => (bool) $reminder->is_overdue,
                'status'         => $statusStr,
                'updated_at'     => $reminder->updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function verifyRemindersBatch(Request $request): JsonResponse
    {
        $user = $request->user();
        $ids = $request->input('ids', []);
        if (!is_array($ids) || empty($ids)) {
            return response()->json([
                'status'  => true,
                'message' => 'No IDs provided.',
                'data'    => [],
            ]);
        }

        // Limit batch size to 50 for performance
        $ids = array_slice(array_unique(array_filter(array_map('intval', $ids))), 0, 50);

        $reminders = LeadReminder::with('lead')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $result = [];
        foreach ($ids as $id) {
            if (!$reminders->has($id)) {
                $result[] = [
                    'id'     => $id,
                    'exists' => false,
                    'status' => 'deleted',
                ];
                continue;
            }

            $rem = $reminders->get($id);
            $hasAccess = ($rem->user_id === $user->id) ||
                ($rem->lead && $this->visibility->canAccessLead($rem->lead, $user));

            if (!$hasAccess) {
                continue;
            }

            $statusStr = $rem->is_completed ? 'completed' : ($rem->is_overdue ? 'overdue' : 'pending');
            $lead = $rem->lead;
            $companyName = $lead?->company_name;
            $contactName = $lead?->contact_name;
            $leadName = ($companyName && trim($companyName) !== '' && trim($companyName) !== '-')
                ? trim($companyName)
                : ($contactName && trim($contactName) !== '' ? trim($contactName) : null);

            $result[] = [
                'id'             => $rem->id,
                'exists'         => true,
                'lead_id'        => $rem->lead_id,
                'lead_name'      => $leadName,
                'company_name'   => $companyName,
                'contact_name'   => $contactName,
                'client_name'    => $contactName,
                'title'          => $rem->title,
                'description'    => $rem->description,
                'remind_at'      => $rem->remind_at?->format('Y-m-d H:i:s'),
                'remainder_time' => optional($rem->remainder_time)->format('H:i:s'),
                'type'           => $rem->type,
                'priority'       => $rem->priority,
                'is_completed'   => (bool) $rem->is_completed,
                'completed_at'   => $rem->completed_at?->format('Y-m-d H:i:s'),
                'is_overdue'     => (bool) $rem->is_overdue,
                'status'         => $statusStr,
                'updated_at'     => $rem->updated_at?->toIso8601String(),
            ];
        }

        return response()->json([
            'status'  => true,
            'message' => 'Batch verification complete.',
            'data'    => $result,
        ]);
    }

    public function syncReminders(Request $request): JsonResponse
    {
        $user = $request->user();
        $userId = $user->id;
        $since = $request->input('since');

        $query = LeadReminder::with(['lead:id,company_name,contact_name'])
            ->where('user_id', $userId);

        if ($since) {
            try {
                $sinceCarbon = \Carbon\Carbon::parse($since);
                $query->where(function ($q) use ($sinceCarbon) {
                    $q->where('updated_at', '>=', $sinceCarbon)
                      ->orWhere('created_at', '>=', $sinceCarbon);
                });
            } catch (\Exception $e) {
                $query->where('is_completed', false)
                      ->where('remind_at', '>=', now()->subHours(2));
            }
        } else {
            $query->where('is_completed', false)
                  ->where('remind_at', '>=', now()->subHours(2));
        }

        $reminders = $query->orderBy('remind_at', 'asc')->limit(100)->get();

        $formatted = $reminders->map(fn($r) => $this->formatReminder($r))->values();

        // All active pending reminder IDs for this user
        $activeIds = LeadReminder::where('user_id', $userId)
            ->where('is_completed', false)
            ->where('remind_at', '>=', now()->subHours(2))
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values()
            ->toArray();

        return response()->json([
            'status'      => true,
            'message'     => 'Reminders synced successfully.',
            'server_time' => now()->toIso8601String(),
            'data'        => $formatted,
            'active_ids'  => $activeIds,
        ]);
    }

    // ════════════════════════════════════════════════════════════════
    // CST & WEEKLY UPDATES
    // Mirrors LeadController::storeCstUpdate() (web) — Update Type +
    // Notes only, no product picker (the web form doesn't offer one
    // either; lead_product_id is left null here to match). Route-level
    // 'can:add-cst-update,lead' middleware (see routes/api.php + the
    // Gate defined in AppServiceProvider) enforces the same
    // isCustomerSuccessUser() restriction web applies inline via
    // abort_unless — kept here too as a defense-in-depth check.
    // ════════════════════════════════════════════════════════════════

    #[OA\Post(
        path: "/api/mobile/leads/{lead}/cst-updates",
        summary: "Add a CST / Weekly / Review / Escalation update to a lead",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead", in: "path", required: true, description: "Lead ID", schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: "CST update recorded",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "CST Update added successfully."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
        ]
    )]
    public function storeCstUpdate(Request $request, Lead $lead): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);
        abort_unless($request->user()?->allowsCstUpdates() && $request->user()?->isCustomerSuccessUser(), 403, 'Only Customer Success Team members can add CST updates.');

        $data = $request->validate([
            'update_type' => ['required', 'in:cst_update,weekly_update,review,escalation'],
            'notes'       => ['required', 'string', 'max:5000'],
        ]);

        $update = $lead->cstUpdates()->create([
            'company_id'      => $lead->company_id,
            'lead_product_id' => null,
            'update_type'     => $data['update_type'],
            'notes'           => $data['notes'],
            'user_id'         => $request->user()->id,
        ]);

        $update->load('user:id,name');

        return response()->json([
            'status'  => true,
            'message' => 'CST Update added successfully.',
            'data'    => [
                'id'                => $update->id,
                'update_type'       => $update->update_type,
                'update_type_label' => $update->update_type_label,
                'notes'             => $update->notes,
                'user'              => $update->user
                    ? ['id' => $update->user->id, 'name' => $update->user->name]
                    : null,
                'created_at'        => $update->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    // ════════════════════════════════════════════════════════════════
    // LEAD PRODUCTS
    // ════════════════════════════════════════════════════════════════

    #[OA\Post(
        path: "/api/mobile/leads/{lead}/products",
        summary: "Add a product to a lead",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead", in: "path", required: true, description: "Lead ID", schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["product_name", "product_status", "unit_price", "quantity"],
                properties: [
                    new OA\Property(property: "product_name",     type: "string",  example: "Solar Panel 10kW"),
                    new OA\Property(property: "product_status",   type: "string",  enum: ["new", "hot", "warm", "cold", "converted"], example: "hot"),
                    new OA\Property(property: "description",      type: "string",  nullable: true, example: "Mono PERC 10kW panel"),
                    new OA\Property(property: "unit_price",       type: "number",  format: "float", example: 45000.00),
                    new OA\Property(property: "quantity",         type: "integer", example: 4),
                    new OA\Property(property: "discount_percent", type: "number",  format: "float", nullable: true, example: 5.0),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Product added",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Product added successfully."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 401, description: "Unauthenticated", content: new OA\JsonContent(ref: "#/components/schemas/UnauthenticatedResponse")),
            new OA\Response(response: 404, description: "Lead not found",  content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 422, description: "Validation error", content: new OA\JsonContent(ref: "#/components/schemas/ValidationErrorResponse")),
        ]
    )]
    public function storeProduct(Request $request, Lead $lead): JsonResponse
    {

        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        $data = $request->validate([
            'product_name'     => ['required', 'string', 'max:150'],
            'product_status'   => ['required', 'in:new,hot,warm,cold,converted'],
            'description'      => ['nullable', 'string', 'max:500'],
            'unit_price'       => ['required', 'numeric', 'min:0'],
            'quantity'         => ['required', 'integer', 'min:1'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $data['lead_id']          = $lead->id;
        $data['discount_percent'] = $data['discount_percent'] ?? 0;
        $data['payment_status']   = 'pending';
        $data['company_id']       = $lead->company_id ?: ($request->user()?->company_id ?: $request->company_id);

        $product = LeadProduct::create($data);

        return response()->json([
            'status'  => true,
            'message' => "Product \"{$product->product_name}\" added successfully.",
            'data'    => $this->formatProduct($product),
        ], 201);
    }

    #[OA\Patch(
        path: "/api/mobile/leads/{lead}/products/{product}/status",
        summary: "Update a product's status",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead",    in: "path", required: true, description: "Lead ID",    schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "product", in: "path", required: true, description: "Product ID", schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["product_status"],
                properties: [
                    new OA\Property(property: "product_status", type: "string", enum: ["new", "hot", "warm", "cold", "converted"], example: "converted"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Status updated",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Product status updated to Converted."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 422, description: "Validation error", content: new OA\JsonContent(ref: "#/components/schemas/ValidationErrorResponse")),
        ]
    )]
    public function updateProductStatus(Request $request, Lead $lead, LeadProduct $product): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);
        abort_if($product->lead_id !== $lead->id, 403, 'Product does not belong to this lead.');

        if ($product->product_status_key === 'converted') {
            return response()->json([
                'status'  => false,
                'message' => 'Converted product status cannot be changed again.',
            ], 422);
        }

        $request->validate([
            'lead_status_id' => ['nullable', 'integer', 'exists:lead_statuses,id'],
            'product_status' => ['nullable', 'string'],
            'expected_value' => ['nullable', 'numeric', 'min:0'],
            'closure_date'   => ['nullable', 'date'],
        ]);

        $companyId = $lead->company_id ?? $request->user()?->company_id;
        $statuses = \App\Models\LeadStatus::query()
            ->when(
                $companyId,
                fn($q) => $q->where(fn($sq) => $sq->where('company_id', $companyId)->orWhereNull('company_id')),
                fn($q) => $q->whereNull('company_id')
            )
            ->orderBy('name')
            ->get();

        // Resolve from the company-scoped $statuses collection above, not a
        // bare LeadStatus::find() — the latter would accept a client-supplied
        // lead_status_id belonging to another company (exists:lead_statuses,id
        // validates existence only, not company ownership).
        $status = $request->filled('lead_status_id')
            ? $statuses->firstWhere('id', (int) $request->lead_status_id)
            : $statuses->first(
                fn($option) =>
                LeadProduct::statusKey($option->name) === LeadProduct::statusKey($request->product_status)
            );

        if (! $status) {
            return response()->json(['status' => false, 'message' => 'Please select a valid status.'], 422);
        }

        $targetStatusKey = LeadProduct::statusKey($status->name);

        if ($targetStatusKey === 'converted' && (float) $product->amount_paid < 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Minimum payment of ₹1 is required to change status to Converted. Please record a payment.',
            ], 422);
        }

        if ($targetStatusKey === 'hot') {
            $hotValidator = Validator::make($request->all(), [
                'expected_value' => ['required', 'numeric', 'min:0.01'],
                'closure_date'   => ['required', 'date', 'after_or_equal:today'],
            ], [
                'expected_value.required'      => 'Expected Value is mandatory when changing status to Hot.',
                'expected_value.numeric'       => 'Expected Value must be a valid number.',
                'expected_value.min'           => 'Expected Value must be greater than 0.',
                'closure_date.required'        => 'Closure Date is mandatory when changing status to Hot.',
                'closure_date.date'            => 'Closure Date must be a valid date.',
                'closure_date.after_or_equal' => 'Closure Date cannot be a past date.',
            ]);

            if ($hotValidator->fails()) {
                return response()->json([
                    'status'  => false,
                    'message' => $hotValidator->errors()->first(),
                    'errors'  => $hotValidator->errors(),
                ], 422);
            }
        }

        $updatePayload = [
            'lead_status_id' => $status->id,
            'product_status' => $targetStatusKey,
        ];

        if ($targetStatusKey === 'hot' || $request->filled('expected_value')) {
            $updatePayload['expected_value'] = $request->input('expected_value');
        }
        if ($targetStatusKey === 'hot' || $request->filled('closure_date')) {
            $updatePayload['closure_date'] = $request->input('closure_date');
        }

        $product->update($updatePayload);

        // Sync with associated ProductionInitiation if exists
        $piUpdates = [];
        if (isset($updatePayload['closure_date'])) {
            $piUpdates['expected_date'] = $updatePayload['closure_date'];
            $piUpdates['project_delivery_date'] = $updatePayload['closure_date'];
        }
        if (isset($updatePayload['expected_value'])) {
            $piUpdates['expected_value'] = $updatePayload['expected_value'];
        }
        if (!empty($piUpdates)) {
            \App\Models\ProductionInitiation::where('lead_product_id', $product->id)->update($piUpdates);
        }

        return response()->json([
            'status'  => true,
            'message' => "Product status updated to {$status->name}.",
            'data'    => $this->formatProduct($product->fresh('leadStatus')),
        ]);
    }

    #[OA\Put(
        path: "/api/mobile/leads/{lead}/products/{product}",
        summary: "Update a lead product",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead",    in: "path", required: true, description: "Lead ID",    schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "product", in: "path", required: true, description: "Product ID", schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "product_name",     type: "string",  nullable: true),
                    new OA\Property(property: "product_status",   type: "string",  enum: ["new", "hot", "warm", "cold", "converted"], nullable: true),
                    new OA\Property(property: "description",      type: "string",  nullable: true),
                    new OA\Property(property: "unit_price",       type: "number",  format: "float", nullable: true),
                    new OA\Property(property: "quantity",         type: "integer", nullable: true),
                    new OA\Property(property: "discount_percent", type: "number",  format: "float", nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Product updated",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Product updated."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 422, description: "Validation error", content: new OA\JsonContent(ref: "#/components/schemas/ValidationErrorResponse")),
        ]
    )]
    public function updateProduct(Request $request, Lead $lead, LeadProduct $product): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);
        abort_if($product->lead_id !== $lead->id, 403, 'Product does not belong to this lead.');

        $data = $request->validate([
            'product_id'       => ['required', 'integer', 'exists:products,id'],
            'product_status'   => ['required', 'in:new,hot,warm,cold,converted'],
            'description'      => ['nullable', 'string', 'max:500'],
            'unit_price'       => ['required', 'numeric', 'min:0'],
            'quantity'         => ['required', 'integer', 'min:1'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'gst_percent'      => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        // Reused, not duplicated — identical helper the web edit form uses to
        // derive the display name from the selected catalog product/category.
        $catalogProduct = Product::with('category')->findOrFail($data['product_id']);
        abort_unless($this->visibility->canAccessProduct($catalogProduct, $request->user()), 403);
        $data['product_name']     = $this->leadProductName($catalogProduct);
        $data['discount_percent'] = $data['discount_percent'] ?? 0;
        $data['gst_percent']      = $data['gst_percent'] ?? 0;
        // Changing the underlying product invalidates any custom lead-status
        // previously tied to the old product — same reset the web performs.
        $data['lead_status_id']   = null;

        $product->update($data);

        return response()->json([
            'status'  => true,
            'message' => 'Product updated.',
            'data'    => $this->formatProduct($product->fresh()),
        ]);
    }

    private function leadProductName(Product $product): string
    {
        return $product->product_name
            ?: trim(($product->category?->name ? $product->category->name . ' | ' : '') . $product->package_name);
    }

    #[OA\Delete(
        path: "/api/mobile/leads/{lead}/products/{product}",
        summary: "Delete a product from a lead",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead",    in: "path", required: true, description: "Lead ID",    schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "product", in: "path", required: true, description: "Product ID", schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Product deleted",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Product removed from lead."),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
        ]
    )]
    public function destroyProduct(Lead $lead, LeadProduct $product): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, request()->user()), 403);

        abort_if($product->lead_id !== $lead->id, 403, 'Product does not belong to this lead.');
        $product->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Product removed from lead.',
        ]);
    }

    // ════════════════════════════════════════════════════════════════
    // PRODUCT PAYMENTS
    // ════════════════════════════════════════════════════════════════

    #[OA\Post(
        path: "/api/mobile/leads/{lead}/products/{product}/payments",
        summary: "Record a payment for a lead product",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead",    in: "path", required: true, description: "Lead ID",    schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "product", in: "path", required: true, description: "Product ID", schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["amount", "payment_mode", "payment_date"],
                properties: [
                    new OA\Property(property: "amount",           type: "number", format: "float", example: 50000.00),
                    new OA\Property(property: "payment_mode",     type: "string", enum: ["cash", "bank_transfer", "cheque", "upi", "card"], example: "upi"),
                    new OA\Property(property: "payment_date",     type: "string", format: "date", example: "2027-01-15"),
                    new OA\Property(property: "reference_number", type: "string", nullable: true, example: "UPI/2027/001234"),
                    new OA\Property(property: "notes",            type: "string", nullable: true, example: "Advance payment"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Payment recorded",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Payment of ₹50,000.00 recorded."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 422, description: "Validation error", content: new OA\JsonContent(ref: "#/components/schemas/ValidationErrorResponse")),
        ]
    )]
    public function storeProductPayment(Request $request, Lead $lead, \App\Models\LeadProduct $product): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        abort_if($product->lead_id !== $lead->id, 403, 'Product does not belong to this lead.');

        $isConverting = ($product->product_status_key !== 'converted');

        if ($isConverting) {
            $rawAmount = (float) $request->input('amount');
            if ($rawAmount < 1) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Minimum payment of ₹1 is required to convert product status.',
                ], 422);
            }
        }

        $v = Validator::make($request->all(), [
            'payment_type'     => ['required', 'string', 'in:New Sale,Balance Payment,Renewals,Ad Budget for partner,new_sale,balance_payment,renewals,new_sales,ad_budget_partner,ad_budget_for_partner'],
            'branch_id'        => ['nullable', 'exists:branches,id'],
            'amount'           => ['required', 'numeric', 'min:0.01'],
            'gross_amount'     => ['nullable', 'numeric', 'min:0.01'],
            'net_amount'       => ['nullable', 'numeric', 'min:0.01'],
            'is_tds_deducted'  => ['nullable'],
            'tds_percentage'   => ['nullable', 'numeric', 'min:0.01', 'max:100'],
            'tds_amount'       => ['nullable', 'numeric', 'min:0'],
            'after_tds_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_mode'     => ['required', 'string', 'in:cash,bank_transfer,cheque,upi,card'],
            'payment_date'     => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes'            => ['nullable', 'string', 'max:500'],
            'attachment'       => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        if ($v->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $v->errors()->first(),
                'errors'  => $v->errors(),
            ], 422);
        }

        $rawType = (string) $request->input('payment_type');
        $paymentType = match(strtolower(str_replace([' ', '-'], '_', $rawType))) {
            'newsale', 'new_sale', 'newsales', 'new_sales' => 'new_sale',
            'balancepayment', 'balance_payment'             => 'balance_payment',
            'renewal', 'renewals'                           => 'renewals',
            'ad_budget_for_partner', 'ad_budget_partner'    => 'ad_budget_partner',
            default                                         => strtolower(str_replace([' ', '-'], '_', $rawType)),
        };

        if ($paymentType === 'ad_budget_partner') {
            $currentUser = auth()->user() ?? $request->user();
            $userBranchIds = array_filter(array_unique(array_merge(
                $currentUser ? $currentUser->getMyBranchIds() : [],
                [$currentUser?->branch_id]
            )));
            $isMappedToDefault = \App\Models\Branch::withoutGlobalScope('branch')
                ->whereIn('id', $userBranchIds)
                ->where('is_default', true)
                ->exists();
            if (! $isMappedToDefault && $currentUser?->branch) {
                $bName = strtolower($currentUser->branch->name ?? '');
                if ($currentUser->branch->is_default || str_contains($bName, 'ho') || str_contains($bName, 'head office') || $bName === 'default branch') {
                    $isMappedToDefault = true;
                }
            }

            if (! $isMappedToDefault && ! ($currentUser && $currentUser->isSuperAdmin())) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Ad Budget for partner payment type is only available to Default Branch users.',
                ], 403);
            }

            if (! $request->filled('branch_id')) {
                return response()->json([
                    'status'  => false,
                    'message' => 'The branch field is required when recording Ad Budget for partner.',
                    'errors'  => ['branch_id' => ['The branch field is required.']],
                ], 422);
            }
        }

        $isTdsDeducted = filter_var($request->input('is_tds_deducted', false), FILTER_VALIDATE_BOOLEAN);
        $tdsPercentage = null;
        $tdsAmount = null;
        $afterTdsAmount = null;
        $paymentAmount = (float) $request->input('amount');
        $settlementGross = $paymentAmount;

        if ($isTdsDeducted) {
            $tdsPercentage = (float) $request->input('tds_percentage', 0);
            if ($tdsPercentage > 0) {
                // Calculate TDS on the product base price (excluding GST)
                $basePrice = (float) ($product->base_price ?? round($product->unit_price * $product->quantity * (1 - (($product->discount_percent ?? 0) / 100)), 2));
                if ($basePrice <= 0) {
                    $basePrice = (float) $product->total_price;
                }

                if ($request->filled('tds_amount') && (float) $request->input('tds_amount') > 0) {
                    $tdsAmount = round((float) $request->input('tds_amount'), 2);
                } else {
                    $tdsAmount = round(($basePrice * $tdsPercentage) / 100, 2);
                }

                if ($request->filled('gross_amount') && (float) $request->input('gross_amount') > 0) {
                    $settlementGross = (float) $request->input('gross_amount');
                    $netReceived = round(max(0, $settlementGross - $tdsAmount), 2);
                } elseif ($request->filled('net_amount') && (float) $request->input('net_amount') > 0) {
                    $netReceived = (float) $request->input('net_amount');
                    $settlementGross = round($netReceived + $tdsAmount, 2);
                } else {
                    $entered = (float) $request->input('amount');
                    $balanceDue = (float) ($product->total_price - $product->amount_paid);
                    if (abs(($entered + $tdsAmount) - $balanceDue) < 0.05) {
                        $netReceived = $entered;
                        $settlementGross = round($netReceived + $tdsAmount, 2);
                    } else {
                        $settlementGross = $entered;
                        $netReceived = round(max(0, $settlementGross - $tdsAmount), 2);
                    }
                }

                $paymentAmount = $netReceived;
                $afterTdsAmount = $netReceived;
            } else {
                $isTdsDeducted = false;
            }
        }

        $balancePayment = (float) ($product->total_price - $product->amount_paid);
        if ($settlementGross > ($balancePayment + 0.05)) {
            return response()->json([
                'status'  => false,
                'message' => 'Payment amount (₹' . number_format($settlementGross, 2) . ') exceeds remaining balance (₹' . number_format($balancePayment, 2) . ').',
            ], 422);
        }

        $attachment = $request->file('attachment');
        $attachmentPath = null;
        $attachmentName = null;

        if ($attachment) {
            $attachmentName = $attachment->getClientOriginalName();
            $filename = time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $attachment->getClientOriginalExtension();
            $targetDir = public_path('uploads/lead-product-payments');
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            $attachment->move($targetDir, $filename);
            $attachmentPath = 'uploads/lead-product-payments/' . $filename;
        }

        $payment = \App\Models\LeadProductPayment::create([
            'lead_product_id'  => $product->id,
            'lead_id'          => $lead->id,
            'branch_id'        => $request->filled('branch_id') ? (int) $request->input('branch_id') : null,
            'payment_type'     => $paymentType,
            'is_tds_deducted'  => $isTdsDeducted,
            'tds_percentage'   => $tdsPercentage,
            'tds_amount'       => $tdsAmount,
            'after_tds_amount' => $afterTdsAmount,
            'amount'           => $paymentAmount,
            'payment_mode'     => $request->input('payment_mode'),
            'payment_date'     => $request->input('payment_date'),
            'reference_number' => $request->input('reference_number'),
            'notes'            => $request->input('notes'),
            'attachment_path'  => $attachmentPath,
            'attachment_name'  => $attachmentName,
            'recorded_by'      => auth()->id(),
        ]);
        $payment->load(['recordedBy', 'leadProduct', 'branch']);

        if ($isConverting) {
            $companyId = $lead->company_id ?? $request->user()?->company_id;
            $convertedStatus = \App\Models\LeadStatus::query()
                ->when(
                    $companyId,
                    fn($q) => $q->where(fn($sq) => $sq->where('company_id', $companyId)->orWhereNull('company_id')),
                    fn($q) => $q->whereNull('company_id')
                )
                ->get()
                ->first(fn ($s) => \App\Models\LeadProduct::statusKey($s->name) === 'converted');

            $targetLeadStatusId = $request->filled('lead_status_id')
                ? (int) $request->input('lead_status_id')
                : ($convertedStatus?->id ?? $product->lead_status_id);

            $product->update([
                'product_status' => 'converted',
                'lead_status_id' => $targetLeadStatusId,
            ]);
        }

        // Sync payment status on product
        $product->syncPaymentStatus();

        ActivityLogger::logPayment('create', $payment, $lead, $request->user(), [
            'product_name' => $product->product_name,
        ]);

        $successMsg = $isConverting
            ? 'Payment of ₹' . number_format($settlementGross, 2) . ' recorded and product status converted successfully.'
            : 'Payment of ₹' . number_format($settlementGross, 2) . ' recorded.';

        return response()->json([
            'status'  => true,
            'message' => $successMsg,
            'data'    => $this->formatPayment($payment),
            'product' => $this->formatProduct($product->fresh()),
        ], 201);
    }

    public function productPayments(Request $request, Lead $lead, LeadProduct $product): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);
        abort_if($product->lead_id !== $lead->id, 403, 'Product does not belong to this lead.');

        $payments = $product->payments()
            ->with(['recordedBy:id,name', 'branch:id,name,code'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => [
                'payments' => $payments->map(fn($p) => $this->formatPayment($p)),
                'product'  => $this->formatProduct($product->fresh()),
            ],
        ]);
    }

    #[OA\Delete(
        path: "/api/mobile/leads/{lead}/products/{product}/payments/{payment}",
        summary: "Delete a product payment",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead",    in: "path", required: true, description: "Lead ID",    schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "product", in: "path", required: true, description: "Product ID", schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "payment", in: "path", required: true, description: "Payment ID", schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Payment deleted",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Payment entry removed."),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
        ]
    )]
    public function destroyProductPayment(Lead $lead, LeadProduct $product, LeadProductPayment $payment): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, request()->user()), 403);

        abort_if($payment->lead_product_id !== $product->id, 403, 'Payment does not belong to this product.');

        $payment->load('leadProduct');
        ActivityLogger::logPayment('delete', $payment, $lead, request()->user(), [
            'product_name' => $product->product_name,
        ]);

        $payment->delete();
        $product->syncPaymentStatus();

        return response()->json([
            'status'  => true,
            'message' => 'Payment entry removed.',
        ]);
    }

    // ════════════════════════════════════════════════════════════════
    // QUOTATIONS
    // ════════════════════════════════════════════════════════════════

    #[OA\Post(
        path: "/api/mobile/leads/{lead}/quotations",
        summary: "Create a quotation for a lead",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead", in: "path", required: true, description: "Lead ID", schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["quotation_date", "items"],
                properties: [
                    new OA\Property(property: "quotation_date",   type: "string", format: "date",  example: "2027-01-15"),
                    new OA\Property(property: "valid_until",      type: "string", format: "date",  nullable: true, example: "2027-01-30"),
                    new OA\Property(property: "discount_amount",  type: "number", format: "float", nullable: true, example: 5000.00),
                    new OA\Property(property: "tax_percent",      type: "number", format: "float", nullable: true, example: 18.0),
                    new OA\Property(property: "terms_conditions", type: "string", nullable: true),
                    new OA\Property(property: "notes",            type: "string", nullable: true),
                    new OA\Property(
                        property: "items",
                        type: "array",
                        minItems: 1,
                        items: new OA\Items(
                            required: ["product_name", "quantity", "unit_price"],
                            properties: [
                                new OA\Property(property: "product_name",     type: "string",  example: "Solar Panel 10kW"),
                                new OA\Property(property: "description",      type: "string",  nullable: true),
                                new OA\Property(property: "quantity",         type: "integer", example: 4),
                                new OA\Property(property: "unit",             type: "string",  nullable: true, example: "Nos"),
                                new OA\Property(property: "unit_price",       type: "number",  format: "float", example: 45000.00),
                                new OA\Property(property: "discount_percent", type: "number",  format: "float", nullable: true, example: 5.0),
                            ]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Quotation created",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Quotation QT-0001 created."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 401, description: "Unauthenticated", content: new OA\JsonContent(ref: "#/components/schemas/UnauthenticatedResponse")),
            new OA\Response(response: 404, description: "Lead not found",  content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 422, description: "Validation error", content: new OA\JsonContent(ref: "#/components/schemas/ValidationErrorResponse")),
        ]
    )]
    public function storeQuotation(Request $request, Lead $lead): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        $data = $request->validate([
            'quotation_date'           => ['required', 'date'],
            'valid_until'              => ['nullable', 'date', 'after_or_equal:quotation_date'],
            'discount_amount'          => ['nullable', 'numeric', 'min:0'],
            'tax_percent'              => ['nullable', 'numeric', 'min:0', 'max:100'],
            'terms_conditions'         => ['nullable', 'string'],
            'notes'                    => ['nullable', 'string', 'max:1000'],
            'items'                    => ['required', 'array', 'min:1'],
            'items.*.product_name'     => ['required', 'string', 'max:150'],
            'items.*.description'      => ['nullable', 'string'],
            'items.*.quantity'         => ['required', 'integer', 'min:1'],
            'items.*.unit'             => ['nullable', 'string', 'max:20'],
            'items.*.unit_price'       => ['required', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $creator = auth()->user() ?: $request->user();
        $autoApprove = (bool) ($creator?->canAutoApproveQuotation());
        $companyId = $lead->company_id ?? $request->user()?->company_id ?? auth()->user()?->company_id;

        $quotation = Quotation::create([
            'lead_id'          => $lead->id,
            'company_id'       => $companyId,
            'created_by'       => $creator?->id ?? auth()->id(),
            'is_approved'      => $autoApprove,
            'approved_by'      => $autoApprove ? $creator->id : null,
            'approved_at'      => $autoApprove ? now() : null,
            'quotation_date'   => $data['quotation_date'],
            'valid_until'      => $data['valid_until'] ?? null,
            'discount_amount'  => $data['discount_amount'] ?? 0,
            'tax_percent'      => $data['tax_percent'] ?? 0,
            'terms_conditions' => $data['terms_conditions'] ?? null,
            'notes'            => $data['notes'] ?? null,
            'status'           => 'draft',
            'subtotal'         => 0,
            'tax_amount'       => 0,
            'grand_total'      => 0,
        ]);

        foreach ($data['items'] as $i => $item) {
            QuotationItem::create([
                'quotation_id'     => $quotation->id,
                'company_id'       => $quotation->company_id,
                'product_name'     => $item['product_name'],
                'description'      => $item['description'] ?? null,
                'quantity'         => $item['quantity'],
                'unit'             => $item['unit'] ?? 'Nos',
                'unit_price'       => $item['unit_price'],
                'discount_percent' => $item['discount_percent'] ?? 0,
                'sort_order'       => $i,
            ]);
        }

        $quotation->refresh()->recalculateTotals();
        $quotation->load(['items', 'createdBy:id,name']);

        if (! $quotation->is_approved) {
            QuotationNotificationService::sendPendingApprovalNotification($quotation);
        }

        $zohoPush = app(\App\Services\ZohoBooksService::class)->tryAutoPushQuotation($quotation);

        return response()->json([
            'status'      => true,
            'message'     => "Quotation {$quotation->quotation_number} created.",
            'zoho_pushed' => $zohoPush['pushed'],
            'data'        => $this->formatQuotation($quotation),
        ], 201);
    }

    #[OA\Patch(
        path: "/api/mobile/leads/{lead}/quotations/{quotation}/status",
        summary: "Update quotation status",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead",      in: "path", required: true, description: "Lead ID",      schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "quotation", in: "path", required: true, description: "Quotation ID", schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["status"],
                properties: [
                    new OA\Property(property: "status", type: "string", description: "Key from Quotation::STATUSES", example: "sent"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Status updated",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Quotation status updated to Sent."),
                    new OA\Property(property: "data",    type: "object"),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 422, description: "Validation error", content: new OA\JsonContent(ref: "#/components/schemas/ValidationErrorResponse")),
        ]
    )]
    public function updateQuotationStatus(Request $request, Lead $lead, Quotation $quotation): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        abort_if($quotation->lead_id !== $lead->id, 403, 'Quotation does not belong to this lead.');

        $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(Quotation::STATUSES))],
        ]);

        $quotation->update(['status' => $request->status]);
        $quotation->load(['items', 'createdBy:id,name']);

        return response()->json([
            'status'  => true,
            'message' => "Quotation status updated to {$quotation->status_label}.",
            'data'    => $this->formatQuotation($quotation),
        ]);
    }

    #[OA\Delete(
        path: "/api/mobile/leads/{lead}/quotations/{quotation}",
        summary: "Delete a quotation",
        security: [["sanctum" => []]],
        tags: ["Lead Sub-Resources"],
        parameters: [
            new OA\Parameter(name: "lead",      in: "path", required: true, description: "Lead ID",      schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "quotation", in: "path", required: true, description: "Quotation ID", schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Quotation deleted",
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: "status",  type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string",  example: "Quotation deleted."),
                ])
            ),
            new OA\Response(response: 403, description: "Forbidden", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
            new OA\Response(response: 404, description: "Not found", content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")),
        ]
    )]
    public function destroyQuotation(Lead $lead, Quotation $quotation): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, request()->user()), 403);

        abort_if($quotation->lead_id !== $lead->id, 403, 'Quotation does not belong to this lead.');
        $quotation->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Quotation deleted.',
        ]);
    }

    public function approveQuotation(Request $request, Lead $lead, Quotation $quotation): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);
        abort_if($quotation->lead_id !== $lead->id, 403, 'Quotation does not belong to this lead.');
        abort_unless($request->user()->canApproveQuotation(), 403, 'Only Super Admin, Company Admin, or HR can approve quotations.');

        $quotation->update([
            'is_approved' => true,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);
        $quotation->load(['items', 'lead', 'approver']);

        QuotationNotificationService::sendApprovedNotification($quotation);

        return response()->json([
            'status'  => true,
            'message' => 'Quotation approved successfully.',
            'data'    => $this->formatQuotation($quotation), // or equivalent shape used by getAllQuotations
        ]);
    }

    public function sendQuotationEmail(Request $request, Lead $lead, Quotation $quotation): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);
        abort_if($quotation->lead_id !== $lead->id, 403, 'Quotation does not belong to this lead.');

        if (! $quotation->is_approved) {
            return response()->json([
                'status'  => false,
                'message' => "Quotation #{$quotation->quotation_no} must be approved by Admin or HR before sending email.",
            ], 403);
        }

        $quotation->loadMissing(['items.product', 'createdBy']);
        $lead->loadMissing(['createdBy', 'assignedTo']);
        $email = trim((string) $lead->email);

        if ($email === '') {
            return response()->json([
                'status'  => false,
                'message' => 'Lead email not available for this quotation.',
            ], 422);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead email is invalid. Please update the lead email and try again.',
            ], 422);
        }

        try {
            $pdf      = $this->makeQuotationPdf($quotation);
            $filename = $this->quotationPdfFilename($quotation);

            $agreeUrl = URL::signedRoute('quotations.customer-response', [
                'quotation' => $quotation->id,
                'response'  => Quotation::CUSTOMER_RESPONSE_AGREE,
            ]);
            $disagreeUrl = URL::signedRoute('quotations.customer-response', [
                'quotation' => $quotation->id,
                'response'  => Quotation::CUSTOMER_RESPONSE_DISAGREE,
            ]);

            Mail::send('emails.quotation', [
                'quotation'   => $quotation,
                'lead'        => $lead,
                'agreeUrl'    => $agreeUrl,
                'disagreeUrl' => $disagreeUrl,
                'approveUrl'  => $agreeUrl,
                'rejectUrl'   => $disagreeUrl,
            ], function ($message) use ($quotation, $lead, $email, $pdf, $filename) {
                $message->to($email, $lead->contact_name ?: null)
                    ->subject('Quotation ' . $quotation->quotation_no)
                    ->attachData($pdf->output(), $filename, ['mime' => 'application/pdf']);
            });
        } catch (Throwable $exception) {
            Log::error('Quotation email send failed.', [
                'quotation_id' => $quotation->id,
                'email'        => $email,
                'error'        => $exception->getMessage(),
            ]);
            return response()->json([
                'status'  => false,
                'message' => 'Quotation mail could not be sent. Please check mail settings and try again.',
            ], 500);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Quotation ' . $quotation->quotation_no . ' sent to ' . $email . '.',
        ]);
    }

    private function makeQuotationPdf(Quotation $quotation)
    {
        $quotation->loadMissing(['items.product', 'createdBy', 'lead.createdBy', 'lead.assignedTo']);
        $quoteSetting = $this->quotationSettingsFor($quotation);

        return Pdf::loadView('pages.quotations.quotation_format_1', compact('quotation', 'quoteSetting'))
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'isPhpEnabled' => true,
            ]);
    }

    private function quotationSettingsFor(Quotation $quotation): array
    {
        $branchId = $quotation->lead?->branch_id
            ?? auth()->user()?->branch_id
            ?? $quotation->lead?->createdBy?->branch_id;

        $settings = QuotationSetting::allSettings($branchId);

        foreach (['logo', 'signature'] as $fileKey) {
            if (!empty($settings[$fileKey]) && is_string($settings[$fileKey]) && str_starts_with($settings[$fileKey], '/storage/')) {
                $settings[$fileKey] = substr($settings[$fileKey], 9);
            }
        }

        return $settings;
    }

    private function quotationPdfFilename(Quotation $quotation): string
    {
        return 'QT-' . str_pad((string) $quotation->id, 6, '0', STR_PAD_LEFT) . '.pdf';
    }

    // ════════════════════════════════════════════════════════════════
    // PRIVATE FORMATTERS
    // ════════════════════════════════════════════════════════════════

    private function formatCall(LeadCallUpdate $call): array
    {
        return [
            'id'                  => $call->id,
            'called_at'           => $call->called_at?->toIso8601String(),
            'call_type'           => $call->call_type,
            'call_type_label'     => $call->call_type_label,
            'duration_minutes'    => $call->duration_minutes,
            'outcome'             => $call->outCome?->name ?? $call->outcome,
            'outcome_label'       => $call->outComeSubCategory?->name ?? $call->outcome_subcategory,
            // Raw foreign key ids, separate from the display strings above —
            // 'outcome'/'outcome_label' resolve to names for display, but the
            // mobile Edit Call form needs the actual ids to preselect the
            // right dropdown/subcategory chip. Both `outcome` and
            // `outcome_subcategory` columns on this model already *are* the
            // FK ids (see LeadCallUpdate::outCome()/outComeSubCategory()),
            // so these just expose the raw, unresolved values under
            // unambiguous names.
            'outcome_id'          => $call->getRawOriginal('outcome'),
            'outcome_subcategory_id' => $call->getRawOriginal('outcome_subcategory'),
            'outcome_color'       => $call->outcome_color,
            'notes'               => $call->notes,
            'next_follow_up'      => $call->next_follow_up?->toDateString(),
            'followup_time'       => $call->followup_time,
            'user'                => $call->user ? ['id' => $call->user->id, 'name' => $call->user->name] : null,
        ];
    }

    private function formatReminder(LeadReminder $reminder): array
    {
        $reminder->loadMissing(['lead:id,company_name,contact_name']);
        $lead = $reminder->lead;
        $companyName = $lead?->company_name;
        $contactName = $lead?->contact_name;
        $leadName = ($companyName && trim($companyName) !== '' && trim($companyName) !== '-')
            ? trim($companyName)
            : ($contactName && trim($contactName) !== '' ? trim($contactName) : null);

        return [
            'id'             => $reminder->id,
            'lead_id'        => $reminder->lead_id,
            'lead_name'      => $leadName,
            'company_name'   => $companyName,
            'contact_name'   => $contactName,
            'client_name'    => $contactName,
            'lead'           => $lead ? [
                'id'           => $lead->id,
                'company_name' => $lead->company_name,
                'contact_name' => $lead->contact_name,
            ] : null,
            'title'          => $reminder->title,
            'description'    => $reminder->description,
            'remind_at'    => optional($reminder->remind_at)->format('Y-m-d H:i:s'),
            // Must be an explicit ->format() string, not the raw Carbon
            // instance — Carbon's default JSON serialization converts to UTC
            // first, which shifted every displayed time back by the app's
            // UTC+5:30 offset (e.g. 15:26 stored -> 09:56 shown on mobile).
            'remainder_time' => optional($reminder->remainder_time)->format('H:i:s'),
            'type'         => $reminder->type,
            'type_label'   => $reminder->type_label,
            'type_icon'    => $reminder->type_icon,
            'priority'     => $reminder->priority,
            'is_completed' => (bool) $reminder->is_completed,
            'is_overdue'   => $reminder->is_overdue,
            'completed_at' => optional($reminder->completed_at)->format('Y-m-d H:i:s'),
            'user'         => $reminder->user ? ['id' => $reminder->user->id, 'name' => $reminder->user->name] : null,
        ];
    }

    private function formatProduct(LeadProduct $product): array
    {
        $basePrice = round((float) ($product->unit_price * $product->quantity * (1 - ($product->discount_percent / 100))), 2);
        $gstPercent = (float) ($product->gst_percent ?? 0);
        $gstAmount = round($basePrice * ($gstPercent / 100), 2);

        return [
            'id'               => $product->id,
            'product_id'       => $product->product_id,
            'deal_name'        => $product->deal_name,
            'product_name'     => $product->product_name,
            'product_status'   => $product->product_status,
            'lead_status_id'   => $product->lead_status_id,
            'lead_status_name' => $product->leadStatus?->name,
            'description'      => $product->description,
            'unit_price'       => (float) $product->unit_price,
            'quantity'         => $product->quantity,
            'discount_percent' => (float) $product->discount_percent,
            'gst_percent'      => $gstPercent,
            'base_price'       => $basePrice,
            'gst_amount'       => $gstAmount,
            'total_price'      => (float) $product->total_price,
            'payment_status'   => $product->payment_status,
            'amount_paid'      => (float) $product->amount_paid,
            'amount_pending'   => (float) ($product->total_price - $product->amount_paid),
            'expected_value'   => $product->expected_value ? (float) $product->expected_value : null,
            'closure_date'     => $product->closure_date ? (is_string($product->closure_date) ? $product->closure_date : $product->closure_date->format('Y-m-d')) : null,
        ];
    }

    private function formatPayment(LeadProductPayment $payment): array
    {
        $typeLabel = LeadProductPayment::PAYMENT_TYPES[$payment->payment_type]
            ?? ($payment->payment_type ? ucwords(str_replace('_', ' ', (string) $payment->payment_type)) : null);

        return [
            'id'                 => $payment->id,
            'amount'             => (float) $payment->amount,
            'formatted_amount'   => '₹' . number_format((float) $payment->amount, 2),
            'payment_type'       => $payment->payment_type,
            'payment_type_label' => $typeLabel,
            'is_tds_deducted'    => (bool) $payment->is_tds_deducted,
            'tds_percentage'     => $payment->tds_percentage !== null ? (float) $payment->tds_percentage : null,
            'tds_amount'         => $payment->tds_amount !== null ? (float) $payment->tds_amount : null,
            'after_tds_amount'   => $payment->after_tds_amount !== null ? (float) $payment->after_tds_amount : null,
            'payment_mode'       => $payment->payment_mode,
            'mode_label'         => $payment->mode_label,
            'mode_icon'          => $payment->mode_icon,
            'mode_color'         => $payment->mode_color,
            'payment_date'       => $payment->payment_date?->toDateString(),
            'reference_number'   => $payment->reference_number,
            'notes'              => $payment->notes,
            'attachment_name'    => $payment->attachment_name,
            'attachment_url'     => $payment->attachment_url,
            'branch_id'          => $payment->branch_id,
            'branch'             => $payment->branch
                ? ['id' => $payment->branch->id, 'name' => $payment->branch->name, 'code' => $payment->branch->code]
                : null,
            'recorded_by'        => $payment->recordedBy
                ? ['id' => $payment->recordedBy->id, 'name' => $payment->recordedBy->name]
                : null,
        ];
    }

    private function formatQuotation(Quotation $quotation): array
    {
        return [
            'id'               => $quotation->id,
            'quotation_number' => $quotation->quotation_number,
            'quotation_date'   => $quotation->quotation_date?->toDateString(),
            'valid_until'      => $quotation->valid_until?->toDateString(),
            'status'           => $quotation->status,
            'status_label'     => $quotation->status_label,
            'subtotal'         => (float) $quotation->subtotal,
            'discount_amount'  => (float) $quotation->discount_amount,
            'tax_percent'      => (float) $quotation->tax_percent,
            'tax_amount'       => (float) $quotation->tax_amount,
            'grand_total'      => (float) $quotation->grand_total,
            'terms_conditions' => $quotation->terms_conditions,
            'notes'            => $quotation->notes,
            'created_by'       => $quotation->createdBy
                ? ['id' => $quotation->createdBy->id, 'name' => $quotation->createdBy->name]
                : null,
            'created_at'       => $quotation->created_at?->toIso8601String(),
            'items'            => $quotation->relationLoaded('items')
                ? $quotation->items->map(fn($item) => [
                    'id'               => $item->id,
                    'product_name'     => $item->product_name,
                    'description'      => $item->description,
                    'quantity'         => $item->quantity,
                    'unit'             => $item->unit,
                    'unit_price'       => (float) $item->unit_price,
                    'discount_percent' => (float) $item->discount_percent,
                    'line_total'       => (float) $item->line_total,
                ])->values()
                : [],
        ];
    }

    public function priceRequest(Request $request): JsonResponse
    {
        if (! $request->user()?->allowsPriceRequests()) {
            return response()->json(['status' => false, 'message' => 'Price request feature is disabled for your company.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'lead_id'                          => ['required', 'exists:leads,id'],
            'deal_name'                        => ['required', 'string', 'max:255'],
            'products'                         => ['required', 'array', 'min:1'],
            'products.*.product_id'            => ['required', 'exists:products,id'],
            'products.*.requested_unit_price'  => ['required', 'numeric', 'min:0'],
            'products.*.quantity'              => ['required', 'integer', 'min:1'],
            'products.*.discount_percent'      => ['nullable', 'numeric', 'min:0', 'max:100'],
            'products.*.remarks'               => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        // Not present in the web store() you shared, but added for consistency
        // with every other mobile lead-scoped endpoint in this app (updateProduct,
        // storeProductPayment, leadsMeta, etc.), all of which gate on
        // canAccessLead — otherwise any authenticated mobile user could submit a
        // price request against a lead outside their branch/company visibility.
        $lead = Lead::findOrFail($request->lead_id);
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        $created = DB::transaction(function () use ($request) {
            $rows = [];
            foreach ($request->products as $row) {
                $product = Product::findOrFail($row['product_id']);
                $rows[] = LeadProductPriceRequest::create([
                    'lead_id'              => $request->lead_id,
                    'product_id'           => $product->id,
                    'deal_name'            => $request->deal_name,
                    'product_name'         => $product->package_name,
                    'product_description'  => $product->description,
                    'original_unit_price'  => (float) $product->final_price,
                    'requested_unit_price' => (float) $row['requested_unit_price'],
                    'quantity'             => (int) $row['quantity'],
                    'discount_percent'     => (float) ($row['discount_percent'] ?? 0),
                    'remarks'              => $row['remarks'] ?? null,
                    'status'               => 'pending',
                    'requested_by'         => $request->user()->id,
                ]);
            }
            return $rows;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Price change request sent for admin approval.',
            'data'    => $created,
        ], 201);
    }

    /**
     * Get all invoices associated with a lead (Web Parity with Lead Show Quote & Inv).
     */
    public function invoices(Request $request, Lead $lead): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        $invoices = $lead->invoices->map(function ($inv) use ($lead) {
            $invoiceDate = $inv->invoice_date;
            if ($invoiceDate instanceof \DateTimeInterface) {
                $invoiceDateStr = $invoiceDate->format('Y-m-d');
            } else {
                $invoiceDateStr = $invoiceDate ? (string) $invoiceDate : null;
            }

            $dueDate = $inv->due_date;
            if ($dueDate instanceof \DateTimeInterface) {
                $dueDateStr = $dueDate->format('Y-m-d');
            } else {
                $dueDateStr = $dueDate ? (string) $dueDate : null;
            }

            return [
                'id'             => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'customer_id'    => $inv->customer_id,
                'customer_name'  => $inv->customer_name ?: ($inv->customer?->customer_name ?? '—'),
                'company_name'   => $inv->company_name ?: $inv->customer?->company_name,
                'customer_phone' => $inv->customer_phone ?: $inv->customer?->mobile_number,
                'customer_email' => $inv->customer_email ?: $inv->customer?->email,
                'invoice_date'   => $invoiceDateStr,
                'due_date'       => $dueDateStr,
                'payment_terms'  => $inv->payment_terms,
                'subtotal'       => (float) $inv->subtotal,
                'total_tax'      => (float) $inv->total_tax,
                'round_off'      => (float) $inv->round_off,
                'total_amount'   => (float) $inv->total_amount,
                'paid_amount'    => (float) $inv->paid_amount,
                'balance_due'    => (float) $inv->balance_due,
                'status'         => $inv->status,
                'status_label'   => $inv->status_badge ? strip_tags($inv->status_badge) : ucwords(str_replace('_', ' ', (string) $inv->status)),
                'lead_id'        => $inv->lead_id ?? $lead->id,
                'created_at'     => $inv->created_at?->toIso8601String(),
            ];
        })->values();

        return response()->json([
            'status' => true,
            'data'   => $invoices,
            'count'  => $invoices->count(),
        ]);
    }
}
