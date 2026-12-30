<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\ProductionInitiation;
use App\Models\ProductionTask;
use App\Models\ProductionTaskStatus;
use App\Models\ProjectTimesheet;
use App\Models\User;
use App\Services\DataVisibilityService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Mobile mirror of the web's NEW Production Tasks flow
 * (App\Http\Controllers\ProductionTaskController — Projects > Tasks). This
 * is a brand new mobile module; there is no older mobile implementation to
 * be compatible with.
 *
 * Deliberate difference from web: web's index() loads every matching task
 * row into memory, groups them in PHP by (task_date, assigned_to), then
 * hand-builds a LengthAwarePaginator over the in-memory groups — the same
 * scaling problem already fixed for mobile OVP/Production Approval
 * elsewhere in this app. Here we paginate at the DB level over the distinct
 * (task_date, assigned_to) group keys first, and only fetch full task rows
 * (with relations) for the ≤$perPage groups that landed on the requested
 * page — see index() below.
 *
 * Deliberate addition beyond web: web computes 'status'/'can_delete'/
 * 'delete_url' per task for its "View Tasks" modal but never renders any
 * control for them — updateStatus()/destroy() exist on web with real
 * permission checks but have no UI trigger anywhere on the Tasks page.
 * Mobile exposes working status-change + delete controls using those same
 * permission rules, since the ticket calls for task actions to be
 * supported and the backend logic already exists.
 */
