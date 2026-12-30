<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\App\Concerns\RestrictsEmployeesToOwnBranch;
use App\Http\Controllers\App\Concerns\ScopesLeadStatusAndSourceToCompany;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadReminder;
use App\Models\Product;
use App\Models\Branch;
use App\Models\LeadFormField;
use App\Models\LeadFieldValue;
use App\Models\LeadProductPriceRequest;
use App\Models\LeadProduct;
use App\Models\LeadProductPayment;
use App\Models\LeadCallUpdate;
use App\Models\LeadStatus;
use App\Models\LeadSource;
use App\Models\User;
use App\Services\DataVisibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;
use Carbon\Carbon;
use App\Services\NotificationService;

#[OA\Tag(name: "Leads", description: "Lead management endpoints for mobile app")]

class LeadController extends Controller
{
    use RestrictsEmployeesToOwnBranch;
    use ScopesLeadStatusAndSourceToCompany;

    public function __construct(private readonly DataVisibilityService $visibility, private readonly NotificationService $notifications) {}

    // =========================================================================
    // INDEX — List all leads with filters + pagination
    // =========================================================================

    #[OA\Get(
        path: "/api/mobile/leads",
        summary: "List leads with filters & pagination",
        security: [["sanctum" => []]],
        tags: ["Leads"],
        parameters: [
            new OA\Parameter(name: "search",        in: "query", required: false, schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "branch_id",     in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "lead_source",   in: "query", required: false, schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "lead_status",   in: "query", required: false, schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "priority",      in: "query", required: false, schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "assigned_to",   in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "pre_sale_executive_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "mobile_number", in: "query", required: false, schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "product_name",  in: "query", required: false, schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "date_from",     in: "query", required: false, schema: new OA\Schema(type: "string", format: "date")),
            new OA\Parameter(name: "date_to",       in: "query", required: false, schema: new OA\Schema(type: "string", format: "date")),
            new OA\Parameter(name: "per_page",      in: "query", required: false, schema: new OA\Schema(type: "integer", default: 15)),
            new OA\Parameter(name: "page",          in: "query", required: false, schema: new OA\Schema(type: "integer", default: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: "Paginated list of leads"),
            new OA\Response(response: 401, description: "Unauthenticated"),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'date_from'  => ['nullable', 'date'],
            'date_to'    => ['nullable', 'date', 'after_or_equal:date_from'],
            'quick_date' => ['nullable', 'string'],
            'year'       => ['nullable', 'integer'],
            'per_page'   => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $dateFrom = null;
        $dateTo   = null;

        if ($request->filled('year')) {
            $year = (int) $request->year;
            $dateFrom = Carbon::create($year, 1, 1)->toDateString();
            $dateTo   = Carbon::create($year, 12, 31)->toDateString();
        } elseif ($request->filled('quick_date')) {
            match ($request->quick_date) {
                'all'       => [$dateFrom, $dateTo] = [null, null],
                'today'     => [$dateFrom, $dateTo] = [today()->toDateString(), today()->toDateString()],
                'yesterday' => [$dateFrom, $dateTo] = [today()->subDay()->toDateString(), today()->subDay()->toDateString()],
                'week'      => [$dateFrom, $dateTo] = [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()],
                'month'     => [$dateFrom, $dateTo] = [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
                'quarter'   => [$dateFrom, $dateTo] = [now()->startOfQuarter()->toDateString(), now()->endOfQuarter()->toDateString()],
                'year'      => [$dateFrom, $dateTo] = [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
                'custom'    => [$dateFrom, $dateTo] = [$request->date_from, $request->date_to],
                default     => [$dateFrom, $dateTo] = [$request->date_from, $request->date_to],
            };
        } elseif ($request->filled('date_from') || $request->filled('date_to')) {
            $dateFrom = $request->date_from;
            $dateTo   = $request->date_to;
        }

        $query = Lead::with(['branch:id,name', 'assignedTo:id,name', 'createdBy:id,name', 'product:id,product_name', 'products', 'leadSource:id,name', 'leadStatus:id,name'])
            ->withMax('callUpdates as last_call_update_at', 'called_at');

        $sortBy = $request->input('sort_by', $request->input('sort', 'recent'));
        switch ($sortBy) {
            case 'oldest':
                $query->orderBy('lead_date', 'asc')->orderBy('id', 'asc');
                break;
            case 'deal_high':
                $query->orderBy('deal_value', 'desc')->orderBy('id', 'desc');
                break;
            case 'name_asc':
                $query->orderBy('company_name', 'asc')->orderBy('id', 'desc');
                break;
            case 'recent':
            default:
                $query->orderBy('lead_date', 'desc')->orderBy('id', 'desc');
                break;
        }

        $this->visibility->applyLeadVisibility($query, $request->user());

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                if (is_numeric($s)) {
                    $q->orWhere('id', (int) $s);
                }
                $q->where('company_name',   'like', "%{$s}%")
                    ->orWhere('contact_name', 'like', "%{$s}%")
                    ->orWhere('mobile_number', 'like', "%{$s}%")
                    ->orWhere('email',        'like', "%{$s}%")
                    ->orWhereHas('product', fn($pq) => $pq->where('product_name', 'like', "%{$s}%"))
                    // Mobile's Lead List "Search" field (both the screen's own
                    // search bar and the Filter Leads sheet's Search field
                    // route through this same param) also needs to match the
                    // assigned user's name — matches the Lead Products
                    // screen's own combined search, which already does this.
                    ->orWhereHas('assignedTo', fn($uq) => $uq->where('name', 'like', "%{$s}%"));
            });
        }

        // Only apply the branch_id filter param if the requesting user is
        // actually allowed to see that branch (canAssignBranch() doubles as
        // "may target/view this branch" here) — silently ignoring an
        // unauthorized value rather than erroring keeps this a well-behaved
        // filter while still closing off the "pass another branch_id to
        // peek at it" bypass named in the ticket. applyLeadVisibility()
        // above already bounds the result set by assigned_to visibility
        // regardless, so this is defense in depth, not the only guard.
        if ($request->filled('branch_id') && $this->canAssignBranch((int) $request->branch_id, $request->user())) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('mobile_number')) $query->where('mobile_number', 'like', '%' . $request->mobile_number . '%');
        // Mobile's Filter Leads modal sources its Lead Source / Lead Status
        // dropdown options from meta() below, whose keys are
        // Lead::sourceOptions()/statusOptions() — i.e. lead_sources.id /
        // lead_statuses.id (see Lead::sourceOptions() -> pluck('name','id')).
        // Also supports string names/keys passed from the dashboard.
        if ($request->filled('lead_source')) {
            $sourceInput = $request->lead_source;
            if ($sourceInput === 'unassigned') {
                $query->where(function ($q) {
                    $q->whereNull('lead_source_id')->orWhere('lead_source_id', 0);
                })->where(function ($q) {
                    $q->whereNull('lead_source')->orWhere('lead_source', '');
                });
            } elseif (is_numeric($sourceInput)) {
                $query->where('lead_source_id', (int) $sourceInput);
            } else {
                $sourceObj = LeadSource::where('name', $sourceInput)
                    ->orWhere('id', $sourceInput)
                    ->first();
                if ($sourceObj) {
                    $query->where('lead_source_id', $sourceObj->id);
                } else {
                    $query->where(function ($q) use ($sourceInput) {
                        $q->whereHas('leadSource', fn($lsq) => $lsq->where('name', 'like', "%{$sourceInput}%"))
                          ->orWhere('lead_source', 'like', "%{$sourceInput}%");
                    });
                }
            }
        }
        // Matches web's LeadController@index lead_status handling: a lead
        // counts as this status either at its own top level OR via any of
        // its products (leads with multiple products can have a product
        // sitting at a different stage than the lead's own lead_status_id).
        //
        // The dropdown in the Filter Leads modal sends a numeric
        // lead_status_id (see meta() below), but the CRM Dashboard's Active
        // Customers card sends the literal keyword 'won'/'converted' —
        // this company's lead_statuses table has no row literally named
        // "Won", only "Converted", so a plain id/name lookup for 'won'
        // would never match anything. Lead::scopeConverted() is the single
        // already-correct definition of "this lead is a converted/active
        // customer" (used by the dashboard's own won-leads KPI below), so
        // reuse it here to guarantee the Lead List always shows exactly
        // the leads the dashboard counted — instead of two independent
        // status checks that could silently drift apart.
        $isActiveCustomersFilter = $request->boolean('active_customers') || $request->input('is_active_customer') === '1';
        $isConvertedFilter = $isActiveCustomersFilter;

        if ($isActiveCustomersFilter) {
            $query->converted();
        } elseif ($request->filled('lead_status')) {
            $statusVal = $request->lead_status;
            if (is_numeric($statusVal)) {
                $statusId = (int) $statusVal;
                $query->where(function ($q) use ($statusId) {
                    $q->where('lead_status_id', $statusId)
                        ->orWhereHas('products', fn($pq) => $pq->where('lead_status_id', $statusId));
                });
            } elseif (in_array(strtolower($statusVal), ['won', 'converted'], true)) {
                $query->converted();
                $isConvertedFilter = true;
            } else {
                // Any other non-numeric value — a raw status name sent
                // instead of its id. Mirrors the product_status handling
                // further down: resolve the name to its LeadStatus id.
                $statusRecord = LeadStatus::where('name', 'like', $statusVal)->first();
                if ($statusRecord) {
                    $sid = $statusRecord->id;
                    $query->where(function ($q) use ($sid) {
                        $q->where('lead_status_id', $sid)
                            ->orWhereHas('products', fn($pq) => $pq->where('lead_status_id', $sid));
                    });
                }
            }
        }
        if ($request->filled('priority'))      $query->where('priority',     $request->priority);
        if ($request->filled('assigned_to'))   $query->where('assigned_to',  $request->assigned_to);
        if ($request->filled('product_name'))  $query->whereHas('product', fn($pq) => $pq->where('product_name', 'like', '%' . $request->product_name . '%'));
        // Mirrors web's LeadController@index — the Filter Leads sheet's new
        // "Pre Sales Exec" dropdown (see meta()'s pre_sale_executives list).
        if ($request->filled('pre_sale_executive_id')) $query->where('pre_sale_executive_id', $request->pre_sale_executive_id);
        if ($request->boolean('untouched') || $request->input('is_untouched') === '1' || $request->input('untouched') === '1') {
            $query->whereDoesntHave('callUpdates');
        }
        // Date filters check lead_date OR created_at — mirrors web LeadController@index
        // and SuperAdminDashboardController@dashboardData so the lead list and dashboard
        // counts stay strictly identical (leads with null lead_date are not dropped).
        // For converted / active-customer leads, also checks products.converted_at in range
        // matching web LeadController@index.
        if (!empty($dateFrom)) {
            $query->where(function ($dq) use ($dateFrom, $isConvertedFilter) {
                if ($isConvertedFilter) {
                    $dq->whereDate('lead_date', '>=', $dateFrom)
                       ->orWhereDate('created_at', '>=', $dateFrom)
                       ->orWhereHas('products', fn($pq) => $pq->whereDate('converted_at', '>=', $dateFrom));
                } else {
                    $dq->whereDate('lead_date', '>=', $dateFrom)
                       ->orWhereDate('created_at', '>=', $dateFrom);
                }
            });
        }
        if (!empty($dateTo)) {
            $query->where(function ($dq) use ($dateTo, $isConvertedFilter) {
                if ($isConvertedFilter) {
                    $dq->whereDate('lead_date', '<=', $dateTo)
                       ->orWhereDate('created_at', '<=', $dateTo)
                       ->orWhereHas('products', fn($pq) => $pq->whereDate('converted_at', '<=', $dateTo));
                } else {
                    $dq->whereDate('lead_date', '<=', $dateTo)
                       ->orWhereDate('created_at', '<=', $dateTo);
                }
            });
        }

        // Stats for top cards — computed on all leads matching active filters (same as web index)
        // NOTE: Must clone query and pluck activeLeadIds BEFORE paginate(), because paginate()
        // modifies $query with limit and offset (which would truncate $activeLeadIds to just page 1's records).
        $activeQuery = clone $query;
        $activeLeadIds = (clone $activeQuery)->pluck('leads.id');
        $lpProducts    = LeadProduct::whereIn('lead_id', $activeLeadIds)->get();

        $perPage = (int) $request->input('per_page', 15);
        $leads   = $query->paginate($perPage);

        $convertedStatusIds = LeadStatus::query()
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) in (?, ?)', ['converted', 'won'])
                  ->orWhere('name', 'like', '%convert%');
            })
            ->pluck('id')
            ->toArray();

        $isConvertedProduct = function (LeadProduct $lp) use ($convertedStatusIds) {
            $status = strtolower(trim((string) $lp->product_status));
            return in_array($status, ['converted', 'won'])
                || ($lp->lead_status_id && in_array($lp->lead_status_id, $convertedStatusIds));
        };

        $convertedProducts    = $lpProducts->filter($isConvertedProduct);
        $nonConvertedProducts = $lpProducts->reject($isConvertedProduct);

        $convertedProductsCount = $convertedProducts->count();
        $upcomingAmount         = (float) $nonConvertedProducts->sum('total_price');
        $convertedValue         = (float) $convertedProducts->sum('total_price');
        $totalProductsCount     = $lpProducts->count();
        $totalPipeline          = (float) $lpProducts->sum('total_price');
        $wonLeadsCount          = (clone $activeQuery)->converted()->count();
        $untouchedCount         = (clone $activeQuery)->whereDoesntHave('callUpdates')->count();

        $stats = [
            'total'              => $activeLeadIds->count(),
            'total_products'     => $totalProductsCount,
            'pipeline'           => $totalPipeline,
            'untouched'          => $untouchedCount,
            'new'                => $untouchedCount,
            'active_customers'   => $wonLeadsCount,
            'converted_products' => $convertedProductsCount,
            'upcoming_amount'    => $upcomingAmount,
            'converted_value'    => $convertedValue,
            'won'                => $wonLeadsCount,
            'lost'               => (clone $activeQuery)->lost()->count(),
            'high_priority'      => (clone $activeQuery)->where('priority', 'high')->count(),
        ];

        return response()->json([
            'status' => true,
            'data'   => [
                'leads' => [
                    'data'         => $leads->map(fn($l) => $this->formatLeadSummary($l)),
                    'current_page' => $leads->currentPage(),
                    'last_page'    => $leads->lastPage(),
                    'per_page'     => $leads->perPage(),
                    'total'        => $leads->total(),
                ],
                'stats' => $stats,
            ],
        ]);
    }

    // =========================================================================
    // STORE — Create a new lead (with optional reminder)
    // =========================================================================

    #[OA\Post(
        path: "/api/mobile/leads",
        summary: "Create a new lead",
        security: [["sanctum" => []]],
        tags: ["Leads"],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent()),
        responses: [
            new OA\Response(response: 201, description: "Lead created"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 422, description: "Validation error"),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_name'   => ['required', 'string', 'max:255'],
            'contact_name'   => ['required', 'string', 'max:255'],
            'lead_date'      => ['nullable', 'date'],
            'mobile_number'  => ['required', 'string', 'max:20', 'regex:' . Lead::MOBILE_NUMBER_REGEX],
            'email'          => ['nullable', 'email', 'max:255'],
            'lead_source'    => ['nullable', 'string', 'max:255'],
            'lead_source_id' => ['nullable', 'integer', 'exists:lead_sources,id'],
            'lead_status_id' => ['nullable', 'integer', 'exists:lead_statuses,id'],
            'lead_status'    => ['nullable', 'string'],
            'product_id'     => ['nullable', 'integer', 'exists:products,id'],
            'product_name'   => ['nullable', 'string', 'max:255'],
            'deal_value'     => ['nullable', 'numeric', 'min:0'],
            // The mobile app no longer exposes a Priority field on Add Lead
            // (Lead Priority – Mobile App Changes ticket) — this stays
            // 'nullable' rather than 'required' purely so the request
            // doesn't fail when the key is simply absent. The actual value
            // saved is always forced to 'medium' below, regardless of
            // whether this was sent at all, since priority is mandatory in
            // the leads table.
            'priority'      => ['nullable', 'string'],
            'remarks'       => ['nullable', 'string'],
            'branch_id'     => ['nullable', 'integer', 'exists:branches,id'],
            'assigned_to'   => ['nullable', 'integer', 'exists:users,id'],
            'pre_sale_executive_id' => ['nullable', 'integer', 'exists:users,id'],

            'reminder'             => ['nullable', 'array'],
            'reminder.remind_at'   => ['required_with:reminder', 'date', 'after:now'],
            'reminder.title'       => ['required_with:reminder', 'string', 'max:255'],
            'reminder.description' => ['nullable', 'string', 'max:1000'],
            'reminder.type'        => ['nullable', 'string'],
            'reminder.priority'    => ['nullable', 'string'],
        ]);

        $mobile = trim((string) ($validated['mobile_number'] ?? ''));
        if ($mobile !== '') {
            $duplicates = Lead::findDuplicatesByMobile($mobile, null, $request->user()->company_id);
            if ($duplicates->isNotEmpty()) {
                $existing = $duplicates->first();
                $assignedUser = $existing->assignedTo;
                $userMobile = $assignedUser?->mobile_number 
                    ?: ($assignedUser?->employee?->mobile 
                    ?: ($assignedUser?->employee?->official_mobile 
                    ?: ($assignedUser?->internJoiningForm?->contact_no ?: 'N/A')));
                $branchName = $existing->branch?->name ?? 'N/A';
                $userName = $assignedUser?->name ?? 'Unassigned';

                return response()->json([
                    'status'  => false,
                    'message' => "Duplicate Lead: Mobile number {$mobile} is already registered with Lead #{$existing->id} ({$existing->company_name}). Allocated to: {$userName} (Mobile: {$userMobile}), Branch: {$branchName}.",
                    'errors'  => [
                        'mobile_number' => ["Duplicate Lead: Already registered with Lead #{$existing->id} (Allocated to: {$userName}, Branch: {$branchName})."],
                    ],
                ], 422);
            }
        }

        $reminderCreated = false;
        $lead = null;

        DB::transaction(function () use ($validated, $request, &$lead, &$reminderCreated) {
            $leadData = collect($validated)->except('reminder')->toArray();
            $leadData['created_by'] = $request->user()->id;
            $leadData['assigned_to'] = $leadData['assigned_to'] ?? $request->user()->id;
            $leadData['branch_id'] = $leadData['branch_id'] ?? $request->user()->branch_id;
            // Priority is no longer settable from the mobile app — every
            // mobile-created lead is saved as 'medium' to satisfy the
            // leads.priority NOT NULL column, regardless of anything sent.
            $leadData['priority'] = 'medium';

            abort_unless($this->visibility->canAssignTo($leadData['assigned_to'], $request->user()), 403);
            abort_unless($this->canAssignBranch($leadData['branch_id'], $request->user()), 403);

            // `exists:lead_sources,id` / `exists:lead_statuses,id` above only
            // check the id exists *somewhere* across every company — they
            // run a raw DB query with no model scope. This is the actual
            // company-ownership check (see ScopesLeadStatusAndSourceToCompany),
            // closing off a client-supplied id from another company being
            // saved onto this lead.
            abort_unless($this->isLeadSourceIdAllowedForCompany($leadData['lead_source_id'] ?? null, $request->user()), 403);
            abort_unless($this->isLeadStatusIdAllowedForCompany($leadData['lead_status_id'] ?? null, $request->user()), 403);

            // Resolve lead_source and lead_source_id
            if (!empty($leadData['lead_source_id'])) {
                // withoutGlobalScope: the id was just confirmed above to
                // belong to this company OR be a shared NULL-company_id
                // default — BelongsToCompany's own global scope would only
                // match the former (it excludes NULL-company_id rows
                // whenever the acting user has a company_id), so a bare
                // find() here could wrongly drop the resolved name for a
                // legitimate global default.
                $leadSource = LeadSource::withoutGlobalScope('company')->find($leadData['lead_source_id']);
                $leadData['lead_source'] = $leadSource?->name ?? ($leadData['lead_source'] ?? null);
            } elseif (!empty($leadData['lead_source'])) {
                $sourceName = trim((string) $leadData['lead_source']);
                $leadSource = LeadSource::withoutGlobalScope('company')
                    ->where('name', $sourceName)
                    ->when($request->user()?->company_id, function ($q, $cid) {
                        $q->where(fn ($sub) => $sub->where('company_id', $cid)->orWhereNull('company_id'));
                    })
                    ->first();
                if ($leadSource) {
                    $leadData['lead_source_id'] = $leadSource->id;
                    $leadData['lead_source']    = $leadSource->name;
                }
            }

            // Resolve lead_status and lead_status_id
            if (!empty($leadData['lead_status_id'])) {
                $leadStatus = LeadStatus::withoutGlobalScope('company')->find($leadData['lead_status_id']);
                if ($leadStatus) {
                    $leadData['lead_status_id'] = $leadStatus->id;
                    $leadData['lead_status']    = $leadStatus->id;
                }
            } elseif (!empty($leadData['lead_status'])) {
                $statusVal = trim((string) $leadData['lead_status']);
                $leadStatus = is_numeric($statusVal)
                    ? LeadStatus::withoutGlobalScope('company')->find((int) $statusVal)
                    : LeadStatus::withoutGlobalScope('company')->where('name', $statusVal)
                        ->when($request->user()?->company_id, function ($q, $cid) {
                            $q->where(fn ($sub) => $sub->where('company_id', $cid)->orWhereNull('company_id'));
                        })
                        ->first();
                if ($leadStatus) {
                    $leadData['lead_status_id'] = $leadStatus->id;
                    $leadData['lead_status']    = $leadStatus->id;
                }
            }

            $assignedUser = User::find($leadData['assigned_to']);
            if ($assignedUser && ($assignedUser->belongsToCustomerSupportDepartment() || $assignedUser->hasCustomerSupportLikeRole())) {
                $mappedTl = $assignedUser->mappedManagers()
                    ->where(function ($q) {
                        $q->whereHas('roles', fn ($rq) => $rq->where('name', 'like', '%tl%')->orWhere('name', 'like', '%lead%'))
                          ->orWhereHas('roles.department', fn ($dq) => $dq->where('name', 'like', '%support%')->orWhere('name', 'like', '%cst%'));
                    })
                    ->first();

                $leadData['customer_support_tl_id'] = $mappedTl?->id ?: $assignedUser->id;
                $leadData['customer_support_executive_id'] = $assignedUser->id;
                $leadData['customer_support_allocated_at'] = now();
            }

            $lead = Lead::create($leadData);

            if (!empty($validated['reminder'])) {
                LeadReminder::create([
                    'lead_id'      => $lead->id,
                    'user_id'      => $request->user()->id,
                    'remind_at'    => $validated['reminder']['remind_at'],
                    'title'        => $validated['reminder']['title'],
                    'description'  => $validated['reminder']['description'] ?? null,
                    'type'         => $validated['reminder']['type'] ?? 'follow_up',
                    'priority'     => $validated['reminder']['priority'] ?? 'medium',
                    'is_completed' => false,
                ]);
                $reminderCreated = true;
            }
        });

        $lead->load(['branch:id,name', 'assignedTo:id,name', 'createdBy:id,name', 'product:id,product_name', 'reminders']);

        return response()->json([
            'status'           => true,
            'message'          => 'Lead created successfully.',
            'data'             => $this->formatLeadDetail($lead),
            'reminder_created' => $reminderCreated,
        ], 201);
    }

    // =========================================================================
    // SHOW — Single lead details
    // =========================================================================

    #[OA\Get(
        path: "/api/mobile/leads/{id}",
        summary: "Get a single lead",
        security: [["sanctum" => []]],
        tags: ["Leads"],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(response: 200, description: "Lead detail"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 404, description: "Not found"),
        ]
    )]
    public function show(Lead $lead): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, request()->user()), 403);

        $lead->load([
            'branch:id,name',
            'assignedTo:id,name',
            'preSaleExecutive:id,name',
            'createdBy:id,name',
            'product:id,product_name',
            'callUpdates.user:id,name',
            'callUpdates.outCome:id,name',
            'callUpdates.outComeSubCategory:id,name',
            'reminders.user:id,name',
            'products.payments.recordedBy:id,name',
            'products.leadStatus',
            'products.latestProductionInitiation.department',
            'products.latestProductionInitiation.initiatedBy',
            'products.latestProductionInitiation.reviewedBy',
            'products.latestProductionInitiation.productionApprovalReviewedBy',
            'products.latestProductionInitiation.projectAllocatedBy',
            'products.latestProductionInitiation.employeeAllocatedBy',
            'products.latestProductionInitiation.projectUpdates.createdBy',
            'quotations.items',
            'quotations.createdBy:id,name',
            'cstUpdates.user:id,name',
            'cstUpdates.product.product:id,product_name',
            'meetings.creator:id,name',
            'meetings.updater:id,name',
            'customFieldValues.field' => function ($query) {
                $query->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('label');
            },
            'domainRecords.renewals',
            'hostingRecords.renewals',
        ]);

        return response()->json([
            'status' => true,
            'data'   => $this->formatLeadDetail($lead),
        ]);
    }

    // =========================================================================
    // UPDATE — Full update
    // =========================================================================

    #[OA\Put(
        path: "/api/mobile/leads/{id}",
        summary: "Update a lead",
        security: [["sanctum" => []]],
        tags: ["Leads"],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent()),
        responses: [
            new OA\Response(response: 200, description: "Lead updated"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 404, description: "Not found"),
            new OA\Response(response: 422, description: "Validation error"),
        ]
    )]
    public function update(Request $request, Lead $lead): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        $validated = $request->validate([
            'company_name'   => ['sometimes', 'required', 'string', 'max:255'],
            'contact_name'   => ['sometimes', 'required', 'string', 'max:255'],
            'lead_date'      => ['nullable', 'date'],
            'mobile_number'  => ['sometimes', 'required', 'string', 'max:20', 'regex:' . Lead::MOBILE_NUMBER_REGEX],
            'email'          => ['nullable', 'email', 'max:255'],
            'lead_source'    => ['nullable', 'string', 'max:255'],
            'lead_source_id' => ['nullable', 'integer', 'exists:lead_sources,id'],
            'lead_status_id' => ['nullable', 'integer', 'exists:lead_statuses,id'],
            'lead_status'    => ['nullable', 'string'],
            'product_id'     => ['nullable', 'integer', 'exists:products,id'],
            'product_name'   => ['nullable', 'string', 'max:255'],
            'deal_value'     => ['nullable', 'numeric', 'min:0'],
            'priority'       => ['sometimes', 'required', 'string', 'in:' . implode(',', array_keys(Lead::PRIORITIES))],
            'remarks'        => ['nullable', 'string'],
            'branch_id'      => ['nullable', 'integer', 'exists:branches,id'],
            'assigned_to'    => ['nullable', 'integer', 'exists:users,id'],
            'pre_sale_executive_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (array_key_exists('assigned_to', $validated) && $validated['assigned_to']) {
            abort_unless($this->visibility->canAssignTo($validated['assigned_to'], $request->user()), 403);
        }

        // Same company-ownership check as store() — `exists:lead_sources,id`
        // / `exists:lead_statuses,id` above don't check company at all, so
        // without this a lead_source_id/lead_status_id from another
        // company could be written onto this lead by editing the request.
        if (array_key_exists('lead_source_id', $validated)) {
            abort_unless($this->isLeadSourceIdAllowedForCompany($validated['lead_source_id'], $request->user()), 403);
        }
        if (array_key_exists('lead_status_id', $validated)) {
            abort_unless($this->isLeadStatusIdAllowedForCompany($validated['lead_status_id'], $request->user()), 403);
        }

        if (array_key_exists('lead_source_id', $validated) && !empty($validated['lead_source_id'])) {
            $leadSource = LeadSource::withoutGlobalScope('company')->find($validated['lead_source_id']);
            if ($leadSource) {
                $validated['lead_source'] = $leadSource->name;
            }
        } elseif (array_key_exists('lead_source', $validated) && !empty($validated['lead_source'])) {
            $sourceName = trim((string) $validated['lead_source']);
            $leadSource = LeadSource::withoutGlobalScope('company')
                ->where('name', $sourceName)
                ->when($request->user()?->company_id, function ($q, $cid) {
                    $q->where(fn ($sub) => $sub->where('company_id', $cid)->orWhereNull('company_id'));
                })
                ->first();
            if ($leadSource) {
                $validated['lead_source_id'] = $leadSource->id;
                $validated['lead_source']    = $leadSource->name;
            }
        }

        // Resolve lead_status and lead_status_id
        if (array_key_exists('lead_status_id', $validated) && !empty($validated['lead_status_id'])) {
            $leadStatus = LeadStatus::withoutGlobalScope('company')->find($validated['lead_status_id']);
            if ($leadStatus) {
                $validated['lead_status_id'] = $leadStatus->id;
                $validated['lead_status']    = $leadStatus->id;
            }
        } elseif (array_key_exists('lead_status', $validated) && !empty($validated['lead_status'])) {
            $statusVal = trim((string) $validated['lead_status']);
            $leadStatus = is_numeric($statusVal)
                ? LeadStatus::withoutGlobalScope('company')->find((int) $statusVal)
                : LeadStatus::withoutGlobalScope('company')->where('name', $statusVal)
                    ->when($request->user()?->company_id, function ($q, $cid) {
                        $q->where(fn ($sub) => $sub->where('company_id', $cid)->orWhereNull('company_id'));
                    })
                    ->first();
            if ($leadStatus) {
                $validated['lead_status_id'] = $leadStatus->id;
                $validated['lead_status']    = $leadStatus->id;
            }
        }

        // Only enforce the branch guard when branch_id is actually being
        // *changed* to something new — the mobile Edit screen's Branch
        // field is read-only and simply resubmits the lead's existing
        // branch_id unchanged on every save (e.g. when the user only
        // edited the company name). A lead's branch_id isn't guaranteed to
        // be one of the editor's own branches (lead visibility is based on
        // assigned_to, not branch_id), so blocking a same-value
        // resubmission here would break ordinary edits for leads that
        // happen to sit in another branch. A genuine reassignment attempt
        // — the value actually differing from what's stored — still goes
        // through canAssignBranch().
        if (array_key_exists('branch_id', $validated) && $validated['branch_id'] !== $lead->branch_id) {
            abort_unless($this->canAssignBranch($validated['branch_id'], $request->user()), 403);
        }

        $lead->update($validated);

        $lead->load(['branch:id,name', 'assignedTo:id,name', 'createdBy:id,name', 'product:id,product_name', 'reminders']);

        return response()->json([
            'status'  => true,
            'message' => 'Lead updated successfully.',
            'data'    => $this->formatLeadDetail($lead),
        ]);
    }

    // =========================================================================
    // DESTROY — Soft delete
    // =========================================================================

    #[OA\Delete(
        path: "/api/mobile/leads/{id}",
        summary: "Delete a lead",
        security: [["sanctum" => []]],
        tags: ["Leads"],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(response: 200, description: "Deleted"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 404, description: "Not found"),
        ]
    )]
    public function destroy(Lead $lead): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, request()->user()), 403);

        $name = $lead->company_name;
        $lead->delete();

        return response()->json([
            'status'  => true,
            'message' => "Lead \"{$name}\" removed successfully.",
        ]);
    }

    // =========================================================================
    // UPDATE STATUS — Quick patch
    // =========================================================================

    #[OA\Patch(
        path: "/api/mobile/leads/{id}/status",
        summary: "Quick status update",
        security: [["sanctum" => []]],
        tags: ["Leads"],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent()),
        responses: [
            new OA\Response(response: 200, description: "Status updated"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 404, description: "Not found"),
            new OA\Response(response: 422, description: "Validation error"),
        ]
    )]
    public function updateStatus(Request $request, Lead $lead): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        $request->validate([
            'lead_status' => ['required', 'string', Rule::in(Lead::statusKeys())],
        ]);

        $lead->update(['lead_status' => $request->lead_status]);

        $this->maybeNotifyHighValueConversion($lead->fresh());

        return response()->json([
            'status'       => true,
            'message'      => "Lead status updated to {$lead->status_label}.",
            'lead_status'  => $lead->lead_status,
            'status_label' => $lead->status_label,
        ]);
    }

    private function maybeNotifyHighValueConversion(Lead $lead): void
    {
        $statusKey = str((string) $lead->status_label)->lower()->replace(' ', '_')->value();
        if ($statusKey !== 'won') {
            return;
        }

        $threshold = (float) config('crm.high_value_lead_threshold', 500000);
        if ((float) $lead->deal_value < $threshold) {
            return;
        }

        $recipients = User::withoutGlobalScopes()
            ->where('is_active', true)
            ->when($lead->company_id, fn($q) => $q->where('company_id', $lead->company_id))
            ->get()
            ->filter(fn(User $u) => $u->hasAdminLikeRole());

        $recipients = $this->notifications->filterByBranchVisibility($recipients, $lead->branch_id);

        $this->notifications->notifyMany($recipients, 'crm', 'high_value_lead_converted', [
            'title' => 'High-Value Lead Converted',
            'message' => $lead->company_name . ' converted with a deal value of ' . $lead->formatted_deal_value . '.',
            'detail' => 'Assigned to ' . ($lead->assignedTo?->name ?? 'Unassigned'),
            'action_url' => route('leads.show', $lead),
            'priority' => 'high',
            'request_type' => 'lead_conversion',
            'request_id' => $lead->id,
            'actor_name' => auth()->user()?->name,
            'status' => 'won',
        ]);
    }

    // =========================================================================
    // META — Enums / filter options
    // =========================================================================

    #[OA\Get(
        path: "/api/mobile/leads/meta",
        summary: "Get lead filter options (enums, branches, users, products)",
        security: [["sanctum" => []]],
        tags: ["Leads"],
        responses: [
            new OA\Response(response: 200, description: "Meta data for leads"),
            new OA\Response(response: 401, description: "Unauthenticated"),
        ]
    )]
    public function meta(): JsonResponse
    {
        $user = request()->user();
        // Branch Add/Edit/Filter restriction: mirrors web LeadController::index()
        // and DataVisibilityService::visibleBranches() exactly — company-wide /
        // admin / CBO users see all company branches; branch managers / branch admins
        // see only their assigned branch(es) (getMyBranchIds()).
        $branches = $this->visibility->visibleBranches($user)
            ->unique('id')
            ->values()
            ->map(fn ($b) => [
                'id'   => (int) $b->id,
                'name' => (string) $b->name,
            ]);

        return response()->json([
            'status' => true,
            'data'   => [
                // Company-scoped, non-cached alternative to
                // Lead::sourceOptions()/statusOptions() — see
                // ScopesLeadStatusAndSourceToCompany's doc comment for why
                // those shared-model helpers can't be trusted here (no
                // company filter reaches an `exists:` validation rule, and
                // their static cache doesn't distinguish between companies).
                'sources'        => $this->companyScopedLeadSourceOptions($user),
                'statuses'       => $this->companyScopedLeadStatusOptions($user),
                'priorities'     => Lead::PRIORITIES,
                'reminder_types' => LeadReminder::TYPES,
                'branches'       => $branches,
                'users'          => $this->restrictUserCollectionToOwnBranch(
                        tap($this->visibility->visibleAssignableUsers(request()->user())
                            ->reject(fn ($u) => $u->hasPreSalesLikeRole())
                            ->values(), function ($collection) use ($user) {
                                if ($user && ($user->isBranchAdmin() || $user->isBranchManager())) {
                                    $userBranchIds = $user->getMyBranchIds();
                                    $branchManagers = User::query()
                                        ->where('is_active', true)
                                        ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                                        ->when(!empty($userBranchIds), fn ($q) => $q->inBranches($userBranchIds))
                                        ->whereHas('roles', function ($q) {
                                            $q->where('name', 'like', '%branch_manager%')
                                              ->orWhere('name', 'like', '%bm%')
                                              ->orWhere('display_name', 'like', '%branch%manager%');
                                        })
                                        ->get();
                                    foreach ($branchManagers as $bm) {
                                        if (! $collection->contains('id', $bm->id)) {
                                            $collection->push($bm);
                                        }
                                    }
                                }
                            }),
                        request()->user()
                    )->map(fn($user) => [
                        'id' => $user->id,
                        'name' => $user->name,
                    ])->values(),
                'products'       => tap(Product::query(), fn($query) => $this->visibility->applyProductVisibility($query, request()->user()))
                    ->orderBy('product_name')
                    ->get(['id', 'product_name as name']),
                // Backs the Filter Leads sheet's "Pre Sales Exec" searchable
                // dropdown — mirrors web's LeadController@index
                // $preSaleExecutives query exactly (users with a pre_sale-like
                // role, or who are already set as some lead's
                // pre_sale_executive_id), just company-scoped like every
                // other list in this meta() response.
                'pre_sale_executives' => User::query()
                    ->where('is_active', true)
                    ->when($user?->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                    ->where(function ($q) {
                        $q->whereHas('roles', fn ($rq) => $rq->where('name', 'like', '%pre_sale%')->orWhere('display_name', 'like', '%pre%sale%'))
                          ->orWhereIn('id', Lead::query()->whereNotNull('pre_sale_executive_id')->distinct()->pluck('pre_sale_executive_id'));
                    })
                    ->orderBy('name')
                    ->get(['id', 'name']),
            ],
        ]);
    }

    #[OA\Get(
        path: "/api/mobile/leads/sources",
        summary: "Get company-scoped lead sources",
        security: [["sanctum" => []]],
        tags: ["Leads"],
        responses: [
            new OA\Response(response: 200, description: "List of company-scoped lead sources"),
            new OA\Response(response: 401, description: "Unauthenticated"),
        ]
    )]
    public function sources(): JsonResponse
    {
        $user = request()->user();
        $sourceOptions = $this->companyScopedLeadSourceOptions($user);
        $data = collect($sourceOptions)->map(fn($name, $id) => [
            'id'   => (int) $id,
            'name' => $name,
        ])->values();

        return response()->json([
            'status' => true,
            'data'   => $data,
        ]);
    }

    #[OA\Get(
        path: "/api/mobile/leads/statuses",
        summary: "Get company-scoped lead statuses",
        security: [["sanctum" => []]],
        tags: ["Leads"],
        responses: [
            new OA\Response(response: 200, description: "List of company-scoped lead statuses"),
            new OA\Response(response: 401, description: "Unauthenticated"),
        ]
    )]
    public function statuses(): JsonResponse
    {
        $user = request()->user();
        $statusOptions = $this->companyScopedLeadStatusOptions($user);
        $data = collect($statusOptions)->map(fn($name, $id) => [
            'id'   => (int) $id,
            'name' => $name,
        ])->values();

        return response()->json([
            'status' => true,
            'data'   => $data,
        ]);
    }

    /**
     * GET /mobile/leads/employees-search?q=&page= — paginated, searchable
     * "Assigned To" / employee lookup for search-as-you-type pickers
     * app-wide (Lead create/edit, Lead List filter, Lead Products filter,
     * Call Updates filter, CRM Tasks filter, Price Requests filter, CST
     * Allocation filter). Mirrors ReportApiController::leadsSearchApi()'s
     * response shape (id/name rows, 20/page, meta.has_more) but for
     * employees — built as its own paginated query (not by reusing
     * DataVisibilityService::visibleAssignableUsers(), which loads the
     * full list into memory; the whole point of this endpoint is to never
     * do that) while applying the exact same sales/CRM department+role
     * filter and hierarchy visibility (visibleUserIds()) that method uses,
     * plus this file's own branch-isolation trait on top. Mobile-only.
     */
    public function employeesSearch(Request $request): JsonResponse
    {
        $request->validate([
            'q'    => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $q = trim((string) $request->input('q', ''));

        // Retrieve assignable users matching web DataVisibilityService::visibleAssignableUsers()
        $assignableUsers = $this->visibility->visibleAssignableUsers($user);
        $assignableUsers = $this->restrictUserCollectionToOwnBranch($assignableUsers, $user);

        // Filter out pre-sales roles if any remain
        $assignableUsers = $assignableUsers->reject(fn ($u) => method_exists($u, 'hasPreSalesLikeRole') && $u->hasPreSalesLikeRole())->values();

        // Filter by search query if provided
        if ($q !== '') {
            $qLower = strtolower($q);
            $assignableUsers = $assignableUsers->filter(function ($u) use ($qLower) {
                return str_contains(strtolower($u->name), $qLower)
                    || str_contains(strtolower($u->email ?? ''), $qLower);
            })->values();
        }

        // Sort by name
        $assignableUsers = $assignableUsers->sortBy('name')->values();

        // Paginate results (20 per page)
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;
        $total = $assignableUsers->count();
        $lastPage = (int) ceil($total / $perPage);
        if ($lastPage < 1) $lastPage = 1;

        $paginated = $assignableUsers->slice(($page - 1) * $perPage, $perPage)->values();

        $allBranchIds = $paginated
            ->flatMap(function ($u) {
                $ids = method_exists($u, 'getMyBranchIds') ? $u->getMyBranchIds() : [];
                if (empty($ids) && $u->branch_id) {
                    $ids = [(int) $u->branch_id];
                }
                return $ids;
            })
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $branchNames = $allBranchIds->isNotEmpty()
            ? Branch::withoutGlobalScope('company')->whereIn('id', $allBranchIds)->pluck('name', 'id')
            : collect();

        return response()->json([
            'status' => true,
            'data'   => $paginated->map(function ($u) use ($branchNames) {
                $branchIds = method_exists($u, 'getMyBranchIds')
                    ? array_values(array_map('intval', $u->getMyBranchIds()))
                    : [];
                if (empty($branchIds) && $u->branch_id) {
                    $branchIds = [(int) $u->branch_id];
                }
                $primaryBranchId = !empty($branchIds) ? $branchIds[0] : null;
                $isCompanyWide = (method_exists($u, 'isSystemAdmin') && $u->isSystemAdmin())
                    || (method_exists($u, 'isCompanyAdmin') && $u->isCompanyAdmin());

                return [
                    'id'    => $u->id,
                    'name'  => $u->name,
                    'extra' => [
                        'branch_id'       => $primaryBranchId,
                        'branch_ids'      => $branchIds,
                        'branch_name'     => $primaryBranchId ? ($branchNames[$primaryBranchId] ?? null) : null,
                        'is_company_wide' => $isCompanyWide,
                    ],
                ];
            })->values(),
            'meta'   => [
                'current_page' => $page,
                'last_page'    => $lastPage,
                'has_more'     => $page < $lastPage,
            ],
        ]);
    }

    /**
     * GET /mobile/leads/search?q=&page= — paginated, searchable Lead lookup
     * for search-as-you-type pickers (e.g. Quotation Create "Select Lead",
     * etc.). Searches across Lead ID (when numeric), contact name, company name,
     * mobile number, and email. Observes applyLeadVisibility() role and branch
     * isolation, returning lightweight {id, name, subtitle, extra} objects.
     */
    public function leadsSearch(Request $request): JsonResponse
    {
        $request->validate([
            'q'    => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $q = trim((string) $request->input('q', ''));

        $query = Lead::with('branch:id,name,state');

        $this->visibility->applyLeadVisibility($query, $request->user());

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                if (is_numeric($q)) {
                    $sub->orWhere('id', (int) $q);
                }
                $sub->orWhere('company_name', 'like', "%{$q}%")
                    ->orWhere('contact_name', 'like', "%{$q}%")
                    ->orWhere('mobile_number', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $leads = $query->orderByDesc('id')->paginate(20);

        $data = collect($leads->items())->map(function (Lead $lead) {
            $contact = trim((string) $lead->contact_name);
            $company = trim((string) $lead->company_name);
            $name = $contact !== ''
                ? ($company !== '' ? "{$contact} ({$company})" : $contact)
                : ($company !== '' ? $company : "Lead #{$lead->id}");

            $subtitleParts = ["Lead #{$lead->id}"];
            if (!empty($lead->mobile_number)) {
                $subtitleParts[] = $lead->mobile_number;
            }
            if ($lead->branch?->name) {
                $subtitleParts[] = $lead->branch->name;
            }

            return [
                'id'       => $lead->id,
                'name'     => $name,
                'subtitle' => implode(' • ', $subtitleParts),
                'extra'    => [
                    'contact_name' => $contact,
                    'company_name' => $company,
                    'mobile_number'=> $lead->mobile_number,
                    'email'        => $lead->email,
                    'branch_id'    => $lead->branch_id,
                    'branch_name'  => $lead->branch?->name,
                    'branch_state' => $lead->branch?->state,
                    'gstin'        => $lead->gstin ?? '',
                    'state'        => $lead->state ?? ($lead->branch?->state ?? ''),
                    'address'      => $lead->address ?? '',
                ],
            ];
        })->values();

        return response()->json([
            'status' => true,
            'data'   => $data,
            'meta'   => [
                'current_page' => $leads->currentPage(),
                'last_page'    => $leads->lastPage(),
                'per_page'     => $leads->perPage(),
                'total'        => $leads->total(),
                'has_more'     => $leads->currentPage() < $leads->lastPage(),
            ],
        ]);
    }

    /**
     * Branch-restriction guard for Lead create/update/list (mobile-only —
     * see "Fix Branch Field Access in Lead Add, Edit & Filter"). Mirrors
     * canAssignTo()'s pattern: null/omitted is always fine (defaults to the
     * user's own branch downstream), company-wide/admin roles (System
     * Admin, Company Admin, the top-tier "Branch Admin" role, CBO/COO — the
     * same set DataVisibilityService::isCompanyWideUser() already treats as
     * unrestricted everywhere else) may target any branch, and everyone
     * else may only target a branch they themselves belong to
     * (User::getMyBranchIds() — usually just one, but a user can be linked
     * to more than one branch via the branch_user pivot). This is enforced
     * here (not just hidden in the mobile UI) so a non-admin user can't
     * bypass the restriction by sending an arbitrary branch_id directly.
     *
     * Company isolation: "company-wide" only ever meant "every branch
     * *within this user's own company*", not literally every branch row in
     * the shared `branches` table. `exists:branches,id` validation checks
     * existence only, with no company scope, so without the explicit
     * company_id check below a company-wide user could target a branch_id
     * belonging to a different company entirely — see "Lead Status & Source
     * – Company and Branch-wise Data Filtering", section 4.
     */
    private function canAssignBranch(?int $branchId, User $user): bool
    {
        if ($branchId === null) {
            return true;
        }

        if ($user->company_id) {
            $branchCompanyId = Branch::withoutGlobalScope('company')
                ->whereKey($branchId)
                ->value('company_id');

            if ($branchCompanyId !== null && (int) $branchCompanyId !== (int) $user->company_id) {
                return false;
            }
        }

        if ($this->visibility->isCompanyWideUser($user)) {
            return true;
        }

        return in_array($branchId, $user->getMyBranchIds(), true);
    }

    // =========================================================================
    // PRIVATE FORMATTERS
    // =========================================================================

    private function formatLeadSummary(Lead $lead): array
    {
        $dealValue = (float) $lead->converted_deal_value;

        $status = $lead->lead_status;
        $statusLabel = $lead->status_label;
        $statusColor = $lead->status_color;

        if (empty($status) || empty($statusLabel)) {
            $convertedStatusIds = LeadProduct::convertedStatusIds();
            $isConverted = in_array((string)$lead->lead_status_id, array_map('strval', $convertedStatusIds), true)
                || in_array(strtolower((string)$lead->lead_status), ['won', 'converted'], true)
                || $lead->products->contains(fn($p) => in_array(strtolower((string)$p->product_status), ['won', 'converted'], true) || in_array((string)$p->lead_status_id, array_map('strval', $convertedStatusIds), true));

            if ($isConverted) {
                $status = 'converted';
                $statusLabel = 'Converted';
                $statusColor = Lead::STATUS_COLORS['won'] ?? ['bg' => '#f0fdf4', 'text' => '#16a34a', 'border' => '#bbf7d0'];
            } elseif ($lead->relationLoaded('leadStatus') && $lead->leadStatus) {
                $status = $lead->leadStatus->name;
                $statusLabel = $lead->leadStatus->name;
            } elseif ($lead->lead_status_id && isset(Lead::statusOptions()[$lead->lead_status_id])) {
                $status = Lead::statusOptions()[$lead->lead_status_id];
                $statusLabel = $status;
            } elseif ($lead->products->first()?->product_status) {
                $pStatus = $lead->products->first()->product_status;
                $status = $pStatus;
                $statusLabel = ucfirst(str_replace('_', ' ', $pStatus));
            }
        }

        return [
            'id'                   => $lead->id,
            'company_name'         => $lead->company_name,
            'contact_name'         => $lead->contact_name,
            'mobile_number'        => $lead->mobile_number,
            'email'                => $lead->email,
            'lead_date'            => $lead->lead_date?->toDateString(),
            'lead_source_id'       => $lead->leadSource?->id ?: $lead->lead_source_id,
            'lead_source'          => $lead->leadSource?->name ?: ($lead->lead_source ?: ($lead->products->first()?->leadSource?->name ?: $lead->source_label)),
            'source_label'         => $lead->leadSource?->name ?: ($lead->lead_source ?: ($lead->products->first()?->leadSource?->name ?: $lead->source_label)),
            'lead_status_id'       => $lead->leadStatus?->id ?: ($lead->lead_status_id ?: (is_numeric($lead->lead_status) ? (int) $lead->lead_status : null)),
            'lead_status'          => $status ?: 'new',
            'status_label'         => $statusLabel ?: 'New',
            'status_color'         => $statusColor,
            'priority'             => $lead->priority,
            'priority_label'       => $lead->priority_label,
            'priority_color'       => $lead->priority_color,
            'product_id'           => $lead->product_id,
            'product_name'         => $lead->product?->product_name ?? $lead->product_name,
            'deal_value'           => $dealValue,
            'formatted_deal_value' => number_format($dealValue, 2, '.', ''),
            'branch'               => $lead->branch
                ? ['id' => $lead->branch->id, 'name' => $lead->branch->name]
                : null,
            'assigned_to'          => $lead->assignedTo
                ? ['id' => $lead->assignedTo->id, 'name' => $lead->assignedTo->name]
                : null,
            'pre_sale_executive'   => $lead->preSaleExecutive
                ? ['id' => $lead->preSaleExecutive->id, 'name' => $lead->preSaleExecutive->name]
                : null,
            'created_at'           => $lead->created_at?->toIso8601String(),
            'last_call_update_at'  => $lead->last_call_update_at
                ? \Carbon\Carbon::parse($lead->last_call_update_at)->toIso8601String()
                : ($lead->relationLoaded('callUpdates') ? $lead->callUpdates->first()?->called_at?->toIso8601String() : null),
        ];
    }

    private function formatLeadDetail(Lead $lead): array
    {
        $base = $this->formatLeadSummary($lead);

        return array_merge($base, [
            'remarks'    => $lead->remarks,
            'created_by' => $lead->createdBy
                ? ['id' => $lead->createdBy->id, 'name' => $lead->createdBy->name]
                : null,
            'updated_at' => $lead->updated_at?->toIso8601String(),

            // ── Call Updates ──────────────────────────────────────────────────
            'call_updates' => $lead->relationLoaded('callUpdates')
                ? $lead->callUpdates->map(fn($c) => [
                    'id'                     => $c->id,
                    'called_at'              => $c->called_at?->format('d M Y, h.i A'),
                    'call_type'              => $c->call_type,
                    'call_type_label'        => $c->call_type_label,
                    'duration_minutes'       => $c->duration_minutes,
                    'outcome'                => $c->outCome?->name ?? $c->outcome,
                    'outcome_label'          => $c->outComeSubCategory?->name ?? $c->outcome_subcategory,
                    'outcome_id'             => $c->getRawOriginal('outcome') !== null ? (string) $c->getRawOriginal('outcome') : null,
                    'outcome_subcategory_id' => $c->getRawOriginal('outcome_subcategory') !== null ? (string) $c->getRawOriginal('outcome_subcategory') : null,
                    'outcome_color'          => $c->outcome_color,
                    'notes'                  => $c->notes,
                    'next_follow_up'         => $c->next_follow_up?->format('d M Y, h.i A'),
                    'next_follow_up_date'    => $c->next_follow_up?->toDateString(),
                    'followup_time'          => $c->followup_time,
                    'user'                   => $c->user
                        ? ['id' => $c->user->id, 'name' => $c->user->name]
                        : null,
                ])->values()
                : [],

            // ── Reminders ─────────────────────────────────────────────────────
            'reminders' => $lead->relationLoaded('reminders')
                ? $lead->reminders->map(fn($r) => [
                    'id'           => $r->id,
                    'title'        => $r->title,
                    'description'  => $r->description,
                    // Naive "Y-m-d H:i:s" (no timezone offset) — matches the
                    // web reference and the Reminders & Tasks module. Using
                    // toIso8601String() here appended a "+05:30" offset that
                    // Dart's DateTime.parse() converted to UTC, shifting the
                    // displayed date back a day. remainder_time (previously
                    // missing from this response) carries the actual time.
                    'remind_at'      => optional($r->remind_at)->format('Y-m-d H:i:s'),
                    // Explicit ->format() — the raw Carbon instance serializes
                    // to UTC by default (Carbon::jsonSerialize()), which
                    // silently shifted the displayed time back by the app's
                    // UTC+5:30 offset.
                    'remainder_time' => optional($r->remainder_time)->format('H:i:s'),
                    'type'         => $r->type,
                    'type_label'   => $r->type_label,
                    'type_icon'    => $r->type_icon,
                    'priority'     => $r->priority,
                    'is_completed' => (bool) $r->is_completed,
                    'is_overdue'   => $r->is_overdue,
                    'completed_at' => optional($r->completed_at)->format('Y-m-d H:i:s'),
                    'user'         => $r->user
                        ? ['id' => $r->user->id, 'name' => $r->user->name]
                        : null,
                ])->values()
                : [],

            // ── Products with Payments ────────────────────────────────────────
            'products' => $lead->relationLoaded('products')
                ? $lead->products->map(function ($p) {
                    $basePrice = round((float) ($p->unit_price * $p->quantity * (1 - ($p->discount_percent / 100))), 2);
                    $gstPercent = (float) ($p->gst_percent ?? 0);
                    $gstAmount = round($basePrice * ($gstPercent / 100), 2);

                    return [
                        'id'                => $p->id,
                        'product_id'        => $p->product_id,
                        'deal_name'         => $p->deal_name,
                        'product_name'      => $p->product_name,
                        'product_status'    => $p->product_status,
                        'lead_status_id'    => $p->lead_status_id,
                        'lead_status_name'  => $p->leadStatus?->name,
                        'description'       => $p->description,
                        'unit_price'        => (float) $p->unit_price,
                        'quantity'          => $p->quantity,
                        'discount_percent'  => (float) $p->discount_percent,
                        'gst_percent'       => $gstPercent,
                        'base_price'        => $basePrice,
                        'gst_amount'        => $gstAmount,
                        'total_price'       => (float) $p->total_price,
                        'payment_status'    => $p->payment_status,
                        'amount_paid'       => (float) $p->amount_paid,
                        'amount_pending'    => (float) $p->amount_pending,
                        'expected_value'    => $p->expected_value ? (float) $p->expected_value : null,
                        'closure_date'      => $p->closure_date ? (is_string($p->closure_date) ? $p->closure_date : $p->closure_date->format('Y-m-d')) : null,
                        'production'        => $this->formatProductionInitiation($p->latestProductionInitiation),

                        'payments' => $p->relationLoaded('payments')
                            ? $p->payments->map(function ($pay) {
                                $typeLabel = \App\Models\LeadProductPayment::PAYMENT_TYPES[$pay->payment_type]
                                    ?? ($pay->payment_type ? ucwords(str_replace('_', ' ', (string) $pay->payment_type)) : null);

                                return [
                                    'id'                 => $pay->id,
                                    'amount'             => (float) $pay->amount,
                                    'formatted_amount'   => $pay->formatted_amount,
                                    'payment_type'       => $pay->payment_type,
                                    'payment_type_label' => $typeLabel,
                                    'is_tds_deducted'    => (bool) $pay->is_tds_deducted,
                                    'tds_percentage'     => $pay->tds_percentage !== null ? (float) $pay->tds_percentage : null,
                                    'tds_amount'         => $pay->tds_amount !== null ? (float) $pay->tds_amount : null,
                                    'after_tds_amount'   => $pay->after_tds_amount !== null ? (float) $pay->after_tds_amount : null,
                                    'payment_mode'       => $pay->payment_mode,
                                    'mode_label'         => $pay->mode_label,
                                    'mode_icon'          => $pay->mode_icon,
                                    'mode_color'         => $pay->mode_color,
                                    'payment_date'       => $pay->payment_date?->format('d M Y'),
                                    'reference_number'   => $pay->reference_number,
                                    'notes'              => $pay->notes,
                                    'attachment_name'    => $pay->attachment_name,
                                    'attachment_url'     => $pay->attachment_url,
                                    'recorded_by'        => $pay->recordedBy
                                        ? ['id' => $pay->recordedBy->id, 'name' => $pay->recordedBy->name]
                                        : null,
                                ];
                            })->values()
                            : [],
                    ];
                })->values()
                : [],

            // ── Quotations ────────────────────────────────────────────────────
            'quotations' => $lead->relationLoaded('quotations')
                ? $lead->quotations->map(fn($q) => [
                    'id'               => $q->id,
                    'quotation_number' => $q->quotation_number,
                    'quotation_date'   => $q->quotation_date?->toDateString(),
                    'valid_until'      => $q->valid_until?->toDateString(),
                    'status'           => $q->status,
                    'status_label'     => $q->status_label,
                    'subtotal'         => $q->subtotal,
                    'discount_amount'  => $q->discount_amount,
                    'tax_percent'      => $q->tax_percent,
                    'tax_amount'       => $q->tax_amount,
                    'grand_total'      => $q->grand_total,
                    'terms_conditions' => $q->terms_conditions,
                    'notes'            => $q->notes,
                    'created_by'       => $q->createdBy
                        ? ['id' => $q->createdBy->id, 'name' => $q->createdBy->name]
                        : null,
                    'created_at'       => $q->created_at?->toIso8601String(),
                    'items'            => $q->items ?? [],
                ])->values()
                : [],

            // ── Invoices (Web Parity: Quote & Inv) ────────────────────────────
            'invoices' => $lead->invoices->map(function ($inv) use ($lead) {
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
            })->values(),

            'custom_field_values' => $lead->customFieldValues->map(fn($v) => [
                'id'                 => $v->id,
                'lead_id'            => $v->lead_id,
                'lead_form_field_id' => $v->lead_form_field_id,
                'value'              => $v->value,
                // Resolved absolute URL for file-type fields — mirrors
                // leads/form.blade.php's existing-file link (asset() on the
                // stored 'uploads/custom_fields/...' path) and the same
                // *_url convention used everywhere else in this API
                // (attendance_photo_url, attachment_url, photograph_url).
                // Null for non-file fields / empty values.
                'file_url'           => ($v->field?->field_type === 'file' && !empty($v->value))
                    ? (Str::startsWith($v->value, ['uploads/', 'http'])
                        ? asset($v->value)
                        : asset('storage/' . $v->value))
                    : null,
                'field'              => $v->field ? [
                    'label'      => $v->field->label,
                    'field_type' => $v->field->field_type,
                ] : null,
            ])->values(),

            // ── CST & Weekly Updates ─────────────────────────────────────────
            // Visibility mirrors pages/leads/show.blade.php: viewing the tab is
            // gated on the company-level allowsCstUpdates() flag, while adding
            // a new update is restricted to Customer Success Team members
            // (isCustomerSuccessUser()).
            'can_view_cst_updates' => (bool) (auth()->user()?->allowsCstUpdates()),
            'can_add_cst_update'   => (bool) (auth()->user()?->isCustomerSuccessUser()),
            'cst_updates_count'         => $lead->relationLoaded('cstUpdates') ? $lead->cstUpdates->count() : 0,
            'cst_only_count'            => $lead->relationLoaded('cstUpdates') ? $lead->cstUpdates->where('update_type', 'cst_update')->count() : 0,
            'weekly_only_count'         => $lead->relationLoaded('cstUpdates') ? $lead->cstUpdates->where('update_type', 'weekly_update')->count() : 0,
            'review_only_count'         => $lead->relationLoaded('cstUpdates') ? $lead->cstUpdates->where('update_type', 'review')->count() : 0,
            'escalation_only_count'     => $lead->relationLoaded('cstUpdates') ? $lead->cstUpdates->where('update_type', 'escalation')->count() : 0,
            'cst_updates' => $lead->relationLoaded('cstUpdates')
                ? $lead->cstUpdates->map(fn($u) => [
                    'id'                => $u->id,
                    'update_type'       => $u->update_type,
                    'update_type_label' => $u->update_type_label,
                    'notes'             => $u->notes,
                    'product'           => $u->product?->product
                        ? ['id' => $u->product->product->id, 'name' => $u->product->product->product_name]
                        : null,
                    'user'              => $u->user
                        ? ['id' => $u->user->id, 'name' => $u->user->name]
                        : null,
                    'created_at'        => $u->created_at?->toIso8601String(),
                ])->values()
                : [],

            // ── Google Meetings ───────────────────────────────────────────────
            'meetings_count'         => $lead->relationLoaded('meetings') ? $lead->meetings->count() : 0,
            'meetings'               => $lead->relationLoaded('meetings')
                ? $lead->meetings->map(fn($m) => LeadMeetingApiController::formatMeeting($m))->values()
                : [],
            'google_meet_configured' => app(\App\Services\GoogleMeetService::class)->isConfigured(),
            'google_connected'       => (bool) \App\Models\GoogleIntegration::where('user_id', auth()->id())->exists(),
            'google_email'           => \App\Models\GoogleIntegration::where('user_id', auth()->id())->value('google_email'),
            'can_manage_meetings'    => (bool) (auth()->user()?->can('leads.view') || auth()->user()?->hasAdminLikeRole()),

            // ── Domains & Hosting (Web Parity) ────────────────────────────────
            'domains' => ($lead->relationLoaded('domainRecords') ? $lead->domainRecords : $lead->domainRecords()->with('renewals')->get())->map(function ($d) {
                $exp = $d->expires_at ? \Carbon\Carbon::parse($d->expires_at) : null;
                $isExp = $exp && $exp->isPast();
                $daysLeft = $exp ? (int) now()->diffInDays($exp, false) : null;
                $renewals = $d->relationLoaded('renewals') ? $d->renewals : $d->renewals()->latest()->get();
                $lastRen = $renewals->first();

                return [
                    'id'                  => $d->id,
                    'domain_name'         => $d->domain_name,
                    'registrar'           => $d->registrar,
                    'status'              => strtoupper($d->status ?? 'ACTIVE'),
                    'expires_at'          => $exp?->format('d M, Y'),
                    'is_expired'          => $isExp,
                    'days_left'           => $daysLeft,
                    'auto_renew'          => (bool) $d->auto_renew,
                    'privacy'             => (bool) $d->privacy,
                    'notes'               => $d->notes,
                    'renewals_count'      => $renewals->count(),
                    'last_renewal_amount' => $lastRen ? (float) $lastRen->renewal_amount : 0.0,
                ];
            })->values(),

            'hostings' => ($lead->relationLoaded('hostingRecords') ? $lead->hostingRecords : $lead->hostingRecords()->with('renewals')->get())->map(function ($h) {
                $hExp = $h->renewal_date ? \Carbon\Carbon::parse($h->renewal_date) : null;
                $hIsExp = $hExp && $hExp->isPast();
                $hDaysLeft = $hExp ? (int) now()->diffInDays($hExp, false) : null;

                return [
                    'id'                => $h->id,
                    'hosting_name'      => $h->hosting_name,
                    'provider'          => $h->provider,
                    'plan_type'         => $h->plan_type ?: 'Standard',
                    'ip_address'        => $h->ip_address,
                    'allocated_storage' => $h->allocated_storage,
                    'renewal_date'      => $hExp?->format('d M, Y'),
                    'is_expired'        => $hIsExp,
                    'days_left'         => $hDaysLeft,
                    'renewal_amount'    => (float) $h->renewal_amount,
                    'status'            => strtoupper($h->status ?? 'ACTIVE'),
                    'notes'             => $h->notes,
                ];
            })->values(),

            'domains_hosting_summary' => [
                'domains_count'  => $lead->relationLoaded('domainRecords') ? $lead->domainRecords->count() : $lead->domainRecords()->count(),
                'hostings_count' => $lead->relationLoaded('hostingRecords') ? $lead->hostingRecords->count() : $lead->hostingRecords()->count(),
                'total_count'    => ($lead->relationLoaded('domainRecords') ? $lead->domainRecords->count() : $lead->domainRecords()->count())
                    + ($lead->relationLoaded('hostingRecords') ? $lead->hostingRecords->count() : $lead->hostingRecords()->count()),
            ],

            // ── Partner Ad Budget Eligibility & Branches List (Web Parity) ──
            'can_record_partner_budget' => (function () use ($lead) {
                $currentUser = auth()->user() ?? request()->user();
                if (!$currentUser) return false;
                $userBranchIds = array_filter(array_unique(array_merge(
                    $currentUser->getMyBranchIds(),
                    [$currentUser->branch_id]
                )));
                $hasDefault = \App\Models\Branch::withoutGlobalScope('branch')
                    ->whereIn('id', $userBranchIds)
                    ->where('is_default', true)
                    ->exists();
                if (!$hasDefault && $currentUser->branch) {
                    $bName = strtolower($currentUser->branch->name ?? '');
                    if ($currentUser->branch->is_default || str_contains($bName, 'ho') || str_contains($bName, 'head office') || $bName === 'default branch') {
                        $hasDefault = true;
                    }
                }
                return $hasDefault || $currentUser->isSuperAdmin();
            })(),

            'all_branches' => (function () use ($lead) {
                $userCompanyId = auth()->user()?->company_id ?? $lead->company_id;
                $bq = \App\Models\Branch::withoutGlobalScope('branch')->where('is_active', true);
                if ($userCompanyId) {
                    $bq->where('company_id', $userCompanyId);
                }
                return $bq->orderBy('name')->get()->map(fn($b) => [
                    'id'           => $b->id,
                    'name'         => $b->name,
                    'code'         => $b->code,
                    'display_name' => $b->name . ($b->code ? ' ('.$b->code.')' : ''),
                ])->values();
            })(),
        ]);
    }

    private function formatProductionInitiation($history): ?array
    {
        if (! $history) {
            return null;
        }

        $currentStage = $history->employee_allocation_status
            ?: $history->project_allocation_status
            ?: $history->production_approval_status
            ?: $history->status
            ?: 'initiated';

        $isRejected = in_array(strtolower((string) $history->status), ['rejected', 'reject']);
        $remarks = $history->production_approval_remarks ?: $history->remarks;

        return [
            'id'            => $history->id,
            'status'        => $history->status,
            'current_stage' => $currentStage,
            'is_rejected'   => $isRejected,
            'remarks'       => $remarks,
            'initiated_by'  => $history->initiatedBy
                ? ['id' => $history->initiatedBy->id, 'name' => $history->initiatedBy->name]
                : null,
            'initiated_at'  => $history->created_at?->toIso8601String(),
            'ovp' => [
                'reviewed_by' => $history->reviewedBy
                    ? ['id' => $history->reviewedBy->id, 'name' => $history->reviewedBy->name]
                    : null,
                'reviewed_at' => $history->reviewed_at?->toIso8601String(),
            ],
            'production_approval' => [
                'status'      => $history->production_approval_status,
                'reviewed_by' => $history->productionApprovalReviewedBy
                    ? ['id' => $history->productionApprovalReviewedBy->id, 'name' => $history->productionApprovalReviewedBy->name]
                    : null,
                'reviewed_at' => $history->production_approval_reviewed_at?->toIso8601String(),
            ],
            'team_lead_allocation' => [
                'status'       => $history->project_allocation_status,
                'allocated_by' => $history->projectAllocatedBy
                    ? ['id' => $history->projectAllocatedBy->id, 'name' => $history->projectAllocatedBy->name]
                    : null,
                'allocated_at' => $history->project_allocated_at?->toIso8601String(),
            ],
            'employee_allocation' => [
                'status'       => $history->employee_allocation_status,
                'allocated_by' => $history->employeeAllocatedBy
                    ? ['id' => $history->employeeAllocatedBy->id, 'name' => $history->employeeAllocatedBy->name]
                    : null,
                'allocated_at' => $history->employee_allocated_at?->toIso8601String(),
            ],
            'department' => $history->department
                ? ['id' => $history->department->id, 'name' => $history->department->name]
                : null,
            'team_member_count' => count($history->project_allocated_employee_user_ids ?? []),
            'project_updates' => $history->projectUpdates->map(function ($u) {
                $content = (string) $u->content;

                $typeMetaMap = [
                    'production_update'   => ['label' => 'Production Update', 'title' => 'Execution Progress'],
                    'welcome_call_update' => ['label' => 'Welcome Call Update', 'title' => 'Welcome Call Notes'],
                    'meeting_update'      => ['label' => 'Meeting Update', 'title' => 'Discussion Notes'],
                    'weekly_update'       => ['label' => 'Weekly Update', 'title' => 'Weekly Summary'],
                ];

                $typeMeta = $typeMetaMap[$u->type] ?? [
                    'label' => ucwords(str_replace('_', ' ', (string) $u->type)),
                    'title' => 'Project Update',
                ];

                $isLifecycle = str_contains($content, 'Production Initiation')
                    || str_contains($content, 'OVP Review')
                    || str_contains($content, 'Production Approval')
                    || str_contains($content, 'Team Lead Allocation')
                    || str_contains($content, 'Team Member Allocation')
                    || str_contains($content, 'OVP Executive Allocation')
                    || str_contains($content, 'Allocation');

                $remarks = null;
                $remarksTitle = null;
                if (preg_match('/<span[^>]*>\s*([^<]*(?:Remarks|Reason)[^<]*)\s*<\/span>\s*<div[^>]*>(.*?)<\/div>/is', $content, $m)) {
                    $remarksTitle = trim(strip_tags($m[1]));
                    $remarks = trim(strip_tags($m[2]));
                }

                $badgeText = null;
                if (preg_match('/<span[^>]*style="[^"]*background:[^"]*"[^>]*>\s*([^<]+)\s*<\/span>/is', $content, $m)) {
                    $badgeText = trim(strip_tags($m[1]));
                }

                $actorText = null;
                if (preg_match('/<(?:span|div)[^>]*style="[^"]*font-weight:\s*700[^"]*"[^>]*>\s*((?:Reviewed|Initiated|Allocated)\s+by\s+[^<]+)\s*<\/(?:span|div)>/is', $content, $m)) {
                    $actorText = trim(strip_tags($m[1]));
                }

                $formattedDate = null;
                if (preg_match('/(?:📅|📅\s*)([0-9]{1,2}\s+[A-Za-z]+\s+[0-9]{4},\s+[0-9]{1,2}:[0-9]{2}\s*(?:AM|PM))/iu', $content, $m)) {
                    $formattedDate = trim($m[1]);
                } else {
                    $formattedDate = $u->created_at?->format('d M Y, h:i A');
                }

                // Structured initiation details
                $initiationDetails = null;
                if (str_contains($content, 'Initiation Details')) {
                    $initiationDetails = [];
                    if (preg_match('/<span[^>]*>\s*Product Name\s*<\/span>\s*<span[^>]*>(.*?)<\/span>/is', $content, $m)) {
                        $initiationDetails['product_name'] = trim(strip_tags($m[1]));
                    }
                    if (preg_match('/<span[^>]*>\s*Department\s*<\/span>\s*<span[^>]*>(.*?)<\/span>/is', $content, $m)) {
                        $initiationDetails['department'] = trim(strip_tags($m[1]));
                    }
                    if (preg_match('/<span[^>]*>\s*Working Days\s*<\/span>\s*<span[^>]*>(.*?)<\/span>/is', $content, $m)) {
                        $initiationDetails['working_days'] = trim(strip_tags($m[1]));
                    }
                    if (preg_match('/<span[^>]*>\s*UI Available\s*<\/span>\s*<span[^>]*>(.*?)<\/span>/is', $content, $m)) {
                        $initiationDetails['ui_available'] = trim(strip_tags($m[1]));
                    }
                    if (preg_match('/<span[^>]*>\s*Requirements\s*\/\s*Scope\s*<\/span>\s*<div[^>]*>(.*?)<\/div>/is', $content, $m)) {
                        $initiationDetails['requirements'] = trim(strip_tags($m[1]));
                    }
                    if (preg_match('/Requirements\s*\/\s*Scope.*?<a\s+href="([^"]+)"[^>]*>(.*?)<\/a>/is', $content, $m)) {
                        $initiationDetails['attachment_url'] = $m[1];
                        $name = trim(strip_tags($m[2]));
                        $name = preg_replace('/^[\x{1F4CE}\s]+/u', '', $name);
                        $initiationDetails['attachment_name'] = $name ?: 'View Attachment';
                    }
                }

                // Structured form responses
                $formResponses = [];
                if (preg_match('/<table[^>]*>(.*?)<\/table>/is', $content, $tableMatch)) {
                    if (preg_match_all('/<tr[^>]*>\s*<td[^>]*>(.*?)<\/td>\s*<td[^>]*>(.*?)<\/td>\s*<\/tr>/is', $tableMatch[1], $rows, PREG_SET_ORDER)) {
                        foreach ($rows as $row) {
                            $label = trim(strip_tags($row[1]));
                            $valCell = $row[2];
                            $fileUrl = null;
                            $value = null;
                            if (preg_match('/<a\s+href="([^"]+)"[^>]*>(.*?)<\/a>/is', $valCell, $linkMatch)) {
                                $fileUrl = $linkMatch[1];
                                $fileName = trim(strip_tags($linkMatch[2]));
                                $fileName = preg_replace('/^[\x{1F4CE}\s]+/u', '', $fileName);
                                $value = $fileName ?: 'View Attachment';
                            } else {
                                $value = trim(strip_tags($valCell));
                            }
                            $formResponses[] = [
                                'label'    => $label,
                                'value'    => $value,
                                'file_url' => $fileUrl,
                            ];
                        }
                    }
                }

                return [
                    'id'                 => $u->id,
                    'type'               => $u->type,
                    'type_label'         => $typeMeta['label'],
                    'type_title'         => $typeMeta['title'],
                    'content'            => $u->content,
                    'is_lifecycle'       => $isLifecycle,
                    'badge_text'         => $badgeText,
                    'actor_text'         => $actorText,
                    'formatted_date'     => $formattedDate,
                    'remarks_title'      => $remarksTitle,
                    'remarks'            => $remarks,
                    'initiation_details' => $initiationDetails,
                    'form_responses'     => $formResponses,
                    'created_by'         => $u->createdBy
                        ? ['id' => $u->createdBy->id, 'name' => $u->createdBy->name]
                        : null,
                    'created_at'         => $u->created_at?->toDateTimeString(),
                ];
            })->values(),
        ];
    }

    public function syncCustomFields(Request $request, Lead $lead): JsonResponse
    {
        abort_unless($this->visibility->canAccessLead($lead, $request->user()), 403);

        $this->syncCustomFieldValues($lead, $request->input('custom_fields', []));

        return response()->json([
            'status'  => true,
            'message' => 'Custom fields updated.',
        ]);
    }

    protected function syncCustomFieldValues(Lead $lead, array $submittedValues): void
    {
        $fields = LeadFormField::query()
            ->where('is_active', true)
            ->where('show_on_lead_create', true)
            ->where(function ($query) use ($lead) {
                $query->whereNull('branch_id')
                    ->orWhere('branch_id', $lead->branch_id);
            })
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
        $allowedFieldIds = $fields->pluck('id')->all();

        LeadFieldValue::query()
            ->where('lead_id', $lead->id)
            ->whereNotIn('lead_form_field_id', $allowedFieldIds)
            ->delete();

        foreach ($fields as $field) {
            $normalizedValue = null;

            if ($field->field_type === 'file') {
                $fileInputKey = "custom_fields.{$field->id}";
                if (request()->hasFile($fileInputKey)) {
                    $uploadedFile = request()->file($fileInputKey);
                    $targetDir = public_path('uploads/custom_fields');
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    $extension = $uploadedFile->getClientOriginalExtension();
                    $filename = time() . '_' . uniqid('cf_') . ($extension ? '.' . $extension : '');
                    $uploadedFile->move($targetDir, $filename);
                    $normalizedValue = 'uploads/custom_fields/' . $filename;
                } else {
                    $existingFile = request()->input("existing_custom_files.{$field->id}");
                    $normalizedValue = $existingFile ?: ($submittedValues[$field->id] ?? null);
                }
            } else {
                $submittedValue = $submittedValues[$field->id] ?? null;

                if (is_array($submittedValue)) {
                    $submittedValue = array_values(array_filter($submittedValue, fn($value) => $value !== null && $value !== ''));
                }

                $normalizedValue = is_array($submittedValue)
                    ? json_encode($submittedValue)
                    : ($submittedValue !== null ? trim((string) $submittedValue) : null);
            }

            if ($normalizedValue === null || $normalizedValue === '' || $normalizedValue === '[]') {
                LeadFieldValue::query()
                    ->where('lead_id', $lead->id)
                    ->where('lead_form_field_id', $field->id)
                    ->delete();
                continue;
            }

            LeadFieldValue::updateOrCreate(
                [
                    'lead_id' => $lead->id,
                    'lead_form_field_id' => $field->id,
                ],
                [
                    'value' => $normalizedValue,
                ]
            );
        }
    }

    public function customFields(): JsonResponse
    {
        $fields = LeadFormField::where('is_active', true)
            ->where('show_on_lead_create', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();

        return response()->json(['status' => true, 'data' => $fields]);
    }

    public function leadProductFunction(Request $request)
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate   = now()->endOfMonth()->toDateString();

        $allDates = $request->boolean('all_dates') || $request->input('quick_date') === 'all';

        // Resolve quick_date presets (matching web resolveQuickDate)
        $quickDate = $request->input('quick_date') ?? $request->input('quick_select');
        if ($quickDate === 'all') {
            $allDates = true;
            $dateFrom = null;
            $dateTo   = null;
        } elseif ($quickDate && $quickDate !== 'custom') {
            $dates = match ($quickDate) {
                'today'               => [now()->toDateString(), now()->toDateString()],
                'week', 'this_week'   => [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()],
                'month', 'this_month' => [$defaultFromDate, $defaultToDate],
                'quarter'             => [now()->startOfQuarter()->toDateString(), now()->endOfQuarter()->toDateString()],
                'year', 'this_year'   => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
                default               => null,
            };
            if ($dates) {
                $dateFrom = $dates[0];
                $dateTo   = $dates[1];
            } else {
                $dateFrom = $request->filled('date_from') ? $request->date_from : $defaultFromDate;
                $dateTo   = $request->filled('date_to')   ? $request->date_to   : $defaultToDate;
            }
        } else {
            $hasDateFilter = $request->filled('date_from') || $request->filled('date_to');
            if ($allDates) {
                $dateFrom = null;
                $dateTo   = null;
            } elseif ($hasDateFilter) {
                $dateFrom = $request->input('date_from');
                $dateTo   = $request->input('date_to');
            } else {
                $dateFrom = $defaultFromDate;
                $dateTo   = $defaultToDate;
            }
        }

        $query = LeadProduct::query()
            ->with(['lead.branch', 'lead.assignedTo', 'product', 'leadStatus', 'payments'])
            ->whereHas('lead')
            ->latest('created_at');

        // Company/branch/assignment scoping — web's productsIndex() applies
        // this via $this->visibility->applyLeadRelationVisibility($query);
        $this->visibility->applyLeadRelationVisibility($query, 'lead', $request->user());

        // ── Search (matches web search placeholder: client name, mobile, Lead ID, company, email) ──
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $cleanId = preg_replace('/[^0-9]/', '', $search);

            $query->where(function ($q) use ($search, $cleanId) {
                $q->where('product_name', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($productQuery) use ($search) {
                        $productQuery->where('product_name', 'like', "%{$search}%")
                            ->orWhere('package_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('lead', function ($leadQuery) use ($search, $cleanId) {
                        $leadQuery->where(function ($sq) use ($search, $cleanId) {
                            $sq->where('company_name', 'like', "%{$search}%")
                                ->orWhere('contact_name', 'like', "%{$search}%")
                                ->orWhere('mobile_number', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");

                            if ($cleanId !== '' && is_numeric($cleanId)) {
                                $sq->orWhere('id', (int) $cleanId);
                            }
                        });
                    });
            });
        }

        // ── Filters ─────────────────────────────────────────────
        if ($request->filled('lead_id')) {
            $query->where('lead_id', $request->lead_id);
        }

        if ($request->filled('mobile_number')) {
            $query->whereHas('lead', fn($lq) =>
                $lq->where('mobile_number', 'like', '%' . $request->mobile_number . '%'));
        }

        if ($request->filled('branch_id')) {
            $query->whereHas('lead', fn($lq) =>
                $lq->where('branch_id', $request->branch_id));
        }

        if ($request->filled('assigned_to')) {
            $query->whereHas('lead', fn($lq) =>
                $lq->where('assigned_to', $request->assigned_to));
        }

        // Product Status — mirrors web's productsIndex(): accepts either numeric id or string name,
        // and detects if this is filtering by converted status.
        $isConvertedStatusFilter = false;
        if ($request->filled('product_status')) {
            $statusVal = $request->product_status;
            $convertedStatusIds = LeadProduct::convertedStatusIds();

            if (is_numeric($statusVal)) {
                $statusRecord = LeadStatus::find($statusVal);
                $statusName = $statusRecord ? strtolower(trim($statusRecord->name)) : null;
                $isConvertedStatusFilter = in_array((int) $statusVal, $convertedStatusIds, true)
                    || in_array($statusName, ['converted', 'won'], true)
                    || str_contains($statusName ?? '', 'convert');

                if ($isConvertedStatusFilter) {
                    $query->where(function ($q) use ($convertedStatusIds) {
                        $q->whereRaw('LOWER(product_status) in (?, ?)', ['converted', 'won'])
                          ->orWhereIn('lead_status_id', $convertedStatusIds);
                    });
                } else {
                    $query->where(function ($q) use ($statusVal, $statusName) {
                        $q->where('lead_status_id', (int) $statusVal);
                        if ($statusName) {
                            $q->orWhere('product_status', $statusName);
                        }
                    });
                }
            } else {
                $statusLower = strtolower(trim($statusVal));
                $isConvertedStatusFilter = in_array($statusLower, ['converted', 'won'], true)
                    || str_contains($statusLower, 'convert');

                if ($isConvertedStatusFilter) {
                    $query->where(function ($q) use ($convertedStatusIds) {
                        $q->whereRaw('LOWER(product_status) in (?, ?)', ['converted', 'won'])
                          ->orWhereIn('lead_status_id', $convertedStatusIds);
                    });
                } else {
                    $statusRecord = LeadStatus::where('name', 'like', $statusVal)->first();
                    $statusId = $statusRecord?->id;
                    $query->where(function ($q) use ($statusVal, $statusId) {
                        $q->where('product_status', $statusVal);
                        if ($statusId) {
                            $q->orWhere('lead_status_id', $statusId);
                        }
                    });
                }
            }
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('product_active')) {
            $status = $request->product_active;
            $query->whereHas('product', fn ($q) => $q->where('status', $status));
        }

        // ── Date Filtering (strictly mirrors web productsIndex()) ──
        if (!$allDates && $dateFrom) {
            if ($isConvertedStatusFilter) {
                // Converted status: filter by converted_at (converted date)
                $query->whereDate('converted_at', '>=', $dateFrom);
            } elseif ($request->filled('product_status')) {
                // Specific non-converted status: filter by lead_date / created_at (mirrors web lines 608-613)
                $query->whereHas('lead', function ($lq) use ($dateFrom) {
                    $lq->whereDate('lead_date', '>=', $dateFrom)
                       ->orWhereDate('created_at', '>=', $dateFrom);
                });
            } else {
                // All products (matching pipeline funnel definition: converted in period OR lead in period)
                $convertedStatusIds = LeadStatus::whereRaw('LOWER(name) in (?, ?)', ['converted', 'won'])
                    ->orWhere('name', 'like', '%convert%')
                    ->pluck('id')->toArray();
                $query->where(function ($q) use ($dateFrom, $convertedStatusIds) {
                    $q->where(function ($cq) use ($dateFrom, $convertedStatusIds) {
                        $cq->where(function ($cs) use ($convertedStatusIds) {
                            $cs->whereIn('lead_status_id', $convertedStatusIds)
                               ->orWhereRaw('LOWER(product_status) in (?, ?)', ['converted', 'won']);
                        })->whereDate('converted_at', '>=', $dateFrom);
                    })->orWhere(function ($ncq) use ($dateFrom, $convertedStatusIds) {
                        $ncq->where(function ($ncs) use ($convertedStatusIds) {
                            $ncs->where(function ($wNull) use ($convertedStatusIds) {
                                $wNull->whereNull('lead_status_id')->orWhereNotIn('lead_status_id', $convertedStatusIds);
                            })->where(function ($sub) {
                                $sub->whereNull('product_status')
                                    ->orWhereRaw('LOWER(product_status) not in (?, ?)', ['converted', 'won']);
                            });
                        })->whereHas('lead', fn($lq) => $lq->whereDate('lead_date', '>=', $dateFrom)->orWhereDate('created_at', '>=', $dateFrom));
                    });
                });
            }
        }

        if (!$allDates && $dateTo) {
            if ($isConvertedStatusFilter) {
                $query->whereDate('converted_at', '<=', $dateTo);
            } elseif ($request->filled('product_status')) {
                $query->whereHas('lead', function ($lq) use ($dateTo) {
                    $lq->whereDate('lead_date', '<=', $dateTo)
                       ->orWhereDate('created_at', '<=', $dateTo);
                });
            } else {
                $convertedStatusIds = LeadStatus::whereRaw('LOWER(name) in (?, ?)', ['converted', 'won'])
                    ->orWhere('name', 'like', '%convert%')
                    ->pluck('id')->toArray();
                $query->where(function ($q) use ($dateTo, $convertedStatusIds) {
                    $q->where(function ($cq) use ($dateTo, $convertedStatusIds) {
                        $cq->where(function ($cs) use ($convertedStatusIds) {
                            $cs->whereIn('lead_status_id', $convertedStatusIds)
                               ->orWhereRaw('LOWER(product_status) in (?, ?)', ['converted', 'won']);
                        })->whereDate('converted_at', '<=', $dateTo);
                    })->orWhere(function ($ncq) use ($dateTo, $convertedStatusIds) {
                        $ncq->where(function ($ncs) use ($convertedStatusIds) {
                            $ncs->where(function ($wNull) use ($convertedStatusIds) {
                                $wNull->whereNull('lead_status_id')->orWhereNotIn('lead_status_id', $convertedStatusIds);
                            })->where(function ($sub) {
                                $sub->whereNull('product_status')
                                    ->orWhereRaw('LOWER(product_status) not in (?, ?)', ['converted', 'won']);
                            });
                        })->whereHas('lead', fn($lq) => $lq->whereDate('lead_date', '<=', $dateTo)->orWhereDate('created_at', '<=', $dateTo));
                    });
                });
            }
        }

        // ── Payment-based scope (Home Dashboard Payment Financials cards) ──
        $paymentFilter = $request->filled('payment_filter') ? $request->payment_filter : null;

        if (in_array($paymentFilter, ['converted', 'received', 'pending'], true)) {
            $allRows = (clone $query)->get();
            $convertedStatusIds = LeadProduct::convertedStatusIds();
            $convertedRows = $allRows
                ->filter(fn($lp) => $lp->isConvertedProduct($convertedStatusIds))
                ->values();

            $productIds = $convertedRows->pluck('id');
            $paidByProduct = LeadProductPayment::whereIn('lead_product_id', $productIds)
                ->select('lead_product_id', DB::raw('SUM(amount + COALESCE(tds_amount, 0)) as total'))
                ->groupBy('lead_product_id')
                ->pluck('total', 'lead_product_id');
            $receivedFor = fn($lp) => (float) ($paidByProduct[$lp->id] ?? $lp->amount_paid);
            $pendingFor  = fn($lp) => max(0, (float) $lp->total_price - $receivedFor($lp));

            $convertedValue = (float) $convertedRows->sum('total_price');
            $receivedTotal  = (float) $convertedRows->sum($receivedFor);
            $pendingTotal   = max(0, $convertedValue - $receivedTotal);
            $stats = [
                'total_products' => $convertedRows->count(),
                'total_value'    => $convertedValue,
                'received'       => $receivedTotal,
                'pending'        => $pendingTotal,
            ];

            if ($paymentFilter === 'received') {
                $rows = $convertedRows->filter(fn($lp) => $receivedFor($lp) > 0)->values();
            } elseif ($paymentFilter === 'pending') {
                $rows = $convertedRows->filter(fn($lp) => $pendingFor($lp) > 0)->values();
            } else {
                $rows = $convertedRows;
            }

            $page    = max(1, (int) $request->input('page', 1));
            $perPage = 15;
            $leadProducts = new \Illuminate\Pagination\LengthAwarePaginator(
                $rows->forPage($page, $perPage)->values(),
                $rows->count(),
                $perPage,
                $page,
                ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
            );
        } else {
            // ── Stats (matches web productsIndex() exactly) ──────────────
            $statsBase = (clone $query)->with('payments');
            $statsRows = $statsBase->get();
            $totalValue = (float) $statsRows->sum('total_price');
            $received    = (float) $statsRows->sum(fn($lp) => $lp->amount_paid);
            $stats = [
                'total_products' => $statsRows->count(),
                'total_value'    => $totalValue,
                'received'       => $received,
                'pending'        => max(0, $totalValue - $received),
            ];

            // ── Paginate ─────────────────────────────────────────────
            $leadProducts = $query->paginate(15)->withQueryString();
        }

        // Transform paginated items to enrich with computed amounts, status config, and dates
        $leadProducts->through(function ($lp) {
            return [
                'id'                       => $lp->id,
                'company_id'               => $lp->company_id,
                'lead_id'                  => $lp->lead_id,
                'raw_lead_id'              => $lp->lead_id,
                'product_name'             => $lp->product_name,
                'description'              => $lp->description,
                'unit_price'               => $lp->unit_price,
                'quantity'                 => $lp->quantity,
                'qty'                      => $lp->quantity ?? 1,
                'discount_percent'         => $lp->discount_percent,
                'total_price'              => $lp->total_price,
                'amount_paid'              => $lp->amount_paid,
                'amount_pending'           => $lp->amount_pending,
                'payment_status'           => $lp->payment_status,
                'payment_date'             => $lp->payment_date,
                'payment_mode'             => $lp->payment_mode,
                'payment_notes'            => $lp->payment_notes,
                'converted_at'             => $lp->converted_at?->toIso8601String(),
                'converted_date_formatted' => $lp->converted_at?->format('d M Y'),
                'created_at'               => $lp->created_at?->toIso8601String(),
                'updated_at'               => $lp->updated_at?->toIso8601String(),
                'product_status'           => $lp->product_status,
                'lead_status_id'           => $lp->lead_status_id,
                'lead_source_id'           => $lp->lead_source_id,
                'product_id'               => $lp->product_id,
                'deal_name'                => $lp->deal_name,
                'remarks'                  => $lp->remarks,
                'created_by'               => $lp->created_by,
                'status_label'             => $lp->status_label,
                'product_status_key'       => $lp->product_status_key,
                'product_status_config'    => $lp->product_status_config,
                'branch_name'              => $lp->lead?->branch?->name,
                'lead'                     => $lp->lead ? [
                    'id'            => $lp->lead->id,
                    'company_id'    => $lp->lead->company_id,
                    'company_name'  => $lp->lead->company_name,
                    'contact_name'  => $lp->lead->contact_name,
                    'mobile_number' => $lp->lead->mobile_number,
                    'email'         => $lp->lead->email,
                    'branch_id'     => $lp->lead->branch_id,
                    'branch'        => $lp->lead->branch ? [
                        'id'   => $lp->lead->branch->id,
                        'name' => $lp->lead->branch->name,
                        'code' => $lp->lead->branch->code,
                    ] : null,
                    'assigned_to'   => $lp->lead->assignedTo ? [
                        'id'    => $lp->lead->assignedTo->id,
                        'name'  => $lp->lead->assignedTo->name,
                        'email' => $lp->lead->assignedTo->email,
                    ] : null,
                ] : null,
                'product'                  => $lp->product ? [
                    'id'           => $lp->product->id,
                    'package_name' => $lp->product->package_name,
                    'product_name' => $lp->product->product_name,
                    'status'       => $lp->product->status,
                ] : null,
                'lead_status'              => $lp->leadStatus ? [
                    'id'   => $lp->leadStatus->id,
                    'name' => $lp->leadStatus->name,
                ] : null,
            ];
        });

        // ── Filter option lists ──────────────────────────────────
        $branches = Branch::where('is_active', true)
            ->when($request->user()?->company_id, fn($q, $companyId) => $q->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $users = $this->scopeEmployeeQueryToOwnBranch(\App\Models\User::query(), $request->user())
            ->orderBy('name')
            ->get(['id', 'name']);

        $products = Product::orderBy('package_name')
            ->get(['id', 'package_name', 'product_name']);

        // Status filter options
        $companyId = $request->user()?->company_id;
        $statusOptions = LeadStatus::query()
            ->when(
                $companyId,
                fn ($q) => $q->where(fn ($sq) => $sq->where('company_id', $companyId)->orWhereNull('company_id')),
                fn ($q) => $q->whereNull('company_id')
            )
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'lead_products'  => $leadProducts,
            'stats'          => $stats,
            'branches'       => $branches,
            'users'          => $users,
            'status_options' => $statusOptions,
            'products'       => $products,
        ]);
    }

    public function callUpdateFunction(Request $request)
    {
        $allDates = $request->boolean('all_dates') || $request->input('all_dates') === 'true' || $request->input('all_dates') === '1';
        $quickDate = $request->input('quick_date') ?? $request->input('quick_select');

        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate   = now()->endOfMonth()->toDateString();

        if ($quickDate === 'all') {
            $allDates = true;
            $dateFrom = null;
            $dateTo   = null;
        } elseif ($quickDate && $quickDate !== 'custom') {
            $dates = match ($quickDate) {
                'today'               => [now()->toDateString(), now()->toDateString()],
                'yesterday'           => [now()->subDay()->toDateString(), now()->subDay()->toDateString()],
                'week', 'this_week'   => [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()],
                'month', 'this_month' => [$defaultFromDate, $defaultToDate],
                'quarter'             => [now()->startOfQuarter()->toDateString(), now()->endOfQuarter()->toDateString()],
                'year', 'this_year'   => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
                default               => null,
            };
            if ($dates) {
                $dateFrom = $dates[0];
                $dateTo   = $dates[1];
            } else {
                $dateFrom = $request->filled('date_from') ? $request->date_from : $defaultFromDate;
                $dateTo   = $request->filled('date_to')   ? $request->date_to   : $defaultToDate;
            }
        } else {
            $hasDateFilter = $request->filled('date_from') || $request->filled('date_to');
            if ($allDates) {
                $dateFrom = null;
                $dateTo   = null;
            } elseif ($hasDateFilter) {
                $dateFrom = $request->input('date_from');
                $dateTo   = $request->input('date_to');
            } else {
                $dateFrom = $defaultFromDate;
                $dateTo   = $defaultToDate;
            }
        }

        $query = LeadCallUpdate::with([
            'lead:id,company_name,contact_name,mobile_number,email',
            'user:id,name',
            'outCome:id,name',
            'outComeSubCategory:id,name',
        ])->latest('called_at');

        // Company/branch/assignment scoping matching web
        $this->visibility->applyLeadRelationVisibility($query, 'lead', $request->user());

        // ── Search (matches web search logic including numeric cleanId) ───────
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $cleanId = preg_replace('/[^0-9]/', '', $search);

            $query->where(function ($q) use ($search, $cleanId) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('lead', function ($lq) use ($search, $cleanId) {
                        $lq->where('company_name', 'like', "%{$search}%")
                            ->orWhere('contact_name',  'like', "%{$search}%")
                            ->orWhere('mobile_number', 'like', "%{$search}%")
                            ->orWhere('email',         'like', "%{$search}%");
                        if ($cleanId !== '' && is_numeric($cleanId)) {
                            $lq->orWhere('id', (int) $cleanId);
                        }
                    })
                    ->orWhereHas('user', fn($uq) =>
                        $uq->where('name', 'like', "%{$search}%"));
            });
        }

        // ── Filters ─────────────────────────────────────────────
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('branch_id')) {
            $query->whereHas('lead', fn($lq) =>
                $lq->where('branch_id', $request->branch_id));
        }

        if ($request->filled('outcome')) {
            $outcome = $request->outcome;
            if (is_numeric($outcome)) {
                $query->where('outcome', $outcome);
            } else {
                $query->where(function ($q) use ($outcome) {
                    $q->where('outcome', $outcome)
                        ->orWhereHas('outCome', fn($oq) => $oq->where('name', 'like', "%{$outcome}%"));
                });
            }
        }

        if (!$allDates && $dateFrom) {
            $query->whereDate('called_at', '>=', $dateFrom);
        }

        if (!$allDates && $dateTo) {
            $query->whereDate('called_at', '<=', $dateTo);
        }

        // ── Paginate ─────────────────────────────────────────────
        $callUpdates = $query->paginate(15)->withQueryString();

        // Enrich items with raw_lead_id and formatted fields for safe client consumption
        $callUpdates->through(function ($call) {
            $callArray = $call->toArray();
            $callArray['raw_lead_id'] = $call->lead_id;
            $callArray['lead_id_formatted'] = 'LD-' . str_pad($call->lead_id, 4, '0', STR_PAD_LEFT);
            $callArray['called_at_formatted'] = $call->called_at ? $call->called_at->format('d M Y, h:i A') : '';
            return $callArray;
        });

        // ── Filter option lists ──────────────────────────────────
        $branches = Branch::where('is_active', true)
            ->when($request->user()?->company_id, fn($q, $companyId) => $q->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $users = $this->scopeEmployeeQueryToOwnBranch(\App\Models\User::query(), $request->user())
            ->orderBy('name')
            ->get(['id', 'name']);

        $outcomes = \App\Models\OutcomeCategory::orderBy('name')
            ->when($request->user()?->company_id, fn($q, $companyId) => $q->where('company_id', $companyId))
            ->get(['id', 'name']);

        return response()->json([
            'call_updates' => $callUpdates,
            'branches'     => $branches,
            'users'        => $users,
            'outcomes'     => $outcomes,
            'date_from'    => $dateFrom,
            'date_to'      => $dateTo,
            'all_dates'    => $allDates,
        ]);
    }

    public function priceRequestIndex(Request $request)
    {
        if (! $request->user()?->allowsPriceRequests()) {
            return response()->json(['message' => 'Price request feature is disabled for your company.'], 403);
        }

        $query = LeadProductPriceRequest::with([
            'lead',
            'product',
            'requestedBy',
            'approvedBy'
        ])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        $search = $request->query('search', $request->query('lead_id'));
        if (!empty($search)) {
            $term = trim($search);
            $cleanLeadId = preg_replace('/^LD-0*/i', '', $term);

            $query->where(function ($q) use ($term, $cleanLeadId) {
                if (is_numeric($cleanLeadId)) {
                    $q->orWhere('lead_id', (int) $cleanLeadId);
                } elseif (is_numeric($term)) {
                    $q->orWhere('lead_id', (int) $term);
                }

                if (is_numeric($term)) {
                    $q->orWhere('requested_unit_price', $term)
                      ->orWhere('original_unit_price', $term);
                }

                $q->orWhereHas('lead', function ($lq) use ($term) {
                    $lq->where('contact_name', 'like', "%{$term}%")
                      ->orWhere('company_name', 'like', "%{$term}%");
                });

                $q->orWhere('deal_name', 'like', "%{$term}%")
                  ->orWhere('product_name', 'like', "%{$term}%");
            });
        }

        if ($request->filled('requested_by')) $query->where('requested_by', $request->requested_by);
        if ($request->filled('date_from'))    $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))      $query->whereDate('created_at', '<=', $request->date_to);

        $requests   = $query->paginate(15)->withQueryString();
        $requesters = $this->scopeEmployeeQueryToOwnBranch(\App\Models\User::query(), $request->user())
            ->orderBy('name')
            ->get(['id', 'name']);

        $products = Product::orderBy('package_name')
            ->get(['id', 'package_name', 'product_name'])
            ->map(fn ($p) => [
                'id'   => $p->id,
                'name' => $p->package_name ?: ($p->product_name ?: 'Product #' . $p->id),
            ])
            ->values();

        return response()->json([
            'requests'   => $requests,
            'requesters' => $requesters,
            'products'   => $products,
        ]);
    }

    public function priceRequestApprove(Request $request, LeadProductPriceRequest $req)
    {
        if (! $request->user()?->allowsPriceRequests()) {
            return response()->json(['message' => 'Price request feature is disabled for your company.'], 403);
        }

        if ($req->status !== 'pending') {
            return response()->json(['message' => 'Already processed.'], 422);
        }

        DB::transaction(function () use ($request, $req) {
            // Was a bare LeadStatus::first() — no company scope guarantee
            // and no defined ordering (see ScopesLeadStatusAndSourceToCompany).
            $defaultStatus = $this->companyScopedDefaultLeadStatus($request->user());
            $leadProduct = LeadProduct::create([
                'lead_id'          => $req->lead_id,
                'product_id'       => $req->product_id,
                'deal_name'        => $req->deal_name,
                'product_name'     => $req->product_name,
                'description'      => $req->product_description,
                'unit_price'       => $req->requested_unit_price,
                'quantity'         => $req->quantity,
                'discount_percent' => $req->discount_percent,
                'remarks'          => $req->remarks,
                'product_status'   => LeadProduct::statusKey($defaultStatus?->name ?? 'new'),
                'lead_status_id'   => $defaultStatus?->id,
                'created_by'       => $req->requested_by,
            ]);
            $req->update([
                'status'           => 'approved',
                'approved_by'      => $request->user()->id,
                'approved_at'      => now(),
                'lead_product_id'  => $leadProduct->id,
                'rejection_reason' => null,
            ]);
        });

        return response()->json([
            'message'       => 'Price request approved.',
            'price_request' => $req->fresh(['lead', 'product', 'requestedBy', 'approvedBy']),
        ]);
    }

    public function priceRequestReject(Request $request, LeadProductPriceRequest $req)
    {
        if (! $request->user()?->allowsPriceRequests()) {
            return response()->json(['message' => 'Price request feature is disabled for your company.'], 403);
        }
        if ($req->status !== 'pending') {
            return response()->json(['message' => 'Already processed.'], 422);
        }

        $data = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $req->update([
            'status'           => 'rejected',
            'approved_by'      => $request->user()->id,
            'approved_at'      => now(),
            'rejection_reason' => $data['rejection_reason'] ?? null,
        ]);

        return response()->json([
            'message'       => 'Price request rejected.',
            'price_request' => $req->fresh(['lead', 'product', 'requestedBy', 'approvedBy']),
        ]);
    }

    /**
     * GET /api/mobile/leads/today-count
     * Lightweight endpoint returning today's new leads count according to
     * authenticated user's role and visibility permissions.
     */
    public function todayNewLeadsCount(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        // 1. Role authorization check:
        // Sales-related roles, Company Admin, and CBO are authorized for lead notifications.
        // Pure Development, Design, Digital Marketing, HR, Accounts, CST roles must not receive lead notifications.
        $isCompanyAdmin = $user->isCompanyAdmin()
            || $user->isCompanyAdminRole()
            || $user->isSuperAdmin()
            || $user->isSystemAdmin();
        $isCbo = $user->isCbo();
        $hasAdminRole = $user->hasAdminLikeRole();

        $isSalesAuthorized = $user->belongsToSalesDepartment()
            || $user->hasSalesLikeRole()
            || $user->canAccessMobileCrmModule()
            || $user->can('modules_menu.crm')
            || $user->can('leads.view')
            || $user->can('leads.menuview')
            || ($user->hasExecutiveLikeRole() && ! $user->belongsToDevelopmentDepartment() && ! $user->belongsToDesigningDepartment() && ! $user->belongsToDigitalMarketingDepartment());

        if (! $isCompanyAdmin && ! $isCbo && ! $hasAdminRole && ! $isSalesAuthorized) {
            return response()->json([
                'status'  => false,
                'message' => 'User role is not authorized for lead notifications.',
                'data'    => null,
            ], 403);
        }

        // Current calendar date in application timezone (Asia/Kolkata)
        $today = Carbon::now('Asia/Kolkata')->toDateString();

        $query = Lead::query();

        // 1. Role-based visibility scoping:
        // Privileged roles (Company Admin, CBO, Chief Operating Officer, Super Admin)
        // receive company-wide access via DataVisibilityService::isCompanyWideUser.
        // Regular users and restricted roles are scoped to assigned_to / team / branch.
        $this->visibility->applyLeadVisibility($query, $user);

        // 2. Non-company-wide branch isolation:
        // Ensure regular users cannot see leads belonging to branches they are not authorized to access.
        if (! $this->visibility->isCompanyWideUser($user)) {
            $branchIds = $user->getMyBranchIds();
            if (! empty($branchIds)) {
                $query->where(function ($bq) use ($branchIds, $user) {
                    $bq->whereIn('branch_id', $branchIds)
                       ->orWhere('assigned_to', $user->id);
                });
            }
        }

        // 3. Current calendar date filter matching CRM Leads module logic
        // (checks lead_date or created_at for current date so no leads are dropped)
        $query->where(function ($dq) use ($today) {
            $dq->whereDate('lead_date', $today)
               ->orWhereDate('created_at', $today);
        });

        // Fast count query without fetching full records
        $count = $query->count();

        $formattedDate = Carbon::parse($today)->format('d-m-Y');

        return response()->json([
            'status' => true,
            'data'   => [
                'date'           => $today,
                'formatted_date' => $formattedDate,
                'count'          => (int) $count,
                'role_scope'     => $this->visibility->isCompanyWideUser($user) ? 'company' : 'user',
                'notification'   => [
                    'title'   => "Today's New Leads",
                    'message' => "{$formattedDate} – You have {$count} new leads today.",
                ],
            ],
        ]);
    }
}
