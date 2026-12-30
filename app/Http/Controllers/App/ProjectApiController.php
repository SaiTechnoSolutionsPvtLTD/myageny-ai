<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\ProductionCountReport;
use App\Models\ProductionInitiation;
use App\Models\ProductionTask;
use App\Models\ProjectTimesheet;
use App\Models\ProjectUpdate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Models\Department;
use App\Models\Lead;
use App\Models\LeadProduct;
use App\Models\Product;
use App\Models\DesignSettingTarget;
use App\Models\ProjectTestingDetail;
use App\Models\ProjectBug;
use App\Models\CustomerCampaign;
use App\Models\Company;
use App\Services\ProductionUpdateRecorder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use App\Services\NotificationService;
use Barryvdh\DomPDF\Facade\Pdf;

class ProjectApiController extends Controller
{
    private const TL_ROLE_KEYS = [
        'tl',
        'team_lead',
        'team_leader',
        'teamlead',
        'manager',
        'project_manager',
        'web_team_leader',
        'mobile_app_team_leader',
        'design_team_lead',
        'team_lead_digital_marketing',
        'software_team_leader',
    ];

    public function __construct(private readonly NotificationService $notifications) {}

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /mobile/projects/dashboard
    // ─────────────────────────────────────────────────────────────────────────
    public function dashboard(Request $request): JsonResponse
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();
        $canViewSwitcher = $user->canViewProjectsDashboardSwitcher();
        $selectedDashboard = null;

        if ($canViewSwitcher) {
            $selectedDashboard = $request->query('dashboard_type');
        }

        if (! $selectedDashboard) {
            if ($user->belongsToTestingDepartment() || $user->hasTestingLikeRole()) {
                $selectedDashboard = 'testing';
            } elseif ($user->belongsToDesigningDepartment()) {
                $selectedDashboard = 'design';
            } elseif ($user->belongsToDigitalMarketingDepartment()) {
                $selectedDashboard = 'dm';
            } else {
                $selectedDashboard = 'development';
            }
        }

        if (in_array($selectedDashboard, ['testing', 'qa'], true)) {
            return $this->testingDashboard($request);
        }

        if (in_array($selectedDashboard, ['design', 'designing'], true)) {
            return $this->designingDashboard($request);
        }

        $isDm = in_array($selectedDashboard, ['dm', 'digital_marketing'], true);
        $projectsQuery = $this->visibleProjectsQuery($user);