class ProductionTaskApiController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    //  GET /mobile/projects/tasks/meta
    // ─────────────────────────────────────────────────────────────────────────
    public function meta(Request $request): JsonResponse
    {
        $user = auth()->user();
        $assignedProjects = $this->getAccessibleProjects($user);

        $uniqueLeads = $assignedProjects->groupBy('lead_id')->map(function ($projects) {
            $firstProj = $projects->first();
            $companyName = trim($firstProj->company_name ?: ($firstProj->lead?->company_name ?: ''));
            if (! $companyName) {
                $companyName = trim($firstProj->client_name ?: ($firstProj->lead?->contact_name ?: 'No Company'));
            }
            return [
                'lead_id' => $firstProj->lead_id,
                'lead_display_id' => $firstProj->lead_id ? 'LD-' . str_pad((string) $firstProj->lead_id, 4, '0', STR_PAD_LEFT) : null,
                'company_name' => $companyName ?: 'No Company',
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'assigned_projects' => $assignedProjects->map(fn (ProductionInitiation $p) => [
                    'id' => $p->id,
                    'lead_id' => $p->lead_id,
                    'allocated_user_ids' => $p->allocated_user_ids ?? [],
                    'resolved_product_name' => $p->resolved_product_name ?? ($p->product_name ?: 'Product'),
                    'resolved_company_name' => $p->resolved_company_name ?? 'No Company',
                    'product_name' => $p->product_name ?: 'Product',
                    'timesheet_delivery_date' => $p->timesheet_delivery_date ?? null,
                ])->values(),
                'unique_leads' => $uniqueLeads,
                'mapped_team_members' => $this->getMappedTeamMembers($user)->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                ])->values(),
                'today' => Carbon::today()->toDateString(),
                'is_task_creation_allowed' => $this->isTaskCreationAllowed(),
                'cutoff_info' => $this->getTaskCutoffInfo(),
                'kanban_statuses' => ProductionTaskStatus::forCompany($user->company_id)->values(),
                'can_manage_kanban' => (bool) ($user->can('tasks.edit') || $user->hasAdminLikeRole()),
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /mobile/projects/tasks
    // ─────────────────────────────────────────────────────────────────────────
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();
        $isCompanyAdmin = (bool) ($user && ($user->isCompanyAdmin() || $user->isSuperAdmin() || $user->hasAdminLikeRole()));

        $managedUsers = $user->managedUsers()->where('users.user_status', 'active')->get(['users.id']);
        $accessibleUserIds = $isAdminLike
            ? null
            : array_values(array_unique(array_merge([$user->id], $managedUsers->pluck('id')->all())));

        $quickDate = trim((string) $request->query('quick_date', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $filterDate = trim((string) $request->query('filter_date', ''));

        // Handle quick_date presets if dates not explicitly passed
        if ($quickDate !== '' && $quickDate !== 'all' && $quickDate !== 'custom') {
            $now = Carbon::now('Asia/Kolkata');
            if ($quickDate === 'today') {
                $dateFrom = $now->toDateString();
                $dateTo = $now->toDateString();
            } elseif (in_array($quickDate, ['week', 'this_week', 'weekly'], true)) {
                $dateFrom = $now->copy()->startOfWeek()->toDateString();
                $dateTo = $now->copy()->endOfWeek()->toDateString();
            } elseif (in_array($quickDate, ['month', 'this_month', 'monthly'], true)) {
                $dateFrom = $now->copy()->startOfMonth()->toDateString();
                $dateTo = $now->copy()->endOfMonth()->toDateString();
            } elseif (in_array($quickDate, ['quarter', 'this_quarter', 'quarterly'], true)) {
                $dateFrom = $now->copy()->startOfQuarter()->toDateString();
                $dateTo = $now->copy()->endOfQuarter()->toDateString();
            } elseif (in_array($quickDate, ['year', 'this_year', 'yearly'], true)) {
                $dateFrom = $now->copy()->startOfYear()->toDateString();
                $dateTo = $now->copy()->endOfYear()->toDateString();
            }
        } elseif ($filterDate !== '' && $dateFrom === '' && $dateTo === '') {
            $dateFrom = $filterDate;
            $dateTo = $filterDate;
        }

        $filterLeadId = trim((string) $request->query('filter_lead_id', ''));
        $filterProjectId = trim((string) $request->query('filter_project_id', ''));
        $filterUserId = trim((string) $request->query('filter_user_id', ''));
        $filterStatus = trim((string) $request->query('filter_status', ''));
        $filterDepartment = strtolower(trim((string) $request->query('filter_department', '')));

        $filters = [
            'quick_date' => $quickDate,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'filter_date' => $filterDate,
            'filter_lead_id' => $filterLeadId,
            'filter_project_id' => $filterProjectId,
            'filter_user_id' => $filterUserId,
            'filter_status' => $filterStatus,
            'filter_department' => $filterDepartment,
        ];

        $applyFilters = function ($query) use ($dateFrom, $dateTo, $filterLeadId, $filterProjectId, $filterUserId, $filterStatus, $isAdminLike, $accessibleUserIds, $user) {
            if (! $isAdminLike) {
                $query->where(function ($q) use ($accessibleUserIds, $user) {
                    $q->whereIn('assigned_to', $accessibleUserIds)
                      ->orWhere('created_by', $user->id);
                });
            }
            if ($dateFrom !== '' && $dateTo !== '') {
                try {
                    $from = Carbon::parse($dateFrom)->startOfDay()->toDateString();
                    $to = Carbon::parse($dateTo)->endOfDay()->toDateString();
                    $query->whereBetween('task_date', [$from, $to]);
                } catch (\Throwable) {}
            } elseif ($dateFrom !== '' && $dateTo === '') {
                try {
                    $query->whereDate('task_date', '>=', Carbon::parse($dateFrom)->toDateString());
                } catch (\Throwable) {}
            } elseif ($dateFrom === '' && $dateTo !== '') {
                try {
                    $query->whereDate('task_date', '<=', Carbon::parse($dateTo)->toDateString());
                } catch (\Throwable) {}
            }
            if ($filterLeadId !== '') {
                $query->where('lead_id', (int) $filterLeadId);
            }
            if ($filterProjectId !== '') {
                $query->where('production_initiation_id', (int) $filterProjectId);
            }
            if ($filterUserId !== '') {
                $query->where('assigned_to', (int) $filterUserId);
            }
            if ($filterStatus !== '') {
                $query->where('status', $filterStatus);
            }
            return $query;
        };

        // Department counts across matching tasks for company admins
        $deptCounts = [
            'all' => 0,
            'development' => 0,
            'designing' => 0,
            'digital_marketing' => 0,
        ];

        $deptFilteredTaskIds = null;
        if ($isCompanyAdmin) {
            $tasksForDepts = $applyFilters(
                ProductionTask::query()->with(['assignedUser.roles.department', 'project.department'])
            )->get();

            $deptCounts['all'] = $tasksForDepts->count();
            foreach ($tasksForDepts as $t) {
                $slug = $this->resolveTaskDepartmentSlug($t);
                if (isset($deptCounts[$slug])) {
                    $deptCounts[$slug]++;
                }
            }

            if (in_array($filterDepartment, ['development', 'designing', 'digital_marketing'], true)) {
                $deptFilteredTaskIds = $tasksForDepts->filter(function ($t) use ($filterDepartment) {
                    return $this->resolveTaskDepartmentSlug($t) === $filterDepartment;
                })->pluck('id')->all();
            }
        }

        $applyAllFilters = function ($query) use ($applyFilters, $deptFilteredTaskIds) {
            $query = $applyFilters($query);
            if ($deptFilteredTaskIds !== null) {
                $query->whereIn('id', $deptFilteredTaskIds);
            }
            return $query;
        };

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;

        // 1) Count distinct (task_date, assigned_to) groups without loading
        //    task rows — this is the DB-level replacement for web's
        //    load-everything-then-groupBy approach.
        $groupKeysQuery = $applyAllFilters(
            ProductionTask::query()->select('task_date', 'assigned_to')->distinct()
        );
        $totalGroups = DB::query()->fromSub($groupKeysQuery, 'g')->count();

        // 2) Fetch only this page's group keys.
        $pageGroupKeys = $applyAllFilters(
            ProductionTask::query()->select('task_date', 'assigned_to')->distinct()
        )
            ->orderByDesc('task_date')
            ->orderBy('assigned_to')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $groups = [];
        if ($pageGroupKeys->isNotEmpty()) {
            // 3) Fetch full task rows, but only for the groups on this page.
            $tasksQuery = ProductionTask::query()
                ->with(['creator:id,name', 'assignedUser:id,name,email', 'lead:id,company_name', 'project:id,product_name,company_name'])
                ->where(function ($q) use ($pageGroupKeys) {
                    foreach ($pageGroupKeys as $key) {
                        $dateStr = $key->task_date instanceof Carbon ? $key->task_date->toDateString() : Carbon::parse($key->task_date)->toDateString();
                        $q->orWhere(function ($sq) use ($dateStr, $key) {
                            $sq->whereDate('task_date', $dateStr)->where('assigned_to', $key->assigned_to);
                        });
                    }
                });

            if ($deptFilteredTaskIds !== null) {
                $tasksQuery->whereIn('id', $deptFilteredTaskIds);
            }

            $tasks = $tasksQuery->latest('id')->get();

            $groupedTasks = $tasks->groupBy(function (ProductionTask $t) {
                return ($t->task_date ? $t->task_date->toDateString() : 'no_date') . '_' . $t->assigned_to;
            });

            // Preserve the DB-decided ordering of pageGroupKeys rather than
            // whatever order groupBy() happens to yield.
            foreach ($pageGroupKeys as $key) {
                $dateStr = $key->task_date instanceof Carbon ? $key->task_date->toDateString() : Carbon::parse($key->task_date)->toDateString();
                $groupKey = $dateStr . '_' . $key->assigned_to;
                $groupTasks = $groupedTasks->get($groupKey, collect());
                if ($groupTasks->isEmpty()) {
                    continue;
                }
                $groups[] = $this->serializeGroup($groupTasks, $user);
            }
        }

        $paginator = new LengthAwarePaginator(
            $groups,
            $totalGroups,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $kanbanStatuses = ProductionTaskStatus::forCompany($user->company_id)->values();
        $validStatusSlugs = $kanbanStatuses->pluck('slug')->all();
        $statusCountsRaw = $applyAllFilters(ProductionTask::query())
            ->select('status', DB::raw('COUNT(*) as cnt'))
            ->groupBy('status')
            ->pluck('cnt', 'status');
        $statusCounts = [];
        foreach ($validStatusSlugs as $slug) {
            $statusCounts[$slug] = 0;
        }
        foreach ($statusCountsRaw as $rawSlug => $cnt) {
            $norm = strtolower((string) ($rawSlug ?: 'pending'));
            $targetSlug = in_array($norm, $validStatusSlugs, true) ? $norm : 'pending';
            $statusCounts[$targetSlug] = ($statusCounts[$targetSlug] ?? 0) + (int) $cnt;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'groups' => $groups,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $perPage,
                    'total' => $totalGroups,
                    'has_more' => $paginator->hasMorePages(),
                ],
                'filters' => $filters,
                'is_company_admin' => $isCompanyAdmin,
                'dept_counts' => $deptCounts,
                'is_task_creation_allowed' => $this->isTaskCreationAllowed(),
                'cutoff_info' => $this->getTaskCutoffInfo(),
                'kanban_statuses' => $kanbanStatuses,
                'status_counts' => $statusCounts,
                'total_tasks' => array_sum($statusCounts),
                'can_manage_kanban' => (bool) ($user->can('tasks.edit') || $isAdminLike),
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /mobile/projects/tasks/kanban
    // ─────────────────────────────────────────────────────────────────────────
    public function kanban(Request $request): JsonResponse
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();
        $isCompanyAdmin = (bool) ($user && ($user->isCompanyAdmin() || $user->isSuperAdmin() || $user->hasAdminLikeRole()));

        $managedUsers = $user->managedUsers()->where('users.user_status', 'active')->get(['users.id']);
        $accessibleUserIds = $isAdminLike
            ? null
            : array_values(array_unique(array_merge([$user->id], $managedUsers->pluck('id')->all())));

        $quickDate = trim((string) $request->query('quick_date', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $filterDate = trim((string) $request->query('filter_date', ''));

        if ($quickDate !== '' && $quickDate !== 'all' && $quickDate !== 'custom') {
            $now = Carbon::now('Asia/Kolkata');
            if ($quickDate === 'today') {
                $dateFrom = $now->toDateString();
                $dateTo = $now->toDateString();
            } elseif (in_array($quickDate, ['week', 'this_week', 'weekly'], true)) {
                $dateFrom = $now->copy()->startOfWeek()->toDateString();
                $dateTo = $now->copy()->endOfWeek()->toDateString();
            } elseif (in_array($quickDate, ['month', 'this_month', 'monthly'], true)) {
                $dateFrom = $now->copy()->startOfMonth()->toDateString();
                $dateTo = $now->copy()->endOfMonth()->toDateString();
            } elseif (in_array($quickDate, ['quarter', 'this_quarter', 'quarterly'], true)) {
                $dateFrom = $now->copy()->startOfQuarter()->toDateString();
                $dateTo = $now->copy()->endOfQuarter()->toDateString();
            } elseif (in_array($quickDate, ['year', 'this_year', 'yearly'], true)) {
                $dateFrom = $now->copy()->startOfYear()->toDateString();
                $dateTo = $now->copy()->endOfYear()->toDateString();
            }
        } elseif ($filterDate !== '' && $dateFrom === '' && $dateTo === '') {
            $dateFrom = $filterDate;
            $dateTo = $filterDate;
        }

        $filterLeadId = trim((string) $request->query('filter_lead_id', ''));
        $filterProjectId = trim((string) $request->query('filter_project_id', ''));
        $filterUserId = trim((string) $request->query('filter_user_id', ''));
        $filterStatus = trim((string) $request->query('filter_status', ''));
        $filterDepartment = strtolower(trim((string) $request->query('filter_department', '')));
        $columnStatus = trim((string) $request->query('status', ''));

        $applyFilters = function ($query) use ($dateFrom, $dateTo, $filterLeadId, $filterProjectId, $filterUserId, $filterStatus, $isAdminLike, $accessibleUserIds, $user) {
            if (! $isAdminLike) {
                $query->where(function ($q) use ($accessibleUserIds, $user) {
                    $q->whereIn('assigned_to', $accessibleUserIds)
                      ->orWhere('created_by', $user->id);
                });
            }
            if ($dateFrom !== '' && $dateTo !== '') {
                try {
                    $from = Carbon::parse($dateFrom)->startOfDay()->toDateString();
                    $to = Carbon::parse($dateTo)->endOfDay()->toDateString();
                    $query->whereBetween('task_date', [$from, $to]);
                } catch (\Throwable) {}
            } elseif ($dateFrom !== '' && $dateTo === '') {
                try {
                    $query->whereDate('task_date', '>=', Carbon::parse($dateFrom)->toDateString());
                } catch (\Throwable) {}
            } elseif ($dateFrom === '' && $dateTo !== '') {
                try {
                    $query->whereDate('task_date', '<=', Carbon::parse($dateTo)->toDateString());
                } catch (\Throwable) {}
            }
            if ($filterLeadId !== '') {
                $query->where('lead_id', (int) $filterLeadId);
            }
            if ($filterProjectId !== '') {
                $query->where('production_initiation_id', (int) $filterProjectId);
            }
            if ($filterUserId !== '') {
                $query->where('assigned_to', (int) $filterUserId);
            }
            if ($filterStatus !== '') {
                $query->where('status', $filterStatus);
            }
            return $query;
        };

        $deptCounts = [
            'all' => 0,
            'development' => 0,
            'designing' => 0,
            'digital_marketing' => 0,
        ];

        $deptFilteredTaskIds = null;
        if ($isCompanyAdmin) {
            $tasksForDepts = $applyFilters(
                ProductionTask::query()->with(['assignedUser.roles.department', 'project.department'])
            )->get();

            $deptCounts['all'] = $tasksForDepts->count();
            foreach ($tasksForDepts as $t) {
                $slug = $this->resolveTaskDepartmentSlug($t);
                if (isset($deptCounts[$slug])) {
                    $deptCounts[$slug]++;
                }
            }

            if (in_array($filterDepartment, ['development', 'designing', 'digital_marketing'], true)) {
                $deptFilteredTaskIds = $tasksForDepts->filter(function ($t) use ($filterDepartment) {
                    return $this->resolveTaskDepartmentSlug($t) === $filterDepartment;
                })->pluck('id')->all();
            }
        }

        $applyAllFilters = function ($query) use ($applyFilters, $deptFilteredTaskIds) {
            $query = $applyFilters($query);
            if ($deptFilteredTaskIds !== null) {
                $query->whereIn('id', $deptFilteredTaskIds);
            }
            return $query;
        };

        $kanbanStatuses = ProductionTaskStatus::forCompany($user->company_id)->values();
        $validStatusSlugs = $kanbanStatuses->pluck('slug')->all();

        $statusCountsRaw = $applyAllFilters(ProductionTask::query())
            ->select('status', DB::raw('COUNT(*) as cnt'))
            ->groupBy('status')
            ->pluck('cnt', 'status');
        $statusCounts = [];
        foreach ($validStatusSlugs as $slug) {
            $statusCounts[$slug] = 0;
        }
        foreach ($statusCountsRaw as $rawSlug => $cnt) {
            $norm = strtolower((string) ($rawSlug ?: 'pending'));
            $targetSlug = in_array($norm, $validStatusSlugs, true) ? $norm : 'pending';
            $statusCounts[$targetSlug] = ($statusCounts[$targetSlug] ?? 0) + (int) $cnt;
        }

        $groupKeysQuery = $applyAllFilters(
            ProductionTask::query()->select('task_date', 'assigned_to')->distinct()
        );
        $totalGroups = DB::query()->fromSub($groupKeysQuery, 'g')->count();

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 20)));

        $tasksQuery = $applyAllFilters(
            ProductionTask::query()->with(['creator:id,name', 'assignedUser:id,name,email', 'lead:id,company_name', 'project:id,product_name,company_name'])
        );

        if ($columnStatus !== '') {
            if ($columnStatus === 'pending') {
                $tasksQuery->where(function ($q) use ($validStatusSlugs) {
                    $q->where('status', 'pending')
                      ->orWhereNull('status')
                      ->orWhereNotIn('status', $validStatusSlugs);
                });
            } else {
                $tasksQuery->where('status', $columnStatus);
            }
        }

        $paginator = $tasksQuery->orderByDesc('task_date')->orderByDesc('id')->paginate($perPage, ['*'], 'page', $page);
        $serializedTasks = $paginator->getCollection()->values()->map(function (ProductionTask $t, int $idx) use ($user, $validStatusSlugs) {
            $isOther = ($t->product_name === 'Other Tasks') || (empty($t->production_initiation_id) && empty($t->lead_id)) || ($t->project?->product_name === 'Other Tasks');
            $leadCompany = $t->lead?->company_name ?: ($t->project?->company_name ?: ($isOther ? 'Other Tasks' : 'No Company'));
            $productName = $t->product_name ?: ($t->project?->product_name ?: ($isOther ? 'Other Tasks' : 'General Task'));
            $leadCode = $t->lead_id ? 'LD-' . str_pad((string) $t->lead_id, 4, '0', STR_PAD_LEFT) : 'N/A';
            $rawStatus = strtolower((string) ($t->status ?? 'pending'));
            $status = in_array($rawStatus, $validStatusSlugs, true) ? $rawStatus : 'pending';

            return [
                'id' => $t->id,
                'sno' => $idx + 1,
                'lead_id' => $t->lead_id,
                'lead_display_id' => $leadCode,
                'lead_company' => $leadCompany,
                'product_name' => $productName,
                'task_description' => $t->task_description,
                'attachments' => $t->attachment_list ?? [],
                'status' => $status,
                'task_type' => $t->task_type ?? 'daily',
                'task_date' => $t->task_date ? $t->task_date->toDateString() : null,
                'assigned_user' => $t->assignedUser ? [
                    'id' => $t->assignedUser->id,
                    'name' => $t->assignedUser->name,
                    'email' => $t->assignedUser->email,
                ] : null,
                'can_update_status' => $user->hasAdminLikeRole() || $t->assigned_to === $user->id || $t->created_by === $user->id,
                'can_delete' => $user->hasAdminLikeRole() || $t->created_by === $user->id,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'tasks' => $serializedTasks,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $perPage,
                    'total' => $paginator->total(),
                    'has_more' => $paginator->hasMorePages(),
                ],
                'kanban_statuses' => $kanbanStatuses,
                'status_counts' => $statusCounts,
                'total_tasks' => array_sum($statusCounts),
                'total_groups' => $totalGroups,
                'is_company_admin' => $isCompanyAdmin,
                'dept_counts' => $deptCounts,
                'is_task_creation_allowed' => $this->isTaskCreationAllowed(),
                'cutoff_info' => $this->getTaskCutoffInfo(),
                'can_manage_kanban' => (bool) ($user->can('tasks.edit') || $isAdminLike),
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /mobile/projects/tasks
    // ─────────────────────────────────────────────────────────────────────────
    public function store(Request $request): JsonResponse
    {
        $user = auth()->user();

        if (! $this->isTaskCreationAllowed()) {
            return response()->json([
                'success' => false,
                'message' => 'Daily task creation window closed at 11:00 AM. Tasks must be added and updated before 11:00 AM daily.',
            ], 422);
        }

        $validated = $request->validate([
            'task_date' => ['required', 'date'],
            'assigned_to_user_id' => ['required', 'integer', 'exists:users,id'],
            'tasks' => ['required', 'array', 'min:1'],
            'tasks.*.lead_id' => ['required', 'integer', 'exists:leads,id'],
            'tasks.*.production_initiation_id' => ['required', 'integer', 'exists:production_initiations,id'],
            'tasks.*.task_description' => ['required', 'string', 'min:30'],
            'tasks.*.attachments' => ['nullable', 'array'],
            'tasks.*.attachments.*' => ['nullable', 'file', 'max:25600'],
        ], [
            'task_date.required' => 'The date field is mandatory.',
            'assigned_to_user_id.required' => 'Selecting a team member is mandatory.',
            'tasks.required' => 'Please add at least one task item.',
            'tasks.*.lead_id.required' => 'Lead is mandatory for all task rows.',
            'tasks.*.production_initiation_id.required' => 'Product / Project is mandatory for all task rows.',
            'tasks.*.task_description.required' => 'Task description is mandatory for all task rows.',
            'tasks.*.task_description.min' => 'Task Description must be at least 30 characters for all task rows.',
            'tasks.*.attachments.*.max' => 'Each attached file must not exceed 25MB.',
        ]);

        $taskDate = Carbon::parse($validated['task_date'])->toDateString();
        $assignedUserId = (int) $validated['assigned_to_user_id'];
        $projectIds = collect($validated['tasks'])->pluck('production_initiation_id')->unique()->all();
        $projects = ProductionInitiation::whereIn('id', $projectIds)->get()->keyBy('id');

        $createdIds = [];

        DB::transaction(function () use ($validated, $user, $taskDate, $assignedUserId, $projects, &$createdIds, $request) {
            foreach ($validated['tasks'] as $index => $taskRow) {
                $projectId = (int) $taskRow['production_initiation_id'];
                $leadId = (int) $taskRow['lead_id'];
                $project = $projects->get($projectId);
                $productName = $project?->product_name ?? 'Project Task';
                $taskDesc = trim((string) $taskRow['task_description']);

                $storedAttachments = [];
                $files = $request->file("tasks.{$index}.attachments");
                if ($files) {
                    if (! is_array($files)) {
                        $files = [$files];
                    }
                    $targetDir = public_path('uploads/tasks');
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
                            $relPath = 'uploads/tasks/' . $fileName;

                            $storedAttachments[] = [
                                'path' => $relPath,
                                'name' => $origName,
                                'size' => $fileSize ?: (file_exists($targetDir . '/' . $fileName) ? filesize($targetDir . '/' . $fileName) : 0),
                                'mime_type' => $mimeType,
                            ];
                        }
                    }
                }

                $task = ProductionTask::create([
                    'company_id' => $user->company_id,
                    'created_by' => $user->id,
                    'assigned_to' => $assignedUserId,
                    'task_date' => $taskDate,
                    'lead_id' => $leadId,
                    'production_initiation_id' => $projectId,
                    'product_name' => $productName,
                    'task_description' => $taskDesc,
                    'attachments' => ! empty($storedAttachments) ? $storedAttachments : null,
                    'status' => 'pending',
                ]);
                $createdIds[] = $task->id;

                // Auto-create or sync a matching ProjectTimesheet — mirrors
                // web's ProductionTaskController::store() exactly, which is
                // how "Timesheet is properly linked to the Task module" is
                // implemented.
                $existingTimesheet = ProjectTimesheet::where('production_initiation_id', $projectId)
                    ->where('user_id', $assignedUserId)
                    ->whereDate('timesheet_date', $taskDate)
                    ->first();

                $deliveryDate = $project ? ($project->project_delivery_date?->toDateString()) : null;

                if (! $existingTimesheet) {
                    ProjectTimesheet::create([
                        'company_id' => $project?->company_id ?? $user->company_id,
                        'production_initiation_id' => $projectId,
                        'user_id' => $assignedUserId,
                        'timesheet_date' => $taskDate,
                        'project_delivery_date' => $deliveryDate,
                        'status' => 'pending',
                        'project_type' => 'recurring',
                        'poster_count' => 0,
                        'video_count' => 0,
                        'committed_posters' => 0,
                        'committed_videos' => 0,
                        'waiting_posters' => 0,
                        'waiting_videos' => 0,
                        'day_closing_update' => "Assigned Task:\n" . $taskDesc,
                    ]);
                } elseif (empty(trim((string) $existingTimesheet->day_closing_update))) {
                    $existingTimesheet->update([
                        'day_closing_update' => "Assigned Task:\n" . $taskDesc,
                    ]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Tasks created and assigned successfully.',
            'data' => ['created_task_ids' => $createdIds],
        ], 201);
    }

    public function storeSupportTask(Request $request): JsonResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'department_id' => ['nullable', 'integer'],
            'production_initiation_id' => ['required', function ($attribute, $value, $fail) {
                if ($value === 'other' || $value === 'other_tasks' || $value === 0 || $value === '0') {
                    return;
                }
                if (! is_numeric($value) || ! DB::table('production_initiations')->where('id', $value)->exists()) {
                    $fail('Selected project does not exist.');
                }
            }],
            'task_description' => ['required', 'string', 'min:40'],
            'assigned_to_user_ids' => ['required', 'array', 'min:1'],
            'assigned_to_user_ids.*' => ['required', 'integer', 'exists:users,id'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['nullable', 'file', 'max:25600'],
        ], [
            'production_initiation_id.required' => 'Project Name is mandatory.',
            'task_description.required' => 'Task description is mandatory.',
            'task_description.min' => 'Task description must be at least 40 characters.',
            'assigned_to_user_ids.required' => 'Please select at least one team member to allocate.',
            'assigned_to_user_ids.min' => 'Please select at least one team member to allocate.',
            'attachments.*.max' => 'Each attached file must not exceed 25MB.',
        ]);

        $allowedMembers = $this->getSupportTaskTeamMembers($user);
        $allowedUserIds = $allowedMembers->pluck('id')->all();

        if (! $user->hasAdminLikeRole() && ! $user->isDevelopmentProjectCoordinator()) {
            foreach ($validated['assigned_to_user_ids'] as $uid) {
                if (! in_array((int) $uid, $allowedUserIds, true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You are only allowed to assign support tasks to yourself or team members reporting under you.',
                    ], 403);
                }
            }
        }

        $isOther = in_array((string) $validated['production_initiation_id'], ['other', 'other_tasks', '0'], true);

        $project = null;
        if (! $isOther) {
            $project = ProductionInitiation::with(['lead', 'leadProduct'])->find($validated['production_initiation_id']);
        }

        if ($isOther || ! $project) {
            $project = $this->getOrCreateOtherTasksProject($user);
            $productName = 'Other Tasks';
            $leadId = null;
            $deliveryDate = null;
        } else {
            $productName = $project->product_name ?: ($project->leadProduct?->product_name ?: 'Support Task');
            $leadId = $project->lead_id;
            $deliveryDate = $project->project_delivery_date?->toDateString();
        }

        $taskDate = Carbon::today('Asia/Kolkata')->toDateString();
        $taskDesc = trim((string) $validated['task_description']);
        $assignedUserIds = array_unique(array_map('intval', $validated['assigned_to_user_ids']));

        // Handle file attachments
        $storedAttachments = [];
        $files = $request->file('attachments');
        if ($files) {
            if (! is_array($files)) {
                $files = [$files];
            }
            $targetDir = public_path('uploads/tasks');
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
                    $relPath = 'uploads/tasks/' . $fileName;

                    $storedAttachments[] = [
                        'path' => $relPath,
                        'name' => $origName,
                        'size' => $fileSize ?: (file_exists($targetDir . '/' . $fileName) ? filesize($targetDir . '/' . $fileName) : 0),
                        'mime_type' => $mimeType,
                    ];
                }
            }
        }

        $deliveryDate = $project->project_delivery_date?->toDateString();
        $createdIds = [];

        DB::transaction(function () use ($user, $project, $productName, $leadId, $taskDate, $taskDesc, $storedAttachments, $assignedUserIds, $deliveryDate, &$createdIds) {
            foreach ($assignedUserIds as $assigneeId) {
                // 1. Create ProductionTask
                $task = ProductionTask::create([
                    'company_id' => $user->company_id,
                    'created_by' => $user->id,
                    'assigned_to' => $assigneeId,
                    'task_date' => $taskDate,
                    'lead_id' => $leadId,
                    'production_initiation_id' => $project->id,
                    'product_name' => $productName,
                    'task_description' => $taskDesc,
                    'attachments' => ! empty($storedAttachments) ? $storedAttachments : null,
                    'status' => 'pending',
                    'task_type' => 'support',
                ]);
                $createdIds[] = $task->id;

                // 2. Auto-create or sync ProjectTimesheet for the assigned team member
                $existingTimesheet = ProjectTimesheet::where('production_initiation_id', $project->id)
                    ->where('user_id', $assigneeId)
                    ->whereDate('timesheet_date', $taskDate)
                    ->first();

                if (! $existingTimesheet) {
                    ProjectTimesheet::create([
                        'company_id' => $project->company_id ?? $user->company_id,
                        'production_initiation_id' => $project->id,
                        'user_id' => $assigneeId,
                        'timesheet_date' => $taskDate,
                        'project_delivery_date' => $deliveryDate,
                        'status' => 'pending',
                        'project_type' => 'recurring',
                        'poster_count' => 0,
                        'video_count' => 0,
                        'committed_posters' => 0,
                        'committed_videos' => 0,
                        'waiting_posters' => 0,
                        'waiting_videos' => 0,
                        'day_closing_update' => "Assigned Support Task:\n" . $taskDesc,
                    ]);
                } else {
                    $currClosing = trim((string) $existingTimesheet->day_closing_update);
                    if (empty($currClosing)) {
                        $existingTimesheet->update([
                            'day_closing_update' => "Assigned Support Task:\n" . $taskDesc,
                        ]);
                    } else {
                        $existingTimesheet->update([
                            'day_closing_update' => $currClosing . "\n\n[Assigned Support Task]:\n" . $taskDesc,
                        ]);
                    }
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Support task created and allocated to ' . count($assignedUserIds) . ' team member(s) successfully.',
            'data' => ['created_task_ids' => $createdIds],
        ], 201);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PATCH /mobile/projects/tasks/{task}/status
    // ─────────────────────────────────────────────────────────────────────────
    public function updateStatus(Request $request, ProductionTask $task): JsonResponse
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();

        if (! $isAdminLike && $task->assigned_to !== $user->id && $task->created_by !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $companyId = $task->company_id ?? $user->company_id;
        $allowedSlugs = ProductionTaskStatus::forCompany($companyId)->pluck('slug');
        if ($task->production_initiation_id) {
            $allowedSlugs = $allowedSlugs->merge(
                ProductionTaskStatus::forProject($companyId, (int) $task->production_initiation_id)->pluck('slug')
            );
        }
        $allowedSlugs = $allowedSlugs
            ->merge(['pending', 'in_progress', 'completed'])
            ->unique()
            ->values()
            ->all();

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in($allowedSlugs)],
        ]);

        $task->update(['status' => $validated['status']]);

        return response()->json([
            'success' => true,
            'message' => 'Task status updated successfully.',
            'data' => ['id' => $task->id, 'status' => $task->status],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /mobile/projects/tasks/statuses
    // ─────────────────────────────────────────────────────────────────────────
    public function storeStatus(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (! ($user->can('tasks.edit') || $user->hasAdminLikeRole())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'production_initiation_id' => ['nullable', 'integer', 'exists:production_initiations,id'],
        ]);

        $name = trim($validated['name']);
        $baseSlug = Str::slug($name, '_');
        if ($baseSlug === '') {
            $baseSlug = 'status';
        }

        $companyId = $user->company_id;
        $projectId = isset($validated['production_initiation_id']) ? (int) $validated['production_initiation_id'] : null;

        if ($projectId !== null) {
            $project = ProductionInitiation::withoutGlobalScopes()->find($projectId);
            if ($companyId !== null && $project && $project->company_id !== null && (int) $project->company_id !== (int) $companyId) {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
            }
            ProductionTaskStatus::forProject($companyId, $projectId);
        } else {
            ProductionTaskStatus::forCompany($companyId);
        }

        $slug = substr($baseSlug, 0, 56);
        $counter = 1;
        while (
            ProductionTaskStatus::withoutGlobalScopes()
                ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId), fn ($q) => $q->whereNull('company_id'))
                ->when($projectId !== null, fn ($q) => $q->where('production_initiation_id', $projectId), fn ($q) => $q->whereNull('production_initiation_id'))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = substr($baseSlug, 0, 50) . '_' . $counter++;
        }

        $maxSort = (int) ProductionTaskStatus::withoutGlobalScopes()
            ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId), fn ($q) => $q->whereNull('company_id'))
            ->when($projectId !== null, fn ($q) => $q->where('production_initiation_id', $projectId), fn ($q) => $q->whereNull('production_initiation_id'))
            ->max('sort_order');

        $status = ProductionTaskStatus::create([
            'company_id' => $companyId,
            'production_initiation_id' => $projectId,
            'slug' => $slug,
            'name' => $name,
            'color' => strtolower($validated['color']),
            'sort_order' => $maxSort + 1,
            'is_default' => false,
            'created_by' => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kanban status added successfully.',
            'status' => $status,
        ], 201);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PATCH /mobile/projects/tasks/statuses/{taskStatus}
    // ─────────────────────────────────────────────────────────────────────────
    public function updateKanbanStatus(Request $request, ProductionTaskStatus $taskStatus): JsonResponse
    {
        $user = auth()->user();
        if (! ($user->can('tasks.edit') || $user->hasAdminLikeRole())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }
        if ($user->company_id !== null && $taskStatus->company_id !== null && (int) $taskStatus->company_id !== (int) $user->company_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'name' => ['sometimes', 'required', 'string', 'max:60'],
        ]);

        $updates = [];
        if (isset($validated['color'])) {
            $updates['color'] = strtolower($validated['color']);
        }
        if (isset($validated['name']) && ! $taskStatus->is_default) {
            $updates['name'] = trim($validated['name']);
        }

        if (! empty($updates)) {
            $taskStatus->update($updates);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kanban status updated successfully.',
            'status' => $taskStatus->fresh(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  DELETE /mobile/projects/tasks/statuses/{taskStatus}
    // ─────────────────────────────────────────────────────────────────────────
    public function destroyStatus(ProductionTaskStatus $taskStatus): JsonResponse
    {
        $user = auth()->user();
        if (! ($user->can('tasks.edit') || $user->hasAdminLikeRole())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }
        if ($user->company_id !== null && $taskStatus->company_id !== null && (int) $taskStatus->company_id !== (int) $user->company_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        if ($taskStatus->is_default) {
            return response()->json([
                'success' => false,
                'message' => 'Default statuses cannot be deleted.',
            ], 422);
        }

        DB::transaction(function () use ($taskStatus) {
            ProductionTask::withoutGlobalScopes()
                ->when($taskStatus->company_id !== null, fn ($q) => $q->where('company_id', $taskStatus->company_id))
                ->when($taskStatus->production_initiation_id !== null, fn ($q) => $q->where('production_initiation_id', $taskStatus->production_initiation_id))
                ->where('status', $taskStatus->slug)
                ->update(['status' => 'pending']);

            $taskStatus->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Kanban status removed and tasks moved to Pending.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /mobile/projects/tasks/statuses/reorder
    // ─────────────────────────────────────────────────────────────────────────
    public function reorderStatuses(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (! ($user->can('tasks.edit') || $user->hasAdminLikeRole())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer'],
            'production_initiation_id' => ['nullable', 'integer'],
        ]);

        $companyId = $user->company_id;
        $projectId = isset($validated['production_initiation_id']) ? (int) $validated['production_initiation_id'] : null;
        $orderIds = array_values(array_unique(array_map('intval', $validated['order'])));

        DB::transaction(function () use ($orderIds, $companyId, $projectId) {
            foreach ($orderIds as $index => $statusId) {
                ProductionTaskStatus::withoutGlobalScopes()
                    ->where('id', $statusId)
                    ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId), fn ($q) => $q->whereNull('company_id'))
                    ->when($projectId !== null, fn ($q) => $q->where('production_initiation_id', $projectId), fn ($q) => $q->whereNull('production_initiation_id'))
                    ->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Kanban status sequence updated.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  DELETE /mobile/projects/tasks/{task}
    // ─────────────────────────────────────────────────────────────────────────
    public function destroy(ProductionTask $task): JsonResponse
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();

        if (! $isAdminLike && $task->created_by !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to delete this task.'], 403);
        }

        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  SERIALIZERS
    // ─────────────────────────────────────────────────────────────────────────

    private function serializeGroup(Collection|EloquentCollection $groupTasks, User $viewer): array
    {
        $first = $groupTasks->first();
        $assignedUser = $first->assignedUser;
        $creator = $first->creator;

        $uniqueCompanies = $groupTasks->map(function (ProductionTask $t) {
            return $t->lead?->company_name ?: ($t->project?->company_name ?: 'No Company');
        })->unique()->values();

        return [
            'task_date' => $first->task_date ? $first->task_date->toDateString() : null,
            'assigned_user' => $assignedUser ? [
                'id' => $assignedUser->id,
                'name' => $assignedUser->name,
                'email' => $assignedUser->email,
            ] : null,
            'assigned_by' => $creator?->name,
            'created_at' => optional($first->created_at)->toDateTimeString(),
            'total_tasks' => $groupTasks->count(),
            'companies' => $uniqueCompanies,
            'tasks' => $groupTasks->values()->map(function (ProductionTask $t, int $idx) use ($viewer) {
                return [
                    'id' => $t->id,
                    'sno' => $idx + 1,
                    'lead_id' => $t->lead_id,
                    'lead_display_id' => $t->lead_id ? 'LD-' . str_pad((string) $t->lead_id, 4, '0', STR_PAD_LEFT) : 'N/A',
                    'lead_company' => $t->lead?->company_name ?: ($t->project?->company_name ?: 'No Company'),
                    'product_name' => $t->product_name ?: ($t->project?->product_name ?: 'General Task'),
                    'task_description' => $t->task_description,
                    'attachments' => $t->attachment_list,
                    'status' => $t->status,
                    'can_update_status' => $viewer->hasAdminLikeRole() || $t->assigned_to === $viewer->id || $t->created_by === $viewer->id,
                    'can_delete' => $viewer->hasAdminLikeRole() || $t->created_by === $viewer->id,
                ];
            })->values(),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Helpers — mirrored from web's ProductionTaskController
    // ─────────────────────────────────────────────────────────────────────────

    private function getAccessibleProjects(User $user): Collection
    {
        $isAdminLike = $user->hasAdminLikeRole() || $user->isDevelopmentProjectCoordinator() || $user->hasTlLikeRole();

        if ($isAdminLike) {
            $projects = ProductionInitiation::query()
                ->with(['lead.branch', 'leadProduct', 'department'])
                ->whereIn('production_approval_status', ['approval', 'approved'])
                ->latest('id')
                ->get();
        } else {
            $managedUserIds = $user->managedUsers()->pluck('users.id')->push($user->id)->all();

            $projects = ProductionInitiation::query()
                ->with(['lead.branch', 'leadProduct', 'department'])
                ->whereIn('production_approval_status', ['approval', 'approved'])
                ->where(function ($q) use ($user, $managedUserIds) {
                    $q->whereJsonContains('project_allocated_tl_user_ids', $user->id)
                      ->orWhereJsonContains('project_allocated_employee_user_ids', $user->id)
                      ->orWhere(function ($sub) use ($managedUserIds) {
                          foreach ($managedUserIds as $mId) {
                              $sub->orWhereJsonContains('project_allocated_employee_user_ids', $mId);
                          }
                      })
                      ->orWhereHas('testingDetails', function ($tq) use ($user) {
                          $tq->where('testing_tl_id', $user->id)
                             ->orWhere('moved_by_user_id', $user->id);
                      });
                })
                ->latest('id')
                ->get();

            if ($projects->isEmpty()) {
                $projects = ProductionInitiation::query()
                    ->with(['lead.branch', 'leadProduct', 'department'])
                    ->whereIn('production_approval_status', ['approval', 'approved'])
                    ->latest('id')
                    ->get();
            }
        }

        return $projects->map(function (ProductionInitiation $project) {
            $empIds = is_array($project->project_allocated_employee_user_ids)
                ? $project->project_allocated_employee_user_ids
                : (json_decode($project->project_allocated_employee_user_ids ?? '[]', true) ?? []);
            $tlIds = is_array($project->project_allocated_tl_user_ids)
                ? $project->project_allocated_tl_user_ids
                : (json_decode($project->project_allocated_tl_user_ids ?? '[]', true) ?? []);
            $tlAlloc = is_array($project->tl_employee_allocations)
                ? $project->tl_employee_allocations
                : (json_decode($project->tl_employee_allocations ?? '[]', true) ?? []);

            $allocUserIds = collect($empIds)
                ->concat($tlIds)
                ->concat(collect($tlAlloc)->flatMap(function ($a, $key) {
                    if (is_array($a)) {
                        $tl = $a['tl_user_id'] ?? (is_numeric($key) ? (int) $key : null);
                        $emps = $a['employee_user_ids'] ?? [];
                        return array_merge([$tl], is_array($emps) ? $emps : []);
                    }
                    return is_numeric($key) ? [(int) $key] : [];
                }))
                ->push($project->ovp_allocated_to)
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $project->allocated_user_ids = $allocUserIds;
            $project->resolved_product_name = $project->product_name ?: ($project->leadProduct?->product_name ?: 'Product');
            $project->resolved_company_name = trim($project->company_name ?: ($project->lead?->company_name ?: ($project->client_name ?: ($project->lead?->contact_name ?: 'No Company'))));
            $project->timesheet_delivery_date = $project->project_delivery_date?->toDateString();
            return $project;
        });
    }

    private function getMappedTeamMembers(User $user): Collection
    {
        if ($user->hasAdminLikeRole()) {
            return User::where('is_active', true)
                ->where('user_status', 'active')
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->orderBy('name')
                ->get(['id', 'name', 'email']);
        }

        $visibility = app(DataVisibilityService::class);
        $mappedIds = $visibility->descendantUserIds($user);
        $directManagedIds = $user->managedUsers()->pluck('users.id');
        $allMappedIds = $mappedIds->merge($directManagedIds)->push($user->id)->unique()->filter()->values();

        return User::whereIn('id', $allMappedIds)
            ->where('is_active', true)
            ->where('user_status', 'active')
            ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function resolveUserDepartment(User $user): array
    {
        $dept = $user->roles->map(fn($r) => $r->department)->filter()->first() 
            ?? ($user->employeeOnboarding?->department 
            ?? ($user->internJoiningForm?->department ?? null));
        
        if ($dept) {
            return ['id' => (int) $dept->id, 'name' => (string) $dept->name];
        }

        if ($user->belongsToDevelopmentDepartment()) {
            return ['id' => 1, 'name' => 'Development'];
        }
        if ($user->belongsToDesigningDepartment()) {
            return ['id' => 2, 'name' => 'Designing'];
        }
        if ($user->belongsToDigitalMarketingDepartment()) {
            return ['id' => 3, 'name' => 'Digital Marketing'];
        }
        if ($user->belongsToSalesDepartment()) {
            return ['id' => 4, 'name' => 'Sales'];
        }
        if ($user->belongsToCustomerSupportDepartment()) {
            return ['id' => 5, 'name' => 'Customer Success Team'];
        }
        if ($user->belongsToTestingDepartment()) {
            return ['id' => 6, 'name' => 'Testing'];
        }

        return ['id' => null, 'name' => null];
    }

    public function getSupportTaskTeamMembers(User $user): Collection
    {
        $visibility = app(DataVisibilityService::class);
        $mappedIds = $visibility->descendantUserIds($user);
        $directManagedIds = $user->managedUsers()->pluck('users.id');

        if ($user->hasAdminLikeRole() || $user->isDevelopmentProjectCoordinator()) {
            $members = User::where('is_active', true)
                ->where('user_status', 'active')
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->with(['roles.department', 'employeeOnboarding.department', 'internJoiningForm.department'])
                ->orderBy('name')
                ->get(['id', 'name', 'email']);

            if (! $members->contains('id', $user->id)) {
                $members->push($user);
                $members = $members->sortBy('name')->values();
            }

            return $members;
        }

        $allowedIds = $mappedIds
            ->merge($directManagedIds)
            ->push($user->id)
            ->unique()
            ->filter()
            ->values();

        $members = User::whereIn('id', $allowedIds)
            ->where('is_active', true)
            ->where('user_status', 'active')
            ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
            ->with(['roles.department', 'employeeOnboarding.department', 'internJoiningForm.department'])
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        if (! $members->contains('id', $user->id)) {
            $members->push($user);
            $members = $members->sortBy('name')->values();
        }

        return $members;
    }

    public function getOrCreateOtherTasksProject(User $user): ProductionInitiation
    {
        $existing = ProductionInitiation::withoutGlobalScopes()
            ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
            ->where(function ($q) {
                $q->where('product_name', 'Other Tasks')
                  ->orWhere('company_name', 'Other Tasks');
            })
            ->first();

        if ($existing) {
            return $existing;
        }

        return ProductionInitiation::create([
            'company_id' => $user->company_id,
            'company_name' => 'Other Tasks',
            'client_name' => 'Internal',
            'product_name' => 'Other Tasks',
            'status' => 'approved',
            'production_approval_status' => 'approved',
            'project_execution_status' => 'ontrack',
            'requirements' => 'General / Internal / Other Tasks',
        ]);
    }

    /**
     * Check if task creation is allowed today.
     * Allowed only until 11:00 AM daily (Asia/Kolkata timezone).
     */
    protected function isTaskCreationAllowed(): bool
    {
        $now = Carbon::now('Asia/Kolkata');
        return $now->hour < 11;
    }

    /**
     * Get detailed cutoff and countdown information for daily task creation.
     */
    protected function getTaskCutoffInfo(): array
    {
        $now = Carbon::now('Asia/Kolkata');
        $cutoffToday = $now->copy()->setTime(11, 0, 0);
        $isAllowed = $now->lessThan($cutoffToday);

        $secondsRemaining = $isAllowed ? $now->diffInSeconds($cutoffToday, false) : 0;
        $minutesRemaining = $isAllowed ? (int) ceil($secondsRemaining / 60) : 0;

        return [
            'is_allowed' => $isAllowed,
            'cutoff_time' => '11:00 AM',
            'current_time' => $now->format('h:i A'),
            'seconds_remaining' => max(0, $secondsRemaining),
            'minutes_remaining' => max(0, $minutesRemaining),
            'formatted_remaining' => $minutesRemaining > 60
                ? floor($minutesRemaining / 60) . 'h ' . ($minutesRemaining % 60) . 'm'
                : $minutesRemaining . 'm',
        ];
    }

    /**
     * Resolves the department slug ('development', 'designing', 'digital_marketing', 'other') for a given ProductionTask.
     */
    public function resolveTaskDepartmentSlug(ProductionTask $task): string
    {
        // 1. Check assigned user's role department
        $userDepts = $task->assignedUser?->roles->map(function ($r) {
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

        // 2. Check project department
        $projDeptName = strtolower(trim($task->project?->department?->name ?? ''));
        $projDeptId = (int) ($task->project?->department_id ?? 0);

        if ($projDeptId === 1 || str_contains($projDeptName, 'develop') || str_contains($projDeptName, 'software') || str_contains($projDeptName, 'web') || str_contains($projDeptName, 'app')) {
            return 'development';
        }
        if ($projDeptId === 2 || str_contains($projDeptName, 'design') || str_contains($projDeptName, 'video')) {
            return 'designing';
        }
        if ($projDeptId === 3 || str_contains($projDeptName, 'digital') || str_contains($projDeptName, 'marketing') || str_contains($projDeptName, 'dm') || str_contains($projDeptName, 'smm') || str_contains($projDeptName, 'seo')) {
            return 'digital_marketing';
        }

        // 3. Fallback to product name
        $productName = strtolower(trim($task->product_name ?: ($task->project?->product_name ?: '')));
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
}
