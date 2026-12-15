<?php

namespace App\Http\Controllers;

use App\Models\AdBudgetRequest;
use App\Models\Branch;
use App\Models\HrmsTask;
use App\Models\Invoice;
use App\Models\LeadProductPriceRequest;
use App\Models\LeadReminder;
use App\Models\ProductionInitiation;
use App\Models\ProductionTask;
use App\Models\SupportTicket;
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
        $summary = [
            'total'        => $allLags->count(),
            'critical'     => $allLags->where('severity', 'critical')->count(),
            'overdue'      => $allLags->where('severity', 'overdue')->count(),
            'today'        => $allLags->where('severity', 'today')->count(),
            'tasks'        => $allLags->where('category', 'tasks')->count(),
            'welcome_call' => $allLags->where('category', 'welcome_call')->count(),
            'approvals'    => $allLags->where('category', 'approvals')->count(),
            'delivery'     => $allLags->where('category', 'delivery')->count(),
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
                'category'       => 'tasks',
                'type_label'     => 'CRM Follow-up / Task',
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

        // 2. Production Tasks (Today / Overdue)
        $prodTasksQuery = ProductionTask::query()
            ->with(['assignedUser.branch', 'lead.branch'])
            ->whereDate('task_date', '<=', $today)
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhereNotIn('status', ['completed', 'closed', 'done']);
            });

        if ($companyId) {
            $prodTasksQuery->where('company_id', $companyId);
        }
        if ($visibleUserIds !== null) {
            $prodTasksQuery->whereIn('assigned_to', $visibleUserIds);
        }
        if ($assignedTo) {
            $prodTasksQuery->where('assigned_to', $assignedTo);
        }
        if ($branchId) {
            $prodTasksQuery->where(function ($q) use ($branchId) {
                $q->whereHas('lead', fn($lq) => $lq->where('branch_id', $branchId))
                  ->orWhereHas('assignedUser', fn($uq) => $uq->where('branch_id', $branchId));
            });
        }

        foreach ($prodTasksQuery->limit(300)->get() as $task) {
            $dueDate = $task->task_date ? Carbon::parse($task->task_date)->startOfDay() : $today;
            $lagDays = max(0, (int) $dueDate->diffInDays($today, false));
            $items->push([
                'category'       => 'tasks',
                'type_label'     => 'Production Task',
                'title'          => $task->product_name ?: 'Production Task #' . $task->id,
                'subtitle'       => $task->task_description ?: ($task->lead?->company_name ?: '-'),
                'owner_name'     => $task->assignedUser?->name ?: 'Unassigned',
                'branch_name'    => $task->lead?->branch?->name ?: ($task->assignedUser?->branch?->name ?: '-'),
                'due_date'       => $dueDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/production-tasks'),
                'can_resolve'    => true,
                'source_type'    => 'production_task',
                'source_id'      => $task->id,
            ]);
        }

        // 3. HRMS Tasks (Today / Overdue)
        $hrmsTasksQuery = HrmsTask::query()
            ->with(['user.branch'])
            ->whereDate('task_date', '<=', $today)
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhereNotIn('status', ['completed', 'closed', 'done']);
            });

        if ($companyId) {
            $hrmsTasksQuery->where('company_id', $companyId);
        }
        if ($visibleUserIds !== null) {
            $hrmsTasksQuery->whereIn('user_id', $visibleUserIds);
        }
        if ($assignedTo) {
            $hrmsTasksQuery->where('user_id', $assignedTo);
        }
        if ($branchId) {
            $hrmsTasksQuery->whereHas('user', fn($uq) => $uq->where('branch_id', $branchId));
        }

        foreach ($hrmsTasksQuery->limit(300)->get() as $htask) {
            $dueDate = $htask->task_date ? Carbon::parse($htask->task_date)->startOfDay() : $today;
            $lagDays = max(0, (int) $dueDate->diffInDays($today, false));
            $items->push([
                'category'       => 'tasks',
                'type_label'     => 'Daily / HRMS Task',
                'title'          => 'Task #' . $htask->id,
                'subtitle'       => $htask->remarks ?: 'Pending daily task',
                'owner_name'     => $htask->user?->name ?: 'Unassigned',
                'branch_name'    => $htask->user?->branch?->name ?: '-',
                'due_date'       => $dueDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/hrms/dashboard'),
                'can_resolve'    => true,
                'source_type'    => 'hrms_task',
                'source_id'      => $htask->id,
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
                'type_label'     => 'Welcome Call / OVP Pending',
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

        // 5. Pending Approvals (Production Approval, Price Request, Ad Budget Request)
        $prodApprovalQuery = ProductionInitiation::query()
            ->with(['lead.branch', 'initiatedBy'])
            ->where('production_approval_status', 'pending');

        if ($companyId) {
            $prodApprovalQuery->where('company_id', $companyId);
        }
        if ($branchId) {
            $prodApprovalQuery->whereHas('lead', fn($lq) => $lq->where('branch_id', $branchId));
        }
        if ($assignedTo) {
            $prodApprovalQuery->where('initiated_by', $assignedTo);
        }

        foreach ($prodApprovalQuery->limit(200)->get() as $pa) {
            $refDate = Carbon::parse($pa->created_at)->startOfDay();
            $lagDays = max(0, (int) $refDate->diffInDays($today, false));
            $items->push([
                'category'       => 'approvals',
                'type_label'     => 'Production Approval Pending',
                'title'          => ($pa->company_name ?: $pa->client_name ?: 'Project #' . $pa->id) . ' — ' . ($pa->product_name ?: ''),
                'subtitle'       => 'Initiated by ' . ($pa->initiatedBy?->name ?: 'User'),
                'owner_name'     => $pa->initiatedBy?->name ?: 'Production Approver',
                'branch_name'    => $pa->lead?->branch?->name ?: '-',
                'due_date'       => $refDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/production-approvals'),
                'can_resolve'    => false,
                'source_type'    => 'production_approval',
                'source_id'      => $pa->id,
            ]);
        }

        $priceReqQuery = LeadProductPriceRequest::query()
            ->with(['lead.branch', 'requestedBy'])
            ->where('status', 'pending');

        if ($companyId) {
            $priceReqQuery->whereHas('lead', fn($lq) => $lq->where('company_id', $companyId));
        }
        if ($branchId) {
            $priceReqQuery->whereHas('lead', fn($lq) => $lq->where('branch_id', $branchId));
        }
        if ($visibleUserIds !== null) {
            $priceReqQuery->whereIn('requested_by', $visibleUserIds);
        }
        if ($assignedTo) {
            $priceReqQuery->where('requested_by', $assignedTo);
        }

        foreach ($priceReqQuery->limit(200)->get() as $pr) {
            $refDate = Carbon::parse($pr->created_at)->startOfDay();
            $lagDays = max(0, (int) $refDate->diffInDays($today, false));
            $items->push([
                'category'       => 'approvals',
                'type_label'     => 'Price Request Pending',
                'title'          => ($pr->lead?->company_name ?: $pr->lead?->contact_name ?: 'Lead #' . $pr->lead_id) . ' — ' . ($pr->product_name ?: 'Product'),
                'subtitle'       => 'Requested: Rs ' . number_format((float) $pr->requested_unit_price, 2) . ' (Original: Rs ' . number_format((float) $pr->original_unit_price, 2) . ')',
                'owner_name'     => $pr->requestedBy?->name ?: 'Unassigned',
                'branch_name'    => $pr->lead?->branch?->name ?: '-',
                'due_date'       => $refDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/lead-price-requests'),
                'can_resolve'    => false,
                'source_type'    => 'price_request',
                'source_id'      => $pr->id,
            ]);
        }

        $adBudgetQuery = AdBudgetRequest::query()
            ->with(['requester', 'branch'])
            ->whereIn('status', ['pending', 'tl_approved']);

        if ($companyId) {
            $adBudgetQuery->where('company_id', $companyId);
        }
        if ($branchId) {
            $adBudgetQuery->where('branch_id', $branchId);
        }
        if ($visibleUserIds !== null) {
            $adBudgetQuery->whereIn('requested_by', $visibleUserIds);
        }
        if ($assignedTo) {
            $adBudgetQuery->where('requested_by', $assignedTo);
        }

        foreach ($adBudgetQuery->limit(200)->get() as $ab) {
            $refDate = Carbon::parse($ab->created_at)->startOfDay();
            $lagDays = max(0, (int) $refDate->diffInDays($today, false));
            $items->push([
                'category'       => 'approvals',
                'type_label'     => 'Ad Budget Approval Pending',
                'title'          => ($ab->client_name ?: 'Ad Budget #' . $ab->id) . ' — Rs ' . number_format((float) $ab->amount, 2),
                'subtitle'       => 'Status: ' . ucfirst(str_replace('_', ' ', (string) $ab->status)),
                'owner_name'     => $ab->requester?->name ?: 'Unassigned',
                'branch_name'    => $ab->branch?->name ?: '-',
                'due_date'       => $refDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/ad-budget'),
                'can_resolve'    => false,
                'source_type'    => 'ad_budget',
                'source_id'      => $ab->id,
            ]);
        }

        // 6. Delivery Overdue, Open Support Tickets, Overdue Invoices
        $deliveryQuery = ProductionInitiation::query()
            ->with(['lead.branch', 'ovpAllocatedTo'])
            ->whereNotNull('project_delivery_date')
            ->whereDate('project_delivery_date', '<', $today)
            ->where(function ($q) {
                $q->whereNull('project_execution_status')
                  ->orWhereNotIn('project_execution_status', ['completed', 'closed', 'delivered']);
            });

        if ($companyId) {
            $deliveryQuery->where('company_id', $companyId);
        }
        if ($branchId) {
            $deliveryQuery->whereHas('lead', fn($lq) => $lq->where('branch_id', $branchId));
        }
        if ($assignedTo) {
            $deliveryQuery->where('ovp_allocated_to', $assignedTo);
        }

        foreach ($deliveryQuery->limit(200)->get() as $del) {
            $dueDate = Carbon::parse($del->project_delivery_date)->startOfDay();
            $lagDays = max(1, (int) $dueDate->diffInDays($today, false));
            $items->push([
                'category'       => 'delivery',
                'type_label'     => 'Project Delivery Overdue',
                'title'          => ($del->company_name ?: $del->client_name ?: 'Project #' . $del->id) . ' — ' . ($del->product_name ?: ''),
                'subtitle'       => 'Execution: ' . ($del->project_execution_status ?: 'In Progress'),
                'owner_name'     => $del->ovpAllocatedTo?->name ?: 'Project Team',
                'branch_name'    => $del->lead?->branch?->name ?: '-',
                'due_date'       => $dueDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/projects/' . $del->id),
                'can_resolve'    => false,
                'source_type'    => 'project_delivery',
                'source_id'      => $del->id,
            ]);
        }

        $ticketQuery = SupportTicket::query()
            ->with(['assignedTo.branch', 'creator'])
            ->whereIn('status', ['pending', 'onprocess']);

        if ($companyId) {
            $ticketQuery->where('company_id', $companyId);
        }
        if ($visibleUserIds !== null) {
            $ticketQuery->where(function ($q) use ($visibleUserIds) {
                $q->whereIn('to_user_id', $visibleUserIds)
                  ->orWhereIn('created_by', $visibleUserIds);
            });
        }
        if ($assignedTo) {
            $ticketQuery->where('to_user_id', $assignedTo);
        }
        if ($branchId) {
            $ticketQuery->whereHas('assignedTo', fn($uq) => $uq->where('branch_id', $branchId));
        }

        foreach ($ticketQuery->limit(200)->get() as $tkt) {
            $refDate = Carbon::parse($tkt->created_at)->startOfDay();
            $lagDays = max(0, (int) $refDate->diffInDays($today, false));
            $items->push([
                'category'       => 'delivery',
                'type_label'     => 'Support Ticket Open',
                'title'          => $tkt->subject ?: 'Ticket #' . $tkt->id,
                'subtitle'       => 'Status: ' . ucfirst((string) $tkt->status) . ' | By: ' . ($tkt->creator?->name ?: '-'),
                'owner_name'     => $tkt->assignedTo?->name ?: 'Unassigned',
                'branch_name'    => $tkt->assignedTo?->branch?->name ?: '-',
                'due_date'       => $refDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/support'),
                'can_resolve'    => false,
                'source_type'    => 'support_ticket',
                'source_id'      => $tkt->id,
            ]);
        }

        $invoiceQuery = Invoice::query()
            ->with(['customer'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->whereNotIn('status', ['paid', 'cancelled', 'draft']);

        if ($companyId) {
            $invoiceQuery->where('company_id', $companyId);
        }

        foreach ($invoiceQuery->limit(200)->get() as $inv) {
            $dueDate = Carbon::parse($inv->due_date)->startOfDay();
            $lagDays = max(1, (int) $dueDate->diffInDays($today, false));
            $items->push([
                'category'       => 'delivery',
                'type_label'     => 'Overdue Invoice',
                'title'          => ($inv->invoice_number ?: 'INV #' . $inv->id) . ' — ' . ($inv->customer?->company_name ?: $inv->customer?->name ?: 'Customer'),
                'subtitle'       => 'Amount: Rs ' . number_format((float) ($inv->total_amount ?? 0), 2) . ' | Status: ' . ucfirst((string) $inv->status),
                'owner_name'     => 'Accounts Team',
                'branch_name'    => '-',
                'due_date'       => $dueDate->format('d-m-Y'),
                'lag_days'       => $lagDays,
                'severity'       => $this->resolveSeverity($lagDays),
                'action_url'     => url('/invoices/' . $inv->id),
                'can_resolve'    => false,
                'source_type'    => 'invoice',
                'source_id'      => $inv->id,
            ]);
        }

        return $items;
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
