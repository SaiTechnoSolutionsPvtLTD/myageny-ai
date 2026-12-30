<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Http\Resources\LeadSourceCollection;
use App\Http\Resources\LeadStatusCollection;
use App\Models\Branch;
use App\Models\Lead;
use App\Models\LeadCstUpdate;
use App\Models\LeadFieldValue;
use App\Models\LeadFormField;
use App\Models\LeadProduct;
use App\Models\LeadProductPriceRequest;
use App\Models\LeadSource;
use App\Models\LeadStatus;
use App\Models\OutcomeCategory;
use App\Models\Product;
use App\Models\User;
use App\Services\DataVisibilityService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    public function __construct(private readonly DataVisibilityService $visibility) {}

    /**
     * List all leads with full filter support.
     */
    public function index(Request $request)
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate = now()->endOfMonth()->toDateString();

        $this->resolveQuickDate($request, $defaultFromDate, $defaultToDate);

        $query = Lead::with(['branch', 'assignedTo', 'createdBy', 'preSaleExecutive', 'products.leadStatus'])
            ->latest('lead_date');

        $this->visibility->applyLeadVisibility($query);

        // ── Filters ──────────────────────────────────────────────
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('company_name',  'like', "%{$s}%")
                  ->orWhere('contact_name','like', "%{$s}%")
                  ->orWhere('mobile_number','like',"%{$s}%")
                  ->orWhere('email',        'like', "%{$s}%")
                  ->orWhere('product_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->filled('mobile_number')) {
            $query->where('mobile_number', 'like', '%' . $request->mobile_number . '%');
        }

        if ($request->filled('lead_source')) {
            $sourceInput = $request->lead_source;

            $sourceObj = is_numeric($sourceInput)
                ? LeadSource::withoutGlobalScope('company')->find($sourceInput)
                : LeadSource::withoutGlobalScope('company')->where('name', $sourceInput)->orWhere('id', $sourceInput)->first();

            $sourceName = $sourceObj ? $sourceObj->name : $sourceInput;
            $sameNameIds = LeadSource::withoutGlobalScope('company')->whereRaw('LOWER(name) = ?', [strtolower(trim($sourceName))])->pluck('id')->toArray();
            if (empty($sameNameIds) && is_numeric($sourceInput)) {
                $sameNameIds = [(int) $sourceInput];
            }

            $query->where(function ($q) use ($sameNameIds, $sourceName, $sourceInput) {
                if (!empty($sameNameIds)) {
                    $q->whereIn('lead_source_id', $sameNameIds);
                }
                $q->orWhere('lead_source', 'like', "%{$sourceName}%")
                  ->orWhere('lead_source', 'like', "%{$sourceInput}%");
            });
        }


        $isConvertedLeadFilter = false;
        if ($request->filled('lead_status')) {
            $statusInput = $request->lead_status;

            $statusObj = null;
            if (is_numeric($statusInput)) {
                $statusObj = LeadStatus::find($statusInput);
            } else {
                $statusObj = LeadStatus::where('name', $statusInput)
                    ->orWhere('id', $statusInput)
                    ->first();
            }

            $statusName = $statusObj ? strtolower(trim($statusObj->name)) : strtolower(trim((string) $statusInput));
            $isConvertedLeadFilter = in_array($statusName, ['converted', 'won']) || str_contains($statusName, 'convert');

            if ($isConvertedLeadFilter) {
                $convertedStatusIds = LeadStatus::whereRaw('LOWER(name) in (?, ?)', ['converted', 'won'])
                    ->orWhere('name', 'like', '%convert%')
                    ->pluck('id')->toArray();
                $query->where(function ($q) use ($convertedStatusIds) {
                    $q->whereIn('lead_status_id', $convertedStatusIds)
                      ->orWhereIn('lead_status', ['won', 'converted'])
                      ->orWhereHas('products', function ($pq) use ($convertedStatusIds) {
                          $pq->whereRaw('LOWER(product_status) in (?, ?)', ['converted', 'won'])
                             ->orWhereIn('lead_status_id', $convertedStatusIds);
                      });
                });
            } elseif ($statusObj) {
                $statusId = $statusObj->id;
                $query->where(function ($q) use ($statusId) {
                    $q->where('lead_status_id', $statusId)
                      ->orWhereHas('products', function ($pq) use ($statusId) {
                          $pq->where('lead_status_id', $statusId);
                      });
                });
            } else {
                $query->where(function ($q) use ($statusInput) {
                    $q->whereHas('leadStatus', function ($lsq) use ($statusInput) {
                        $lsq->where('name', 'like', "%{$statusInput}%");
                    })
                    ->orWhereHas('products', function ($pq) use ($statusInput) {
                        $pq->where('product_status', 'like', "%{$statusInput}%");
                    });
                });
            }
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('assigned_to')) {
            if ($request->assigned_to === 'unassigned') {
                $query->whereNull('assigned_to');
            } else {
                $query->where('assigned_to', $request->assigned_to);
            }
        }

        if ($request->filled('pre_sale_executive_id')) {
            $query->where('pre_sale_executive_id', $request->pre_sale_executive_id);
        }

        if ($request->filled('product_name')) {
            $query->where('product_name', 'like', '%' . $request->product_name . '%');
        }

        if ($request->boolean('untouched') || $request->input('is_untouched') === '1' || $request->input('untouched') === '1') {
            $query->whereDoesntHave('callUpdates');
        }

        if ($request->filled('date_from')) {
            $dateFrom = $request->date_from;
            if ($isConvertedLeadFilter) {
                $query->where(function ($dq) use ($dateFrom) {
                    $dq->whereDate('lead_date', '>=', $dateFrom)
                       ->orWhereDate('created_at', '>=', $dateFrom)
                       ->orWhereHas('products', fn($pq) => $pq->whereDate('converted_at', '>=', $dateFrom));
                });
            } else {
                $query->where(function ($dq) use ($dateFrom) {
                    $dq->whereDate('lead_date', '>=', $dateFrom)
                       ->orWhereDate('created_at', '>=', $dateFrom);
                });
            }
        }

        if ($request->filled('date_to')) {
            $dateTo = $request->date_to;
            if ($isConvertedLeadFilter) {
                $query->where(function ($dq) use ($dateTo) {
                    $dq->whereDate('lead_date', '<=', $dateTo)
                       ->orWhereDate('created_at', '<=', $dateTo)
                       ->orWhereHas('products', fn($pq) => $pq->whereDate('converted_at', '<=', $dateTo));
                });
            } else {
                $query->where(function ($dq) use ($dateTo) {
                    $dq->whereDate('lead_date', '<=', $dateTo)
                       ->orWhereDate('created_at', '<=', $dateTo);
                });
            }
        }


        $activeLeadIds = (clone $query)->pluck('leads.id');
        $lpProducts    = LeadProduct::whereIn('lead_id', $activeLeadIds)->get();

        $leads    = $query->paginate(15)->withQueryString();
        $branches = $this->visibility->visibleBranches($request->user());
        $users    = $this->visibility->visibleAssignableUsers($request->user())
            ->reject(fn ($u) => $u->hasPreSalesLikeRole())
            ->values();
        
        $preSaleExecutives = User::query()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereHas('roles', fn ($rq) => $rq->where('name', 'like', '%pre_sale%')->orWhere('display_name', 'like', '%pre%sale%'))
                  ->orWhereIn('id', Lead::query()->whereNotNull('pre_sale_executive_id')->distinct()->pluck('pre_sale_executive_id'));
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $productQuery = Lead::select('product_name')->whereNotNull('product_name')->distinct();
        $this->visibility->applyLeadVisibility($productQuery);
        $products = $productQuery->pluck('product_name');

        $sourceOptions = LeadSource::orderBy('name')->get(['id', 'name']);
        $statusOptions = LeadStatus::orderBy('name')->get(['id', 'name']);

        // Untouched leads count (filtered user-wise and by active filters)
        $untouchedCountQuery = Lead::query();
        $this->visibility->applyLeadVisibility($untouchedCountQuery);
        $untouchedCountQuery
            ->when($request->filled('assigned_to'), fn($q) => $q->where('assigned_to', $request->assigned_to))
            ->when($request->filled('branch_id'), fn($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->filled('pre_sale_executive_id'), fn($q) => $q->where('pre_sale_executive_id', $request->pre_sale_executive_id))
            ->when($request->filled('lead_source'), function($q) use ($request) {
                $sourceInput = $request->lead_source;
                $sourceObj = is_numeric($sourceInput)
                    ? LeadSource::withoutGlobalScope('company')->find($sourceInput)
                    : LeadSource::withoutGlobalScope('company')->where('name', $sourceInput)->orWhere('id', $sourceInput)->first();
                $sourceName = $sourceObj ? $sourceObj->name : $sourceInput;
                $sameNameIds = LeadSource::withoutGlobalScope('company')->whereRaw('LOWER(name) = ?', [strtolower(trim($sourceName))])->pluck('id')->toArray();
                if (empty($sameNameIds) && is_numeric($sourceInput)) {
                    $sameNameIds = [(int) $sourceInput];
                }
                $q->where(function ($sq) use ($sameNameIds, $sourceName, $sourceInput) {
                    if (!empty($sameNameIds)) {
                        $sq->whereIn('lead_source_id', $sameNameIds);
                    }
                    $sq->orWhere('lead_source', 'like', "%{$sourceName}%")
                       ->orWhere('lead_source', 'like', "%{$sourceInput}%");
                });
            })

            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($sq) use ($s) {
                    $sq->where('company_name',  'like', "%{$s}%")
                      ->orWhere('contact_name','like', "%{$s}%")
                      ->orWhere('mobile_number','like',"%{$s}%")
                      ->orWhere('email',        'like', "%{$s}%")
                      ->orWhere('product_name', 'like', "%{$s}%");
                });
            })
            ->when($request->filled('date_from'), fn($q) => $q->where(function($dq) use ($request) {
                $dq->whereDate('lead_date', '>=', $request->date_from)->orWhereDate('created_at', '>=', $request->date_from);
            }))
            ->when($request->filled('date_to'), fn($q) => $q->where(function($dq) use ($request) {
                $dq->whereDate('lead_date', '<=', $request->date_to)->orWhereDate('created_at', '<=', $request->date_to);
            }));

        $untouchedCount = $untouchedCountQuery->whereDoesntHave('callUpdates')->count();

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

        $convertedProducts = $lpProducts->filter($isConvertedProduct);
        $nonConvertedProducts = $lpProducts->reject($isConvertedProduct);

        $convertedProductsCount = $convertedProducts->count();
        $upcomingAmount = (float) $nonConvertedProducts->sum('total_price');
        $convertedValue = (float) $convertedProducts->sum('total_price');
        $totalProductsCount = $lpProducts->count();
        $totalPipeline = (float) $lpProducts->sum('total_price');
        $wonLeadsCount = (clone $query)->converted()->count();

        // Stats for top cards
        $stats = [
            'total'              => $activeLeadIds->count(),
            'active_customers'   => $wonLeadsCount,
            'total_products'     => $totalProductsCount,
            'converted_products' => $convertedProductsCount,
            'upcoming_amount'    => $upcomingAmount,
            'converted_value'    => $convertedValue,
            'pipeline'           => $totalPipeline,
            'new'                => $untouchedCount,
        ];

        $filterPanelOpen = !$request->has('reset') && (
            $request->filled('search')
            || $request->filled('branch_id')
            || $request->filled('mobile_number')
            || $request->filled('lead_source')
            || $request->filled('lead_status')
            || $request->filled('priority')
            || $request->filled('assigned_to')
            || $request->filled('pre_sale_executive_id')
            || $request->filled('product_name')
            || ($request->has('date_from') && $request->input('date_from') !== $defaultFromDate)
            || ($request->has('date_to') && $request->input('date_to') !== $defaultToDate)
        );

        return view('pages.leads.index', compact('leads', 'branches', 'users', 'preSaleExecutives', 'products', 'stats', 'defaultFromDate', 'defaultToDate', 'filterPanelOpen', 'sourceOptions', 'statusOptions'));
    }

    /**
     * Dedicated page for Untouched Leads (overall, without date limits by default).
     */
    public function untouchedIndex(Request $request)
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate   = now()->endOfMonth()->toDateString();

        if ($request->has('reset')) {
            $request->merge([
                'date_from'  => null,
                'date_to'    => null,
                'quick_date' => 'all',
            ]);
        } else {
            $quickDate = $request->input('quick_date') ?? $request->input('quick_select');
            if ($quickDate && $quickDate !== 'all' && $quickDate !== 'custom') {
                $dates = match ($quickDate) {
                    'today'               => [now()->toDateString(), now()->toDateString()],
                    'week', 'this_week'   => [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()],
                    'month', 'this_month' => [$defaultFromDate, $defaultToDate],
                    'quarter'             => [now()->startOfQuarter()->toDateString(), now()->endOfQuarter()->toDateString()],
                    'year', 'this_year'   => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
                    default               => null,
                };
                if ($dates) {
                    $request->merge([
                        'date_from'  => $dates[0],
                        'date_to'    => $dates[1],
                        'quick_date' => $quickDate,
                    ]);
                }
            } elseif ($quickDate === 'all') {
                $request->merge([
                    'date_from'  => null,
                    'date_to'    => null,
                    'quick_date' => 'all',
                ]);
            } elseif ($request->filled('date_from') || $request->filled('date_to')) {
                $parsedFrom = $this->parseDateInput($request->input('date_from'));
                $parsedTo   = $this->parseDateInput($request->input('date_to'));
                $request->merge([
                    'date_from'  => $parsedFrom,
                    'date_to'    => $parsedTo,
                    'quick_date' => 'custom',
                ]);
            }
        }

        $allowedTabs = ['no_updates', '15_days', '30_days', '45_days', '60_days', 'lost'];
        $tab = $request->input('tab', 'no_updates');
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'no_updates';
        }

        $baseQuery = Lead::with(['branch', 'assignedTo', 'createdBy', 'preSaleExecutive', 'products.leadStatus'])
            ->latest('lead_date');

        $this->visibility->applyLeadVisibility($baseQuery);

        if ($request->filled('search')) {
            $s = $request->search;
            $baseQuery->where(function ($q) use ($s) {
                $q->where('company_name',  'like', "%{$s}%")
                  ->orWhere('contact_name','like', "%{$s}%")
                  ->orWhere('mobile_number','like',"%{$s}%")
                  ->orWhere('email',        'like', "%{$s}%")
                  ->orWhere('product_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('branch_id')) {
            $baseQuery->where('branch_id', $request->branch_id);
        }

        if ($request->filled('mobile_number')) {
            $baseQuery->where('mobile_number', 'like', '%' . $request->mobile_number . '%');
        }

        if ($request->filled('lead_source')) {
            $sourceInput = $request->lead_source;
            $sourceObj = is_numeric($sourceInput)
                ? LeadSource::find($sourceInput)
                : LeadSource::where('name', $sourceInput)->orWhere('id', $sourceInput)->first();

            if ($sourceObj) {
                $baseQuery->where('lead_source_id', $sourceObj->id);
            } else {
                $baseQuery->where(function ($q) use ($sourceInput) {
                    $q->whereHas('leadSource', fn ($lsq) => $lsq->where('name', 'like', "%{$sourceInput}%"))
                      ->orWhere('lead_source', 'like', "%{$sourceInput}%");
                });
            }
        }

        if ($request->filled('assigned_to')) {
            $baseQuery->where('assigned_to', $request->assigned_to);
        }

        if ($request->filled('pre_sale_executive_id')) {
            $baseQuery->where('pre_sale_executive_id', $request->pre_sale_executive_id);
        }

        if ($request->filled('date_from')) {
            $baseQuery->whereDate('lead_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $baseQuery->whereDate('lead_date', '<=', $request->date_to);
        }

        $tabCounts = [];
        foreach ($allowedTabs as $tabKey) {
            $tabCounts[$tabKey] = $this->applyUntouchedTabFilter(clone $baseQuery, $tabKey)->count();
        }

        $query = $this->applyUntouchedTabFilter(clone $baseQuery, $tab);
        $leads = $query->paginate(15)->withQueryString();
        $branches = $this->visibility->visibleBranches($request->user());
        $users    = $this->visibility->visibleAssignableUsers($request->user())
            ->reject(fn ($u) => $u->hasPreSalesLikeRole())
            ->values();

        $preSaleExecutives = User::query()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereHas('roles', fn ($rq) => $rq->where('name', 'like', '%pre_sale%')->orWhere('display_name', 'like', '%pre%sale%'))
                  ->orWhereIn('id', Lead::query()->whereNotNull('pre_sale_executive_id')->distinct()->pluck('pre_sale_executive_id'));
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $productQuery = Lead::select('product_name')->whereNotNull('product_name')->distinct();
        $this->visibility->applyLeadVisibility($productQuery);
        $products = $productQuery->pluck('product_name');

        $sourceOptions = LeadSource::orderBy('name')->get(['id', 'name']);
        $statusOptions = LeadStatus::orderBy('name')->get(['id', 'name']);

        $filterPanelOpen = !$request->has('reset') && (
            $request->filled('search')
            || $request->filled('branch_id')
            || $request->filled('mobile_number')
            || $request->filled('lead_source')
            || $request->filled('assigned_to')
            || $request->filled('pre_sale_executive_id')
            || ($request->filled('quick_date') && $request->input('quick_date') !== 'all')
            || $request->filled('date_from')
            || $request->filled('date_to')
        );

        return view('pages.leads.untouched', compact(
            'leads',
            'branches',
            'users',
            'preSaleExecutives',
            'products',
            'tab',
            'tabCounts',
            'defaultFromDate',
            'defaultToDate',
            'filterPanelOpen',
            'sourceOptions',
            'statusOptions'
        ));
    }

    /**
     * Apply the selected untouched-leads tab filter to a Lead query.
     */
    private function applyUntouchedTabFilter($query, string $tab)
    {
        if ($tab === 'no_updates') {
            return $query->whereDoesntHave('callUpdates');
        }

        if ($tab === 'lost') {
            return $query->lost();
        }

        $daysMap = [
            '15_days' => 15,
            '30_days' => 30,
            '45_days' => 45,
            '60_days' => 60,
        ];

        $days = $daysMap[$tab] ?? 15;
        $cutoff = now()->subDays($days);

        return $query
            ->whereHas('callUpdates')
            ->whereDoesntHave('callUpdates', function ($q) use ($cutoff) {
                $q->whereRaw('COALESCE(called_at, created_at) >= ?', [$cutoff]);
            });
    }

    /**
     * Duplicate Leads View (Self and Others navtabs).
     */
    public function duplicatesIndex(Request $request)
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();
        $companyId = $user->company_id;

        // Target User: by default the logged-in user
        $targetUserId = (int) ($request->filled('assigned_to') && $isAdminLike ? $request->input('assigned_to') : $user->id);
        $targetUser = $targetUserId === $user->id ? $user : (User::find($targetUserId) ?? $user);

        // Tab selection: 'self' or 'others'
        $tab = strtolower(trim((string) $request->query('tab', 'self')));
        if (!in_array($tab, ['self', 'others'], true)) {
            $tab = 'self';
        }

        // Quick date & date range handling
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate   = now()->endOfMonth()->toDateString();
        $this->resolveQuickDate($request, $defaultFromDate, $defaultToDate);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $search = trim((string) $request->input('search', ''));
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $statusId = $request->filled('lead_status_id') ? (int) $request->input('lead_status_id') : null;

        // Clean phone expression in MySQL (last 10 digits)
        $cleanPhoneExpr = "RIGHT(REGEXP_REPLACE(mobile_number, '[^0-9]', ''), 10)";

        // Common filter conditions for leads
        $applyFilters = function ($q) use ($dateFrom, $dateTo, $search, $branchId, $statusId) {
            if (!empty($dateFrom)) {
                $q->whereDate('lead_date', '>=', $dateFrom);
            }
            if (!empty($dateTo)) {
                $q->whereDate('lead_date', '<=', $dateTo);
            }
            if (!empty($branchId)) {
                $q->where('branch_id', $branchId);
            }
            if (!empty($statusId)) {
                $q->where('lead_status_id', $statusId);
            }
            if (!empty($search)) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('company_name', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('mobile_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            }
        };

        // 1. Calculate Tab Counts (Self and Others)
        // Self duplicate phone groups:
        $selfQuery = DB::table('leads')
            ->selectRaw("{$cleanPhoneExpr} as norm_phone, COUNT(*) as c")
            ->whereNotNull('mobile_number')
            ->where('mobile_number', '!=', '')
            ->whereNull('deleted_at')
            ->where('assigned_to', $targetUserId)
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->tap($applyFilters)
            ->groupByRaw($cleanPhoneExpr)
            ->havingRaw("LENGTH(norm_phone) >= 7 AND norm_phone NOT IN ('0000000000', '0000000') AND c > 1");

        $selfCount = $selfQuery->get()->count();

        // Others duplicate phone groups:
        $othersQuery = DB::table('leads')
            ->selectRaw("
                {$cleanPhoneExpr} as norm_phone,
                COUNT(CASE WHEN assigned_to = {$targetUserId} THEN 1 END) as self_c,
                COUNT(CASE WHEN (assigned_to != {$targetUserId} OR assigned_to IS NULL) THEN 1 END) as other_c,
                COUNT(*) as c
            ")
            ->whereNotNull('mobile_number')
            ->where('mobile_number', '!=', '')
            ->whereNull('deleted_at')
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->tap($applyFilters)
            ->groupByRaw($cleanPhoneExpr)
            ->havingRaw("LENGTH(norm_phone) >= 7 AND norm_phone NOT IN ('0000000000', '0000000') AND self_c > 0 AND other_c > 0");

        $othersCount = $othersQuery->get()->count();

        // 2. Paginate Active Tab
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 10;

        if ($tab === 'self') {
            $totalGroups = $selfCount;
            $activePhoneQuery = (clone $selfQuery)->orderByDesc('c');
        } else {
            $totalGroups = $othersCount;
            $activePhoneQuery = (clone $othersQuery)->orderByDesc('c');
        }

        $pagedPhones = $activePhoneQuery
            ->forPage($page, $perPage)
            ->get();

        $phoneList = $pagedPhones->pluck('norm_phone')->all();

        // 3. Fetch all leads for these paged phones
        if (!empty($phoneList)) {
            $leadQuery = Lead::query()
                ->with(['branch', 'assignedTo.roles', 'createdBy', 'preSaleExecutive', 'leadStatus', 'leadSource'])
                ->whereNotNull('mobile_number')
                ->whereNull('deleted_at')
                ->when($companyId, fn($q) => $q->where('company_id', $companyId))
                ->whereIn(DB::raw($cleanPhoneExpr), $phoneList);

            if ($tab === 'self') {
                $leadQuery->where('assigned_to', $targetUserId);
            }

            $leads = $leadQuery->latest('id')->get();

            // Group by norm_phone
            $leadsByPhone = $leads->groupBy(function ($l) {
                $digits = preg_replace('/[^0-9]/', '', (string) $l->mobile_number);
                return strlen($digits) >= 10 ? substr($digits, -10) : $digits;
            });
        } else {
            $leadsByPhone = collect();
        }

        // Build paginator for the phone groups
        $paginatedGroups = new \Illuminate\Pagination\LengthAwarePaginator(
            $pagedPhones,
            $totalGroups,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $branches = $this->visibility->visibleBranches($request->user());
        $users    = $this->visibility->visibleAssignableUsers($request->user())
            ->reject(fn ($u) => $u->hasPreSalesLikeRole())
            ->values();

        $statusOptions = LeadStatus::orderBy('name')->get(['id', 'name']);

        $filterPanelOpen = !$request->has('reset') && (
            $request->filled('search')
            || $request->filled('branch_id')
            || $request->filled('lead_status_id')
            || $request->filled('assigned_to')
            || ($request->filled('quick_date') && $request->input('quick_date') !== 'all')
            || $request->filled('date_from')
            || $request->filled('date_to')
        );

        return view('pages.leads.duplicates', [
            'tab' => $tab,
            'selfCount' => $selfCount,
            'othersCount' => $othersCount,
            'paginatedGroups' => $paginatedGroups,
            'leadsByPhone' => $leadsByPhone,
            'targetUser' => $targetUser,
            'targetUserId' => $targetUserId,
            'branches' => $branches,
            'users' => $users,
            'statusOptions' => $statusOptions,
            'filterPanelOpen' => $filterPanelOpen,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'branch_id' => $branchId,
                'lead_status_id' => $statusId,
                'assigned_to' => $request->input('assigned_to'),
                'quick_date' => $request->input('quick_date'),
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    /**
     * List lead products with lead/customer/payment filter support.
     */
    public function productsIndex(Request $request)
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate = now()->endOfMonth()->toDateString();

        $this->resolveQuickDate($request, $defaultFromDate, $defaultToDate);

        $query = LeadProduct::query()
            ->with(['lead.branch', 'lead.assignedTo', 'product', 'leadStatus', 'payments'])
            ->whereHas('lead')
            ->latest('created_at');

        $this->visibility->applyLeadRelationVisibility($query);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);

            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($productQuery) use ($search) {
                        $productQuery->where('product_name', 'like', "%{$search}%")
                            ->orWhere('package_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('lead', function ($leadQuery) use ($search) {
                        $leadQuery->where('company_name', 'like', "%{$search}%")
                            ->orWhere('contact_name', 'like', "%{$search}%")
                            ->orWhere('mobile_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('branch_id')) {
            $branchId = $request->branch_id;
            $query->whereHas('lead', fn ($leadQuery) => $leadQuery->where('branch_id', $branchId));
        }

        if ($request->filled('assigned_to')) {
            $assignedTo = $request->assigned_to;
            $query->whereHas('lead', fn ($leadQuery) => $leadQuery->where('assigned_to', $assignedTo));
        }

        if ($request->filled('company_id')) {
            $companyIdFilter = $request->company_id;
            $query->whereHas('lead', fn ($leadQuery) => $leadQuery->where('company_id', $companyIdFilter));
        }

        $isConvertedStatusFilter = false;
        $isHotStatusFilter = false;
        if ($request->filled('product_status')) {
            $statusVal = $request->product_status;
            if (is_numeric($statusVal)) {
                $statusRecord = LeadStatus::find($statusVal);
                $statusName = $statusRecord ? strtolower(trim($statusRecord->name)) : null;
                $isConvertedStatusFilter = in_array($statusName, ['converted', 'won']) || str_contains($statusName ?? '', 'convert');
                $isHotStatusFilter = $statusName && ($statusName === 'hot' || str_contains($statusName, 'hot'));
                $sameNameIds = $statusName ? LeadStatus::whereRaw('LOWER(name) = ?', [$statusName])->pluck('id')->toArray() : [(int) $statusVal];
                $query->where(function ($q) use ($sameNameIds, $statusName) {
                    $q->whereIn('lead_status_id', $sameNameIds);
                    if ($statusName) {
                        $q->orWhere('product_status', $statusName);
                    }
                });
            } else {
                $statusValLower = strtolower(trim((string) $statusVal));
                $isConvertedStatusFilter = in_array($statusValLower, ['converted', 'won']) || str_contains($statusValLower, 'convert');
                $isHotStatusFilter = $statusValLower === 'hot' || str_contains($statusValLower, 'hot');
                $sameNameIds = LeadStatus::whereRaw('LOWER(name) = ?', [$statusValLower])->pluck('id')->toArray();
                $query->where(function ($q) use ($sameNameIds, $statusValLower) {
                    if (!empty($sameNameIds)) {
                        $q->whereIn('lead_status_id', $sameNameIds);
                    }
                    $q->orWhere('product_status', $statusValLower);
                });
            }
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->boolean('is_renewal') || $request->query('type') === 'renewal') {
            $query->whereHas('product', function ($q) {
                $q->where('count_wise_report', true)->orWhere('is_this_renewal_product', true);
            });
        }

        if ($request->filled('source') || $request->filled('lead_source')) {
            $src = $request->source ?: $request->lead_source;
            $query->whereHas('lead', fn ($leadQuery) => $leadQuery->where('lead_source', $src));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $cleanId = preg_replace('/[^0-9]/', '', $search);

            $query->whereHas('lead', function ($leadQuery) use ($search, $cleanId) {
                $leadQuery->where(function ($q) use ($search, $cleanId) {
                    $q->where('contact_name', 'like', '%' . $search . '%')
                      ->orWhere('company_name', 'like', '%' . $search . '%')
                      ->orWhere('mobile_number', 'like', '%' . $search . '%')
                      ->orWhere('email', 'like', '%' . $search . '%');

                    if ($cleanId !== '' && is_numeric($cleanId)) {
                        $q->orWhere('id', (int) $cleanId);
                    }
                });
            });
        }

        if ($request->filled('mobile_number')) {
            $mobileNumber = $request->mobile_number;
            $query->whereHas('lead', fn ($leadQuery) => $leadQuery->where('mobile_number', 'like', '%' . $mobileNumber . '%'));
        }

        if ($request->filled('lead_id')) {
            $query->where('lead_id', $request->lead_id);
        }

        if ($request->filled('date_from')) {
            $dateFrom = $request->date_from;
            if ($isConvertedStatusFilter) {
                // Converted status: filter by converted_at (converted date)
                $query->whereDate('converted_at', '>=', $dateFrom);
            } elseif ($isHotStatusFilter) {
                // Hot status: filter by closure_date (expected closure date)
                $query->where(function ($hq) use ($dateFrom) {
                    $hq->whereDate('closure_date', '>=', $dateFrom)
                       ->orWhere(function ($sub) use ($dateFrom) {
                           $sub->whereNull('closure_date')
                               ->whereHas('lead', fn($lq) => $lq->whereDate('lead_date', '>=', $dateFrom)->orWhereDate('created_at', '>=', $dateFrom));
                       });
                });
            } elseif ($request->filled('product_status')) {
                // Specific non-converted status: filter by lead_date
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

        if ($request->filled('date_to')) {
            $dateTo = $request->date_to;
            if ($isConvertedStatusFilter) {
                // Converted status: filter by converted_at (converted date)
                $query->whereDate('converted_at', '<=', $dateTo);
            } elseif ($isHotStatusFilter) {
                // Hot status: filter by closure_date (expected closure date)
                $query->where(function ($hq) use ($dateTo) {
                    $hq->whereDate('closure_date', '<=', $dateTo)
                       ->orWhere(function ($sub) use ($dateTo) {
                           $sub->whereNull('closure_date')
                               ->whereHas('lead', fn($lq) => $lq->whereDate('lead_date', '<=', $dateTo)->orWhereDate('created_at', '<=', $dateTo));
                       });
                });
            } elseif ($request->filled('product_status')) {
                // Specific non-converted status: filter by lead_date
                $query->whereHas('lead', function ($lq) use ($dateTo) {
                    $lq->whereDate('lead_date', '<=', $dateTo)
                       ->orWhereDate('created_at', '<=', $dateTo);
                });
            } else {
                // All products (matching pipeline funnel definition: converted in period OR lead in period)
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



        $statsBase = (clone $query)->with('payments');
        $leadProducts = $query->paginate(15)->withQueryString();

        $statsRows = $statsBase->get();

        $totalValue = (float) $statsRows->sum('total_price');
        $received = (float) $statsRows->sum(fn (LeadProduct $leadProduct) => $leadProduct->amount_paid);
        $totalExpected = (float) $statsRows->sum(fn (LeadProduct $leadProduct) => (float) ($leadProduct->expected_value > 0 ? $leadProduct->expected_value : $leadProduct->total_price));

        $stats = [
            'total_products' => $statsRows->count(),
            'total_value' => $totalValue,
            'received' => $received,
            'pending' => max(0, $totalValue - $received),
            'total_expected' => $totalExpected,
        ];

        $branches = $this->visibility->visibleBranches($request->user());
        $users = $this->visibility->visibleAssignableUsers($request->user());
        $productOptions = Product::query()->orderBy('package_name');
        $this->visibility->applyProductVisibility($productOptions);
        $products = $productOptions->get(['id', 'package_name', 'product_name']);
        $statusOptions = LeadStatus::orderBy('name')->get(['id', 'name']);
        $filterPanelOpen = !$request->has('reset') && (
            $request->filled('search')
            || $request->filled('lead_id')
            || $request->filled('mobile_number')
            || $request->filled('product_id')
            || $request->filled('product_status')
            || $request->filled('branch_id')
            || $request->filled('assigned_to')
            || ($request->has('date_from') && $request->input('date_from') !== $defaultFromDate)
            || ($request->has('date_to') && $request->input('date_to') !== $defaultToDate)
        );

        return view('pages.leads.products.index', [
            'leadProducts' => $leadProducts,
            'branches' => $branches,
            'users' => $users,
            'products' => $products,
            'stats' => $stats,
            'defaultFromDate' => $defaultFromDate,
            'defaultToDate' => $defaultToDate,
            'filterPanelOpen' => $filterPanelOpen,
            'statusOptions' => $statusOptions,
            'isHotStatusFilter' => $isHotStatusFilter,
        ]);
    }

    /**
     * Show create form.
     */
    public function create()
    {
        $user = auth()->user();
        $isBranchManagerOrAdmin = $user && ($user->isBranchManager() || $user->isBranchAdmin() || $this->visibility->hasBranchManagerRole($user) || $this->visibility->hasBranchAdminRole($user));

        if ($isBranchManagerOrAdmin) {
            $branchIds = $user->getMyBranchIds();
            $branches = Branch::withoutGlobalScope('branch')
                ->where('is_active', true)
                ->when(!empty($branchIds), fn ($q) => $q->whereIn('id', $branchIds))
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->orderBy('name')
                ->get();
        } else {
            $branches = Branch::where('is_active', true)->orderBy('name')->get();
        }

        $users        = $this->visibility->visibleAssignableUsers();
        $customFields = $this->customFieldsForForm();

        return view('pages.leads.create', compact('branches', 'users', 'customFields'));
    }

    /**
     * Store new lead.
     */
    public function store(StoreLeadRequest $request)
    {
        $assignedUser = User::findOrFail($request->assigned_to);

        if (auth()->user()?->company_id !== null && (int) $assignedUser->company_id !== (int) auth()->user()->company_id) {
            abort(403);
        }

        abort_unless($this->visibility->canAssignTo($assignedUser->id), 403);

        $leadData = array_merge($request->validated(), [
            'company_id' => auth()->user()?->company_id,
        ]);

        if ($assignedUser->belongsToCustomerSupportDepartment() || $assignedUser->hasCustomerSupportLikeRole()) {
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
        $this->syncCustomFieldValues($lead, $request->input('custom_fields', []));

        return redirect()
            ->route('leads.show', $lead)
            ->with('success', "Lead for <strong>{$lead->company_name}</strong> created successfully.");
    }

    /**
     * Show single lead.
     */
    public function show(Lead $lead)
    {
        // abort_unless($this->visibility->canAccessLead($lead), 403);

        $lead->load([
            'branch',
            'assignedTo',
            'preSaleExecutive',
            'createdBy',
            'callUpdates.user',
            'reminders',
            'products.product',
            'products.payments',
            'products.latestProductionInitiation.department',
            'products.latestProductionInitiation.initiatedBy',
            'products.latestProductionInitiation.reviewedBy',
            'products.latestProductionInitiation.productionApprovalReviewedBy',
            'products.latestProductionInitiation.projectAllocatedBy',
            'products.latestProductionInitiation.employeeAllocatedBy',
            'products.latestProductionInitiation.projectUpdates.createdBy',
            'quotations',
            'cstUpdates.user',
            'cstUpdates.product.product',
            'meetings.creator',
            'meetings.updater',
            'domainRecords.renewals',
            'hostingRecords.renewals',
            'customFieldValues.field' => function ($query) {
                $query->where('is_active', true)->orderBy('sort_order')->orderBy('label');
            },
        ]);
        $userCompanyId = auth()->user()?->company_id;
        $outcomes = OutcomeCategory::when($userCompanyId, function ($q) use ($userCompanyId) {
            $q->where(function ($q2) use ($userCompanyId) {
                $q2->where('company_id', $userCompanyId)->orWhereNull('company_id');
            });
        })->get();
        $pendingPriceRequestCount = LeadProductPriceRequest::where('lead_id', $lead->id)
            ->where('status', 'pending')
            ->count();

        $cstUpdatesCount = $lead->cstUpdates->count();
        $cstOnlyCount = $lead->cstUpdates->where('update_type', 'cst_update')->count();
        $weeklyOnlyCount = $lead->cstUpdates->where('update_type', 'weekly_update')->count();
        $reviewOnlyCount = $lead->cstUpdates->where('update_type', 'review')->count();
        $escalationOnlyCount = $lead->cstUpdates->where('update_type', 'escalation')->count();

        $convertedStatusIds = LeadProduct::convertedStatusIds();
        $convertedProducts = $lead->products
            ->filter(fn ($p) => $p->isConvertedProduct($convertedStatusIds))
            ->values();

        $salesExecutives = $this->visibility->visibleAssignableUsers();
        $invoices = $lead->invoices;
        $duplicateLeads = $lead->duplicateLeads();
        $googleIntegration = \App\Models\GoogleIntegration::where('user_id', auth()->id())->first();
        $googleMeetConfigured = app(\App\Services\GoogleMeetService::class)->isConfigured();

        return view('pages.leads.show', compact(
            'lead',
            'outcomes',
            'pendingPriceRequestCount',
            'cstUpdatesCount',
            'cstOnlyCount',
            'weeklyOnlyCount',
            'reviewOnlyCount',
            'escalationOnlyCount',
            'convertedProducts',
            'salesExecutives',
            'invoices',
            'duplicateLeads',
            'googleIntegration',
            'googleMeetConfigured'
        ));
    }

    /**
     * Check if a mobile number is already registered with another lead (AJAX).
     */
    public function checkDuplicateApi(Request $request): JsonResponse
    {
        $mobile = trim((string) $request->input('mobile'));
        $excludeId = $request->input('exclude_id') ? (int) $request->input('exclude_id') : null;
        $companyId = auth()->user()?->company_id;

        $duplicates = Lead::findDuplicatesByMobile($mobile, $excludeId, $companyId);

        if ($duplicates->isEmpty()) {
            return response()->json(['is_duplicate' => false]);
        }

        $formatted = $duplicates->map(function ($d) {
            $user = $d->assignedTo;
            $userMobile = $user?->mobile_number 
                ?: ($user?->employee?->mobile 
                ?: ($user?->employee?->official_mobile ?: 'N/A'));

            return [
                'id'           => $d->id,
                'company_name' => $d->company_name,
                'contact_name' => $d->contact_name,
                'mobile_number'=> $d->mobile_number,
                'assigned_user'=> $user?->name ?? 'Unassigned',
                'user_mobile'  => $userMobile,
                'branch_name'  => $d->branch?->name ?? 'N/A',
                'status'       => $d->leadStatus?->name ?? 'Lead',
                'lead_date'    => $d->lead_date ? $d->lead_date->format('d M Y') : '—',
                'url'          => route('leads.show', $d->id),
            ];
        });

        return response()->json([
            'is_duplicate' => true,
            'count'        => $duplicates->count(),
            'leads'        => $formatted,
            'primary'      => $formatted->first(),
        ]);
    }

    /**
     * Reassign lead to a Sales Executive (for Pre Sales Executive).
     */
    public function reassign(Request $request, Lead $lead): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user?->hasPreSalesLikeRole() || $user?->isSystemAdmin() || $user?->isCompanyAdmin(), 403, 'Only Pre Sales Executives can reassign leads.');

        $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
        ]);

        $assignedUser = User::findOrFail($request->assigned_to);

        $lead->update([
            'assigned_to' => $assignedUser->id,
            'pre_sale_executive_id' => $user->id,
        ]);

        return redirect()->back()->with('success', "Lead for <strong>{$lead->company_name}</strong> successfully reassigned to <strong>{$assignedUser->name}</strong>.");
    }

    public function storeCstUpdate(Request $request, Lead $lead): RedirectResponse
    {
        abort_unless(auth()->user()?->isCustomerSuccessUser(), 403, 'Only Customer Success Team members can add CST updates.');

        $validated = $request->validate([
            'update_type' => ['required', Rule::in(['cst_update', 'weekly_update', 'review', 'escalation'])],
            'lead_product_id' => ['nullable', 'exists:lead_products,id'],
            'notes' => ['required', 'string', 'max:5000'],
        ]);

        $lead->cstUpdates()->create([
            'company_id' => auth()->user()?->company_id,
            'lead_product_id' => $validated['lead_product_id'] ?? null,
            'update_type' => $validated['update_type'],
            'notes' => $validated['notes'],
            'user_id' => auth()->id(),
        ]);

        return back()->with('success', 'CST Update added successfully.');
    }

    /**
     * Show edit form.
     */
    public function edit(Lead $lead)
    {
        abort_unless($this->visibility->canAccessLead($lead), 403);

        $user = auth()->user();
        $isBranchManagerOrAdmin = $user && ($user->isBranchManager() || $user->isBranchAdmin() || $this->visibility->hasBranchManagerRole($user) || $this->visibility->hasBranchAdminRole($user));

        if ($isBranchManagerOrAdmin) {
            $branchIds = $user->getMyBranchIds();
            $branches = Branch::withoutGlobalScope('branch')
                ->where('is_active', true)
                ->when(!empty($branchIds), fn ($q) => $q->whereIn('id', $branchIds))
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->orderBy('name')
                ->get();
        } else {
            $branches = Branch::where('is_active', true)->orderBy('name')->get();
        }

        if ($lead->branch_id && ! $branches->contains('id', $lead->branch_id)) {
            $leadBranch = Branch::withoutGlobalScopes()->find($lead->branch_id);
            if ($leadBranch) {
                $branches->push($leadBranch);
                $branches = $branches->sortBy('name')->values();
            }
        }

        $users        = $this->visibility->visibleAssignableUsers();
        $customFields = $this->customFieldsForForm();
        $lead->load('customFieldValues');

        return view('pages.leads.edit', compact('lead', 'branches', 'users', 'customFields'));
    }

    /**
     * Update lead.
     */
    public function update(UpdateLeadRequest $request, Lead $lead)
    {
        $assignedUser = User::findOrFail($request->assigned_to);

        if (auth()->user()?->company_id !== null && (int) $assignedUser->company_id !== (int) auth()->user()->company_id) {
            abort(403);
        }

        abort_unless($this->visibility->canAccessLead($lead), 403);
        abort_unless($this->visibility->canAssignTo($assignedUser->id), 403);

        $updateData = $request->validated();
        if (auth()->user()?->hasPreSalesLikeRole()) {
            $updateData['pre_sale_executive_id'] = auth()->id();
        }

        if ($assignedUser->belongsToCustomerSupportDepartment() || $assignedUser->hasCustomerSupportLikeRole()) {
            $mappedTl = $assignedUser->mappedManagers()
                ->where(function ($q) {
                    $q->whereHas('roles', fn ($rq) => $rq->where('name', 'like', '%tl%')->orWhere('name', 'like', '%lead%'))
                      ->orWhereHas('roles.department', fn ($dq) => $dq->where('name', 'like', '%support%')->orWhere('name', 'like', '%cst%'));
                })
                ->first();

            $updateData['customer_support_tl_id'] = $mappedTl?->id ?: $assignedUser->id;
            $updateData['customer_support_executive_id'] = $assignedUser->id;
            if (empty($lead->customer_support_allocated_at)) {
                $updateData['customer_support_allocated_at'] = now();
            }
        }

        $lead->update($updateData);
        $this->syncCustomFieldValues($lead, $request->input('custom_fields', []));

        return redirect()
            ->route('leads.show', $lead)
            ->with('success', "Lead <strong>{$lead->company_name}</strong> updated successfully.");
    }

    /**
     * Soft-delete lead.
     */
    public function destroy(Lead $lead)
    {
        abort_unless($this->visibility->canAccessLead($lead), 403);

        $name = $lead->company_name;
        $lead->delete();

        return redirect()
            ->route('leads.index')
            ->with('success', "Lead <strong>{$name}</strong> has been removed.");
    }

    /**
     * Quick status update (AJAX-friendly PATCH).
     */
    public function updateStatus(Request $request, Lead $lead)
    {
        abort_unless($this->visibility->canAccessLead($lead), 403);

        $request->validate([
            'lead_status_id' => ['required', 'integer', 'exists:lead_statuses,id'],
        ]);

        $lead->update(['lead_status_id' => $request->lead_status_id]);

        return back()->with('success', 'Lead status updated successfully.');
    }

    public function leadStatus(Request $request)
    {
        // Scope explicitly by the logged-in user's company_id at the query
        // level (rather than relying only on LeadStatus's global scope,
        // which silently no-ops when there is no authenticated user) so we
        // never fetch other companies' statuses and never load the full
        // table just to filter it client-side.
        $companyId = $request->user()?->company_id;

        $leadStatus = LeadStatus::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->orderBy('name')
            ->get();

        return new LeadStatusCollection($leadStatus);
    }

    public function leadSource()
    {
        $leadSource = LeadSource::get();

        return new LeadSourceCollection($leadSource);
    }

    protected function customFieldsForForm()
    {
        return LeadFormField::query()
            ->where('is_active', true)
            ->where('show_on_lead_create', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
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
                    $submittedValue = array_values(array_filter($submittedValue, fn ($value) => $value !== null && $value !== ''));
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

    private function resolveQuickDate(Request $request, string $defaultFromDate, string $defaultToDate): void
    {
        // If user clicked Reset, clear date filters
        if ($request->has('reset')) {
            $request->merge([
                'date_from'  => null,
                'date_to'    => null,
                'quick_date' => null,
            ]);
            return;
        }

        $quickDate = $request->input('quick_date') ?? $request->input('quick_select');

        // If user explicitly selected 'Show All'
        if ($quickDate === 'all') {
            $request->merge([
                'date_from'  => null,
                'date_to'    => null,
                'quick_date' => 'all',
            ]);
            return;
        }

        // If user selected 'custom'
        if ($quickDate === 'custom') {
            $parsedFrom = $this->parseDateInput($request->input('date_from'));
            $parsedTo   = $this->parseDateInput($request->input('date_to'));
            $request->merge([
                'date_from'  => $parsedFrom,
                'date_to'    => $parsedTo,
                'quick_date' => 'custom',
            ]);
            return;
        }

        // If quick_date was requested for standard presets
        if ($quickDate) {
            $dates = match ($quickDate) {
                'today'               => [now()->toDateString(), now()->toDateString()],
                'week', 'this_week'   => [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()],
                'month', 'this_month' => [$defaultFromDate, $defaultToDate],
                'quarter'             => [now()->startOfQuarter()->toDateString(), now()->endOfQuarter()->toDateString()],
                'year', 'this_year'   => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
                default               => null,
            };

            if ($dates) {
                $request->merge([
                    'date_from'  => $dates[0],
                    'date_to'    => $dates[1],
                    'quick_date' => $quickDate,
                ]);
                return;
            }
        }

        // If user provided custom date_from or date_to without explicit quick_date
        $hasFrom = $request->filled('date_from');
        $hasTo   = $request->filled('date_to');
        if ($hasFrom || $hasTo) {
            $parsedFrom = $this->parseDateInput($request->input('date_from'));
            $parsedTo   = $this->parseDateInput($request->input('date_to'));
            $request->merge([
                'date_from'  => $parsedFrom,
                'date_to'    => $parsedTo,
                'quick_date' => 'custom',
            ]);
            return;
        }

        // DEFAULT (Initial page load): apply default current month
        $request->merge([
            'date_from'  => $defaultFromDate,
            'date_to'    => $defaultToDate,
            'quick_date' => 'month',
        ]);
    }

    private function parseDateInput(?string $dateStr): ?string
    {
        if (empty($dateStr)) {
            return null;
        }

        $dateStr = trim($dateStr);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return $dateStr;
        }

        try {
            if (preg_match('/^(\d{1,2})[\/\.-](\d{1,2})[\/\.-](\d{4})$/', $dateStr, $matches)) {
                return Carbon::createFromDate((int)$matches[3], (int)$matches[2], (int)$matches[1])->toDateString();
            }

            return Carbon::parse($dateStr)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * AJAX search leads for mapping dropdowns / modals.
     */
    public function searchApi(Request $request)
    {
        $q = trim((string) $request->input('q', $request->input('search', '')));
        if (empty($q)) {
            return response()->json(['results' => []]);
        }

        $leads = Lead::withoutGlobalScopes()
            ->where(function ($query) use ($q) {
                $query->where('contact_name', 'LIKE', "%{$q}%")
                      ->orWhere('company_name', 'LIKE', "%{$q}%")
                      ->orWhere('mobile_number', 'LIKE', "%{$q}%")
                      ->orWhere('email', 'LIKE', "%{$q}%");
                if (is_numeric($q)) {
                    $query->orWhere('id', (int) $q);
                }
            })
            ->latest('id')
            ->limit(25)
            ->get(['id', 'contact_name', 'company_name', 'mobile_number', 'email']);

        $results = $leads->map(function ($lead) {
            $name = $lead->contact_name ?: ($lead->company_name ?: 'Lead #' . $lead->id);
            $sub = array_filter([
                $lead->company_name && $lead->company_name !== $name ? $lead->company_name : null,
                $lead->mobile_number,
                $lead->email
            ]);
            return [
                'id'    => $lead->id,
                'text'  => "#{$lead->id} - {$name}" . (!empty($sub) ? " (" . implode(' • ', $sub) . ")" : ""),
                'name'  => $name,
                'phone' => $lead->mobile_number,
                'email' => $lead->email,
            ];
        });

        return response()->json(['results' => $results]);
    }
}