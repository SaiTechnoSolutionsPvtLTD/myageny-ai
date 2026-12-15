<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\ProductionInitiation;
use App\Models\ProductionTask;
use App\Models\ProductionTaskStatus;
use App\Models\ProjectTimesheet;
use App\Models\User;
use App\Services\DataVisibilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductionTaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();
        $isCompanyAdmin = (bool) ($user && ($user->isCompanyAdmin() || $user->isSuperAdmin() || $user->hasAdminLikeRole()));

        $managedUsers = $user->managedUsers()->where('users.user_status', 'active')->orderBy('name')->get(['users.id', 'users.name']);
        $hasMappedUsers = $managedUsers->isNotEmpty();
        $accessibleUserIds = $isAdminLike
            ? null
            : ($hasMappedUsers
                ? array_unique(array_merge([$user->id], $managedUsers->pluck('id')->all()))
                : [$user->id]);

        $quickDate = trim((string) $request->query('quick_date', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $filterDate = trim((string) $request->query('filter_date', ''));

        // Handle quick_date presets if dates not explicitly passed
        if ($quickDate !== '' && $quickDate !== 'all' && $quickDate !== 'custom') {
            $now = Carbon::now();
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

        $baseQuery = ProductionTask::query()
            ->when(!$isAdminLike, function ($query) use ($accessibleUserIds, $user) {
                $query->where(function ($q) use ($accessibleUserIds, $user) {
                    $q->whereIn('assigned_to', $accessibleUserIds)
                      ->orWhere('created_by', $user->id);
                });
            })
            ->when($dateFrom !== '' && $dateTo !== '', function ($query) use ($dateFrom, $dateTo) {
                try {
                    $from = Carbon::parse($dateFrom)->startOfDay()->toDateString();
                    $to = Carbon::parse($dateTo)->endOfDay()->toDateString();
                    $query->whereBetween('task_date', [$from, $to]);
                } catch (\Throwable) {}
            })
            ->when($dateFrom !== '' && $dateTo === '', function ($query) use ($dateFrom) {
                try {
                    $query->whereDate('task_date', '>=', Carbon::parse($dateFrom)->toDateString());
                } catch (\Throwable) {}
            })
            ->when($dateFrom === '' && $dateTo !== '', function ($query) use ($dateTo) {
                try {
                    $query->whereDate('task_date', '<=', Carbon::parse($dateTo)->toDateString());
                } catch (\Throwable) {}
            })
            ->when($filterLeadId !== '', function ($query) use ($filterLeadId) {
                $query->where('lead_id', (int) $filterLeadId);
            })
            ->when($filterProjectId !== '', function ($query) use ($filterProjectId) {
                if ($filterProjectId === 'other' || $filterProjectId === 'other_tasks') {
                    $query->where(function ($q) {
                        $q->whereNull('production_initiation_id')
                          ->orWhere('product_name', 'Other Tasks')
                          ->orWhereHas('project', function ($pq) {
                              $pq->where('product_name', 'Other Tasks')
                                 ->orWhere('company_name', 'Other Tasks');
                          });
                    });
                } else {
                    $query->where('production_initiation_id', (int) $filterProjectId);
                }
            })
            ->when($filterUserId !== '', function ($query) use ($filterUserId) {
                $query->where('assigned_to', (int) $filterUserId);
            })
            ->when($filterStatus !== '', function ($query) use ($filterStatus) {
                $query->where('status', $filterStatus);
            });

        $deptUserMap = $this->getDepartmentUserIds();

        // Calculate department counts across all filtered tasks before department-specific filtering
        $deptCounts = [
            'all' => (clone $baseQuery)->count(),
            'development' => $this->countForDepartment(clone $baseQuery, 'development', $deptUserMap),
            'designing' => $this->countForDepartment(clone $baseQuery, 'designing', $deptUserMap),
            'digital_marketing' => $this->countForDepartment(clone $baseQuery, 'digital_marketing', $deptUserMap),
        ];

        // Filter tasks if department is explicitly selected
        if (in_array($filterDepartment, ['development', 'designing', 'digital_marketing'], true)) {
            $this->applyDepartmentFilter($baseQuery, $filterDepartment, $deptUserMap);
        }

        // Database-level group pagination by task_date + assigned_to
        $groupQuery = (clone $baseQuery)
            ->select('task_date', 'assigned_to', DB::raw('MAX(id) as max_id'))
            ->groupBy('task_date', 'assigned_to')
            ->orderByDesc('task_date')
            ->orderByDesc('max_id');

        $totalGroups = (clone $baseQuery)->select('task_date', 'assigned_to')->groupBy('task_date', 'assigned_to')->get()->count();

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;

        $pagedGroups = $groupQuery
            ->forPage($page, $perPage)
            ->get();

        if ($pagedGroups->isNotEmpty()) {
            $tasksForPage = (clone $baseQuery)
                ->where(function ($q) use ($pagedGroups) {
                    foreach ($pagedGroups as $g) {
                        $q->orWhere(function ($q2) use ($g) {
                            if (is_null($g->task_date)) {
                                $q2->whereNull('task_date')->where('assigned_to', $g->assigned_to);
                            } else {
                                $q2->whereDate('task_date', $g->task_date)->where('assigned_to', $g->assigned_to);
                            }
                        });
                    }
                })
                ->with([
                    'creator:id,name,email',
                    'assignedUser:id,name,email',
                    'assignedUser.roles:id,name',
                    'assignedUser.roles.department:id,name',
                    'lead:id,company_name,contact_name',
                    'project:id,product_name,company_name,department_id',
                    'project.department:id,name',
                ])
                ->latest('task_date')
                ->latest('id')
                ->get();

            $groupedByKeys = $tasksForPage->groupBy(function ($task) {
                return ($task->task_date ? $task->task_date->toDateString() : 'no_date') . '_' . $task->assigned_to;
            });

            $orderedGroups = collect();
            foreach ($pagedGroups as $g) {
                $dateStr = $g->task_date ? Carbon::parse($g->task_date)->toDateString() : 'no_date';
                $key = $dateStr . '_' . $g->assigned_to;
                if ($groupedByKeys->has($key)) {
                    $orderedGroups->push($groupedByKeys->get($key));
                }
            }
        } else {
            $orderedGroups = collect();
        }

        $paginatedGroups = new \Illuminate\Pagination\LengthAwarePaginator(
            $orderedGroups,
            $totalGroups,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $assignedProjects = $this->getAccessibleProjects($user);
        $uniqueLeads = $assignedProjects->groupBy('lead_id')->map(function ($projects) {
            $firstProj = $projects->first();
            $companyName = trim($firstProj->company_name ?: ($firstProj->lead?->company_name ?: ''));
            if (!$companyName) {
                $companyName = trim($firstProj->client_name ?: ($firstProj->lead?->contact_name ?: 'No Company'));
            }
            return [
                'lead_id' => $firstProj->lead_id,
                'company_name' => $companyName ?: 'No Company'
            ];
        })->values();

        $mappedTeamMembers = $this->getMappedTeamMembers($user);

        $hasActiveFilters = (!empty($quickDate) && !in_array($quickDate, ['all'], true))
            || !empty($dateFrom)
            || !empty($dateTo)
            || !empty($filterDate)
            || !empty($filterLeadId)
            || !empty($filterProjectId)
            || !empty($filterUserId)
            || !empty($filterStatus)
            || !empty($filterDepartment);

        $cutoffInfo = $this->getTaskCutoffInfo();

        $userDeptInfo = $this->resolveUserDepartment($user);
        $userDeptId = $userDeptInfo['id'];
        $userDeptName = $userDeptInfo['name'];

        $supportTaskProjects = $isCompanyAdmin
            ? $assignedProjects
                ->filter(function ($proj) {
                    $pName = strtolower(trim($proj->product_name ?? ''));
                    $cName = strtolower(trim($proj->company_name ?? ''));
                    return !in_array($pName, ['other tasks', 'other task'], true)
                        && !in_array($cName, ['other tasks', 'other task'], true);
                })
                ->map(function ($proj) {
                    $compName = trim($proj->resolved_company_name ?? ($proj->company_name ?: ($proj->lead?->company_name ?: ($proj->client_name ?: ($proj->lead?->contact_name ?: 'No Company')))));
                    $prodName = $proj->resolved_product_name ?? ($proj->product_name ?: ($proj->leadProduct?->product_name ?: 'Product'));
                    $proj->resolved_company_name = $compName;
                    $proj->resolved_product_name = $prodName;
                    $proj->department_name = $proj->department_name ?? ($proj->department?->name ?? 'General / Other');
                    $proj->resolved_department_id = (int) ($proj->resolved_department_id ?? ($proj->department_id ?? 0));
                    return $proj;
                })
                ->sortBy('resolved_company_name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
            : ProductionInitiation::query()
                ->select(['id', 'company_id', 'lead_id', 'department_id', 'lead_product_id', 'company_name', 'client_name', 'product_name', 'production_approval_status'])
                ->with(['lead:id,company_name,contact_name', 'leadProduct:id,product_name', 'department:id,name'])
                ->where(function ($q) {
                    $q->whereIn('production_approval_status', ['approval', 'approved'])
                      ->orWhereNull('production_approval_status')
                      ->orWhere('production_approval_status', '');
                })
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->whereRaw("LOWER(COALESCE(product_name, '')) NOT IN ('other tasks', 'other task')")
                ->whereRaw("LOWER(COALESCE(company_name, '')) NOT IN ('other tasks', 'other task')")
                ->latest('id')
                ->get()
                ->map(function ($proj) {
                    $compName = trim($proj->company_name ?: ($proj->lead?->company_name ?: ($proj->client_name ?: ($proj->lead?->contact_name ?: 'No Company'))));
                    $prodName = $proj->product_name ?: ($proj->leadProduct?->product_name ?: 'Product');
                    $proj->resolved_company_name = $compName;
                    $proj->resolved_product_name = $prodName;
                    $proj->department_name = $proj->department?->name ?? 'General / Other';
                    $proj->resolved_department_id = (int) ($proj->department_id ?? 0);
                    return $proj;
                })
                ->sortBy('resolved_company_name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();

        $supportTaskTeamMembers = $this->getSupportTaskTeamMembers($user);
        $kanbanStatuses = ProductionTaskStatus::forCompany($user->company_id);

        return view('pages.projects.tasks.index', [
            'groupedTasks' => $paginatedGroups,
            'kanbanStatuses' => $kanbanStatuses,
            'assignedProjects' => $assignedProjects,
            'uniqueLeads' => $uniqueLeads,
            'mappedTeamMembers' => $mappedTeamMembers,
            'supportTaskProjects' => $supportTaskProjects,
            'supportTaskTeamMembers' => $supportTaskTeamMembers,
            'userDepartmentName' => $userDeptName,
            'isAdminLike' => $isAdminLike,
            'isCompanyAdmin' => $isCompanyAdmin,
            'hasActiveFilters' => $hasActiveFilters,
            'isTaskCreationAllowed' => $cutoffInfo['is_allowed'],
            'cutoffInfo' => $cutoffInfo,
            'deptCounts' => $deptCounts,
            'filters' => [
                'quick_date' => $quickDate,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'filter_date' => $filterDate,
                'filter_lead_id' => $filterLeadId,
                'filter_project_id' => $filterProjectId,
                'filter_user_id' => $filterUserId,
                'filter_status' => $filterStatus,
                'filter_department' => $filterDepartment,
            ],
        ]);
    }

    public function create(): View|RedirectResponse
    {
        $user = auth()->user();

        if (! $this->isTaskCreationAllowed()) {
            return redirect()
                ->route('projects.tasks.index', ['open_support_task' => 1])
                ->with('error', 'Daily task creation window closed at 11:00 AM. You can create a Support Task instead.');
        }

        $assignedProjects = $this->getAccessibleProjects($user);

        $uniqueLeads = $assignedProjects->groupBy('lead_id')->map(function ($projects) {
            $firstProj = $projects->first();
            $companyName = trim($firstProj->company_name ?: ($firstProj->lead?->company_name ?: ''));
            if (!$companyName) {
                $companyName = trim($firstProj->client_name ?: ($firstProj->lead?->contact_name ?: 'No Company'));
            }
            return [
                'lead_id' => $firstProj->lead_id,
                'company_name' => $companyName ?: 'No Company'
            ];
        })->values();

        $assignedProjectsPayload = $assignedProjects->map(function ($project) {
            return [
                'id' => $project->id,
                'lead_id' => $project->lead_id,
                'allocated_user_ids' => $project->allocated_user_ids ?? [],
                'resolved_product_name' => $project->resolved_product_name ?? ($project->product_name ?: 'Product'),
                'resolved_company_name' => $project->resolved_company_name ?? 'No Company',
                'product_name' => $project->product_name ?: 'Product',
                'timesheet_delivery_date' => $project->timesheet_delivery_date ?? null,
            ];
        })->values();

        $mappedTeamMembers = $this->getMappedTeamMembers($user);
        $today = Carbon::today()->toDateString();
        $cutoffInfo = $this->getTaskCutoffInfo();

        return view('pages.projects.tasks.create', [
            'assignedProjects' => $assignedProjectsPayload,
            'uniqueLeads' => $uniqueLeads,
            'mappedTeamMembers' => $mappedTeamMembers,
            'today' => $today,
            'cutoffInfo' => $cutoffInfo,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        if (! $this->isTaskCreationAllowed()) {
            return redirect()
                ->route('projects.tasks.index')
                ->with('error', 'Daily task creation window closed at 11:00 AM. Tasks must be added and updated before 11:00 AM daily.');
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
            'tasks.*.lead_id.required' => 'Lead Name is mandatory for all task rows.',
            'tasks.*.production_initiation_id.required' => 'Product Name is mandatory for all task rows.',
            'tasks.*.task_description.required' => 'Task Description is mandatory for all task rows.',
            'tasks.*.task_description.min' => 'Task Description must be at least 30 characters for all task rows.',
            'tasks.*.attachments.*.max' => 'Each attached file must not exceed 25MB.',
        ]);

        $taskDate = Carbon::parse($validated['task_date'])->toDateString();
        $assignedUserId = (int) $validated['assigned_to_user_id'];
        $projectIds = collect($validated['tasks'])->pluck('production_initiation_id')->unique()->all();
        $projects = ProductionInitiation::whereIn('id', $projectIds)->get()->keyBy('id');

        // Prevent duplicate task creation if user double-clicks submit
        $taskSignature = md5(json_encode(collect($validated['tasks'])->map(function ($t) {
            return [
                'p' => $t['production_initiation_id'],
                'd' => trim((string) $t['task_description']),
            ];
        })->all()));
        $lockKey = "prod_task_store_lock_{$user->id}_{$assignedUserId}_{$taskDate}_{$taskSignature}";
        if (! cache()->add($lockKey, true, 5)) {
            return redirect()
                ->route('projects.tasks.index')
                ->with('warning', 'Task allocation is already being processed.');
        }

        DB::transaction(function () use ($validated, $user, $taskDate, $assignedUserId, $projects, $request) {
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

                ProductionTask::create([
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

                // Auto-create or sync pending ProjectTimesheet for the assigned team member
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
                } else {
                    if (empty(trim((string)$existingTimesheet->day_closing_update))) {
                        $existingTimesheet->update([
                            'day_closing_update' => "Assigned Task:\n" . $taskDesc,
                        ]);
                    }
                }
            }
        });

        return redirect()
            ->route('projects.tasks.index')
            ->with('success', 'Tasks created and assigned successfully.');
    }

    public function storeSupportTask(Request $request): JsonResponse|RedirectResponse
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
                    if ($request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'You are only allowed to assign support tasks to yourself or team members reporting under you.',
                        ], 403);
                    }
                    return redirect()->back()->with('error', 'You can only allocate tasks to yourself or team members reporting under you.');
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

        // Prevent duplicate support task creation if user double-clicks submit
        $stSignature = md5(implode(',', $assignedUserIds) . "_{$taskDate}_" . ($project?->id ?? '0') . "_{$taskDesc}");
        $lockKey = "prod_st_store_lock_{$user->id}_{$stSignature}";
        if (! cache()->add($lockKey, true, 5)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Support task allocation is already being processed.',
                ]);
            }
            return redirect()
                ->route('projects.tasks.index')
                ->with('warning', 'Support task allocation is already being processed.');
        }

        DB::transaction(function () use ($user, $project, $productName, $leadId, $taskDate, $taskDesc, $storedAttachments, $assignedUserIds, $deliveryDate) {
            foreach ($assignedUserIds as $assigneeId) {
                // 1. Create ProductionTask
                ProductionTask::create([
                    'company_id' => $user->company_id,
                    'created_by' => $user->id,
                    'assigned_to' => $assigneeId,
                    'task_date' => $taskDate,
                    'lead_id' => $leadId,
                    'production_initiation_id' => $project?->id,
                    'product_name' => $productName,
                    'task_description' => $taskDesc,
                    'attachments' => ! empty($storedAttachments) ? $storedAttachments : null,
                    'status' => 'pending',
                    'task_type' => 'support',
                ]);

                // 2. Auto-create or sync ProjectTimesheet for the assigned team member
                if ($project) {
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
            }
        });

        $count = count($assignedUserIds);
        $msg = "Support task created and allocated to {$count} team member(s) successfully.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return redirect()
            ->route('projects.tasks.index')
            ->with('success', $msg);
    }

    public function updateStatus(Request $request, ProductionTask $task): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();

        // Permission check: user must be assigned, creator, or admin
        if (!$isAdminLike && $task->assigned_to !== $user->id && $task->created_by !== $user->id) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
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

        $task->update([
            'status' => $validated['status'],
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Task status updated successfully.',
                'status' => $task->status,
            ]);
        }

        return redirect()->back()->with('success', 'Task status updated successfully.');
    }

    public function storeStatus(Request $request): JsonResponse
    {
        $user = auth()->user();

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
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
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

    public function updateKanbanStatus(Request $request, ProductionTaskStatus $taskStatus): JsonResponse
    {
        $user = auth()->user();
        if ($user->company_id !== null && $taskStatus->company_id !== null && (int) $taskStatus->company_id !== (int) $user->company_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'name' => ['sometimes', 'required', 'string', 'max:60'],
        ]);

        $updates = [];
        if (isset($validated['color'])) {
            $updates['color'] = strtolower($validated['color']);
        }
        if (isset($validated['name']) && !$taskStatus->is_default) {
            $updates['name'] = trim($validated['name']);
        }

        if (!empty($updates)) {
            $taskStatus->update($updates);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kanban status updated successfully.',
            'status' => $taskStatus->fresh(),
        ]);
    }

    public function destroyStatus(Request $request, ProductionTaskStatus $taskStatus): JsonResponse
    {
        $user = auth()->user();
        if ($user->company_id !== null && $taskStatus->company_id !== null && (int) $taskStatus->company_id !== (int) $user->company_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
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

    public function reorderStatuses(Request $request): JsonResponse
    {
        $user = auth()->user();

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

    public function destroy(ProductionTask $task): RedirectResponse
    {
        $user = auth()->user();
        $isAdminLike = $user->hasAdminLikeRole();

        if (!$isAdminLike && $task->created_by !== $user->id) {
            abort(403, 'Unauthorized to delete this task.');
        }

        $task->delete();

        return redirect()
            ->route('projects.tasks.index')
            ->with('success', 'Task deleted successfully.');
    }

    private function getAccessibleProjects(User $user): Collection
    {
        $isDevProjectCoordinator = $user->isDevelopmentProjectCoordinator();
        $isSuperOrCompanyAdmin = $user->isSuperAdmin() || $user->isCompanyAdmin() || $user->hasAdminLikeRole();

        $selectCols = [
            'id', 'company_id', 'lead_id', 'department_id', 'lead_product_id',
            'company_name', 'client_name', 'product_name', 'production_approval_status',
            'project_allocated_employee_user_ids', 'project_allocated_tl_user_ids',
            'tl_employee_allocations', 'ovp_allocated_to', 'project_delivery_date'
        ];
        $withRelations = ['lead:id,company_name,contact_name', 'leadProduct:id,product_name', 'department:id,name'];

        if ($isSuperOrCompanyAdmin) {
            $projects = ProductionInitiation::query()
                ->select($selectCols)
                ->with($withRelations)
                ->whereIn('production_approval_status', ['approval', 'approved'])
                ->latest('id')
                ->get();
        } elseif ($isDevProjectCoordinator) {
            // Project Coordinator: Show all development projects
            $devDeptIds = \App\Models\Department::whereRaw('LOWER(name) LIKE ?', ['%develop%'])
                ->orWhereRaw('LOWER(name) LIKE ?', ['%software%'])
                ->orWhereRaw('LOWER(name) LIKE ?', ['%web%'])
                ->orWhereRaw('LOWER(name) LIKE ?', ['%app%'])
                ->pluck('id')
                ->toArray();

            $projects = ProductionInitiation::query()
                ->select($selectCols)
                ->with($withRelations)
                ->whereIn('production_approval_status', ['approval', 'approved'])
                ->where(function ($q) use ($devDeptIds) {
                    if (!empty($devDeptIds)) {
                        $q->whereIn('department_id', $devDeptIds)
                          ->orWhereHas('department', function ($dq) {
                              $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%'])
                                 ->orWhereRaw('LOWER(name) LIKE ?', ['%software%'])
                                 ->orWhereRaw('LOWER(name) LIKE ?', ['%web%'])
                                 ->orWhereRaw('LOWER(name) LIKE ?', ['%app%']);
                          });
                    } else {
                        $q->whereHas('department', function ($dq) {
                            $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%'])
                               ->orWhereRaw('LOWER(name) LIKE ?', ['%software%'])
                               ->orWhereRaw('LOWER(name) LIKE ?', ['%web%'])
                               ->orWhereRaw('LOWER(name) LIKE ?', ['%app%']);
                        });
                    }
                })
                ->latest('id')
                ->get();

            // Fallback: if no department tagged, get all approved production projects
            if ($projects->isEmpty()) {
                $projects = ProductionInitiation::query()
                    ->select($selectCols)
                    ->with($withRelations)
                    ->whereIn('production_approval_status', ['approval', 'approved'])
                    ->latest('id')
                    ->get();
            }
        } else {
            // Testing TL and other TLs/Users: Only projects allocated to them or their managed team members
            $visibility = app(DataVisibilityService::class);
            $mappedIds = $visibility->descendantUserIds($user);
            $directManagedIds = $user->managedUsers()->pluck('users.id');
            $allAccessibleIds = $mappedIds->merge($directManagedIds)->push($user->id)->unique()->filter()->map(fn($id) => (int)$id)->values()->all();

            $projects = ProductionInitiation::query()
                ->select($selectCols)
                ->with($withRelations)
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
                        $tq->whereIn('assigned_to', $allAccessibleIds)
                           ->orWhereIn('created_by', $allAccessibleIds);
                    })
                    ->orWhereHas('timesheets', function ($tq) use ($allAccessibleIds) {
                        $tq->whereIn('user_id', $allAccessibleIds);
                    });
                })
                ->latest('id')
                ->get();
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
                        $tl = $a['tl_user_id'] ?? (is_numeric($key) ? (int)$key : null);
                        $emps = $a['employee_user_ids'] ?? [];
                        return array_merge([$tl], is_array($emps) ? $emps : []);
                    }
                    return is_numeric($key) ? [(int)$key] : [];
                }))
                ->push($project->ovp_allocated_to)
                ->filter()
                ->map(fn($id) => (int) $id)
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

        if ($user->hasAdminLikeRole() || $user->isDevelopmentProjectCoordinator()) {
            return User::where('is_active', true)
                ->where('user_status', 'active')
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->tap($prodScope)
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
            ->tap($prodScope)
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

        $prodScope = function ($query) {
            $query->where(function ($q) {
                $q->whereHas('roles.department', function ($dq) {
                    $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%design%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%digital%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
                })
                ->orWhereHas('employeeOnboarding.department', function ($dq) {
                    $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%design%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%digital%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
                })
                ->orWhereHas('internJoiningForm.department', function ($dq) {
                    $dq->whereRaw('LOWER(name) LIKE ?', ['%develop%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%design%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%digital%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%marketing%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%dm%']);
                })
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

        if ($user->hasAdminLikeRole() || $user->isDevelopmentProjectCoordinator()) {
            $members = User::where('is_active', true)
                ->where('user_status', 'active')
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id))
                ->tap($prodScope)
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
     * Cache department user mappings.
     */
    protected function getDepartmentUserIds(): array
    {
        return cache()->remember('tasks_department_user_ids', 120, function () {
            $users = User::with(['roles:id,name,department_id', 'roles.department:id,name'])->get(['id']);
            $map = [
                'development' => [],
                'designing' => [],
                'digital_marketing' => [],
                'all_specialized' => [],
            ];
            foreach ($users as $u) {
                $depts = $u->roles->map(fn($r) => strtolower(trim($r->department?->name ?? '')))->filter()->all();
                foreach ($depts as $deptName) {
                    if (str_contains($deptName, 'develop') || str_contains($deptName, 'software') || str_contains($deptName, 'web') || str_contains($deptName, 'app')) {
                        $map['development'][] = $u->id;
                        $map['all_specialized'][] = $u->id;
                        break;
                    }
                    if (str_contains($deptName, 'design') || str_contains($deptName, 'video')) {
                        $map['designing'][] = $u->id;
                        $map['all_specialized'][] = $u->id;
                        break;
                    }
                    if (str_contains($deptName, 'digital') || str_contains($deptName, 'marketing') || str_contains($deptName, 'dm') || str_contains($deptName, 'smm') || str_contains($deptName, 'seo')) {
                        $map['digital_marketing'][] = $u->id;
                        $map['all_specialized'][] = $u->id;
                        break;
                    }
                }
            }
            return $map;
        });
    }

    /**
     * Apply department filter to query.
     */
    protected function applyDepartmentFilter($query, string $deptSlug, array $deptUserMap): void
    {
        $query->where(function ($q) use ($deptSlug, $deptUserMap) {
            $uids = $deptUserMap[$deptSlug] ?? [];
            if (!empty($uids)) {
                $q->whereIn('assigned_to', $uids);
            }

            $allSpecialized = $deptUserMap['all_specialized'] ?? [];
            $q->orWhere(function ($fallbackQ) use ($deptSlug, $allSpecialized) {
                if (!empty($allSpecialized)) {
                    $fallbackQ->whereNotIn('assigned_to', $allSpecialized);
                }
                if ($deptSlug === 'development') {
                    $fallbackQ->where(function ($sub) {
                        $sub->whereHas('project', function ($pq) {
                            $pq->where('department_id', 1)
                               ->orWhereHas('department', fn($dq) => $dq->whereRaw("LOWER(name) LIKE '%develop%' OR LOWER(name) LIKE '%software%' OR LOWER(name) LIKE '%web%' OR LOWER(name) LIKE '%app%'"));
                        })->orWhereRaw("LOWER(product_name) LIKE '%develop%' OR LOWER(product_name) LIKE '%website%' OR LOWER(product_name) LIKE '%app%' OR LOWER(product_name) LIKE '%software%'");
                    });
                } elseif ($deptSlug === 'designing') {
                    $fallbackQ->where(function ($sub) {
                        $sub->whereHas('project', function ($pq) {
                            $pq->where('department_id', 2)
                               ->orWhereHas('department', fn($dq) => $dq->whereRaw("LOWER(name) LIKE '%design%' OR LOWER(name) LIKE '%video%'"));
                        })->orWhereRaw("LOWER(product_name) LIKE '%design%' OR LOWER(product_name) LIKE '%poster%' OR LOWER(product_name) LIKE '%logo%' OR LOWER(product_name) LIKE '%video%' OR LOWER(product_name) LIKE '%creative%'");
                    });
                } elseif ($deptSlug === 'digital_marketing') {
                    $fallbackQ->where(function ($sub) {
                        $sub->whereHas('project', function ($pq) {
                            $pq->where('department_id', 3)
                               ->orWhereHas('department', fn($dq) => $dq->whereRaw("LOWER(name) LIKE '%digital%' OR LOWER(name) LIKE '%marketing%' OR LOWER(name) LIKE '%dm%' OR LOWER(name) LIKE '%smm%' OR LOWER(name) LIKE '%seo%'"));
                        })->orWhereRaw("LOWER(product_name) LIKE '%seo%' OR LOWER(product_name) LIKE '%social media%' OR LOWER(product_name) LIKE '%smm%' OR LOWER(product_name) LIKE '%campaign%' OR LOWER(product_name) LIKE '%marketing%'");
                    });
                }
            });
        });
    }

    /**
     * Count tasks for a department.
     */
    protected function countForDepartment($query, string $deptSlug, array $deptUserMap): int
    {
        $this->applyDepartmentFilter($query, $deptSlug, $deptUserMap);
        return $query->count();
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