        if ($isDm) {
            $dmDeptIds = Department::where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
            })->pluck('id')->toArray();

            $projectsQuery->where(function ($q) use ($dmDeptIds) {
                if (!empty($dmDeptIds)) {
                    $q->whereIn('department_id', $dmDeptIds);
                }
                $q->orWhereHas('department', fn ($dq) => $dq->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
                                                            ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                                                            ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']));
            });
        } else {
            $devDeptIds = Department::whereRaw('LOWER(name) LIKE ?', ['%develop%'])->pluck('id')->toArray();
            $projectsQuery->where(function ($q) use ($devDeptIds) {
                if (!empty($devDeptIds)) {
                    $q->whereIn('department_id', $devDeptIds);
                }
                $q->orWhereHas('department', fn ($dq) => $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%']))
                  ->orWhere(function ($sq) {
                      $sq->whereNull('department_id')
                         ->whereHas('product.category', fn ($cq) => $cq->whereRaw('LOWER(name) LIKE ?', ['%develop%']));
                  });
            });
        }

        $projects = $projectsQuery->get()
            ->map(function (ProductionInitiation $project) use ($user) {
                $project = $this->decorateProjectForUser($project, $user);
                $receivedAmount = (float) ($project->leadProduct?->payments?->sum('amount')
                    ?? $project->leadProduct?->amount_paid ?? 0);

                $project->dashboard_date       = $this->dashboardProjectDate($project, $user);
                $project->project_delivery_date = $this->projectDeliveryDate($project);
                $project->project_value         = (float) ($project->leadProduct?->total_price ?? 0);
                $project->received_amount       = $receivedAmount;
                $project->balance_amount        = max(0, $project->project_value - $receivedAmount);
                $project->allocated_employee_count = collect(Arr::wrap($project->project_allocated_employee_user_ids))
                    ->filter()->count();

                return $project;
            })
            ->values();

        $products = Product::query()->orderBy('product_name')->get(['id', 'product_name'])
            ->map(fn($p) => ['id' => $p->id, 'name' => $p->product_name])->values();
        $departments = Department::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn($d) => ['id' => $d->id, 'name' => $d->name])->values();

        $onboardingDepts = \App\Models\EmployeeOnboarding::query()
            ->whereNotNull('portal_user_id')
            ->whereNotNull('department_id')
            ->when($user->company_id, fn($q) => $q->where('company_id', $user->company_id))
            ->get(['portal_user_id', 'department_id'])
            ->groupBy('portal_user_id')
            ->map(fn($group) => $group->pluck('department_id')->filter()->unique()->values()->all());

        $internDepts = \App\Models\InternJoiningForm::query()
            ->whereNotNull('portal_user_id')
            ->whereNotNull('department_id')
            ->when($user->company_id, fn($q) => $q->where('company_id', $user->company_id))
            ->get(['portal_user_id', 'department_id'])
            ->groupBy('portal_user_id')
            ->map(fn($group) => $group->pluck('department_id')->filter()->unique()->values()->all());

        $employees = User::query()
            ->with(['roles:id,department_id'])
            ->where('is_active', true)
            ->when($user->company_id, fn($q) => $q->where('company_id', $user->company_id))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(function ($emp) use ($onboardingDepts, $internDepts) {
                $roleDeptIds = $emp->roles->pluck('department_id')->filter()->map(fn($id) => (int) $id)->all();
                $eoDeptIds = $onboardingDepts->get($emp->id, []);
                $ijfDeptIds = $internDepts->get($emp->id, []);

                return [
                    'id' => $emp->id,
                    'name' => $emp->name,
                    'department_ids' => collect(array_merge($roleDeptIds, $eoDeptIds, $ijfDeptIds))
                        ->filter()
                        ->unique()
                        ->values()
                        ->all(),
                ];
            })->values();

        $quickDate = trim((string) $request->query('quick_date', ''));
        $dateType = trim((string) $request->query('date_type', 'delivery'));

        if (in_array($quickDate, ['custom_onboarding', 'onboarding', 'onboard'], true)) {
            $dateType = 'onboarding';
        } elseif (in_array($quickDate, ['custom_delivery', 'delivery'], true)) {
            $dateType = 'delivery';
        }

        $search = trim((string) $request->query('search', ''));
        $productId = trim((string) $request->query('product_id', ''));
        $departmentId = trim((string) $request->query('department_id', ''));
        $employeeId = trim((string) $request->query('employee_id', $request->query('team_member_id', '')));
        $projectStatus = trim((string) $request->query('project_status', ''));
        $allocationStatus = trim((string) $request->query('allocation_status', ''));
        $projectId = trim((string) $request->query('project_id', ''));

        $defaultDateFrom = Carbon::now()->startOfMonth()->toDateString();
        $defaultDateTo = Carbon::now()->endOfMonth()->toDateString();

        $dateFromStr = trim((string) $request->query('date_from', ''));
        $dateToStr = trim((string) $request->query('date_to', ''));

        $hasAnyFilterParam = $request->has('quick_date')
            || $request->has('date_from')
            || $request->has('date_to')
            || $request->has('search')
            || $request->has('product_id')
            || $request->has('department_id')
            || $request->has('employee_id')
            || $request->has('team_member_id')
            || $request->has('project_status')
            || $request->has('allocation_status')
            || $request->has('project_id');

        if (!$hasAnyFilterParam) {
            $quickDate = 'month';
            $dateFromStr = $defaultDateFrom;
            $dateToStr = $defaultDateTo;
        } elseif ($quickDate !== '' && !in_array($quickDate, ['all', 'custom', 'custom_onboarding', 'custom_delivery'], true)) {
            $now = Carbon::today();
            switch ($quickDate) {
                case 'today':
                    $dateFromStr = $now->toDateString();
                    $dateToStr = $now->toDateString();
                    break;
                case 'week':
                case 'this_week':
                case 'weekly':
                    $dateFromStr = $now->copy()->startOfWeek()->toDateString();
                    $dateToStr = $now->copy()->endOfWeek()->toDateString();
                    break;
                case 'month':
                case 'this_month':
                case 'monthly':
                    $dateFromStr = $now->copy()->startOfMonth()->toDateString();
                    $dateToStr = $now->copy()->endOfMonth()->toDateString();
                    break;
                case 'quarter':
                case 'this_quarter':
                case 'quarterly':
                    $dateFromStr = $now->copy()->startOfQuarter()->toDateString();
                    $dateToStr = $now->copy()->endOfQuarter()->toDateString();
                    break;
                case 'year':
                case 'this_year':
                case 'yearly':
                    $dateFromStr = $now->copy()->startOfYear()->toDateString();
                    $dateToStr = $now->copy()->endOfYear()->toDateString();
                    break;
            }
        } elseif ($quickDate === 'all') {
            $dateFromStr = '';
            $dateToStr = '';
        }

        $parsedFrom = $this->parseFilterDate($dateFromStr);
        $parsedTo = $this->parseFilterDate($dateToStr);
        $formattedDateFrom = $parsedFrom ? $parsedFrom->toDateString() : '';
        $formattedDateTo = $parsedTo ? $parsedTo->toDateString() : '';

        $dateRangeLabel = '';
        if ($parsedFrom && $parsedTo) {
            $dateRangeLabel = $parsedFrom->format('d/m/Y') . ' - ' . $parsedTo->format('d/m/Y');
        } elseif ($parsedFrom) {
            $dateRangeLabel = 'From ' . $parsedFrom->format('d/m/Y');
        } elseif ($parsedTo) {
            $dateRangeLabel = 'Up to ' . $parsedTo->format('d/m/Y');
        }

        $dashboardFilters = [
            'search'            => $search,
            'product_id'        => $productId,
            'department_id'     => $departmentId,
            'employee_id'       => $employeeId,
            'team_member_id'    => $employeeId,
            'project_id'        => $projectId,
            'project_status'    => $projectStatus,
            'allocation_status' => $allocationStatus,
            'quick_date'        => $quickDate,
            'date_type'         => $dateType,
            'date_from'         => $formattedDateFrom,
            'date_to'           => $formattedDateTo,
        ];

        $filteredProjects = $this->filterDashboardProjects($projects, $dashboardFilters, $user);

        // ── Expected Value stat (mirrors web ProjectController lines 706-730) ──
        $parsedFrom = $this->parseFilterDate($dashboardFilters['date_from'] ?? '');
        $parsedTo   = $this->parseFilterDate($dashboardFilters['date_to'] ?? '');
        $expectedProjects = $filteredProjects->filter(function ($p) use ($parsedFrom, $parsedTo) {
            if (empty($p->expected_date) || (float) ($p->expected_value ?? 0) <= 0) {
                return false;
            }
            if ($parsedFrom && $parsedTo) {
                $eDate = Carbon::parse($p->expected_date);
                if (! $eDate->between($parsedFrom, $parsedTo)) {
                    return false;
                }
            }
            return true;
        })->values();

        $stats = [
            'allocated_projects'     => $filteredProjects->count(),
            'project_value'          => round($filteredProjects->sum('project_value'), 2),
            'received_amount'        => round($filteredProjects->sum('received_amount'), 2),
            'balance_amount'         => round($filteredProjects->sum('balance_amount'), 2),
            'expected_value'         => round($expectedProjects->sum('expected_value'), 2),
            'expected_projects_count' => $expectedProjects->count(),
        ];

        $currentMonthDelivery = $this->currentMonthDeliveryProjects($filteredProjects, $dashboardFilters);
        $timesheetSummary     = $this->dashboardTimesheetSummary($user, $filteredProjects, $dashboardFilters);
        $allocationPendingProjects = ProductionInitiation::query()
            ->whereNull('project_allocated_at')
            ->count();

        [$deliverySectionTitle, $deliverySectionBadge] = $this->resolveDeliverySectionLabels($dashboardFilters);

        $quickUpdateProjects = $projects
            ->filter(fn(ProductionInitiation $p) => $this->isDevelopmentProject($p))
            ->sortBy('product_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $developmentProductWiseStats = $currentMonthDelivery
            ->filter(fn($p) => $this->isDevelopmentProject($p))
            ->groupBy('product_name')
            ->map(fn($group) => [
                'delivered' => $group->where('project_execution_status', 'delivered')->count(),
                'ongoing'   => $group->whereIn('project_execution_status', ['ontrack', 'hold'])->count(),
            ]);

        $paymentStats = [
            'received' => round((float) $filteredProjects->sum('received_amount'), 2),
            'pending'  => round((float) $filteredProjects->sum('balance_amount'), 2),
        ];

        $sixMonthsRevenue = $this->sixMonthsRevenueTrend($projects);

        $dmCampaignsData = $isDm ? $this->getDmCampaignsData($user, $dashboardFilters, $request) : null;
        $technicalSeoData = $isDm ? $this->getActiveTechnicalSeoProjectsData($user, $dashboardFilters, $request) : ['count' => 0, 'items' => []];
        $pendingWelcomeCallData = $this->getPendingWelcomeCallProjectsData($user, $isDm ? 'dm' : 'development', $dashboardFilters, $request);
        $employeeTimesheetTasks = $this->getEmployeeTimesheetTasksData($user, $isDm ? 'dm' : 'development', $dashboardFilters);

        $projectStatuses = [
            ['key' => '', 'label' => 'All Status'],
            ['key' => 'ongoing', 'label' => 'Ongoing / Onboard'],
            ['key' => 'hold', 'label' => 'Hold'],
            ['key' => 'delivered', 'label' => 'Delivered'],
            ['key' => 'lost', 'label' => 'Lost'],
        ];

        $quickDates = [
            ['key' => 'today', 'label' => 'Today'],
            ['key' => 'week', 'label' => 'This Week'],
            ['key' => 'month', 'label' => 'This Month'],
            ['key' => 'quarter', 'label' => 'This Quarter'],
            ['key' => 'year', 'label' => 'This Year'],
            ['key' => 'all', 'label' => 'Show All'],
            ['key' => 'custom_onboarding', 'label' => 'Custom Dates (Onboarding)'],
            ['key' => 'custom_delivery', 'label' => 'Custom Dates (Delivery)'],
        ];

        $availableDashboards = $canViewSwitcher ? ['development', 'dm', 'design', 'testing'] : [];

        return response()->json([
            'success' => true,
            'data'    => [
                'selected_dashboard'           => $isDm ? 'dm' : 'development',
                'can_view_projects_dashboard_switcher' => $canViewSwitcher,
                'available_dashboards'         => $availableDashboards,
                'stats'                        => $stats,
                'allocation_pending_count'     => $allocationPendingProjects,
                'results_count'                => $filteredProjects->count(),
                'date_range_label'             => $dateRangeLabel,
                'dashboard_filters'            => $dashboardFilters,
                'products'                     => $products,
                'departments'                  => $departments,
                'employees'                    => $employees,
                'project_statuses'             => $projectStatuses,
                'quick_dates'                  => $quickDates,
                'project_options'              => $projects->sortBy('product_name', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values()
                    ->map(fn($p) => [
                        'id'           => $p->id,
                        'product_name' => (string) ($p->product_name ?: 'Project'),
                        'company_name' => (string) ($p->company_name ?: ($p->lead?->company_name ?: 'No Company')),
                        'client_name'  => (string) ($p->client_name ?: ($p->lead?->contact_name ?: '—')),
                        'lead_id'      => $p->lead_id ? (string) $p->lead_id : '',
                    ])->all(),
                'team_member_options'          => $this->dashboardTeamMembers($user, $projects),
                'current_month_delivery'       => $currentMonthDelivery->map(fn($p) => $this->serializeProjectSummary($p))->values(),
                'recent_projects'              => $filteredProjects->take(10)->map(fn($p) => $this->serializeProjectSummary($p))->values(),
                'timesheet_summary'            => $timesheetSummary,
                'is_tl_scoped_view'            => $this->shouldLimitToAssignedProjects($user),
                'is_contributor_scoped_view'   => $this->shouldLimitToEmployeeProjects($user),
                'can_quick_add_production_update' => $this->canQuickAddProductionUpdate($user),
                'delivery_section_title'       => $deliverySectionTitle,
                'delivery_section_badge'       => $deliverySectionBadge,
                'development_product_wise_stats' => $developmentProductWiseStats,
                'payment_stats'                 => $paymentStats,
                'six_months_revenue'            => $sixMonthsRevenue,
                'dm_campaigns_data'            => $dmCampaignsData,
                'active_technical_seo_count'   => $technicalSeoData['count'] ?? 0,
                'active_technical_seo_projects' => $technicalSeoData['items'] ?? [],
                'pending_welcome_call_count'   => $pendingWelcomeCallData['count'] ?? 0,
                'pending_welcome_call_projects' => $pendingWelcomeCallData['items'] ?? [],
                'employee_timesheet_tasks'     => $employeeTimesheetTasks,
                'expected_projects'            => $expectedProjects->map(fn($p) => $this->serializeProjectSummary($p))->values(),
                'quick_update_projects'        => $quickUpdateProjects->map(fn($p) => $this->serializeProjectSummary($p))->values(),
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /mobile/projects/notifications/summary
    //  Lightweight, index-assisted aggregate counts for scheduled push notifications
    // ─────────────────────────────────────────────────────────────────────────
    public function notificationsSummary(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (! $user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $now = Carbon::now('Asia/Kolkata');
        $today = $now->toDateString();
        $upcomingEnd = $now->copy()->addDays(2)->toDateString();
        $recentPast = $now->copy()->subDays(14)->toDateString();
        $startOfMonth = $now->copy()->startOfMonth()->toDateString();
        $endOfMonth = $now->copy()->endOfMonth()->toDateString();

        // 1. Strict Role Resolution
        // Determine user's domain/department to prevent cross-module notification leakage:
        $isCompanyAdmin = $user->isCompanyAdmin() || $user->isCompanyAdminRole() || $user->isSuperAdmin() || $user->isSystemAdmin();
        $isCbo = $user->isCbo();
        $isAdminScope = $isCompanyAdmin || $isCbo || ($user->hasAdminLikeRole() && ! $this->hasProjectCoordinatorRole($user) && ! $user->belongsToSalesDepartment());

        $isProjectCoordinator = ! $isAdminScope && $this->hasProjectCoordinatorRole($user);
        $isDesign = ! $isAdminScope && ! $isProjectCoordinator && (
            $user->belongsToDesigningDepartment()
            || $user->hasRole('designer')
            || str_contains(strtolower($user->getRoleNameAttribute()), 'design')
        );
        $isDigitalMarketing = ! $isAdminScope && ! $isProjectCoordinator && ! $isDesign && (
            $user->belongsToDigitalMarketingDepartment()
            || str_contains(strtolower($user->getRoleNameAttribute()), 'digital')
            || str_contains(strtolower($user->getRoleNameAttribute()), 'marketing')
            || str_contains(strtolower($user->getRoleNameAttribute()), 'dm')
        );
        $isSales = ! $isAdminScope && (
            $user->belongsToSalesDepartment()
            || $user->hasSalesLikeRole()
            || ($user->hasExecutiveLikeRole() && ! $user->belongsToDevelopmentDepartment() && ! $isDesign && ! $isDigitalMarketing)
        );
        $isDevelopment = ! $isAdminScope && ! $isProjectCoordinator && ! $isDesign && ! $isDigitalMarketing && ! $isSales && (
            $user->belongsToDevelopmentDepartment()
            || $user->hasDevelopmentLikeRole()
            || $this->isUserTl($user)
            || $user->canAccessMobileProjectsModule()
        );

        if ($isAdminScope) {
            $roleScope = 'admin';
        } elseif ($isProjectCoordinator) {
            $roleScope = 'project_coordinator';
        } elseif ($isDesign) {
            $roleScope = 'design';
        } elseif ($isDigitalMarketing) {
            $roleScope = 'digital_marketing';
        } elseif ($isDevelopment) {
            $roleScope = 'development';
        } elseif ($isSales) {
            $roleScope = 'sales';
        } else {
            $roleScope = 'none';
        }

        // Initialize all counts to 0
        $deliveriesToday = 0;
        $deliveriesUpcoming = 0;
        $deliveriesOverdue = 0;
        $allocationPending = 0;
        $dmRenewalsToday = 0;
        $dmCampaignsEndingToday = 0;
        $dmRenewalsUpcoming = 0;
        $dmRenewalsOverdue = 0;
        $productionTasksToday = 0;
        $designOverdue = 0;

        // 2. Deliveries (Development projects)
        // Only applicable to admin, project coordinator, and development roles
        if ($roleScope === 'admin' || $roleScope === 'project_coordinator' || $roleScope === 'development') {
            $devDeptIds = Department::whereRaw('LOWER(name) LIKE ?', ['%develop%'])->pluck('id')->toArray();
            $deliveriesQuery = ProductionInitiation::query()
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->where(function ($q) use ($devDeptIds) {
                    if (!empty($devDeptIds)) {
                        $q->whereIn('department_id', $devDeptIds);
                    }
                    $q->orWhereHas('department', fn ($dq) => $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%']))
                      ->orWhere(function ($sq) {
                          $sq->whereNull('department_id')
                             ->whereHas('product.category', fn ($cq) => $cq->whereRaw('LOWER(name) LIKE ?', ['%develop%']));
                      });
                })
                ->whereNotIn('project_execution_status', ['delivered', 'lost', 'cancelled']);

            if (! $isAdminScope && ! $isProjectCoordinator) {
                if ($this->isUserTl($user)) {
                    $managedUserIds = $user->managedUsers()->where('users.user_status', 'active')->pluck('users.id')->all();
                    $accessibleDevIds = array_values(array_unique(array_merge([$user->id], $managedUserIds)));

                    $deliveriesQuery->where(function ($q) use ($user, $accessibleDevIds) {
                        $q->whereJsonContains('project_allocated_tl_user_ids', $user->id)
                          ->orWhere('tl_employee_allocations', 'LIKE', '%"' . $user->id . '"%');
                        foreach ($accessibleDevIds as $mId) {
                            $q->orWhereJsonContains('project_allocated_employee_user_ids', $mId)
                              ->orWhere('tl_employee_allocations', 'LIKE', '%"' . $mId . '"%')
                              ->orWhere('initiated_by', $mId);
                        }
                    });
                } else {
                    $deliveriesQuery->where(function ($q) use ($user) {
                        $q->whereJsonContains('project_allocated_employee_user_ids', $user->id)
                          ->orWhere('tl_employee_allocations', 'LIKE', '%"' . $user->id . '"%')
                          ->orWhere('initiated_by', $user->id);
                    });
                }
            }

            $deliveriesToday = (clone $deliveriesQuery)->whereDate('project_delivery_date', $today)->count();
            $deliveriesUpcoming = (clone $deliveriesQuery)
                ->whereDate('project_delivery_date', '>', $today)
                ->whereDate('project_delivery_date', '<=', $upcomingEnd)
                ->count();
            $deliveriesOverdue = (clone $deliveriesQuery)
                ->whereDate('project_delivery_date', '<', $today)
                ->count();
        }

        // 3. Allocation Pending
        // Company Admin, CBO, and Project Coordinator only; individual TLs and developers must not see company-wide pending counts
        if ($isAdminScope || $roleScope === 'project_coordinator') {
            $allocationPending = ProductionInitiation::query()
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->where(function ($q) {
                    $q->where('project_allocation_status', 'allocation_pending')
                      ->orWhere('status', 'allocation_pending');
                })
                ->count();
        }

        // 4. Digital Marketing Campaigns & Renewals
        // Only applicable to admin, project coordinator, and digital marketing roles
        if ($roleScope === 'admin' || $roleScope === 'project_coordinator' || $roleScope === 'digital_marketing') {
            $extendedParentIds = CustomerCampaign::whereNotNull('extended_from_id')
                ->pluck('extended_from_id')
                ->filter()
                ->unique()
                ->toArray();

            $campaignsBase = CustomerCampaign::query()
                ->when($user->company_id, fn ($q) => $q->where('customer_campaigns.company_id', $user->company_id));

            if (! $isAdminScope && ! $isProjectCoordinator) {
                if ($this->isUserTl($user)) {
                    $dmDeptIds = Department::where(function ($q) {
                        $q->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
                          ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                          ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
                    })->pluck('id')->toArray();

                    $dmEmpIds = User::query()
                        ->where('is_active', true)
                        ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                        ->where(function ($q) use ($dmDeptIds) {
                            $q->whereHas('roles.department', fn ($dq) => $dq->whereIn('id', $dmDeptIds))
                              ->orWhereHas('roles', fn ($rq) => $rq->whereRaw('LOWER(name) LIKE ?', ['%digital%'])->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%']))
                              ->orWhereHas('employeeOnboarding.department', fn ($dq) => $dq->whereIn('id', $dmDeptIds));
                        })
                        ->pluck('id')
                        ->push($user->id)
                        ->unique()
                        ->toArray();

                    $campaignsBase->where(function ($q) use ($user, $dmEmpIds) {
                        $q->whereIn('customer_campaigns.created_by', $dmEmpIds)
                          ->orWhere('customer_campaigns.created_by', $user->id)
                          ->orWhereHas('productionInitiation', function ($piq) use ($dmEmpIds, $user) {
                              $piq->where(function ($sub) use ($dmEmpIds, $user) {
                                  foreach ($dmEmpIds as $mId) {
                                      $sub->orWhereJsonContains('project_allocated_employee_user_ids', $mId);
                                  }
                                  $sub->orWhereJsonContains('project_allocated_tl_user_ids', $user->id);
                              });
                          });
                    });
                } else {
                    $campaignsBase->where(function ($q) use ($user) {
                        $q->where('customer_campaigns.created_by', $user->id)
                          ->orWhereHas('productionInitiation', function ($piq) use ($user) {
                              $piq->whereJsonContains('project_allocated_employee_user_ids', $user->id)
                                  ->orWhere('tl_employee_allocations', 'LIKE', '%"' . $user->id . '"%');
                          });
                    });
                }
            }

            $dmCampaignsEndingToday = (clone $campaignsBase)
                ->where('status', 'active')
                ->whereDate('end_date', $today)
                ->count();

            $renewalsTodayQuery = (clone $campaignsBase)
                ->where('status', 'active')
                ->whereDate('end_date', $today);
            if (!empty($extendedParentIds)) {
                $renewalsTodayQuery->whereNotIn('id', $extendedParentIds);
            }
            $dmRenewalsToday = $renewalsTodayQuery->count();

            $renewalsUpcomingQuery = (clone $campaignsBase)
                ->where('status', 'active')
                ->whereDate('end_date', '>', $today)
                ->whereDate('end_date', '<=', Carbon::today()->addDays(3)->toDateString());
            if (!empty($extendedParentIds)) {
                $renewalsUpcomingQuery->whereNotIn('id', $extendedParentIds);
            }
            $dmRenewalsUpcoming = $renewalsUpcomingQuery->count();

            $renewalsOverdueQuery = (clone $campaignsBase)
                ->whereIn('status', ['active', 'expired'])
                ->whereDate('end_date', '<', $today)
                ->whereDate('end_date', '>=', $recentPast);
            if (!empty($extendedParentIds)) {
                $renewalsOverdueQuery->whereNotIn('id', $extendedParentIds);
            }
            $dmRenewalsOverdue = $renewalsOverdueQuery->count();
        }

        // 5. Production Tasks & Deadlines (Current Calendar Date Only)
        // Applicable to production roles (admin, project coordinator, development, design, digital marketing)
        // Sales and other non-production roles must not receive production task notifications.
        if ($roleScope !== 'sales' && $roleScope !== 'none') {
            $tasksTodayQuery = ProductionTask::query()
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->whereDate('task_date', $today);

            if (! $isAdminScope && ! $isProjectCoordinator) {
                if ($this->isUserTl($user)) {
                    $managedUsers = $user->managedUsers()->where('users.user_status', 'active')->pluck('users.id')->all();
                    $accessibleUserIds = array_values(array_unique(array_merge([$user->id], $managedUsers)));
                    $tasksTodayQuery->where(function ($q) use ($accessibleUserIds, $user) {
                        $q->whereIn('assigned_to', $accessibleUserIds)
                          ->orWhere('created_by', $user->id);
                    });
                } else {
                    $tasksTodayQuery->where(function ($q) use ($user) {
                        $q->where('assigned_to', $user->id)
                          ->orWhere('created_by', $user->id);
                    });
                }
            }
            $productionTasksToday = $tasksTodayQuery->count();
        }

        // 6. Design Overdue
        // Only applicable to admin, project coordinator, and design roles
        if ($roleScope === 'admin' || $roleScope === 'project_coordinator' || $roleScope === 'design') {
            $designDeptId = Department::whereRaw('LOWER(name) LIKE ?', ['%design%'])->value('id');
            if ($designDeptId) {
                $designOverdueQuery = ProductionInitiation::query()
                    ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                    ->where('department_id', $designDeptId)
                    ->whereDate('project_delivery_date', '<', $today)
                    ->whereNotIn('project_execution_status', ['delivered', 'lost', 'cancelled']);

                if (! $isAdminScope && ! $isProjectCoordinator) {
                    if ($this->isUserTl($user)) {
                        $designManagedIds = $user->managedUsers()->where('users.user_status', 'active')->pluck('users.id')->all();
                        $accessibleDesignIds = array_values(array_unique(array_merge([$user->id], $designManagedIds)));
                        $designOverdueQuery->where(function ($q) use ($user, $accessibleDesignIds) {
                            $q->whereJsonContains('project_allocated_tl_user_ids', $user->id)
                              ->orWhere('tl_employee_allocations', 'LIKE', '%"' . $user->id . '"%');
                            foreach ($accessibleDesignIds as $mId) {
                                $q->orWhereJsonContains('project_allocated_employee_user_ids', $mId)
                                  ->orWhere('tl_employee_allocations', 'LIKE', '%"' . $mId . '"%');
                            }
                        });
                    } else {
                        $designOverdueQuery->where(function ($q) use ($user) {
                            $q->whereJsonContains('project_allocated_employee_user_ids', $user->id)
                              ->orWhere('tl_employee_allocations', 'LIKE', '%"' . $user->id . '"%');
                        });
                    }
                }
                $designOverdue = $designOverdueQuery->count();
            }
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'role_scope'                  => $roleScope,
                'date'                        => $today,
                'current_month'               => $now->format('F Y'),
                'start_of_month'              => $startOfMonth,
                'end_of_month'                => $endOfMonth,
                'deliveries_today'            => (int) $deliveriesToday,
                'deliveries_upcoming'         => (int) $deliveriesUpcoming,
                'deliveries_overdue'          => (int) $deliveriesOverdue,
                'allocation_pending'          => (int) $allocationPending,
                'renewals_today'              => (int) $dmRenewalsToday,
                'campaigns_ending_today'      => (int) $dmCampaignsEndingToday,
                'renewals_upcoming'           => (int) $dmRenewalsUpcoming,
                'renewals_overdue'            => (int) $dmRenewalsOverdue,
                'production_tasks_today'      => (int) $productionTasksToday,
                'tasks_today'                 => (int) $productionTasksToday,
                'production_tasks_this_month' => (int) $productionTasksToday, // backward-compatibility alias
                'tasks_this_month'            => (int) $productionTasksToday,
                'design_tasks_today'          => (int) $productionTasksToday,
                'design_overdue'              => (int) $designOverdue,
            ],
        ]);
    }

    private function resolveDeliverySectionLabels(array $dashboardFilters): array
    {
        $from = $this->parseFilterDate($dashboardFilters['date_from'] ?? '');
        $to   = $this->parseFilterDate($dashboardFilters['date_to'] ?? '');

        if (! $from || ! $to) {
            return ['Delivery Planned Projects', 'Planned'];
        }

        if ($from->format('Y-m') === $to->format('Y-m')) {
            $monthName = $from->format('F Y');
            return ["{$monthName} Delivery Planned Projects", "Planned in {$from->format('M Y')}"];
        }

        return [
            "Delivery Planned Projects ({$from->format('d M Y')} - {$to->format('d M Y')})",
            'Planned in Range',
        ];
    }

    private function isDevelopmentProject(ProductionInitiation $productionInitiation): bool
    {
        return $this->roleKey((string) ($productionInitiation->department?->name ?? '')) === 'development';
    }

    private function sixMonthsRevenueTrend(Collection $projects): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $months[now()->subMonths($i)->format('Y-m')] = [
                'month_name' => now()->subMonths($i)->format('F Y'),
                'revenue'    => 0.0,
            ];
        }

        $leadProductIds = $projects->pluck('lead_product_id')->filter()->unique()->all();
        if ($leadProductIds === []) {
            return array_values($months);
        }

        $sixMonthsAgo = now()->startOfMonth()->subMonths(5);
        $payments = DB::table('lead_product_payments')
            ->whereIn('lead_product_id', $leadProductIds)
            ->where('payment_date', '>=', $sixMonthsAgo->toDateString())
            ->selectRaw('DATE_FORMAT(payment_date, "%Y-%m") as month, SUM(amount) as total_amount')
            ->groupBy('month')
            ->get();

        foreach ($payments as $payment) {
            if (isset($months[$payment->month])) {
                $months[$payment->month]['revenue'] = round((float) $payment->total_amount, 2);
            }
        }

        return array_values($months);
    }

    // Valid project_execution_status values — matches the `in:` validation
    // rule on updateStatus() below (and web's ProjectController@updateStatus).
    private const EXECUTION_STATUSES = [
        'ontrack'   => 'On Track',
        'hold'      => 'On Hold',
        'delivered' => 'Delivered',
        'lost'      => 'Lost',
    ];

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /mobile/projects
    //
    //  Previously this loaded EVERY project visible to the user (`->get()`
    //  with no LIMIT — for an Admin that's every allocation-pending +
    //  allocated project in the company) and did all filtering as in-memory
    //  Collection checks (and for the Admin/TL bucket view, there was no
    //  filtering at all — not even search). Mirrors the same fix already
    //  applied to ProductionApprovalApiController::index(): push every
    //  filter that maps cleanly onto a real column/relation down to a SQL
    //  WHERE clause via buildFilteredProjectsQuery(), and paginate at the
    //  database... with one deliberate exception — see the comment above
    //  filterByDeliveryAndDue() for why delivery-date/due-date filtering
    //  stays in-memory.
    // ─────────────────────────────────────────────────────────────────────────
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'per_page'   => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'       => ['nullable', 'integer', 'min:1'],
            'quick_date' => ['nullable', 'string'],
            'date_type'  => ['nullable', 'string', 'in:delivery,onboarding'],
        ]);

        $user    = auth()->user();
        $bucket  = trim((string) $request->query('bucket', 'allocation_pending'));
        $deliveryFrom = trim((string) $request->query('delivery_from', ''));
        $deliveryTo   = trim((string) $request->query('delivery_to', ''));
        $due          = trim((string) $request->query('due', ''));
        $page         = (int) $request->input('page', 1);
        $perPage      = (int) $request->input('per_page', 15);
        $quickDate    = trim((string) $request->query('quick_date', ''));
        $dateType     = trim((string) $request->query('date_type', 'delivery'));
        if (!in_array($dateType, ['delivery', 'onboarding'], true)) {
            $dateType = 'delivery';
        }

        $isContributorScopedView = $this->shouldLimitToEmployeeProjects($user);
        $isTlScopedView          = $this->shouldLimitToAssignedProjects($user);

        if ($quickDate !== '' && !in_array($quickDate, ['all', 'custom'], true)) {
            $now = Carbon::today();
            switch ($quickDate) {
                case 'today':
                    $deliveryFrom = $now->toDateString();
                    $deliveryTo   = $now->toDateString();
                    break;
                case 'week':
                case 'this_week':
                case 'weekly':
                    $deliveryFrom = $now->copy()->startOfWeek()->toDateString();
                    $deliveryTo   = $now->copy()->endOfWeek()->toDateString();
                    break;
                case 'month':
                case 'this_month':
                case 'monthly':
                    $deliveryFrom = $now->copy()->startOfMonth()->toDateString();
                    $deliveryTo   = $now->copy()->endOfMonth()->toDateString();
                    break;
                case 'quarter':
                case 'this_quarter':
                case 'quarterly':
                    $deliveryFrom = $now->copy()->startOfQuarter()->toDateString();
                    $deliveryTo   = $now->copy()->endOfQuarter()->toDateString();
                    break;
                case 'year':
                case 'this_year':
                case 'yearly':
                    $deliveryFrom = $now->copy()->startOfYear()->toDateString();
                    $deliveryTo   = $now->copy()->endOfYear()->toDateString();
                    break;
            }
        }

        $baseFilterParams = [
            'search'            => (string) $request->query('search', ''),
            'product_id'        => (string) $request->query('product_id', ''),
            'department_id'     => (string) $request->query('department_id', ''),
            'project_category'  => (string) $request->query('project_category', ''),
            'status'            => (string) $request->query('status', ''),
            'employee_id'       => (string) $request->query('employee_id', ''),
            'customer'          => (string) $request->query('customer', ''),
            'created_from'      => (string) $request->query('created_from', ''),
            'created_to'        => (string) $request->query('created_to', ''),
            'my_projects'       => $request->boolean('my_projects'),
        ];

        $query = $this->buildFilteredProjectsQuery($user, $baseFilterParams);

        $candidates = $query->get()->map(fn (ProductionInitiation $p) => $this->decorateProjectForUser($p, $user));

        // Computed once per row here (not written onto the model yet) so
        // filterByDeliveryAndDue() judges every project — contributor or
        // bucket view alike — by the same effective delivery date.
        $deliveryDates = $candidates->mapWithKeys(fn (ProductionInitiation $p) => [$p->id => $this->projectDeliveryDate($p)]);
        $candidates = $this->applyDateTypeFilter($candidates, $deliveryDates, $dateType, $deliveryFrom, $deliveryTo, $due);

        $departmentOptions = $this->departmentOptions();
        $departmentTabs = $this->buildDepartmentTabs(
            $user,
            $baseFilterParams,
            $dateType,
            $deliveryFrom,
            $deliveryTo,
            $due,
            $isContributorScopedView,
            $departmentOptions
        );
        $bucketCategories = $isContributorScopedView
            ? ['allocation_pending' => [], 'allocated' => []]
            : $this->buildBucketCategories(
                $user,
                $baseFilterParams,
                $dateType,
                $deliveryFrom,
                $deliveryTo,
                $due
            );

        $optionLists = [
            'categories'  => $this->categoryOptions($candidates),
            'departments' => $departmentOptions,
            'products'    => $this->productOptions(),
            'statuses'    => self::EXECUTION_STATUSES,
            'employees'   => $this->employeeOptions($user),
        ];

        $isAdminLike = $user->hasAdminLikeRole();
        $canUserAllocate = $isAdminLike
            || ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole()))
            || $user->isDigitalMarketingTl()
            || $user->isDevelopmentProjectCoordinator()
            || $isTlScopedView;

        $allocationUsers = collect();
        if ($canUserAllocate) {
            $allocationUsers = $isTlScopedView
                ? $this->availableTeamMembers($user)
                : User::query()
                    ->where('is_active', true)
                    ->when($user->company_id, fn($q) => $q->where('company_id', $user->company_id))
                    ->orderBy('name')
                    ->get(['id', 'name', 'email']);
        }

        $allPending = $this->visibleProjectsQuery($user)->get()
            ->filter(fn ($p) => $this->resolveBucketForUser($p, $user) === 'allocation_pending')
            ->values();

        $pendingProductsSummary = $allPending->groupBy(fn ($item) => (string) ($item->product_id ?: 0))
            ->map(function ($items, $productId) {
                $first = $items->first();
                $productName = $first->product_name ?: ($first->leadProduct?->product_name ?: 'Product');
                return [
                    'product_id'   => (int) $productId,
                    'product_name' => $productName,
                    'count'        => $items->count(),
                    'projects'     => $items->map(fn ($p) => [
                        'id'           => $p->id,
                        'product_name' => $p->product_name ?: 'Product',
                        'client_name'  => $p->client_name ?: ($p->lead?->contact_name ?: 'No Client'),
                        'company_name' => $p->company_name ?: ($p->lead?->company_name ?: ($p->client_name ?: 'No Company')),
                        'lead_id'      => $p->lead_id ? 'LD-' . $p->lead_id : '',
                        'date'         => optional($p->production_approval_reviewed_at ?: ($p->project_allocated_at ?: $p->created_at))->format('d M Y'),
                    ])->values()->all(),
                ];
            })->values();

        if ($isContributorScopedView) {
            // Unchanged from before this rewrite: the contributor card
            // always shows the computed fallback delivery date, not just
            // the raw column.
            $candidates = $candidates->map(function (ProductionInitiation $p) use ($deliveryDates) {
                $p->project_delivery_date = $deliveryDates->get($p->id);
                return $p;
            });

            $paged = $this->paginateCollection($candidates, $page, $perPage);

            return response()->json([
                'success' => true,
                'data' => array_merge([
                    'view_type'                => 'contributor',
                    'projects'                 => $paged->getCollection()->map(fn ($p) => $this->serializeProjectSummary($p))->values(),
                    'total'                    => $paged->total(),
                    'pagination'               => $this->paginationMeta($paged),
                    'filters'                  => $this->echoFilters($request),
                    'can_user_allocate'        => $canUserAllocate,
                    'allocation_users'         => $allocationUsers,
                    'pending_products_summary' => $pendingProductsSummary,
                    'department_tabs'          => $departmentTabs,
                    'bucket_categories'        => $bucketCategories,
                ], $optionLists),
            ]);
        }

        // TL / Admin view — bucket-based.
        $buckets = ['allocation_pending' => collect(), 'allocated' => collect()];
        foreach ($candidates as $initiation) {
            $b = $this->resolveBucketForUser($initiation, $user);
            if ($b) {
                $buckets[$b]->push($initiation);
            }
        }

        $validBucket  = array_key_exists($bucket, $buckets) ? $bucket : 'allocation_pending';
        $bucketCounts = [
            'allocation_pending' => $buckets['allocation_pending']->count(),
            'allocated'          => $buckets['allocated']->count(),
        ];

        $paged = $this->paginateCollection($buckets[$validBucket]->values(), $page, $perPage);

        return response()->json([
            'success' => true,
            'data' => array_merge([
                'view_type'                => $isTlScopedView ? 'tl' : 'admin',
                'selected_bucket'          => $validBucket,
                'bucket_counts'            => $bucketCounts,
                'projects'                 => $paged->getCollection()->map(fn ($p) => $this->serializeProjectSummary($p))->values(),
                'total'                    => $paged->total(),
                'pagination'               => $this->paginationMeta($paged),
                'filters'                  => $this->echoFilters($request),
                'can_user_allocate'        => $canUserAllocate,
                'allocation_users'         => $allocationUsers,
                'pending_products_summary' => $pendingProductsSummary,
                'department_tabs'          => $departmentTabs,
                'bucket_categories'        => $bucketCategories,
            ], $optionLists),
        ]);
    }

    /**
     * Applies every NEW filter that maps cleanly onto a real column or
     * relation as a genuine SQL WHERE clause on top of visibleProjectsQuery()
     * (which already scopes rows to what this user is allowed to see —
     * untouched, still the single source of truth for that). Existing
     * 'search'/'project_category' filters moved here from their old
     * in-memory Collection checks too, since both are equally
     * SQL-expressible.
     */
    private function applyDateTypeFilter(
        Collection $candidates,
        Collection $deliveryDates,
        string $dateType,
        string $deliveryFrom,
        string $deliveryTo,
        string $due
    ): Collection {
        if ($dateType === 'onboarding') {
            if ($deliveryFrom !== '' || $deliveryTo !== '') {
                $from = $this->parseFilterDate($deliveryFrom);
                $to   = $this->parseFilterDate($deliveryTo);
                return $candidates->filter(function (ProductionInitiation $p) use ($from, $to) {
                    $rawDate = $p->production_approval_reviewed_at ?: ($p->project_allocated_at ?: $p->created_at);
                    if (!$rawDate) {
                        return false;
                    }
                    $evalDate = Carbon::parse($rawDate)->startOfDay();
                    if ($from && $evalDate->lt($from->copy()->startOfDay())) {
                        return false;
                    }
                    if ($to && $evalDate->gt($to->copy()->endOfDay())) {
                        return false;
                    }
                    return true;
                })->values();
            }
            return $candidates;
        }

        return $this->filterByDeliveryAndDue($candidates, $deliveryDates, $deliveryFrom, $deliveryTo, $due);
    }

    private function buildDepartmentTabs(
        User $user,
        array $baseFilters,
        string $dateType,
        string $deliveryFrom,
        string $deliveryTo,
        string $due,
        bool $contributorMode,
        iterable $departments
    ): array {
        $filtersNoDept = $baseFilters;
        $filtersNoDept['department_id'] = '';
        $items = $this->buildFilteredProjectsQuery($user, $filtersNoDept)
            ->get()
            ->map(fn (ProductionInitiation $p) => $this->decorateProjectForUser($p, $user));
        $deliveryDates = $items->mapWithKeys(fn (ProductionInitiation $p) => [$p->id => $this->projectDeliveryDate($p)]);
        $items = $this->applyDateTypeFilter($items, $deliveryDates, $dateType, $deliveryFrom, $deliveryTo, $due);

        $countBuckets = function (Collection $bucketItems) use ($contributorMode, $user): array {
            if ($contributorMode) {
                return [
                    'total' => $bucketItems->count(),
                    'allocated' => $bucketItems->count(),
                    'pending' => 0,
                ];
            }
            $allocated = 0;
            $pending = 0;
            foreach ($bucketItems as $item) {
                $b = $this->resolveBucketForUser($item, $user);
                if ($b === 'allocated') {
                    $allocated++;
                } elseif ($b === 'allocation_pending') {
                    $pending++;
                }
            }
            return [
                'total' => $allocated + $pending,
                'allocated' => $allocated,
                'pending' => $pending,
            ];
        };

        $tabs = [
            array_merge(['id' => '', 'name' => 'All Departments'], $countBuckets($items)),
        ];

        $allowedDeptNames = ['designing', 'development', 'digital marketing'];
        $byDept = $items->groupBy(fn (ProductionInitiation $item) => (string) ($item->department_id ?: '0'));
        $activeDeptId = trim((string) ($baseFilters['department_id'] ?? ''));

        foreach ($departments as $dept) {
            $deptName = (string) ($dept['name'] ?? '');
            $deptId = (string) ($dept['id'] ?? '');
            if (!in_array(strtolower(trim($deptName)), $allowedDeptNames, true)) {
                continue;
            }
            $deptItems = $byDept->get($deptId, collect());
            $counts = $countBuckets($deptItems);
            if ($counts['total'] > 0 || $activeDeptId === $deptId) {
                $tabs[] = array_merge(['id' => $deptId, 'name' => $deptName], $counts);
            }
        }

        return $tabs;
    }

    private function buildBucketCategories(
        User $user,
        array $baseFilters,
        string $dateType,
        string $deliveryFrom,
        string $deliveryTo,
        string $due
    ): array {
        $filtersNoCat = $baseFilters;
        $filtersNoCat['project_category'] = '';
        $items = $this->buildFilteredProjectsQuery($user, $filtersNoCat)
            ->get()
            ->map(fn (ProductionInitiation $p) => $this->decorateProjectForUser($p, $user));
        $deliveryDates = $items->mapWithKeys(fn (ProductionInitiation $p) => [$p->id => $this->projectDeliveryDate($p)]);
        $items = $this->applyDateTypeFilter($items, $deliveryDates, $dateType, $deliveryFrom, $deliveryTo, $due);

        $countsByBucket = [
            'allocation_pending' => [],
            'allocated' => [],
        ];

        foreach ($items as $item) {
            $b = $this->resolveBucketForUser($item, $user);
            if (!$b || !isset($countsByBucket[$b])) {
                continue;
            }
            $catName = trim((string) ($item->product?->category?->name ?? '')) ?: 'Uncategorized';
            $countsByBucket[$b][$catName] = ($countsByBucket[$b][$catName] ?? 0) + 1;
        }

        $result = [];
        foreach ($countsByBucket as $bKey => $map) {
            $uncat = $map['Uncategorized'] ?? 0;
            unset($map['Uncategorized']);
            ksort($map, SORT_NATURAL | SORT_FLAG_CASE);
            if ($uncat > 0) {
                $map['Uncategorized'] = $uncat;
            }
            $list = [];
            foreach ($map as $name => $count) {
                $list[] = ['name' => $name, 'count' => $count];
            }
            $result[$bKey] = $list;
        }

        return $result;
    }

    private function buildFilteredProjectsQuery(User $user, array $filters): Builder
    {
        $query = $this->visibleProjectsQuery($user);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhereHas('lead', function ($lq) use ($search) {
                        $lq->where('contact_name', 'like', "%{$search}%")
                            ->orWhere('company_name', 'like', "%{$search}%")
                            ->orWhere('mobile_number', 'like', "%{$search}%");
                    });
            });
        }

        $productId = trim((string) ($filters['product_id'] ?? ''));
        if ($productId !== '' && is_numeric($productId)) {
            $query->where('product_id', (int) $productId);
        }

        $departmentId = trim((string) ($filters['department_id'] ?? ''));
        if ($departmentId !== '' && is_numeric($departmentId)) {
            $query->where('department_id', (int) $departmentId);
        }

        $category = trim((string) ($filters['project_category'] ?? ''));
        if ($category !== '') {
            if ($category === 'Uncategorized') {
                $query->where(function ($q) {
                    $q->whereDoesntHave('product')
                        ->orWhereHas('product', function ($pq) {
                            $pq->whereDoesntHave('category')
                                ->orWhereHas('category', fn ($cq) => $cq->whereNull('name')->orWhere('name', ''));
                        });
                });
            } else {
                $query->whereHas('product.category', fn ($q) => $q->where('name', $category));
            }
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && array_key_exists($status, self::EXECUTION_STATUSES)) {
            $query->where('project_execution_status', $status);
        }

        $employeeId = trim((string) ($filters['employee_id'] ?? ''));
        if ($employeeId !== '' && is_numeric($employeeId)) {
            $query->whereJsonContains('project_allocated_employee_user_ids', (int) $employeeId);
        }

        // Distinct from 'search' — a dedicated Customer-wise filter matching
        // only the company/client identity fields, not the product name too.
        $customer = trim((string) ($filters['customer'] ?? ''));
        if ($customer !== '') {
            $query->where(function ($q) use ($customer) {
                $q->where('company_name', 'like', "%{$customer}%")
                    ->orWhere('client_name', 'like', "%{$customer}%")
                    ->orWhereHas('lead', function ($lq) use ($customer) {
                        $lq->where('company_name', 'like', "%{$customer}%")
                            ->orWhere('contact_name', 'like', "%{$customer}%");
                    });
            });
        }

        $createdFrom = $this->parseFilterDate((string) ($filters['created_from'] ?? ''));
        if ($createdFrom) {
            $query->whereDate('created_at', '>=', $createdFrom->toDateString());
        }

        $createdTo = $this->parseFilterDate((string) ($filters['created_to'] ?? ''));
        if ($createdTo) {
            $query->whereDate('created_at', '<=', $createdTo->toDateString());
        }

        if (! empty($filters['my_projects'])) {
            $userId = $user->id;
            $query->where(function ($q) use ($userId) {
                $q->where('initiated_by', $userId)
                    ->orWhereJsonContains('project_allocated_tl_user_ids', $userId)
                    ->orWhereJsonContains('project_allocated_employee_user_ids', $userId);
            });
        }

        return $query;
    }

    /**
     * Delivery-date range and Due Date/Deadline-wise (upcoming / overdue /
     * completed) filtering deliberately stay in-memory rather than becoming
     * a whereDate() on the raw project_delivery_date column: projectDeliveryDate()
     * falls back to a *computed* date (approval/allocation date + working
     * days) whenever that column is null, and the existing contributor-view
     * delivery filter (and the dashboard's own date filter) already judge
     * projects by that computed fallback — filtering the raw column only
     * here would silently exclude/include different projects than every
     * other delivery-date-aware view in this same controller.
     */
    private function filterByDeliveryAndDue(Collection $projects, Collection $deliveryDates, string $deliveryFrom, string $deliveryTo, string $due): Collection
    {
        $from = $this->parseFilterDate($deliveryFrom);
        $to   = $this->parseFilterDate($deliveryTo);
        $due  = in_array($due, ['upcoming', 'overdue', 'completed'], true) ? $due : '';

        if (! $from && ! $to && $due === '') {
            return $projects;
        }

        return $projects->filter(function (ProductionInitiation $p) use ($deliveryDates, $from, $to, $due) {
            $d = $deliveryDates->get($p->id);

            if ($from || $to) {
                if (! $d) return false;
                if ($from && $d->lt($from)) return false;
                if ($to && $d->gt($to)) return false;
            }

            if ($due !== '') {
                $isDelivered = $p->project_execution_status === 'delivered';
                $isOverdue   = $d && $d->isPast() && ! $isDelivered;

                return match ($due) {
                    'completed' => $isDelivered,
                    'overdue'   => $isOverdue,
                    'upcoming'  => ! $isDelivered && ! $isOverdue && $d && $d->isFuture(),
                    default     => true,
                };
            }

            return true;
        })->values();
    }

    private function paginateCollection(Collection $items, int $page, int $perPage): LengthAwarePaginator
    {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage ?: 15));
        $slice   = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator($slice, $items->count(), $perPage, $page);
    }

    private function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
        ];
    }

    private function categoryOptions(Collection $projects): Collection
    {
        return $projects->map(fn ($p) => $p->product?->category?->name)
            ->filter()->unique()->sort()->values();
    }

    private function departmentOptions(): Collection
    {
        return Department::query()->orderBy('name')->get(['id', 'name']);
    }

    private function productOptions(): Collection
    {
        return Product::query()->orderBy('product_name')->get(['id', 'product_name as name']);
    }

    /**
     * Deliberately queried independently of buildFilteredProjectsQuery()'s
     * other filters (same as how the Product/Department option lists are
     * always the full set) so picking one filter doesn't shrink what's
     * offered in another — and only plucks the one JSON column needed
     * instead of hydrating full rows + relations.
     */
    private function employeeOptions(User $user): Collection
    {
        // ->get([...]) rather than ->pluck() — pluck() runs on the base
        // query builder and would return the raw unserialized column value
        // instead of respecting ProductionInitiation's `array` cast on this
        // column. setEagerLoads([]) strips visibleProjectsQuery()'s ->with()
        // relations back off again so this only ever selects the two
        // columns below, not the half-dozen relations that call normally
        // eager-loads for the full list response.
        $ids = $this->visibleProjectsQuery($user)
            ->setEagerLoads([])
            ->get(['id', 'project_allocated_employee_user_ids'])
            ->flatMap(fn ($p) => Arr::wrap($p->project_allocated_employee_user_ids))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $this->usersFromIds($ids);
    }

    private function echoFilters(Request $request): array
    {
        return [
            'search'           => (string) $request->query('search', ''),
            'product_id'       => (string) $request->query('product_id', ''),
            'department_id'    => (string) $request->query('department_id', ''),
            'project_category' => (string) $request->query('project_category', ''),
            'status'           => (string) $request->query('status', ''),
            'employee_id'      => (string) $request->query('employee_id', ''),
            'customer'         => (string) $request->query('customer', ''),
            'delivery_from'    => (string) $request->query('delivery_from', ''),
            'delivery_to'      => (string) $request->query('delivery_to', ''),
            'created_from'     => (string) $request->query('created_from', ''),
            'created_to'       => (string) $request->query('created_to', ''),
            'due'              => (string) $request->query('due', ''),
            'my_projects'      => $request->boolean('my_projects'),
            'quick_date'       => (string) $request->query('quick_date', ''),
            'date_type'        => (string) $request->query('date_type', 'delivery'),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /mobile/projects/{id}
    // ─────────────────────────────────────────────────────────────────────────
    public function show(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $user = auth()->user();
        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);
        $productionInitiation = $this->decorateProjectForUser($productionInitiation, $user);

        $projectUpdateCounts = $productionInitiation->projectUpdates()
            ->selectRaw('type, COUNT(*) as aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type');

        $selectedUpdateType = (string) $request->query('update_type', '');
        $selectedUpdateDate = (string) $request->query('update_date', '');

        $updatesQuery = $productionInitiation->projectUpdates()->with('createdBy:id,name');

        if (in_array($selectedUpdateType, ['production_update', 'welcome_call_update', 'meeting_update', 'weekly_update', 'timesheet'], true)) {
            $updatesQuery->where('type', $selectedUpdateType);
        } else {
            $selectedUpdateType = '';
        }
        if ($selectedUpdateDate !== '') {
            try {
                $updatesQuery->whereDate('created_at', Carbon::parse($selectedUpdateDate)->toDateString());
            } catch (\Throwable) {
                $selectedUpdateDate = '';
            }
        }

        $allocatedTlUsers    = $this->allocatedTlUsers($productionInitiation);
        $allocatedEmployees  = $this->allocatedEmployees(
            $productionInitiation,
            $this->shouldLimitToAssignedProjects($user) ? $user : null
        );
        $tlAllocationSummaries = $this->tlAllocationSummaries($productionInitiation);
        $projectDeliveryDate   = $this->projectDeliveryDate($productionInitiation);
        $updates               = $updatesQuery->latest('created_at')->get();

        // Testing tab data — only computed when the viewer is actually allowed
        // to see the tab, same short-circuit web's Blade does by wrapping the
        // whole panel in @if($canSeeTestingTab) rather than always querying it.
        $canSeeTestingTab = $this->canSeeTestingTab($productionInitiation, $user);
        $testingDetails = [];
        $testingBugs = [];
        $testingTlUsers = [];
        if ($canSeeTestingTab) {
            $testingDetails = $productionInitiation->testingDetails()
                ->with(['movedBy', 'testingTl'])
                ->latest()
                ->get()
                ->map(fn ($h) => $this->serializeHandoverDetail($h))
                ->values()
                ->all();

            $testingBugs = $productionInitiation->bugs()
                ->with('createdBy')
                ->latest()
                ->get()
                ->map(fn ($b) => $this->serializeBug($b))
                ->values()
                ->all();

            // Mirrors ProjectController::show()'s $testingTlUsers derivation
            // exactly: prefer users in a Testing-flavored department/role,
            // fall back to any TL-like/admin user if none exist.
            $testingTlUsers = User::with(['roles.department', 'branch'])
                ->where('is_active', true)
                ->get()
                ->filter(function ($u) {
                    $deptNames = strtolower($u->roles->map(fn ($r) => $r->department?->name)->filter()->implode(' '));
                    $roleNames = strtolower($u->roles->implode('display_name', ' ') . ' ' . $u->roles->implode('name', ' '));
                    return str_contains($deptNames, 'testing') || str_contains($roleNames, 'testing');
                })
                ->values();

            if ($testingTlUsers->isEmpty()) {
                $testingTlUsers = User::with(['roles.department', 'branch'])
                    ->where('is_active', true)
                    ->get()
                    ->filter(fn ($u) => $u->hasTlLikeRole() || $u->isSuperAdmin() || $u->isCompanyAdmin())
                    ->values();
            }

            $testingTlUsers = $testingTlUsers
                ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'role_display' => $u->role_display_name])
                ->values()
                ->all();
        }

        // ── Prospect tab visibility & data (mirrors web show.blade.php 372-391) ──
        $canSeeProspectTab = $this->canSeeProspectTab($productionInitiation, $user);
        $formExpiryDate = $productionInitiation->getFormExpiryDate();
        $prospectExpectedDate = $productionInitiation->expected_date
            ?? $productionInitiation->leadProduct?->closure_date
            ?? ($formExpiryDate ? $formExpiryDate->toDateString() : null)
            ?? $productionInitiation->project_delivery_date;
        $prospectExpectedValue = $productionInitiation->expected_value !== null
            ? (float) $productionInitiation->expected_value
            : ($productionInitiation->leadProduct?->expected_value !== null
                ? (float) $productionInitiation->leadProduct->expected_value
                : ((float)($productionInitiation->leadProduct?->total_price ?? $productionInitiation->lead_budget_amount ?? 0) ?: null));
        $prospectExpectedDateFormatted  = $prospectExpectedDate
            ? Carbon::parse($prospectExpectedDate)->format('d M Y')
            : null;
        $prospectExpectedValueFormatted = $prospectExpectedValue !== null
            ? '₹' . number_format($prospectExpectedValue, 2)
            : null;
        // Product / Service & Client Details for the tab
        $prospectProductName   = $productionInitiation->product_name
            ?: ($productionInitiation->leadProduct?->product_name ?? null);
        $prospectDepartment    = optional($productionInitiation->department)->name ?? null;
        $prospectClientName    = $productionInitiation->client_name
            ?: (optional($productionInitiation->lead)->contact_name ?? null);
        $prospectCompanyName   = $productionInitiation->company_name
            ?: (optional($productionInitiation->lead)->company_name ?? null);
        // Relative time for expected closure date
        $prospectRelativeTime = $this->prospectRelativeTime($prospectExpectedDate);

        return response()->json([
            'success' => true,
            'data' => [
                'project'              => $this->serializeProjectDetail($productionInitiation, $projectDeliveryDate, $user),
                'can_allocate'         => $this->canAllocateTl($productionInitiation, $user),
                'can_allocate_employees' => $this->canAllocateEmployees($productionInitiation, $user),
                'can_manage_schedule'  => $this->canManageProjectSchedule($productionInitiation, $user),
                'is_tl_scoped_view'    => $this->shouldLimitToAssignedProjects($user),
                'is_assigned_tl'       => $this->isAssignedTlForProject($productionInitiation, $user),
                'allocated_tl_users'   => $allocatedTlUsers,
                'tl_allocation_summaries' => $this->serializeTlAllocationSummaries($tlAllocationSummaries),
                'allocated_employees'  => $allocatedEmployees,
                'available_tl_users'   => $this->canAllocateTl($productionInitiation, $user)
                    ? $this->availableTlUsers()
                    : [],
                'team_members'         => $this->canAllocateEmployees($productionInitiation, $user)
                    ? $this->availableTeamMembers($user)
                    : [],
                'project_updates'      => $updates->map(fn($u) => $this->serializeUpdate($u))->values(),
                'update_counts'        => $projectUpdateCounts,
                'selected_update_type' => $selectedUpdateType,
                'selected_update_date' => $selectedUpdateDate,
                'can_approve_content_calendar' => $this->isContentCalendarDept($productionInitiation)
                    && $user->belongsToDesigningDepartment()
                    && ! $productionInitiation->content_calendar_approved,
                'testing_details' => $testingDetails,
                'bugs'            => $testingBugs,
                'testing_tl_users' => $testingTlUsers,
                'can_add_bug'     => $user && (
                    $user->belongsToTestingDepartment() ||
                    $user->hasTestingLikeRole() ||
                    $user->isSuperAdmin() ||
                    $user->isCompanyAdmin()
                ),
                // ── Prospect tab ──────────────────────────────────────────────
                'can_see_prospect_tab'            => $canSeeProspectTab,
                'prospect_expected_date'          => $prospectExpectedDate,
                'prospect_expected_date_formatted' => $prospectExpectedDateFormatted,
                'prospect_expected_date_relative' => $prospectRelativeTime,
                'prospect_expected_value'         => $prospectExpectedValue,
                'prospect_expected_value_formatted' => $prospectExpectedValueFormatted,
                'prospect_product_name'           => $prospectProductName,
                'prospect_department'             => $prospectDepartment,
                'prospect_client_name'            => $prospectClientName,
                'prospect_company_name'           => $prospectCompanyName,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /mobile/projects/{id}/prospect   (update prospect details)
    // ─────────────────────────────────────────────────────────────────────────
    public function updateProspect(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $user = auth()->user();
        $canManageProspect = $this->canSeeProspectTab($productionInitiation, $user);

        if (! $canManageProspect) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only CST team, CBO, and Project Coordinator can update prospect details.',
            ], 403);
        }

        $validated = $request->validate([
            'expected_date'  => ['nullable', 'date'],
            'expected_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        $expectedDate  = ! empty($validated['expected_date'])
            ? Carbon::parse($validated['expected_date'])->toDateString()
            : null;
        $expectedValue = isset($validated['expected_value'])
            && $validated['expected_value'] !== ''
            && $validated['expected_value'] !== null
            ? (float) $validated['expected_value']
            : null;

        $productionInitiation->update([
            'expected_date'  => $expectedDate,
            'expected_value' => $expectedValue,
        ]);

        if ($productionInitiation->leadProduct) {
            $productionInitiation->leadProduct->update([
                'closure_date'   => $expectedDate,
                'expected_value' => $expectedValue,
            ]);
        }

        return response()->json([
            'success'                   => true,
            'message'                   => 'Prospect details updated successfully.',
            'expected_date'             => $expectedDate,
            'expected_date_formatted'   => $expectedDate ? Carbon::parse($expectedDate)->format('d M Y') : null,
            'expected_value'            => $expectedValue,
            'expected_value_formatted'  => $expectedValue !== null ? '₹' . number_format($expectedValue, 2) : null,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /mobile/projects/{id}/allocate   (TL allocation)
    // ─────────────────────────────────────────────────────────────────────────
    public function allocate(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $user = auth()->user();
        if (! $this->canAllocateTl($productionInitiation, $user)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'tl_user_ids'   => ['required', 'array', 'min:1'],
            'tl_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $selectedTlIds = $this->availableTlUsers()
            ->pluck('id')
            ->intersect(collect($validated['tl_user_ids'])->map(fn($id) => (int) $id))
            ->values()
            ->all();

        if ($selectedTlIds === []) {
            return response()->json(['success' => false, 'message' => 'Please select at least one valid TL user.'], 422);
        }

        $existingTlAllocations = $this->tlEmployeeAllocations($productionInitiation);
        $tlAllocations = collect($selectedTlIds)
            ->mapWithKeys(function (int $tlUserId) use ($existingTlAllocations) {
                $existing = $existingTlAllocations->get((string) $tlUserId, []);
                return [
                    (string) $tlUserId => $this->normalizeTlEmployeeAllocation([
                        'tl_user_id'       => $tlUserId,
                        'status'           => $existing['status'] ?? 'allocation_pending',
                        'allocated_at'     => $existing['allocated_at'] ?? null,
                        'allocated_by'     => $existing['allocated_by'] ?? null,
                        'employee_user_ids' => $existing['employee_user_ids'] ?? [],
                    ]),
                ];
            })
            ->all();

        $productionInitiation->update([
            'project_allocation_status'    => 'allocated',
            'project_allocated_at'         => Carbon::now(),
            'project_allocated_by'         => $user->id,
            'project_allocated_tl_user_ids' => $selectedTlIds,
            'tl_employee_allocations'      => $tlAllocations,
            ...$this->summarizeTlEmployeeAllocations($tlAllocations),
        ]);
        $this->syncProductionCountReportAllocation($productionInitiation->fresh(), $user->id);

        try {
            app(ProductionUpdateRecorder::class)->recordTlAllocation(
                $productionInitiation->fresh(),
                $selectedTlIds,
                $user
            );
        } catch (\Throwable $e) {
            Log::error('Failed to record TL allocation update: ' . $e->getMessage());
        }

        $this->notifications->notifyMany(
            User::query()->whereIn('id', $selectedTlIds)->where('is_active', true)->get(),
            'projects',
            'project_tl_allocated',
            [
                'title' => 'New Project Allocation',
                'message' => 'You were allocated as TL for ' . ($productionInitiation->product_name ?? 'a project') . '.',
                'detail' => $productionInitiation->company_name ?? $productionInitiation->lead?->company_name,
                'action_url' => route('projects.show', $productionInitiation),
                'priority' => 'medium',
                'request_type' => 'project_allocation',
                'request_id' => $productionInitiation->id,
                'actor_name' => $user->name,
                'status' => 'allocated',
            ]
        );

        try {
            $productionInitiation->loadMissing(['lead.branch', 'leadProduct', 'department']);
            $allocatedTls = User::whereIn('id', $selectedTlIds)
                ->where('is_active', true)
                ->whereNotNull('email')
                ->get();
            $tlEmails = $allocatedTls->pluck('email')->filter()->unique()->values()->all();

            if (!empty($tlEmails)) {
                $allocatedBy = auth()->user();
                Mail::send('emails.tl_allocation', [
                    'initiation' => $productionInitiation,
                    'lead' => $productionInitiation->lead,
                    'leadProduct' => $productionInitiation->leadProduct,
                    'departmentName' => $productionInitiation->department?->name ?? 'Production',
                    'allocatedBy' => $allocatedBy,
                    'allocatedTls' => $allocatedTls,
                ], function ($message) use ($tlEmails, $productionInitiation) {
                    $message->to($tlEmails)
                        ->subject('New Project TL Allocation - Lead #' . $productionInitiation->lead_id . ' (' . ($productionInitiation->product_name ?: 'Product') . ')');
                });
            }
        } catch (\Throwable $e) {
            Log::error('Failed sending TL Allocation email: ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'Project allocated to TL successfully and notification email sent to allocated Team Lead(s).']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /mobile/projects/{id}/employee-allocate
    // ─────────────────────────────────────────────────────────────────────────
    public function allocateEmployees(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $user = auth()->user();
        if (! $this->canAllocateEmployees($productionInitiation, $user)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'employee_user_ids'   => ['required', 'array', 'min:1'],
            'employee_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $selectedEmployeeIds = $this->availableTeamMembers($user)
            ->pluck('id')
            ->intersect(collect($validated['employee_user_ids'])->map(fn($id) => (int) $id))
            ->values()
            ->all();

        if ($selectedEmployeeIds === []) {
            return response()->json(['success' => false, 'message' => 'Please select at least one valid employee.'], 422);
        }

        $tlAllocations = $this->tlEmployeeAllocations($productionInitiation);
        $tlAllocations->put((string) $user->id, $this->normalizeTlEmployeeAllocation([
            'tl_user_id'       => $user->id,
            'status'           => 'allocated',
            'allocated_at'     => Carbon::now()->toDateTimeString(),
            'allocated_by'     => $user->id,
            'employee_user_ids' => $selectedEmployeeIds,
        ]));

        $productionInitiation->update([
            'tl_employee_allocations' => $tlAllocations->all(),
            ...$this->summarizeTlEmployeeAllocations($tlAllocations->all()),
        ]);
        $this->syncProductionCountReportAllocation($productionInitiation->fresh(), $user->id);

        try {
            app(ProductionUpdateRecorder::class)->recordTeamAllocation(
                $productionInitiation->fresh(),
                $selectedEmployeeIds,
                $user
            );
        } catch (\Throwable $e) {
            Log::error('Failed to record team allocation update: ' . $e->getMessage());
        }

        $this->notifications->notifyMany(
            User::query()->whereIn('id', $selectedEmployeeIds)->where('is_active', true)->get(),
            'projects',
            'project_employee_allocated',
            [
                'title' => 'New Project Allocation',
                'message' => 'You were assigned to ' . ($productionInitiation->product_name ?? 'a project') . '.',
                'detail' => $productionInitiation->company_name ?? $productionInitiation->lead?->company_name,
                'action_url' => route('projects.show', $productionInitiation),
                'priority' => 'medium',
                'request_type' => 'project_allocation',
                'request_id' => $productionInitiation->id,
                'actor_name' => $user->name,
                'status' => 'allocated',
            ]
        );

        try {
            $productionInitiation->loadMissing(['lead.branch', 'leadProduct', 'department']);
            $allocatedEmployees = User::whereIn('id', $selectedEmployeeIds)
                ->where('is_active', true)
                ->whereNotNull('email')
                ->get();
            $empEmails = $allocatedEmployees->pluck('email')->filter()->unique()->values()->all();

            if (!empty($empEmails)) {
                $allocatedBy = auth()->user();
                Mail::send('emails.team_allocation', [
                    'initiation' => $productionInitiation,
                    'lead' => $productionInitiation->lead,
                    'leadProduct' => $productionInitiation->leadProduct,
                    'departmentName' => $productionInitiation->department?->name ?? 'Production',
                    'allocatedBy' => $allocatedBy,
                    'allocatedEmployees' => $allocatedEmployees,
                ], function ($message) use ($empEmails, $productionInitiation) {
                    $message->to($empEmails)
                        ->subject('New Team Project Assignment - Lead #' . $productionInitiation->lead_id . ' (' . ($productionInitiation->product_name ?: 'Product') . ')');
                });
            }
        } catch (\Throwable $e) {
            Log::error('Failed sending Team Allocation email: ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'Employees allocated successfully and notification email sent to assigned team members.']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /mobile/projects/bulk-allocate
    // ─────────────────────────────────────────────────────────────────────────
    public function bulkAllocate(Request $request): JsonResponse
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();
        $isTlScopedView = $this->shouldLimitToAssignedProjects($user);

        $canUserAllocate = $isAdminLike
            || ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole()))
            || $user->isDigitalMarketingTl()
            || $user->isDevelopmentProjectCoordinator()
            || $isTlScopedView;

        if (! $canUserAllocate) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to perform bulk allocation.'], 403);
        }

        $validated = $request->validate([
            'user_id'          => ['required', 'integer', 'exists:users,id'],
            'project_ids'      => ['required', 'array', 'min:1'],
            'project_ids.*'    => ['integer', 'exists:production_initiations,id'],
            'allocation_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $assignedUserId = (int) $validated['user_id'];
        $assignedUser   = User::findOrFail($assignedUserId);
        $projectIds     = collect($validated['project_ids'])->map(fn ($id) => (int) $id)->unique()->values();

        $projects = $this->visibleProjectsQuery($user)
            ->whereIn('id', $projectIds)
            ->get();

        if ($projects->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No eligible projects found to allocate.'], 422);
        }

        $allocatedCount = 0;
        DB::transaction(function () use ($projects, $user, $assignedUserId, $assignedUser, $isTlScopedView, &$allocatedCount, $validated) {
            $isAssignedUserTl = $this->isUserTl($assignedUser) || $assignedUser->hasTlLikeRole();

            foreach ($projects as $project) {
                if ($isTlScopedView) {
                    $tlAllocations = $this->tlEmployeeAllocations($project);
                    $tlAllocations->put((string) $user->id, $this->normalizeTlEmployeeAllocation([
                        'tl_user_id'        => $user->id,
                        'status'            => 'allocated',
                        'allocated_at'      => Carbon::now()->toDateTimeString(),
                        'allocated_by'      => $user->id,
                        'employee_user_ids' => [$assignedUserId],
                    ]));
                    $allocationSummary = $this->summarizeTlEmployeeAllocations($tlAllocations->all());

                    $project->update([
                        'tl_employee_allocations' => $tlAllocations->all(),
                        ...$allocationSummary,
                    ]);
                    $this->syncProductionCountReportAllocation($project->fresh(), $user->id);

                    try {
                        app(ProductionUpdateRecorder::class)->recordTeamAllocation(
                            $project->fresh(),
                            [$assignedUserId],
                            $user
                        );
                    } catch (\Throwable $e) {}
                } else {
                    // Admin / Coordinator / Manager level allocation
                    $existingTlAllocations = $this->tlEmployeeAllocations($project);

                    if ($isAssignedUserTl) {
                        $selectedTlIds = collect(Arr::wrap($project->project_allocated_tl_user_ids))
                            ->push($assignedUserId)
                            ->unique()
                            ->values()
                            ->all();

                        $existingAllocation = $existingTlAllocations->get((string) $assignedUserId, []);
                        $tlAllocations = collect($selectedTlIds)->mapWithKeys(function (int $tlId) use ($existingTlAllocations) {
                            $ex = $existingTlAllocations->get((string) $tlId, []);
                            return [
                                (string) $tlId => $this->normalizeTlEmployeeAllocation([
                                    'tl_user_id'        => $tlId,
                                    'status'            => $ex['status'] ?? 'allocation_pending',
                                    'allocated_at'      => $ex['allocated_at'] ?? null,
                                    'allocated_by'      => $ex['allocated_by'] ?? null,
                                    'employee_user_ids' => $ex['employee_user_ids'] ?? [],
                                ]),
                            ];
                        })->all();

                        $project->update([
                            'project_allocation_status'    => 'allocated',
                            'project_allocated_at'         => Carbon::now(),
                            'project_allocated_by'         => $user->id,
                            'project_allocated_tl_user_ids' => $selectedTlIds,
                            'tl_employee_allocations'      => $tlAllocations,
                            ...$this->summarizeTlEmployeeAllocations($tlAllocations),
                        ]);
                        $this->syncProductionCountReportAllocation($project->fresh(), $user->id);

                        try {
                            app(ProductionUpdateRecorder::class)->recordTlAllocation(
                                $project->fresh(),
                                $selectedTlIds,
                                $user
                            );
                        } catch (\Throwable $e) {}
                    } else {
                        // Direct employee allocation
                        $allocatedEmployees = collect(Arr::wrap($project->project_allocated_employee_user_ids))
                            ->push($assignedUserId)
                            ->unique()
                            ->values()
                            ->all();

                        $project->update([
                            'project_allocation_status'           => 'allocated',
                            'project_allocated_at'                => Carbon::now(),
                            'project_allocated_by'                => $user->id,
                            'employee_allocation_status'          => 'allocated',
                            'employee_allocated_at'               => Carbon::now(),
                            'employee_allocated_by'               => $user->id,
                            'project_allocated_employee_user_ids' => $allocatedEmployees,
                        ]);
                        $this->syncProductionCountReportAllocation($project->fresh(), $user->id);

                        try {
                            app(ProductionUpdateRecorder::class)->recordTeamAllocation(
                                $project->fresh(),
                                [$assignedUserId],
                                $user
                            );
                        } catch (\Throwable $e) {}
                    }
                }

                if (! empty($validated['allocation_notes'])) {
                    try {
                        ProjectUpdate::create([
                            'production_initiation_id' => $project->id,
                            'type'    => 'production_update',
                            'content' => "Bulk Allocated to {$assignedUser->name}.\nNotes: " . $validated['allocation_notes'],
                            'created_by' => $user->id,
                        ]);
                    } catch (\Throwable $e) {}
                }

                $allocatedCount++;
            }
        });

        try {
            $this->notifications->notify(
                $assignedUser,
                'projects',
                'project_bulk_allocated',
                [
                    'title'        => 'Bulk Project Allocation',
                    'message'      => "You have been allocated to {$allocatedCount} projects by {$user->name}.",
                    'priority'     => 'medium',
                    'request_type' => 'project_allocation',
                    'actor_name'   => $user->name,
                    'status'       => 'allocated',
                ]
            );
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => true,
            'message' => "Successfully allocated {$allocatedCount} project(s) to {$assignedUser->name}.",
            'data'    => [
                'allocated_count' => $allocatedCount,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /mobile/projects/{id}/schedule
    // ─────────────────────────────────────────────────────────────────────────
    public function updateSchedule(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $user = auth()->user();
        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);

        if (! $this->canManageProjectSchedule($productionInitiation, $user)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'project_delivery_date'    => ['nullable', 'date'],
            'project_execution_status' => ['required', 'in:ontrack,hold,delivered,lost'],
        ]);

        $oldDeliveryDate = $productionInitiation->project_delivery_date;
        $oldStatus       = $productionInitiation->project_execution_status;
        $newDeliveryDate = $validated['project_delivery_date'] ?: null;
        $newStatus       = $validated['project_execution_status'];

        $changes = [];
        $oldDateStr = $oldDeliveryDate ? Carbon::parse($oldDeliveryDate)->toDateString() : 'None';
        $newDateStr = $newDeliveryDate ? Carbon::parse($newDeliveryDate)->toDateString() : 'None';
        if ($oldDateStr !== $newDateStr) {
            $changes[] = "Delivery Date updated from <strong>{$oldDateStr}</strong> to <strong>{$newDateStr}</strong>";
        }
        if ($oldStatus !== $newStatus) {
            $changes[] = 'Project Status updated from <strong>' . ucfirst($oldStatus ?: 'None') . '</strong> to <strong>' . ucfirst($newStatus) . '</strong>';
        }

        $productionInitiation->update([
            'project_delivery_date'    => $newDeliveryDate,
            'project_execution_status' => $newStatus,
        ]);

        if (count($changes) > 0) {
            $productionInitiation->projectUpdates()->create([
                'type'       => 'schedule_history',
                'content'    => implode('<br>', $changes),
                'created_by' => $user->id,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Schedule updated successfully.']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PATCH /mobile/projects/timesheets/{timesheet}/status
    //
    //  Upgraded to the NEW web flow (App\Http\Controllers\ProjectController::
    //  updateTimesheetStatus()): 3-way status (adds 'ongoing'), accepts an
    //  optional day_closing_update/poster_count/video_count alongside the
    //  status change (mirrors the web "View Timesheets" modal's combined
    //  Add/Edit Closing Update + status-select flow), and gates status
    //  changes on a non-empty, non-placeholder closing update exactly like
    //  web does. Permission check widened from the old "owner or super
    //  admin only" rule to owner/admin-like/TL-like, matching web.
    // ─────────────────────────────────────────────────────────────────────────
    public function updateTimesheetStatus(Request $request, ProjectTimesheet $timesheet): JsonResponse
    {
        $user = auth()->user();
        if ($timesheet->user_id !== $user->id && ! $user->hasAdminLikeRole() && ! $user->hasTlLikeRole()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'status'             => ['nullable', 'string', 'in:pending,ongoing,completed'],
            'day_closing_update' => ['nullable', 'string'],
            'poster_count'       => ['nullable', 'integer', 'min:0'],
            'video_count'        => ['nullable', 'integer', 'min:0'],
            'attachments'        => ['nullable', 'array'],
            'attachments.*'      => ['nullable', 'file', 'max:25600'],
            'removed_attachments'   => ['nullable', 'array'],
            'removed_attachments.*' => ['nullable', 'string'],
        ], [
            'attachments.*.max' => 'Each attached file must not exceed 25MB.',
        ]);

        $updateData = [];
        if (isset($validated['status'])) {
            $closingUpdate = isset($validated['day_closing_update'])
                ? trim((string) $validated['day_closing_update'])
                : trim((string) $timesheet->day_closing_update);

            if ($closingUpdate === '' || str_starts_with($closingUpdate, "Assigned Task:\n")) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please add a Day Closing Update before changing the status.',
                ], 422);
            }
            $updateData['status'] = $validated['status'];
        }
        if (isset($validated['day_closing_update'])) {
            $updateData['day_closing_update'] = $validated['day_closing_update'];
        }
        if (isset($validated['poster_count'])) {
            $updateData['poster_count'] = (int) $validated['poster_count'];
        }
        if (isset($validated['video_count'])) {
            $updateData['video_count'] = (int) $validated['video_count'];
        }

        // Handle attachment modifications
        $existing = is_array($timesheet->attachments) ? $timesheet->attachments : [];
        $attachmentsModified = false;

        if (!empty($validated['removed_attachments'])) {
            $removed = (array) $validated['removed_attachments'];
            $existing = array_values(array_filter($existing, function ($item) use ($removed) {
                $p = is_array($item) ? ($item['path'] ?? '') : (string) $item;
                return !in_array($p, $removed, true);
            }));
            $attachmentsModified = true;
        }

        if ($request->hasFile('attachments')) {
            $files = $request->file('attachments');
            if (! is_array($files)) {
                $files = [$files];
            }
            $targetDir = public_path('uploads/timesheets');
            if (! file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            foreach ($files as $file) {
                if ($file && $file->isValid()) {
                    $origName = $file->getClientOriginalName();
                    $fileSize = $file->getSize();
                    $mimeType = $file->getClientMimeType();
                    $ext = $file->getClientOriginalExtension() ?: pathinfo($origName, PATHINFO_EXTENSION);
                    $fileName = time() . '_' . \Illuminate\Support\Str::random(8) . ($ext ? '.' . strtolower($ext) : '');
                    $file->move($targetDir, $fileName);

                    $existing[] = [
                        'path' => 'uploads/timesheets/' . $fileName,
                        'name' => $origName,
                        'size' => $fileSize ?: (file_exists($targetDir . '/' . $fileName) ? filesize($targetDir . '/' . $fileName) : 0),
                        'mime_type' => $mimeType,
                    ];
                    $attachmentsModified = true;
                }
            }
        }

        if ($attachmentsModified) {
            $updateData['attachments'] = $existing;
        }

        if (! empty($updateData)) {
            $timesheet->update($updateData);

            if (! empty($updateData['day_closing_update'])) {
                ProjectUpdate::create([
                    'production_initiation_id' => $timesheet->production_initiation_id,
                    'type'       => 'timesheet',
                    'content'    => 'Timesheet Date: ' . optional($timesheet->timesheet_date)->format('d M Y') . "\nUpdate:\n" . $updateData['day_closing_update'],
                    'created_by' => $user->id,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Timesheet updated successfully.',
            'data' => $this->serializeTimesheet($timesheet->refresh()),
        ]);
    }

    public function storeQuickUpdate(Request $request): JsonResponse
    {
        $user = auth()->user();
        abort_unless($this->canQuickAddProductionUpdate($user), 403);

        $validated = $request->validate([
            'production_initiation_id' => ['required', 'integer'],
            'type' => ['required', 'in:production_update,welcome_call_update,meeting_update,weekly_update'],
            'content' => ['required', 'string'],
        ]);

        $productionInitiation = $this->visibleProjectsQuery($user)
            ->whereKey($validated['production_initiation_id'])
            ->get()
            ->first(fn(ProductionInitiation $project) => $this->isDevelopmentProject($project));

        abort_unless($productionInitiation, 404);

        $update = $productionInitiation->projectUpdates()->create([
            'type' => $validated['type'],
            'content' => $validated['content'],
            'created_by' => $user->id,
        ]);
        $update->load('createdBy:id,name');

        return response()->json([
            'success' => true,
            'message' => 'Project update added successfully.',
            'data' => $this->serializeUpdate($update),
        ], 201);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /mobile/projects/{id}/updates
    // ─────────────────────────────────────────────────────────────────────────
    public function storeUpdate(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $user = auth()->user();
        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);

        $validated = $request->validate([
            'type'    => ['required', 'in:production_update,welcome_call_update,meeting_update,weekly_update'],
            'content' => ['required', 'string'],
        ]);

        $update = $productionInitiation->projectUpdates()->create([
            'type'       => $validated['type'],
            'content'    => $validated['content'],
            'created_by' => $user->id,
        ]);

        $update->load('createdBy:id,name');

        return response()->json([
            'success' => true,
            'message' => 'Update added successfully.',
            'data'    => $this->serializeUpdate($update),
        ], 201);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /mobile/projects/timesheets
    //
    //  Upgraded to the NEW web flow (App\Http\Controllers\ProjectController::
    //  timesheets()): grouped-by-date+user response (was a flat list),
    //  Department + Employee filters added, assigned_task_desc/
    //  user_closing_update split added (joins ProductionTask, mirroring
    //  web's Task<->Timesheet linkage in the read path too, not just on
    //  create). Unlike web, grouping+pagination happens at the DB level —
    //  see the distinct-group-keys-first approach below — instead of
    //  loading every matching row into memory and paginating in PHP.
    // ─────────────────────────────────────────────────────────────────────────
    public function timesheets(Request $request): JsonResponse
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();

        $visibility = app(\App\Services\DataVisibilityService::class);
        $mappedIds = $visibility->descendantUserIds($user);
        $directManagedIds = $user->managedUsers()->pluck('users.id');
        $allMappedIds = $mappedIds->merge($directManagedIds)->push($user->id)->unique()->filter()->map(fn($id) => (int) $id)->values();

        $managedUsers = User::whereIn('id', $allMappedIds->reject(fn($id) => (int) $id === (int) $user->id))
            ->where('users.user_status', 'active')
            ->orderBy('name')
            ->get(['users.id', 'users.name']);
        $hasMappedUsers = $managedUsers->isNotEmpty();
        $canViewTeamTimesheets = $isAdminLike || $hasMappedUsers || $user->hasTlLikeRole();

        $allUsers = $isAdminLike
            ? User::where('user_status', 'active')->orderBy('name')->get(['id', 'name'])
            : ($hasMappedUsers ? collect([$user])->concat($managedUsers)->unique('id')->values() : collect([$user]));

        $departments = ($isAdminLike || $user->isDevelopmentProjectCoordinator())
            ? ($user->isDevelopmentProjectCoordinator()
                ? Department::whereRaw('LOWER(name) LIKE ?', ['%develop%'])->orderBy('name')->get(['id', 'name'])
                : Department::orderBy('name')->get(['id', 'name']))
            : $user->roles()->with('department')->get()->pluck('department')->filter()->unique('id')->values();

        if (! $isAdminLike && $departments->isEmpty()) {
            if ($user->belongsToDesigningDepartment()) {
                $departments = Department::whereRaw('LOWER(name) LIKE ?', ['%design%'])->orderBy('name')->get(['id', 'name']);
            } elseif ($user->belongsToDigitalMarketingDepartment()) {
                $departments = Department::whereRaw('LOWER(name) LIKE ?', ['%digital%'])->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])->orderBy('name')->get(['id', 'name']);
            } elseif ($user->belongsToSalesDepartment()) {
                $departments = Department::whereRaw('LOWER(name) LIKE ?', ['%sales%'])->orderBy('name')->get(['id', 'name']);
            }
        }

        $selectedDepartmentId = trim((string) $request->query('filter_department_id', ''));

        $assignedProjectsQuery = $isAdminLike
            ? ProductionInitiation::query()->with($this->projectRelations())->whereIn('production_approval_status', ['approval', 'approved'])->latest('production_approval_reviewed_at')
            : $this->timesheetProjectsQuery($user);

        if ($selectedDepartmentId !== '') {
            $assignedProjectsQuery->where('department_id', (int) $selectedDepartmentId);
        }

        $assignedProjects = $assignedProjectsQuery
            ->get()
            ->map(function (ProductionInitiation $p) {
                $p->timesheet_delivery_date = $this->projectDeliveryDate($p)?->toDateString();
                $p->resolved_product_name = $p->product_name ?: ($p->leadProduct?->product_name ?: 'Product');
                $p->resolved_company_name = trim($p->company_name ?: ($p->lead?->company_name ?: ($p->client_name ?: ($p->lead?->contact_name ?: 'No Company'))));
                return $p;
            });

        $uniqueLeads = $assignedProjects->groupBy('lead_id')->map(function ($projects) {
            $firstProj = $projects->first();
            return [
                'lead_id'         => $firstProj->lead_id,
                'lead_display_id' => $firstProj->lead_id ? 'LD-' . str_pad((string) $firstProj->lead_id, 4, '0', STR_PAD_LEFT) : null,
                'company_name'    => $firstProj->resolved_company_name ?: 'No Company',
                'department_id'   => $firstProj->department_id,
            ];
        })->values();

        $filters = [
            'filter_date_from'      => trim((string) $request->query('filter_date_from', '')),
            'filter_date_to'        => trim((string) $request->query('filter_date_to', '')),
            'filter_lead_id'        => trim((string) $request->query('filter_lead_id', '')),
            'filter_project_id'     => trim((string) $request->query('filter_project_id', '')),
            'filter_status'         => trim((string) $request->query('filter_status', '')),
            'filter_user_id'        => trim((string) $request->query('filter_user_id', '')),
            'filter_department_id'  => $selectedDepartmentId,
            'filter_department'     => strtolower(trim((string) $request->query('filter_department', ''))),
        ];

        $filterDepartment = $filters['filter_department'];
        $isCompanyAdmin = (bool) ($user && ($user->isCompanyAdmin() || $user->isSuperAdmin() || $user->hasAdminLikeRole()));

        $accessibleUserIds = $isAdminLike ? null : $allMappedIds->all();

        $applyFilters = function ($query) use ($filters, $isAdminLike, $accessibleUserIds) {
            if (! $isAdminLike) {
                $query->whereIn('user_id', $accessibleUserIds);
            }
            if ($filters['filter_date_from'] !== '') {
                try {
                    $query->whereDate('timesheet_date', '>=', Carbon::parse($filters['filter_date_from'])->toDateString());
                } catch (\Throwable) {
                }
            }
            if ($filters['filter_date_to'] !== '') {
                try {
                    $query->whereDate('timesheet_date', '<=', Carbon::parse($filters['filter_date_to'])->toDateString());
                } catch (\Throwable) {
                }
            }
            if ($filters['filter_lead_id'] !== '') {
                $query->whereHas('project', fn ($q) => $q->where('lead_id', (int) $filters['filter_lead_id']));
            }
            if ($filters['filter_project_id'] !== '') {
                $query->where('production_initiation_id', (int) $filters['filter_project_id']);
            }
            if ($filters['filter_status'] !== '') {
                $query->where('status', $filters['filter_status']);
            }
            if ($filters['filter_user_id'] !== '') {
                $targetUserId = (int) $filters['filter_user_id'];
                if ($isAdminLike || in_array($targetUserId, $accessibleUserIds ?? [], true)) {
                    $query->where('user_id', $targetUserId);
                }
            }
            if ($filters['filter_department_id'] !== '') {
                $query->whereHas('project', fn ($q) => $q->where('department_id', (int) $filters['filter_department_id']));
            }
            return $query;
        };

        // Department counts across matching timesheets for company admins
        $deptCounts = [
            'all' => 0,
            'development' => 0,
            'designing' => 0,
            'digital_marketing' => 0,
        ];

        $deptFilteredTsIds = null;
        if ($isCompanyAdmin) {
            $tsForDepts = $applyFilters(
                ProjectTimesheet::query()->with([
                    'project.department',
                    'user.roles.department',
                    'user.employeeOnboarding.department',
                    'user.internJoiningForm.department',
                ])
            )->get();

            $deptCounts['all'] = $tsForDepts->count();
            foreach ($tsForDepts as $ts) {
                $slug = $this->resolveTimesheetDepartmentSlug($ts);
                if (isset($deptCounts[$slug])) {
                    $deptCounts[$slug]++;
                }
            }

            if (in_array($filterDepartment, ['development', 'designing', 'digital_marketing'], true)) {
                $deptFilteredTsIds = $tsForDepts->filter(function ($ts) use ($filterDepartment) {
                    return $this->resolveTimesheetDepartmentSlug($ts) === $filterDepartment;
                })->pluck('id')->all();
            }
        }

        $applyAllFilters = function ($query) use ($applyFilters, $deptFilteredTsIds) {
            $query = $applyFilters($query);
            if ($deptFilteredTsIds !== null) {
                $query->whereIn('id', $deptFilteredTsIds);
            }
            return $query;
        };

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;

        $groupKeysQuery = $applyAllFilters(ProjectTimesheet::query()->select('timesheet_date', 'user_id')->distinct());
        $totalGroups = DB::query()->fromSub($groupKeysQuery, 'g')->count();

        $pageGroupKeys = $applyAllFilters(ProjectTimesheet::query()->select('timesheet_date', 'user_id')->distinct())
            ->orderByDesc('timesheet_date')
            ->orderBy('user_id')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $groups = [];
        if ($pageGroupKeys->isNotEmpty()) {
            $tsQuery = ProjectTimesheet::query()
                ->with(['project' => fn ($q) => $q->with($this->projectRelations()), 'user'])
                ->where(function ($q) use ($pageGroupKeys) {
                    foreach ($pageGroupKeys as $key) {
                        $dateStr = $key->timesheet_date instanceof Carbon ? $key->timesheet_date->toDateString() : Carbon::parse($key->timesheet_date)->toDateString();
                        $q->orWhere(function ($sq) use ($dateStr, $key) {
                            $sq->whereDate('timesheet_date', $dateStr)->where('user_id', $key->user_id);
                        });
                    }
                });

            if ($deptFilteredTsIds !== null) {
                $tsQuery->whereIn('id', $deptFilteredTsIds);
            }

            $timesheets = $tsQuery->latest('created_at')->get();

            $pageUserIds = $timesheets->pluck('user_id')->unique()->filter()->all();
            $pageProjectIds = $timesheets->pluck('production_initiation_id')->unique()->filter()->all();
            $matchingTasks = (! empty($pageUserIds) && ! empty($pageProjectIds))
                ? ProductionTask::query()
                    ->whereIn('assigned_to', $pageUserIds)
                    ->whereIn('production_initiation_id', $pageProjectIds)
                    ->get()
                : collect();

            $timesheets->each(function (ProjectTimesheet $t) use ($matchingTasks) {
                $tDateStr = $t->timesheet_date ? $t->timesheet_date->toDateString() : '';
                $tasksForEntry = $matchingTasks->filter(function ($pt) use ($t, $tDateStr) {
                    return (int) $pt->assigned_to === (int) $t->user_id
                        && (int) $pt->production_initiation_id === (int) $t->production_initiation_id
                        && ($pt->task_date ? $pt->task_date->toDateString() : '') === $tDateStr;
                });

                if ($tasksForEntry->isNotEmpty()) {
                    $t->assigned_task_desc = $tasksForEntry->pluck('task_description')->filter()->implode("\n\n");
                } else {
                    $t->assigned_task_desc = str_starts_with((string) $t->day_closing_update, "Assigned Task:\n")
                        ? trim(substr((string) $t->day_closing_update, strlen("Assigned Task:\n")))
                        : '—';
                }

                $t->user_closing_update = str_starts_with((string) $t->day_closing_update, "Assigned Task:\n")
                    ? ''
                    : (string) $t->day_closing_update;
            });

            $groupedTimesheets = $timesheets->groupBy(function ($t) {
                return ($t->timesheet_date ? $t->timesheet_date->toDateString() : 'no_date') . '_' . $t->user_id;
            });

            foreach ($pageGroupKeys as $key) {
                $dateStr = $key->timesheet_date instanceof Carbon ? $key->timesheet_date->toDateString() : Carbon::parse($key->timesheet_date)->toDateString();
                $groupKey = $dateStr . '_' . $key->user_id;
                $groupEntries = $groupedTimesheets->get($groupKey, collect());
                if ($groupEntries->isEmpty()) {
                    continue;
                }
                $groups[] = $this->serializeTimesheetGroup($groupEntries);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'assigned_projects' => $assignedProjects->map(fn ($p) => [
                    'id'                      => $p->id,
                    'lead_id'                 => $p->lead_id,
                    'product_name'            => $p->product_name,
                    'company_name'            => $p->company_name,
                    'department'              => $p->department?->name,
                    'department_id'           => $p->department_id,
                    'timesheet_delivery_date' => $p->timesheet_delivery_date,
                ])->values(),
                'unique_leads'             => $uniqueLeads,
                'departments'              => $departments->map(fn ($d) => ['id' => $d->id, 'name' => $d->name])->values(),
                'all_users'                => $allUsers->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values(),
                'is_admin_like'            => $isAdminLike,
                'is_company_admin'         => $isCompanyAdmin,
                'dept_counts'              => $deptCounts,
                'filter_department'        => $filterDepartment,
                'can_view_team_timesheets' => $canViewTeamTimesheets,
                'groups'                   => $groups,
                'pagination' => [
                    'current_page' => $page,
                    'last_page'    => max(1, (int) ceil($totalGroups / $perPage)),
                    'per_page'     => $perPage,
                    'total'        => $totalGroups,
                    'has_more'     => $page * $perPage < $totalGroups,
                ],
                'filters' => $filters,
                'today'   => Carbon::today()->toDateString(),
            ],
        ]);
    }

    private function serializeTimesheetGroup(Collection $groupEntries): array
    {
        $first = $groupEntries->first();
        $uniqueCompanies = $groupEntries->map(function (ProjectTimesheet $ts) {
            return $ts->project?->company_name ?: ($ts->project?->lead?->company_name ?: 'No Company');
        })->unique()->values();

        $latestSubmitted = $groupEntries->sortByDesc('created_at')->first()?->created_at;

        return [
            'timesheet_date'      => $first->timesheet_date?->toDateString(),
            'user'                => $first->user ? [
                'id'          => $first->user->id,
                'name'        => $first->user->name,
                'designation' => $first->user->designation,
            ] : null,
            'total_entries'       => $groupEntries->count(),
            'companies'           => $uniqueCompanies,
            'pending_count'       => $groupEntries->where('status', 'pending')->count(),
            'ongoing_count'       => $groupEntries->where('status', 'ongoing')->count(),
            'completed_count'     => $groupEntries->where('status', 'completed')->count(),
            'latest_submitted_at' => optional($latestSubmitted)->toDateTimeString(),
            'entries'             => $groupEntries->values()->map(fn ($t, $idx) => $this->serializeTimesheet($t, $idx + 1))->values(),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /mobile/projects/timesheets
    //
    //  Upgraded to the NEW web flow: 3-way status (adds 'ongoing') and a
    //  future-or-today date restriction (after_or_equal:today), matching
    //  App\Http\Controllers\ProjectController::storeTimesheet() exactly.
    // ─────────────────────────────────────────────────────────────────────────
    public function storeTimesheet(Request $request): JsonResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'production_initiation_id' => ['required', 'integer'],
            'timesheet_date'           => ['required', 'date', 'after_or_equal:today'],
            'status'                   => ['required', 'string', 'in:pending,ongoing,completed'],
            'project_type'             => ['nullable', 'string', 'in:recurring,onetime'],
            'poster_count'             => ['nullable', 'integer', 'min:0', 'max:100000'],
            'video_count'              => ['nullable', 'integer', 'min:0', 'max:100000'],
            'committed_posters'        => ['nullable', 'integer', 'min:0', 'max:100000'],
            'committed_videos'         => ['nullable', 'integer', 'min:0', 'max:100000'],
            'waiting_posters'          => ['nullable', 'integer', 'min:0', 'max:100000'],
            'waiting_videos'           => ['nullable', 'integer', 'min:0', 'max:100000'],
            'attachments'              => ['nullable', 'array'],
            'attachments.*'            => ['nullable', 'file', 'max:25600'],
            'removed_attachments'      => ['nullable', 'array'],
            'day_closing_update'       => ['required', 'string'],
        ], [
            'timesheet_date.after_or_equal' => 'Past dates cannot be selected for timesheets.',
            'day_closing_update.required'   => 'The day closing update is required.',
        ]);

        $project = $this->timesheetProjectsQuery($user)
            ->whereKey($validated['production_initiation_id'])
            ->firstOrFail();

        $timesheetDate = Carbon::parse($validated['timesheet_date'])->toDateString();
        $isOnetime = ($validated['project_type'] ?? '') === 'onetime';

        $closingUpdate = trim((string) $validated['day_closing_update']);
        if ($closingUpdate === '') {
            return response()->json([
                'success' => false,
                'message' => 'The day closing update is required.',
                'errors'  => ['day_closing_update' => ['The day closing update is required.']],
            ], 422);
        }
        $lines = collect(preg_split('/\R/', $closingUpdate))->map(fn ($l) => trim($l))->filter();
        if ($lines->count() < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Please add at least 1 task line in the day closing update.',
                'errors'  => ['day_closing_update' => ['Please add at least 1 task line in the day closing update.']],
            ], 422);
        }
        $validated['day_closing_update'] = $closingUpdate;

        $newAttachments = [];
        if ($request->hasFile('attachments')) {
            $files = $request->file('attachments');
            if (! is_array($files)) {
                $files = [$files];
            }
            $targetDir = public_path('uploads/timesheets');
            if (! file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            foreach ($files as $file) {
                if ($file && $file->isValid()) {
                    $origName = $file->getClientOriginalName();
                    $fileSize = $file->getSize();
                    $mimeType = $file->getClientMimeType();
                    $ext = $file->getClientOriginalExtension() ?: pathinfo($origName, PATHINFO_EXTENSION);
                    $fileName = time() . '_' . Str::random(8) . ($ext ? '.' . strtolower($ext) : '');
                    $file->move($targetDir, $fileName);

                    $newAttachments[] = [
                        'path' => 'uploads/timesheets/' . $fileName,
                        'name' => $origName,
                        'size' => $fileSize ?: (file_exists($targetDir . '/' . $fileName) ? filesize($targetDir . '/' . $fileName) : 0),
                        'mime_type' => $mimeType,
                    ];
                }
            }
        }

        $payload = [
            'status'             => $validated['status'],
            'project_type'       => $validated['project_type'] ?? null,
            'poster_count'       => $isOnetime ? 0 : (int) ($validated['poster_count'] ?? 0),
            'video_count'        => $isOnetime ? 0 : (int) ($validated['video_count'] ?? 0),
            'committed_posters'  => $isOnetime ? 0 : (int) ($validated['committed_posters'] ?? 0),
            'committed_videos'   => $isOnetime ? 0 : (int) ($validated['committed_videos'] ?? 0),
            'waiting_posters'    => $isOnetime ? 0 : (int) ($validated['waiting_posters'] ?? 0),
            'waiting_videos'     => $isOnetime ? 0 : (int) ($validated['waiting_videos'] ?? 0),
            'day_closing_update' => $validated['day_closing_update'] ?? '',
        ];

        $isDesignOrDm = $user->belongsToDesigningDepartment() || $user->belongsToDigitalMarketingDepartment();

        // Upsert — matches web (edit today's entry instead of hard-rejecting).
        $timesheet = ProjectTimesheet::where('production_initiation_id', $project->id)
            ->where('user_id', $user->id)
            ->whereDate('timesheet_date', $timesheetDate)
            ->first();

        if ($timesheet) {
            $existing = is_array($timesheet->attachments) ? $timesheet->attachments : [];
            $removed = (array) ($request->input('removed_attachments') ?? []);
            if (!empty($removed)) {
                $existing = array_values(array_filter($existing, function ($item) use ($removed) {
                    $p = is_array($item) ? ($item['path'] ?? '') : (string) $item;
                    return !in_array($p, $removed, true);
                }));
            }
            $merged = array_merge($existing, $newAttachments);

            if ($isDesignOrDm && empty($merged)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attachments are mandatory for Designing and Digital Marketing team members.',
                    'errors'  => ['attachments' => ['Attachments are mandatory for Designing and Digital Marketing team members.']],
                ], 422);
            }

            $payload['attachments'] = $merged;
            if ($user->belongsToDesigningDepartment() && !empty($newAttachments)) {
                $payload['poster_approval_status'] = 'pending';
                $payload['smm_synced'] = false;
            }

            $timesheet->update($payload);
            $statusCode = 200;
        } else {
            if ($isDesignOrDm && empty($newAttachments)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attachments are mandatory for Designing and Digital Marketing team members.',
                    'errors'  => ['attachments' => ['Attachments are mandatory for Designing and Digital Marketing team members.']],
                ], 422);
            }

            $posterApprovalStatus = null;
            if ($user->belongsToDesigningDepartment() && !empty($newAttachments)) {
                $posterApprovalStatus = 'pending';
            }

            $posterCountVal = $payload['poster_count'];
            if ($user->belongsToDesigningDepartment() && $posterCountVal <= 0 && !empty($newAttachments)) {
                $posterCountVal = count($newAttachments);
                $payload['poster_count'] = $posterCountVal;
            }

            $payload['attachments'] = $newAttachments;
            $payload['poster_approval_status'] = $posterApprovalStatus;

            $timesheet = ProjectTimesheet::create(array_merge($payload, [
                'company_id'               => $project->company_id,
                'production_initiation_id' => $project->id,
                'user_id'                  => $user->id,
                'timesheet_date'           => $timesheetDate,
                'project_delivery_date'    => $this->projectDeliveryDate($project)?->toDateString(),
            ]));
            $statusCode = 201;
        }

        \App\Models\ProjectUpdate::create([
            'production_initiation_id' => $project->id,
            'type'       => 'timesheet',
            'content'    => 'Timesheet Date: ' . Carbon::parse($timesheetDate)->format('d M Y')
                . "\nUpdate:\n" . ($payload['day_closing_update'] ?: '(none)'),
            'created_by' => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Timesheet saved successfully.',
            'data'    => $this->serializeTimesheet($timesheet),
        ], $statusCode);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  SERIALIZERS
    // ─────────────────────────────────────────────────────────────────────────

    private function serializeProjectSummary(ProductionInitiation $p): array
    {
        return [
            'id'                          => $p->id,
            'product_name'                => $p->product_name,
            'company_name'                => (string) ($p->company_name ?: ($p->lead?->company_name ?: ($p->client_name ?: 'No Company'))),
            'department'                  => $p->department?->name,
            'project_allocation_status'   => $p->project_allocation_status,
            'project_execution_status'    => $p->project_execution_status,
            'project_delivery_date'       => $p->project_delivery_date instanceof Carbon
                ? $p->project_delivery_date->toDateString()
                : ($p->project_delivery_date ? Carbon::parse($p->project_delivery_date)->toDateString() : null),
            'dashboard_date'              => $p->dashboard_date instanceof Carbon
                ? $p->dashboard_date->toDateString()
                : null,
            'project_value'               => $p->project_value ?? 0,
            'received_amount'             => $p->received_amount ?? 0,
            'balance_amount'              => $p->balance_amount ?? 0,
            'allocated_employee_count'    => $p->allocated_employee_count ?? 0,
            'project_allocated_at'        => $p->project_allocated_at,
            'project_allocated_tl_user_ids'   => Arr::wrap($p->project_allocated_tl_user_ids),
            'project_allocated_employee_user_ids' => Arr::wrap($p->project_allocated_employee_user_ids),
            'allocated_person_label'      => $p->allocated_person_label ?? null,
            'client_name'                 => (string) ($p->client_name ?: ($p->lead?->contact_name ?: ($p->lead?->client_name ?: '—'))),
            'mobile'                      => $p->lead?->mobile_number,
            'total_working_days'          => $p->total_working_days,
            'production_approval_status'  => $p->production_approval_status,
            'initiated_by'                => $p->initiatedBy?->name,
            'approved_by'                 => $p->productionApprovalReviewedBy?->name,
            'approved_on'                 => $p->production_approval_reviewed_at
                ? Carbon::parse($p->production_approval_reviewed_at)->format('d M Y')
                : ($p->created_at ? $p->created_at->format('d M Y') : '—'),
            // TL-scoped decoration
            'current_team_status'         => $p->current_team_status ?? null,
            'current_team_allocated_at'   => $p->current_team_allocated_at instanceof Carbon
                ? $p->current_team_allocated_at->toDateTimeString()
                : null,
        ];
    }

    private function serializeProjectDetail(ProductionInitiation $p, ?Carbon $deliveryDate, ?User $user = null): array
    {

        $deptName = strtolower(trim((string) ($p->department?->name ?? '')));

        // Mirrors web's Blade gate exactly: `auth()->user()->canViewBudgetApprovalDetails()
        // && $projectItem->lead_budget_amount` (pages/projects/show.blade.php).
        $canViewBudget = ($user?->canViewBudgetApprovalDetails() ?? false) && $p->lead_budget_amount;

        return array_merge($this->serializeProjectSummary($p), [
            'lead_id'             => $p->lead?->id,
            'lead_display_id'     => $p->lead ? 'LD-' . str_pad($p->lead->id, 4, '0', STR_PAD_LEFT) : null,
            'email'               => $p->lead?->email,
            'mobile'              => $p->lead?->mobile_number,
            'sales_person'        => $p->lead?->assignedTo?->name,
            'sales_email'         => $p->lead?->assignedTo?->email,
            'sales_person_role'   => $p->lead?->assignedTo?->designation,
            'initiated_on'        => $p->created_at,
            'allocated_by'        => $p->projectAllocatedBy?->name,
            'allocated_on'        => $p->project_allocated_at,
            'employee_allocated_by' => $p->employeeAllocatedBy?->name,
            'product_value'       => (float) ($p->leadProduct?->total_price ?? 0),
            'received_amount_detail' => (float) ($p->leadProduct?->payments?->sum('amount')
                ?? $p->leadProduct?->amount_paid ?? 0),
            'computed_delivery_date'  => $deliveryDate?->toDateString(),
            'ui_available'        => (bool) ($p->ui_available ?? false),
            'requirements'        => $p->project_requirements ?? $p->remarks ?? null,
            'attachment'          => $p->attachment_name ?? null,
            'attachment_url'      => $p->attachment_url,
            'ovp_approved_by'     => $p->reviewedBy?->name,
            'ovp_approved_on'     => $p->ovp_reviewed_at ?? null,
            // Dynamic OVP form fields collected at lead/product stage — raw
            // pass-through of the same JSON column web reads directly
            // ($productionInitiation->custom_form_data), so the Flutter side
            // renders whatever labels/values/file entries exist per project
            // rather than the backend guessing a fixed schema.
            'custom_form_data'    => $p->custom_form_data ?? [],
            'production_approval_remarks' => $p->production_approval_remarks ?? null,
            // Budget fields: null unless the viewing user passes
            // canViewBudgetApprovalDetails() AND an amount was actually
            // recorded — same double gate the web Blade uses.
            'lead_budget_amount'  => $canViewBudget ? $p->lead_budget_amount : null,
            'budget_amount_type'  => $canViewBudget ? $p->budget_amount_type : null,
            'content_calendar_sheet_url' => $p->content_calendar_sheet_url ?? null,
            'content_calendar_approved'  => (bool) ($p->content_calendar_approved ?? false),
            'content_calendar_remarks'   => $p->content_calendar_remarks ?? null,
            'is_content_calendar_dept'   => $this->isContentCalendarDept($p),
            // Web only lets non-Designing-department users edit the sheet
            // URL (Designing dept gets a read-only "Open Sheet" link and
            // approves instead) — see the @if(belongsToDesigningDepartment())
            // branch in show.blade.php around the cc-sheet-form.
            'can_edit_content_calendar_sheet' => ! ($user?->belongsToDesigningDepartment() ?? false),
            'can_see_testing_tab' => $this->canSeeTestingTab($p, $user),
            'can_see_prospect_tab'            => $this->canSeeProspectTab($p, $user),
            'prospect_expected_date'          => ($expResolved = $p->getResolvedExpectedDate()) ? $expResolved->toDateString() : null,
            'prospect_expected_date_formatted' => $expResolved
                ? $expResolved->format('d M Y')
                : null,
            'prospect_expected_date_relative' => $this->prospectRelativeTime($expResolved ? $expResolved->toDateString() : null),
            'prospect_expected_value'         => $p->expected_value !== null
                ? (float) $p->expected_value
                : ($p->leadProduct?->expected_value !== null ? (float) $p->leadProduct->expected_value : (((float)($p->leadProduct?->total_price ?? $p->lead_budget_amount ?? 0)) ?: null)),
            'prospect_expected_value_formatted' => ($p->expected_value !== null || $p->leadProduct?->expected_value !== null || ($p->leadProduct?->total_price ?? $p->lead_budget_amount))
                ? '₹' . number_format((float) ($p->expected_value ?? $p->leadProduct?->expected_value ?? ($p->leadProduct?->total_price ?? $p->lead_budget_amount ?? 0)), 2)
                : null,
            'prospect_product_name'           => $p->product_name ?: ($p->leadProduct?->product_name ?? null),
            'prospect_department'             => optional($p->department)->name ?? null,
            'prospect_client_name'            => $p->client_name ?: (optional($p->lead)->contact_name ?? null),
            'prospect_company_name'           => $p->company_name ?: (optional($p->lead)->company_name ?? null),
        ]);
    }

    private function canSeeProspectTab(ProductionInitiation $productionInitiation, ?User $user): bool
    {
        return $user && (
            $user->canAccessProjectProspect() ||
            $this->hasProjectCoordinatorRole($user) ||
            $user->isDevelopmentProjectCoordinator() ||
            $user->isProjectCoordinator() ||
            $user->isCustomerSuccessUser() ||
            $user->isCbo() ||
            $user->isSuperAdmin() ||
            $user->isCompanyAdmin()
        );
    }

    private function prospectRelativeTime(?string $expectedDate): ?string
    {
        if (! $expectedDate) {
            return null;
        }
        try {
            $cDate = Carbon::parse($expectedDate);
            return $cDate->isPast()
                ? 'Overdue (' . $cDate->diffForHumans() . ')'
                : 'Target: ' . $cDate->diffForHumans();
        } catch (\Throwable) {
            return null;
        }
    }

    private function isContentCalendarDept(ProductionInitiation $productionInitiation): bool
    {
        return in_array(
            strtolower(trim((string) ($productionInitiation->department?->name ?? ''))),
            ['designing', 'digital marketing'],
            true
        );
    }

    /**
     * Mirrors show.blade.php's $canSeeTestingTab exactly: visible when either
     * the project's own department or the viewing user is development-flavored,
     * UNLESS the project sits in a Digital Marketing/Design department (those
     * never get a Testing tab regardless of who's viewing). This gates the
     * Development-side "Testing" tab on Project Detail — a separate concern
     * from the Testing Dashboard's own belongsToTestingDepartment() gate.
     */
    private function canSeeTestingTab(ProductionInitiation $p, ?User $user): bool
    {
        $deptName = strtolower(trim((string) ($p->department?->name ?? '')));

        $isDevUser = $user && (
            $user->belongsToDevelopmentDepartment()
            || $user->hasDevelopmentLikeRole()
            || (method_exists($user, 'isDevelopmentTeam') && $user->isDevelopmentTeam())
            || $user->isSuperAdmin()
            || $user->isCompanyAdmin()
        );

        $isDevDept = str_contains($deptName, 'development') || str_contains($deptName, 'dev') || str_contains($deptName, 'software') || str_contains($deptName, 'web') || str_contains($deptName, 'app');
        $isNonDevDept = str_contains($deptName, 'digital') || str_contains($deptName, 'marketing') || str_contains($deptName, 'design') || str_contains($deptName, 'dm');

        return ($isDevDept || $isDevUser) && ! $isNonDevDept;
    }

    private function serializeUpdate(ProjectUpdate $u): array
    {
        return [
            'id'         => $u->id,
            'type'       => $u->type,
            'content'    => $u->content,
            'created_by' => $u->createdBy?->name,
            'created_at' => $u->created_at?->toDateTimeString(),
        ];
    }

    // Note: 'day_closing_update' here intentionally carries the USER's own
    // text (mirrors web's $groupTimesheetsData 'day_closing_update' key,
    // which is populated from user_closing_update, not the raw column) so
    // an Edit sheet on mobile never shows the auto-seeded
    // "Assigned Task:\n..." placeholder back to the user as if they'd
    // typed it. 'assigned_task_desc' carries the (read-only) task
    // description(s) that produced the auto-linked timesheet, when any.
    private function serializeTimesheet(ProjectTimesheet $ts, ?int $sno = null): array
    {
        $deptName = strtolower((string) ($ts->project?->department?->name ?? ''));
        $isDesignOrDm = str_contains($deptName, 'design') || str_contains($deptName, 'dm') || str_contains($deptName, 'digital marketing');

        $userClosingUpdate = $ts->user_closing_update ?? (
            str_starts_with((string) $ts->day_closing_update, "Assigned Task:\n") ? '' : (string) $ts->day_closing_update
        );

        return [
            'id'                        => $ts->id,
            'sno'                       => $sno,
            'production_initiation_id' => $ts->production_initiation_id,
            'project_name'          => $ts->project?->product_name,
            'company_name'          => $ts->project?->company_name,
            'lead_id'               => $ts->project?->lead_id,
            'lead_display_id'       => $ts->project?->lead_id ? 'LD-' . str_pad((string) $ts->project->lead_id, 4, '0', STR_PAD_LEFT) : null,
            'timesheet_date'        => $ts->timesheet_date?->toDateString(),
            'project_delivery_date' => $ts->project_delivery_date?->toDateString(),
            'status'                => $ts->status,
            'project_type'          => $ts->project_type,
            'poster_count'          => (int) $ts->poster_count,
            'video_count'           => (int) $ts->video_count,
            'committed_posters'     => (int) $ts->committed_posters,
            'committed_videos'      => (int) $ts->committed_videos,
            'waiting_posters'       => (int) $ts->waiting_posters,
            'waiting_videos'        => (int) $ts->waiting_videos,
            'day_closing_update'    => $userClosingUpdate,
            'assigned_task_desc'    => $ts->assigned_task_desc ?? '—',
            'is_design_dm'          => $isDesignOrDm,
            'submitted_at'          => $ts->created_at?->toDateTimeString(),
            // Fixed: read the real status column instead of comparing dates.
            'attachments'           => $ts->attachment_list,
            'poster_approval_status' => $ts->poster_approval_status,
            'poster_approval_remarks' => $ts->poster_approval_remarks,
            'poster_approved_by' => $ts->posterApprovedBy?->name,
            'poster_approved_at' => optional($ts->poster_approved_at)->toDateTimeString(),
            'dm_proofs' => $ts->dm_post_proof_list,
        ];
    }

    private function serializeTlAllocationSummaries(Collection $summaries): array
    {
        return $summaries->map(function ($s) {
            return [
                'tl_user_id'   => $s->tl_user_id,
                'tl_name'      => $s->tl_user?->name ?? null,
                'status'       => $s->status,
                'allocated_at' => $s->allocated_at?->toDateTimeString(),
                // ↓ resolve int ID → name, matching what web ProjectController does
                'allocated_by' => $this->userNameFromId($s->allocated_by ?? null),
                'employees'    => collect($s->employees)->map(fn($e) => [
                    'id'   => $e->id,
                    'name' => $e->name,
                ])->values(),
            ];
        })->values()->all();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  All private helpers copied verbatim from web ProjectController
    // ─────────────────────────────────────────────────────────────────────────

    private function designDepartmentIds(): array
    {
        return Department::where(function ($q) {
            $q->whereRaw('LOWER(name) LIKE ?', ['%design%']);
        })->pluck('id')->toArray();
    }

    private function digitalMarketingDepartmentIds(): array
    {
        return Department::where(function ($q) {
            $q->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
              ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
              ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
        })->pluck('id')->toArray();
    }

    private function visibleProjectsQuery(User $user): Builder
    {
        $query = ProductionInitiation::query()
            ->with($this->projectRelations())
            ->whereIn('production_approval_status', ['approval', 'approved']);

        if ($user->isDevelopmentProjectCoordinator()) {
            $devDeptIds = Department::whereRaw('LOWER(name) LIKE ?', ['%develop%'])->pluck('id')->toArray();
            $query->where(function ($q) use ($devDeptIds) {
                $q->whereIn('department_id', $devDeptIds)
                  ->orWhereHas('department', fn ($dq) => $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%']));
            })->whereIn('project_allocation_status', ['allocation_pending', 'allocated']);
        } elseif ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole())) {
            $designDeptIds = $this->designDepartmentIds();
            $query->where(function ($q) use ($designDeptIds, $user) {
                $q->whereIn('department_id', $designDeptIds)
                  ->orWhereHas('department', fn ($dq) => $dq->whereRaw('LOWER(name) LIKE ?', ['%design%']))
                  ->orWhereJsonContains('project_allocated_tl_user_ids', $user->id);
            })->whereIn('project_allocation_status', ['allocation_pending', 'allocated']);
        } elseif ($user->isDigitalMarketingTl()) {
            $dmDeptIds = $this->digitalMarketingDepartmentIds();
            $query->where(function ($q) use ($dmDeptIds, $user) {
                $q->whereIn('department_id', $dmDeptIds)
                  ->orWhereHas('department', fn ($dq) => $dq->whereRaw('LOWER(name) LIKE ?', ['%digital%'])->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%']))
                  ->orWhereJsonContains('project_allocated_tl_user_ids', $user->id);
            })->whereIn('project_allocation_status', ['allocation_pending', 'allocated']);
        } elseif ($this->shouldLimitToAssignedProjects($user)) {
            $query->where('project_allocation_status', 'allocated')
                ->whereJsonContains('project_allocated_tl_user_ids', $user->id);
        } elseif ($this->shouldLimitToEmployeeProjects($user)) {
            $query->where('project_allocation_status', 'allocated')
                ->whereJsonContains('project_allocated_employee_user_ids', $user->id);
        } else {
            $query->whereIn('project_allocation_status', ['allocation_pending', 'allocated']);
        }

        return $query->latest('production_approval_reviewed_at');
    }

    private function timesheetProjectsQuery(User $user): Builder
    {
        if ($user->hasAdminLikeRole() || $user->isDevelopmentProjectCoordinator()) {
            return ProductionInitiation::query()
                ->with($this->projectRelations())
                ->whereIn('production_approval_status', ['approval', 'approved'])
                ->latest('production_approval_reviewed_at');
        }

        $visibility = app(\App\Services\DataVisibilityService::class);
        $mappedIds = $visibility->descendantUserIds($user);
        $directManagedIds = $user->managedUsers()->pluck('users.id');
        $allAccessibleIds = $mappedIds->merge($directManagedIds)->push($user->id)->unique()->filter()->map(fn($id) => (int)$id)->values()->all();

        return ProductionInitiation::query()
            ->with($this->projectRelations())
            ->whereIn('production_approval_status', ['approval', 'approved'])
            ->where(function ($q) use ($user, $allAccessibleIds) {
                foreach ($allAccessibleIds as $uId) {
                    $q->orWhereJsonContains('project_allocated_employee_user_ids', $uId)
                      ->orWhereJsonContains('project_allocated_tl_user_ids', $uId);
                }

                $q->orWhereHas('testingDetails', function ($tq) use ($allAccessibleIds) {
                    $tq->whereIn('testing_tl_id', $allAccessibleIds)
                       ->orWhereIn('moved_by_user_id', $allAccessibleIds);
                })
                ->orWhereHas('productionTasks', function ($tq) use ($allAccessibleIds) {
                    $tq->whereIn('assigned_to', $allAccessibleIds);
                })
                ->orWhereHas('timesheets', function ($tq) use ($allAccessibleIds) {
                    $tq->whereIn('user_id', $allAccessibleIds);
                });
            })
            ->latest('production_approval_reviewed_at');
    }

    private function projectRelations(): array
    {
        return [
            'lead:id,company_name,contact_name,email,mobile_number,assigned_to,created_by',
            'lead.assignedTo:id,name,email,designation',
            'lead.createdBy:id,name,email,designation',
            'leadProduct:id,lead_id,product_id,total_price,amount_paid',
            'leadProduct.payments:id,lead_product_id,amount',
            'department:id,name',
            'product:id,product_category_id',
            'product.category:id,name',
            'initiatedBy:id,name',
            'reviewedBy:id,name',
            'productionApprovalReviewedBy:id,name',
            'projectAllocatedBy:id,name',
            'employeeAllocatedBy:id,name',
        ];
    }

    private function projectDeliveryDate(ProductionInitiation $project): ?Carbon
    {
        if ($project->project_delivery_date) {
            return $project->project_delivery_date instanceof Carbon
                ? $project->project_delivery_date
                : Carbon::parse($project->project_delivery_date);
        }

        $baseDate = $project->production_approval_reviewed_at
            ?: $project->project_allocated_at
            ?: $project->created_at;

        return $baseDate ? Carbon::parse($baseDate)->addDays((int) $project->total_working_days) : null;
    }

    private function dashboardProjectDate(ProductionInitiation $project, User $user): ?Carbon
    {
        if ($this->shouldLimitToEmployeeProjects($user)) {
            return $project->employee_allocated_at ? Carbon::parse($project->employee_allocated_at) : null;
        }
        if ($this->shouldLimitToAssignedProjects($user)) {
            return $project->current_team_allocated_at
                ? ($project->current_team_allocated_at instanceof Carbon
                    ? $project->current_team_allocated_at
                    : Carbon::parse($project->current_team_allocated_at))
                : null;
        }
        return $project->project_allocated_at
            ? Carbon::parse($project->project_allocated_at)
            : ($project->production_approval_reviewed_at ? Carbon::parse($project->production_approval_reviewed_at) : null);
    }

    private function filterDashboardProjects(Collection $projects, array $filters, User $user): Collection
    {
        $dateFrom = $this->parseFilterDate($filters['date_from'] ?? '');
        $dateTo = $this->parseFilterDate($filters['date_to'] ?? '')?->endOfDay();
        $dateType = trim((string) ($filters['date_type'] ?? 'delivery'));
        $selectedProjectId = (int) ($filters['project_id'] ?? 0);
        $selectedProductId = trim((string) ($filters['product_id'] ?? ''));
        $selectedDepartmentId = trim((string) ($filters['department_id'] ?? ''));
        $selectedEmployeeId = (int) ($filters['employee_id'] ?? ($filters['team_member_id'] ?? 0));
        $selectedProjectStatus = trim((string) ($filters['project_status'] ?? ''));
        $selectedAllocationStatus = trim((string) ($filters['allocation_status'] ?? ''));
        $search = Str::lower(trim((string) ($filters['search'] ?? '')));

        return $projects
            ->filter(function (ProductionInitiation $project) use (
                $dateFrom,
                $dateTo,
                $dateType,
                $selectedProjectId,
                $selectedProductId,
                $selectedDepartmentId,
                $selectedEmployeeId,
                $selectedProjectStatus,
                $selectedAllocationStatus,
                $search,
                $user
            ) {
                if ($selectedProjectId > 0 && (int) $project->id !== $selectedProjectId) {
                    return false;
                }

                if ($selectedProductId !== '') {
                    if ((string) $project->product_id !== $selectedProductId) {
                        return false;
                    }
                }

                if ($selectedDepartmentId !== '') {
                    if ((string) $project->department_id !== $selectedDepartmentId) {
                        return false;
                    }
                }

                if ($selectedEmployeeId > 0) {
                    $allocatedIds = collect(Arr::wrap($project->project_allocated_employee_user_ids))
                        ->map(fn ($id) => (int) $id);

                    if (is_array($project->tl_employee_allocations)) {
                        foreach ($project->tl_employee_allocations as $alloc) {
                            if (!empty($alloc['employee_user_ids']) && is_array($alloc['employee_user_ids'])) {
                                foreach ($alloc['employee_user_ids'] as $euId) {
                                    $allocatedIds->push((int) $euId);
                                }
                            }
                        }
                    }

                    if (! $allocatedIds->contains($selectedEmployeeId)) {
                        return false;
                    }
                }

                if ($selectedProjectStatus !== '') {
                    $currentStatus = strtolower(trim((string) ($project->project_execution_status ?: 'ontrack')));
                    $targetStatus = strtolower(trim($selectedProjectStatus));

                    if ($targetStatus === 'ongoing' || $targetStatus === 'ontrack') {
                        if (! in_array($currentStatus, ['ontrack', 'ongoing'], true)) {
                            return false;
                        }
                    } elseif ($currentStatus !== $targetStatus) {
                        return false;
                    }
                }

                if ($selectedAllocationStatus !== '') {
                    if ($project->project_allocation_status !== $selectedAllocationStatus) {
                        return false;
                    }
                }

                if ($dateFrom || $dateTo) {
                    if ($dateType === 'onboarding') {
                        $rawDate = $project->production_approval_reviewed_at
                            ?: ($project->project_allocated_at ?: $project->created_at);
                    } else {
                        $rawDate = $project->project_delivery_date ?: $this->projectDeliveryDate($project);
                    }

                    if (! $rawDate) {
                        return false;
                    }

                    $evalDate = Carbon::parse($rawDate)->startOfDay();

                    if ($dateFrom && $evalDate->lt($dateFrom->copy()->startOfDay())) {
                        return false;
                    }

                    if ($dateTo && $evalDate->gt($dateTo->copy()->endOfDay())) {
                        return false;
                    }
                }

                if ($search !== '') {
                    $haystack = Str::lower(implode(' ', [
                        $project->product_name,
                        $project->client_name,
                        $project->company_name,
                        $project->lead?->contact_name,
                        $project->lead?->company_name,
                        $project->lead?->mobile_number,
                        $project->lead_id ? 'LD-' . $project->lead_id : '',
                        $project->lead_id ? (string) $project->lead_id : '',
                    ]));

                    if (! Str::contains($haystack, $search)) {
                        return false;
                    }
                }

                return true;
            })
            ->values();
    }

    private function parseFilterDate(string $value): ?Carbon
    {
        $v = trim($value);
        if ($v === '') return null;
        try {
            if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $v, $m)) {
                return Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
            }
            return Carbon::parse($v)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function dashboardTeamMembers(User $user, Collection $projects): Collection
    {
        if (! $this->shouldAllowDashboardUserFilter($user)) return collect();

        $empIds = $projects
            ->flatMap(fn($p) => Arr::wrap($p->project_allocated_employee_user_ids))
            ->map(fn($id) => (int) $id)->filter()->unique()->values()->all();

        return $this->usersFromIds($empIds);
    }

    private function shouldAllowDashboardUserFilter(User $user): bool
    {
        return $this->shouldLimitToAssignedProjects($user);
    }

    // Mirrors web's ProjectController::dashboardTimesheetSummary() exactly —
    // this used to return a different shape entirely (aggregate stats:
    // entries_count/submitted_today/contributors_count/pending_delivery_count)
    // instead of the per-project rows (project_name, company_name,
    // entries_count, total_posters, total_videos) the "Timesheet & Activity
    // Summary" table actually needs. That table didn't exist on mobile yet,
    // so nothing was consuming the old shape — safe to replace outright.
    private function dashboardTimesheetSummary(User $user, Collection $projects, array $filters): array
    {
        $projectIds = $projects->pluck('id')->map(fn($id) => (int) $id)->filter()->values();

        if ($projectIds->isEmpty()) {
            return [];
        }

        $query = ProjectTimesheet::query()
            ->with(['user:id,name', 'project' => fn($b) => $b->with($this->projectRelations())])
            ->whereIn('production_initiation_id', $projectIds->all());

        if ($this->shouldLimitToEmployeeProjects($user)) $query->where('user_id', $user->id);

        $dateFrom = $this->parseFilterDate($filters['date_from'] ?? '');
        $dateTo   = $this->parseFilterDate($filters['date_to'] ?? '')?->endOfDay();

        if ($dateFrom) $query->whereDate('timesheet_date', '>=', $dateFrom->toDateString());
        if ($dateTo)   $query->whereDate('timesheet_date', '<=', $dateTo->toDateString());

        $selectedMemberId = (int) ($filters['team_member_id'] ?? 0);
        if ($selectedMemberId > 0 && $this->shouldAllowDashboardUserFilter($user)) {
            $query->where('user_id', $selectedMemberId);
        }

        $entries = $query->latest('timesheet_date')->latest('created_at')->get();

        return $entries->groupBy('production_initiation_id')->map(function ($projectEntries) {
            $first = $projectEntries->first();
            $project = $first->project;
            return [
                'project_name' => $project?->product_name ?: 'Unknown Project',
                'company_name' => $project?->company_name ?: ($project?->lead?->company_name ?: 'No Company'),
                'entries_count' => $projectEntries->count(),
                'total_posters' => (int) $projectEntries->sum('poster_count'),
                'total_videos'  => (int) $projectEntries->sum('video_count'),
            ];
        })->values()->all();
    }

    private function currentMonthDeliveryProjects(Collection $projects, array $filters = []): Collection
    {
        $df = $this->parseFilterDate($filters['date_from'] ?? '');
        $dt = $this->parseFilterDate($filters['date_to'] ?? '');

        if ($df && $dt) {
            $start = $df->copy()->startOfDay();
            $end   = $dt->copy()->endOfDay();
        } else {
            $start = Carbon::today()->startOfMonth();
            $end   = Carbon::today()->endOfMonth();
        }

        return $projects->filter(fn($p) => $p->project_delivery_date && $p->project_delivery_date->between($start, $end))
            ->map(function (ProductionInitiation $p) {
                $empNames = $this->usersFromIds(Arr::wrap($p->project_allocated_employee_user_ids))->pluck('name')->filter()->values();
                $tlNames  = $this->usersFromIds(Arr::wrap($p->project_allocated_tl_user_ids))->pluck('name')->filter()->values();
                $p->allocated_person_label = $empNames->isNotEmpty()
                    ? $empNames->implode(', ')
                    : ($tlNames->isNotEmpty() ? $tlNames->implode(', ') : 'Not allocated');
                return $p;
            })
            ->sortBy('project_delivery_date')->values();
    }

    private function decorateProjectForUser(ProductionInitiation $p, User $user): ProductionInitiation
    {
        if (! $this->shouldLimitToAssignedProjects($user)) return $p;

        $allocation = $this->tlEmployeeAllocationForUser($p, $user);
        $p->current_team_status          = $allocation['status'];
        $p->current_team_allocated_at    = $allocation['allocated_at'] ? Carbon::parse($allocation['allocated_at']) : null;
        $p->current_team_allocated_by    = $allocation['allocated_by'];
        $p->current_team_employee_user_ids = $allocation['employee_user_ids'];

        return $p;
    }

    private function ensureProjectIsVisibleToUser(ProductionInitiation $p, User $user): void
    {
        $p->loadMissing($this->projectRelations());

        if ($user->isDevelopmentProjectCoordinator()) {
            abort_unless($this->isDevelopmentProject($p), 403, 'Development Project Coordinator can only view Development Department projects.');
        }

        if ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole())) {
            $isDesignProject = ($p->department_id && in_array((int) $p->department_id, $this->designDepartmentIds(), true))
                || Str::contains(strtolower((string) $p->department?->name), 'design')
                || $this->isAssignedTlForProject($p, $user);

            abort_unless($isDesignProject, 403, 'Design Team Leader can only view Design Department projects.');
            abort_unless($this->resolveBucketForUser($p, $user) !== null, 404);

            return;
        }

        if ($user->isDigitalMarketingTl()) {
            $isDmProject = ($p->department_id && in_array((int) $p->department_id, $this->digitalMarketingDepartmentIds(), true))
                || Str::contains(strtolower((string) $p->department?->name), ['digital', 'marketing', 'dm'])
                || $this->isAssignedTlForProject($p, $user);

            abort_unless($isDmProject, 403, 'Digital Marketing Team Leader can only view Digital Marketing Department projects.');
            abort_unless($this->resolveBucketForUser($p, $user) !== null, 404);

            return;
        }

        abort_unless($this->resolveBucketForUser($p, $user) !== null, 404);
        if ($this->shouldLimitToAssignedProjects($user)) abort_unless($this->isAssignedTlForProject($p, $user), 403);
        if ($this->shouldLimitToEmployeeProjects($user))  abort_unless($this->isAssignedEmployeeForProject($p, $user), 403);
    }

    private function tlEmployeeAllocations(ProductionInitiation $p): Collection
    {
        return collect(Arr::wrap($p->tl_employee_allocations))
            ->mapWithKeys(function ($allocation, $tlUserId) {
                if (is_array($allocation) && array_key_exists('tl_user_id', $allocation)) {
                    $tlUserId = (int) $allocation['tl_user_id'];
                } else {
                    $tlUserId = (int) $tlUserId;
                    $allocation = is_array($allocation) ? $allocation : [];
                    $allocation['tl_user_id'] = $tlUserId;
                }
                if ($tlUserId <= 0) return [];
                return [(string) $tlUserId => $this->normalizeTlEmployeeAllocation($allocation)];
            });
    }

    private function tlEmployeeAllocationForUser(ProductionInitiation $p, User $user): array
    {
        return $this->normalizeTlEmployeeAllocation(
            $this->tlEmployeeAllocations($p)->get((string) $user->id, [
                'tl_user_id' => $user->id,
                'status' => 'allocation_pending',
                'allocated_at' => null,
                'allocated_by' => null,
                'employee_user_ids' => [],
            ])
        );
    }

    private function tlEmployeeAllocationStatusForUser(ProductionInitiation $p, User $user): string
    {
        return (string) ($this->tlEmployeeAllocationForUser($p, $user)['status'] ?? 'allocation_pending');
    }

    private function normalizeTlEmployeeAllocation(array $allocation): array
    {
        $empIds = collect(Arr::wrap($allocation['employee_user_ids'] ?? []))->map(fn($id) => (int) $id)->filter()->unique()->values()->all();
        return [
            'tl_user_id'       => (int) ($allocation['tl_user_id'] ?? 0),
            'status'           => in_array($allocation['status'] ?? null, ['allocated', 'allocation_pending'], true)
                ? $allocation['status']
                : ($empIds !== [] ? 'allocated' : 'allocation_pending'),
            'allocated_at'     => ! empty($allocation['allocated_at']) ? Carbon::parse($allocation['allocated_at'])->toDateTimeString() : null,
            'allocated_by'     => ! empty($allocation['allocated_by']) ? (int) $allocation['allocated_by'] : null,
            'employee_user_ids' => $empIds,
        ];
    }

    private function summarizeTlEmployeeAllocations(array $tlAllocations): array
    {
        $normalized = collect($tlAllocations)
            ->map(fn($a) => $this->normalizeTlEmployeeAllocation((array) $a))
            ->filter(fn($a) => $a['tl_user_id'] > 0)->values();

        $allEmpIds     = $normalized->flatMap(fn($a) => $a['employee_user_ids'])->map(fn($id) => (int) $id)->filter()->unique()->values()->all();
        $latestAlloc   = $normalized->filter(fn($a) => ! empty($a['allocated_at']))->sortByDesc('allocated_at')->first();
        $allTlAllocated = $normalized->isNotEmpty() && $normalized->every(fn($a) => $a['status'] === 'allocated');

        return [
            'employee_allocation_status'          => $allTlAllocated ? 'allocated' : 'allocation_pending',
            'employee_allocated_at'               => $latestAlloc['allocated_at'] ?? null,
            'employee_allocated_by'               => $latestAlloc['allocated_by'] ?? null,
            'project_allocated_employee_user_ids' => $allEmpIds === [] ? null : $allEmpIds,
        ];
    }

    private function syncProductionCountReportAllocation(?ProductionInitiation $project, ?int $allocatedBy): void
    {
        if (! $project) {
            return;
        }

        $countReport = ProductionCountReport::query()
            ->where('production_initiation_id', $project->id)
            ->first();

        if (! $countReport) {
            return;
        }

        $countReport->update([
            'allocated_team_user_ids' => Arr::wrap($project->project_allocated_tl_user_ids) ?: null,
            'allocated_user_ids' => Arr::wrap($project->project_allocated_employee_user_ids) ?: null,
            'allocated_by' => $allocatedBy,
            'allocated_at' => Carbon::now(),
            'status' => $project->employee_allocation_status === 'allocated' ? 'employee_allocated' : 'team_allocated',
        ]);
    }

    private function resolveBucketForUser(ProductionInitiation $p, User $user): ?string
    {
        if ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole())) {
            if (strtolower(trim((string) $p->project_allocation_status)) === 'allocation_pending') {
                return 'allocation_pending';
            }

            if ($this->isAssignedTlForProject($p, $user)) {
                return $this->resolveBucket((string) ($p->current_team_status ?? $this->tlEmployeeAllocationStatusForUser($p, $user)));
            }

            return $this->resolveBucket((string) $p->project_allocation_status);
        }

        if ($user->isDigitalMarketingTl()) {
            if (strtolower(trim((string) $p->project_allocation_status)) === 'allocation_pending') {
                return 'allocation_pending';
            }

            if ($this->isAssignedTlForProject($p, $user)) {
                return $this->resolveBucket((string) ($p->current_team_status ?? $this->tlEmployeeAllocationStatusForUser($p, $user)));
            }

            return $this->resolveBucket((string) $p->project_allocation_status);
        }

        if ($this->shouldLimitToAssignedProjects($user)) {
            return $this->resolveBucket((string) ($p->current_team_status ?? $this->tlEmployeeAllocationStatusForUser($p, $user)));
        }
        if ($this->shouldLimitToEmployeeProjects($user)) {
            return $this->isAssignedEmployeeForProject($p, $user) ? 'allocated' : null;
        }
        return $this->resolveBucket((string) $p->project_allocation_status);
    }

    private function resolveBucket(string $status): ?string
    {
        return match (strtolower(trim($status))) {
            'allocation_pending', 'pending' => 'allocation_pending',
            'allocated'                     => 'allocated',
            default                         => null,
        };
    }

    private function canAllocateTl(ProductionInitiation $p, User $user): bool
    {
        $isApproved = in_array(strtolower(trim((string) $p->production_approval_status)), ['approval', 'approved'], true);
        if (! $isApproved) {
            return false;
        }

        if ($user->hasAdminLikeRole() || $this->hasProjectCoordinatorRole($user) || $user->isDevelopmentProjectCoordinator()) {
            return true;
        }

        if ($this->isAssignedTlForProject($p, $user)) {
            return true;
        }

        if ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole())) {
            $isDesignProject = ($p->department_id && in_array((int) $p->department_id, $this->designDepartmentIds(), true))
                || Str::contains(strtolower((string) $p->department?->name), 'design');

            if ($isDesignProject) {
                return true;
            }
        }

        if ($user->isDigitalMarketingTl()) {
            $isDmProject = ($p->department_id && in_array((int) $p->department_id, $this->digitalMarketingDepartmentIds(), true))
                || Str::contains(strtolower((string) $p->department?->name), ['digital', 'marketing', 'dm']);

            if ($isDmProject) {
                return true;
            }
        }

        return false;
    }

    private function canAllocateEmployees(ProductionInitiation $p, User $user): bool
    {
        if (strtolower(trim((string) $p->project_allocation_status)) !== 'allocated') {
            return false;
        }

        if ($user->hasAdminLikeRole()) {
            return true;
        }

        if ($this->isAssignedTlForProject($p, $user)) {
            return true;
        }

        if ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole())) {
            $isDesignProject = ($p->department_id && in_array((int) $p->department_id, $this->designDepartmentIds(), true))
                || Str::contains(strtolower((string) $p->department?->name), 'design');

            if ($isDesignProject) {
                return true;
            }
        }

        if ($user->isDigitalMarketingTl()) {
            $isDmProject = ($p->department_id && in_array((int) $p->department_id, $this->digitalMarketingDepartmentIds(), true))
                || Str::contains(strtolower((string) $p->department?->name), ['digital', 'marketing', 'dm']);

            if ($isDmProject) {
                return true;
            }
        }

        return false;
    }

    private function canManageProjectSchedule(ProductionInitiation $p, User $user): bool
    {
        return $user->hasAdminLikeRole()
            || $this->hasProjectCoordinatorRole($user)
            || $this->isUserTl($user)
            || $user->hasTlLikeRole();
    }

    private function shouldLimitToAssignedProjects(User $user): bool
    {
        return ! $user->hasAdminLikeRole() && $this->isUserTl($user);
    }

    private function shouldLimitToEmployeeProjects(User $user): bool
    {
        return ! $user->hasAdminLikeRole() && ! $this->isUserTl($user);
    }

    private function canQuickAddProductionUpdate(User $user): bool
    {
        return $this->shouldLimitToEmployeeProjects($user)
            && $user->resolvedRoles(withDepartment: true)->contains(fn($role) => $this->roleKey((string) ($role->department?->name ?? '')) === 'development');
    }

    private function hasProjectCoordinatorRole(User $user): bool
    {
        return $user->resolvedRoles(withDepartment: true)->contains(function ($role) {
            $keys = [$this->roleKey((string) $role->name), $this->roleKey((string) ($role->display_name ?? ''))];
            return collect($keys)->intersect(['project_coordinator', 'project_coordination', 'pc', 'development_project_coordinator'])->isNotEmpty();
        });
    }

    private function isUserTl(User $user): bool
    {
        return $user->resolvedRoles(withDepartment: true)->contains(
            fn($role) =>
            $this->isTlRole((string) $role->name) || $this->isTlRole((string) ($role->display_name ?? ''))
        );
    }

    private function isAssignedTlForProject(ProductionInitiation $p, User $user): bool
    {
        return collect(Arr::wrap($p->project_allocated_tl_user_ids))->map(fn($id) => (int) $id)->contains((int) $user->id);
    }

    private function isAssignedEmployeeForProject(ProductionInitiation $p, User $user): bool
    {
        return collect(Arr::wrap($p->project_allocated_employee_user_ids))->map(fn($id) => (int) $id)->contains((int) $user->id);
    }

    private function availableTlUsers(): Collection
    {
        return User::query()->where('is_active', true)->with(['roles.department'])->get()
            ->filter(fn($u) => $u->resolvedRoles(withDepartment: true)->contains(
                fn($role) =>
                $this->isTlRole((string) $role->name) || $this->isTlRole((string) ($role->display_name ?? ''))
            ))
            ->map(fn($u) => $this->mapUserSummary($u))->sortBy('name')->values();
    }

    private function availableTeamMembers(User $user): Collection
    {
        $managedMembers = $user->managedUsers()->where('users.is_active', true)->with(['roles.department'])->get()
            ->map(fn($m) => $this->mapUserSummary($m));

        if ($user->belongsToDesigningDepartment()) {
            $designDeptIds = $this->designDepartmentIds();
            $deptMembers = User::where('users.is_active', true)
                ->whereHas('roles.department', fn ($dq) => $dq->whereIn('id', $designDeptIds)->orWhereRaw('LOWER(name) LIKE ?', ['%design%']))
                ->with(['roles.department'])
                ->get()
                ->map(fn ($m) => $this->mapUserSummary($m));

            return $managedMembers
                ->concat($deptMembers)
                ->push($this->mapUserSummary($user))
                ->unique('id')
                ->sortBy('name')
                ->values();
        }

        if ($user->belongsToDigitalMarketingDepartment()) {
            $dmDeptIds = $this->digitalMarketingDepartmentIds();
            $deptMembers = User::where('users.is_active', true)
                ->whereHas('roles.department', fn ($dq) => $dq->whereIn('id', $dmDeptIds)->orWhereRaw('LOWER(name) LIKE ?', ['%digital%'])->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%']))
                ->with(['roles.department'])
                ->get()
                ->map(fn ($m) => $this->mapUserSummary($m));

            return $managedMembers
                ->concat($deptMembers)
                ->push($this->mapUserSummary($user))
                ->unique('id')
                ->sortBy('name')
                ->values();
        }

        return $managedMembers
            ->push($this->mapUserSummary($user))
            ->unique('id')->sortBy('name')->values();
    }

    private function allocatedTlUsers(ProductionInitiation $p): Collection
    {
        return $this->usersFromIds(Arr::wrap($p->project_allocated_tl_user_ids));
    }

    private function tlAllocationSummaries(ProductionInitiation $p): Collection
    {
        $allocatedTlUsers = $this->allocatedTlUsers($p)->keyBy('id');
        $tlAllocations    = $this->tlEmployeeAllocations($p);

        return collect(Arr::wrap($p->project_allocated_tl_user_ids))
            ->map(fn($id) => (int) $id)->filter()->unique()
            ->map(function (int $tlUserId) use ($allocatedTlUsers, $tlAllocations) {
                $allocation = $this->normalizeTlEmployeeAllocation($tlAllocations->get((string) $tlUserId, ['tl_user_id' => $tlUserId]));
                return (object) [
                    'tl_user_id'     => $tlUserId,
                    'tl_user'        => $allocatedTlUsers->get($tlUserId),
                    'status'         => (string) ($allocation['status'] ?? 'allocation_pending'),
                    'allocated_at'   => ! empty($allocation['allocated_at']) ? Carbon::parse($allocation['allocated_at']) : null,
                    'allocated_by_name' => $this->userNameFromId($allocation['allocated_by'] ?? null) ?: 'Pending',
                    'employees'      => $this->usersFromIds($allocation['employee_user_ids']),
                ];
            })->values();
    }

    private function allocatedEmployees(ProductionInitiation $p, ?User $tlUser = null): Collection
    {
        $empIds = $tlUser
            ? ($this->tlEmployeeAllocations($p)->get((string) $tlUser->id)['employee_user_ids'] ?? [])
            : Arr::wrap($p->project_allocated_employee_user_ids);
        return $this->usersFromIds(Arr::wrap($empIds));
    }

    private function usersFromIds(array $ids): Collection
    {
        $selectedIds = collect($ids)->map(fn($id) => (int) $id)->filter()->values();
        if ($selectedIds->isEmpty()) return collect();
        return User::query()->whereIn('id', $selectedIds->all())->where('is_active', true)
            ->with(['roles.department'])->get()
            ->map(fn($u) => $this->mapUserSummary($u))->sortBy('name')->values();
    }

    private function userNameFromId(?int $userId): ?string
    {
        static $cache = [];
        $userId = $userId ? (int) $userId : 0;
        if ($userId <= 0) return null;
        if (! array_key_exists($userId, $cache)) {
            $cache[$userId] = User::query()->whereKey($userId)->value('name');
        }
        return $cache[$userId];
    }

    private function mapUserSummary(User $user): object
    {
        $roles = $user->resolvedRoles(withDepartment: true);
        $departments = $roles->map(fn($r) => $r->department?->name)->filter()->unique()->values();
        return (object) [
            'id'           => $user->id,
            'name'         => $user->name,
            'email'        => $user->email,
            'role_names'   => $roles->map(fn($r) => $r->display_name ?: Str::of((string) $r->name)->afterLast('__')->replace('_', ' ')->title()->value())->unique()->values()->all(),
            'departments'  => $departments->all(),
            'department_label' => $departments->isNotEmpty() ? $departments->implode(', ') : 'All Departments',
        ];
    }

    private function roleKey(string $value): string
    {
        $value = Str::contains($value, '__') ? Str::afterLast($value, '__') : $value;
        return Str::of($value)->lower()->replace('&', 'and')->replace(['-', ' '], '_')
            ->replaceMatches('/[^a-z0-9_]+/', '')->replaceMatches('/_+/', '_')->trim('_')->value();
    }

    private function isTlRole(string $value): bool
    {
        $key = $this->roleKey($value);
        if (in_array($key, self::TL_ROLE_KEYS, true)) return true;
        return Str::contains($key, ['tl', 'team_lead', 'teamleader', 'team_leader', 'manager', 'lead']);
    }

    public function myAccounts(Request $request): JsonResponse
    {
        $user = auth()->user();
        abort_unless(
            $user->belongsToDesigningDepartment() || $user->belongsToDigitalMarketingDepartment(),
            403
        );

        $projectQuery = ProductionInitiation::query()
            ->whereIn('production_approval_status', ['approval', 'approved'])
            ->where('project_allocation_status', 'allocated');

        if ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole())) {
            $designDeptIds = $this->designDepartmentIds();
            $projectQuery->where(function ($q) use ($designDeptIds, $user) {
                $q->whereIn('department_id', $designDeptIds)
                    ->orWhereHas('department', fn ($dq) => $dq->whereRaw('LOWER(name) LIKE ?', ['%design%']))
                    ->orWhereJsonContains('project_allocated_tl_user_ids', $user->id);
            });
        } elseif ($this->shouldLimitToAssignedProjects($user)) {
            $projectQuery->whereJsonContains('project_allocated_tl_user_ids', $user->id);
        } elseif ($this->shouldLimitToEmployeeProjects($user)) {
            $projectQuery->whereJsonContains('project_allocated_employee_user_ids', $user->id);
        } else {
            $deptIds = Department::where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%design%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%digital%']);
            })->pluck('id')->toArray();
            $projectQuery->whereIn('department_id', $deptIds);
        }

        $allocatedProjects = $projectQuery->get();
        $leadIds = $allocatedProjects->pluck('lead_id')->filter()->unique();

        $leads = Lead::whereIn('id', $leadIds)
            ->orderBy('company_name')
            ->get()
            ->map(function ($lead) {
                $projects = ProductionInitiation::where('lead_id', $lead->id)->get();

                $totalPosters = 0;
                $totalVideos = 0;
                foreach ($projects as $project) {
                    if (is_array($project->custom_form_data)) {
                        foreach ($project->custom_form_data as $field) {
                            $label = strtolower(trim((string) ($field['label'] ?? ($field['key'] ?? ''))));
                            if ($label === 'number of posters' || $label === 'number of poster') {
                                $totalPosters += (int) ($field['value'] ?? 0);
                            } elseif ($label === 'number of videos' || $label === 'number of video') {
                                $totalVideos += (int) ($field['value'] ?? 0);
                            }
                        }
                    }
                }

                $completedPosters = (int) ProjectTimesheet::whereIn('production_initiation_id', $projects->pluck('id'))->sum('poster_count');
                $completedVideos = (int) ProjectTimesheet::whereIn('production_initiation_id', $projects->pluck('id'))->sum('video_count');

                return [
                    'id' => $lead->id,
                    'company_name' => $lead->company_name ?: 'No Company Name',
                    'contact_name' => $lead->contact_name,
                    'mobile_number' => $lead->mobile_number,
                    'email' => $lead->email,
                    'renewals_count' => LeadProduct::where('lead_id', $lead->id)
                        ->whereHas('product', fn($q) => $q->where('count_wise_report', true))
                        ->count(),
                    'total_posters' => $totalPosters,
                    'completed_posters' => $completedPosters,
                    'pending_posters' => max(0, $totalPosters - $completedPosters),
                    'total_videos' => $totalVideos,
                    'completed_videos' => $completedVideos,
                    'pending_videos' => max(0, $totalVideos - $completedVideos),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'leads' => $leads,
                'stats' => [
                    'total_accounts' => $leads->count(),
                    'total_renewals' => $leads->sum('renewals_count'),
                    'total_posters' => $leads->sum('total_posters'),
                    'completed_posters' => $leads->sum('completed_posters'),
                    'pending_posters' => $leads->sum('pending_posters'),
                    'total_videos' => $leads->sum('total_videos'),
                    'completed_videos' => $leads->sum('completed_videos'),
                    'pending_videos' => $leads->sum('pending_videos'),
                ],
            ],
        ]);
    }

    public function showMyAccount(Lead $lead): JsonResponse
    {
        $user = auth()->user();
        abort_unless(
            $user->belongsToDesigningDepartment() || $user->belongsToDigitalMarketingDepartment(),
            403
        );

        $renewals = LeadProduct::where('lead_id', $lead->id)
            ->whereHas('product', fn($q) => $q->where('count_wise_report', true))
            ->with(['product'])
            ->get();

        $projects = ProductionInitiation::where('lead_id', $lead->id)
            ->whereIn('lead_product_id', $renewals->pluck('id'))
            ->with(['department', 'timesheets', 'leadProduct.product'])
            ->get()
            ->map(function ($project) {
                $startDateCustom = null;
                $endDateCustom = null;
                if (is_array($project->custom_form_data)) {
                    foreach ($project->custom_form_data as $field) {
                        $label = strtolower(trim((string) ($field['label'] ?? ($field['key'] ?? ''))));
                        $value = trim((string) ($field['value'] ?? ''));
                        if ($label === 'start date') $startDateCustom = $value;
                        elseif ($label === 'end date') $endDateCustom = $value;
                    }
                }

                $start = $startDateCustom ? Carbon::parse($startDateCustom)->startOfDay() : ($project->production_approval_reviewed_at ?: ($project->project_allocated_at ?: $project->created_at));
                $project->start_date = $start ? Carbon::parse($start)->startOfDay() : null;

                $end = $endDateCustom ? Carbon::parse($endDateCustom)->startOfDay() : $this->projectDeliveryDate($project);
                $project->project_delivery_date = $end ? Carbon::parse($end)->startOfDay() : null;

                $project->is_overdue = $project->project_delivery_date
                    && $project->project_delivery_date->isPast()
                    && $project->project_execution_status !== 'delivered';

                $project->onboarded_posters = 0;
                $project->onboarded_videos = 0;
                if (is_array($project->custom_form_data)) {
                    foreach ($project->custom_form_data as $field) {
                        $label = strtolower(trim((string) ($field['label'] ?? ($field['key'] ?? ''))));
                        if ($label === 'number of posters' || $label === 'number of poster') {
                            $project->onboarded_posters = (int) ($field['value'] ?? 0);
                        } elseif ($label === 'number of videos' || $label === 'number of video') {
                            $project->onboarded_videos = (int) ($field['value'] ?? 0);
                        }
                    }
                }

                $project->delivered_posters = (int) $project->timesheets->sum('poster_count');
                $project->delivered_videos = (int) $project->timesheets->sum('video_count');
                $project->allocated_names = $this->allocatedEmployees($project)->pluck('name')->implode(', ') ?: 'Pending';

                return $project;
            });

        $tableRows = collect();
        foreach ($renewals as $renewal) {
            $renewalProjects = $projects->where('lead_product_id', $renewal->id);
            if ($renewalProjects->isNotEmpty()) {
                foreach ($renewalProjects as $project) {
                    $tableRows->push([
                        'renewal_id' => $renewal->id,
                        'renewal_name' => $renewal->product?->product_name ?: ($renewal->product_name ?: '—'),
                        'has_project' => true,
                        'project' => [
                            'id' => $project->id,
                            'product_name' => $project->product_name,
                            'department' => $project->department?->name,
                            'start_date' => $project->start_date?->toDateString(),
                            'project_delivery_date' => $project->project_delivery_date?->toDateString(),
                            'allocated_names' => $project->allocated_names,
                            'onboarded_posters' => $project->onboarded_posters,
                            'onboarded_videos' => $project->onboarded_videos,
                            'delivered_posters' => $project->delivered_posters,
                            'delivered_videos' => $project->delivered_videos,
                            'project_execution_status' => $project->project_execution_status,
                            'is_overdue' => $project->is_overdue,
                        ],
                    ]);
                }
            } else {
                $tableRows->push([
                    'renewal_id' => $renewal->id,
                    'renewal_name' => $renewal->product?->product_name ?: ($renewal->product_name ?: '—'),
                    'has_project' => false,
                    'project' => null,
                ]);
            }
        }

        $totalPosters = $projects->sum('onboarded_posters');
        $completedPosters = $projects->sum('delivered_posters');
        $totalVideos = $projects->sum('onboarded_videos');
        $completedVideos = $projects->sum('delivered_videos');

        return response()->json([
            'success' => true,
            'data' => [
                'lead' => [
                    'id' => $lead->id,
                    'company_name' => $lead->company_name ?: 'Account Details',
                    'contact_name' => $lead->contact_name,
                    'mobile_number' => $lead->mobile_number,
                    'email' => $lead->email,
                    'lead_source' => $lead->source_label ?? $lead->lead_source,
                    'lead_status' => null,
                    'status_color' => $lead->status_color,
                    'priority_color' => $lead->priority_color,
                    'priority_label' => $lead->priority_label,
                    'formatted_deal_value' => $lead->formatted_deal_value,
                ],
                'stats' => [
                    'total_renewals' => $renewals->count(),
                    'total_posters' => $totalPosters,
                    'completed_posters' => $completedPosters,
                    'pending_posters' => max(0, $totalPosters - $completedPosters),
                    'overdue_posters' => $projects->filter(fn($p) => $p->is_overdue)->sum(fn($p) => max(0, $p->onboarded_posters - $p->delivered_posters)),
                    'total_videos' => $totalVideos,
                    'completed_videos' => $completedVideos,
                    'pending_videos' => max(0, $totalVideos - $completedVideos),
                    'overdue_videos' => $projects->filter(fn($p) => $p->is_overdue)->sum(fn($p) => max(0, $p->onboarded_videos - $p->delivered_videos)),
                ],
                'table_rows' => $tableRows,
            ],
        ]);
    }

    public function designingDashboard(Request $request): JsonResponse
    {
        $user = auth()->user();
        abort_unless($user->belongsToDesigningDepartment() || $user->canViewProjectsDashboardSwitcher() || $user->hasAdminLikeRole(), 403);

        $designDeptId = Department::whereRaw('LOWER(name) LIKE ?', ['%design%'])->value('id');

        $designProjects = $this->visibleProjectsQuery($user)
            ->where('department_id', $designDeptId)
            ->get();
        $designProjects->load('timesheets');

        $totalPosters = 0;
        $totalVideos = 0;
        $completedPosters = 0;
        $completedVideos = 0;
        $pendingPosters = 0;
        $pendingVideos = 0;
        $overduePosters = 0;
        $overdueVideos = 0;

        foreach ($designProjects as $project) {
            $posterCountCustom = 0;
            $videoCountCustom = 0;
            $endDateCustom = null;
            if (is_array($project->custom_form_data)) {
                foreach ($project->custom_form_data as $field) {
                    $label = strtolower(trim((string) ($field['label'] ?? ($field['key'] ?? ''))));
                    $value = trim((string) ($field['value'] ?? ''));
                    if ($label === 'number of posters' || $label === 'number of poster') {
                        $posterCountCustom = (int) $value;
                    } elseif ($label === 'number of videos' || $label === 'number of video') {
                        $videoCountCustom = (int) $value;
                    } elseif ($label === 'end date') {
                        $endDateCustom = $value;
                    }
                }
            }

            $projectPostersDelivered = (int) $project->timesheets->sum('poster_count');
            $projectVideosDelivered = (int) $project->timesheets->sum('video_count');
            $projectPostersPending = max(0, $posterCountCustom - $projectPostersDelivered);
            $projectVideosPending = max(0, $videoCountCustom - $projectVideosDelivered);

            $totalPosters += $posterCountCustom;
            $totalVideos += $videoCountCustom;
            $completedPosters += $projectPostersDelivered;
            $completedVideos += $projectVideosDelivered;
            $pendingPosters += $projectPostersPending;
            $pendingVideos += $projectVideosPending;

            $end = $endDateCustom ? Carbon::parse($endDateCustom)->startOfDay() : $this->projectDeliveryDate($project);
            $isOverdue = $end && $end->isPast() && ($projectPostersPending > 0 || $projectVideosPending > 0);
            if ($isOverdue) {
                $overduePosters += $projectPostersPending;
                $overdueVideos += $projectVideosPending;
            }
        }

        $isTl = $this->shouldLimitToAssignedProjects($user);
        $userIds = [$user->id];
        if ($isTl) {
            $userIds = array_merge($userIds, $designProjects
                ->flatMap(fn($p) => Arr::wrap($p->project_allocated_employee_user_ids))
                ->map(fn($id) => (int) $id)->filter()->unique()->values()->toArray());
        }

        $userPosterTarget = (int) DesignSettingTarget::whereIn('user_id', $userIds)
            ->whereRaw('LOWER(product_type) = ?', ['poster'])->where('is_active', true)->sum('daily_target');
        $userVideoTarget = (int) DesignSettingTarget::whereIn('user_id', $userIds)
            ->whereRaw('LOWER(product_type) = ?', ['video'])->where('is_active', true)->sum('daily_target');

        $stats = [
            'daily_target_posters' => $userPosterTarget,
            'daily_target_videos' => $userVideoTarget,
            'overdue_posters' => $overduePosters,
            'overdue_videos' => $overdueVideos,
            'total_accounts' => $designProjects->count(),
            'total_posters' => $totalPosters,
            'total_videos' => $totalVideos,
            'completed_posters' => $completedPosters,
            'completed_videos' => $completedVideos,
            'pending_posters' => max(0, $pendingPosters - $overduePosters),
            'pending_videos' => max(0, $pendingVideos - $overdueVideos),
        ];

        $filterAccountId = trim((string) $request->query('project_id', ''));
        $filterDate = trim((string) $request->query('date', Carbon::today()->toDateString()));
        $filterStatus = trim((string) $request->query('status', ''));

        $filteredProjects = $designProjects;
        if ($filterAccountId !== '') {
            $filteredProjects = $filteredProjects->where('id', (int) $filterAccountId);
        }
        if ($filterStatus !== '') {
            $filteredProjects = $filteredProjects->filter(function ($project) use ($filterStatus) {
                $deliveryDate = $this->projectDeliveryDate($project);
                $isOverdue = $deliveryDate && $deliveryDate->isPast() && $project->project_execution_status !== 'delivered';
                return match ($filterStatus) {
                    'waiting_approval' => ! $project->content_calendar_approved,
                    'inprogress' => in_array($project->project_execution_status, ['ontrack', 'hold'], true),
                    'waiting_review' => strtolower(trim((string) $project->production_approval_status)) === 'approval',
                    'completed' => $project->project_execution_status === 'delivered',
                    'overdue' => $isOverdue,
                    default => true,
                };
            });
        }

        $today = Carbon::today()->startOfDay();

        $tasks = $filteredProjects->map(function ($project) use ($filterDate, $today, $user) {
            $timesheetQuery = ProjectTimesheet::where('production_initiation_id', $project->id)
                ->whereDate('timesheet_date', $filterDate);
            if ($this->shouldLimitToEmployeeProjects($user)) {
                $timesheetQuery->where('user_id', $user->id);
            }
            $timesheet = $timesheetQuery->first();

            $startDateCustom = null;
            $endDateCustom = null;
            $tenureCustom = null;
            $posterCountCustom = 0;
            $videoCountCustom = 0;
            if (is_array($project->custom_form_data)) {
                foreach ($project->custom_form_data as $field) {
                    $label = strtolower(trim((string) ($field['label'] ?? ($field['key'] ?? ''))));
                    $value = trim((string) ($field['value'] ?? ''));
                    if ($label === 'start date') $startDateCustom = $value;
                    elseif ($label === 'end date') $endDateCustom = $value;
                    elseif ($label === 'tenure') $tenureCustom = strtolower($value);
                    elseif ($label === 'number of posters' || $label === 'number of poster') $posterCountCustom = (int) $value;
                    elseif ($label === 'number of videos' || $label === 'number of video') $videoCountCustom = (int) $value;
                }
            }

            $start = $startDateCustom ? Carbon::parse($startDateCustom)->startOfDay() : ($project->production_approval_reviewed_at ?: ($project->project_allocated_at ?: $project->created_at));
            $start = $start ? Carbon::parse($start)->startOfDay() : null;
            $end = $endDateCustom ? Carbon::parse($endDateCustom)->startOfDay() : $this->projectDeliveryDate($project);
            $end = $end ? Carbon::parse($end)->startOfDay() : null;

            $targetDate = Carbon::parse($filterDate)->startOfDay();
            $deliveredPosters = (int) $project->timesheets->sum('poster_count');
            $deliveredVideos = (int) $project->timesheets->sum('video_count');
            $remainingPosters = max(0, $posterCountCustom - $deliveredPosters);
            $remainingVideos = max(0, $videoCountCustom - $deliveredVideos);

            $referenceDate = $end && $end->gte($today) ? $today : $targetDate;
            $remainingDays = $end ? max(1, (int) $referenceDate->diffInDays($end) + 1) : 1;

            $committedPosters = $timesheet ? (int) $timesheet->committed_posters : 0;
            $committedVideos = $timesheet ? (int) $timesheet->committed_videos : 0;

            return [
                'production_initiation_id' => $project->id,
                'product_name' => $project->product_name,
                'company_name' => $project->company_name ?: ($project->lead?->company_name ?: 'No Company'),
                'account_name' => $project->product_name . ' (' . ($project->company_name ?: ($project->lead?->company_name ?: 'No Company')) . ')',
                'committed_posters' => $committedPosters,
                'committed_videos' => $committedVideos,
                'waiting_posters' => $timesheet ? (int) $timesheet->waiting_posters : 0,
                'waiting_videos' => $timesheet ? (int) $timesheet->waiting_videos : 0,
                'completed_posters' => $timesheet ? (int) $timesheet->poster_count : 0,
                'completed_videos' => $timesheet ? (int) $timesheet->video_count : 0,
                'start_date' => $start ? $start->format('d M Y') : null,
                'end_date' => $end ? $end->format('d M Y') : null,
                'tenure' => ucfirst($tenureCustom ?: 'daily'),
                'day_closing_update' => $timesheet ? $timesheet->day_closing_update : '',
                'pending_posters' => $remainingPosters,
                'pending_videos' => $remainingVideos,
                'remaining_days' => $remainingDays,
                'per_day_posters' => (int) ceil($remainingPosters / $remainingDays),
                'per_day_videos' => (int) ceil($remainingVideos / $remainingDays),
                'is_overdue' => $end && $end->lt($today) && ($remainingPosters > 0 || $remainingVideos > 0),
            ];
        })
            ->filter(fn($t) => $t['committed_posters'] > 0 || $t['committed_videos'] > 0)
            ->values();

        $overdueTasksList = $tasks->filter(fn($t) => $t['is_overdue'])->values();
        $todayPlannedTasks = $tasks->filter(fn($t) => ! $t['is_overdue'])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'selected_dashboard' => 'design',
                'can_view_projects_dashboard_switcher' => (bool) $user->canViewProjectsDashboardSwitcher(),
                'available_dashboards' => $user->canViewProjectsDashboardSwitcher() ? ['development', 'dm', 'design', 'testing'] : [],
                'stats' => $stats,
                'design_projects' => $designProjects->map(fn($p) => ['id' => $p->id, 'product_name' => $p->product_name])->values(),
                'today_planned_tasks' => $todayPlannedTasks,
                'overdue_tasks_list' => $overdueTasksList,
                'is_tl' => $isTl,
                'team_members' => $isTl ? $this->availableTeamMembers($user) : [],
                'employee_timesheet_tasks' => $this->getEmployeeTimesheetTasksData($user, 'design', [
                    'date_from' => $filterDate,
                    'date_to' => $filterDate,
                    'project_id' => $filterAccountId,
                ]),
                'filters' => [
                    'project_id' => $filterAccountId,
                    'date' => $filterDate,
                    'status' => $filterStatus,
                ],
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Testing Department Dashboard — mobile mirror of
    //  App\Http\Controllers\ProjectController::dashboard()'s 'testing' branch
    //  + resources/views/pages/projects/testing-dashboard.blade.php /
    //  testing-details.blade.php. Same statuses (open/moved_to_testing treated
    //  as one 'open' bucket, ongoing, retesting, completed), same counts, same
    //  unscoped (company-only, via ProjectTestingDetail's BelongsToCompany
    //  global scope) visibility — web applies no extra branch/user scoping
    //  here either, so mobile matches that exactly rather than introducing a
    //  narrower view the web page doesn't have.
    //
    //  GET /mobile/projects/testing-dashboard
    // ─────────────────────────────────────────────────────────────────────────
    public function testingDashboard(Request $request): JsonResponse
    {
        $user = auth()->user();
        abort_unless($user->belongsToTestingDepartment() || $user->hasTestingLikeRole() || $user->canViewProjectsDashboardSwitcher() || $user->hasAdminLikeRole(), 403);

        $testingHandovers = ProjectTestingDetail::with([
            'productionInitiation.leadProduct',
            'productionInitiation.product',
            'productionInitiation.lead',
            'productionInitiation.bugs',
            'movedBy',
            'testingTl',
        ])->latest()->get();

        $activeStatus = (string) $request->query('status', 'open');

        $openCount = $testingHandovers->whereIn('status', ['moved_to_testing', 'open'])->count();
        $ongoingCount = $testingHandovers->where('status', 'ongoing')->count();
        $retestingCount = $testingHandovers->where('status', 'retesting')->count();
        $completedCount = $testingHandovers->where('status', 'completed')->count();
        $readyLaunchCount = $testingHandovers->whereIn('status', ['ready_launch', 'ready_to_launch'])->count();

        $filteredHandovers = match ($activeStatus) {
            'ongoing' => $testingHandovers->where('status', 'ongoing'),
            'retesting' => $testingHandovers->where('status', 'retesting'),
            'completed' => $testingHandovers->where('status', 'completed'),
            'ready_launch', 'ready_to_launch' => $testingHandovers->filter(fn ($h) => in_array($h->status, ['ready_launch', 'ready_to_launch'], true)),
            default => $testingHandovers->filter(fn ($h) => in_array($h->status, ['moved_to_testing', 'open'], true)),
        };

        if (! in_array($activeStatus, ['open', 'ongoing', 'retesting', 'completed', 'ready_launch', 'ready_to_launch'], true)) {
            $activeStatus = 'open';
        }

        $employeeTimesheetTasks = $this->getEmployeeTimesheetTasksData($user, 'testing', $request->all());

        return response()->json([
            'success' => true,
            'data' => [
                'selected_dashboard' => 'testing',
                'can_view_projects_dashboard_switcher' => (bool) $user->canViewProjectsDashboardSwitcher(),
                'available_dashboards' => $user->canViewProjectsDashboardSwitcher() ? ['development', 'dm', 'design', 'testing'] : [],
                'active_status' => $activeStatus,
                'stats' => [
                    'open' => $openCount,
                    'ongoing' => $ongoingCount,
                    'retesting' => $retestingCount,
                    'completed' => $completedCount,
                    'ready_launch' => $readyLaunchCount,
                ],
                'handovers' => $filteredHandovers->values()->map(fn ($h) => $this->serializeTestingHandover($h))->all(),
                'employee_timesheet_tasks' => $employeeTimesheetTasks,
            ],
        ]);
    }

    /**
     * GET /mobile/projects/testing-dashboard/{productionInitiation}
     * Mirrors ProjectController::testingDetails() — the "View Details" screen
     * reached from a Testing Dashboard card.
     */
    public function testingProjectDetails(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $productionInitiation->load([
            'leadProduct',
            'product',
            'lead',
            'testingDetails.movedBy',
            'testingDetails.testingTl',
            'bugs.createdBy',
        ]);

        $latestHandover = $productionInitiation->testingDetails()->latest()->first();
        $bugs = $productionInitiation->bugs()->with('createdBy')->latest()->get();
        $summaryData = $this->buildTestingSummaryData($productionInitiation);

        return response()->json([
            'success' => true,
            'data' => [
                'project' => $this->serializeProjectSummary($productionInitiation),
                'handover' => $latestHandover ? $this->serializeHandoverDetail($latestHandover) : null,
                'bugs' => $bugs->map(fn ($b) => $this->serializeBug($b, $request->user()))->values()->all(),
                'summary_data' => $summaryData,
            ],
        ]);
    }

    public function testingSummaryReport(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $summaryData = $this->buildTestingSummaryData($productionInitiation);

        return response()->json([
            'success' => true,
            'data' => $summaryData,
        ]);
    }

    public function exportTestingSummaryReportPdf(Request $request, ProductionInitiation $productionInitiation)
    {
        $summaryData = $this->buildTestingSummaryData($productionInitiation);
        $safeName = Str::slug($summaryData['projectName'] ?: 'Project-' . $productionInitiation->id);
        $filename = 'Testing-Summary-' . $safeName . '-' . now()->format('Ymd_His') . '.pdf';

        $pdf = Pdf::loadView('pages.projects.testing-summary-pdf', $summaryData)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ]);

        if ($request->query('view') === 'preview') {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * POST /mobile/projects/testing-dashboard/{productionInitiation}/status
     * Mirrors ProjectController::updateTestingStatus() exactly (same allowed
     * values, updates the latest handover row only).
     */
    public function updateTestingStatus(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', \Illuminate\Validation\Rule::in(['open', 'moved_to_testing', 'ongoing', 'retesting', 'completed', 'ready_launch', 'ready_to_launch'])],
        ]);

        $status = $validated['status'];
        if ($status === 'ready_to_launch') {
            $status = 'ready_launch';
        }

        $latestHandover = $productionInitiation->testingDetails()->latest()->first();
        if (! $latestHandover) {
            return response()->json(['success' => false, 'message' => 'No testing handover found for this project.'], 404);
        }

        $latestHandover->update(['status' => $status]);
        $latestHandover->load(['movedBy', 'testingTl']);

        if ($status === 'ready_launch') {
            $this->sendReadyLaunchNotification($productionInitiation, $latestHandover);
        }

        $message = $status === 'ready_launch'
            ? 'QA Status updated to Ready Launch! Notification email sent to Developer, TL, and Project Coordinator.'
            : 'Testing status updated successfully.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $this->serializeHandoverDetail($latestHandover),
        ]);
    }

    private function sendReadyLaunchNotification(ProductionInitiation $project, \App\Models\ProjectTestingDetail $testingDetail): void
    {
        try {
            $project->loadMissing(['leadProduct', 'product', 'lead', 'bugs']);
            $testingDetail->loadMissing(['movedBy', 'testingTl']);

            // 1. Developers
            $devUsers = collect();
            if ($testingDetail->movedBy) {
                $devUsers->push($testingDetail->movedBy);
            }
            if (! empty($project->project_allocated_employee_user_ids)) {
                $allocatedDevs = User::whereIn('id', (array) $project->project_allocated_employee_user_ids)
                    ->where('is_active', true)
                    ->get();
                $devUsers = $devUsers->merge($allocatedDevs);
            }
            $devEmails = $devUsers->pluck('email')->filter()->unique()->values()->all();

            // 2. Developer TLs
            $tlUsers = collect();
            if (! empty($project->project_allocated_tl_user_ids)) {
                $allocatedTls = User::whereIn('id', (array) $project->project_allocated_tl_user_ids)
                    ->where('is_active', true)
                    ->get();
                $tlUsers = $tlUsers->merge($allocatedTls);
            }
            foreach ($devUsers as $devUser) {
                if (is_object($devUser) && method_exists($devUser, 'mappedManagers')) {
                    $tlUsers = $tlUsers->merge($devUser->mappedManagers()->get());
                }
            }
            $devTlEmails = $tlUsers->pluck('email')->filter()->unique()->values()->all();

            // 3. Developer Project Coordinators
            $coordinatorUsers = User::where('is_active', true)
                ->get()
                ->filter(fn ($u) => $u->isDevelopmentProjectCoordinator());
            $coordinatorEmails = $coordinatorUsers->pluck('email')
                ->filter()
                ->merge(['projects@saitechnosolutions.net'])
                ->unique()
                ->values()
                ->all();

            // Recipients: Developers & TLs as TO, Coordinator as CC
            $toEmails = array_values(array_unique(array_filter(array_merge($devEmails, $devTlEmails))));
            if (empty($toEmails)) {
                $toEmails = $coordinatorEmails;
            }

            $primaryTo = array_shift($toEmails) ?: 'projects@saitechnosolutions.net';
            $ccEmails = array_values(array_unique(array_filter(array_merge(
                $toEmails,
                $coordinatorEmails,
                ['projects@saitechnosolutions.net']
            ))));

            $ccEmails = array_values(array_diff($ccEmails, [$primaryTo]));

            Mail::to($primaryTo)
                ->cc($ccEmails)
                ->send(new \App\Mail\ProjectReadyLaunchMail($project, $testingDetail));
        } catch (\Throwable $e) {
            Log::error('Failed sending Project Ready Launch notification mail: ' . $e->getMessage(), [
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * POST /mobile/projects/{productionInitiation}/bugs
     * Mirrors ProjectController::storeBug() exactly — including the 15s
     * duplicate-submission guard and public-disk file storage. Called both
     * from the Testing Department's testing-details screen and the
     * Development side's Project Detail "Testing" tab, same as web.
     */
    public function storeBug(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $user = $request->user();
        $canAddBug = $user && (
            $user->belongsToTestingDepartment() ||
            $user->hasTestingLikeRole() ||
            $user->isSuperAdmin() ||
            $user->isCompanyAdmin()
        );

        if (! $canAddBug) {
            return response()->json([
                'success' => false,
                'message' => 'Only Testing Department can report bugs.',
            ], 403);
        }

        $validated = $request->validate([
            'description'   => ['required', 'string', 'max:5000'],
            'priority'      => ['required', \Illuminate\Validation\Rule::in(['High', 'Medium', 'Low'])],
            'attachment'    => ['nullable', 'file', 'max:20480'],
            'attachments'   => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:20480'],
        ]);

        $existingBug = ProjectBug::where('production_initiation_id', $productionInitiation->id)
            ->where('created_by_user_id', auth()->id())
            ->where('description', $validated['description'])
            ->where('created_at', '>=', now()->subSeconds(15))
            ->first();

        if ($existingBug) {
            return response()->json([
                'success' => true,
                'message' => 'Bug report already submitted.',
                'data' => $this->serializeBug($existingBug->load('createdBy')),
            ]);
        }

        $folder = public_path('uploads/project-bugs');
        if (! file_exists($folder)) {
            mkdir($folder, 0777, true);
        }

        $storedAttachments = [];
        $firstAttachmentPath = null;
        $firstAttachmentName = null;

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                if ($file && $file->isValid()) {
                    $origName = $file->getClientOriginalName();
                    $ext = $file->getClientOriginalExtension();
                    $fileName = time() . '_' . Str::random(8) . ($ext ? '.' . $ext : '');
                    $file->move($folder, $fileName);
                    $path = 'uploads/project-bugs/' . $fileName;

                    $storedAttachments[] = [
                        'path' => $path,
                        'name' => $origName,
                    ];

                    if (! $firstAttachmentPath) {
                        $firstAttachmentPath = $path;
                        $firstAttachmentName = $origName;
                    }
                }
            }
        }

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            if ($file && $file->isValid()) {
                $origName = $file->getClientOriginalName();
                $ext = $file->getClientOriginalExtension();
                $fileName = time() . '_' . Str::random(8) . ($ext ? '.' . $ext : '');
                $file->move($folder, $fileName);
                $path = 'uploads/project-bugs/' . $fileName;

                $storedAttachments[] = [
                    'path' => $path,
                    'name' => $origName,
                ];

                if (! $firstAttachmentPath) {
                    $firstAttachmentPath = $path;
                    $firstAttachmentName = $origName;
                }
            }
        }

        $bug = $productionInitiation->bugs()->create([
            'company_id'               => auth()->user()?->company_id,
            'lead_id'                  => $productionInitiation->lead_id,
            'lead_product_id'          => $productionInitiation->lead_product_id,
            'description'              => $validated['description'],
            'priority'                 => $validated['priority'],
            'attachment_path'          => $firstAttachmentPath,
            'attachment_original_name' => $firstAttachmentName,
            'attachments'              => ! empty($storedAttachments) ? $storedAttachments : null,
            'status'                   => 'pending',
            'developer_status'         => 'pending',
            'tester_status'            => 'pending',
            'reopen_count'             => 0,
            'created_by_user_id'       => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bug reported successfully to project testing.',
            'data' => $this->serializeBug($bug->load('createdBy')),
        ], 201);
    }

    /**
     * PATCH /mobile/projects/bugs/{bug}/status
     * Mirrors ProjectController::updateBugStatus() exactly.
     */
    public function updateBugStatus(Request $request, ProjectBug $bug): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user && (
            $user->isSuperAdmin() ||
            $user->isCompanyAdmin()
        );
        $isTestingUser = $user && (
            $user->belongsToTestingDepartment() ||
            $user->hasTestingLikeRole()
        );
        $isDevUser = $user && ! $isTestingUser && (
            $user->belongsToDevelopmentDepartment() ||
            $user->hasDevelopmentLikeRole() ||
            $user->isDevelopmentProjectCoordinator() ||
            $user->isDevelopmentTeam()
        );

        $canEditDeveloperStatus = ! $isTestingUser && ($isDevUser || $isAdmin);
        $canEditTesterStatus = $isTestingUser || $isAdmin;

        $remarks = trim((string) $request->input('remarks', ''));
        if (empty($remarks) || mb_strlen($remarks) < 2) {
            return response()->json(['success' => false, 'message' => 'Remarks is mandatory when updating bug status (minimum 2 characters).'], 422);
        }

        $messages = [];
        $updatedAny = false;

        // Check developer status update
        $rawDev = $request->input('developer_status');
        if (! $rawDev && $request->input('status_type') === 'developer') {
            $rawDev = $request->input('status');
        }
        if ($rawDev) {
            $valDev = strtolower(trim((string) $rawDev));
            if (in_array($valDev, ['ongoing', 'pending', 'completed'], true)) {
                if (! $canEditDeveloperStatus) {
                    return response()->json(['success' => false, 'message' => 'Only Development team can update Developer status.'], 403);
                }
                $oldDev = $bug->developer_status ?: 'pending';
                $bug->developer_status = $valDev;
                $bug->status = $valDev;
                $bug->addStatusHistory($user, 'developer', $oldDev, $valDev, $remarks);
                $messages[] = 'Dev: ' . ucfirst($valDev);
                $updatedAny = true;
            }
        }

        // Check tester status update
        $rawTester = $request->input('tester_status');
        if (! $rawTester && $request->input('status_type') === 'tester') {
            $rawTester = $request->input('status');
        }
        if ($rawTester) {
            $valTester = strtolower(trim((string) $rawTester));
            if (in_array($valTester, ['closed', 'reopen', 'pending'], true)) {
                if (! $canEditTesterStatus) {
                    return response()->json(['success' => false, 'message' => 'Only Testing Department can update Tester status.'], 403);
                }
                if ($valTester === 'reopen' && $bug->tester_status !== 'reopen') {
                    $bug->increment('reopen_count');
                }
                $oldTester = $bug->tester_status ?: 'pending';
                $bug->tester_status = $valTester;
                $bug->status = $valTester;
                $bug->addStatusHistory($user, 'tester', $oldTester, $valTester, $remarks);
                $messages[] = 'Tester: ' . ucfirst($valTester);
                $updatedAny = true;
            }
        }

        if (! $updatedAny) {
            $roleType = $isTestingUser ? 'tester' : 'developer';
            $curStatus = $roleType === 'developer' ? ($bug->developer_status ?: 'pending') : ($bug->tester_status ?: 'pending');
            $bug->addStatusHistory($user, $roleType, $curStatus, $curStatus, $remarks);
            $messages[] = 'Remarks recorded';
        }

        $bug->save();

        return response()->json([
            'success' => true,
            'message' => 'Bug status updated successfully.',
            'data' => $this->serializeBug($bug->fresh(['createdBy'])),
        ]);
    }

    /**
     * POST /mobile/projects/{productionInitiation}/move-to-testing
     * Mirrors ProjectController::moveToTesting() exactly, including the
     * notification email (TO the selected Testing TL, CC'd to
     * projects@saitechnosolutions.net + the project's Development TLs).
     * Development-side action — reached from the mobile Project Detail
     * screen's "Testing" tab, not the Testing Department dashboard.
     */
    public function moveToTesting(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $validated = $request->validate([
            'credentials' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'testing_tl_id' => ['nullable', 'exists:users,id'],
        ]);

        $testingDetail = $productionInitiation->testingDetails()->create([
            'company_id' => auth()->user()?->company_id,
            'lead_id' => $productionInitiation->lead_id,
            'lead_product_id' => $productionInitiation->lead_product_id,
            'credentials' => $validated['credentials'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'moved_to_testing',
            'moved_by_user_id' => auth()->id(),
            'testing_tl_id' => $validated['testing_tl_id'] ?? null,
        ]);

        $testingTl = ! empty($validated['testing_tl_id']) ? User::find($validated['testing_tl_id']) : null;
        $toEmail = $testingTl?->email ?: 'projects@saitechnosolutions.net';

        $filterDevUsers = function ($collection) {
            return $collection->filter(function ($u) {
                if (! is_object($u)) return false;
                $roles = method_exists($u, 'resolvedRoles') ? $u->resolvedRoles(true) : ($u->roles ?? collect());
                $deptNames = strtolower($roles->map(fn ($r) => $r->department?->name)->filter()->implode(' '));
                $roleNames = strtolower($roles->implode('display_name', ' ') . ' ' . $roles->implode('name', ' '));
                return str_contains($deptNames, 'development')
                    || str_contains($roleNames, 'development')
                    || str_contains($roleNames, 'software')
                    || str_contains($roleNames, 'web')
                    || str_contains($roleNames, 'app');
            })->pluck('email')->filter()->all();
        };

        $userDevTlUsers = auth()->user()?->mappedManagers()->get() ?? collect();
        $allocatedDevTlUsers = $this->allocatedTlUsers($productionInitiation);

        $ccEmails = array_values(array_unique(array_filter(array_merge(
            ['projects@saitechnosolutions.net'],
            $filterDevUsers($userDevTlUsers),
            $filterDevUsers($allocatedDevTlUsers)
        ))));
        $ccEmails = array_values(array_diff($ccEmails, [$toEmail]));

        try {
            Mail::to($toEmail)
                ->cc($ccEmails)
                ->send(new \App\Mail\ProjectTestingNotificationMail($productionInitiation, $testingDetail));
        } catch (\Throwable $e) {
            Log::error('Failed sending Project Testing notification mail (mobile): ' . $e->getMessage());
        }

        $testingDetail->load(['movedBy', 'testingTl']);

        return response()->json([
            'success' => true,
            'message' => 'Project details updated and moved to Testing. Notification email sent to Testing TL.',
            'data' => $this->serializeHandoverDetail($testingDetail),
        ], 201);
    }

    /** Compact row for the Testing Dashboard's handover list. */
    private function serializeTestingHandover(ProjectTestingDetail $handover): array
    {
        $proj = $handover->productionInitiation;
        $allBugs = $proj?->bugs ?? collect();

        return [
            'id' => $handover->id,
            'production_initiation_id' => $handover->production_initiation_id,
            'status' => $handover->status,
            'project_name' => $proj?->leadProduct?->name
                ?? $proj?->product?->name
                ?? ($proj?->lead?->company_name ? $proj->lead->company_name . ' Project' : 'Project #' . $handover->production_initiation_id),
            'company_name' => $proj?->lead?->company_name,
            'moved_at' => optional($handover->created_at)->toIso8601String(),
            'developer_name' => $handover->movedBy?->name ?? 'Developer Team',
            'delivery_date' => $proj ? optional($this->projectDeliveryDate($proj))->format('Y-m-d') : null,
            'total_bugs' => $allBugs->count(),
            'resolved_bugs' => $allBugs->whereIn('status', ['fixed', 'closed', 'resolved'])->count(),
        ];
    }

    /** Full handover payload for the testing-details / Testing-tab screens. */
    private function serializeHandoverDetail(ProjectTestingDetail $handover): array
    {
        return [
            'id' => $handover->id,
            'production_initiation_id' => $handover->production_initiation_id,
            'status' => $handover->status,
            'credentials' => $handover->credentials,
            'notes' => $handover->notes,
            'moved_at' => optional($handover->created_at)->toIso8601String(),
            'developer_name' => $handover->movedBy?->name ?? 'Dev Team',
            'testing_tl' => $handover->testingTl ? [
                'id' => $handover->testingTl->id,
                'name' => $handover->testingTl->name,
            ] : null,
        ];
    }

    private function serializeBug(ProjectBug $bug, ?User $user = null): array
    {
        if (! $user) {
            $user = auth()->user();
        }
        $isAdmin = $user && (
            $user->isSuperAdmin() ||
            $user->isCompanyAdmin()
        );
        $isTestingUser = $user && (
            $user->belongsToTestingDepartment() ||
            $user->hasTestingLikeRole()
        );
        $isDevUser = $user && ! $isTestingUser && (
            $user->belongsToDevelopmentDepartment() ||
            $user->hasDevelopmentLikeRole() ||
            $user->isDevelopmentProjectCoordinator() ||
            $user->isDevelopmentTeam()
        );

        $canEditDeveloperStatus = ! $isTestingUser && ($isDevUser || $isAdmin);
        $canEditTesterStatus = $isTestingUser || $isAdmin;

        return [
            'id' => $bug->id,
            'production_initiation_id' => $bug->production_initiation_id,
            'description' => $bug->description,
            'priority' => $bug->priority ?: 'Medium',
            'status' => $bug->status,
            'developer_status' => $bug->developer_status ?: 'pending',
            'tester_status' => $bug->tester_status ?: 'pending',
            'developer_remarks' => $bug->developer_remarks,
            'tester_remarks' => $bug->tester_remarks,
            'latest_remarks' => $bug->latest_remarks,
            'reopen_count' => (int) ($bug->reopen_count ?? 0),
            'attachment_url' => $bug->attachment_path ? asset($bug->attachment_path) : null,
            'attachment_name' => $bug->attachment_original_name,
            'attachments' => $bug->attachment_list,
            'status_history' => is_array($bug->status_history) ? $bug->status_history : [],
            'can_edit_developer_status' => $canEditDeveloperStatus,
            'can_edit_tester_status' => $canEditTesterStatus,
            'created_at' => optional($bug->created_at)->toIso8601String(),
            'created_by' => $bug->createdBy ? [
                'id' => $bug->createdBy->id,
                'name' => $bug->createdBy->name,
            ] : null,
        ];
    }

    public function updatePlannedTask(Request $request): JsonResponse
    {
        $user = auth()->user();
        abort_unless($user->belongsToDesigningDepartment(), 403);

        $validated = $request->validate([
            'production_initiation_id' => ['required', 'integer'],
            'timesheet_date' => ['required', 'date'],
            'committed_posters' => ['required', 'integer', 'min:0', 'max:100000'],
            'committed_videos' => ['required', 'integer', 'min:0', 'max:100000'],
            'waiting_posters' => ['required', 'integer', 'min:0', 'max:100000'],
            'waiting_videos' => ['required', 'integer', 'min:0', 'max:100000'],
            'poster_count' => ['required', 'integer', 'min:0', 'max:100000'],
            'video_count' => ['required', 'integer', 'min:0', 'max:100000'],
            'day_closing_update' => ['nullable', 'string'],
        ]);

        if (($validated['poster_count'] + $validated['waiting_posters']) > $validated['committed_posters']) {
            return response()->json([
                'success' => false,
                'message' => "Completed + Waiting posters cannot exceed Committed posters ({$validated['committed_posters']}).",
            ], 422);
        }
        if (($validated['video_count'] + $validated['waiting_videos']) > $validated['committed_videos']) {
            return response()->json([
                'success' => false,
                'message' => "Completed + Waiting videos cannot exceed Committed videos ({$validated['committed_videos']}).",
            ], 422);
        }

        $project = $this->visibleProjectsQuery($user)->whereKey($validated['production_initiation_id'])->firstOrFail();
        $timesheetDate = Carbon::parse($validated['timesheet_date'])->toDateString();

        $timesheet = ProjectTimesheet::where('production_initiation_id', $project->id)
            ->where('user_id', $user->id)
            ->whereDate('timesheet_date', $timesheetDate)
            ->first();

        $payload = [
            'committed_posters' => $validated['committed_posters'],
            'committed_videos' => $validated['committed_videos'],
            'waiting_posters' => $validated['waiting_posters'],
            'waiting_videos' => $validated['waiting_videos'],
            'poster_count' => $validated['poster_count'],
            'video_count' => $validated['video_count'],
            'day_closing_update' => $validated['day_closing_update'] ?: ($timesheet?->day_closing_update ?? ''),
        ];

        if ($timesheet) {
            $timesheet->update($payload);
        } else {
            $timesheet = ProjectTimesheet::create($payload + [
                'company_id' => $project->company_id,
                'production_initiation_id' => $project->id,
                'user_id' => $user->id,
                'timesheet_date' => $timesheetDate,
                'project_delivery_date' => $this->projectDeliveryDate($project)?->toDateString(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Planned task details updated successfully.',
            'data' => $this->serializeTimesheet($timesheet),
        ]);
    }

    public function allocateDailyTask(Request $request): JsonResponse
    {
        $user = auth()->user();
        abort_unless($user->belongsToDesigningDepartment(), 403);

        $validated = $request->validate([
            'assigned_user_id' => ['required', 'integer', 'exists:users,id'],
            'timesheet_date' => ['required', 'date'],
            'allocations' => ['required', 'array'],
            'allocations.*.production_initiation_id' => ['required', 'integer', 'exists:production_initiations,id'],
            'allocations.*.committed_posters' => ['required', 'integer', 'min:0', 'max:100000'],
            'allocations.*.committed_videos' => ['required', 'integer', 'min:0', 'max:100000'],
            'allocations.*.selected' => ['nullable'],
        ]);

        $isTl = $this->shouldLimitToAssignedProjects($user);
        $assignedUserId = (int) $validated['assigned_user_id'];

        if (! $isTl && $assignedUserId !== $user->id) {
            return response()->json(['success' => false, 'message' => 'You can only allocate tasks to yourself.'], 403);
        }

        // Mobile sends only the chosen allocations already (no 'selected' key at
        // all, unlike web's checkbox-based full list) — treat absence of the key
        // as "selected", same effective result either way.
        $allocations = collect($validated['allocations'])->filter(function ($a) {
            if (! array_key_exists('selected', $a)) return true;
            return in_array($a['selected'], ['1', 1, true], true);
        });

        if ($allocations->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Please select at least one account/project to allocate tasks.'], 422);
        }

        $posterTarget = (int) DesignSettingTarget::where('user_id', $assignedUserId)
            ->whereRaw('LOWER(product_type) = ?', ['poster'])->where('is_active', true)->value('daily_target');
        $videoTarget = (int) DesignSettingTarget::where('user_id', $assignedUserId)
            ->whereRaw('LOWER(product_type) = ?', ['video'])->where('is_active', true)->value('daily_target');

        foreach ($allocations as $alloc) {
            $committedPosters = (int) $alloc['committed_posters'];
            $committedVideos = (int) $alloc['committed_videos'];
            if ($committedPosters > 0 && $committedPosters < $posterTarget) {
                return response()->json(['success' => false, 'message' => "Committed posters cannot be less than your daily target of {$posterTarget}."], 422);
            }
            if ($committedVideos > 0 && $committedVideos < $videoTarget) {
                return response()->json(['success' => false, 'message' => "Committed videos cannot be less than your daily target of {$videoTarget}."], 422);
            }
        }

        $timesheetDate = Carbon::parse($validated['timesheet_date'])->toDateString();

        foreach ($allocations as $alloc) {
            $project = $this->visibleProjectsQuery($user)->whereKey((int) $alloc['production_initiation_id'])->firstOrFail();
            $committedPosters = (int) $alloc['committed_posters'];
            $committedVideos = (int) $alloc['committed_videos'];

            $timesheet = ProjectTimesheet::where('production_initiation_id', $project->id)
                ->where('user_id', $assignedUserId)
                ->whereDate('timesheet_date', $timesheetDate)
                ->first();

            if ($timesheet) {
                $timesheet->update(['committed_posters' => $committedPosters, 'committed_videos' => $committedVideos]);
            } else {
                ProjectTimesheet::create([
                    'company_id' => $project->company_id,
                    'production_initiation_id' => $project->id,
                    'user_id' => $assignedUserId,
                    'timesheet_date' => $timesheetDate,
                    'project_delivery_date' => $this->projectDeliveryDate($project)?->toDateString(),
                    'committed_posters' => $committedPosters,
                    'committed_videos' => $committedVideos,
                    'waiting_posters' => 0,
                    'waiting_videos' => 0,
                    'poster_count' => 0,
                    'video_count' => 0,
                    'day_closing_update' => '',
                ]);
            }
        }

        return response()->json(['success' => true, 'message' => 'Daily task allocated successfully.']);
    }

    public function updateContentCalendarSheet(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $user = auth()->user();
        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);

        if ($productionInitiation->content_calendar_approved) {
            return response()->json([
                'success' => false,
                'message' => 'Content Calendar is already approved. You cannot change the Google Sheet URL.',
            ], 422);
        }

        $validated = $request->validate(['content_calendar_sheet_url' => ['nullable', 'url', 'max:2000']]);
        $productionInitiation->update(['content_calendar_sheet_url' => $validated['content_calendar_sheet_url'] ?: null]);

        return response()->json(['success' => true, 'message' => 'Content Calendar Google Sheet URL updated successfully.']);
    }

    public function approveContentCalendar(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $user = auth()->user();
        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);

        if (! $user->belongsToDesigningDepartment()) {
            return response()->json(['success' => false, 'message' => 'Only members of the Designing department can approve the Content Calendar.'], 403);
        }
        if ($productionInitiation->content_calendar_approved) {
            return response()->json(['success' => false, 'message' => 'Content Calendar is already approved.'], 422);
        }

        $validated = $request->validate(['remarks' => ['required', 'string', 'min:3', 'max:5000']]);
        $productionInitiation->update([
            'content_calendar_approved' => true,
            'content_calendar_remarks' => $validated['remarks'],
        ]);

        return response()->json(['success' => true, 'message' => 'Content Calendar approved successfully with remarks.']);
    }

    public function fetchContentCalendarData(Request $request, ProductionInitiation $productionInitiation): JsonResponse
    {
        $user = auth()->user();
        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);

        $rawUrl = (string) ($productionInitiation->content_calendar_sheet_url ?? '');
        if (empty($rawUrl)) {
            return response()->json(['error' => 'No sheet URL configured for this project.'], 422);
        }

        $csvUrl = $this->buildGoogleSheetCsvUrl($rawUrl);
        if (! $csvUrl) {
            return response()->json(['error' => 'Invalid Google Sheets URL. Please reconfigure.'], 422);
        }

        try {
            $response = Http::timeout(20)->withHeaders(['Accept' => 'text/csv,text/plain,*/*'])->get($csvUrl);
            if (! $response->successful()) {
                return response()->json(['error' => 'Google Sheet fetch failed (HTTP ' . $response->status() . '). Make sure the sheet is publicly accessible.'], 502);
            }
            return response()->json(['csv' => $response->body()]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    private function buildGoogleSheetCsvUrl(string $raw): ?string
    {
        $raw = trim((string) preg_replace('/#.*$/', '', $raw));

        if (str_contains($raw, 'output=csv') || str_contains($raw, 'format=csv')) {
            return $raw;
        }
        if (preg_match('#^(https://docs\.google\.com/spreadsheets/d/e/[A-Za-z0-9_-]+)/pub(html)?(\?.*)?$#', $raw, $m)) {
            return $m[1] . '/pub?output=csv';
        }
        if (preg_match('#/spreadsheets/d/([A-Za-z0-9_-]+)#', $raw, $m)) {
            $sheetId = $m[1];
            $gid = '0';
            if (preg_match('/[?&]gid=([0-9]+)/', $raw, $gm)) {
                $gid = $gm[1];
            }
            return 'https://docs.google.com/spreadsheets/d/' . $sheetId . '/export?format=csv&gid=' . $gid;
        }
        return null;
    }

    public function resolveTimesheetDepartmentSlug(ProjectTimesheet $timesheet): string
    {
        // 1. Check assigned user's role department
        $userDepts = $timesheet->user?->roles?->map(function ($r) {
            return strtolower(trim($r->department?->name ?? ''));
        })->filter()->all() ?? [];

        foreach ($userDepts as $deptName) {
            if (str_contains($deptName, 'develop') || str_contains($deptName, 'software') || str_contains($deptName, 'web') || str_contains($deptName, 'app')) {
                return 'development';
            }
            if (str_contains($deptName, 'design') || str_contains($deptName, 'video')) {
                return 'designing';
            }
            if (str_contains($deptName, 'digital') || str_contains($deptName, 'marketing') || str_contains($deptName, 'dm') || str_contains($deptName, 'smm') || str_contains($deptName, 'seo')) {
                return 'digital_marketing';
            }
        }

        // 2. Check employee onboarding / intern joining form departments
        $extraDeptNames = array_filter([
            strtolower(trim($timesheet->user?->employeeOnboarding?->department?->name ?? '')),
            strtolower(trim($timesheet->user?->internJoiningForm?->department?->name ?? '')),
        ]);
        foreach ($extraDeptNames as $deptName) {
            if (str_contains($deptName, 'develop') || str_contains($deptName, 'software') || str_contains($deptName, 'web') || str_contains($deptName, 'app')) {
                return 'development';
            }
            if (str_contains($deptName, 'design') || str_contains($deptName, 'video')) {
                return 'designing';
            }
            if (str_contains($deptName, 'digital') || str_contains($deptName, 'marketing') || str_contains($deptName, 'dm') || str_contains($deptName, 'smm') || str_contains($deptName, 'seo')) {
                return 'digital_marketing';
            }
        }

        // 3. Check user's role names directly
        $roleNames = $timesheet->user?->roles?->pluck('name')->map(fn($n) => strtolower(trim($n)))->all() ?? [];
        foreach ($roleNames as $roleName) {
            if (str_contains($roleName, 'develop') || str_contains($roleName, 'flutter') || str_contains($roleName, 'laravel') || str_contains($roleName, 'react') || str_contains($roleName, 'frontend') || str_contains($roleName, 'backend') || str_contains($roleName, 'fullstack')) {
                return 'development';
            }
            if (str_contains($roleName, 'design') || str_contains($roleName, 'graphic') || str_contains($roleName, 'ui') || str_contains($roleName, 'ux') || str_contains($roleName, 'video')) {
                return 'designing';
            }
            if (str_contains($roleName, 'digital') || str_contains($roleName, 'marketing') || str_contains($roleName, 'dm') || str_contains($roleName, 'smm') || str_contains($roleName, 'seo')) {
                return 'digital_marketing';
            }
        }

        // 4. Check project department
        $projDeptName = strtolower(trim($timesheet->project?->department?->name ?? ''));
        $projDeptId = (int) ($timesheet->project?->department_id ?? 0);

        if ($projDeptId === 1 || str_contains($projDeptName, 'develop') || str_contains($projDeptName, 'software') || str_contains($projDeptName, 'web') || str_contains($projDeptName, 'app')) {
            return 'development';
        }
        if ($projDeptId === 2 || str_contains($projDeptName, 'design') || str_contains($projDeptName, 'video')) {
            return 'designing';
        }
        if ($projDeptId === 3 || str_contains($projDeptName, 'digital') || str_contains($projDeptName, 'marketing') || str_contains($projDeptName, 'dm') || str_contains($projDeptName, 'smm') || str_contains($projDeptName, 'seo')) {
            return 'digital_marketing';
        }

        // 5. Fallback to product name
        $productName = strtolower(trim($timesheet->project?->product_name ?: ($timesheet->project?->leadProduct?->product_name ?: '')));
        if (str_contains($productName, 'design') || str_contains($productName, 'poster') || str_contains($productName, 'logo') || str_contains($productName, 'video') || str_contains($productName, 'creative')) {
            return 'designing';
        }
        if (str_contains($productName, 'seo') || str_contains($productName, 'social media') || str_contains($productName, 'smm') || str_contains($productName, 'campaign') || str_contains($productName, 'marketing')) {
            return 'digital_marketing';
        }
        if (str_contains($productName, 'develop') || str_contains($productName, 'website') || str_contains($productName, 'app') || str_contains($productName, 'software')) {
            return 'development';
        }

        return 'other';
    }

    private function buildTestingSummaryData(ProductionInitiation $project): array
    {
        $project->loadMissing([
            'leadProduct',
            'product',
            'lead',
            'department',
            'testingDetails.movedBy',
            'testingDetails.testingTl',
            'bugs.createdBy',
        ]);

        $latestHandover = $project->testingDetails()->latest()->first();
        $bugs = $project->bugs()->with('createdBy')->latest()->get();

        // Allocated Developers
        $devUsers = collect();
        if ($latestHandover?->movedBy) {
            $devUsers->push($latestHandover->movedBy);
        }
        if (! empty($project->project_allocated_employee_user_ids)) {
            $allocatedDevs = User::whereIn('id', (array) $project->project_allocated_employee_user_ids)
                ->where('is_active', true)
                ->get();
            $devUsers = $devUsers->merge($allocatedDevs);
        }
        $devUsers = $devUsers->unique('id')->values()->map(fn($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
        ]);

        // Allocated Team Leads
        $tlUsers = collect();
        if (! empty($project->project_allocated_tl_user_ids)) {
            $allocatedTls = User::whereIn('id', (array) $project->project_allocated_tl_user_ids)
                ->where('is_active', true)
                ->get();
            $tlUsers = $tlUsers->merge($allocatedTls);
        }
        $tlUsers = $tlUsers->unique('id')->values()->map(fn($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
        ]);

        // Project Title
        $projectName = $project->leadProduct?->name 
            ?? $project->product?->name 
            ?? ($project->lead?->company_name ? $project->lead->company_name . ' Project' : 'Project #' . $project->id);

        // Client info
        $clientName = $project->lead?->company_name 
            ?? $project->lead?->contact_person_name 
            ?? 'N/A';
        $clientPhone = $project->lead?->phone_number;
        $clientEmail = $project->lead?->email;

        // QA Status
        $qaRawStatus = $latestHandover?->status ?? 'open';
        $qaStatusInfo = match($qaRawStatus) {
            'ready_launch', 'ready_to_launch' => ['label' => 'Ready to Launch', 'icon' => '🚀', 'color' => '#047857', 'bg' => '#ecfdf5', 'border' => '#a7f3d0'],
            'completed' => ['label' => 'Completed (QA Passed)', 'icon' => '✅', 'color' => '#15803d', 'bg' => '#f0fdf4', 'border' => '#bbf7d0'],
            'retesting' => ['label' => 'Retesting Phase', 'icon' => '🟪', 'color' => '#6d28d9', 'bg' => '#f5f3ff', 'border' => '#ddd6fe'],
            'ongoing' => ['label' => 'Ongoing Testing', 'icon' => '🟦', 'color' => '#0369a1', 'bg' => '#f0f9ff', 'border' => '#bae6fd'],
            default => ['label' => 'Open (New Handover)', 'icon' => '🟧', 'color' => '#c2410c', 'bg' => '#fff7ed', 'border' => '#fed7aa'],
        };

        // Bug Metrics Breakdown
        $totalBugs = $bugs->count();
        $highBugs = $bugs->where('priority', 'High')->count();
        $medBugs = $bugs->where('priority', 'Medium')->count();
        $lowBugs = $bugs->where('priority', 'Low')->count();

        $devCompleted = 0;
        $devOngoing = 0;
        $devPending = 0;

        $testerClosed = 0;
        $testerReopen = 0;
        $testerPending = 0;
        $totalReopens = 0;

        $processedBugs = $bugs->map(function ($bug, $index) use (&$devCompleted, &$devOngoing, &$devPending, &$testerClosed, &$testerReopen, &$testerPending, &$totalReopens) {
            $rawDev = strtolower(trim((string) ($bug->developer_status ?: ($bug->status === 'ongoing' ? 'ongoing' : (in_array($bug->status, ['completed', 'fixed', 'closed']) ? 'completed' : 'pending')))));
            if (! in_array($rawDev, ['ongoing', 'pending', 'completed'], true)) {
                $rawDev = 'pending';
            }
            if ($rawDev === 'completed') $devCompleted++;
            elseif ($rawDev === 'ongoing') $devOngoing++;
            else $devPending++;

            $rawTester = strtolower(trim((string) ($bug->tester_status ?: ($bug->status === 'closed' ? 'closed' : ($bug->status === 'reopen' ? 'reopen' : 'pending')))));
            if (! in_array($rawTester, ['closed', 'reopen', 'pending'], true)) {
                $rawTester = 'pending';
            }
            if ($rawTester === 'closed') $testerClosed++;
            elseif ($rawTester === 'reopen') $testerReopen++;
            else $testerPending++;

            $reopenCount = (int) ($bug->reopen_count ?? 0);
            $totalReopens += $reopenCount;

            $attList = $bug->attachment_list;
            $enrichedAttachments = array_map(function ($att) {
                $path = $att['path'] ?? '';
                $name = $att['name'] ?? basename($path);
                $isImg = (bool) preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $name ?: $path);
                return [
                    'name' => $name,
                    'url' => $att['url'] ?? asset($path),
                    'path' => $path,
                    'is_image' => $isImg,
                ];
            }, $attList);

            return [
                'id' => $bug->id,
                'index' => $index + 1,
                'priority' => $bug->priority ?: 'Medium',
                'description' => $bug->description,
                'created_by' => $bug->createdBy?->name ?? 'QA Tester',
                'created_at' => $bug->created_at?->format('d M Y, h:i A'),
                'raw_dev_status' => $rawDev,
                'raw_tester_status' => $rawTester,
                'reopen_count' => $reopenCount,
                'developer_remarks' => $bug->developer_remarks,
                'tester_remarks' => $bug->tester_remarks,
                'latest_remarks' => $bug->latest_remarks,
                'status_history' => is_array($bug->status_history) ? $bug->status_history : [],
                'attachments' => $enrichedAttachments,
            ];
        });

        $company = $project->company ?? (auth()->user()?->company ?? Company::first());
        $passRate = $totalBugs > 0 ? round(($testerClosed / $totalBugs) * 100) : 100;

        return [
            'projectId' => $project->id,
            'projectName' => $projectName,
            'clientName' => $clientName,
            'clientPhone' => $clientPhone,
            'clientEmail' => $clientEmail,
            'devUsers' => $devUsers,
            'tlUsers' => $tlUsers,
            'qaStatusInfo' => $qaStatusInfo,
            'qaRawStatus' => $qaRawStatus,
            'totalBugs' => $totalBugs,
            'highBugs' => $highBugs,
            'medBugs' => $medBugs,
            'lowBugs' => $lowBugs,
            'devCompleted' => $devCompleted,
            'devOngoing' => $devOngoing,
            'devPending' => $devPending,
            'testerClosed' => $testerClosed,
            'testerReopen' => $testerReopen,
            'testerPending' => $testerPending,
            'totalReopens' => $totalReopens,
            'passRate' => $passRate,
            'bugs' => $processedBugs,
            'company' => $company ? ['id' => $company->id, 'name' => $company->name] : null,
            'generatedAt' => now()->format('d M Y, h:i A'),
            'testingBulletins' => $this->generateTestingBulletins($processedBugs, $qaRawStatus, $totalReopens),
        ];
    }

    private function generateTestingBulletins($bugs, string $qaRawStatus, int $totalReopens): array
    {
        $categoriesMap = [
            'ui' => [
                'title' => 'UI / UX & Responsive Design',
                'icon' => '🎨',
                'keywords' => ['ui', 'ux', 'layout', 'design', 'css', 'align', 'alignment', 'button', 'color', 'modal', 'popup', 'font', 'spacing', 'responsive', 'mobile', 'screen', 'view', 'table', 'badge', 'logo', 'header', 'footer', 'overflow', 'scroll', 'padding', 'margin'],
                'desc' => 'Visual presentation, component styling, responsive layouts across screen sizes, and modal popups.',
            ],
            'form' => [
                'title' => 'Form Validation & Input Controls',
                'icon' => '📝',
                'keywords' => ['form', 'input', 'field', 'validation', 'dropdown', 'select', 'upload', 'attachment', 'submit', 'checkbox', 'radio', 'required', 'email', 'phone', 'empty', 'char', 'length', 'file', 'image', 'preview'],
                'desc' => 'Interactive input controls, required validations, file attachments, and submit operations.',
            ],
            'nav' => [
                'title' => 'Navigation & Route Integrity',
                'icon' => '🧭',
                'keywords' => ['nav', 'menu', 'link', 'route', 'redirect', 'tab', 'pagination', 'url', 'back', 'sidebar', 'breadcrumb', 'href', 'forward'],
                'desc' => 'Link routing, navigation workflows, tab switching, and redirection consistency.',
            ],
            'auth' => [
                'title' => 'Authentication & Access Control',
                'icon' => '🔐',
                'keywords' => ['login', 'signup', 'auth', 'password', 'role', 'permission', 'session', 'token', 'logout', 'user', 'access', 'security', 'privilege', 'admin'],
                'desc' => 'User credentials, authentication states, role permissions, and access privileges.',
            ],
            'workflow' => [
                'title' => 'Workflow & Core Business Logic',
                'icon' => '⚙️',
                'keywords' => ['status', 'save', 'update', 'delete', 'calculate', 'price', 'total', 'order', 'lead', 'invoice', 'report', 'export', 'download', 'pdf', 'mail', 'email', 'notification', 'filter', 'search', 'process', 'stage', 'phase', 'handover'],
                'desc' => 'Business rules execution, data updates, status transitions, notifications, and document exports.',
            ],
            'performance' => [
                'title' => 'Performance & Error Handling',
                'icon' => '⚡',
                'keywords' => ['slow', 'load', 'preloader', 'loading', 'crash', 'error', 'exception', '500', '404', 'blank', 'freeze', 'bug', 'fail', 'broken', 'timeout', 'query', 'speed'],
                'desc' => 'System load times, preloaders, exception traps, and application stability.',
            ],
        ];

        $detectedCategories = [];
        $keyFindings = [];

        foreach ($bugs as $bug) {
            $desc = trim((string) ($bug['description'] ?? ''));
            if ($desc === '') continue;

            $descLower = strtolower($desc);
            $matchedAny = false;

            foreach ($categoriesMap as $catKey => $catMeta) {
                foreach ($catMeta['keywords'] as $kw) {
                    if (str_contains($descLower, $kw)) {
                        $detectedCategories[$catKey] = true;
                        $matchedAny = true;
                        break;
                    }
                }
            }

            if (! $matchedAny) {
                $detectedCategories['workflow'] = true;
            }

            $firstSentence = preg_split('/(\. |\n|\r)/', $desc)[0] ?? $desc;
            $cleanSnippet = Str::limit(trim($firstSentence), 140, '...');

            $keyFindings[] = [
                'index' => $bug['index'] ?? 1,
                'priority' => $bug['priority'] ?? 'Medium',
                'summary' => $cleanSnippet,
                'full_description' => $desc,
                'raw_dev_status' => $bug['raw_dev_status'] ?? 'pending',
                'raw_tester_status' => $bug['raw_tester_status'] ?? 'pending',
                'reopen_count' => (int) ($bug['reopen_count'] ?? 0),
                'developer_remarks' => $bug['developer_remarks'] ?? null,
                'tester_remarks' => $bug['tester_remarks'] ?? null,
                'status_history' => $bug['status_history'] ?? [],
            ];
        }

        $modulesCovered = [];
        if (! empty($detectedCategories)) {
            foreach ($detectedCategories as $catKey => $val) {
                if (isset($categoriesMap[$catKey])) {
                    $modulesCovered[] = $categoriesMap[$catKey];
                }
            }
        } else {
            $modulesCovered = [
                $categoriesMap['workflow'],
                $categoriesMap['ui'],
                $categoriesMap['form'],
            ];
        }

        $total = count($bugs);
        $closed = count(array_filter($keyFindings, fn($b) => $b['raw_tester_status'] === 'closed'));
        $highCount = count(array_filter($keyFindings, fn($b) => $b['priority'] === 'High'));

        $bulletinPoints = [];

        $moduleNames = implode(', ', array_map(fn($m) => $m['title'], array_slice($modulesCovered, 0, 3)));
        if ($total > 0) {
            $bulletinPoints[] = "Comprehensive quality assessment executed across {$total} test scenarios, focusing on {$moduleNames}.";
        } else {
            $bulletinPoints[] = "Full end-to-end sanity and functional testing executed across core modules including {$moduleNames}.";
        }

        if ($total > 0) {
            $resolutionRate = round(($closed / $total) * 100);
            $bulletinPoints[] = "Logged {$total} defect(s) (including {$highCount} High Priority). Currently, {$closed} defect(s) ({$resolutionRate}%) are officially verified and closed by QA.";
        } else {
            $bulletinPoints[] = "Zero blocking defects or regressions were logged during testing. All evaluated workflows passed verification.";
        }

        if ($totalReopens > 0) {
            $bulletinPoints[] = "{$totalReopens} reopen cycle(s) were conducted by QA to confirm all regression edge cases and developer fixes were thoroughly tested.";
        } else {
            $bulletinPoints[] = "All fixes resolved by the development team verified successfully without requiring reopen cycles.";
        }

        $bugsWithRemarks = count(array_filter($bugs->toArray() ?? [], function ($b) {
            return ! empty($b['developer_remarks']) || ! empty($b['tester_remarks']) || ! empty($b['status_history']);
        }));
        if ($bugsWithRemarks > 0) {
            $bulletinPoints[] = "Mandatory developer resolution remarks and QA verification notes are recorded for {$bugsWithRemarks} defect item(s).";
        }

        $verdict = match($qaRawStatus) {
            'ready_launch', 'ready_to_launch' => 'QA Certified Ready for Launch: All acceptance criteria and critical bug resolutions have been validated. Project is cleared for production release.',
            'completed' => 'QA Testing Completed: Core functionality and reported issues have been verified. Final deployment signoff is in progress.',
            'retesting' => 'Active Retesting Phase: Developer patches are currently undergoing secondary QA verification to confirm resolution.',
            'ongoing' => 'Ongoing QA Testing: Quality audit is actively in progress between QA and Development teams.',
            default => 'Initial Handover & Inspection: QA team is executing baseline test cases following development handover.',
        };
        $bulletinPoints[] = $verdict;

        return [
            'modulesCovered' => $modulesCovered,
            'keyFindings' => $keyFindings,
            'bulletinPoints' => $bulletinPoints,
        ];
    }

    private function getEmployeeTimesheetTasksData(User $viewer, string $deptType, array $filters = []): array
    {
        $isAdminLike = $viewer->hasAdminLikeRole();
        $isTl = ! $isAdminLike && $this->isUserTl($viewer);
        $isEmployeeOnly = ! $isAdminLike && ! $isTl;

        $deptIds = match ($deptType) {
            'design', 'designing' => Department::whereRaw('LOWER(name) LIKE ?', ['%design%'])->pluck('id')->toArray(),
            'dm', 'digital_marketing' => Department::where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
            })->pluck('id')->toArray(),
            'testing', 'qa' => Department::whereRaw('LOWER(name) LIKE ?', ['%testing%'])->orWhereRaw('LOWER(name) LIKE ?', ['%qa%'])->pluck('id')->toArray(),
            default => Department::whereRaw('LOWER(name) LIKE ?', ['%develop%'])->pluck('id')->toArray(),
        };

        if ($isEmployeeOnly) {
            $scopedEmployees = collect([$viewer]);
        } else {
            $empQuery = User::query()
                ->with(['roles.department'])
                ->where('is_active', true)
                ->when($viewer->company_id, fn ($q) => $q->where('company_id', $viewer->company_id));

            $empQuery->where(function ($q) use ($deptIds, $deptType) {
                $q->whereHas('roles.department', fn ($dq) => $dq->whereIn('id', $deptIds))
                  ->orWhereHas('roles', function ($rq) use ($deptType) {
                      match ($deptType) {
                          'design', 'designing' => $rq->whereRaw('LOWER(name) LIKE ?', ['%design%']),
                          'dm', 'digital_marketing' => $rq->whereRaw('LOWER(name) LIKE ?', ['%digital%'])->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']),
                          'testing', 'qa' => $rq->whereRaw('LOWER(name) LIKE ?', ['%test%'])->orWhereRaw('LOWER(name) LIKE ?', ['%qa%']),
                          default => $rq->whereRaw('LOWER(name) LIKE ?', ['%develop%'])->orWhereRaw('LOWER(name) LIKE ?', ['%software%'])->orWhereRaw('LOWER(name) LIKE ?', ['%web%'])->orWhereRaw('LOWER(name) LIKE ?', ['%app%']),
                      };
                  })
                  ->orWhereHas('employeeOnboarding.department', fn ($dq) => $dq->whereIn('id', $deptIds))
                  ->orWhereHas('internJoiningForm.department', fn ($dq) => $dq->whereIn('id', $deptIds));
            });

            $scopedEmployees = $empQuery->orderBy('name')->get();

            if ($isTl) {
                $tlProjectMemberIds = ProductionInitiation::query()
                    ->where(function ($q) use ($viewer) {
                        $q->whereJsonContains('project_allocated_tl_user_ids', $viewer->id)
                          ->orWhere('initiated_by', $viewer->id);
                    })
                    ->get()
                    ->flatMap(fn ($p) => Arr::wrap($p->project_allocated_employee_user_ids))
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->unique()
                    ->toArray();

                if (!empty($tlProjectMemberIds)) {
                    $additionalMembers = User::whereIn('id', $tlProjectMemberIds)
                        ->where('is_active', true)
                        ->where('company_id', $viewer->company_id)
                        ->get();
                    $scopedEmployees = $scopedEmployees->concat($additionalMembers);
                }

                if (! $scopedEmployees->contains('id', $viewer->id)) {
                    $scopedEmployees->push($viewer);
                }
            }

            $scopedEmployees = $scopedEmployees->reject(function ($e) use ($viewer) {
                return (int)$e->id !== (int)$viewer->id && ($e->hasAdminLikeRole() || $e->isCompanyAdmin() || $e->hasRole('super_admin'));
            });

            $scopedEmployees = $scopedEmployees->unique('id')->sortBy('name')->values();
        }

        $filterEmployeeId = (int) ($filters['employee_id'] ?? ($filters['team_member_id'] ?? 0));
        if ($filterEmployeeId > 0 && ($isAdminLike || $isTl)) {
            $scopedEmployees = $scopedEmployees->filter(fn ($e) => (int) $e->id === $filterEmployeeId)->values();
        }

        $employeeIds = $scopedEmployees->pluck('id')->all();

        $dateFrom = $filters['date_from'] ?? ($filters['date'] ?? null);
        $dateTo = $filters['date_to'] ?? ($filters['date'] ?? null);

        if (!$dateFrom && !$dateTo) {
            $dateFrom = Carbon::now()->startOfMonth()->toDateString();
            $dateTo = Carbon::now()->endOfMonth()->toDateString();
        } elseif ($dateFrom && !$dateTo) {
            $dateTo = $dateFrom;
        } elseif (!$dateFrom && $dateTo) {
            $dateFrom = $dateTo;
        }

        try {
            $parsedFrom = Carbon::parse($dateFrom)->startOfDay()->toDateString();
            $parsedTo = Carbon::parse($dateTo)->endOfDay()->toDateString();
        } catch (\Throwable) {
            $parsedFrom = Carbon::now()->startOfMonth()->toDateString();
            $parsedTo = Carbon::now()->endOfMonth()->toDateString();
        }

        $allTasks = collect();
        if (!empty($employeeIds)) {
            $tasksQuery = ProductionTask::query()
                ->with(['project:id,product_name,company_name,lead_id', 'project.lead:id,company_name,contact_name', 'creator:id,name'])
                ->whereIn('assigned_to', $employeeIds);

            if ($parsedFrom === $parsedTo) {
                $tasksQuery->whereDate('task_date', $parsedFrom);
            } else {
                $tasksQuery->whereBetween('task_date', [$parsedFrom, $parsedTo]);
            }

            $allTasks = $tasksQuery->orderByDesc('task_date')->orderByDesc('id')->get();
        }
        $tasksByUser = $allTasks->groupBy('assigned_to');

        $allTimesheets = collect();
        if (!empty($employeeIds)) {
            $timesheetQuery = ProjectTimesheet::query()
                ->with(['project:id,product_name,company_name,lead_id', 'project.lead:id,company_name,contact_name'])
                ->whereIn('user_id', $employeeIds);

            if ($parsedFrom === $parsedTo) {
                $timesheetQuery->whereDate('timesheet_date', $parsedFrom);
            } else {
                $timesheetQuery->whereBetween('timesheet_date', [$parsedFrom, $parsedTo]);
            }

            $allTimesheets = $timesheetQuery->orderByDesc('timesheet_date')->orderByDesc('id')->get();
        }
        $timesheetsByUser = $allTimesheets->groupBy('user_id');

        $todayStr = Carbon::today()->toDateString();
        $employeeRecords = $scopedEmployees->map(function (User $emp) use ($tasksByUser, $timesheetsByUser, $viewer, $todayStr) {
            $empTasks = $tasksByUser->get($emp->id, collect());
            $empTimesheets = $timesheetsByUser->get($emp->id, collect());

            $totalTasks = $empTasks->count();
            $completedTasks = $empTasks->where('status', 'completed')->count();
            $pendingTasks = $totalTasks - $completedTasks;

            $totalTimesheets = $empTimesheets->count();
            $latestTimesheet = $empTimesheets->first();
            $submittedToday = $empTimesheets->contains(fn ($ts) => ($ts->timesheet_date ? $ts->timesheet_date->toDateString() : '') === $todayStr);

            $status = 'not_submitted';
            if ($totalTimesheets > 0) {
                $hasCompleted = $empTimesheets->contains(fn ($ts) => strtolower((string)$ts->status) === 'completed');
                $hasOngoing = $empTimesheets->contains(fn ($ts) => strtolower((string)$ts->status) === 'ongoing');
                if ($hasCompleted) {
                    $status = 'completed';
                } elseif ($hasOngoing) {
                    $status = 'ongoing';
                } else {
                    $status = 'pending';
                }
            }

            $projectNames = collect();
            foreach ($empTasks as $t) {
                $pName = $t->project?->product_name ?: $t->product_name;
                if ($pName) $projectNames->push($pName);
            }
            foreach ($empTimesheets as $ts) {
                $pName = $ts->project?->product_name;
                if ($pName) $projectNames->push($pName);
            }
            $projectNames = $projectNames->unique()->values()->all();

            $roleDisplayName = $emp->roles->first()?->display_name ?: ($emp->roles->first()?->name ?: 'Team Member');
            $cleanRole = ucwords(str_replace(['company_1__', 'company_2__', 'company_3__', '_'], ['', '', '', ' '], $roleDisplayName));

            return [
                'id' => $emp->id,
                'name' => $emp->name,
                'email' => $emp->email,
                'designation' => $cleanRole,
                'initials' => strtoupper(substr(trim($emp->name), 0, 2)),
                'is_current_user' => (int) $emp->id === (int) $viewer->id,
                'projects' => $projectNames,
                'total_tasks' => $totalTasks,
                'completed_tasks' => $completedTasks,
                'pending_tasks' => $pendingTasks,
                'tasks' => $empTasks->map(function ($t) {
                    return [
                        'id' => $t->id,
                        'project_name' => $t->project?->product_name ?: ($t->product_name ?: 'General Task'),
                        'company_name' => $t->project?->company_name ?: ($t->project?->lead?->company_name ?: ($t->lead?->company_name ?: '')),
                        'task_date' => $t->task_date ? $t->task_date->format('d M Y') : '',
                        'task_description' => $t->task_description ?: 'No description',
                        'status' => strtolower((string)($t->status ?: 'pending')),
                        'created_by' => $t->creator?->name ?: 'System',
                    ];
                })->values()->all(),
                'total_timesheets' => $totalTimesheets,
                'submitted_today' => $submittedToday,
                'status' => $status,
                'latest_update' => $latestTimesheet ? $latestTimesheet->day_closing_update : '',
                'latest_date' => $latestTimesheet && $latestTimesheet->timesheet_date ? $latestTimesheet->timesheet_date->format('d M Y') : '',
                'total_posters' => (int) $empTimesheets->sum('poster_count'),
                'total_videos' => (int) $empTimesheets->sum('video_count'),
                'timesheets' => $empTimesheets->map(function ($ts) {
                    return [
                        'id' => $ts->id,
                        'project_name' => $ts->project?->product_name ?: 'General Project',
                        'company_name' => $ts->project?->company_name ?: ($ts->project?->lead?->company_name ?: ''),
                        'timesheet_date' => $ts->timesheet_date ? $ts->timesheet_date->format('d M Y') : '',
                        'status' => strtolower((string)($ts->status ?: 'pending')),
                        'day_closing_update' => $ts->day_closing_update ?: 'No update text',
                        'poster_count' => (int) $ts->poster_count,
                        'video_count' => (int) $ts->video_count,
                    ];
                })->values()->all(),
            ];
        });

        $totalEmployees = $employeeRecords->count();
        $submittedCount = $employeeRecords->filter(fn ($e) => $e['total_timesheets'] > 0)->count();
        $notSubmittedCount = $totalEmployees - $submittedCount;
        $totalTasksCount = $employeeRecords->sum('total_tasks');
        $completedTasksCount = $employeeRecords->sum('completed_tasks');
        $pendingTasksCount = $employeeRecords->sum('pending_tasks');

        $deptLabel = match ($deptType) {
            'design', 'designing' => 'Designing',
            'dm', 'digital_marketing' => 'Digital Marketing',
            'testing', 'qa' => 'Testing',
            default => 'Development',
        };

        return [
            'employees' => $employeeRecords->values()->all(),
            'summary' => [
                'total_employees' => $totalEmployees,
                'submitted_count' => $submittedCount,
                'not_submitted_count' => $notSubmittedCount,
                'total_tasks' => $totalTasksCount,
                'completed_tasks' => $completedTasksCount,
                'pending_tasks' => $pendingTasksCount,
            ],
            'department_label' => $deptLabel,
            'date_range' => [
                'from' => $parsedFrom,
                'to' => $parsedTo,
                'label' => ($parsedFrom === $parsedTo) ? Carbon::parse($parsedFrom)->format('d M Y') : Carbon::parse($parsedFrom)->format('d M Y') . ' - ' . Carbon::parse($parsedTo)->format('d M Y'),
            ],
            'is_tl' => $isTl,
            'is_admin' => $isAdminLike,
            'is_contributor' => $isEmployeeOnly,
        ];
    }

    private function getDmCampaignsData(User $viewer, array $filters, Request $request): array
    {
        $cmStart = Carbon::today()->startOfMonth()->toDateString();
        $cmEnd = Carbon::today()->endOfMonth()->toDateString();
        $today = Carbon::today()->startOfDay();

        $extendedParentIds = CustomerCampaign::whereNotNull('extended_from_id')
            ->pluck('extended_from_id')
            ->filter()
            ->unique()
            ->toArray();

        $campaignsQuery = CustomerCampaign::query()
            ->with([
                'lead:id,company_name,contact_name,mobile_number,email',
                'creator:id,name',
                'productionInitiation:id,product_name,company_name,department_id,project_allocated_employee_user_ids,project_allocated_tl_user_ids,tl_employee_allocations',
            ])
            ->when($viewer->company_id, fn ($q) => $q->where('customer_campaigns.company_id', $viewer->company_id));

        $isAdminLike = $viewer->hasAdminLikeRole();
        $isTl = ! $isAdminLike && $this->isUserTl($viewer);
        $isEmployeeOnly = ! $isAdminLike && ! $isTl;

        if ($isEmployeeOnly) {
            $campaignsQuery->where(function ($q) use ($viewer) {
                $q->where('customer_campaigns.created_by', $viewer->id)
                  ->orWhereHas('productionInitiation', function ($piq) use ($viewer) {
                      $piq->whereJsonContains('project_allocated_employee_user_ids', $viewer->id)
                          ->orWhere('tl_employee_allocations', 'LIKE', '%"' . $viewer->id . '"%');
                  });
            });
        } elseif ($isTl) {
            $dmDeptIds = Department::where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
            })->pluck('id')->toArray();

            $empQuery = User::query()
                ->where('is_active', true)
                ->when($viewer->company_id, fn ($q) => $q->where('company_id', $viewer->company_id))
                ->where(function ($q) use ($dmDeptIds) {
                    $q->whereHas('roles.department', fn ($dq) => $dq->whereIn('id', $dmDeptIds))
                      ->orWhereHas('roles', function ($rq) {
                          $rq->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
                             ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                             ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
                      })
                      ->orWhereHas('employeeOnboarding.department', fn ($dq) => $dq->whereIn('id', $dmDeptIds))
                      ->orWhereHas('internJoiningForm.department', fn ($dq) => $dq->whereIn('id', $dmDeptIds));
                });

            $dmEmpIds = $empQuery->pluck('id')->push($viewer->id)->unique()->filter()->values()->all();

            $campaignsQuery->where(function ($q) use ($viewer, $dmEmpIds) {
                $q->whereIn('customer_campaigns.created_by', $dmEmpIds)
                  ->orWhere('customer_campaigns.created_by', $viewer->id)
                  ->orWhereHas('productionInitiation', function ($piq) use ($viewer, $dmEmpIds) {
                      $piq->where(function ($sub) use ($viewer, $dmEmpIds) {
                          foreach ($dmEmpIds as $mId) {
                              $sub->orWhereJsonContains('project_allocated_employee_user_ids', $mId)
                                  ->orWhere('tl_employee_allocations', 'LIKE', '%"' . $mId . '"%');
                          }
                          $sub->orWhereJsonContains('project_allocated_tl_user_ids', $viewer->id);
                      });
                  });
            });
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $campaignsQuery->where(function ($q) use ($search) {
                $q->where('customer_campaigns.campaign_name', 'LIKE', "%{$search}%")
                  ->orWhere('customer_campaigns.platform', 'LIKE', "%{$search}%")
                  ->orWhereHas('lead', function ($lq) use ($search) {
                      $lq->where('company_name', 'LIKE', "%{$search}%")
                         ->orWhere('contact_name', 'LIKE', "%{$search}%")
                         ->orWhere('mobile_number', 'LIKE', "%{$search}%");
                  });
            });
        }

        $filterEmpId = (int) ($filters['employee_id'] ?? 0);
        if ($filterEmpId > 0) {
            $campaignsQuery->where(function ($q) use ($filterEmpId) {
                $q->where('customer_campaigns.created_by', $filterEmpId)
                  ->orWhereHas('productionInitiation', function ($piq) use ($filterEmpId) {
                      $piq->whereJsonContains('project_allocated_employee_user_ids', $filterEmpId)
                          ->orWhere('tl_employee_allocations', 'LIKE', '%"' . $filterEmpId . '"%');
                  });
            });
        }

        $allCampaigns = $campaignsQuery->latest('customer_campaigns.id')->get();

        $renewalItems = $allCampaigns->filter(function (CustomerCampaign $c) use ($cmStart, $cmEnd) {
            $endDate = $c->end_date ? $c->end_date->toDateString() : null;
            $createdAtDate = $c->created_at ? Carbon::parse($c->created_at)->toDateString() : null;

            $endsInCm = ($endDate && $endDate >= $cmStart && $endDate <= $cmEnd);
            $extendedInCm = (!empty($c->extended_from_id) && $createdAtDate && $createdAtDate >= $cmStart && $createdAtDate <= $cmEnd);

            return $endsInCm || $extendedInCm;
        })->map(function (CustomerCampaign $c) use ($cmStart, $cmEnd, $today, $extendedParentIds) {
            $endDate = $c->end_date ? $c->end_date->toDateString() : null;
            $createdAtDate = $c->created_at ? Carbon::parse($c->created_at)->toDateString() : null;

            $isRenewed = in_array($c->id, $extendedParentIds, true)
                || (!empty($c->extended_from_id) && $createdAtDate && $createdAtDate >= $cmStart && $createdAtDate <= $cmEnd);

            $daysRemaining = null;
            $daysRemainingText = '—';
            $isOverdue = false;
            if ($c->end_date) {
                $endCarbon = Carbon::parse($c->end_date)->startOfDay();
                if ($endCarbon->isPast() && ! $endCarbon->isToday()) {
                    $diff = $endCarbon->diffInDays($today);
                    $daysRemaining = -$diff;
                    $daysRemainingText = $diff . 'd ago';
                    $isOverdue = true;
                } elseif ($endCarbon->isToday()) {
                    $daysRemaining = 0;
                    $daysRemainingText = 'Today';
                } else {
                    $diff = $today->diffInDays($endCarbon);
                    $daysRemaining = $diff;
                    $daysRemainingText = $diff . 'd left';
                }
            }

            return [
                'id' => $c->id,
                'campaign_name' => $c->campaign_name ?: 'Campaign #' . $c->id,
                'platform' => $c->platform ?: 'meta',
                'lead_id' => $c->lead_id,
                'company_name' => $c->lead?->company_name ?: ($c->productionInitiation?->company_name ?: '—'),
                'contact_name' => $c->lead?->contact_name ?: '—',
                'mobile_number' => $c->lead?->mobile_number ?: '—',
                'start_date' => $c->start_date ? $c->start_date->format('d M Y') : '—',
                'end_date' => $c->end_date ? $c->end_date->format('d M Y') : '—',
                'raw_end_date' => $endDate,
                'days_remaining' => $daysRemaining,
                'days_remaining_text' => $daysRemainingText,
                'is_overdue' => $isOverdue,
                'budget_amount' => (float) ($c->budget_amount ?? 0),
                'budget_type' => ucfirst(strtolower($c->budget_type ?: 'monthly')),
                'is_extended' => !empty($c->extended_from_id),
                'is_renewed' => $isRenewed,
                'renewal_status' => $isRenewed ? 'renewed' : 'due',
                'renewal_badge_label' => $isRenewed ? 'Renewed' : 'Due for Renewal',
                'campaign_status' => strtolower((string) ($c->status ?: 'active')),
                'created_by_name' => $c->creator?->name ?: 'DM Team',
            ];
        })->sortBy(function ($item) {
            return ($item['is_renewed'] ? 1 : 0) . '_' . ($item['raw_end_date'] ?: '9999-99-99');
        })->values();

        $expiredItems = $allCampaigns->filter(function (CustomerCampaign $c) {
            return $c->isExpired();
        })->map(function (CustomerCampaign $c) use ($today, $extendedParentIds) {
            $isRenewed = in_array($c->id, $extendedParentIds, true);

            $overdueText = 'Expired';
            $overdueDays = 0;
            if ($c->end_date) {
                $endCarbon = Carbon::parse($c->end_date)->startOfDay();
                if ($endCarbon->isPast()) {
                    $diff = $endCarbon->diffInDays($today);
                    $overdueDays = $diff;
                    $overdueText = $diff === 0 ? 'Expired Today' : 'Expired ' . $diff . 'd ago';
                }
            }

            return [
                'id' => $c->id,
                'campaign_name' => $c->campaign_name ?: 'Campaign #' . $c->id,
                'platform' => $c->platform ?: 'meta',
                'lead_id' => $c->lead_id,
                'company_name' => $c->lead?->company_name ?: ($c->productionInitiation?->company_name ?: '—'),
                'contact_name' => $c->lead?->contact_name ?: '—',
                'mobile_number' => $c->lead?->mobile_number ?: '—',
                'start_date' => $c->start_date ? $c->start_date->format('d M Y') : '—',
                'end_date' => $c->end_date ? $c->end_date->format('d M Y') : '—',
                'raw_end_date' => $c->end_date ? $c->end_date->toDateString() : '1970-01-01',
                'overdue_text' => $overdueText,
                'overdue_days' => $overdueDays,
                'budget_amount' => (float) ($c->budget_amount ?? 0),
                'budget_type' => ucfirst(strtolower($c->budget_type ?: 'monthly')),
                'is_renewed' => $isRenewed,
                'renewal_badge_label' => $isRenewed ? 'Renewed' : 'Pending Renewal',
                'campaign_status' => strtolower((string) ($c->status ?: 'expired')),
                'created_by_name' => $c->creator?->name ?: 'DM Team',
            ];
        })->sortByDesc('raw_end_date')->values();

        $renewalsPage = max(1, (int) ($request->get('renewals_page') ?? $request->query('renewals_page', 1)));
        $renewalsPerPage = max(1, (int) ($request->get('renewals_per_page') ?? $request->query('renewals_per_page', 5)));
        $expiredPage = max(1, (int) ($request->get('expired_page') ?? $request->query('expired_page', 1)));
        $expiredPerPage = max(1, (int) ($request->get('expired_per_page') ?? $request->query('expired_per_page', 5)));

        $totalRenewals = $renewalItems->count();
        $totalExpired = $expiredItems->count();

        return [
            'renewal_campaigns' => $renewalItems->slice(($renewalsPage - 1) * $renewalsPerPage, $renewalsPerPage)->values()->all(),
            'expired_campaigns' => $expiredItems->slice(($expiredPage - 1) * $expiredPerPage, $expiredPerPage)->values()->all(),
            'renewal_has_more' => ($renewalsPage * $renewalsPerPage) < $totalRenewals,
            'expired_has_more' => ($expiredPage * $expiredPerPage) < $totalExpired,
            'summary' => [
                'total_renewals' => $totalRenewals,
                'due_renewals' => $renewalItems->where('is_renewed', false)->count(),
                'completed_renewals' => $renewalItems->where('is_renewed', true)->count(),
                'total_expired' => $totalExpired,
                'unrenewed_expired' => $expiredItems->where('is_renewed', false)->count(),
            ],
            'current_month_label' => Carbon::today()->format('F Y'),
        ];
    }

    private function getActiveTechnicalSeoProjectsData(User $user, array $dashboardFilters, Request $request): array
    {
        $query = ProductionInitiation::query()
            ->with($this->projectRelations())
            ->whereIn('production_approval_status', ['approval', 'approved'])
            ->where(function ($q) {
                $q->where('product_name', 'Technical SEO')
                  ->orWhere('product_name', 'LIKE', '%Technical SEO%');
            })
            ->whereNotIn('project_execution_status', ['delivered', 'cancelled', 'completed']);

        if ($user->company_id) {
            $query->where('company_id', $user->company_id);
        }

        if ($this->shouldLimitToAssignedProjects($user)) {
            $query->whereJsonContains('project_allocated_tl_user_ids', $user->id);
        } elseif ($this->shouldLimitToEmployeeProjects($user)) {
            $query->whereJsonContains('project_allocated_employee_user_ids', $user->id);
        }

        if (!empty($dashboardFilters['search'])) {
            $search = strtolower($dashboardFilters['search']);
            $query->where(function ($sq) use ($search) {
                $sq->where('company_name', 'LIKE', "%{$search}%")
                  ->orWhere('client_name', 'LIKE', "%{$search}%")
                  ->orWhere('product_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('lead', fn ($lq) => $lq->where('company_name', 'LIKE', "%{$search}%")
                                                      ->orWhere('contact_name', 'LIKE', "%{$search}%")
                                                      ->orWhere('mobile_number', 'LIKE', "%{$search}%"));
            });
        }

        $totalCount = (clone $query)->count();

        $page = max(1, (int) ($request->get('seo_page') ?? $request->query('seo_page', 1)));
        $perPage = max(1, (int) ($request->get('seo_per_page') ?? $request->query('seo_per_page', 5)));

        $pagedProjects = $query->latest('id')
            ->forPage($page, $perPage)
            ->get()
            ->map(function (ProductionInitiation $project) use ($user) {
                $project = $this->decorateProjectForUser($project, $user);
                $received = (float) ($project->leadProduct?->payments?->sum('amount') ?? $project->leadProduct?->amount_paid ?? 0);
                $project->project_value = (float) ($project->leadProduct?->total_price ?? 0);
                $project->received_amount = $received;
                $project->balance_amount = max(0, $project->project_value - $received);
                $project->project_delivery_date = $this->projectDeliveryDate($project);
                return $project;
            });

        return [
            'count' => $totalCount,
            'items' => $pagedProjects->map(fn($p) => $this->serializeProjectSummary($p))->values()->all(),
            'page' => $page,
            'per_page' => $perPage,
            'has_more' => ($page * $perPage) < $totalCount,
        ];
    }

    private function getPendingWelcomeCallProjectsData(User $user, string $departmentType, array $dashboardFilters, Request $request): array
    {
        $query = ProductionInitiation::query()
            ->with($this->projectRelations())
            ->whereIn('production_approval_status', ['approval', 'approved'])
            ->whereDoesntHave('projectUpdates', function ($q) {
                $q->where('type', 'welcome_call_update');
            });

        if ($departmentType === 'design') {
            $designDeptIds = Department::whereRaw('LOWER(name) LIKE ?', ['%design%'])->pluck('id')->toArray();
            $query->where(function ($q) use ($designDeptIds) {
                if (!empty($designDeptIds)) {
                    $q->whereIn('department_id', $designDeptIds);
                }
                $q->orWhereHas('department', fn ($dq) => $dq->whereRaw('LOWER(name) LIKE ?', ['%design%']));
            });
        } elseif ($departmentType === 'dm') {
            $dmDeptIds = Department::where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
            })->pluck('id')->toArray();
            $query->where(function ($q) use ($dmDeptIds) {
                if (!empty($dmDeptIds)) {
                    $q->whereIn('department_id', $dmDeptIds);
                }
                $q->orWhereHas('department', fn ($dq) => $dq->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
                                                            ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                                                            ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']));
            });
        } else {
            $devDeptIds = Department::whereRaw('LOWER(name) LIKE ?', ['%develop%'])->pluck('id')->toArray();
            $query->where(function ($q) use ($devDeptIds) {
                if (!empty($devDeptIds)) {
                    $q->whereIn('department_id', $devDeptIds);
                }
                $q->orWhereHas('department', fn ($dq) => $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%']))
                  ->orWhere(function ($sq) {
                      $sq->whereNull('department_id')
                         ->whereHas('product.category', fn ($cq) => $cq->whereRaw('LOWER(name) LIKE ?', ['%develop%']));
                  });
            });
        }

        if ($user->company_id) {
            $query->where('company_id', $user->company_id);
        }

        if ($this->shouldLimitToAssignedProjects($user)) {
            $query->whereJsonContains('project_allocated_tl_user_ids', $user->id);
        } elseif ($this->shouldLimitToEmployeeProjects($user)) {
            $query->whereJsonContains('project_allocated_employee_user_ids', $user->id);
        }

        if (!empty($dashboardFilters['search'])) {
            $search = strtolower($dashboardFilters['search']);
            $query->where(function ($sq) use ($search) {
                $sq->where('company_name', 'LIKE', "%{$search}%")
                  ->orWhere('client_name', 'LIKE', "%{$search}%")
                  ->orWhere('product_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('lead', fn ($lq) => $lq->where('company_name', 'LIKE', "%{$search}%")
                                                      ->orWhere('contact_name', 'LIKE', "%{$search}%")
                                                      ->orWhere('client_name', 'LIKE', "%{$search}%")
                                                      ->orWhere('mobile_number', 'LIKE', "%{$search}%"));
            });
        }

        $totalCount = (clone $query)->count();

        $page = max(1, (int) ($request->get('wc_page') ?? $request->query('wc_page', 1)));
        $perPage = max(1, (int) ($request->get('wc_per_page') ?? $request->query('wc_per_page', 5)));

        $pagedProjects = $query->latest('id')
            ->forPage($page, $perPage)
            ->get()
            ->map(function (ProductionInitiation $project) use ($user) {
                $project = $this->decorateProjectForUser($project, $user);
                $received = (float) ($project->leadProduct?->payments?->sum('amount') ?? $project->leadProduct?->amount_paid ?? 0);
                $project->project_value = (float) ($project->leadProduct?->total_price ?? 0);
                $project->received_amount = $received;
                $project->balance_amount = max(0, $project->project_value - $received);
                $project->project_delivery_date = $this->projectDeliveryDate($project);
                return $project;
            });

        return [
            'count' => $totalCount,
            'items' => $pagedProjects->map(fn($p) => $this->serializeProjectSummary($p))->values()->all(),
            'page' => $page,
            'per_page' => $perPage,
            'has_more' => ($page * $perPage) < $totalCount,
        ];
    }

    public function dashboardSection(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $section = trim((string) $request->query('section', ''));
        $page = max(1, (int) ($request->get('page') ?? $request->query('page', 1)));
        $perPage = max(1, (int) ($request->get('per_page') ?? $request->query('per_page', 5)));
        $search = trim((string) ($request->get('search') ?? $request->query('search', '')));
        $dashboardFilters = ['search' => $search];

        switch ($section) {
            case 'welcome_calls':
            case 'pending_welcome_calls':
                $departmentType = trim((string) ($request->get('department_type') ?: $request->query('department_type', 'dm')));
                $request->query->set('wc_page', $page);
                $request->query->set('wc_per_page', $perPage);
                $request->merge(['wc_page' => $page, 'wc_per_page' => $perPage]);
                $data = $this->getPendingWelcomeCallProjectsData($user, $departmentType, $dashboardFilters, $request);
                return response()->json([
                    'status' => true,
                    'section' => 'welcome_calls',
                    'data' => [
                        'items' => $data['items'],
                        'current_page' => $page,
                        'per_page' => $perPage,
                        'total' => $data['count'],
                        'has_more' => $data['has_more'],
                    ],
                ]);

            case 'technical_seo':
            case 'active_technical_seo':
                $request->query->set('seo_page', $page);
                $request->query->set('seo_per_page', $perPage);
                $request->merge(['seo_page' => $page, 'seo_per_page' => $perPage]);
                $data = $this->getActiveTechnicalSeoProjectsData($user, $dashboardFilters, $request);
                return response()->json([
                    'status' => true,
                    'section' => 'technical_seo',
                    'data' => [
                        'items' => $data['items'],
                        'current_page' => $page,
                        'per_page' => $perPage,
                        'total' => $data['count'],
                        'has_more' => $data['has_more'],
                    ],
                ]);

            case 'campaign_renewals':
            case 'renewals':
                $request->query->set('renewals_page', $page);
                $request->query->set('renewals_per_page', $perPage);
                $request->merge(['renewals_page' => $page, 'renewals_per_page' => $perPage]);
                $data = $this->getDmCampaignsData($user, $dashboardFilters, $request);
                return response()->json([
                    'status' => true,
                    'section' => 'campaign_renewals',
                    'data' => [
                        'items' => $data['renewal_campaigns'],
                        'current_page' => $page,
                        'per_page' => $perPage,
                        'total' => $data['summary']['total_renewals'] ?? count($data['renewal_campaigns']),
                        'has_more' => $data['renewal_has_more'] ?? false,
                    ],
                ]);

            case 'campaign_expired':
            case 'expired':
                $request->query->set('expired_page', $page);
                $request->query->set('expired_per_page', $perPage);
                $request->merge(['expired_page' => $page, 'expired_per_page' => $perPage]);
                $data = $this->getDmCampaignsData($user, $dashboardFilters, $request);
                return response()->json([
                    'status' => true,
                    'section' => 'campaign_expired',
                    'data' => [
                        'items' => $data['expired_campaigns'],
                        'current_page' => $page,
                        'per_page' => $perPage,
                        'total' => $data['summary']['total_expired'] ?? count($data['expired_campaigns']),
                        'has_more' => $data['expired_has_more'] ?? false,
                    ],
                ]);

            default:
                return response()->json(['message' => 'Unknown dashboard section.'], 400);
        }
    }
}
