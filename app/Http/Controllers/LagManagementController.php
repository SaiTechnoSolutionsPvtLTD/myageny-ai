<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchShift;
use App\Models\DailyAttendance;
use App\Models\Lead;
use App\Models\LeadMeeting;
use App\Models\LeadProduct;
use App\Models\LeadReminder;
use App\Models\LeadStatus;
use App\Models\LeaveRequest;
use App\Models\PermissionRequest;
use App\Models\ProductionInitiation;
use App\Models\ProjectTimesheet;
use App\Services\DataVisibilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LagManagementController extends Controller
{
    public function __construct(private readonly DataVisibilityService $visibility) {}

    public function index(Request $request): View
    {
        $companyId = $this->visibility->companyIdFor();
        $visibleUserIds = $this->visibility->visibleUserIds();

        $category = (string) $request->input('category', 'all');
        $severity = (string) $request->input('severity', 'all');
        $assignedTo = $request->filled('assigned_to') ? (int) $request->input('assigned_to') : null;
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $search = trim((string) $request->input('search', ''));

        $allLags = $this->collectAllLags($companyId, $visibleUserIds, $branchId, $assignedTo);

        // Summary counts before category/severity/search filters (reflecting branch & user scope)
        $currentMonthKey = Carbon::today()->format('Y-m');
        $currentMonthLeaves = $allLags->where('category', 'candidates_leave')->where('month_key', $currentMonthKey);
        $currentMonthPermissions = $allLags->where('category', 'employee_permission')->where('month_key', $currentMonthKey);

        $lateAttendanceRows = $this->collectLateAttendanceRows($companyId, $visibleUserIds, $branchId, $assignedTo);
        $leaveMatrixRows = $this->collectLeaveMatrixRows($companyId, $visibleUserIds, $branchId, $assignedTo);
        $permissionMatrixRows = $this->collectPermissionMatrixRows($companyId, $visibleUserIds, $branchId, $assignedTo);
        $outstandingItems = $this->collectOutstandingProductItems($companyId, $visibleUserIds, $branchId, $assignedTo);
        $totalOutstandingAmount = round((float) $outstandingItems->sum('outstanding_amount'), 2);

        $currentYear = (int) Carbon::today()->year;
        $currentMonthNum = (int) Carbon::today()->month;
        $currentYearLateRows = $lateAttendanceRows->where('year', $currentYear)->values();
        $thisMonthLateTotal = (int) $currentYearLateRows->sum(fn($r) => $r['months'][$currentMonthNum] ?? 0);
        $thisYearLateTotal = (int) $currentYearLateRows->sum('total');

        $currentYearLeaveRows = $leaveMatrixRows->where('year', $currentYear)->values();
        $currentYearPermRows = $permissionMatrixRows->where('year', $currentYear)->values();

        $summary = [
            'total'                    => $allLags->whereNotIn('category', ['candidates_leave', 'employee_permission'])->count()
                                          + $currentMonthLeaves->count()
                                          + $currentMonthPermissions->count()
                                          + $thisYearLateTotal,
            'critical'                 => $allLags->where('severity', 'critical')->count(),
            'overdue'                  => $allLags->where('severity', 'overdue')->count(),
            'today'                    => $allLags->where('severity', 'today')->count(),
            'reminder_overdue'         => $allLags->where('category', 'reminder_overdue')->count(),
            'first_contact'            => $allLags->where('category', 'first_contact')->count(),
            'meeting_overdue'          => $allLags->where('category', 'meeting_overdue')->count(),
            'welcome_call'             => $allLags->where('category', 'welcome_call')->count(),
            'timesheet_pending'        => $allLags->where('category', 'timesheet_pending')->count(),
            'candidates_leave'         => $currentMonthLeaves->count(),
            'employee_permission'      => $currentMonthPermissions->count(),
            'employee_late_attendance' => $thisYearLateTotal,
        ];

        $cards = [
            'reminder_overdue'  => $this->buildCardPayload('Reminder Overdue', 'Overdue & due-today CRM reminders', '#f59e0b', $allLags->where('category', 'reminder_overdue')),
            'first_contact'     => $this->buildCardPayload('First Contact Lag', 'New leads with no reminder or meeting yet', '#2563eb', $allLags->where('category', 'first_contact')),
            'meeting_overdue'   => $this->buildCardPayload('Meeting Overdue', 'Scheduled meetings past due time', '#dc2626', $allLags->where('category', 'meeting_overdue')),
            'welcome_call'      => $this->buildCardPayload('Welcome Call Pending', 'OVP / Welcome call not yet completed', '#0d9488', $allLags->where('category', 'welcome_call')),
            'timesheet_pending' => $this->buildCardPayload('Timesheet Pending', 'Pending & ongoing project timesheets', '#7c3aed', $allLags->where('category', 'timesheet_pending')),
            'candidates_leave'  => array_merge(
                $this->buildCardPayload('Employees Leave', 'More than 1 leave taken per month', '#db2777', $currentMonthLeaves),
                ['items' => $leaveMatrixRows->values()->all()]
            ),
            'employee_permission' => array_merge(
                $this->buildCardPayload('Employee Permission', 'More than 3 permissions taken per month', '#0284c7', $currentMonthPermissions),
                ['items' => $permissionMatrixRows->values()->all()]
            ),
            'employee_late_attendance' => [
                'title'    => 'Employee Late Attendance',
                'note'     => 'Month-wise late login count per employee',
                'accent'   => '#ea580c',
                'total'    => $thisYearLateTotal,
                'critical' => $currentYearLateRows->where('total', '>=', 3)->count(),
                'overdue'  => $thisMonthLateTotal,
                'today'    => $currentYearLateRows->count(),
                'items'    => $lateAttendanceRows->values()->all(),
            ],
            'outstanding_amount' => [
                'title'         => 'Outstanding Amount',
                'note'          => 'Converted products pending balance',
                'accent'        => '#059669',
                'total'         => $outstandingItems->count(),
                'display_value' => '₹' . number_format($totalOutstandingAmount, 0),
                'unit_label'    => $outstandingItems->count() . ' Products',
                'critical'      => $outstandingItems->where('severity', 'critical')->count(),
                'overdue'       => $outstandingItems->where('severity', 'overdue')->count(),
                'today'         => $outstandingItems->where('severity', 'today')->count(),
                'items'         => $outstandingItems->values()->all(),
            ],
        ];

        // Employee-wise breakdown (top 8)
        $employeeBreakdown = $allLags
            ->groupBy(fn($item) => $item['owner_name'] ?: 'Unassigned')
            ->map(function (Collection $items, string $name) {
                return [
                    'name'     => $name,
                    'total'    => $items->count(),
                    'critical' => $items->where('severity', 'critical')->count(),
                    'overdue'  => $items->where('severity', 'overdue')->count(),
                    'today'    => $items->where('severity', 'today')->count(),
                ];
            })
            ->sortByDesc('total')
            ->take(8)
            ->values();

        $filtered = $allLags;

        if ($category !== 'all') {
            $filtered = $filtered->where('category', $category);
        }

        if ($severity !== 'all') {
            $filtered = $filtered->where('severity', $severity);
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = $filtered->filter(function ($item) use ($needle) {
                return str_contains(mb_strtolower((string) ($item['title'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($item['subtitle'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($item['owner_name'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($item['type_label'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($item['branch_name'] ?? '')), $needle);
            });
        }

        $sorted = $filtered->sortByDesc('lag_days')->values();

        $perPage = (int) $request->input('per_page', 20);
        if ($perPage < 1 || $perPage > 100) {
            $perPage = 20;
        }
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $paginatedLags = new LengthAwarePaginator(
            $sorted->slice(($currentPage - 1) * $perPage, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $branchesQuery = Branch::query()->orderBy('name');
        if ($companyId) {
            $branchesQuery->where('company_id', $companyId);
        }
        $branches = $branchesQuery->get(['id', 'name']);

        $users = $this->visibility->visibleAssignableUsers();

        return view('pages.lag-management.index', compact(
            'paginatedLags',
            'summary',
            'cards',
            'employeeBreakdown',
            'branches',
            'users',
            'category',
            'severity',
            'assignedTo',
            'branchId',
            'search'
        ));
    }

    public function quickResolve(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'source_type' => 'required|string|in:lead_reminder,hrms_task,production_task',
            'source_id'   => 'required|integer|min:1',
        ]);

        $companyId = $this->visibility->companyIdFor();
        $visibleUserIds = $this->visibility->visibleUserIds();

        if ($validated['source_type'] === 'lead_reminder') {
            $reminder = LeadReminder::with('lead')->findOrFail($validated['source_id']);
            if ($companyId && $reminder->lead && (int) $reminder->lead->company_id !== $companyId) {
                abort(403);
            }
            if ($visibleUserIds !== null && !in_array((int) $reminder->user_id, $visibleUserIds, true)) {
                abort(403);
            }
            $reminder->update([
                'is_completed' => true,
                'completed_at' => now(),
            ]);
        } elseif ($validated['source_type'] === 'hrms_task') {
            $task = HrmsTask::findOrFail($validated['source_id']);
            if ($companyId && (int) $task->company_id !== $companyId) {
                abort(403);
            }
            if ($visibleUserIds !== null && !in_array((int) $task->user_id, $visibleUserIds, true)) {
                abort(403);
            }
            $task->update(['status' => 'completed']);
        } elseif ($validated['source_type'] === 'production_task') {
            $task = ProductionTask::findOrFail($validated['source_id']);
            if ($companyId && (int) $task->company_id !== $companyId) {
                abort(403);
            }
            if ($visibleUserIds !== null && !in_array((int) $task->assigned_to, $visibleUserIds, true)) {
                abort(403);
            }
            $task->update(['status' => 'completed']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Task marked as completed.',
        ]);
    }

    private function collectAllLags(?int $companyId, ?array $visibleUserIds, ?int $branchId, ?int $assignedTo): Collection
    {
        $today = Carbon::today();
        $items = collect();

        // 1. Lead Reminders (Today / Overdue Follow-ups)
        $remindersQuery = LeadReminder::query()
            ->with(['lead.branch', 'user'])
            ->where('is_completed', false)
            ->whereDate('remind_at', '<=', $today);

        if ($companyId) {
            $remindersQuery->whereHas('lead', fn($q) => $q->where('company_id', $companyId));
        }
        if ($branchId) {
            $remindersQuery->whereHas('lead', fn($q) => $q->where('branch_id', $branchId));
        }
        if ($visibleUserIds !== null) {
            $remindersQuery->whereIn('user_id', $visibleUserIds);
        }
        if ($assignedTo) {
            $remindersQuery->where('user_id', $assignedTo);
        }

        foreach ($remindersQuery->limit(300)->get() as $rem) {
            $dueDate = $rem->remind_at ? Carbon::parse($rem->remind_at)->startOfDay() : $today;
            $lagDays = max(0, (int) $dueDate->diffInDays($today, false));
            $items->push([
                'category'       => 'reminder_overdue',
                'type_label'     => 'Reminder Overdue',
                'title'          => $rem->title ?: ('Follow-up: ' . ($rem->lead?->company_name ?: $rem->lead?->contact_name ?: 'Lead #' . $rem->lead_id)),
                'subtitle'       => trim(($rem->lead?->company_name ?: $rem->lead?->contact_name ?: '') . ($rem->description ? ' — ' . $rem->description : '')),
                'owner_name'     => $rem->user?->name ?: 'Unassigned',
                'branch_name'    => $rem->lead?->branch?->name ?: '-',
                'due_date'       => $dueDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => $rem->lead_id ? url('/leads/' . $rem->lead_id) : url('/crm-tasks'),
                'can_resolve'    => true,
                'source_type'    => 'lead_reminder',
                'source_id'      => $rem->id,
            ]);
        }

        // 2. First Contact Lag (New leads with no reminders or meetings yet)
        $newStatusIds = LeadStatus::query()
            ->whereRaw('LOWER(name) = ?', ['new'])
            ->pluck('id')
            ->all();

        $firstContactQuery = Lead::query()
            ->with(['branch', 'assignedTo', 'leadSource'])
            ->where(function ($q) use ($newStatusIds) {
                $q->whereRaw('LOWER(lead_status) = ?', ['new']);
                if (! empty($newStatusIds)) {
                    $q->orWhereIn('lead_status_id', $newStatusIds);
                }
            })
            ->whereDoesntHave('reminders')
            ->whereDoesntHave('meetings');

        if ($companyId) {
            $firstContactQuery->where('company_id', $companyId);
        }
        if ($branchId) {
            $firstContactQuery->where('branch_id', $branchId);
        }
        if ($visibleUserIds !== null) {
            $firstContactQuery->whereIn('assigned_to', $visibleUserIds);
        }
        if ($assignedTo) {
            $firstContactQuery->where('assigned_to', $assignedTo);
        }

        foreach ($firstContactQuery->limit(300)->get() as $lead) {
            $refDate = $lead->lead_date
                ? Carbon::parse($lead->lead_date)->startOfDay()
                : Carbon::parse($lead->created_at)->startOfDay();
            $lagDays = max(0, (int) $refDate->diffInDays($today, false));
            $items->push([
                'category'       => 'first_contact',
                'type_label'     => 'First Contact Lag',
                'title'          => $lead->company_name ?: $lead->contact_name ?: ('Lead #' . $lead->id),
                'subtitle'       => trim(($lead->contact_name ?: '') . ($lead->mobile_number ? ' | ' . $lead->mobile_number : '') . ($lead->leadSource?->name ? ' | ' . $lead->leadSource->name : '')),
                'owner_name'     => $lead->assignedTo?->name ?: 'Unassigned',
                'branch_name'    => $lead->branch?->name ?: '-',
                'due_date'       => $refDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/leads/' . $lead->id),
                'can_resolve'    => false,
                'source_type'    => 'first_contact',
                'source_id'      => $lead->id,
            ]);
        }

        // 3. Meeting Overdue (Scheduled / In-progress meetings past due time)
        $meetingQuery = LeadMeeting::query()
            ->with(['lead.branch', 'lead.assignedTo', 'creator'])
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now());

        if ($companyId) {
            $meetingQuery->where('company_id', $companyId);
        }
        if ($branchId) {
            $meetingQuery->whereHas('lead', fn($lq) => $lq->where('branch_id', $branchId));
        }
        if ($visibleUserIds !== null) {
            $meetingQuery->where(function ($q) use ($visibleUserIds) {
                $q->whereIn('created_by', $visibleUserIds)
                  ->orWhereHas('lead', fn($lq) => $lq->whereIn('assigned_to', $visibleUserIds));
            });
        }
        if ($assignedTo) {
            $meetingQuery->where(function ($q) use ($assignedTo) {
                $q->where('created_by', $assignedTo)
                  ->orWhereHas('lead', fn($lq) => $lq->where('assigned_to', $assignedTo));
            });
        }

        foreach ($meetingQuery->limit(300)->get() as $meeting) {
            $dueDate = Carbon::parse($meeting->scheduled_at)->startOfDay();
            $lagDays = max(0, (int) $dueDate->diffInDays($today, false));
            $items->push([
                'category'       => 'meeting_overdue',
                'type_label'     => 'Meeting Overdue',
                'title'          => $meeting->title ?: ('Meeting: ' . ($meeting->lead?->company_name ?: $meeting->lead?->contact_name ?: 'Lead #' . $meeting->lead_id)),
                'subtitle'       => trim(($meeting->lead?->company_name ?: $meeting->lead?->contact_name ?: '') . ' | ' . Carbon::parse($meeting->scheduled_at)->format('d-m-Y h:i A') . ' | Status: ' . ucfirst(str_replace('_', ' ', (string) $meeting->status))),
                'owner_name'     => $meeting->creator?->name ?: ($meeting->lead?->assignedTo?->name ?: 'Unassigned'),
                'branch_name'    => $meeting->lead?->branch?->name ?: '-',
                'due_date'       => Carbon::parse($meeting->scheduled_at)->format('d-m-Y h:i A'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => $meeting->lead_id ? url('/leads/' . $meeting->lead_id) : url('/leads'),
                'can_resolve'    => false,
                'source_type'    => 'lead_meeting',
                'source_id'      => $meeting->id,
            ]);
        }

        // 4. Welcome Call / OVP Pending
        $welcomeQuery = ProductionInitiation::query()
            ->with(['lead.branch', 'ovpAllocatedTo'])
            ->whereIn('status', ['ovp_pending', 'initiated', 'pending']);

        if ($companyId) {
            $welcomeQuery->where('company_id', $companyId);
        }
        if ($branchId) {
            $welcomeQuery->whereHas('lead', fn($lq) => $lq->where('branch_id', $branchId));
        }
        if ($visibleUserIds !== null) {
            $welcomeQuery->where(function ($q) use ($visibleUserIds) {
                $q->whereIn('ovp_allocated_to', $visibleUserIds)
                  ->orWhereHas('lead', function ($lq) use ($visibleUserIds) {
                      $lq->whereIn('customer_support_executive_id', $visibleUserIds)
                         ->orWhereIn('customer_support_tl_id', $visibleUserIds)
                         ->orWhereIn('assigned_to', $visibleUserIds);
                  });
            });
        }
        if ($assignedTo) {
            $welcomeQuery->where(function ($q) use ($assignedTo) {
                $q->where('ovp_allocated_to', $assignedTo)
                  ->orWhereHas('lead', fn($lq) => $lq->where('customer_support_executive_id', $assignedTo));
            });
        }

        foreach ($welcomeQuery->limit(300)->get() as $pi) {
            $refDate = $pi->welcome_call_date
                ? Carbon::parse($pi->welcome_call_date)->startOfDay()
                : Carbon::parse($pi->created_at)->startOfDay();
            $lagDays = max(0, (int) $refDate->diffInDays($today, false));
            $items->push([
                'category'       => 'welcome_call',
                'type_label'     => 'Welcome Call Pending',
                'title'          => ($pi->company_name ?: $pi->client_name ?: 'Client #' . $pi->lead_id) . ' — ' . ($pi->product_name ?: 'Product'),
                'subtitle'       => 'Status: ' . ucfirst(str_replace('_', ' ', (string) $pi->status)) . ($pi->welcome_call_date ? ' | Scheduled: ' . Carbon::parse($pi->welcome_call_date)->format('d-m-Y') : ' | Call not scheduled'),
                'owner_name'     => $pi->ovpAllocatedTo?->name ?: 'CST / OVP Unallocated',
                'branch_name'    => $pi->lead?->branch?->name ?: '-',
                'due_date'       => $refDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/ovp-module'),
                'can_resolve'    => false,
                'source_type'    => 'production_initiation',
                'source_id'      => $pi->id,
            ]);
        }

        // 5. Timesheet Pending
        $timesheetQuery = ProjectTimesheet::query()
            ->with(['project.lead.branch', 'user.branch'])
            ->whereDate('timesheet_date', '<=', $today)
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhereNotIn('status', ['completed']);
            });

        if ($companyId) {
            $timesheetQuery->where('company_id', $companyId);
        }
        if ($visibleUserIds !== null) {
            $timesheetQuery->whereIn('user_id', $visibleUserIds);
        }
        if ($assignedTo) {
            $timesheetQuery->where('user_id', $assignedTo);
        }
        if ($branchId) {
            $timesheetQuery->where(function ($q) use ($branchId) {
                $q->whereHas('project.lead', fn($lq) => $lq->where('branch_id', $branchId))
                  ->orWhereHas('user', fn($uq) => $uq->where('branch_id', $branchId));
            });
        }

        foreach ($timesheetQuery->limit(300)->get() as $ts) {
            $dueDate = $ts->timesheet_date ? Carbon::parse($ts->timesheet_date)->startOfDay() : $today;
            $lagDays = max(0, (int) $dueDate->diffInDays($today, false));
            $items->push([
                'category'       => 'timesheet_pending',
                'type_label'     => 'Timesheet Pending',
                'title'          => ($ts->project?->company_name ?: $ts->project?->client_name ?: 'Project #' . $ts->production_initiation_id) . ' — ' . ($ts->project?->product_name ?: 'Timesheet'),
                'subtitle'       => 'Status: ' . ucfirst((string) ($ts->status ?: 'pending')) . ($ts->day_closing_update ? ' | ' . $ts->day_closing_update : ''),
                'owner_name'     => $ts->user?->name ?: 'Unassigned',
                'branch_name'    => $ts->project?->lead?->branch?->name ?: ($ts->user?->branch?->name ?: '-'),
                'due_date'       => $dueDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/projects/timesheets'),
                'can_resolve'    => false,
                'source_type'    => 'project_timesheet',
                'source_id'      => $ts->id,
            ]);
        }

        // 6. Candidates Leave (> 1 leave per month, last 12 months for modal filter)
        $leaveStartFrom = $today->copy()->subMonths(11)->startOfMonth();
        $leaveQuery = LeaveRequest::query()
            ->with(['user.branch', 'leaveType'])
            ->where('status', '!=', LeaveRequest::STATUS_REJECTED)
            ->whereNotNull('start_date')
            ->whereDate('start_date', '>=', $leaveStartFrom);

        if ($companyId) {
            $leaveQuery->where('company_id', $companyId);
        }
        if ($visibleUserIds !== null) {
            $leaveQuery->whereIn('user_id', $visibleUserIds);
        }
        if ($assignedTo) {
            $leaveQuery->where('user_id', $assignedTo);
        }
        if ($branchId) {
            $leaveQuery->whereHas('user', fn($uq) => $uq->where('branch_id', $branchId));
        }

        $groupedLeaves = $leaveQuery->get()->groupBy(function ($lr) {
            return Carbon::parse($lr->start_date)->format('Y-m') . '|' . $lr->user_id;
        });

        foreach ($groupedLeaves as $groupKey => $userLeaves) {
            $totalDays = (float) $userLeaves->sum('total_days');
            $leaveCount = $userLeaves->count();
            if ($totalDays <= 1 && $leaveCount <= 1) {
                continue;
            }

            [$monthKey, $userId] = explode('|', $groupKey, 2);
            $monthCarbon = Carbon::createFromFormat('Y-m', $monthKey);
            $first = $userLeaves->first();
            $candidateName = $first->user?->name ?: ('User #' . $userId);
            $branchName = $first->user?->branch?->name ?: '-';
            $details = $userLeaves->map(function ($lr) {
                $d = $lr->start_date ? Carbon::parse($lr->start_date)->format('d-m-Y') : '-';
                $days = rtrim(rtrim(number_format((float) $lr->total_days, 1), '0'), '.');
                $type = $lr->leaveType?->name ?: 'Leave';
                return "{$d} ({$days}d {$type} - " . ucfirst((string) $lr->status) . ")";
            })->implode(', ');

            $excessDays = max(1, (int) ceil($totalDays));
            $items->push([
                'category'       => 'candidates_leave',
                'month_key'      => $monthKey,
                'type_label'     => 'Employees Leave',
                'title'          => $candidateName . ' — ' . rtrim(rtrim(number_format($totalDays, 1), '0'), '.') . ' Days (' . $leaveCount . ' Requests)',
                'subtitle'       => $details,
                'owner_name'     => $candidateName,
                'branch_name'    => $branchName,
                'due_date'       => $monthCarbon->format('M Y'),
                'lag_days'       => $excessDays,
                'severity'       => $this->resolveSeverity($excessDays),
                'action_url'     => url('/leave-requests'),
                'can_resolve'    => false,
                'source_type'    => 'candidates_leave',
                'source_id'      => (int) $userId,
            ]);
        }

        // 7. Employee Permission (> 3 permissions per month, last 12 months for modal filter)
        $permQuery = PermissionRequest::query()
            ->with(['user.branch'])
            ->where('status', '!=', PermissionRequest::STATUS_REJECTED)
            ->whereNotNull('permission_date')
            ->whereDate('permission_date', '>=', $leaveStartFrom);

        if ($companyId) {
            $permQuery->where('company_id', $companyId);
        }
        if ($visibleUserIds !== null) {
            $permQuery->whereIn('user_id', $visibleUserIds);
        }
        if ($assignedTo) {
            $permQuery->where('user_id', $assignedTo);
        }
        if ($branchId) {
            $permQuery->whereHas('user', fn($uq) => $uq->where('branch_id', $branchId));
        }

        $groupedPermissions = $permQuery->get()->groupBy(function ($pr) {
            return Carbon::parse($pr->permission_date)->format('Y-m') . '|' . $pr->user_id;
        });

        foreach ($groupedPermissions as $groupKey => $userPerms) {
            $permCount = $userPerms->count();
            if ($permCount <= 3) {
                continue;
            }

            [$monthKey, $userId] = explode('|', $groupKey, 2);
            $monthCarbon = Carbon::createFromFormat('Y-m', $monthKey);
            $first = $userPerms->first();
            $empName = $first->user?->name ?: ('User #' . $userId);
            $branchName = $first->user?->branch?->name ?: '-';
            $totalMins = (int) $userPerms->sum('total_minutes');
            $durationLabel = $totalMins >= 60
                ? floor($totalMins / 60) . 'h ' . ($totalMins % 60) . 'm'
                : $totalMins . 'm';

            $details = $userPerms->map(function ($pr) {
                $d = $pr->permission_date ? Carbon::parse($pr->permission_date)->format('d-m-Y') : '-';
                $time = ($pr->from_time && $pr->to_time) ? " {$pr->from_time}-{$pr->to_time}" : '';
                return "{$d}{$time} (" . ucfirst((string) $pr->status) . ")";
            })->implode(', ');

            $items->push([
                'category'       => 'employee_permission',
                'month_key'      => $monthKey,
                'type_label'     => 'Employee Permission',
                'title'          => $empName . ' — ' . $permCount . ' Permissions (' . $durationLabel . ')',
                'subtitle'       => $details,
                'owner_name'     => $empName,
                'branch_name'    => $branchName,
                'due_date'       => $monthCarbon->format('M Y'),
                'lag_days'       => $permCount,
                'severity'       => $this->resolveSeverity($permCount),
                'action_url'     => url('/permission-requests'),
                'can_resolve'    => false,
                'source_type'    => 'employee_permission',
                'source_id'      => (int) $userId,
            ]);
        }

        return $items;
    }

    private function buildCardPayload(string $title, string $note, string $accent, Collection $items): array
    {
        $sorted = $items->sortByDesc('lag_days')->values();

        return [
            'title'    => $title,
            'note'     => $note,
            'accent'   => $accent,
            'total'    => $sorted->count(),
            'critical' => $sorted->where('severity', 'critical')->count(),
            'overdue'  => $sorted->where('severity', 'overdue')->count(),
            'today'    => $sorted->where('severity', 'today')->count(),
            'items'    => $sorted->all(),
        ];
    }

    private function collectLateAttendanceRows(?int $companyId, ?array $visibleUserIds, ?int $branchId, ?int $assignedTo): Collection
    {
        $currentYear = (int) Carbon::today()->year;
        $fromDate = Carbon::create($currentYear - 1, 1, 1)->startOfDay();

        $branchMap = Branch::withoutGlobalScopes()->pluck('name', 'id');

        $query = DailyAttendance::query()
            ->with(['employee.portalUser.branch', 'intern.portalUser.branch', 'user.branch'])
            ->where('attendance_status', 'present')
            ->whereNotNull('login_time')
            ->whereNotNull('attendance_date')
            ->whereDate('attendance_date', '>=', $fromDate);

        if ($companyId) {
            $query->where('company_id', $companyId);
        }
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $grouped = [];

        foreach ($query->get() as $att) {
            $resolvedBranchId = $att->branch_id ?: BranchShift::resolveBranchIdForAttendance($att);
            if (BranchShift::resolveLoginTiming($att->login_time, $resolvedBranchId, $companyId) !== 'late') {
                continue;
            }

            $portalUserId = $att->employee?->portal_user_id
                ?? $att->intern?->portal_user_id
                ?? ($att->attendee_type === 'user' ? (int) $att->employee_id : null);

            if ($visibleUserIds !== null && (! $portalUserId || ! in_array((int) $portalUserId, $visibleUserIds, true))) {
                continue;
            }
            if ($assignedTo && (int) $portalUserId !== $assignedTo) {
                continue;
            }

            $attDate = Carbon::parse($att->attendance_date);
            $year = (int) $attDate->year;
            $month = (int) $attDate->month;

            $empName = trim((string) ($att->employee?->name
                ?? $att->intern?->name
                ?? $att->user?->name
                ?? $att->employee_name
                ?? 'Employee'));
            $branchName = ($att->branch_id ? ($branchMap[$att->branch_id] ?? null) : null)
                ?? $att->employee?->portalUser?->branch?->name
                ?? $att->intern?->portalUser?->branch?->name
                ?? $att->user?->branch?->name
                ?? '-';

            $key = $year . '|' . mb_strtolower($empName) . '|' . mb_strtolower($branchName);
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'year'          => $year,
                    'employee_name' => $empName,
                    'branch_name'   => $branchName,
                    'months'        => array_fill(1, 12, 0),
                    'total'         => 0,
                ];
            }

            $grouped[$key]['months'][$month]++;
            $grouped[$key]['total']++;
        }

        return collect($grouped)
            ->sortByDesc('total')
            ->values();
    }

    private function collectLeaveMatrixRows(?int $companyId, ?array $visibleUserIds, ?int $branchId, ?int $assignedTo): Collection
    {
        $currentYear = (int) Carbon::today()->year;
        $fromDate = Carbon::create($currentYear - 1, 1, 1)->startOfDay();

        $query = LeaveRequest::query()
            ->with(['user.branch'])
            ->where('status', '!=', LeaveRequest::STATUS_REJECTED)
            ->whereNotNull('start_date')
            ->whereDate('start_date', '>=', $fromDate);

        if ($companyId) {
            $query->where('company_id', $companyId);
        }
        if ($visibleUserIds !== null) {
            $query->whereIn('user_id', $visibleUserIds);
        }
        if ($assignedTo) {
            $query->where('user_id', $assignedTo);
        }
        if ($branchId) {
            $query->whereHas('user', fn($uq) => $uq->where('branch_id', $branchId));
        }

        $grouped = [];

        foreach ($query->get() as $lr) {
            $date = Carbon::parse($lr->start_date);
            $year = (int) $date->year;
            $month = (int) $date->month;
            $empName = trim((string) ($lr->user?->name ?: 'User #' . $lr->user_id));
            $branchName = $lr->user?->branch?->name ?: '-';
            $key = $year . '|' . $lr->user_id;

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'year'          => $year,
                    'employee_name' => $empName,
                    'branch_name'   => $branchName,
                    'months'        => array_fill(1, 12, 0.0),
                    'total'         => 0.0,
                ];
            }

            $days = (float) ($lr->total_days ?: 0);
            $grouped[$key]['months'][$month] = round($grouped[$key]['months'][$month] + $days, 1);
            $grouped[$key]['total'] = round($grouped[$key]['total'] + $days, 1);
        }

        return collect($grouped)
            ->sortByDesc('total')
            ->values();
    }

    private function collectPermissionMatrixRows(?int $companyId, ?array $visibleUserIds, ?int $branchId, ?int $assignedTo): Collection
    {
        $currentYear = (int) Carbon::today()->year;
        $fromDate = Carbon::create($currentYear - 1, 1, 1)->startOfDay();

        $query = PermissionRequest::query()
            ->with(['user.branch'])
            ->where('status', '!=', PermissionRequest::STATUS_REJECTED)
            ->whereNotNull('permission_date')
            ->whereDate('permission_date', '>=', $fromDate);

        if ($companyId) {
            $query->where('company_id', $companyId);
        }
        if ($visibleUserIds !== null) {
            $query->whereIn('user_id', $visibleUserIds);
        }
        if ($assignedTo) {
            $query->where('user_id', $assignedTo);
        }
        if ($branchId) {
            $query->whereHas('user', fn($uq) => $uq->where('branch_id', $branchId));
        }

        $grouped = [];

        foreach ($query->get() as $pr) {
            $date = Carbon::parse($pr->permission_date);
            $year = (int) $date->year;
            $month = (int) $date->month;
            $empName = trim((string) ($pr->user?->name ?: 'User #' . $pr->user_id));
            $branchName = $pr->user?->branch?->name ?: '-';
            $key = $year . '|' . $pr->user_id;

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'year'          => $year,
                    'employee_name' => $empName,
                    'branch_name'   => $branchName,
                    'months'        => array_fill(1, 12, 0),
                    'total'         => 0,
                ];
            }

            $grouped[$key]['months'][$month]++;
            $grouped[$key]['total']++;
        }

        return collect($grouped)
            ->sortByDesc('total')
            ->values();
    }

    private function collectOutstandingProductItems(?int $companyId, ?array $visibleUserIds, ?int $branchId, ?int $assignedTo): Collection
    {
        $convertedStatusIds = LeadProduct::convertedStatusIds();
        $today = Carbon::today();

        $query = LeadProduct::query()
            ->with(['lead.assignedTo', 'lead.branch', 'leadStatus', 'payments', 'createdBy'])
            ->where(function ($q) use ($convertedStatusIds) {
                $q->whereIn('product_status', ['converted', 'won'])
                    ->orWhereRaw('LOWER(product_status) LIKE ?', ['%convert%']);
                if (! empty($convertedStatusIds)) {
                    $q->orWhereIn('lead_status_id', $convertedStatusIds);
                }
            });

        if ($companyId) {
            $query->where('company_id', $companyId);
        }
        if ($branchId) {
            $query->whereHas('lead', fn($lq) => $lq->where('branch_id', $branchId));
        }
        if ($visibleUserIds !== null) {
            $query->whereHas('lead', fn($lq) => $lq->whereIn('assigned_to', $visibleUserIds));
        }
        if ($assignedTo) {
            $query->whereHas('lead', fn($lq) => $lq->where('assigned_to', $assignedTo));
        }

        $items = collect();

        foreach ($query->get() as $lp) {
            if (! $lp->isConvertedProduct($convertedStatusIds)) {
                continue;
            }

            $totalPrice = (float) ($lp->total_price ?? 0);
            $paidAmount = (float) $lp->amount_paid;
            $outstanding = max(0.0, round($totalPrice - $paidAmount, 2));
            if ($outstanding <= 0) {
                continue;
            }

            $refDate = $lp->converted_at
                ? Carbon::parse($lp->converted_at)->startOfDay()
                : Carbon::parse($lp->created_at)->startOfDay();
            $lagDays = max(0, (int) $refDate->diffInDays($today, false));

            $projectName = trim((string) ($lp->deal_name ?: $lp->product_name ?: 'Converted Product #' . $lp->id));
            $clientName = trim((string) ($lp->lead?->company_name ?: $lp->lead?->contact_name ?: 'Lead #' . $lp->lead_id));
            $ownerName = trim((string) ($lp->lead?->assignedTo?->name ?: $lp->createdBy?->name ?: 'Unassigned'));
            $branchName = $lp->lead?->branch?->name ?: '-';

            $items->push([
                'lead_product_id'    => $lp->id,
                'project_name'       => $projectName,
                'client_name'        => $clientName,
                'owner_name'         => $ownerName,
                'branch_name'        => $branchName,
                'total_price'        => round($totalPrice, 2),
                'paid_amount'        => round($paidAmount, 2),
                'outstanding_amount' => $outstanding,
                'converted_date'     => $refDate->format('d-m-Y'),
                'lag_days'           => $lagDays,
                'severity'           => $this->resolveSeverity($lagDays),
                'action_url'         => $lp->lead_id ? url('/leads/' . $lp->lead_id) : url('/leads'),
            ]);
        }

        return $items
            ->sortByDesc('outstanding_amount')
            ->values();
    }

    private function resolveSeverity(int $lagDays): string
    {
        if ($lagDays >= 3) {
            return 'critical';
        }
        if ($lagDays >= 1) {
            return 'overdue';
        }

        return 'today';
    }
}
