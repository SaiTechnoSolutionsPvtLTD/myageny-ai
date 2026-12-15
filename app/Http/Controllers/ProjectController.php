<?php

namespace App\Http\Controllers;

use App\Models\CustomerCampaign;
use App\Models\Department;
use App\Models\DesignSettingTarget;
use App\Models\Lead;
use App\Models\LeadProduct;
use App\Models\Product;
use App\Models\ProductionCountReport;
use App\Models\ProductionInitiation;
use App\Models\ProductionTask;
use App\Models\ProjectTestingDetail;
use App\Models\ProjectTimesheet;
use App\Models\SmmSheet;
use App\Models\SmmSheetLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\ProductionUpdateRecorder;

class ProjectController extends Controller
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

    public function dashboard(Request $request): View
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();
        $canViewSwitcher = $user->canViewProjectsDashboardSwitcher();
        $selectedDashboard = null;

        if ($canViewSwitcher) {
            $selectedDashboard = $request->query('dashboard_type');
            if ($selectedDashboard) {
                session(['selected_dashboard_type' => $selectedDashboard]);
            } else {
                $selectedDashboard = session('selected_dashboard_type');
            }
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
            $baseQuery = \App\Models\ProjectTestingDetail::query();

            $openCount = (clone $baseQuery)->whereIn('status', ['moved_to_testing', 'open'])->count();
            $ongoingCount = (clone $baseQuery)->where('status', 'ongoing')->count();
            $retestingCount = (clone $baseQuery)->where('status', 'retesting')->count();
            $completedCount = (clone $baseQuery)->where('status', 'completed')->count();
            $readyLaunchCount = (clone $baseQuery)->whereIn('status', ['ready_launch', 'ready_to_launch'])->count();

            $activeStatus = (string) $request->query('status', 'open');
            $search = trim((string) $request->query('search', ''));
            $perPage = max(5, min(100, (int) $request->query('per_page', 10)));

            $query = \App\Models\ProjectTestingDetail::with([
                'productionInitiation.leadProduct',
                'productionInitiation.product',
                'productionInitiation.lead',
                'productionInitiation.bugs',
                'movedBy',
                'testingTl'
            ]);

            match ($activeStatus) {
                'ongoing' => $query->where('status', 'ongoing'),
                'retesting' => $query->where('status', 'retesting'),
                'completed' => $query->where('status', 'completed'),
                'ready_launch', 'ready_to_launch' => $query->whereIn('status', ['ready_launch', 'ready_to_launch']),
                default => $query->whereIn('status', ['moved_to_testing', 'open']),
            };

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('movedBy', fn($sub) => $sub->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('productionInitiation.lead', fn($sub) => $sub->where('company_name', 'like', "%{$search}%"))
                      ->orWhereHas('productionInitiation.leadProduct', fn($sub) => $sub->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('productionInitiation.product', fn($sub) => $sub->where('name', 'like', "%{$search}%"))
                      ->orWhere('production_initiation_id', 'like', "%{$search}%");
                });
            }

            $handovers = $query->latest()->paginate($perPage, ['*'], 'projects_page')->withQueryString();

            $employeeTimesheetTasks = $this->getEmployeeTimesheetTasksData($user, 'testing', $request->all());

            return view('pages.projects.testing-dashboard', [
                'selectedDashboard' => 'testing',
                'canViewSwitcher' => $canViewSwitcher,
                'activeStatus' => $activeStatus,
                'openCount' => $openCount,
                'ongoingCount' => $ongoingCount,
                'retestingCount' => $retestingCount,
                'completedCount' => $completedCount,
                'readyLaunchCount' => $readyLaunchCount,
                'handovers' => $handovers,
                'search' => $search,
                'perPage' => $perPage,
                'employeeTimesheetTasks' => $employeeTimesheetTasks,
            ]);
        }

        if (in_array($selectedDashboard, ['design', 'designing'], true)) {
            $designDeptId = Department::whereRaw('LOWER(name) LIKE ?', ['%design%'])->value('id');

            // Get visible Designing projects
            $designProjects = $this->visibleProjectsQuery($user)
                ->where('department_id', $designDeptId)
                ->get();

            // Load timesheets to avoid N+1 query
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
                // Parse custom form data for count targets
                $posterCountCustom = 0;
                $videoCountCustom = 0;
                $endDateCustom = null;

                if (is_array($project->custom_form_data)) {
                    foreach ($project->custom_form_data as $field) {
                        $fieldLabel = $field['label'] ?? ($field['key'] ?? '');
                        $fieldVal   = $field['value'] ?? '';
                        $label      = strtolower(is_array($fieldLabel) ? implode(' ', array_filter(array_map('strval', $fieldLabel))) : trim((string) $fieldLabel));
                        $value      = is_array($fieldVal) ? implode(', ', array_filter(array_map(fn($v) => is_array($v) ? json_encode($v) : (string)$v, $fieldVal))) : trim((string) $fieldVal);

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

                // Check if project is overdue
                $end = $endDateCustom ? Carbon::parse($endDateCustom)->startOfDay() : $this->projectDeliveryDate($project);
                $isOverdue = $end && $end->isPast() && ($projectPostersPending > 0 || $projectVideosPending > 0);

                if ($isOverdue) {
                    $overduePosters += $projectPostersPending;
                    $overdueVideos += $projectVideosPending;
                }
            }

            // Daily task Goal count for User (and Team if TL)
            $userIds = [$user->id];
            if ($this->shouldLimitToAssignedProjects($user)) {
                $teamMemberIds = $designProjects
                    ->flatMap(fn ($project) => Arr::wrap($project->project_allocated_employee_user_ids))
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();
                $userIds = array_merge($userIds, $teamMemberIds);
            } elseif ($isAdminLike) {
                $teamMemberIds = User::whereHas('roles.department', function ($q) use ($designDeptId) {
                    $q->where('id', $designDeptId);
                })->pluck('id')->toArray();
                $userIds = array_merge($userIds, $teamMemberIds);
            }

            $userPosterTarget = (int) DesignSettingTarget::whereIn('user_id', $userIds)
                ->whereRaw('LOWER(product_type) = ?', ['poster'])
                ->where('is_active', true)
                ->sum('daily_target');
            $userVideoTarget = (int) DesignSettingTarget::whereIn('user_id', $userIds)
                ->whereRaw('LOWER(product_type) = ?', ['video'])
                ->where('is_active', true)
                ->sum('daily_target');

            // Stats array for card rendering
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

            // Filters
            $filterSearch = trim((string) $request->query('search', ''));
            $filterAccountId = trim((string) $request->query('project_id', ''));
            $filterEmployeeId = trim((string) $request->query('employee_id', $request->query('team_member_id', '')));
            $filterStatus = trim((string) $request->query('status', ''));
            $filterQuickDate = trim((string) $request->query('quick_date', ''));
            $filterDateFrom = trim((string) $request->query('date_from', ''));
            $filterDateTo = trim((string) $request->query('date_to', ''));
            $filterDate = $request->query('date', Carbon::today()->toDateString());

            if ($filterQuickDate !== '' && !in_array($filterQuickDate, ['all', 'custom', 'custom_onboarding', 'custom_delivery'], true)) {
                $now = Carbon::today();
                switch ($filterQuickDate) {
                    case 'today':
                        $filterDate = $now->toDateString();
                        $filterDateFrom = $now->toDateString();
                        $filterDateTo = $now->toDateString();
                        break;
                    case 'week':
                    case 'this_week':
                    case 'weekly':
                        $filterDateFrom = $now->copy()->startOfWeek()->toDateString();
                        $filterDateTo = $now->copy()->endOfWeek()->toDateString();
                        break;
                    case 'month':
                    case 'this_month':
                    case 'monthly':
                        $filterDateFrom = $now->copy()->startOfMonth()->toDateString();
                        $filterDateTo = $now->copy()->endOfMonth()->toDateString();
                        break;
                    case 'quarter':
                    case 'this_quarter':
                    case 'quarterly':
                        $filterDateFrom = $now->copy()->startOfQuarter()->toDateString();
                        $filterDateTo = $now->copy()->endOfQuarter()->toDateString();
                        break;
                    case 'year':
                    case 'this_year':
                    case 'yearly':
                        $filterDateFrom = $now->copy()->startOfYear()->toDateString();
                        $filterDateTo = $now->copy()->endOfYear()->toDateString();
                        break;
                }
            }

            // Filter the projects for the Today Planned Tasks table
            $filteredProjects = $designProjects;

            if ($filterSearch !== '') {
                $needle = strtolower($filterSearch);
                $filteredProjects = $filteredProjects->filter(function ($project) use ($needle) {
                    $searchable = implode(' ', array_filter([
                        $project->product_name,
                        $project->company_name,
                        $project->client_name,
                        $project->lead_id,
                        $project->lead?->company_name,
                        $project->lead?->client_name,
                    ]));
                    return str_contains(strtolower($searchable), $needle);
                });
            }

            if ($filterAccountId !== '') {
                $filteredProjects = $filteredProjects->where('id', (int) $filterAccountId);
            }

            if ($filterEmployeeId !== '') {
                $empId = (int) $filterEmployeeId;
                $filteredProjects = $filteredProjects->filter(function ($project) use ($empId) {
                    $allocEmps = array_map('intval', Arr::wrap($project->project_allocated_employee_user_ids));
                    $hasTimesheet = $project->timesheets->contains('user_id', $empId);
                    return in_array($empId, $allocEmps, true) || $hasTimesheet;
                });
            }

            if ($filterStatus !== '') {
                $filteredProjects = $filteredProjects->filter(function ($project) use ($filterStatus) {
                    $deliveryDate = $this->projectDeliveryDate($project);
                    $isOverdue = $deliveryDate && $deliveryDate->isPast() && $project->project_execution_status !== 'delivered';

                    return match ($filterStatus) {
                        'waiting_approval' => !$project->content_calendar_approved,
                        'inprogress' => in_array($project->project_execution_status, ['ontrack', 'hold'], true),
                        'waiting_review' => strtolower(trim((string) $project->production_approval_status)) === 'approval',
                        'completed' => $project->project_execution_status === 'delivered',
                        'overdue' => $isOverdue,
                        default => true,
                    };
                });
            }

            // TL flag and team members for Add Task feature
            $isTl = $this->shouldLimitToAssignedProjects($user);
            $teamMembers = $isTl ? $this->availableTeamMembers($user) : collect();

            $today = Carbon::today()->startOfDay();

            $todayPlannedTasks = $filteredProjects->map(function ($project) use ($filterDate, $today, $user) {
                // Scope timesheet query by user_id if non-TL employee
                $timesheetQuery = ProjectTimesheet::where('production_initiation_id', $project->id)
                    ->whereDate('timesheet_date', $filterDate);

                if ($this->shouldLimitToEmployeeProjects($user)) {
                    $timesheetQuery->where('user_id', $user->id);
                }

                $timesheet = $timesheetQuery->first();

                // Parse custom form data for date bounds and counts
                $startDateCustom = null;
                $endDateCustom = null;
                $tenureCustom = null;
                $posterCountCustom = 0;
                $videoCountCustom = 0;

                if (is_array($project->custom_form_data)) {
                    foreach ($project->custom_form_data as $field) {
                        $fieldLabel = $field['label'] ?? ($field['key'] ?? '');
                        $fieldVal   = $field['value'] ?? '';
                        $label      = strtolower(is_array($fieldLabel) ? implode(' ', array_filter(array_map('strval', $fieldLabel))) : trim((string) $fieldLabel));
                        $value      = is_array($fieldVal) ? implode(', ', array_filter(array_map(fn($v) => is_array($v) ? json_encode($v) : (string)$v, $fieldVal))) : trim((string) $fieldVal);

                        if ($label === 'start date') {
                            $startDateCustom = $value;
                        } elseif ($label === 'end date') {
                            $endDateCustom = $value;
                        } elseif ($label === 'tenure') {
                            $tenureCustom = strtolower($value);
                        } elseif ($label === 'number of posters' || $label === 'number of poster') {
                            $posterCountCustom = (int) $value;
                        } elseif ($label === 'number of videos' || $label === 'number of video') {
                            $videoCountCustom = (int) $value;
                        }
                    }
                }

                $start = $startDateCustom ? Carbon::parse($startDateCustom)->startOfDay() : ($project->production_approval_reviewed_at ?: ($project->project_allocated_at ?: $project->created_at));
                $start = $start ? Carbon::parse($start)->startOfDay() : null;

                $end = $endDateCustom ? Carbon::parse($endDateCustom)->startOfDay() : $this->projectDeliveryDate($project);
                $end = $end ? Carbon::parse($end)->startOfDay() : null;

                $targetDate = Carbon::parse($filterDate)->startOfDay();

                // Compute pending counts from delivered timesheets
                $deliveredPosters = (int) $project->timesheets->sum('poster_count');
                $deliveredVideos  = (int) $project->timesheets->sum('video_count');
                $remainingPosters = max(0, $posterCountCustom - $deliveredPosters);
                $remainingVideos  = max(0, $videoCountCustom - $deliveredVideos);

                // Remaining days from today (or targetDate if in future) to end
                $referenceDate = $end && $end->gte($today) ? $today : $targetDate;
                $remainingDays = $end ? max(1, (int) $referenceDate->diffInDays($end) + 1) : 1;

                // Per-day rate: how many needed per day to finish on time
                $perDayPosters = (int) ceil($remainingPosters / $remainingDays);
                $perDayVideos  = (int) ceil($remainingVideos  / $remainingDays);

                // Default committed counts to 0 (default blank) unless a timesheet already exists
                $committedPosters = $timesheet ? (int) $timesheet->committed_posters : 0;
                $committedVideos  = $timesheet ? (int) $timesheet->committed_videos  : 0;

                $waitingPosters  = $timesheet ? (int) $timesheet->waiting_posters : 0;
                $waitingVideos   = $timesheet ? (int) $timesheet->waiting_videos  : 0;
                $completedPosters = $timesheet ? (int) $timesheet->poster_count   : 0;
                $completedVideos  = $timesheet ? (int) $timesheet->video_count    : 0;

                $startDate = $start ? $start->format('d M Y') : '—';
                $endDate   = $end   ? $end->format('d M Y')   : '—';
                $tenure    = ucfirst($tenureCustom ?: 'daily');

                $isOverdue = $end && $end->lt($today) && ($remainingPosters > 0 || $remainingVideos > 0);

                return [
                    'project'           => $project,
                    'account_name'      => $project->product_name . ' (' . ($project->company_name ?: ($project->lead?->company_name ?: 'No Company')) . ')',
                    'committed_posters'  => $committedPosters,
                    'committed_videos'   => $committedVideos,
                    'waiting_posters'   => $waitingPosters,
                    'waiting_videos'    => $waitingVideos,
                    'completed_posters'  => $completedPosters,
                    'completed_videos'   => $completedVideos,
                    'start_date'        => $startDate,
                    'end_date'          => $endDate,
                    'tenure'            => $tenure,
                    'day_closing_update' => $timesheet ? $timesheet->day_closing_update : '',
                    'pending_posters'   => $remainingPosters,
                    'pending_videos'    => $remainingVideos,
                    'remaining_days'    => $remainingDays,
                    'per_day_posters'   => $perDayPosters,
                    'per_day_videos'    => $perDayVideos,
                    'is_overdue'        => $isOverdue,
                ];
            })
            // Only show accounts that have pending work (committed >= 1)
            ->filter(fn ($task) => ((int) $task['committed_posters'] > 0 || (int) $task['committed_videos'] > 0))
            ->values();

            // Split into regular (on-time) and overdue lists
            $overdueTasksList  = $todayPlannedTasks->filter(fn ($t) => $t['is_overdue'])->values();
            $todayPlannedTasks = $todayPlannedTasks->filter(fn ($t) => ! $t['is_overdue'])->values();

            // Fetch target mapping of all active design department users
            $allDesigningUsers = User::query()
                ->where('is_active', true)
                ->whereHas('roles.department', function ($q) {
                    $q->whereRaw('LOWER(name) LIKE ?', ['%design%']);
                })
                ->get();

            $userTargetsMap = [];
            foreach ($allDesigningUsers as $u) {
                $pTarget = DesignSettingTarget::where('user_id', $u->id)
                    ->whereRaw('LOWER(product_type) = ?', ['poster'])
                    ->where('is_active', true)
                    ->value('daily_target') ?? 0;
                $vTarget = DesignSettingTarget::where('user_id', $u->id)
                    ->whereRaw('LOWER(product_type) = ?', ['video'])
                    ->where('is_active', true)
                    ->value('daily_target') ?? 0;
                $userTargetsMap[$u->id] = [
                    'poster' => $pTarget,
                    'video'  => $vTarget
                ];
            }

            $employeeTimesheetTasks = $this->getEmployeeTimesheetTasksData($user, 'design', [
                'employee_id' => $filterEmployeeId,
                'date' => $filterDate,
                'date_from' => $filterDateFrom,
                'date_to' => $filterDateTo,
            ]);

            $pendingWelcomeCallData = $this->getPendingWelcomeCallProjectsData($user, 'design', [
                'search' => $filterSearch,
            ], $request);

            return view('pages.projects.dashboard', [
                'isDesigningDashboard' => true,
                'isAdminLike'         => $isAdminLike,
                'selectedDashboard'   => $selectedDashboard,
                'stats'               => $stats,
                'pendingWelcomeCallCount' => $pendingWelcomeCallData['count'],
                'pendingWelcomeCallProjects' => $pendingWelcomeCallData['paginated'],
                'designProjects'      => $designProjects,
                'todayPlannedTasks'   => $todayPlannedTasks,
                'overdueTasksList'    => $overdueTasksList,
                'isTl'                => $isTl,
                'teamMembers'         => $teamMembers,
                'designTeamMembers'   => $allDesigningUsers,
                'userTargetsMap'      => $userTargetsMap,
                'employeeTimesheetTasks' => $employeeTimesheetTasks,
                'filters'             => [
                    'search'     => $filterSearch,
                    'project_id' => $filterAccountId,
                    'employee_id'=> $filterEmployeeId,
                    'date'       => $filterDate,
                    'quick_date' => $filterQuickDate,
                    'date_from'  => $filterDateFrom,
                    'date_to'    => $filterDateTo,
                    'status'     => $filterStatus,
                ],
            ]);
        }

        $canQuickAddProductionUpdate = $this->canQuickAddProductionUpdate($user);
        $projects = $this->visibleProjectsQuery($user)
            ->get()
            ->map(function (ProductionInitiation $project) use ($user) {
                $project = $this->decorateProjectForUser($project, $user);
                $receivedAmount = (float) ($project->leadProduct?->payments?->sum('amount') ?? $project->leadProduct?->amount_paid ?? 0);

                $project->dashboard_date = $this->dashboardProjectDate($project, $user);
                $project->project_delivery_date = $this->projectDeliveryDate($project);
                $project->project_value = (float) ($project->leadProduct?->total_price ?? 0);
                $project->received_amount = $receivedAmount;
                $project->balance_amount = max(0, $project->project_value - $project->received_amount);

                $expVal = (float) ($project->expected_value ?? $project->leadProduct?->expected_value ?? 0);
                $formExpiry = $project->getFormExpiryDate();
                $expDate = $project->expected_date
                    ?? $project->leadProduct?->closure_date
                    ?? ($formExpiry ? $formExpiry->toDateString() : null)
                    ?? ($project->project_delivery_date ? (is_string($project->project_delivery_date) ? $project->project_delivery_date : $project->project_delivery_date->toDateString()) : null);

                $project->expected_value = $expVal > 0 ? $expVal : 0;
                $project->expected_date = !empty($expDate) ? $expDate : null;

                $project->allocated_employee_count = collect(Arr::wrap($project->project_allocated_employee_user_ids))
                    ->filter()
                    ->count();

                return $project;
            })
            ->values();

        if (in_array($selectedDashboard, ['dm', 'digital_marketing'], true)) {
            $dmDeptIds = Department::where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
            })->pluck('id')->toArray();

            $projects = $projects->filter(function ($project) use ($dmDeptIds) {
                if ($project->department_id && in_array((int) $project->department_id, $dmDeptIds, true)) {
                    return true;
                }
                $deptName = strtolower((string) ($project->department?->name ?? ''));
                return str_contains($deptName, 'digital') || str_contains($deptName, 'marketing') || str_contains($deptName, 'dm');
            })->values();
        } else {
            // Default or 'development' / 'production'
            $devDeptIds = Department::whereRaw('LOWER(name) LIKE ?', ['%develop%'])->pluck('id')->toArray();

            $projects = $projects->filter(function ($project) use ($devDeptIds) {
                if ($project->department_id && in_array((int) $project->department_id, $devDeptIds, true)) {
                    return true;
                }
                return $this->isDevelopmentProject($project);
            })->values();
        }

        $quickUpdateProjects = $projects
            ->sortBy('product_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $products = Product::query()->orderBy('product_name')->get(['id', 'product_name']);
        $departments = Department::query()->orderBy('name')->get(['id', 'name']);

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

                $emp->department_ids = collect(array_merge($roleDeptIds, $eoDeptIds, $ijfDeptIds))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                return $emp;
            });

        $isCompanyAdmin = $user->isCompanyAdmin() || $user->hasRole('company_admin') || $user->hasAdminLikeRole();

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

        $dashboardFilters = [
            'search' => $search,
            'product_id' => $productId,
            'department_id' => $departmentId,
            'employee_id' => $employeeId,
            'team_member_id' => $employeeId,
            'project_id' => $projectId,
            'project_status' => $projectStatus,
            'allocation_status' => $allocationStatus,
            'quick_date' => $quickDate,
            'date_type' => $dateType,
            'date_from' => $dateFromStr,
            'date_to' => $dateToStr,
        ];

        $filteredProjects = $this->filterDashboardProjects($projects, $dashboardFilters, $user);

        $df = $this->parseFilterDate($dashboardFilters['date_from']);
        $dt = $this->parseFilterDate($dashboardFilters['date_to']);

        $expectedProjects = $filteredProjects->filter(function ($p) use ($df, $dt) {
            if (empty($p->expected_date) || (float)($p->expected_value ?? 0) <= 0) {
                return false;
            }
            if ($df && $dt) {
                try {
                    $eDate = Carbon::parse($p->expected_date);
                    if (!$eDate->between($df, $dt)) {
                        return false;
                    }
                } catch (\Throwable $e) {
                    return false;
                }
            }
            return true;
        })->values();

        $expectedValueSum = $expectedProjects->sum('expected_value');

        $stats = [
            'allocated_projects' => $filteredProjects->count(),
            'project_value'      => round($filteredProjects->sum('project_value'), 2),
            'received_amount'   => round($filteredProjects->sum('received_amount'), 2),
            'balance_amount'    => round($filteredProjects->sum('balance_amount'), 2),
            'expected_value'    => round($expectedValueSum, 2),
        ];

        // Count unallocated projects for project_coordinator and tl users
        $allocationPendingProjects = ProductionInitiation::query()
            ->whereNull('project_allocated_at')
            ->count();

        $deliverySectionTitle = 'Delivery Planned Projects';
        $deliverySectionBadge = 'Planned';

        $df = $this->parseFilterDate($dashboardFilters['date_from']);
        $dt = $this->parseFilterDate($dashboardFilters['date_to']);

        if ($df && $dt) {
            if ($df->format('Y-m') === $dt->format('Y-m')) {
                $monthName = $df->format('F Y');
                $deliverySectionTitle = "{$monthName} Delivery Planned Projects";
                $deliverySectionBadge = "Planned in {$df->format('M Y')}";
            } else {
                $deliverySectionTitle = "Delivery Planned Projects ({$df->format('d M Y')} - {$dt->format('d M Y')})";
                $deliverySectionBadge = "Planned in Range";
            }
        }

        $developmentProductWiseStats = $this->currentMonthDeliveryProjects($filteredProjects, $dashboardFilters)
            ->groupBy('product_name')
            ->map(function ($group) {
                return [
                    'delivered' => $group->where('project_execution_status', 'delivered')->count(),
                    'ongoing' => $group->whereIn('project_execution_status', ['ontrack', 'hold'])->count(),
                ];
            });

        $paymentStats = [
            'received' => round((float) $filteredProjects->sum('received_amount'), 2),
            'pending' => round((float) $filteredProjects->sum('balance_amount'), 2),
        ];

        $visibleLeadProductIds = $projects->pluck('lead_product_id')->filter()->unique()->all();
        $lastSixMonths = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthKey = now()->subMonths($i)->format('Y-m');
            $monthName = now()->subMonths($i)->format('F Y');
            $lastSixMonths[$monthKey] = [
                'month_name' => $monthName,
                'revenue' => 0.0,
            ];
        }

        if (!empty($visibleLeadProductIds)) {
            $sixMonthsAgo = now()->startOfMonth()->subMonths(5);
            $sixMonthsPayments = \DB::table('lead_product_payments')
                ->whereIn('lead_product_id', $visibleLeadProductIds)
                ->where('payment_date', '>=', $sixMonthsAgo->toDateString())
                ->selectRaw('DATE_FORMAT(payment_date, "%Y-%m") as month, SUM(amount) as total_amount')
                ->groupBy('month')
                ->get();

            foreach ($sixMonthsPayments as $payment) {
                if (isset($lastSixMonths[$payment->month])) {
                    $lastSixMonths[$payment->month]['revenue'] = round((float) $payment->total_amount, 2);
                }
            }
        }
        $sixMonthsRevenue = array_values($lastSixMonths);

        $allDeliveryProjects = $this->currentMonthDeliveryProjects($filteredProjects, $dashboardFilters)->values();
        $deliveryPage = max(1, (int) $request->query('delivery_page', 1));
        $deliveryPerPage = 10;
        $paginatedDeliveryProjects = new LengthAwarePaginator(
            $allDeliveryProjects->slice(($deliveryPage - 1) * $deliveryPerPage, $deliveryPerPage)->values(),
            $allDeliveryProjects->count(),
            $deliveryPerPage,
            $deliveryPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'delivery_page',
            ]
        );

        $allRecentProjects = $filteredProjects->values();
        $recentPage = max(1, (int) $request->query('recent_page', 1));
        $recentPerPage = 10;
        $paginatedRecentProjects = new LengthAwarePaginator(
            $allRecentProjects->slice(($recentPage - 1) * $recentPerPage, $recentPerPage)->values(),
            $allRecentProjects->count(),
            $recentPerPage,
            $recentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'recent_page',
            ]
        );

        $employeeTimesheetTasks = $this->getEmployeeTimesheetTasksData($user, $selectedDashboard ?? 'development', $dashboardFilters);

        $isDmDashboard = in_array($selectedDashboard, ['dm', 'digital_marketing'], true);
        $dmCampaignsData = $isDmDashboard
            ? $this->getDmCampaignsData($user, $dashboardFilters, $request)
            : null;

        $technicalSeoData = $isDmDashboard
            ? $this->getActiveTechnicalSeoProjectsData($user, $dashboardFilters, $request)
            : ['count' => 0, 'paginated' => null];

        $pendingWelcomeCallData = $this->getPendingWelcomeCallProjectsData(
            $user,
            $isDmDashboard ? 'dm' : 'development',
            $dashboardFilters,
            $request
        );

        return view('pages.projects.dashboard', [
            'isCompanyAdmin' => $isCompanyAdmin,
            'isAdminLike' => $isAdminLike,
            'products' => $products,
            'departments' => $departments,
            'employees' => $employees,
            'selectedDashboard' => $selectedDashboard,
            'stats' => $stats,
            'filteredProjects' => $filteredProjects,
            'expectedProjects' => $expectedProjects,
            'pendingWelcomeCallCount' => $pendingWelcomeCallData['count'],
            'pendingWelcomeCallProjects' => $pendingWelcomeCallData['paginated'],
            'allocationPendingCount' => $allocationPendingProjects,
            'dashboardFilters' => $dashboardFilters,
            'projectOptions' => $projects->sortBy('product_name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'teamMemberOptions' => $this->dashboardTeamMembers($user, $projects),
            'currentMonthDeliveryProjects' => $paginatedDeliveryProjects,
            'deliverySectionTitle' => $deliverySectionTitle,
            'deliverySectionBadge' => $deliverySectionBadge,
            'recentProjects' => $paginatedRecentProjects,
            'timesheetSummary' => $this->dashboardTimesheetSummary($user, $filteredProjects, $dashboardFilters),
            'employeeTimesheetTasks' => $employeeTimesheetTasks,
            'dmCampaignsData' => $dmCampaignsData,
            'activeTechnicalSeoCount' => $technicalSeoData['count'],
            'technicalSeoAccountsCount' => $technicalSeoData['accounts_count'] ?? $technicalSeoData['count'],
            'technicalSeoProjects' => $technicalSeoData['paginated_accounts'] ?? $technicalSeoData['paginated'],
            'allTechnicalSeoProjects' => $technicalSeoData['grouped_accounts'] ?? ($technicalSeoData['all'] ?? collect()),
            'allTechnicalSeoProjectsFlat' => $technicalSeoData['all'] ?? collect(),
            'isTlScopedView' => $this->shouldLimitToAssignedProjects($user),
            'isContributorScopedView' => $this->shouldLimitToEmployeeProjects($user),
            'canQuickAddProductionUpdate' => $canQuickAddProductionUpdate,
            'quickUpdateProjects' => $quickUpdateProjects,
            'developmentProductWiseStats' => $developmentProductWiseStats,
            'highlightedProductionInitiations' => [],
            'paymentStats' => $paymentStats,
            'sixMonthsRevenue' => $sixMonthsRevenue,
        ]);
    }

    public function timesheets(Request $request): View
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();
        $isCompanyAdmin = (bool) ($user && ($user->isCompanyAdmin() || $user->isSuperAdmin() || $user->hasAdminLikeRole()));
        $filterDepartment = strtolower(trim((string) $request->query('filter_department', '')));

        $visibility = app(\App\Services\DataVisibilityService::class);
        $mappedIds = $visibility->descendantUserIds($user);
        $directManagedIds = $user->managedUsers()->pluck('users.id');
        $allMappedIds = $mappedIds->merge($directManagedIds)->push($user->id)->unique()->filter()->map(fn($id) => (int)$id)->values();

        $prodScope = function ($query) {
            $query->where(function ($q) {
                // 1. Via roles department
                $q->whereHas('roles.department', function ($dq) {
                    $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%design%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%digital%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
                })
                // 2. Via employee onboarding department
                ->orWhereHas('employeeOnboarding.department', function ($dq) {
                    $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%design%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%digital%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
                })
                // 3. Via intern joining form department
                ->orWhereHas('internJoiningForm.department', function ($dq) {
                    $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%design%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%digital%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
                })
                // 4. Via role keywords
                ->orWhereHas('roles', function ($rq) {
                    $rq->whereRaw('LOWER(name) LIKE ?', ['%develop%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%design%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%digital%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%flutter%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%laravel%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%react%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%frontend%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%backend%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%fullstack%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%graphic%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%ui%'])
                       ->orWhereRaw('LOWER(name) LIKE ?', ['%ux%']);
                });
            });
        };

        $managedUsers = \App\Models\User::whereIn('id', $allMappedIds->reject(fn($id) => (int)$id === (int)$user->id))
            ->where('users.user_status', 'active')
            ->tap($prodScope)
            ->orderBy('name')
            ->get(['users.id', 'users.name']);
        $hasMappedUsers = $managedUsers->isNotEmpty();
        $canViewTeamTimesheets = $isAdminLike || $hasMappedUsers || $user->hasTlLikeRole();

        $allUsers = $isAdminLike 
            ? cache()->remember('timesheets_admin_prod_users', 120, function () use ($prodScope) {
                return \App\Models\User::where('user_status', 'active')->tap($prodScope)->orderBy('name')->get(['id', 'name']);
            })
            : ($hasMappedUsers ? collect([$user])->concat($managedUsers)->unique('id')->values() : collect([$user]));

        $departments = ($isAdminLike || $user->isDevelopmentProjectCoordinator())
            ? ($user->isDevelopmentProjectCoordinator()
                ? \App\Models\Department::whereRaw('LOWER(name) LIKE ?', ['%develop%'])->orderBy('name')->get(['id', 'name'])
                : \App\Models\Department::orderBy('name')->get(['id', 'name']))
            : $user->roles()->with('department')->get()->pluck('department')->filter()->unique('id')->values();

        if (!$isAdminLike && $departments->isEmpty()) {
            if ($user->belongsToDesigningDepartment()) {
                $departments = \App\Models\Department::whereRaw('LOWER(name) LIKE ?', ['%design%'])->orderBy('name')->get(['id', 'name']);
            } elseif ($user->belongsToDigitalMarketingDepartment()) {
                $departments = \App\Models\Department::whereRaw('LOWER(name) LIKE ?', ['%digital%'])->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])->orderBy('name')->get(['id', 'name']);
            } elseif ($user->belongsToSalesDepartment()) {
                $departments = \App\Models\Department::whereRaw('LOWER(name) LIKE ?', ['%sales%'])->orderBy('name')->get(['id', 'name']);
            }
        }

        $userDepartmentIds = $departments->pluck('id')->filter()->unique()->values();
        $selectedDepartmentId = trim((string) $request->query('filter_department_id', ''));

        if ($isAdminLike) {
            $assignedProjectsQuery = ProductionInitiation::query()
                ->select(['id', 'lead_id', 'department_id', 'company_name', 'client_name', 'product_name', 'project_delivery_date', 'total_working_days', 'production_approval_reviewed_at', 'project_allocated_at', 'created_at'])
                ->with([
                    'lead:id,company_name,contact_name',
                    'department:id,name',
                ])
                ->whereIn('production_approval_status', ['approval', 'approved'])
                ->latest('production_approval_reviewed_at');
        } else {
            $assignedProjectsQuery = $this->timesheetProjectsQuery($user);
        }

        if ($selectedDepartmentId !== '') {
            $assignedProjectsQuery->where('department_id', (int) $selectedDepartmentId);
        }

        $assignedProjects = $assignedProjectsQuery
            ->get()
            ->map(function (ProductionInitiation $project) {
                $project->timesheet_delivery_date = $this->projectDeliveryDate($project)?->toDateString();
                $project->resolved_product_name = $project->product_name ?: 'Product';
                $project->resolved_company_name = trim($project->company_name ?: ($project->lead?->company_name ?: ($project->client_name ?: ($project->lead?->contact_name ?: 'No Company'))));

                return $project;
            });

        $uniqueLeads = $assignedProjects->groupBy('lead_id')->map(function ($projects) {
            $firstProj = $projects->first();
            return [
                'lead_id' => $firstProj->lead_id,
                'company_name' => $firstProj->resolved_company_name ?: 'No Company',
                'department_id' => $firstProj->department_id,
            ];
        })->values();

        $timesheetFilters = [
            'filter_date' => trim((string) $request->query('filter_date', '')),
            'filter_date_from' => trim((string) $request->query('filter_date_from', $request->query('filter_date', ''))),
            'filter_date_to' => trim((string) $request->query('filter_date_to', '')),
            'filter_lead_id' => trim((string) $request->query('filter_lead_id', '')),
            'filter_project_id' => trim((string) $request->query('filter_project_id', '')),
            'filter_status' => trim((string) $request->query('filter_status', '')),
            'filter_user_id' => trim((string) $request->query('filter_user_id', '')),
            'filter_department_id' => $selectedDepartmentId,
            'filter_department' => $filterDepartment,
        ];

        $accessibleUserIds = $isAdminLike
            ? null
            : $allMappedIds->all();

        $timesheets = ProjectTimesheet::query()
            ->with([
                'project:id,lead_id,department_id,company_name,client_name,product_name,project_delivery_date,total_working_days,production_approval_reviewed_at,project_allocated_at,created_at',
                'project.lead:id,company_name,contact_name',
                'project.department:id,name',
                'user:id,name,email',
                'user.roles:id,name,department_id',
                'user.roles.department:id,name',
                'user.employeeOnboarding:id,portal_user_id,department_id',
                'user.employeeOnboarding.department:id,name',
                'user.internJoiningForm:id,portal_user_id,department_id',
                'user.internJoiningForm.department:id,name',
            ])
            ->when(!$isAdminLike, function ($query) use ($accessibleUserIds) {
                $query->whereIn('user_id', $accessibleUserIds);
            })
            ->when($timesheetFilters['filter_date_from'] !== '', function ($query) use ($timesheetFilters) {
                try {
                    $query->whereDate('timesheet_date', '>=', Carbon::parse($timesheetFilters['filter_date_from'])->toDateString());
                } catch (\Throwable) {
                    // Ignore invalid filter dates from query string.
                }
            })
            ->when($timesheetFilters['filter_date_to'] !== '', function ($query) use ($timesheetFilters) {
                try {
                    $query->whereDate('timesheet_date', '<=', Carbon::parse($timesheetFilters['filter_date_to'])->toDateString());
                } catch (\Throwable) {
                    // Ignore invalid filter dates from query string.
                }
            })
            ->when($timesheetFilters['filter_lead_id'] !== '', function ($query) use ($timesheetFilters) {
                $query->whereHas('project', function ($q) use ($timesheetFilters) {
                    $q->where('lead_id', (int) $timesheetFilters['filter_lead_id']);
                });
            })
            ->when($timesheetFilters['filter_project_id'] !== '', function ($query) use ($timesheetFilters) {
                $query->where('production_initiation_id', (int) $timesheetFilters['filter_project_id']);
            })
            ->when($timesheetFilters['filter_status'] !== '', function ($query) use ($timesheetFilters) {
                $query->where('status', $timesheetFilters['filter_status']);
            })
            ->when($timesheetFilters['filter_user_id'] !== '', function ($query) use ($timesheetFilters, $isAdminLike, $accessibleUserIds) {
                $targetUserId = (int) $timesheetFilters['filter_user_id'];
                if ($isAdminLike || in_array($targetUserId, $accessibleUserIds ?? [], true)) {
                    $query->where('user_id', $targetUserId);
                }
            })
            ->when($timesheetFilters['filter_department_id'] !== '', function ($query) use ($timesheetFilters) {
                $query->whereHas('project', function ($q) use ($timesheetFilters) {
                    $q->where('department_id', (int) $timesheetFilters['filter_department_id']);
                });
            })
            ->latest('created_at')
            ->latest('timesheet_date')
            ->get();

        // Calculate department counts across all filtered timesheets before department-specific filtering
        $deptCounts = [
            'all' => $timesheets->count(),
            'development' => 0,
            'designing' => 0,
            'digital_marketing' => 0,
        ];

        $userDeptCache = [];
        foreach ($timesheets as $ts) {
            $uId = (int) $ts->user_id;
            if (!isset($userDeptCache[$uId])) {
                $userDeptCache[$uId] = $this->resolveTimesheetDepartmentSlug($ts);
            }
            $deptSlug = $userDeptCache[$uId];
            if (isset($deptCounts[$deptSlug])) {
                $deptCounts[$deptSlug]++;
            }
        }

        // Filter timesheets if department card is clicked
        if (in_array($filterDepartment, ['development', 'designing', 'digital_marketing'], true)) {
            $timesheets = $timesheets->filter(function ($ts) use ($filterDepartment, $userDeptCache) {
                $uId = (int) $ts->user_id;
                $slug = $userDeptCache[$uId] ?? $this->resolveTimesheetDepartmentSlug($ts);
                return $slug === $filterDepartment;
            });
        }

        $timesheetUserIds = $timesheets->pluck('user_id')->unique()->filter()->all();
        $timesheetProjectIds = $timesheets->pluck('production_initiation_id')->unique()->filter()->all();

        $allProductionTasks = (!empty($timesheetUserIds) && !empty($timesheetProjectIds))
            ? \App\Models\ProductionTask::query()
                ->select(['assigned_to', 'production_initiation_id', 'task_date', 'task_description'])
                ->whereIn('assigned_to', $timesheetUserIds)
                ->whereIn('production_initiation_id', $timesheetProjectIds)
                ->get()
            : collect();

        $tasksGrouped = [];
        foreach ($allProductionTasks as $pt) {
            $dateKey = $pt->task_date ? (is_string($pt->task_date) ? substr($pt->task_date, 0, 10) : $pt->task_date->toDateString()) : '';
            $key = "{$pt->assigned_to}_{$pt->production_initiation_id}_{$dateKey}";
            $tasksGrouped[$key][] = $pt->task_description;
        }

        $timesheets->each(function ($t) use ($tasksGrouped) {
            $tDateStr = $t->timesheet_date ? (is_string($t->timesheet_date) ? substr($t->timesheet_date, 0, 10) : $t->timesheet_date->toDateString()) : '';
            $key = "{$t->user_id}_{$t->production_initiation_id}_{$tDateStr}";
            if (!empty($tasksGrouped[$key])) {
                $t->assigned_task_desc = implode("\n\n", array_filter($tasksGrouped[$key]));
            } else {
                if (str_starts_with((string)$t->day_closing_update, "Assigned Task:\n")) {
                    $t->assigned_task_desc = trim(substr((string)$t->day_closing_update, strlen("Assigned Task:\n")));
                } else {
                    $t->assigned_task_desc = '—';
                }
            }

            if (str_starts_with((string)$t->day_closing_update, "Assigned Task:\n")) {
                $t->user_closing_update = '';
            } else {
                $t->user_closing_update = (string) $t->day_closing_update;
            }
        });

        // Group timesheets by Date + User
        $groupedTimesheets = $timesheets->groupBy(function ($item) {
            return ($item->timesheet_date ? $item->timesheet_date->toDateString() : 'no_date') . '_' . $item->user_id;
        });

        $page = (int) $request->query('page', 1);
        $perPage = 15;
        $totalGroups = $groupedTimesheets->count();
        $slicedGroups = $groupedTimesheets->slice(($page - 1) * $perPage, $perPage)->values();

        $paginatedGroups = new \Illuminate\Pagination\LengthAwarePaginator(
            $slicedGroups,
            $totalGroups,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $isDesignUser = (bool) $user?->belongsToDesigningDepartment();
        $isDmUser     = (bool) $user?->belongsToDigitalMarketingDepartment();
        $isDesignTl   = (bool) $user?->isDesigningTl();
        $canApprovePosters = $isAdminLike || $isDesignTl;

        $pendingPosterApprovals = collect();
        if ($canApprovePosters) {
            $pendingQuery = ProjectTimesheet::query()
                ->with([
                    'project.lead',
                    'user.roles.department',
                    'user.employeeOnboarding.department',
                ])
                ->whereNotNull('attachments')
                ->where('poster_approval_status', 'pending')
                ->latest('timesheet_date');

            if (! $isAdminLike && $user) {
                $mappedUserIds = $user->managedUsers()->pluck('users.id')->push($user->id)->all();
                $pendingQuery->whereIn('user_id', $mappedUserIds);
            }
            $pendingPosterApprovals = $pendingQuery->get();
        }

        $approvedPostersQuery = ProjectTimesheet::query()
            ->with([
                'project.lead',
                'project.smmSheet',
                'user.roles.department',
                'posterApprovedBy',
                'dmPublishedBy',
            ])
            ->whereNotNull('attachments')
            ->where('poster_approval_status', 'approved')
            ->latest('poster_approved_at');

        if (! $isAdminLike && ! $isDmUser && ! $isDesignTl && $user) {
            $approvedPostersQuery->where('user_id', $user->id);
        }

        $approvedPosters = $approvedPostersQuery->take(100)->get();

        // Query all design poster deliverables (pending, approved, rejected) for the Poster Approvals tab
        $posterDeliverablesQuery = ProjectTimesheet::query()
            ->with([
                'project.lead',
                'user.roles.department',
                'posterApprovedBy',
            ])
            ->whereNotNull('attachments')
            ->whereNotNull('poster_approval_status')
            ->latest('timesheet_date');

        if (! $isAdminLike && ! $isDesignTl && $user) {
            $posterDeliverablesQuery->where('user_id', $user->id);
        } elseif ($isDesignTl && ! $isAdminLike && $user) {
            $mappedUserIds = $user->managedUsers()->pluck('users.id')->push($user->id)->all();
            $posterDeliverablesQuery->whereIn('user_id', $mappedUserIds);
        }
        $allPosterDeliverables = $posterDeliverablesQuery->take(150)->get();

        return view('pages.projects.timesheets', [
            'assignedProjects' => $assignedProjects,
            'uniqueLeads' => $uniqueLeads,
            'timesheets' => $timesheets,
            'groupedTimesheets' => $paginatedGroups,
            'timesheetFilters' => $timesheetFilters,
            'today' => Carbon::today()->toDateString(),
            'isAdminLike' => $isAdminLike,
            'isCompanyAdmin' => $isCompanyAdmin,
            'deptCounts' => $deptCounts,
            'canViewTeamTimesheets' => $canViewTeamTimesheets,
            'allUsers' => $allUsers,
            'departments' => $departments,
            'isDesignUser' => $isDesignUser,
            'isDmUser' => $isDmUser,
            'isDesignTl' => $isDesignTl,
            'canApprovePosters' => $canApprovePosters,
            'pendingPosterApprovals' => $pendingPosterApprovals,
            'approvedPosters' => $approvedPosters,
            'allPosterDeliverables' => $allPosterDeliverables,
        ]);
    }

    public function storeTimesheet(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'production_initiation_id' => ['required', 'integer'],
            'timesheet_date' => ['required', 'date', 'after_or_equal:today'],
            'status' => ['required', 'string', 'in:pending,ongoing,completed'],
            'project_type' => ['nullable', 'string', 'in:recurring,onetime'],
            'poster_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'video_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'committed_posters' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'committed_videos' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'waiting_posters' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'waiting_videos' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['nullable', 'file', 'max:25600'],
            'removed_attachments' => ['nullable', 'array'],
            'removed_attachments.*' => ['nullable', 'string'],
            'day_closing_update' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (empty(trim((string) $value))) {
                        $fail('The day closing update is required.');
                        return;
                    }

                    if (filled($value)) {
                        $lines = collect(preg_split('/\R/', (string) $value))
                            ->map(fn (string $line) => trim($line))
                            ->filter();

                        if ($lines->count() < 1) {
                            $fail('Please add at least 1 task line in the day closing update.');
                        }
                    }
                },
            ],
        ], [
            'timesheet_date.after_or_equal' => 'Past dates cannot be selected for timesheets.',
            'attachments.*.max' => 'Each attached file must not exceed 25MB.',
        ]);

        $projectQuery = $user->hasAdminLikeRole()
            ? ProductionInitiation::query()->whereIn('production_approval_status', ['approval', 'approved'])
            : $this->timesheetProjectsQuery($user);

        $project = $projectQuery
            ->whereKey($validated['production_initiation_id'])
            ->firstOrFail();
        $timesheetDate = Carbon::parse($validated['timesheet_date'])->toDateString();

        $isOnetime = ($validated['project_type'] ?? '') === 'onetime';

        $timesheet = ProjectTimesheet::where('production_initiation_id', $project->id)
            ->where('user_id', $user->id)
            ->whereDate('timesheet_date', $timesheetDate)
            ->first();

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
                    $fileName = time() . '_' . \Illuminate\Support\Str::random(8) . ($ext ? '.' . strtolower($ext) : '');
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

        $isDesignOrDm = $user->belongsToDesigningDepartment() || $user->belongsToDigitalMarketingDepartment();

        // Validation for DM team: Poster count cannot exceed Design team completed count
        if ($user->belongsToDigitalMarketingDepartment() && !$isOnetime) {
            $dmPosterCount = (int) ($validated['poster_count'] ?? 0);
            if ($dmPosterCount > 0) {
                $smmSheet = SmmSheet::where('production_initiation_id', $project->id)->first();
                if (!$smmSheet && $project->lead_id) {
                    $smmSheet = SmmSheet::where('lead_id', $project->lead_id)->latest()->first();
                }
                $designCompleted = $smmSheet ? (int) $smmSheet->design_completed_posters : 0;
                if ($dmPosterCount > $designCompleted) {
                    return back()->withInput()->withErrors([
                        'poster_count' => "Cannot set poster completed count to {$dmPosterCount}. Design team has only completed/approved {$designCompleted} poster(s) for this project."
                    ]);
                }
            }
        }

        if ($timesheet) {
            $existing = is_array($timesheet->attachments) ? $timesheet->attachments : [];
            $removed = (array) ($validated['removed_attachments'] ?? []);
            if (!empty($removed)) {
                $existing = array_values(array_filter($existing, function ($item) use ($removed) {
                    $p = is_array($item) ? ($item['path'] ?? '') : (string) $item;
                    return !in_array($p, $removed, true);
                }));
            }
            $merged = array_merge($existing, $newAttachments);

            if ($isDesignOrDm && empty($merged)) {
                return back()->withInput()->withErrors([
                    'attachments' => 'Attachments are mandatory for Designing and Digital Marketing team members.'
                ]);
            }

            $updateData = [
                'status' => $validated['status'],
                'project_type' => $validated['project_type'] ?? null,
                'poster_count' => $isOnetime ? 0 : (int) ($validated['poster_count'] ?? 0),
                'video_count' => $isOnetime ? 0 : (int) ($validated['video_count'] ?? 0),
                'committed_posters' => $isOnetime ? 0 : (int) ($validated['committed_posters'] ?? 0),
                'committed_videos' => $isOnetime ? 0 : (int) ($validated['committed_videos'] ?? 0),
                'waiting_posters' => $isOnetime ? 0 : (int) ($validated['waiting_posters'] ?? 0),
                'waiting_videos' => $isOnetime ? 0 : (int) ($validated['waiting_videos'] ?? 0),
                'day_closing_update' => $validated['day_closing_update'] ?? '',
                'attachments' => $merged,
            ];

            if ($user->belongsToDesigningDepartment() && !empty($newAttachments)) {
                $updateData['poster_approval_status'] = 'pending';
                $updateData['smm_synced'] = false;
            }

            $timesheet->update($updateData);
        } else {
            if ($isDesignOrDm && empty($newAttachments)) {
                return back()->withInput()->withErrors([
                    'attachments' => 'Attachments are mandatory for Designing and Digital Marketing team members.'
                ]);
            }

            $posterApprovalStatus = null;
            if ($user->belongsToDesigningDepartment() && !empty($newAttachments)) {
                $posterApprovalStatus = 'pending';
            }

            $posterCountVal = $isOnetime ? 0 : (int) ($validated['poster_count'] ?? 0);
            if ($user->belongsToDesigningDepartment() && $posterCountVal <= 0 && !empty($newAttachments)) {
                $posterCountVal = count($newAttachments);
            }

            ProjectTimesheet::create([
                'company_id' => $project->company_id,
                'production_initiation_id' => $project->id,
                'user_id' => $user->id,
                'timesheet_date' => $timesheetDate,
                'project_delivery_date' => $this->projectDeliveryDate($project)?->toDateString(),
                'status' => $validated['status'],
                'project_type' => $validated['project_type'] ?? null,
                'poster_count' => $posterCountVal,
                'video_count' => $isOnetime ? 0 : (int) ($validated['video_count'] ?? 0),
                'committed_posters' => $isOnetime ? 0 : (int) ($validated['committed_posters'] ?? 0),
                'committed_videos' => $isOnetime ? 0 : (int) ($validated['committed_videos'] ?? 0),
                'waiting_posters' => $isOnetime ? 0 : (int) ($validated['waiting_posters'] ?? 0),
                'waiting_videos' => $isOnetime ? 0 : (int) ($validated['waiting_videos'] ?? 0),
                'day_closing_update' => $validated['day_closing_update'] ?? '',
                'attachments' => $newAttachments,
                'poster_approval_status' => $posterApprovalStatus,
            ]);
        }

        \App\Models\ProjectUpdate::create([
            'production_initiation_id' => $project->id,
            'type' => 'timesheet',
            'content' => "Timesheet Date: " . Carbon::parse($timesheetDate)->format('d M Y') . "\nUpdate:\n" . $validated['day_closing_update'],
            'created_by' => $user->id,
        ]);

        return redirect()
            ->route('projects.timesheets')
            ->with('success', 'Timesheet saved successfully.');
    }

    public function getTimesheetData(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = auth()->user();
        $projectId = (int) $request->query('production_initiation_id');
        $date = trim((string) $request->query('timesheet_date'));

        if (!$projectId || !$date) {
            return response()->json(['success' => false, 'message' => 'Invalid parameters.']);
        }

        try {
            $timesheetDate = \Carbon\Carbon::parse($date)->toDateString();
        } catch (\Throwable) {
            return response()->json(['success' => false, 'message' => 'Invalid date.']);
        }

        $smmSheet = SmmSheet::where('production_initiation_id', $projectId)->first();
        if (!$smmSheet) {
            $proj = ProductionInitiation::find($projectId);
            if ($proj?->lead_id) {
                $smmSheet = SmmSheet::where('lead_id', $proj->lead_id)->latest()->first();
            }
        }
        $designCompleted = $smmSheet ? (int) $smmSheet->design_completed_posters : 0;
        $dmCompleted = $smmSheet ? (int) $smmSheet->dm_completed_posters : 0;

        $timesheet = ProjectTimesheet::where('production_initiation_id', $projectId)
            ->where('user_id', $user->id)
            ->whereDate('timesheet_date', $timesheetDate)
            ->first();

        if ($timesheet) {
            return response()->json([
                'success' => true,
                'exists' => true,
                'data' => [
                    'status' => $timesheet->status,
                    'project_type' => $timesheet->project_type ?: 'recurring',
                    'committed_posters' => (int) $timesheet->committed_posters,
                    'committed_videos' => (int) $timesheet->committed_videos,
                    'waiting_posters' => (int) $timesheet->waiting_posters,
                    'waiting_videos' => (int) $timesheet->waiting_videos,
                    'poster_count' => (int) $timesheet->poster_count,
                    'video_count' => (int) $timesheet->video_count,
                    'day_closing_update' => $timesheet->day_closing_update ?: '',
                    'attachments' => $timesheet->attachment_list,
                    'poster_approval_status' => $timesheet->poster_approval_status,
                    'poster_approval_remarks' => $timesheet->poster_approval_remarks,
                    'poster_approved_by' => $timesheet->posterApprovedBy?->name,
                    'poster_approved_at' => optional($timesheet->poster_approved_at)->format('d M Y, h:i A'),
                    'dm_proofs' => $timesheet->dm_post_proof_list,
                    'design_completed_posters' => $designCompleted,
                    'dm_completed_posters' => $dmCompleted,
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'exists' => false,
            'data' => [
                'design_completed_posters' => $designCompleted,
                'dm_completed_posters' => $dmCompleted,
            ]
        ]);
    }

    public function updateTimesheetStatus(Request $request, ProjectTimesheet $timesheet): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        if ($timesheet->user_id !== $user->id && !$user->hasAdminLikeRole() && !$user->hasTlLikeRole()) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:pending,ongoing,completed'],
            'day_closing_update' => ['nullable', 'string'],
            'poster_count' => ['nullable', 'integer', 'min:0'],
            'video_count' => ['nullable', 'integer', 'min:0'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['nullable', 'file', 'max:25600'],
            'removed_attachments' => ['nullable', 'array'],
            'removed_attachments.*' => ['nullable', 'string'],
        ], [
            'attachments.*.max' => 'Each attached file must not exceed 25MB.',
        ]);

        $updateData = [];
        if (isset($validated['status'])) {
            $closingUpdate = isset($validated['day_closing_update'])
                ? trim((string) $validated['day_closing_update'])
                : trim((string) $timesheet->day_closing_update);

            if (empty($closingUpdate) || str_starts_with($closingUpdate, "Assigned Task:\n")) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Please add a Day Closing Update before changing the status.'
                    ], 422);
                }
                return back()->with('error', 'Please add a Day Closing Update before changing the status.');
            }
            $updateData['status'] = $validated['status'];
        }
        if (isset($validated['day_closing_update'])) {
            $updateData['day_closing_update'] = $validated['day_closing_update'];
        }
        if (isset($validated['poster_count'])) {
            $requestedPosterCount = (int) $validated['poster_count'];
            $timesheetUser = $timesheet->user ?: User::find($timesheet->user_id);
            if (($timesheetUser?->belongsToDigitalMarketingDepartment() || $user->belongsToDigitalMarketingDepartment()) && $requestedPosterCount > 0) {
                $smmSheet = SmmSheet::where('production_initiation_id', $timesheet->production_initiation_id)->first();
                if (!$smmSheet && $timesheet->project?->lead_id) {
                    $smmSheet = SmmSheet::where('lead_id', $timesheet->project->lead_id)->latest()->first();
                }
                $designCompleted = $smmSheet ? (int) $smmSheet->design_completed_posters : 0;
                if ($requestedPosterCount > $designCompleted) {
                    $errorMsg = "Cannot set poster completed count to {$requestedPosterCount}. Design team has only completed/approved {$designCompleted} poster(s) for this project.";
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $errorMsg], 422);
                    }
                    return back()->with('error', $errorMsg);
                }
            }
            $updateData['poster_count'] = $requestedPosterCount;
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
            $timesheetUser = $timesheet->user ?: User::find($timesheet->user_id);
            $isDesignOrDm = ($timesheetUser?->belongsToDesigningDepartment() || $timesheetUser?->belongsToDigitalMarketingDepartment())
                || ($user->belongsToDesigningDepartment() || $user->belongsToDigitalMarketingDepartment());

            if ($isDesignOrDm && empty($existing)) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Attachments are mandatory for Designing and Digital Marketing team members.'
                    ], 422);
                }
                return back()->with('error', 'Attachments are mandatory for Designing and Digital Marketing team members.');
            }

            $updateData['attachments'] = $existing;

            if ($timesheetUser?->belongsToDesigningDepartment() && $request->hasFile('attachments')) {
                $updateData['poster_approval_status'] = 'pending';
                $updateData['smm_synced'] = false;
            }
        }

        if (!empty($updateData)) {
            $timesheet->update($updateData);

            if (!empty($updateData['day_closing_update'])) {
                \App\Models\ProjectUpdate::create([
                    'production_initiation_id' => $timesheet->production_initiation_id,
                    'type' => 'timesheet',
                    'content' => "Timesheet Date: " . optional($timesheet->timesheet_date)->format('d M Y') . "\nUpdate:\n" . $updateData['day_closing_update'],
                    'created_by' => $user->id,
                ]);
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Timesheet updated successfully.',
                'status' => $timesheet->status,
                'day_closing_update' => $timesheet->day_closing_update,
                'attachments' => $timesheet->attachment_list,
                'poster_approval_status' => $timesheet->poster_approval_status,
                'poster_approval_remarks' => $timesheet->poster_approval_remarks,
                'dm_proofs' => $timesheet->dm_post_proof_list,
            ]);
        }

        return back()->with('success', 'Timesheet updated successfully.');
    }

    public function reviewPosterTimesheet(Request $request, ProjectTimesheet $timesheet): JsonResponse|RedirectResponse
    {
        $user = auth()->user();

        // Check authorization: must be Design TL, Admin, Company Admin, Super Admin, or mapped manager
        $isAdminLike = $user->hasAdminLikeRole() || $user->isCompanyAdmin() || $user->isSuperAdmin();
        $isDesignTl = $user->isDesigningTl();
        $isMappedManager = $user->managedUsers()->where('users.id', $timesheet->user_id)->exists();

        if (!$isAdminLike && !$isDesignTl && !$isMappedManager) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized: Only Design Team Leads and Admins can review posters.'], 403);
            }
            abort(403, 'Unauthorized: Only Design Team Leads and Admins can review posters.');
        }

        $validated = $request->validate([
            'status'  => ['required', 'string', 'in:approved,rejected'],
            'remarks' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'status.required'  => 'Please select either Approve or Reject.',
            'remarks.required' => 'Remarks are mandatory for both approval and rejection.',
            'remarks.min'      => 'Remarks must be at least 3 characters.',
        ]);

        $newStatus = $validated['status'];
        $remarks   = trim($validated['remarks']);
        $posterCount = (int) $timesheet->poster_count;
        if ($posterCount <= 0) {
            $posterCount = count($timesheet->poster_attachments) ?: (count($timesheet->attachment_list) ?: 1);
        }

        \DB::transaction(function () use ($timesheet, $user, $newStatus, $remarks, $posterCount) {
            if ($newStatus === 'approved') {
                if (!$timesheet->smm_synced) {
                    $smmSheet = SmmSheet::where('production_initiation_id', $timesheet->production_initiation_id)->first();
                    if (!$smmSheet && $timesheet->project) {
                        $smmSheet = SmmSheet::syncFromInitiation($timesheet->project);
                    }
                    if (!$smmSheet && $timesheet->project?->lead_id) {
                        $smmSheet = SmmSheet::where('lead_id', $timesheet->project->lead_id)->latest()->first();
                    }
                    if (!$smmSheet && $timesheet->project) {
                        $smmSheet = SmmSheet::create([
                            'company_id'               => $timesheet->project->company_id,
                            'lead_id'                  => $timesheet->project->lead_id,
                            'lead_product_id'          => $timesheet->project->lead_product_id,
                            'production_initiation_id' => $timesheet->project->id,
                            'product_id'               => $timesheet->project->product_id,
                            'department_id'            => $timesheet->project->department_id,
                            'start_date'               => now()->toDateString(),
                            'delivery_date'            => $timesheet->project->project_delivery_date,
                            'committed_posters'        => 0,
                            'committed_videos'         => 0,
                            'design_completed_posters' => 0,
                            'design_completed_videos'  => 0,
                            'dm_completed_posters'     => 0,
                            'dm_completed_videos'      => 0,
                            'status'                   => 'active',
                        ]);
                    }

                    if ($smmSheet) {
                        $before = (int) $smmSheet->design_completed_posters;
                        $smmSheet->design_completed_posters += $posterCount;
                        $smmSheet->recalculateStatus();
                        $smmSheet->save();

                        SmmSheetLog::create([
                            'smm_sheet_id'          => $smmSheet->id,
                            'user_id'               => $user->id,
                            'department'            => 'design',
                            'action'                => 'poster_approved',
                            'posters_added'         => $posterCount,
                            'videos_added'          => 0,
                            'design_posters_before' => $before,
                            'design_posters_after'  => $smmSheet->design_completed_posters,
                            'design_videos_before'  => (int) $smmSheet->design_completed_videos,
                            'design_videos_after'   => (int) $smmSheet->design_completed_videos,
                            'dm_posters_before'     => (int) $smmSheet->dm_completed_posters,
                            'dm_posters_after'      => (int) $smmSheet->dm_completed_posters,
                            'dm_videos_before'      => (int) $smmSheet->dm_completed_videos,
                            'dm_videos_after'       => (int) $smmSheet->dm_completed_videos,
                            'remarks'               => "TL {$user->name} approved {$posterCount} poster(s) from Timesheet #{$timesheet->id} ({$timesheet->user?->name}). Remarks: {$remarks}",
                        ]);

                        $timesheet->smm_synced = true;
                        $timesheet->smm_synced_count = $posterCount;
                    }
                }

                $timesheet->poster_approval_status = 'approved';
                $timesheet->poster_approved_by = $user->id;
                $timesheet->poster_approved_at = now();
                $timesheet->poster_approval_remarks = $remarks;
                $timesheet->save();

            } else {
                if ($timesheet->smm_synced && $timesheet->smm_synced_count > 0) {
                    $smmSheet = SmmSheet::where('production_initiation_id', $timesheet->production_initiation_id)->first();
                    if (!$smmSheet && $timesheet->project?->lead_id) {
                        $smmSheet = SmmSheet::where('lead_id', $timesheet->project->lead_id)->latest()->first();
                    }
                    if ($smmSheet) {
                        $before = (int) $smmSheet->design_completed_posters;
                        $revertCount = (int) $timesheet->smm_synced_count;
                        $smmSheet->design_completed_posters = max(0, $before - $revertCount);
                        $smmSheet->recalculateStatus();
                        $smmSheet->save();

                        SmmSheetLog::create([
                            'smm_sheet_id'          => $smmSheet->id,
                            'user_id'               => $user->id,
                            'department'            => 'design',
                            'action'                => 'poster_rejected_reversal',
                            'posters_added'         => -$revertCount,
                            'videos_added'          => 0,
                            'design_posters_before' => $before,
                            'design_posters_after'  => $smmSheet->design_completed_posters,
                            'design_videos_before'  => (int) $smmSheet->design_completed_videos,
                            'design_videos_after'   => (int) $smmSheet->design_completed_videos,
                            'dm_posters_before'     => (int) $smmSheet->dm_completed_posters,
                            'dm_posters_after'      => (int) $smmSheet->dm_completed_posters,
                            'dm_videos_before'      => (int) $smmSheet->dm_completed_videos,
                            'dm_videos_after'       => (int) $smmSheet->dm_completed_videos,
                            'remarks'               => "TL {$user->name} rejected previously approved poster(s) from Timesheet #{$timesheet->id} ({$timesheet->user?->name}). Remarks: {$remarks}",
                        ]);
                    }
                    $timesheet->smm_synced = false;
                    $timesheet->smm_synced_count = 0;
                }

                $timesheet->poster_approval_status = 'rejected';
                $timesheet->poster_approved_by = $user->id;
                $timesheet->poster_approved_at = now();
                $timesheet->poster_approval_remarks = $remarks;
                $timesheet->save();
            }
        });

        $message = $newStatus === 'approved'
            ? "Poster approved successfully! {$posterCount} poster(s) added to SMM Sheet Done Count."
            : "Poster deliverable has been rejected with remarks.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'id' => $timesheet->id,
                    'status' => $timesheet->poster_approval_status,
                    'approved_by' => $user->name,
                    'approved_at' => optional($timesheet->poster_approved_at)->format('d M Y, h:i A'),
                    'remarks' => $timesheet->poster_approval_remarks,
                    'smm_synced' => $timesheet->smm_synced,
                    'smm_synced_count' => $timesheet->smm_synced_count,
                ]
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function uploadDmPostProof(Request $request, ProjectTimesheet $timesheet): JsonResponse|RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'screenshot'    => ['nullable', 'file', 'image', 'max:25600'],
            'proof_image'   => ['nullable', 'file', 'image', 'max:25600'],
            'poster_count'  => ['nullable', 'integer', 'min:1'],
            'platform'      => ['nullable', 'string', 'max:100'],
            'post_url'      => ['nullable', 'url', 'max:500'],
            'posted_date'   => ['nullable', 'date'],
            'remarks'       => ['nullable', 'string', 'max:1000'],
        ], [
            'screenshot.max'  => 'The screenshot file size must not exceed 25MB.',
            'proof_image.max' => 'The screenshot file size must not exceed 25MB.',
        ]);

        $timesheetPosterCount = (int) $timesheet->poster_count ?: (count($timesheet->poster_attachments) ?: 1);
        $alreadyPublishedForTimesheet = (int) ($timesheet->dm_published_count ?? 0);
        $requestedCount = $request->filled('poster_count')
            ? (int) $validated['poster_count']
            : max(1, $timesheetPosterCount - $alreadyPublishedForTimesheet);

        // Fetch or find SMM Sheet
        $smmSheet = SmmSheet::where('production_initiation_id', $timesheet->production_initiation_id)->first();
        if (!$smmSheet && $timesheet->project) {
            $smmSheet = SmmSheet::syncFromInitiation($timesheet->project);
        }
        if (!$smmSheet && $timesheet->project?->lead_id) {
            $smmSheet = SmmSheet::where('lead_id', $timesheet->project->lead_id)->latest()->first();
        }

        $designCompleted = $smmSheet ? (int) $smmSheet->design_completed_posters : $timesheetPosterCount;
        $dmCompleted = $smmSheet ? (int) $smmSheet->dm_completed_posters : $alreadyPublishedForTimesheet;

        // Validation 1: DM completed cannot exceed Design completed posters
        if (($dmCompleted + $requestedCount) > $designCompleted) {
            $remainingAllowed = max(0, $designCompleted - $dmCompleted);
            $message = "Cannot publish {$requestedCount} poster(s). Design team has only completed/approved {$designCompleted} poster(s) (DM already published: {$dmCompleted}). You cannot publish more than what Design team has completed (remaining allowed: {$remainingAllowed}).";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }
            return back()->withInput()->withErrors(['poster_count' => $message]);
        }

        // Validation 2: Single timesheet publish count cannot exceed timesheet approved poster count
        if ($requestedCount > $timesheetPosterCount) {
            $message = "Cannot publish {$requestedCount} poster(s). This timesheet only has {$timesheetPosterCount} approved poster(s) from the Design team.";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }
            return back()->withInput()->withErrors(['poster_count' => $message]);
        }

        $file = $request->file('proof_image') ?: $request->file('screenshot');
        if (! $file || ! $file->isValid()) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Facebook post screenshot proof is mandatory.'], 422);
            }
            return back()->withErrors(['proof_image' => 'Facebook post screenshot proof is mandatory.']);
        }
        $targetDir = public_path('uploads/timesheets/dm_proofs');
        if (! file_exists($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $origName = $file->getClientOriginalName();
        $fileSize = $file->getSize();
        $mimeType = $file->getClientMimeType();
        $ext = $file->getClientOriginalExtension() ?: pathinfo($origName, PATHINFO_EXTENSION);
        $fileName = time() . '_' . \Illuminate\Support\Str::random(8) . ($ext ? '.' . strtolower($ext) : '');
        $file->move($targetDir, $fileName);

        $platform = $validated['platform'] ?? 'Facebook';
        $proofs = is_array($timesheet->dm_post_proofs) ? $timesheet->dm_post_proofs : [];
        $proofs[] = [
            'path'              => 'uploads/timesheets/dm_proofs/' . $fileName,
            'name'              => $origName,
            'size'              => $fileSize ?: (file_exists($targetDir . '/' . $fileName) ? filesize($targetDir . '/' . $fileName) : 0),
            'mime_type'         => $mimeType,
            'platform'          => $platform,
            'post_url'          => $validated['post_url'] ?? null,
            'posted_date'       => $validated['posted_date'] ?? now()->toDateString(),
            'posters_published' => $requestedCount,
            'uploaded_by'       => $user->id,
            'uploaded_by_name'  => $user->name,
            'remarks'           => $validated['remarks'] ?? null,
            'created_at'        => now()->toIso8601String(),
        ];

        $timesheet->dm_post_proofs = $proofs;
        $timesheet->dm_published_count = $alreadyPublishedForTimesheet + $requestedCount;
        $timesheet->dm_published_at = now();
        $timesheet->dm_published_by = $user->id;
        $timesheet->save();

        // Create or update SMM Sheet
        if (!$smmSheet && $timesheet->project) {
            $smmSheet = SmmSheet::create([
                'company_id'               => $timesheet->project->company_id,
                'lead_id'                  => $timesheet->project->lead_id,
                'lead_product_id'          => $timesheet->project->lead_product_id,
                'production_initiation_id' => $timesheet->project->id,
                'product_id'               => $timesheet->project->product_id,
                'department_id'            => $timesheet->project->department_id,
                'start_date'               => now()->toDateString(),
                'delivery_date'            => $timesheet->project->project_delivery_date,
                'committed_posters'        => 0,
                'committed_videos'         => 0,
                'design_completed_posters' => $designCompleted,
                'design_completed_videos'  => 0,
                'dm_completed_posters'     => 0,
                'dm_completed_videos'      => 0,
                'status'                   => 'active',
            ]);
        }

        if ($smmSheet) {
            $beforeDm = (int) $smmSheet->dm_completed_posters;
            $smmSheet->dm_completed_posters += $requestedCount;
            $smmSheet->recalculateStatus();
            $smmSheet->save();

            $clientName = $timesheet->project?->company_name ?: ($timesheet->project?->lead?->company_name ?: 'Client');
            SmmSheetLog::create([
                'smm_sheet_id'          => $smmSheet->id,
                'user_id'               => $user->id,
                'department'            => 'dm',
                'action'                => 'poster_published',
                'posters_added'         => $requestedCount,
                'videos_added'          => 0,
                'design_posters_before' => (int) $smmSheet->design_completed_posters,
                'design_posters_after'  => (int) $smmSheet->design_completed_posters,
                'design_videos_before'  => (int) $smmSheet->design_completed_videos,
                'design_videos_after'   => (int) $smmSheet->design_completed_videos,
                'dm_posters_before'     => $beforeDm,
                'dm_posters_after'      => $smmSheet->dm_completed_posters,
                'dm_videos_before'      => (int) $smmSheet->dm_completed_videos,
                'dm_videos_after'       => (int) $smmSheet->dm_completed_videos,
                'remarks'               => "DM {$user->name} published {$requestedCount} poster(s) from Timesheet #{$timesheet->id} ({$clientName}). Platform: {$platform}. Remarks: " . ($validated['remarks'] ?? 'None'),
            ]);
        }

        $message = "Facebook post screenshot proof uploaded successfully! {$requestedCount} poster(s) published and added to DM SMM Sheet Done Count.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data'    => [
                    'proofs'             => $timesheet->dm_post_proof_list,
                    'dm_published_count' => $timesheet->dm_published_count,
                    'dm_smm_done'        => $smmSheet?->dm_completed_posters,
                ],
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function updatePlannedTask(Request $request): RedirectResponse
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
            'poster_count' => ['required', 'integer', 'min:0', 'max:100000'], // Completed Posters
            'video_count' => ['required', 'integer', 'min:0', 'max:100000'],  // Completed Videos
            'day_closing_update' => ['nullable', 'string'],
        ]);

        if (($validated['poster_count'] + $validated['waiting_posters']) > $validated['committed_posters']) {
            return back()->withErrors([
                'poster_count' => 'The sum of Completed Posters (' . $validated['poster_count'] . ') and Waiting Posters (' . $validated['waiting_posters'] . ') cannot exceed Committed Posters (' . $validated['committed_posters'] . ').'
            ])->withInput();
        }

        if (($validated['video_count'] + $validated['waiting_videos']) > $validated['committed_videos']) {
            return back()->withErrors([
                'video_count' => 'The sum of Completed Videos (' . $validated['video_count'] . ') and Waiting Videos (' . $validated['waiting_videos'] . ') cannot exceed Committed Videos (' . $validated['committed_videos'] . ').'
            ])->withInput();
        }

        $project = $this->visibleProjectsQuery($user)
            ->whereKey($validated['production_initiation_id'])
            ->firstOrFail();

        $timesheetDate = Carbon::parse($validated['timesheet_date'])->toDateString();

        $timesheet = ProjectTimesheet::where('production_initiation_id', $project->id)
            ->where('user_id', $user->id)
            ->whereDate('timesheet_date', $timesheetDate)
            ->first();

        $dayClosingUpdate = $validated['day_closing_update'];
        if ($timesheet) {
            $dayClosingUpdate = $dayClosingUpdate ?: $timesheet->day_closing_update;
        }
        if (empty($dayClosingUpdate)) {
            $dayClosingUpdate = "";
        }

        $dayClosingUpdate = (string) $dayClosingUpdate;

        if ($timesheet) {
            $timesheet->update([
                'committed_posters' => $validated['committed_posters'],
                'committed_videos' => $validated['committed_videos'],
                'waiting_posters' => $validated['waiting_posters'],
                'waiting_videos' => $validated['waiting_videos'],
                'poster_count' => $validated['poster_count'],
                'video_count' => $validated['video_count'],
                'day_closing_update' => $dayClosingUpdate,
            ]);
        } else {
            ProjectTimesheet::create([
                'company_id' => $project->company_id,
                'production_initiation_id' => $project->id,
                'user_id' => $user->id,
                'timesheet_date' => $timesheetDate,
                'project_delivery_date' => $this->projectDeliveryDate($project)?->toDateString(),
                'committed_posters' => $validated['committed_posters'],
                'committed_videos' => $validated['committed_videos'],
                'waiting_posters' => $validated['waiting_posters'],
                'waiting_videos' => $validated['waiting_videos'],
                'poster_count' => $validated['poster_count'],
                'video_count' => $validated['video_count'],
                'day_closing_update' => $dayClosingUpdate,
            ]);
        }

        return back()->with('success', 'Planned task details updated successfully.');
    }

    public function allocateDailyTask(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user->belongsToDesigningDepartment(), 403);

        $validated = $request->validate([
            'assigned_user_id' => ['required', 'integer', 'exists:users,id'],
            'timesheet_date'   => ['required', 'date'],
            'allocations'      => ['required', 'array'],
            'allocations.*.production_initiation_id' => ['required', 'integer', 'exists:production_initiations,id'],
            'allocations.*.committed_posters'        => ['required', 'integer', 'min:0', 'max:100000'],
            'allocations.*.committed_videos'         => ['required', 'integer', 'min:0', 'max:100000'],
            'allocations.*.selected'                 => ['nullable', 'string', 'in:1'],
        ]);

        $isTl = $this->shouldLimitToAssignedProjects($user);
        $assignedUserId = (int) $validated['assigned_user_id'];

        if (!$isTl) {
            // Normal employee can only allocate tasks to themselves
            if ($assignedUserId !== $user->id) {
                return back()->with('error', 'You can only allocate tasks to yourself.')->withInput();
            }
        }

        // Filter only selected allocations
        $allocations = collect($validated['allocations'])->filter(fn($a) => isset($a['selected']) && $a['selected'] === '1');

        if ($allocations->isEmpty()) {
            return back()->with('error', 'Please select at least one account/project to allocate tasks.')->withInput();
        }

        // Daily target commitment validation: committed counts must not be less than daily targets if > 0
        $posterTarget = (int) DesignSettingTarget::where('user_id', $assignedUserId)
            ->whereRaw('LOWER(product_type) = ?', ['poster'])
            ->where('is_active', true)
            ->value('daily_target');

        $videoTarget = (int) DesignSettingTarget::where('user_id', $assignedUserId)
            ->whereRaw('LOWER(product_type) = ?', ['video'])
            ->where('is_active', true)
            ->value('daily_target');

        foreach ($allocations as $alloc) {
            $committedPosters = (int) $alloc['committed_posters'];
            $committedVideos  = (int) $alloc['committed_videos'];

            if ($committedPosters > 0 && $committedPosters < $posterTarget) {
                return back()->withErrors([
                    'allocations' => "Committed posters cannot be less than your daily target of {$posterTarget}."
                ])->withInput();
            }

            if ($committedVideos > 0 && $committedVideos < $videoTarget) {
                return back()->withErrors([
                    'allocations' => "Committed videos cannot be less than your daily target of {$videoTarget}."
                ])->withInput();
            }
        }

        $timesheetDate = Carbon::parse($validated['timesheet_date'])->toDateString();

        foreach ($allocations as $alloc) {
            $projId = (int) $alloc['production_initiation_id'];
            $committedPosters = (int) $alloc['committed_posters'];
            $committedVideos  = (int) $alloc['committed_videos'];

            $project = $this->visibleProjectsQuery($user)
                ->whereKey($projId)
                ->firstOrFail();

            $timesheet = ProjectTimesheet::where('production_initiation_id', $project->id)
                ->where('user_id', $assignedUserId)
                ->whereDate('timesheet_date', $timesheetDate)
                ->first();

            if ($timesheet) {
                $timesheet->update([
                    'committed_posters' => $committedPosters,
                    'committed_videos'  => $committedVideos,
                ]);
            } else {
                ProjectTimesheet::create([
                    'company_id'               => $project->company_id,
                    'production_initiation_id' => $project->id,
                    'user_id'                  => $assignedUserId,
                    'timesheet_date'           => $timesheetDate,
                    'project_delivery_date'    => $this->projectDeliveryDate($project)?->toDateString(),
                    'committed_posters'        => $committedPosters,
                    'committed_videos'         => $committedVideos,
                    'waiting_posters'          => 0,
                    'waiting_videos'           => 0,
                    'poster_count'             => 0,
                    'video_count'              => 0,
                    'day_closing_update'       => '',
                ]);
            }
        }

        return back()->with('success', 'Daily task allocated successfully.');
    }

    public function index(Request $request): View
    {
        $user = auth()->user();
        $isTlScopedView = $this->shouldLimitToAssignedProjects($user);
        $isContributorScopedView = $this->shouldLimitToEmployeeProjects($user);

        $products = Product::query()->orderBy('product_name')->get(['id', 'product_name']);
        $departments = Department::query()->orderBy('name')->get(['id', 'name']);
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

                $emp->department_ids = collect(array_merge($roleDeptIds, $eoDeptIds, $ijfDeptIds))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                return $emp;
            });

        $quickDate = trim((string) $request->query('quick_date', $request->query('quick_filter', 'all')));
        $dateType = trim((string) $request->query('date_type', 'delivery'));

        if (in_array($quickDate, ['custom_onboarding', 'onboarding', 'onboard'], true)) {
            $dateType = 'onboarding';
        } elseif (in_array($quickDate, ['custom_delivery', 'delivery'], true)) {
            $dateType = 'delivery';
        }

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'product_id' => trim((string) $request->query('product_id', '')),
            'department_id' => trim((string) $request->query('department_id', '')),
            'project_category' => trim((string) $request->query('project_category', '')),
            'employee_id' => trim((string) $request->query('employee_id', '')),
            'project_status' => trim((string) $request->query('project_status', '')),
            'date_type' => $dateType,
            'quick_date' => $quickDate,
            'date_from' => trim((string) $request->query('date_from', $request->query('delivery_from', ''))),
            'date_to' => trim((string) $request->query('date_to', $request->query('delivery_to', ''))),
        ];

        $dateFrom = null;
        $dateTo = null;

        if ($filters['quick_date'] !== '' && !in_array($filters['quick_date'], ['all', 'custom', 'custom_onboarding', 'custom_delivery'], true)) {
            $now = Carbon::today();
            switch ($filters['quick_date']) {
                case 'today':
                    $dateFrom = $now->copy()->startOfDay();
                    $dateTo = $now->copy()->endOfDay();
                    break;
                case 'week':
                case 'this_week':
                case 'weekly':
                    $dateFrom = $now->copy()->startOfWeek();
                    $dateTo = $now->copy()->endOfWeek();
                    break;
                case 'month':
                case 'this_month':
                case 'monthly':
                    $dateFrom = $now->copy()->startOfMonth();
                    $dateTo = $now->copy()->endOfMonth();
                    break;
                case 'quarter':
                case 'this_quarter':
                case 'quarterly':
                    $dateFrom = $now->copy()->startOfQuarter();
                    $dateTo = $now->copy()->endOfQuarter();
                    break;
                case 'year':
                case 'this_year':
                case 'yearly':
                    $dateFrom = $now->copy()->startOfYear();
                    $dateTo = $now->copy()->endOfYear();
                    break;
            }
        }

        if ($filters['date_from'] !== '') {
            $dateFrom = $this->parseFilterDate($filters['date_from']);
        }
        if ($filters['date_to'] !== '') {
            $dateTo = $this->parseFilterDate($filters['date_to'])?->endOfDay();
        }

        $filterProject = function (ProductionInitiation $item) use ($filters, $dateFrom, $dateTo) {
            if ($filters['product_id'] !== '') {
                if ((string) $item->product_id !== $filters['product_id']) {
                    return false;
                }
            }

            if ($filters['department_id'] !== '') {
                if ((string) $item->department_id !== $filters['department_id']) {
                    return false;
                }
            }

            if ($filters['project_category'] !== '') {
                $itemCat = trim((string) ($item->product?->category?->name ?? '')) ?: 'Uncategorized';
                if ($itemCat !== $filters['project_category']) {
                    return false;
                }
            }

            // Employee wise filter
            if ($filters['employee_id'] !== '') {
                $selectedEmpId = (int) $filters['employee_id'];
                $allocatedIds = collect(Arr::wrap($item->project_allocated_employee_user_ids))
                    ->map(fn($id) => (int) $id);

                if (is_array($item->tl_employee_allocations)) {
                    foreach ($item->tl_employee_allocations as $alloc) {
                        if (!empty($alloc['employee_user_ids']) && is_array($alloc['employee_user_ids'])) {
                            foreach ($alloc['employee_user_ids'] as $euId) {
                                $allocatedIds->push((int) $euId);
                            }
                        }
                    }
                }

                if (! $allocatedIds->contains($selectedEmpId)) {
                    return false;
                }
            }

            // Project Status wise filter (ongoing/ontrack, hold, delivered, lost)
            if ($filters['project_status'] !== '') {
                $currentStatus = strtolower(trim((string) ($item->project_execution_status ?: 'ontrack')));
                $targetStatus = strtolower(trim($filters['project_status']));

                if ($targetStatus === 'ongoing' || $targetStatus === 'ontrack') {
                    if (! in_array($currentStatus, ['ontrack', 'ongoing'], true)) {
                        return false;
                    }
                } elseif ($currentStatus !== $targetStatus) {
                    return false;
                }
            }

            // Date filtering based on date_type (onboarding or delivery)
            if ($dateFrom || $dateTo) {
                if ($filters['date_type'] === 'onboarding') {
                    $rawDate = $item->production_approval_reviewed_at
                        ?: ($item->project_allocated_at ?: $item->created_at);
                } else {
                    $rawDate = $item->project_delivery_date ?: $this->projectDeliveryDate($item);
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

            if ($filters['search'] !== '') {
                $search = Str::lower($filters['search']);
                $haystack = Str::lower(implode(' ', [
                    $item->product_name,
                    $item->client_name,
                    $item->company_name,
                    $item->lead?->contact_name,
                    $item->lead?->company_name,
                    $item->lead?->mobile_number,
                    $item->lead_id ? 'LD-' . $item->lead_id : '',
                    $item->lead_id ? (string) $item->lead_id : '',
                ]));

                if (! Str::contains($haystack, $search)) {
                    return false;
                }
            }

            return true;
        };

        $buildDepartmentTabs = function (Collection $allItems, bool $contributorMode) use ($filters, $departments, $user, $dateFrom, $dateTo): Collection {
            $baseItems = $allItems->filter(function (ProductionInitiation $item) use ($filters, $dateFrom, $dateTo) {
                if ($filters['product_id'] !== '' && (string) $item->product_id !== $filters['product_id']) {
                    return false;
                }
                if ($filters['project_category'] !== '' && $item->product?->category?->name !== $filters['project_category']) {
                    return false;
                }
                if ($filters['employee_id'] !== '') {
                    $selectedEmpId = (int) $filters['employee_id'];
                    $allocatedIds = collect(Arr::wrap($item->project_allocated_employee_user_ids))->map(fn ($id) => (int) $id);
                    if (is_array($item->tl_employee_allocations)) {
                        foreach ($item->tl_employee_allocations as $alloc) {
                            if (! empty($alloc['employee_user_ids']) && is_array($alloc['employee_user_ids'])) {
                                foreach ($alloc['employee_user_ids'] as $euId) {
                                    $allocatedIds->push((int) $euId);
                                }
                            }
                        }
                    }
                    if (! $allocatedIds->contains($selectedEmpId)) {
                        return false;
                    }
                }
                if ($filters['project_status'] !== '') {
                    $currentStatus = strtolower(trim((string) ($item->project_execution_status ?: 'ontrack')));
                    $targetStatus = strtolower(trim($filters['project_status']));
                    if ($targetStatus === 'ongoing' || $targetStatus === 'ontrack') {
                        if (! in_array($currentStatus, ['ontrack', 'ongoing'], true)) {
                            return false;
                        }
                    } elseif ($currentStatus !== $targetStatus) {
                        return false;
                    }
                }
                if ($dateFrom || $dateTo) {
                    $rawDate = $filters['date_type'] === 'onboarding'
                        ? ($item->production_approval_reviewed_at ?: ($item->project_allocated_at ?: $item->created_at))
                        : ($item->project_delivery_date ?: $this->projectDeliveryDate($item));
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
                if ($filters['search'] !== '') {
                    $search = Str::lower($filters['search']);
                    $haystack = Str::lower(implode(' ', [
                        $item->product_name,
                        $item->client_name,
                        $item->company_name,
                        $item->lead?->contact_name,
                        $item->lead?->company_name,
                        $item->lead?->mobile_number,
                        $item->department?->name,
                        $item->lead_id ? 'LD-' . str_pad((string) $item->lead_id, 4, '0', STR_PAD_LEFT) : '',
                        $item->lead_id ? (string) $item->lead_id : '',
                    ]));
                    if (! Str::contains($haystack, $search)) {
                        return false;
                    }
                }
                return true;
            })->values();

            $countBuckets = function (Collection $items) use ($contributorMode, $user): array {
                if ($contributorMode) {
                    return ['total' => $items->count(), 'allocated' => $items->count(), 'pending' => 0];
                }
                $allocated = 0;
                $pending = 0;
                foreach ($items as $item) {
                    $b = $this->resolveBucketForUser($item, $user);
                    if ($b === 'allocated') {
                        $allocated++;
                    } elseif ($b === 'allocation_pending') {
                        $pending++;
                    }
                }
                return ['total' => $allocated + $pending, 'allocated' => $allocated, 'pending' => $pending];
            };

            $tabs = collect([
                ['id' => '', 'name' => 'All Departments'] + $countBuckets($baseItems),
            ]);

            $allowedDeptNames = ['designing', 'development', 'digital marketing'];
            $byDept = $baseItems->groupBy(fn ($item) => (string) ($item->department_id ?: '0'));
            foreach ($departments as $dept) {
                if (! in_array(strtolower(trim((string) $dept->name)), $allowedDeptNames, true)) {
                    continue;
                }
                $deptItems = $byDept->get((string) $dept->id, collect());
                $counts = $countBuckets($deptItems);
                if ($counts['total'] > 0 || $filters['department_id'] === (string) $dept->id) {
                    $tabs->push(['id' => (string) $dept->id, 'name' => $dept->name] + $counts);
                }
            }

            return $tabs;
        };

        if ($isContributorScopedView) {
            $projects = $this->visibleProjectsQuery($user)
                ->get()
                ->map(function (ProductionInitiation $project) {
                    $project->project_delivery_date = $this->projectDeliveryDate($project);

                    return $project;
                });

            $filteredProjects = $projects->filter($filterProject)->values();
            $departmentTabs = $buildDepartmentTabs($projects, true);

            $currentPage = LengthAwarePaginator::resolveCurrentPage() ?: 1;
            $perPage = 15;
            $paginatedProjects = new LengthAwarePaginator(
                $filteredProjects->forPage($currentPage, $perPage)->values(),
                $filteredProjects->count(),
                $perPage,
                $currentPage,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'query' => $request->query(),
                ]
            );

            return view('pages.projects.index', [
                'cards' => [],
                'selectedBucket' => 'allocated',
                'selectedCard' => [
                    'title' => 'Allocated Projects',
                    'status_label' => 'Allocated',
                    'count' => $filteredProjects->count(),
                    'items' => $paginatedProjects,
                ],
                'isTlScopedView' => false,
                'isContributorScopedView' => true,
                'canUserAllocate' => false,
                'pendingProductsSummary' => collect(),
                'allocationUsers' => collect(),
                'employeeProjects' => $paginatedProjects,
                'projectFilters' => $filters,
                'products' => $products,
                'departments' => $departments,
                'departmentTabs' => $departmentTabs,
                'employees' => $employees,
                'projectCategories' => $projects
                    ->map(fn (ProductionInitiation $project) => $project->product?->category?->name)
                    ->filter()
                    ->unique()
                    ->sort()
                    ->values(),
            ]);
        }

        $initiations = $this->visibleProjectsQuery($user)
            ->get()
            ->map(function (ProductionInitiation $initiation) use ($user) {
                $initiation->project_delivery_date = $this->projectDeliveryDate($initiation);
                return $this->decorateProjectForUser($initiation, $user);
            });

        $isAdminLike = $user->hasAdminLikeRole();
        $canUserAllocate = $isAdminLike
            || ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole()))
            || $user->isDigitalMarketingTl()
            || $user->isDevelopmentProjectCoordinator()
            || $isTlScopedView;

        $pendingProductsSummary = collect();
        $allocationUsers = collect();

        if ($canUserAllocate) {
            $allocationUsers = $isTlScopedView
                ? $this->availableTeamMembers($user)
                : User::query()
                    ->where('is_active', true)
                    ->when($user->company_id, fn($q) => $q->where('company_id', $user->company_id))
                    ->orderBy('name')
                    ->get(['id', 'name', 'email']);

            $pendingInitiations = $initiations->filter(function ($item) use ($user) {
                return $this->resolveBucketForUser($item, $user) === 'allocation_pending';
            })->values();

            $pendingProductsSummary = $pendingInitiations->groupBy(function ($item) {
                return (string) ($item->product_id ?: 0);
            })->map(function ($items, $productId) {
                $first = $items->first();
                $productName = $first->product_name ?: ($first->leadProduct?->product_name ?: 'Product');
                return [
                    'product_id' => (int) $productId,
                    'product_name' => $productName,
                    'count' => $items->count(),
                    'projects' => $items->map(function ($p) {
                        return [
                            'id' => $p->id,
                            'product_name' => $p->product_name ?: 'Product',
                            'client_name' => $p->client_name ?: ($p->lead?->contact_name ?: 'No Client'),
                            'company_name' => $p->company_name ?: ($p->lead?->company_name ?: ($p->client_name ?: 'No Company')),
                            'lead_id' => $p->lead_id ? 'LD-' . $p->lead_id : '',
                            'date' => optional($p->production_approval_reviewed_at ?: ($p->project_allocated_at ?: $p->created_at))->format('d M Y'),
                        ];
                    })->values()->all(),
                ];
            })->values();
        }

        $filteredWithoutCategory = $initiations->filter(function (ProductionInitiation $item) use ($filters, $dateFrom, $dateTo) {
            if ($filters['product_id'] !== '' && (string) $item->product_id !== $filters['product_id']) {
                return false;
            }
            if ($filters['department_id'] !== '' && (string) $item->department_id !== $filters['department_id']) {
                return false;
            }
            if ($filters['employee_id'] !== '') {
                $selectedEmpId = (int) $filters['employee_id'];
                $allocatedIds = collect(Arr::wrap($item->project_allocated_employee_user_ids))->map(fn ($id) => (int) $id);
                if (is_array($item->tl_employee_allocations)) {
                    foreach ($item->tl_employee_allocations as $alloc) {
                        if (! empty($alloc['employee_user_ids']) && is_array($alloc['employee_user_ids'])) {
                            foreach ($alloc['employee_user_ids'] as $euId) {
                                $allocatedIds->push((int) $euId);
                            }
                        }
                    }
                }
                if (! $allocatedIds->contains($selectedEmpId)) {
                    return false;
                }
            }
            if ($filters['project_status'] !== '') {
                $currentStatus = strtolower(trim((string) ($item->project_execution_status ?: 'ontrack')));
                $targetStatus = strtolower(trim($filters['project_status']));
                if ($targetStatus === 'ongoing' || $targetStatus === 'ontrack') {
                    if (! in_array($currentStatus, ['ontrack', 'ongoing'], true)) {
                        return false;
                    }
                } elseif ($currentStatus !== $targetStatus) {
                    return false;
                }
            }
            if ($dateFrom || $dateTo) {
                $rawDate = $filters['date_type'] === 'onboarding'
                    ? ($item->production_approval_reviewed_at ?: ($item->project_allocated_at ?: $item->created_at))
                    : ($item->project_delivery_date ?: $this->projectDeliveryDate($item));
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
            if ($filters['search'] !== '') {
                $search = Str::lower($filters['search']);
                $haystack = Str::lower(implode(' ', [
                    $item->product_name,
                    $item->client_name,
                    $item->company_name,
                    $item->lead?->contact_name,
                    $item->lead?->company_name,
                    $item->lead?->mobile_number,
                    $item->department?->name,
                    $item->lead_id ? 'LD-' . str_pad((string) $item->lead_id, 4, '0', STR_PAD_LEFT) : '',
                    $item->lead_id ? (string) $item->lead_id : '',
                ]));
                if (! Str::contains($haystack, $search)) {
                    return false;
                }
            }
            return true;
        })->values();

        $bucketCategoryCounts = [
            'allocation_pending' => [],
            'allocated' => [],
        ];
        foreach ($filteredWithoutCategory as $catItem) {
            $b = $this->resolveBucketForUser($catItem, $user);
            if (! $b || ! isset($bucketCategoryCounts[$b])) {
                continue;
            }
            $catName = trim((string) ($catItem->product?->category?->name ?? '')) ?: 'Uncategorized';
            $bucketCategoryCounts[$b][$catName] = ($bucketCategoryCounts[$b][$catName] ?? 0) + 1;
        }
        foreach ($bucketCategoryCounts as $bKey => $countsMap) {
            $uncatCount = $countsMap['Uncategorized'] ?? 0;
            unset($countsMap['Uncategorized']);
            ksort($countsMap, SORT_NATURAL | SORT_FLAG_CASE);
            if ($uncatCount > 0) {
                $countsMap['Uncategorized'] = $uncatCount;
            }
            $bucketCategoryCounts[$bKey] = collect($countsMap)->map(fn ($cnt, $name) => [
                'name' => $name,
                'count' => $cnt,
            ])->values();
        }

        $filteredInitiations = $initiations->filter($filterProject)->values();
        $departmentTabs = $buildDepartmentTabs($initiations, false);

        $buckets = [
            'allocation_pending' => [
                'title' => 'Allocation Pending',
                'status_label' => 'Allocation Pending',
                'count' => 0,
                'items' => collect(),
                'categories' => $bucketCategoryCounts['allocation_pending'],
            ],
            'allocated' => [
                'title' => 'Allocated',
                'status_label' => 'Allocated',
                'count' => 0,
                'items' => collect(),
                'categories' => $bucketCategoryCounts['allocated'],
            ],
        ];

        foreach ($filteredInitiations as $initiation) {
            $bucket = $this->resolveBucketForUser($initiation, $user);

            if (! $bucket) {
                continue;
            }

            /** @var Collection $items */
            $items = $buckets[$bucket]['items'];
            $items->push($initiation);
            $buckets[$bucket]['items'] = $items;
            $buckets[$bucket]['count']++;
        }

        $selectedBucket = (string) $request->query('bucket', 'allocation_pending');

        if (! array_key_exists($selectedBucket, $buckets)) {
            $selectedBucket = 'allocation_pending';
        }

        $currentPage = LengthAwarePaginator::resolveCurrentPage() ?: 1;
        $perPage = 15;
        $bucketItems = $buckets[$selectedBucket]['items'];
        $paginatedItems = new LengthAwarePaginator(
            $bucketItems->forPage($currentPage, $perPage)->values(),
            $bucketItems->count(),
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]
        );
        $buckets[$selectedBucket]['items'] = $paginatedItems;

        return view('pages.projects.index', [
            'cards' => $buckets,
            'selectedBucket' => $selectedBucket,
            'selectedCard' => $buckets[$selectedBucket],
            'isTlScopedView' => $isTlScopedView,
            'isContributorScopedView' => false,
            'canUserAllocate' => $canUserAllocate,
            'pendingProductsSummary' => $pendingProductsSummary,
            'allocationUsers' => $allocationUsers,
            'projectFilters' => $filters,
            'products' => $products,
            'departments' => $departments,
            'departmentTabs' => $departmentTabs,
            'employees' => $employees,
            'projectCategories' => $initiations
                ->map(fn (ProductionInitiation $project) => $project->product?->category?->name)
                ->filter()
                ->unique()
                ->sort()
                ->values(),
        ]);
    }

    public function bulkAllocate(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();
        $isTlScopedView = $this->shouldLimitToAssignedProjects($user);

        $canUserAllocate = $isAdminLike
            || ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole()))
            || $user->isDigitalMarketingTl()
            || $user->isDevelopmentProjectCoordinator()
            || $isTlScopedView;

        abort_unless($canUserAllocate, 403, 'Unauthorized to perform bulk allocation.');

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'project_ids' => ['required', 'array', 'min:1'],
            'project_ids.*' => ['integer', 'exists:production_initiations,id'],
            'allocation_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $assignedUserId = (int) $validated['user_id'];
        $assignedUser = User::findOrFail($assignedUserId);
        $projectIds = collect($validated['project_ids'])->map(fn($id) => (int)$id)->unique()->values();

        $projects = $this->visibleProjectsQuery($user)
            ->whereIn('id', $projectIds)
            ->get();

        if ($projects->isEmpty()) {
            return redirect()->back()->with('error', 'No eligible projects found to allocate.');
        }

        $allocatedCount = 0;
        \DB::transaction(function () use ($projects, $user, $assignedUserId, $assignedUser, $isTlScopedView, &$allocatedCount, $validated) {
            $isAssignedUserTl = $this->isUserTl($assignedUser) || $assignedUser->hasTlLikeRole();

            foreach ($projects as $project) {
                if ($isTlScopedView) {
                    $tlAllocations = $this->tlEmployeeAllocations($project);
                    $tlAllocations->put((string) $user->id, $this->normalizeTlEmployeeAllocation([
                        'tl_user_id' => $user->id,
                        'status' => 'allocated',
                        'allocated_at' => Carbon::now()->toDateTimeString(),
                        'allocated_by' => $user->id,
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
                                    'tl_user_id' => $tlId,
                                    'status' => $ex['status'] ?? 'allocation_pending',
                                    'allocated_at' => $ex['allocated_at'] ?? null,
                                    'allocated_by' => $ex['allocated_by'] ?? null,
                                    'employee_user_ids' => $ex['employee_user_ids'] ?? [],
                                ]),
                            ];
                        })->all();

                        $project->update([
                            'project_allocation_status' => 'allocated',
                            'project_allocated_at' => Carbon::now(),
                            'project_allocated_by' => $user->id,
                            'project_allocated_tl_user_ids' => $selectedTlIds,
                            'tl_employee_allocations' => $tlAllocations,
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
                            'project_allocation_status' => 'allocated',
                            'project_allocated_at' => Carbon::now(),
                            'project_allocated_by' => $user->id,
                            'employee_allocation_status' => 'allocated',
                            'employee_allocated_at' => Carbon::now(),
                            'employee_allocated_by' => $user->id,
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

                if (!empty($validated['allocation_notes'])) {
                    try {
                        \App\Models\ProjectUpdate::create([
                            'production_initiation_id' => $project->id,
                            'type' => 'production_update',
                            'content' => "Bulk Allocated to {$assignedUser->name}.\nNotes: " . $validated['allocation_notes'],
                            'created_by' => $user->id,
                        ]);
                    } catch (\Throwable) {}
                }

                $allocatedCount++;
            }
        });

        // Send email notification to the assigned user
        try {
            if ($assignedUser->email) {
                Mail::send('emails.bulk_allocation_notification', [
                    'assignedUser' => $assignedUser,
                    'allocatedBy' => $user,
                    'allocatedCount' => $allocatedCount,
                    'projects' => $projects,
                    'notes' => $validated['allocation_notes'] ?? null,
                ], function ($message) use ($assignedUser, $allocatedCount) {
                    $message->to($assignedUser->email)
                        ->subject("Bulk Allocation: {$allocatedCount} Projects Allocated to You");
                });
            }
        } catch (\Throwable $e) {
            Log::error('Failed sending bulk allocation notification email: ' . $e->getMessage());
        }

        return redirect()
            ->route('projects.index')
            ->with('success', "{$allocatedCount} projects have been successfully allocated to {$assignedUser->name}.");
    }

    public function show(Request $request, ProductionInitiation $productionInitiation): View
    {
        $user = auth()->user();

        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);
        $productionInitiation->load(['projectUpdates.createdBy:id,name', 'leadProduct', 'lead', 'department']);

        $projectUpdatesQuery = $productionInitiation->projectUpdates()
            ->with('createdBy:id,name');
        $projectUpdateCounts = $productionInitiation->projectUpdates()
            ->selectRaw('type, COUNT(*) as aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type');

        $selectedUpdateType = (string) $request->query('update_type', '');
        $selectedUpdateDate = (string) $request->query('update_date', '');

        if (in_array($selectedUpdateType, ['production_update', 'welcome_call_update', 'meeting_update', 'weekly_update', 'timesheet'], true)) {
            $projectUpdatesQuery->where('type', $selectedUpdateType);
        } else {
            $selectedUpdateType = '';
        }

        if ($selectedUpdateDate !== '') {
            try {
                $projectUpdatesQuery->whereDate('created_at', Carbon::parse($selectedUpdateDate)->toDateString());
            } catch (\Throwable) {
                $selectedUpdateDate = '';
            }
        }

        $allocatedTlUsers = $this->allocatedTlUsers($productionInitiation);
        $teamMembers = $this->availableTeamMembers($user);
        $allocatedEmployees = $this->allocatedEmployees(
            $productionInitiation,
            $this->shouldLimitToAssignedProjects($user) ? $user : null
        );
        $tlAllocationSummaries = $this->tlAllocationSummaries($productionInitiation);
        $projectDeliveryDate = $this->projectDeliveryDate($productionInitiation);

        // Auto-default prospect expected amount & expected date if empty (e.g. first time viewing)
        $defaultExpectedVal = $productionInitiation->expected_value
            ?? $productionInitiation->leadProduct?->expected_value
            ?? ($productionInitiation->leadProduct?->total_price ?? $productionInitiation->lead_budget_amount ?? null);

        $formExpiryDate = $productionInitiation->getFormExpiryDate();

        $defaultExpectedDate = $productionInitiation->expected_date
            ?? $productionInitiation->leadProduct?->closure_date
            ?? ($formExpiryDate ? $formExpiryDate->toDateString() : null)
            ?? ($projectDeliveryDate ? $projectDeliveryDate->toDateString() : null);

        $needsProspectSave = false;
        if (($productionInitiation->expected_value === null || (float)$productionInitiation->expected_value <= 0) && (float)$defaultExpectedVal > 0) {
            $productionInitiation->expected_value = (float) $defaultExpectedVal;
            $needsProspectSave = true;
        }
        if (empty($productionInitiation->expected_date) && !empty($defaultExpectedDate)) {
            $productionInitiation->expected_date = $defaultExpectedDate;
            $needsProspectSave = true;
        }
        if ($needsProspectSave) {
            $productionInitiation->save();
            if ($productionInitiation->leadProduct) {
                $lpSync = [];
                if ($productionInitiation->expected_value !== null) {
                    $lpSync['expected_value'] = $productionInitiation->expected_value;
                }
                if ($productionInitiation->expected_date) {
                    $lpSync['closure_date'] = $productionInitiation->expected_date;
                }
                if (!empty($lpSync)) {
                    $productionInitiation->leadProduct->update($lpSync);
                }
            }
        }

        $productionInitiation = $this->decorateProjectForUser($productionInitiation, $user);

        $testingTlUsers = User::with(['roles.department', 'branch'])
            ->where('is_active', true)
            ->get()
            ->filter(function ($u) {
                $deptNames = strtolower($u->roles->map(fn($r) => $r->department?->name)->filter()->implode(' '));
                $roleNames = strtolower($u->roles->implode('display_name', ' ') . ' ' . $u->roles->implode('name', ' '));

                return str_contains($deptNames, 'testing') || str_contains($roleNames, 'testing');
            })
            ->values();

        if ($testingTlUsers->isEmpty()) {
            $testingTlUsers = User::with(['roles.department', 'branch'])
                ->where('is_active', true)
                ->get()
                ->filter(fn($u) => $u->hasTlLikeRole() || $u->isSuperAdmin() || $u->isCompanyAdmin())
                ->values();
        }

        $testingDetails = $productionInitiation->testingDetails()
            ->with(['movedBy', 'testingTl'])
            ->latest()
            ->get();

        $bugs = $productionInitiation->bugs()
            ->with('createdBy')
            ->latest()
            ->get();

        $customerCampaigns = collect();
        if ($productionInitiation->lead_id) {
            $customerCampaigns = \App\Models\CustomerCampaign::query()
                ->with(['creator', 'extendedFrom', 'extensions'])
                ->where('lead_id', $productionInitiation->lead_id)
                ->latest()
                ->get();
        }

        $canAddBug = $user && (
            $user->belongsToTestingDepartment() ||
            $user->hasTestingLikeRole() ||
            $user->isSuperAdmin() ||
            $user->isCompanyAdmin()
        );

        $projectTasks = \App\Models\ProductionTask::query()
            ->where('production_initiation_id', $productionInitiation->id)
            ->with(['assignedUser:id,name,email', 'creator:id,name'])
            ->latest('task_date')
            ->latest('id')
            ->get();

        $projectDocuments = $productionInitiation->documents()
            ->with('uploadedBy:id,name')
            ->latest()
            ->get();

        $kanbanStatuses = \App\Models\ProductionTaskStatus::forProject(
            $user->company_id ?? $productionInitiation->company_id,
            $productionInitiation->id
        );

        $nowIst = Carbon::now('Asia/Kolkata');
        $cutoffToday = $nowIst->copy()->setTime(11, 0, 0);
        $isTaskCreationAllowed = $nowIst->lessThan($cutoffToday);
        $secondsRemaining = $isTaskCreationAllowed ? max(0, $nowIst->diffInSeconds($cutoffToday, false)) : 0;
        $minutesRemaining = $isTaskCreationAllowed ? (int) ceil($secondsRemaining / 60) : 0;
        $taskCutoffInfo = [
            'is_allowed' => $isTaskCreationAllowed,
            'cutoff_time' => '11:00 AM',
            'current_time' => $nowIst->format('h:i A'),
            'seconds_remaining' => $secondsRemaining,
            'minutes_remaining' => $minutesRemaining,
        ];

        $supportTaskMembers = ($user && ($user->hasAdminLikeRole() || $user->isDevelopmentProjectCoordinator()))
            ? User::query()
                ->where('is_active', true)
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->orderBy('name')
                ->get(['id', 'name'])
            : ($user
                ? $teamMembers->concat([$user])->unique('id')->sortBy('name')->values()
                : $teamMembers);

        return view('pages.projects.show', [
            'projectItem' => $productionInitiation,
            'projectTasks' => $projectTasks,
            'kanbanStatuses' => $kanbanStatuses,
            'isTaskCreationAllowed' => $isTaskCreationAllowed,
            'taskCutoffInfo' => $taskCutoffInfo,
            'supportTaskMembers' => $supportTaskMembers,
            'projectDeliveryDate' => $projectDeliveryDate,
            'canAllocate' => $this->canAllocateTl($productionInitiation, $user),
            'tlUsers' => $this->availableTlUsers(),
            'allocatedTlUsers' => $allocatedTlUsers,
            'tlAllocationSummaries' => $tlAllocationSummaries,
            'isTlScopedView' => $this->shouldLimitToAssignedProjects($user),
            'isAssignedTl' => $this->isAssignedTlForProject($productionInitiation, $user),
            'canManageProjectSchedule' => $this->canManageProjectSchedule($productionInitiation, $user),
            'teamMembers' => $teamMembers,
            'canAllocateEmployees' => $this->canAllocateEmployees($productionInitiation, $user),
            'allocatedEmployees' => $allocatedEmployees,
            'projectUpdates' => $projectUpdatesQuery->latest('created_at')->get(),
            'projectUpdateCounts' => $projectUpdateCounts,
            'selectedUpdateType' => $selectedUpdateType,
            'selectedUpdateDate' => $selectedUpdateDate,
            'testingTlUsers' => $testingTlUsers,
            'testingDetails' => $testingDetails,
            'bugs' => $bugs,
            'projectDocuments' => $projectDocuments,
            'canAddBug' => $canAddBug,
            'customerCampaigns' => $customerCampaigns,
            'canSeeProspectTab' => $user && ($user->canAccessProjectProspect() || $this->hasProjectCoordinatorRole($user)),
        ]);
    }

    public function storeDocument(Request $request, ProductionInitiation $productionInitiation): RedirectResponse
    {
        $user = auth()->user();
        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);

        $validated = $request->validate([
            'document_name' => ['required', 'string', 'max:150'],
            'document_file' => ['required', 'file', 'max:10240'],
        ], [
            'document_file.max' => 'Document size must not exceed 10 MB.',
        ]);

        $file = $request->file('document_file');
        $fileSize = (int) ($file->getSize() ?: 0);
        if ($fileSize > 10 * 1024 * 1024) {
            return redirect()
                ->route('projects.show', ['productionInitiation' => $productionInitiation->id, 'tab' => 'documents'])
                ->withErrors(['document_file' => 'Document size must not exceed 10 MB.'])
                ->withInput();
        }

        $folder = public_path('uploads/project-documents/' . $productionInitiation->id);
        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getClientMimeType();
        $safeBase = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'document';
        $ext = $file->getClientOriginalExtension();
        $fileName = time() . '_' . Str::random(8) . '_' . substr($safeBase, 0, 40) . ($ext ? '.' . $ext : '');
        $file->move($folder, $fileName);

        \App\Models\ProjectDocument::create([
            'company_id' => $productionInitiation->company_id ?? $user?->company_id,
            'production_initiation_id' => $productionInitiation->id,
            'document_name' => trim($validated['document_name']),
            'file_path' => 'uploads/project-documents/' . $productionInitiation->id . '/' . $fileName,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'uploaded_by' => $user?->id,
        ]);

        return redirect()
            ->route('projects.show', ['productionInitiation' => $productionInitiation->id, 'tab' => 'documents'])
            ->with('success', 'Project document uploaded successfully.');
    }

    public function destroyDocument(ProductionInitiation $productionInitiation, \App\Models\ProjectDocument $document): RedirectResponse
    {
        $user = auth()->user();
        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);

        if ((int) $document->production_initiation_id !== (int) $productionInitiation->id) {
            abort(404);
        }

        $canDelete = $user && ($user->hasAdminLikeRole() || (int) $document->uploaded_by === (int) $user->id);
        if (! $canDelete) {
            abort(403, 'Unauthorized to delete this document.');
        }

        $fullPath = public_path(ltrim((string) $document->file_path, '/'));
        if ($document->file_path && is_file($fullPath)) {
            @unlink($fullPath);
        }

        $document->delete();

        return redirect()
            ->route('projects.show', ['productionInitiation' => $productionInitiation->id, 'tab' => 'documents'])
            ->with('success', 'Project document removed.');
    }

    public function storeBug(Request $request, ProductionInitiation $productionInitiation): RedirectResponse
    {
        $user = auth()->user();
        $canAddBug = $user && (
            $user->belongsToTestingDepartment() ||
            $user->hasTestingLikeRole() ||
            $user->isSuperAdmin() ||
            $user->isCompanyAdmin()
        );

        if (! $canAddBug) {
            return redirect()
                ->back()
                ->with('error', 'Only Testing Department can report bugs.');
        }

        $validated = $request->validate([
            'description'    => ['required', 'string', 'max:5000'],
            'priority'       => ['required', \Illuminate\Validation\Rule::in(['High', 'Medium', 'Low'])],
            'attachment'     => ['nullable', 'file', 'max:20480'],
            'attachments'    => ['nullable', 'array'],
            'attachments.*'  => ['file', 'max:20480'],
        ]);

        // Prevent duplicate bug submissions within 15 seconds
        $existingBug = \App\Models\ProjectBug::where('production_initiation_id', $productionInitiation->id)
            ->where('created_by_user_id', auth()->id())
            ->where('description', $validated['description'])
            ->where('created_at', '>=', now()->subSeconds(15))
            ->first();

        if ($existingBug) {
            return redirect()
                ->back()
                ->with('info', 'Bug report already submitted.');
        }

        $folder = public_path('uploads/project-bugs');
        if (! file_exists($folder)) {
            mkdir($folder, 0777, true);
        }

        $storedAttachments = [];
        $firstAttachmentPath = null;
        $firstAttachmentName = null;

        // 1. Process multiple attachments if provided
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

        // 2. Process single attachment for backwards compatibility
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

        $productionInitiation->bugs()->create([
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

        return redirect()
            ->back()
            ->with('success', 'Bug reported successfully to project testing.');
    }

    public function testingDetails(Request $request, ProductionInitiation $productionInitiation): View
    {
        $summaryData = $this->buildTestingSummaryData($productionInitiation);

        return view('pages.projects.testing-details', [
            'projectItem' => $productionInitiation,
            'handover' => $summaryData['latestHandover'],
            'bugs' => $summaryData['rawBugs'],
            'summaryData' => $summaryData,
        ]);
    }

    public function testingSummaryReport(Request $request, ProductionInitiation $productionInitiation): View
    {
        $summaryData = $this->buildTestingSummaryData($productionInitiation);

        return view('pages.projects.testing-summary-report', $summaryData);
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
        $devUsers = $devUsers->unique('id')->values();

        // Allocated Team Leads
        $tlUsers = collect();
        if (! empty($project->project_allocated_tl_user_ids)) {
            $allocatedTls = User::whereIn('id', (array) $project->project_allocated_tl_user_ids)
                ->where('is_active', true)
                ->get();
            $tlUsers = $tlUsers->merge($allocatedTls);
        }
        $tlUsers = $tlUsers->unique('id')->values();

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
                $base64 = null;
                $localPath = public_path($path);
                if ($isImg && file_exists($localPath) && is_file($localPath)) {
                    $mime = mime_content_type($localPath) ?: 'image/jpeg';
                    $data = file_get_contents($localPath);
                    if ($data !== false && strlen($data) < 4 * 1024 * 1024) {
                        $base64 = 'data:' . $mime . ';base64,' . base64_encode($data);
                    }
                }
                return [
                    'name' => $name,
                    'url' => $att['url'] ?? asset($path),
                    'path' => $path,
                    'is_image' => $isImg,
                    'base64' => $base64,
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
            'project' => $project,
            'projectItem' => $project,
            'projectName' => $projectName,
            'clientName' => $clientName,
            'clientPhone' => $clientPhone,
            'clientEmail' => $clientEmail,
            'devUsers' => $devUsers,
            'tlUsers' => $tlUsers,
            'latestHandover' => $latestHandover,
            'handover' => $latestHandover,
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
            'rawBugs' => $bugs,
            'company' => $company,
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

            // Generate clean single-sentence finding summary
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

        // Build modules tested
        $modulesCovered = [];
        if (! empty($detectedCategories)) {
            foreach ($detectedCategories as $catKey => $val) {
                if (isset($categoriesMap[$catKey])) {
                    $modulesCovered[] = $categoriesMap[$catKey];
                }
            }
        } else {
            // Default baseline modules when 0 bugs or generic test
            $modulesCovered = [
                $categoriesMap['workflow'],
                $categoriesMap['ui'],
                $categoriesMap['form'],
            ];
        }

        // Executive points
        $total = count($bugs);
        $closed = count(array_filter($keyFindings, fn($b) => $b['raw_tester_status'] === 'closed'));
        $highCount = count(array_filter($keyFindings, fn($b) => $b['priority'] === 'High'));

        $bulletinPoints = [];

        // Point 1: Testing scope
        $moduleNames = implode(', ', array_map(fn($m) => $m['title'], array_slice($modulesCovered, 0, 3)));
        if ($total > 0) {
            $bulletinPoints[] = "Comprehensive quality assessment executed across <strong>{$total} test scenarios</strong>, focusing on <strong>{$moduleNames}</strong>.";
        } else {
            $bulletinPoints[] = "Full end-to-end sanity and functional testing executed across core modules including <strong>{$moduleNames}</strong>.";
        }

        // Point 2: Defect breakdown & resolution
        if ($total > 0) {
            $resolutionRate = round(($closed / $total) * 100);
            $bulletinPoints[] = "Logged <strong>{$total} defect(s)</strong> (including <strong>{$highCount} High Priority</strong>). Currently, <strong>{$closed} defect(s) ({$resolutionRate}%)</strong> are officially verified and closed by QA.";
        } else {
            $bulletinPoints[] = "Zero blocking defects or regressions were logged during testing. All evaluated workflows passed verification.";
        }

        // Point 3: Regression & Reopen analysis
        if ($totalReopens > 0) {
            $bulletinPoints[] = "<strong>{$totalReopens} reopen cycle(s)</strong> were conducted by QA to confirm all regression edge cases and developer fixes were thoroughly tested.";
        } else {
            $bulletinPoints[] = "All fixes resolved by the development team verified successfully without requiring reopen cycles.";
        }

        // Point 4: Developer & Tester Audit Remarks
        $bugsWithRemarks = count(array_filter($bugs->toArray() ?? [], function ($b) {
            return ! empty($b['developer_remarks']) || ! empty($b['tester_remarks']) || ! empty($b['status_history']);
        }));
        if ($bugsWithRemarks > 0) {
            $bulletinPoints[] = "📝 <strong>Status Transition Audit:</strong> Mandatory developer resolution remarks and QA verification notes are recorded for <strong>{$bugsWithRemarks} defect item(s)</strong>.";
        }

        // Point 5: QA Status Verdict
        $verdict = match($qaRawStatus) {
            'ready_launch', 'ready_to_launch' => '🚀 <strong>QA Certified Ready for Launch:</strong> All acceptance criteria and critical bug resolutions have been validated. Project is cleared for production release.',
            'completed' => '✅ <strong>QA Testing Completed:</strong> Core functionality and reported issues have been verified. Final deployment signoff is in progress.',
            'retesting' => '🟪 <strong>Active Retesting Phase:</strong> Developer patches are currently undergoing secondary QA verification to confirm resolution.',
            'ongoing' => '🟦 <strong>Ongoing QA Testing:</strong> Quality audit is actively in progress between QA and Development teams.',
            default => '🟧 <strong>Initial Handover & Inspection:</strong> QA team is executing baseline test cases following development handover.',
        };
        $bulletinPoints[] = $verdict;

        return [
            'modulesCovered' => $modulesCovered,
            'keyFindings' => $keyFindings,
            'bulletinPoints' => $bulletinPoints,
        ];
    }

    public function updateTestingStatus(Request $request, ProductionInitiation $productionInitiation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', \Illuminate\Validation\Rule::in(['open', 'moved_to_testing', 'ongoing', 'retesting', 'completed', 'ready_launch', 'ready_to_launch'])],
        ]);

        $status = $validated['status'];
        if ($status === 'ready_to_launch') {
            $status = 'ready_launch';
        }

        $latestHandover = $productionInitiation->testingDetails()->latest()->first();
        if ($latestHandover) {
            $latestHandover->update([
                'status' => $status,
            ]);

            if ($status === 'ready_launch') {
                $this->sendReadyLaunchNotification($productionInitiation, $latestHandover);
            }
        }

        $message = $status === 'ready_launch'
            ? 'QA Status updated to Ready Launch! Notification email sent to Developer, TL, and Project Coordinator.'
            : 'Testing status updated successfully.';

        return redirect()
            ->back()
            ->with('success', $message);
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

    public function updateBugStatus(Request $request, \App\Models\ProjectBug $bug): RedirectResponse
    {
        $user = auth()->user();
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

        $validatedData = $request->validate([
            'remarks' => ['required', 'string', 'min:2', 'max:3000'],
        ], [
            'remarks.required' => 'Remarks is mandatory when updating bug status.',
            'remarks.min' => 'Please enter at least 2 characters for remarks.',
        ]);
        $remarks = trim($validatedData['remarks']);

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
                    return redirect()->back()->with('error', 'Only Development team can update Developer status.');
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
                    return redirect()->back()->with('error', 'Only Testing Department can update Tester status.');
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
            // If neither was changed or provided, record remarks under current role
            $roleType = $isTestingUser ? 'tester' : 'developer';
            $curStatus = $roleType === 'developer' ? ($bug->developer_status ?: 'pending') : ($bug->tester_status ?: 'pending');
            $bug->addStatusHistory($user, $roleType, $curStatus, $curStatus, $remarks);
            $messages[] = 'Remarks recorded';
        }

        $bug->save();
        $msg = 'Bug status updated (' . implode(', ', $messages) . ') with remarks successfully.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'bug' => $bug->fresh(),
            ]);
        }

        $prevUrl = url()->previous();
        if (str_contains($prevUrl, 'projects-details') && ! str_contains($prevUrl, 'tab=')) {
            $prevUrl .= (str_contains($prevUrl, '?') ? '&' : '?') . 'tab=testing';
            return redirect()->to($prevUrl)->with('success', $msg);
        }

        return redirect()
            ->back()
            ->with('success', $msg);
    }

    public function moveToTesting(Request $request, ProductionInitiation $productionInitiation): RedirectResponse
    {
        $validated = $request->validate([
            'credentials'  => ['nullable', 'string', 'max:5000'],
            'notes'        => ['nullable', 'string', 'max:5000'],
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

        // 1. TO Email: Selected Testing TL Mail
        $testingTl = !empty($validated['testing_tl_id']) ? User::find($validated['testing_tl_id']) : null;
        $toEmail = $testingTl?->email ?: 'projects@saitechnosolutions.net';

        // 2. CC Emails:
        // - Default: projects@saitechnosolutions.net
        // - Development Department TL Mails (from mappedManagers & allocatedTlUsers)
        $filterDevUsers = function ($collection) {
            return $collection->filter(function ($u) {
                if (!is_object($u)) return false;
                $roles = method_exists($u, 'resolvedRoles') ? $u->resolvedRoles(true) : ($u->roles ?? collect());
                $deptNames = strtolower($roles->map(fn($r) => $r->department?->name)->filter()->implode(' '));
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

        $userDevTlEmails = $filterDevUsers($userDevTlUsers);
        $allocatedDevTlEmails = $filterDevUsers($allocatedDevTlUsers);

        $ccEmails = array_values(array_unique(array_filter(array_merge(
            ['projects@saitechnosolutions.net'],
            $userDevTlEmails,
            $allocatedDevTlEmails
        ))));

        // Exclude TO email from CC list if present
        $ccEmails = array_values(array_diff($ccEmails, [$toEmail]));

        try {
            Mail::to($toEmail)
                ->cc($ccEmails)
                ->send(new \App\Mail\ProjectTestingNotificationMail($productionInitiation, $testingDetail));
        } catch (\Throwable $e) {
            Log::error('Failed sending Project Testing notification mail: ' . $e->getMessage());
        }

        return redirect()
            ->route('projects.show', ['productionInitiation' => $productionInitiation, 'tab' => 'testing'])
            ->with('success', 'Project details updated and moved to Testing. Notification email sent to Testing TL.');
    }

    public function allocate(Request $request, ProductionInitiation $productionInitiation): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($this->canAllocateTl($productionInitiation, $user), 403);

        $validated = $request->validate([
            'tl_user_ids' => ['required', 'array', 'min:1'],
            'tl_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $selectedTlIds = $this->availableTlUsers()
            ->pluck('id')
            ->intersect(collect($validated['tl_user_ids'])->map(fn ($id) => (int) $id))
            ->values()
            ->all();

        abort_if($selectedTlIds === [], 422, 'Please select at least one TL user.');

        $existingTlAllocations = $this->tlEmployeeAllocations($productionInitiation);
        $tlAllocations = collect($selectedTlIds)
            ->mapWithKeys(function (int $tlUserId) use ($existingTlAllocations) {
                $existingAllocation = $existingTlAllocations->get((string) $tlUserId, []);

                return [
                    (string) $tlUserId => $this->normalizeTlEmployeeAllocation([
                        'tl_user_id' => $tlUserId,
                        'status' => $existingAllocation['status'] ?? 'allocation_pending',
                        'allocated_at' => $existingAllocation['allocated_at'] ?? null,
                        'allocated_by' => $existingAllocation['allocated_by'] ?? null,
                        'employee_user_ids' => $existingAllocation['employee_user_ids'] ?? [],
                    ]),
                ];
            })
            ->all();

        $productionInitiation->update([
            'project_allocation_status' => 'allocated',
            'project_allocated_at' => Carbon::now(),
            'project_allocated_by' => $user->id,
            'project_allocated_tl_user_ids' => $selectedTlIds,
            'tl_employee_allocations' => $tlAllocations,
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

        return redirect()
            ->route('projects.show', $productionInitiation)
            ->with('success', 'Project moved to TL allocation successfully. Notification email sent to allocated Team Lead(s).');
    }

    public function allocateEmployees(Request $request, ProductionInitiation $productionInitiation): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($this->canAllocateEmployees($productionInitiation, $user), 403);

        $validated = $request->validate([
            'employee_user_ids' => ['required', 'array', 'min:1'],
            'employee_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $selectedEmployeeIds = $this->availableTeamMembers($user)
            ->pluck('id')
            ->intersect(collect($validated['employee_user_ids'])->map(fn ($id) => (int) $id))
            ->values()
            ->all();

        abort_if($selectedEmployeeIds === [], 422, 'Please select at least one employee.');

        $tlAllocations = $this->tlEmployeeAllocations($productionInitiation);
        $tlAllocations->put((string) $user->id, $this->normalizeTlEmployeeAllocation([
            'tl_user_id' => $user->id,
            'status' => 'allocated',
            'allocated_at' => Carbon::now()->toDateTimeString(),
            'allocated_by' => $user->id,
            'employee_user_ids' => $selectedEmployeeIds,
        ]));
        $allocationSummary = $this->summarizeTlEmployeeAllocations($tlAllocations->all());

        $productionInitiation->update([
            'tl_employee_allocations' => $tlAllocations->all(),
            ...$allocationSummary,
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

        return redirect()
            ->route('projects.show', $productionInitiation)
            ->with('success', 'Employees allocated to this project successfully. Notification email sent to assigned team members.');
    }

    public function updateSchedule(Request $request, ProductionInitiation $productionInitiation): RedirectResponse
    {
        $user = auth()->user();

        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);
        abort_unless($this->canManageProjectSchedule($productionInitiation, $user), 403);

        $validated = $request->validate([
            'project_delivery_date' => ['nullable', 'date'],
            'project_execution_status' => ['required', 'in:ontrack,hold,delivered,lost'],
        ]);

        $oldDeliveryDate = $productionInitiation->project_delivery_date;
        $oldStatus = $productionInitiation->project_execution_status;

        $newDeliveryDate = $validated['project_delivery_date'] ?: null;
        $newStatus = $validated['project_execution_status'];

        $changes = [];

        $oldDateStr = $oldDeliveryDate ? \Illuminate\Support\Carbon::parse($oldDeliveryDate)->toDateString() : 'None';
        $newDateStr = $newDeliveryDate ? \Illuminate\Support\Carbon::parse($newDeliveryDate)->toDateString() : 'None';

        if ($oldDateStr !== $newDateStr) {
            $changes[] = "Delivery Date updated from <strong>{$oldDateStr}</strong> to <strong>{$newDateStr}</strong>";
        }

        if ($oldStatus !== $newStatus) {
            $oldStatusLabel = ucfirst($oldStatus ?: 'None');
            $newStatusLabel = ucfirst($newStatus);
            $changes[] = "Project Status updated from <strong>{$oldStatusLabel}</strong> to <strong>{$newStatusLabel}</strong>";
        }

        $productionInitiation->update([
            'project_delivery_date' => $newDeliveryDate,
            'project_execution_status' => $newStatus,
        ]);

        if (count($changes) > 0) {
            $content = implode('<br>', $changes);
            
            $productionInitiation->projectUpdates()->create([
                'type' => 'schedule_history',
                'content' => $content,
                'created_by' => $user->id,
            ]);
        }

        return redirect()
            ->route('projects.show', ['productionInitiation' => $productionInitiation, 'tab' => 'timeline'])
            ->with('success', 'Project delivery date and status updated successfully.');
    }

    public function updateContentCalendarSheet(Request $request, ProductionInitiation $productionInitiation): RedirectResponse
    {
        $user = auth()->user();

        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);

        if ($productionInitiation->content_calendar_approved) {
            return redirect()
                ->route('projects.show', ['productionInitiation' => $productionInitiation, 'tab' => 'content_calendar'])
                ->with('error', 'Content Calendar is already approved. You cannot change the Google Sheet URL.');
        }

        $validated = $request->validate([
            'content_calendar_sheet_url' => ['nullable', 'url', 'max:2000'],
        ]);

        $productionInitiation->update([
            'content_calendar_sheet_url' => $validated['content_calendar_sheet_url'] ?: null,
        ]);

        return redirect()
            ->route('projects.show', ['productionInitiation' => $productionInitiation, 'tab' => 'content_calendar'])
            ->with('success', 'Content Calendar Google Sheet URL updated successfully.');
    }

    public function approveContentCalendar(Request $request, ProductionInitiation $productionInitiation): RedirectResponse
    {
        $user = auth()->user();

        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);

        if (!$user->belongsToDesigningDepartment()) {
            return redirect()
                ->route('projects.show', ['productionInitiation' => $productionInitiation, 'tab' => 'content_calendar'])
                ->with('error', 'Only members of the Designing department can approve the Content Calendar.');
        }

        if ($productionInitiation->content_calendar_approved) {
            return redirect()
                ->route('projects.show', ['productionInitiation' => $productionInitiation, 'tab' => 'content_calendar'])
                ->with('error', 'Content Calendar is already approved.');
        }

        $validated = $request->validate([
            'remarks' => ['required', 'string', 'min:3', 'max:5000'],
        ]);

        $productionInitiation->update([
            'content_calendar_approved' => true,
            'content_calendar_remarks' => $validated['remarks'],
        ]);

        return redirect()
            ->route('projects.show', ['productionInitiation' => $productionInitiation, 'tab' => 'content_calendar'])
            ->with('success', 'Content Calendar approved successfully with remarks.');
    }

    /**
     * Server-side proxy: fetch the Google Sheet CSV for the Content Calendar.
     * Bypasses CORS entirely — browser calls our own Laravel endpoint.
     */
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
            $response = Http::timeout(20)
                ->withHeaders(['Accept' => 'text/csv,text/plain,*/*'])
                ->get($csvUrl);

            if (! $response->successful()) {
                return response()->json([
                    'error' => 'Google Sheet fetch failed (HTTP ' . $response->status() . '). Make sure the sheet is publicly accessible.',
                ], 502);
            }

            return response()->json(['csv' => $response->body()]);

        } catch (\Throwable $e) {
            return response()->json(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    public function updateProspect(Request $request, ProductionInitiation $productionInitiation)
    {
        $user = auth()->user();
        $canManageProspect = $user && (
            $user->canAccessProjectProspect() ||
            $this->hasProjectCoordinatorRole($user)
        );

        if (! $canManageProspect) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Only CST team, CBO, and Project Coordinator can update prospect details.'
                ], 403);
            }

            return redirect()->back()->with('error', 'Unauthorized. Only CST team, CBO, and Project Coordinator can update prospect details.');
        }

        $validated = $request->validate([
            'expected_date'  => ['nullable', 'date'],
            'expected_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        $expectedDate = !empty($validated['expected_date']) ? Carbon::parse($validated['expected_date'])->toDateString() : null;
        $expectedValue = isset($validated['expected_value']) && $validated['expected_value'] !== '' && $validated['expected_value'] !== null ? (float) $validated['expected_value'] : null;

        $updateData = [
            'expected_date'  => $expectedDate,
            'expected_value' => $expectedValue,
        ];
        if ($expectedDate) {
            $updateData['project_delivery_date'] = $expectedDate;
        }

        $productionInitiation->update($updateData);

        if ($productionInitiation->leadProduct) {
            $productionInitiation->leadProduct->update([
                'closure_date'   => $expectedDate,
                'expected_value' => $expectedValue,
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Prospect details updated successfully.',
                'expected_date' => $expectedDate,
                'expected_date_formatted' => $expectedDate ? Carbon::parse($expectedDate)->format('d M Y') : 'Not set',
                'expected_value' => $expectedValue,
                'expected_value_formatted' => $expectedValue !== null ? '₹' . number_format($expectedValue, 2) : 'Not set',
            ]);
        }

        return redirect()
            ->route('projects.show', ['productionInitiation' => $productionInitiation, 'tab' => 'prospect'])
            ->with('success', 'Prospect details updated successfully.');
    }

    /**
     * Convert any Google Sheets URL to its CSV export equivalent.
     *
     * Handles:
     *   1. Already pub?output=csv or export?format=csv → use as-is
     *   2. /d/e/PUB_ID/pubhtml (Published to web)     → /d/e/PUB_ID/pub?output=csv
     *   3. /d/SHEET_ID/edit (Regular share link)      → /d/SHEET_ID/export?format=csv
     */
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
            $gid     = '0';
            if (preg_match('/[?&]gid=([0-9]+)/', $raw, $gm)) {
                $gid = $gm[1];
            }
            return 'https://docs.google.com/spreadsheets/d/' . $sheetId . '/export?format=csv&gid=' . $gid;
        }

        return null;
    }

    public function storeUpdate(Request $request, ProductionInitiation $productionInitiation): RedirectResponse
    {
        $user = auth()->user();

        $this->ensureProjectIsVisibleToUser($productionInitiation, $user);


        $validated = $request->validate([
            'type' => ['required', 'in:production_update,welcome_call_update,meeting_update,weekly_update'],
            'content' => ['required', 'string'],
        ]);

        $productionInitiation->projectUpdates()->create([
            'type' => $validated['type'],
            'content' => $validated['content'],
            'created_by' => $user->id,
        ]);

        return redirect()
            ->route('projects.show', ['productionInitiation' => $productionInitiation, 'tab' => 'updates'])
            ->with('success', 'Project update added successfully.');
    }

    public function storeQuickUpdate(Request $request): RedirectResponse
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
            ->first(function (ProductionInitiation $project) {
                return $this->isDevelopmentProject($project);
            });

        abort_unless($productionInitiation, 404);

        $productionInitiation->projectUpdates()->create([
            'type' => $validated['type'],
            'content' => $validated['content'],
            'created_by' => $user->id,
        ]);

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project update added successfully.');
    }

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
            $query
                ->where('project_allocation_status', 'allocated')
                ->whereJsonContains('project_allocated_tl_user_ids', $user->id);
        } elseif ($this->shouldLimitToEmployeeProjects($user)) {
            $query
                ->where('project_allocation_status', 'allocated')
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
                ->select(['id', 'lead_id', 'department_id', 'company_name', 'client_name', 'product_name', 'project_delivery_date', 'total_working_days', 'production_approval_reviewed_at', 'project_allocated_at', 'created_at'])
                ->with([
                    'lead:id,company_name,contact_name',
                    'department:id,name',
                ])
                ->whereIn('production_approval_status', ['approval', 'approved'])
                ->latest('production_approval_reviewed_at');
        }

        $visibility = app(\App\Services\DataVisibilityService::class);
        $mappedIds = $visibility->descendantUserIds($user);
        $directManagedIds = $user->managedUsers()->pluck('users.id');
        $allAccessibleIds = $mappedIds->merge($directManagedIds)->push($user->id)->unique()->filter()->map(fn($id) => (int)$id)->values()->all();

        return ProductionInitiation::query()
            ->select(['id', 'lead_id', 'department_id', 'company_name', 'client_name', 'product_name', 'project_delivery_date', 'total_working_days', 'production_approval_reviewed_at', 'project_allocated_at', 'created_at'])
            ->with([
                'lead:id,company_name,contact_name',
                'department:id,name',
            ])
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

        if (! $baseDate) {
            return null;
        }

        return Carbon::parse($baseDate)->addDays((int) $project->total_working_days);
    }

    private function dashboardProjectDate(ProductionInitiation $project, User $user): ?Carbon
    {
        if ($this->shouldLimitToEmployeeProjects($user)) {
            return $project->employee_allocated_at
                ? Carbon::parse($project->employee_allocated_at)
                : null;
        }

        if ($this->shouldLimitToAssignedProjects($user)) {
            return $project->current_team_allocated_at
                ? Carbon::parse($project->current_team_allocated_at)
                : null;
        }

        return $project->project_allocated_at
            ? Carbon::parse($project->project_allocated_at)
            : ($project->production_approval_reviewed_at
                ? Carbon::parse($project->production_approval_reviewed_at)
                : null);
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

    private function filterEmployeeProjects(Collection $projects, array $filters): Collection
    {
        $deliveryFrom = $this->parseFilterDate($filters['delivery_from'] ?? '');
        $deliveryTo = $this->parseFilterDate($filters['delivery_to'] ?? '');

        return $projects
            ->filter(function (ProductionInitiation $project) use ($filters, $deliveryFrom, $deliveryTo) {
                $search = Str::lower($filters['search'] ?? '');

                if ($search !== '') {
                    $haystack = Str::lower(implode(' ', [
                        $project->product_name,
                        $project->client_name,
                        $project->company_name,
                        $project->lead?->contact_name,
                        $project->lead?->company_name,
                        $project->lead?->mobile_number,
                    ]));

                    if (! Str::contains($haystack, $search)) {
                        return false;
                    }
                }

                if (($filters['product_id'] ?? '') !== '' && (string) $project->product_id !== (string) $filters['product_id']) {
                    return false;
                }

                if (($filters['department_id'] ?? '') !== '' && (string) $project->department_id !== (string) $filters['department_id']) {
                    return false;
                }

                if (($filters['project_category'] ?? '') !== '' && $project->product?->category?->name !== $filters['project_category']) {
                    return false;
                }

                $deliveryDate = $project->project_delivery_date;

                if ($deliveryFrom) {
                    if (! $deliveryDate || $deliveryDate->lt($deliveryFrom)) {
                        return false;
                    }
                }

                if ($deliveryTo) {
                    if (! $deliveryDate || $deliveryDate->gt($deliveryTo)) {
                        return false;
                    }
                }

                return true;
            })
            ->values();
    }

    private function parseFilterDate(string $value): ?Carbon
    {
        if (trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function dashboardTeamMembers(User $user, Collection $projects): Collection
    {
        if (! $this->shouldAllowDashboardUserFilter($user)) {
            return collect();
        }

        $employeeIds = $projects
            ->flatMap(fn (ProductionInitiation $project) => Arr::wrap($project->project_allocated_employee_user_ids))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $this->usersFromIds($employeeIds);
    }

    private function getEmployeeTimesheetTasksData(User $viewer, string $deptType, array $filters = []): array
    {
        $isAdminLike = $viewer->hasAdminLikeRole();
        $isTl = ! $isAdminLike && $this->isUserTl($viewer);
        $isEmployeeOnly = ! $isAdminLike && ! $isTl;

        // 1. Resolve Department IDs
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

        // 2. Resolve Employees in Scope
        if ($isEmployeeOnly) {
            $scopedEmployees = collect([$viewer]);
        } else {
            $empQuery = User::query()
                ->with(['roles.department'])
                ->where('is_active', true)
                ->when($viewer->company_id, fn ($q) => $q->where('company_id', $viewer->company_id));

            // Department filter for employees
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

            // If TL, make sure TL themselves and their allocated project members are in scope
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
                    $additionalMembersQuery = User::whereIn('id', $tlProjectMemberIds)
                        ->where('is_active', true)
                        ->where('company_id', $viewer->company_id);

                    if (in_array($deptType, ['dm', 'digital_marketing'], true)) {
                        $additionalMembersQuery->where(function ($q) use ($deptIds) {
                            $q->whereHas('roles.department', fn ($dq) => $dq->whereIn('id', $deptIds))
                              ->orWhereHas('roles', function ($rq) {
                                  $rq->whereRaw('LOWER(name) LIKE ?', ['%digital%'])
                                     ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                                     ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
                              })
                              ->orWhereHas('employeeOnboarding.department', fn ($dq) => $dq->whereIn('id', $deptIds))
                              ->orWhereHas('internJoiningForm.department', fn ($dq) => $dq->whereIn('id', $deptIds));
                        });
                    }

                    $additionalMembers = $additionalMembersQuery->get();
                    $scopedEmployees = $scopedEmployees->concat($additionalMembers);
                }

                if (! $scopedEmployees->contains('id', $viewer->id)) {
                    $scopedEmployees->push($viewer);
                }
            }

            // Exclude admins (other than viewer) and design department members (when in DM dashboard) from team employee listing
            $scopedEmployees = $scopedEmployees->reject(function ($e) use ($viewer, $deptType) {
                if ((int)$e->id === (int)$viewer->id) {
                    return false;
                }
                if ($e->hasAdminLikeRole() || $e->isCompanyAdmin() || $e->hasRole('super_admin')) {
                    return true;
                }
                if (in_array($deptType, ['dm', 'digital_marketing'], true) && $e->belongsToDesigningDepartment()) {
                    return true;
                }
                return false;
            });

            $scopedEmployees = $scopedEmployees->unique('id')->sortBy('name')->values();
        }

        // Apply specific employee filter if selected
        $filterEmployeeId = (int) ($filters['employee_id'] ?? ($filters['team_member_id'] ?? 0));
        if ($filterEmployeeId > 0 && ($isAdminLike || $isTl)) {
            $scopedEmployees = $scopedEmployees->filter(fn ($e) => (int) $e->id === $filterEmployeeId)->values();
        }

        $employeeIds = $scopedEmployees->pluck('id')->all();

        // 3. Date bounds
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

        // 4. Fetch Tasks in date range for these employees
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

        // 5. Fetch Timesheets in date range for these employees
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

        // 6. Build Employee Records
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

            // Distinct projects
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
                        'attachments' => $t->attachment_list,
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
            'employees' => $employeeRecords,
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
        $nmStart = Carbon::today()->addMonth()->startOfMonth()->toDateString();
        $nmEnd = Carbon::today()->addMonth()->endOfMonth()->toDateString();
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

        // Role scoping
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

        // Search Filter (Lead, Company, Campaign Name, Platform)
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

        // Employee Filter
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

        // 1. Current Month Renewal Campaigns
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
                'lead_url' => $c->lead_id ? route('projects.campaigns.show', $c->lead_id) : null,
            ];
        })->sortBy(function ($item) {
            return ($item['is_renewed'] ? 1 : 0) . '_' . ($item['raw_end_date'] ?: '9999-99-99');
        })->values();

        // 2. Next Month Renewal Campaigns
        $nextMonthRenewalItems = $allCampaigns->filter(function (CustomerCampaign $c) use ($nmStart, $nmEnd) {
            $endDate = $c->end_date ? $c->end_date->toDateString() : null;
            $createdAtDate = $c->created_at ? Carbon::parse($c->created_at)->toDateString() : null;

            $endsInNm = ($endDate && $endDate >= $nmStart && $endDate <= $nmEnd);
            $extendedInNm = (!empty($c->extended_from_id) && $createdAtDate && $createdAtDate >= $nmStart && $createdAtDate <= $nmEnd);

            return $endsInNm || $extendedInNm;
        })->map(function (CustomerCampaign $c) use ($nmStart, $nmEnd, $today, $extendedParentIds) {
            $endDate = $c->end_date ? $c->end_date->toDateString() : null;
            $createdAtDate = $c->created_at ? Carbon::parse($c->created_at)->toDateString() : null;

            $isRenewed = in_array($c->id, $extendedParentIds, true)
                || (!empty($c->extended_from_id) && $createdAtDate && $createdAtDate >= $nmStart && $createdAtDate <= $nmEnd);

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
                'lead_url' => $c->lead_id ? route('projects.campaigns.show', $c->lead_id) : null,
            ];
        })->sortBy(function ($item) {
            return ($item['is_renewed'] ? 1 : 0) . '_' . ($item['raw_end_date'] ?: '9999-99-99');
        })->values();

        // 3. Current Expired Campaigns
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
                'lead_url' => $c->lead_id ? route('projects.campaigns.show', $c->lead_id) : null,
            ];
        })->sortByDesc('raw_end_date')->values();

        // Paginate Current Month Renewal Campaigns
        $renewalPage = max(1, (int) $request->query('renewal_page', 1));
        $renewalPerPage = 10;
        $paginatedRenewals = new LengthAwarePaginator(
            $renewalItems->slice(($renewalPage - 1) * $renewalPerPage, $renewalPerPage)->values(),
            $renewalItems->count(),
            $renewalPerPage,
            $renewalPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'renewal_page',
            ]
        );

        // Paginate Next Month Renewal Campaigns
        $nextMonthRenewalPage = max(1, (int) $request->query('next_month_renewal_page', 1));
        $nextMonthRenewalPerPage = 10;
        $paginatedNextMonthRenewals = new LengthAwarePaginator(
            $nextMonthRenewalItems->slice(($nextMonthRenewalPage - 1) * $nextMonthRenewalPerPage, $nextMonthRenewalPerPage)->values(),
            $nextMonthRenewalItems->count(),
            $nextMonthRenewalPerPage,
            $nextMonthRenewalPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'next_month_renewal_page',
            ]
        );

        // Paginate Current Expired Campaigns
        $expiredPage = max(1, (int) $request->query('expired_page', 1));
        $expiredPerPage = 10;
        $paginatedExpired = new LengthAwarePaginator(
            $expiredItems->slice(($expiredPage - 1) * $expiredPerPage, $expiredPerPage)->values(),
            $expiredItems->count(),
            $expiredPerPage,
            $expiredPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'expired_page',
            ]
        );

        return [
            'renewalCampaigns' => $paginatedRenewals,
            'nextMonthRenewalCampaigns' => $paginatedNextMonthRenewals,
            'expiredCampaigns' => $paginatedExpired,
            'summary' => [
                'total_renewals' => $renewalItems->count(),
                'due_renewals' => $renewalItems->where('is_renewed', false)->count(),
                'completed_renewals' => $renewalItems->where('is_renewed', true)->count(),
                'next_month_renewals' => $nextMonthRenewalItems->count(),
                'next_month_due_renewals' => $nextMonthRenewalItems->where('is_renewed', false)->count(),
                'total_expired' => $expiredItems->count(),
                'unrenewed_expired' => $expiredItems->where('is_renewed', false)->count(),
            ],
            'current_month_label' => Carbon::today()->format('F Y'),
            'next_month_label' => Carbon::today()->addMonth()->format('F Y'),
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
            ->whereNotIn('project_execution_status', ['cancelled']);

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

        if (!empty($dashboardFilters['from_date'])) {
            $fromDate = $dashboardFilters['from_date'];
            $query->where(function ($dq) use ($fromDate) {
                $dq->whereDate('created_at', '>=', $fromDate)
                   ->orWhereDate('project_delivery_date', '>=', $fromDate);
            });
        }

        if (!empty($dashboardFilters['to_date'])) {
            $toDate = $dashboardFilters['to_date'];
            $query->where(function ($dq) use ($toDate) {
                $dq->whereDate('created_at', '<=', $toDate)
                   ->orWhereDate('project_delivery_date', '<=', $toDate);
            });
        }

        if (!empty($dashboardFilters['lead_id'])) {
            $query->where('lead_id', $dashboardFilters['lead_id']);
        }

        if (!empty($dashboardFilters['status'])) {
            $st = strtolower($dashboardFilters['status']);
            if ($st === 'ontrack' || $st === 'onboard') {
                $query->whereIn('project_execution_status', ['ontrack', 'onboard']);
            } elseif ($st === 'in_progress' || $st === 'in progress') {
                $query->whereIn('project_execution_status', ['in_progress', 'in progress']);
            } elseif ($st === 'hold') {
                $query->where('project_execution_status', 'hold');
            } elseif ($st === 'delivered' || $st === 'completed') {
                $query->whereIn('project_execution_status', ['delivered', 'completed']);
            } else {
                $query->where('project_execution_status', $st);
            }
        }

        $allProjects = $query->latest('id')->get()->map(function (ProductionInitiation $project) use ($user) {
            $project = $this->decorateProjectForUser($project, $user);
            $received = (float) ($project->leadProduct?->payments?->sum('amount') ?? $project->leadProduct?->amount_paid ?? 0);
            $project->project_value = (float) ($project->leadProduct?->total_price ?? 0);
            $project->received_amount = $received;
            $project->balance_amount = max(0, $project->project_value - $received);
            $project->project_delivery_date = $this->projectDeliveryDate($project);
            return $project;
        });

        // Batch pre-fetch user names for all allocated TLs and Employees
        $allUserIds = $allProjects->flatMap(function (ProductionInitiation $project) {
            $tlIds = Arr::wrap($project->project_allocated_tl_user_ids ?? []);
            $empIds = Arr::wrap($project->project_allocated_employee_user_ids ?? []);
            if ($project->ovp_allocated_to) {
                $empIds[] = $project->ovp_allocated_to;
            }
            return array_merge($tlIds, $empIds);
        })->filter()->unique()->values();

        $userNamesMap = User::whereIn('id', $allUserIds)->pluck('name', 'id');

        $allProjects->transform(function (ProductionInitiation $project) use ($userNamesMap) {
            $tlIds = Arr::wrap($project->project_allocated_tl_user_ids ?? []);
            $empIds = Arr::wrap($project->project_allocated_employee_user_ids ?? []);
            if ($project->ovp_allocated_to && !in_array($project->ovp_allocated_to, $empIds)) {
                $empIds[] = $project->ovp_allocated_to;
            }

            $tlNames = collect($tlIds)->map(fn ($id) => $userNamesMap[$id] ?? null)->filter()->unique()->values();
            $empNames = collect($empIds)->map(fn ($id) => $userNamesMap[$id] ?? null)->filter()->unique()->values();

            $project->allocated_tl_names = $tlNames;
            $project->allocated_employee_names = $empNames;

            if ($tlNames->isNotEmpty() && $empNames->isNotEmpty()) {
                $project->allocated_person_label = 'TL: ' . $tlNames->implode(', ') . ' | Team: ' . $empNames->implode(', ');
            } elseif ($empNames->isNotEmpty()) {
                $project->allocated_person_label = 'Team: ' . $empNames->implode(', ');
            } elseif ($tlNames->isNotEmpty()) {
                $project->allocated_person_label = 'TL: ' . $tlNames->implode(', ');
            } else {
                $project->allocated_person_label = 'Unassigned';
            }

            return $project;
        });

        $count = $allProjects->count();

        // Group by Account / Lead
        $groupedAccounts = $allProjects->groupBy(function ($project) {
            return $project->lead_id ? 'lead_' . $project->lead_id : 'name_' . strtolower(trim((string) ($project->company_name ?: $project->client_name)));
        })->map(function ($projects) {
            $first = $projects->first();
            $companyName = trim((string) ($first->company_name ?: ($first->lead?->company_name ?: 'No Company')));
            $clientName  = trim((string) ($first->client_name ?: ($first->lead?->contact_name ?: 'N/A')));
            $mobile      = $first->lead?->mobile_number;
            $leadId      = $first->lead_id;

            $totalValue    = (float) $projects->sum('project_value');
            $totalReceived = (float) $projects->sum('received_amount');
            $totalBalance  = (float) $projects->sum('balance_amount');

            $allTls  = $projects->pluck('allocated_tl_names')->flatten()->filter()->unique()->values();
            $allEmps = $projects->pluck('allocated_employee_names')->flatten()->filter()->unique()->values();

            $activeProj = $projects->first(function ($p) {
                return !in_array(strtolower((string) $p->project_execution_status), ['delivered', 'completed', 'cancelled'], true);
            });
            $repProj = $activeProj ?: $first;
            $latestStatus = $repProj ? ($repProj->project_execution_status ?: 'ontrack') : 'ontrack';

            return (object) [
                'lead_id'             => $leadId,
                'company_name'        => $companyName,
                'client_name'         => $clientName,
                'mobile_number'       => $mobile,
                'project_count'       => $projects->count(),
                'projects'            => $projects,
                'first_project'       => $first,
                'product_name'        => $first->product_name ?: 'Technical SEO',
                'allocated_tls'       => $allTls,
                'allocated_employees' => $allEmps,
                'allocated_team'      => $projects->pluck('allocated_person_label')->filter(fn ($l) => $l !== 'Unassigned')->unique()->implode('; ') ?: 'Unassigned',
                'status'              => $latestStatus,
                'project_value'       => $totalValue,
                'received_amount'     => $totalReceived,
                'balance_amount'      => $totalBalance,
                'campaign_url'        => $leadId ? route('projects.technicalseo.show', $leadId) : route('projects.show', $first->id),
            ];
        })->values();

        $accountsCount = $groupedAccounts->count();

        $page = max(1, (int) $request->query('seo_page', 1));
        $perPage = 10;

        $paginatedAccounts = new LengthAwarePaginator(
            $groupedAccounts->slice(($page - 1) * $perPage, $perPage)->values(),
            $accountsCount,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'seo_page',
            ]
        );

        $paginated = new LengthAwarePaginator(
            $allProjects->slice(($page - 1) * $perPage, $perPage)->values(),
            $count,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'seo_page',
            ]
        );

        return [
            'count'              => $count,
            'accounts_count'     => $accountsCount,
            'all'                => $allProjects,
            'grouped_accounts'   => $groupedAccounts,
            'paginated_accounts' => $paginatedAccounts,
            'paginated'          => $paginated,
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
            // Default: 'development'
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

        $allProjects = $query->latest('id')->get()->map(function (ProductionInitiation $project) use ($user) {
            $project = $this->decorateProjectForUser($project, $user);
            $received = (float) ($project->leadProduct?->payments?->sum('amount') ?? $project->leadProduct?->amount_paid ?? 0);
            $project->project_value = (float) ($project->leadProduct?->total_price ?? 0);
            $project->received_amount = $received;
            $project->balance_amount = max(0, $project->project_value - $received);
            $project->project_delivery_date = $this->projectDeliveryDate($project);
            return $project;
        });

        $count = $allProjects->count();

        $page = max(1, (int) $request->query('wc_page', 1));
        $perPage = 10;
        $paginated = new LengthAwarePaginator(
            $allProjects->slice(($page - 1) * $perPage, $perPage)->values(),
            $count,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'wc_page',
            ]
        );

        return [
            'count' => $count,
            'paginated' => $paginated,
        ];
    }

    private function dashboardTimesheetSummary(User $user, Collection $projects, array $filters): array
    {
        $projectIds = $projects->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values();

        if ($projectIds->isEmpty()) {
            return [];
        }

        $query = ProjectTimesheet::query()
            ->with([
                'user:id,name',
                'project' => fn ($builder) => $builder->with($this->projectRelations()),
            ])
            ->whereIn('production_initiation_id', $projectIds->all());

        if ($this->shouldLimitToEmployeeProjects($user)) {
            $query->where('user_id', $user->id);
        }

        $dateFrom = $this->parseFilterDate($filters['date_from'] ?? '');
        $dateTo = $this->parseFilterDate($filters['date_to'] ?? '')?->endOfDay();

        if ($dateFrom) {
            $query->whereDate('timesheet_date', '>=', $dateFrom->toDateString());
        }

        if ($dateTo) {
            $query->whereDate('timesheet_date', '<=', $dateTo->toDateString());
        }

        $selectedTeamMemberId = (int) ($filters['team_member_id'] ?? 0);

        if ($selectedTeamMemberId > 0 && $this->shouldAllowDashboardUserFilter($user)) {
            $query->where('user_id', $selectedTeamMemberId);
        }

        $entries = $query
            ->latest('timesheet_date')
            ->latest('created_at')
            ->get();

        return $entries->groupBy('production_initiation_id')->map(function ($projectEntries) {
            $first = $projectEntries->first();
            $project = $first->project;
            return [
                'project_name' => $project?->product_name ?: 'Unknown Project',
                'company_name' => $project?->company_name ?: ($project?->lead?->company_name ?: 'No Company'),
                'entries_count' => $projectEntries->count(),
                'total_posters' => $projectEntries->sum('poster_count'),
                'total_videos' => $projectEntries->sum('video_count'),
            ];
        })->values()->all();
    }


    private function currentMonthDeliveryProjects(Collection $projects, array $filters = []): Collection
    {
        $dateFrom = $this->parseFilterDate($filters['date_from'] ?? '');
        $dateTo = $this->parseFilterDate($filters['date_to'] ?? '');

        $monthStart = $dateFrom ?: Carbon::today()->startOfMonth();
        $monthEnd = $dateTo ?: Carbon::today()->endOfMonth();

        return $projects
            ->filter(function (ProductionInitiation $project) use ($monthStart, $monthEnd) {
                return $project->project_delivery_date
                    && $project->project_delivery_date->between($monthStart, $monthEnd);
            })
            ->map(function (ProductionInitiation $project) {
                $employeeNames = $this->usersFromIds(Arr::wrap($project->project_allocated_employee_user_ids))
                    ->pluck('name')
                    ->filter()
                    ->values();
                $tlNames = $this->usersFromIds(Arr::wrap($project->project_allocated_tl_user_ids))
                    ->pluck('name')
                    ->filter()
                    ->values();

                $project->allocated_person_label = $employeeNames->isNotEmpty()
                    ? $employeeNames->implode(', ')
                    : ($tlNames->isNotEmpty() ? $tlNames->implode(', ') : 'Not allocated');

                return $project;
            })
            ->sortBy('project_delivery_date')
            ->values();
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

    private function decorateProjectForUser(ProductionInitiation $productionInitiation, User $user): ProductionInitiation
    {
        if (! $this->shouldLimitToAssignedProjects($user)) {
            return $productionInitiation;
        }

        $currentAllocation = $this->tlEmployeeAllocationForUser($productionInitiation, $user);

        $productionInitiation->current_team_status = $currentAllocation['status'];
        $productionInitiation->current_team_allocated_at = $currentAllocation['allocated_at']
            ? Carbon::parse($currentAllocation['allocated_at'])
            : null;
        $productionInitiation->current_team_allocated_by = $currentAllocation['allocated_by'];
        $productionInitiation->current_team_allocated_by_name = $this->userNameFromId($currentAllocation['allocated_by']);
        $productionInitiation->current_team_employee_user_ids = $currentAllocation['employee_user_ids'];

        return $productionInitiation;
    }

    private function ensureProjectIsVisibleToUser(ProductionInitiation $productionInitiation, User $user): void
    {
        $productionInitiation->loadMissing($this->projectRelations());

        if ($user->hasAdminLikeRole() || $user->isCbo() || $user->isCustomerSuccessUser()) {
            return;
        }

        if ($user->isDevelopmentProjectCoordinator() || $this->hasProjectCoordinatorRole($user)) {
            abort_unless($this->isDevelopmentProject($productionInitiation), 403, 'Development Project Coordinator can only view Development Department projects.');
            return;
        }

        if ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole())) {
            $isDesignProject = ($productionInitiation->department_id && in_array((int) $productionInitiation->department_id, $this->designDepartmentIds(), true))
                || Str::contains(strtolower((string) $productionInitiation->department?->name), 'design')
                || $this->isAssignedTlForProject($productionInitiation, $user);

            abort_unless($isDesignProject, 403, 'Design Team Leader can only view Design Department projects.');
            abort_unless($this->resolveBucketForUser($productionInitiation, $user) !== null, 404);

            return;
        }

        if ($user->isDigitalMarketingTl()) {
            $isDmProject = ($productionInitiation->department_id && in_array((int) $productionInitiation->department_id, $this->digitalMarketingDepartmentIds(), true))
                || Str::contains(strtolower((string) $productionInitiation->department?->name), ['digital', 'marketing', 'dm'])
                || $this->isAssignedTlForProject($productionInitiation, $user);

            abort_unless($isDmProject, 403, 'Digital Marketing Team Leader can only view Digital Marketing Department projects.');
            abort_unless($this->resolveBucketForUser($productionInitiation, $user) !== null, 404);

            return;
        }

        abort_unless($this->resolveBucketForUser($productionInitiation, $user) !== null, 404);

        if ($this->shouldLimitToAssignedProjects($user)) {
            abort_unless($this->isAssignedTlForProject($productionInitiation, $user), 403);
        }

        if ($this->shouldLimitToEmployeeProjects($user)) {
            abort_unless($this->isAssignedEmployeeForProject($productionInitiation, $user), 403);
        }
    }

    private function tlEmployeeAllocations(ProductionInitiation $productionInitiation): Collection
    {
        return collect(Arr::wrap($productionInitiation->tl_employee_allocations))
            ->mapWithKeys(function ($allocation, $tlUserId) {
                if (is_array($allocation) && array_key_exists('tl_user_id', $allocation)) {
                    $tlUserId = (int) $allocation['tl_user_id'];
                } else {
                    $tlUserId = (int) $tlUserId;
                    $allocation = is_array($allocation) ? $allocation : [];
                    $allocation['tl_user_id'] = $tlUserId;
                }

                if ($tlUserId <= 0) {
                    return [];
                }

                return [
                    (string) $tlUserId => $this->normalizeTlEmployeeAllocation($allocation),
                ];
            });
    }

    private function tlEmployeeAllocationForUser(ProductionInitiation $productionInitiation, User $user): array
    {
        $allocation = $this->tlEmployeeAllocations($productionInitiation)->get((string) $user->id, [
            'tl_user_id' => $user->id,
            'status' => 'allocation_pending',
            'allocated_at' => null,
            'allocated_by' => null,
            'employee_user_ids' => [],
        ]);

        return $this->normalizeTlEmployeeAllocation($allocation);
    }

    private function tlEmployeeAllocationStatusForUser(ProductionInitiation $productionInitiation, User $user): string
    {
        return (string) ($this->tlEmployeeAllocationForUser($productionInitiation, $user)['status'] ?? 'allocation_pending');
    }

    private function normalizeTlEmployeeAllocation(array $allocation): array
    {
        $employeeUserIds = collect(Arr::wrap($allocation['employee_user_ids'] ?? []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            'tl_user_id' => (int) ($allocation['tl_user_id'] ?? 0),
            'status' => in_array($allocation['status'] ?? null, ['allocated', 'allocation_pending'], true)
                ? $allocation['status']
                : ($employeeUserIds !== [] ? 'allocated' : 'allocation_pending'),
            'allocated_at' => ! empty($allocation['allocated_at'])
                ? Carbon::parse($allocation['allocated_at'])->toDateTimeString()
                : null,
            'allocated_by' => ! empty($allocation['allocated_by']) ? (int) $allocation['allocated_by'] : null,
            'employee_user_ids' => $employeeUserIds,
        ];
    }

    private function summarizeTlEmployeeAllocations(array $tlAllocations): array
    {
        $normalizedAllocations = collect($tlAllocations)
            ->map(fn ($allocation) => $this->normalizeTlEmployeeAllocation((array) $allocation))
            ->filter(fn (array $allocation) => $allocation['tl_user_id'] > 0)
            ->values();

        $allEmployeeIds = $normalizedAllocations
            ->flatMap(fn (array $allocation) => $allocation['employee_user_ids'])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $latestAllocation = $normalizedAllocations
            ->filter(fn (array $allocation) => ! empty($allocation['allocated_at']))
            ->sortByDesc('allocated_at')
            ->first();

        $allTlAllocated = $normalizedAllocations->isNotEmpty()
            && $normalizedAllocations->every(fn (array $allocation) => $allocation['status'] === 'allocated');

        return [
            'employee_allocation_status' => $allTlAllocated ? 'allocated' : 'allocation_pending',
            'employee_allocated_at' => $latestAllocation['allocated_at'] ?? null,
            'employee_allocated_by' => $latestAllocation['allocated_by'] ?? null,
            'project_allocated_employee_user_ids' => $allEmployeeIds === [] ? null : $allEmployeeIds,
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

    private function resolveBucketForUser(ProductionInitiation $productionInitiation, User $user): ?string
    {
        if ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole())) {
            if (strtolower(trim((string) $productionInitiation->project_allocation_status)) === 'allocation_pending') {
                return 'allocation_pending';
            }

            if ($this->isAssignedTlForProject($productionInitiation, $user)) {
                return $this->resolveBucket((string) ($productionInitiation->current_team_status ?? $this->tlEmployeeAllocationStatusForUser($productionInitiation, $user)));
            }

            return $this->resolveBucket((string) $productionInitiation->project_allocation_status);
        }

        if ($user->isDigitalMarketingTl()) {
            if (strtolower(trim((string) $productionInitiation->project_allocation_status)) === 'allocation_pending') {
                return 'allocation_pending';
            }

            if ($this->isAssignedTlForProject($productionInitiation, $user)) {
                return $this->resolveBucket((string) ($productionInitiation->current_team_status ?? $this->tlEmployeeAllocationStatusForUser($productionInitiation, $user)));
            }

            return $this->resolveBucket((string) $productionInitiation->project_allocation_status);
        }

        if ($this->shouldLimitToAssignedProjects($user)) {
            return $this->resolveBucket((string) ($productionInitiation->current_team_status ?? $this->tlEmployeeAllocationStatusForUser($productionInitiation, $user)));
        }

        if ($this->shouldLimitToEmployeeProjects($user)) {
            return $this->isAssignedEmployeeForProject($productionInitiation, $user)
                ? 'allocated'
                : null;
        }

        return $this->resolveBucket((string) $productionInitiation->project_allocation_status);
    }

    private function resolveBucket(string $status): ?string
    {
        return match (strtolower(trim($status))) {
            'allocation_pending', 'pending' => 'allocation_pending',
            'allocated' => 'allocated',
            default => null,
        };
    }

    private function canAllocateTl(ProductionInitiation $productionInitiation, User $user): bool
    {
        $isApproved = in_array(strtolower(trim((string) $productionInitiation->production_approval_status)), ['approval', 'approved'], true);
        if (! $isApproved) {
            return false;
        }

        if ($user->hasAdminLikeRole() || $this->hasProjectCoordinatorRole($user) || $user->isDevelopmentProjectCoordinator()) {
            return true;
        }

        if ($this->isAssignedTlForProject($productionInitiation, $user)) {
            return true;
        }

        if ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole())) {
            $isDesignProject = ($productionInitiation->department_id && in_array((int) $productionInitiation->department_id, $this->designDepartmentIds(), true))
                || Str::contains(strtolower((string) $productionInitiation->department?->name), 'design');

            if ($isDesignProject) {
                return true;
            }
        }

        if ($user->isDigitalMarketingTl()) {
            $isDmProject = ($productionInitiation->department_id && in_array((int) $productionInitiation->department_id, $this->digitalMarketingDepartmentIds(), true))
                || Str::contains(strtolower((string) $productionInitiation->department?->name), ['digital', 'marketing', 'dm']);

            if ($isDmProject) {
                return true;
            }
        }

        return false;
    }

    private function canAllocateEmployees(ProductionInitiation $productionInitiation, User $user): bool
    {
        if (strtolower(trim((string) $productionInitiation->project_allocation_status)) !== 'allocated') {
            return false;
        }

        if ($user->hasAdminLikeRole()) {
            return true;
        }

        if ($this->isAssignedTlForProject($productionInitiation, $user)) {
            return true;
        }

        if ($user->isDesigningTl() || ($user->belongsToDesigningDepartment() && $user->hasTlLikeRole())) {
            $isDesignProject = ($productionInitiation->department_id && in_array((int) $productionInitiation->department_id, $this->designDepartmentIds(), true))
                || Str::contains(strtolower((string) $productionInitiation->department?->name), 'design');

            if ($isDesignProject) {
                return true;
            }
        }

        if ($user->isDigitalMarketingTl()) {
            $isDmProject = ($productionInitiation->department_id && in_array((int) $productionInitiation->department_id, $this->digitalMarketingDepartmentIds(), true))
                || Str::contains(strtolower((string) $productionInitiation->department?->name), ['digital', 'marketing', 'dm']);

            if ($isDmProject) {
                return true;
            }
        }

        return false;
    }

    private function canManageProjectSchedule(ProductionInitiation $productionInitiation, User $user): bool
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

    private function shouldAllowDashboardUserFilter(User $user): bool
    {
        return $this->shouldLimitToAssignedProjects($user);
    }

    private function canQuickAddProductionUpdate(User $user): bool
    {
        return $this->shouldLimitToEmployeeProjects($user)
            && $user->resolvedRoles(withDepartment: true)->contains(function ($role) {
                return $this->roleKey((string) ($role->department?->name ?? '')) === 'development';
            });
    }

    private function isDevelopmentProject(ProductionInitiation $productionInitiation): bool
    {
        return $this->roleKey((string) ($productionInitiation->department?->name ?? '')) === 'development';
    }

    private function hasProjectCoordinatorRole(User $user): bool
    {
        return $user->resolvedRoles(withDepartment: true)->contains(function ($role) {
            $keys = [
                $this->roleKey((string) $role->name),
                $this->roleKey((string) ($role->display_name ?? '')),
            ];

            return collect($keys)->intersect([
                'project_coordinator',
                'project_coordination',
                'pc',
                'development_project_coordinator',
            ])->isNotEmpty();
        });
    }

    private function isUserTl(User $user): bool
    {
        return $user->resolvedRoles(withDepartment: true)->contains(function ($role) {
            return $this->isTlRole((string) $role->name)
                || $this->isTlRole((string) ($role->display_name ?? ''));
        });
    }

    private function isAssignedTlForProject(ProductionInitiation $productionInitiation, User $user): bool
    {
        return collect(Arr::wrap($productionInitiation->project_allocated_tl_user_ids))
            ->map(fn ($id) => (int) $id)
            ->contains((int) $user->id);
    }

    private function isAssignedEmployeeForProject(ProductionInitiation $productionInitiation, User $user): bool
    {
        return collect(Arr::wrap($productionInitiation->project_allocated_employee_user_ids))
            ->map(fn ($id) => (int) $id)
            ->contains((int) $user->id);
    }

    private function availableTlUsers(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->with(['roles.department'])
            ->get()
            ->filter(function (User $user) {
                return $user->resolvedRoles(withDepartment: true)->contains(function ($role) {
                    return $this->isTlRole((string) $role->name)
                        || $this->isTlRole((string) ($role->display_name ?? ''));
                });
            })
            ->map(fn (User $user) => $this->mapUserSummary($user))
            ->sortBy('name')
            ->values();
    }

    private function availableTeamMembers(User $user): Collection
    {
        $managedMembers = $user->managedUsers()
            ->where('users.is_active', true)
            ->with(['roles.department'])
            ->get()
            ->map(fn (User $teamMember) => $this->mapUserSummary($teamMember));

        if ($user->belongsToDesigningDepartment()) {
            $designDeptIds = $this->designDepartmentIds();
            $deptMembers = User::where('users.is_active', true)
                ->whereHas('roles.department', fn ($dq) => $dq->whereIn('id', $designDeptIds)->orWhereRaw('LOWER(name) LIKE ?', ['%design%']))
                ->with(['roles.department'])
                ->get()
                ->map(fn (User $teamMember) => $this->mapUserSummary($teamMember));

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
                ->map(fn (User $teamMember) => $this->mapUserSummary($teamMember));

            return $managedMembers
                ->concat($deptMembers)
                ->push($this->mapUserSummary($user))
                ->unique('id')
                ->sortBy('name')
                ->values();
        }

        return $managedMembers
            ->push($this->mapUserSummary($user))
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    private function allocatedTlUsers(ProductionInitiation $productionInitiation): Collection
    {
        return $this->usersFromIds(
            Arr::wrap($productionInitiation->project_allocated_tl_user_ids)
        );
    }

    private function tlAllocationSummaries(ProductionInitiation $productionInitiation): Collection
    {
        $allocatedTlUsers = $this->allocatedTlUsers($productionInitiation)->keyBy('id');
        $tlAllocations = $this->tlEmployeeAllocations($productionInitiation);

        return collect(Arr::wrap($productionInitiation->project_allocated_tl_user_ids))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->map(function (int $tlUserId) use ($allocatedTlUsers, $tlAllocations) {
                $tlUser = $allocatedTlUsers->get($tlUserId);
                $allocation = $this->normalizeTlEmployeeAllocation(
                    $tlAllocations->get((string) $tlUserId, ['tl_user_id' => $tlUserId])
                );
                $employees = $this->usersFromIds($allocation['employee_user_ids']);

                return (object) [
                    'tl_user_id' => $tlUserId,
                    'tl_user' => $tlUser,
                    'status' => (string) ($allocation['status'] ?? 'allocation_pending'),
                    'allocated_at' => ! empty($allocation['allocated_at'])
                        ? Carbon::parse($allocation['allocated_at'])
                        : null,
                    'allocated_by_name' => $this->userNameFromId($allocation['allocated_by'] ?? null) ?: 'Pending',
                    'employees' => $employees,
                ];
            })
            ->values();
    }

    private function allocatedEmployees(ProductionInitiation $productionInitiation, ?User $tlUser = null): Collection
    {
        $employeeUserIds = $tlUser
            ? ($this->tlEmployeeAllocations($productionInitiation)->get((string) $tlUser->id)['employee_user_ids'] ?? [])
            : Arr::wrap($productionInitiation->project_allocated_employee_user_ids);

        return $this->usersFromIds(
            Arr::wrap($employeeUserIds)
        );
    }

    private function usersFromIds(array $ids): Collection
    {
        $selectedIds = collect($ids)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values();

        if ($selectedIds->isEmpty()) {
            return collect();
        }

        return User::query()
            ->whereIn('id', $selectedIds->all())
            ->where('is_active', true)
            ->with(['roles.department'])
            ->get()
            ->map(fn (User $user) => $this->mapUserSummary($user))
            ->sortBy('name')
            ->values();
    }

    private function userNameFromId(?int $userId): ?string
    {
        static $userNameCache = [];

        $userId = $userId ? (int) $userId : 0;

        if ($userId <= 0) {
            return null;
        }

        if (! array_key_exists($userId, $userNameCache)) {
            $userNameCache[$userId] = User::query()
                ->whereKey($userId)
                ->value('name');
        }

        return $userNameCache[$userId];
    }

    private function mapUserSummary(User $user): object
    {
        $roles = $user->resolvedRoles(withDepartment: true);
        $departments = $roles
            ->map(fn ($role) => $role->department?->name)
            ->filter()
            ->unique()
            ->values();

        return (object) [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role_names' => $roles
                ->map(fn ($role) => $role->display_name ?: Str::of((string) $role->name)->afterLast('__')->replace('_', ' ')->title()->value())
                ->unique()
                ->values()
                ->all(),
            'departments' => $departments->all(),
            'department_label' => $departments->isNotEmpty() ? $departments->implode(', ') : 'All Departments',
        ];
    }

    private function roleKey(string $value): string
    {
        $value = Str::contains($value, '__') ? Str::afterLast($value, '__') : $value;

        return Str::of($value)
            ->lower()
            ->replace('&', 'and')
            ->replace(['-', ' '], '_')
            ->replaceMatches('/[^a-z0-9_]+/', '')
            ->replaceMatches('/_+/', '_')
            ->trim('_')
            ->value();
    }

    private function isTlRole(string $value): bool
    {
        $key = $this->roleKey($value);

        if (in_array($key, self::TL_ROLE_KEYS, true)) {
            return true;
        }

        return Str::contains($key, [
            'tl',
            'team_lead',
            'teamleader',
            'team_leader',
            'manager',
            'lead',
        ]);
    }

    public function myAccounts(Request $request): View
    {
        $user = auth()->user();
        abort_unless($user->belongsToDesigningDepartment() || $user->belongsToDigitalMarketingDepartment(), 403);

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
            $deptIds = Department::where(function($q) {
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
                $pendingPosters = max(0, $totalPosters - $completedPosters);

                $completedVideos = (int) ProjectTimesheet::whereIn('production_initiation_id', $projects->pluck('id'))->sum('video_count');
                $pendingVideos = max(0, $totalVideos - $completedVideos);

                $renewalsCount = LeadProduct::where('lead_id', $lead->id)
                    ->whereHas('product', function ($query) {
                        $query->where('count_wise_report', true);
                    })
                    ->count();

                $lead->total_posters = $totalPosters;
                $lead->completed_posters = $completedPosters;
                $lead->pending_posters = $pendingPosters;

                $lead->total_videos = $totalVideos;
                $lead->completed_videos = $completedVideos;
                $lead->pending_videos = $pendingVideos;

                $lead->renewals_count = $renewalsCount;

                return $lead;
            });

        return view('pages.projects.my-accounts', [
            'leads' => $leads,
            'isDesigningDashboard' => $user->belongsToDesigningDepartment(),
        ]);
    }

    public function showMyAccount(Lead $lead): View
    {
        $user = auth()->user();
        abort_unless($user->belongsToDesigningDepartment() || $user->belongsToDigitalMarketingDepartment(), 403);

        $renewals = LeadProduct::where('lead_id', $lead->id)->with(['product'])->get();

        $projects = ProductionInitiation::where('lead_id', $lead->id)
            ->with(['department', 'timesheets', 'leadProduct.product'])
            ->get()
            ->map(function ($project) {
                // Parse custom form data for custom date bounds
                $startDateCustom = null;
                $endDateCustom = null;

                if (is_array($project->custom_form_data)) {
                    foreach ($project->custom_form_data as $field) {
                        $fieldLabel = $field['label'] ?? ($field['key'] ?? '');
                        $fieldVal   = $field['value'] ?? '';
                        $label      = strtolower(is_array($fieldLabel) ? implode(' ', array_filter(array_map('strval', $fieldLabel))) : trim((string) $fieldLabel));
                        $value      = is_array($fieldVal) ? implode(', ', array_filter(array_map(fn($v) => is_array($v) ? json_encode($v) : (string)$v, $fieldVal))) : trim((string) $fieldVal);

                        if ($label === 'start date') {
                            $startDateCustom = $value;
                        } elseif ($label === 'end date') {
                            $endDateCustom = $value;
                        }
                    }
                }

                $start = $startDateCustom ? Carbon::parse($startDateCustom)->startOfDay() : ($project->production_approval_reviewed_at ?: ($project->project_allocated_at ?: $project->created_at));
                $project->start_date = $start ? Carbon::parse($start)->startOfDay() : null;

                $end = $endDateCustom ? Carbon::parse($endDateCustom)->startOfDay() : $this->projectDeliveryDate($project);
                $project->project_delivery_date = $end ? Carbon::parse($end)->startOfDay() : null;

                $deliveryDate = $project->project_delivery_date;
                $project->is_overdue = $deliveryDate && $deliveryDate->isPast() && $project->project_execution_status !== 'delivered';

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

        // ── Section 1 Projects: count_wise_report = true AND is_this_renewal_product = true ──
        $countWiseProjects = $projects->filter(function ($project) {
            $product = $project->leadProduct?->product;
            $deptName = strtolower(trim((string) ($project->department?->name ?? '')));
            $isDesignOrDm = str_contains($deptName, 'design') || str_contains($deptName, 'digital') || str_contains($deptName, 'marketing');

            if ($product) {
                return (bool) $product->count_wise_report && (bool) $product->is_this_renewal_product;
            }

            // Fallback if product model link is missing: posters/videos count > 0 AND design/DM dept
            return $isDesignOrDm && ($project->onboarded_posters > 0 || $project->onboarded_videos > 0);
        });

        // ── Section 2 Projects: count_wise_report = false AND is_this_renewal_product = true ──
        $nonCountWiseProjects = $projects->filter(function ($project) {
            $product = $project->leadProduct?->product;
            $deptName = strtolower(trim((string) ($project->department?->name ?? '')));
            $isDesignOrDm = str_contains($deptName, 'design') || str_contains($deptName, 'digital') || str_contains($deptName, 'marketing');

            if ($product) {
                return (! (bool) $product->count_wise_report) && (bool) $product->is_this_renewal_product;
            }

            // Fallback if product model link is missing: no poster/video count AND design/DM dept
            return $isDesignOrDm && ($project->onboarded_posters == 0 && $project->onboarded_videos == 0);
        });

        // Construct flat rows mapping renewals and Section 1 count-wise projects
        $tableRows = collect();
        foreach ($renewals as $renewal) {
            $product = $renewal->product;
            $isCountWiseRenewal = $product
                ? ((bool) $product->count_wise_report && (bool) $product->is_this_renewal_product)
                : true;

            if (! $isCountWiseRenewal) {
                continue;
            }

            $renewalProjects = $countWiseProjects->where('lead_product_id', $renewal->id);
            if ($renewalProjects->isNotEmpty()) {
                foreach ($renewalProjects as $project) {
                    $tableRows->push([
                        'renewal_id' => $renewal->id,
                        'renewal_name' => $renewal->product?->product_name ?: ($renewal->product_name ?: '—'),
                        'has_project' => true,
                        'project' => $project,
                    ]);
                }
            }
        }

        // Push any matching count-wise projects not linked directly to a renewal row
        foreach ($countWiseProjects as $project) {
            if (! $tableRows->pluck('project.id')->contains($project->id)) {
                $tableRows->push([
                    'renewal_id' => $project->lead_product_id,
                    'renewal_name' => $project->product_name ?: ($project->leadProduct?->product_name ?? 'Count-Wise Renewal Project'),
                    'has_project' => true,
                    'project' => $project,
                ]);
            }
        }

        // Compute overall aggregates for count-wise projects
        $totalPosters = $countWiseProjects->sum('onboarded_posters');
        $completedPosters = $countWiseProjects->sum('delivered_posters');
        $pendingPosters = max(0, $totalPosters - $completedPosters);
        $overduePosters = $countWiseProjects->filter(fn ($p) => $p->is_overdue)->sum(fn ($p) => max(0, $p->onboarded_posters - $p->delivered_posters));

        $totalVideos = $countWiseProjects->sum('onboarded_videos');
        $completedVideos = $countWiseProjects->sum('delivered_videos');
        $pendingVideos = max(0, $totalVideos - $completedVideos);
        $overdueVideos = $countWiseProjects->filter(fn ($p) => $p->is_overdue)->sum(fn ($p) => max(0, $p->onboarded_videos - $p->delivered_videos));

        $totalRenewals = $tableRows->count();

        $stats = [
            'total_posters' => $totalPosters,
            'completed_posters' => $completedPosters,
            'pending_posters' => $pendingPosters,
            'overdue_posters' => $overduePosters,
            'total_videos' => $totalVideos,
            'completed_videos' => $completedVideos,
            'pending_videos' => $pendingVideos,
            'overdue_videos' => $overdueVideos,
            'total_renewals' => $totalRenewals,
        ];

        return view('pages.projects.show-my-account', [
            'lead' => $lead,
            'tableRows' => $tableRows,
            'nonCountWiseProjects' => $nonCountWiseProjects,
            'stats' => $stats,
            'isDesigningDashboard' => $user->belongsToDesigningDepartment(),
        ]);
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

    public function indexTechnicalSeo(Request $request): View
    {
        $user = auth()->user();
        abort_unless(
            $user->belongsToDigitalMarketingDepartment() || $user->hasAdminLikeRole() || $user->canAccessProjectsModule(),
            403,
            'Unauthorized access to Technical SEO module.'
        );

        $filters = [
            'search'    => trim((string) $request->query('search', '')),
            'from_date' => trim((string) $request->query('from_date', '')),
            'to_date'   => trim((string) $request->query('to_date', '')),
            'lead_id'   => trim((string) $request->query('lead_id', '')),
            'status'    => trim((string) $request->query('status', '')),
        ];

        $seoData = $this->getActiveTechnicalSeoProjectsData($user, $filters, $request);

        $totalValue = (float) $seoData['grouped_accounts']->sum('project_value');
        $totalReceived = (float) $seoData['grouped_accounts']->sum('received_amount');
        $totalBalance = (float) $seoData['grouped_accounts']->sum('balance_amount');
        $totalProjects = (int) $seoData['count'];

        // Get unique Technical SEO accounts for filter dropdown
        $allAccounts = ProductionInitiation::query()
            ->whereIn('production_approval_status', ['approval', 'approved'])
            ->where(function ($q) {
                $q->where('product_name', 'Technical SEO')
                  ->orWhere('product_name', 'LIKE', '%Technical SEO%');
            })
            ->whereNotIn('project_execution_status', ['cancelled'])
            ->when($user->company_id, fn($q) => $q->where('company_id', $user->company_id))
            ->with('lead')
            ->get()
            ->map(function ($p) {
                $leadId = $p->lead_id;
                $name = trim((string) ($p->company_name ?: ($p->lead?->company_name ?: $p->client_name)));
                return (object) [
                    'lead_id'      => $leadId,
                    'company_name' => $name ?: ('Lead #' . $leadId),
                ];
            })
            ->filter(fn($acc) => !empty($acc->lead_id))
            ->unique('lead_id')
            ->sortBy('company_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $viewMode = strtolower(trim((string) $request->query('view_mode', 'account')));
        if (!in_array($viewMode, ['account', 'project'], true)) {
            $viewMode = 'account';
        }
        $filters['view_mode'] = $viewMode;

        return view('pages.projects.technicalseo.index', [
            'accounts'    => $seoData['paginated_accounts'],
            'projects'    => $seoData['paginated'],
            'filters'     => $filters,
            'viewMode'    => $viewMode,
            'allAccounts' => $allAccounts,
            'stats'       => [
                'total_accounts' => $seoData['accounts_count'],
                'total_projects' => $totalProjects,
                'total_value'    => $totalValue,
                'total_received' => $totalReceived,
                'total_balance'  => $totalBalance,
            ],
        ]);
    }

    public function showTechnicalSeo(Lead $lead): View
    {
        $user = auth()->user();
        abort_unless(
            $user->belongsToDigitalMarketingDepartment() || $user->hasAdminLikeRole() || $user->canAccessProjectsModule(),
            403,
            'Unauthorized access to Technical SEO page.'
        );

        $projects = ProductionInitiation::query()
            ->with($this->projectRelations())
            ->where('lead_id', $lead->id)
            ->where(function ($q) {
                $q->where('product_name', 'Technical SEO')
                  ->orWhere('product_name', 'LIKE', '%Technical SEO%');
            })
            ->orderBy('created_at', 'asc')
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

        // Batch resolve user names for allocated TLs and Employees
        $allUserIds = $projects->flatMap(function (ProductionInitiation $project) {
            $tlIds = Arr::wrap($project->project_allocated_tl_user_ids ?? []);
            $empIds = Arr::wrap($project->project_allocated_employee_user_ids ?? []);
            if ($project->ovp_allocated_to) {
                $empIds[] = $project->ovp_allocated_to;
            }
            return array_merge($tlIds, $empIds);
        })->filter()->unique()->values();

        $userNamesMap = User::whereIn('id', $allUserIds)->pluck('name', 'id');

        $projects->transform(function (ProductionInitiation $project) use ($userNamesMap) {
            $tlIds = Arr::wrap($project->project_allocated_tl_user_ids ?? []);
            $empIds = Arr::wrap($project->project_allocated_employee_user_ids ?? []);
            if ($project->ovp_allocated_to && !in_array($project->ovp_allocated_to, $empIds)) {
                $empIds[] = $project->ovp_allocated_to;
            }

            $tlNames = collect($tlIds)->map(fn ($id) => $userNamesMap[$id] ?? null)->filter()->unique()->values();
            $empNames = collect($empIds)->map(fn ($id) => $userNamesMap[$id] ?? null)->filter()->unique()->values();

            if ($tlNames->isEmpty() && $empNames->isEmpty()) {
                if ($project->ovpAllocatedTo?->name) {
                    $empNames->push($project->ovpAllocatedTo->name);
                } elseif ($project->lead?->assignedTo?->name) {
                    $empNames->push($project->lead->assignedTo->name);
                }
            }

            $project->allocated_tl_names = $tlNames;
            $project->allocated_employee_names = $empNames;

            if ($tlNames->isNotEmpty() && $empNames->isNotEmpty()) {
                $project->allocated_person_label = 'TL: ' . $tlNames->implode(', ') . ' | Team: ' . $empNames->implode(', ');
            } elseif ($empNames->isNotEmpty()) {
                $project->allocated_person_label = 'Team: ' . $empNames->implode(', ');
            } elseif ($tlNames->isNotEmpty()) {
                $project->allocated_person_label = 'TL: ' . $tlNames->implode(', ');
            } else {
                $project->allocated_person_label = 'Not Allocated';
            }

            return $project;
        });

        $totalValue = (float) $projects->sum('project_value');
        $totalReceived = (float) $projects->sum('received_amount');
        $totalBalance = (float) $projects->sum('balance_amount');

        return view('pages.projects.technicalseo.show', [
            'lead' => $lead,
            'projects' => $projects,
            'stats' => [
                'total_renewals' => $projects->count(),
                'total_value' => $totalValue,
                'total_received' => $totalReceived,
                'total_balance' => $totalBalance,
            ],
        ]);
    }
}
