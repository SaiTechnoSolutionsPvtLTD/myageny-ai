<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\LeadReminder;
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
            'total'    => $allLags->count(),
            'critical' => $allLags->where('severity', 'critical')->count(),
            'overdue'  => $allLags->where('severity', 'overdue')->count(),
            'today'    => $allLags->where('severity', 'today')->count(),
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
