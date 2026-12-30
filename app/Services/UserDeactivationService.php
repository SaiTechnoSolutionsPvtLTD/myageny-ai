<?php

namespace App\Services;

use App\Mail\UserDeactivationReallocationMail;
use App\Models\Lead;
use App\Models\ProductionInitiation;
use App\Models\ProductionTask;
use App\Models\RoleHierarchyMapping;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class UserDeactivationService
{
    public function isSalesUser(User $user): bool
    {
        return $user->belongsToSalesDepartment() || $user->hasSalesLikeRole();
    }

    /**
     * Inspect what leads or projects a user currently owns before deactivation.
     */
    public function inspect(User $user): array
    {
        $user->loadMissing('roles.department');
        $isSales = $this->isSalesUser($user);
        $hierarchyUser = $this->resolveHierarchyUser($user);
        $targetUsers = $this->eligibleTargetUsers($user, $isSales);
        if ($hierarchyUser && ! $targetUsers->contains('id', $hierarchyUser->id)) {
            $targetUsers = $targetUsers->prepend($hierarchyUser)->values();
        }

        if ($isSales) {
            $leadsQuery = Lead::query()->where('assigned_to', $user->id);
            $count = (clone $leadsQuery)->count();
            $items = (clone $leadsQuery)
                ->latest('lead_date')
                ->limit(50)
                ->get(['id', 'company_name', 'contact_name', 'mobile_number', 'lead_date'])
                ->map(fn (Lead $lead) => [
                    'id' => $lead->id,
                    'title' => $lead->company_name ?: ($lead->contact_name ?: 'Lead #' . $lead->id),
                    'subtitle' => trim(($lead->contact_name ? $lead->contact_name . ' • ' : '') . ($lead->mobile_number ?? '')),
                    'meta' => $lead->lead_date ? $lead->lead_date->format('d M Y') : '',
                ])
                ->values()
                ->all();

            return [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'is_sales' => true,
                'department_label' => 'Sales Department',
                'data_type' => 'leads',
                'count' => $count,
                'items' => $items,
                'hierarchy_user' => $hierarchyUser ? [
                    'id' => $hierarchyUser->id,
                    'name' => $hierarchyUser->name,
                    'email' => $hierarchyUser->email,
                ] : null,
                'target_users' => $targetUsers->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                ])->values()->all(),
            ];
        }

        $projects = $this->assignedProjects($user);
        $tasksCount = ProductionTask::query()->where('assigned_to', $user->id)->count();

        $items = $projects->take(50)->map(function (ProductionInitiation $project) {
            $title = $project->product_name ?: ($project->company_name ?: 'Project #' . $project->id);
            $subtitle = trim(($project->company_name ? $project->company_name : '') . ($project->client_name ? ' • ' . $project->client_name : ''));

            return [
                'id' => $project->id,
                'title' => $title,
                'subtitle' => $subtitle,
                'meta' => ucfirst(str_replace('_', ' ', (string) ($project->project_execution_status ?: $project->status ?: 'active'))),
            ];
        })->values()->all();

        $departmentLabel = $user->resolvedRoles(withDepartment: true)
            ->map(fn ($role) => $role->department?->name)
            ->filter()
            ->first() ?? '';

        return [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'is_sales' => false,
            'department_label' => $departmentLabel,
            'data_type' => 'projects',
            'count' => $projects->count(),
            'tasks_count' => $tasksCount,
            'items' => $items,
            'hierarchy_user' => $hierarchyUser ? [
                'id' => $hierarchyUser->id,
                'name' => $hierarchyUser->name,
                'email' => $hierarchyUser->email,
            ] : null,
            'target_users' => $targetUsers->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
            ])->values()->all(),
        ];
    }

    /**
     * Reallocate all leads or projects from $user to either the hierarchy manager or $targetUserId.
     * Returns ['allocated_count' => int, 'data_type' => string, 'target_user' => ?User, 'mail_sent' => bool].
     */
    public function reallocateBeforeDeactivation(
        User $user,
        ?int $targetUserId,
        bool $escalateToHierarchy,
        ?User $performedBy = null
    ): array {
        $user->loadMissing('roles.department');
        $isSales = $this->isSalesUser($user);
        $dataType = $isSales ? 'leads' : 'projects';

        $pendingCount = $isSales
            ? Lead::query()->where('assigned_to', $user->id)->count()
            : $this->assignedProjects($user)->count() + ProductionTask::query()->where('assigned_to', $user->id)->count();

        if ($pendingCount === 0) {
            return [
                'allocated_count' => 0,
                'data_type' => $dataType,
                'target_user' => null,
                'mail_sent' => false,
            ];
        }

        if ($escalateToHierarchy) {
            $targetUser = $this->resolveHierarchyUser($user);
            if (! $targetUser) {
                throw new \RuntimeException("No active hierarchy user found for {$user->name}. Please select a destination user manually.");
            }
        } else {
            if (! $targetUserId || $targetUserId === $user->id) {
                throw new \RuntimeException('Please select a valid user to reallocate assigned data before deactivating.');
            }

            $targetUser = User::withoutGlobalScopes()
                ->with('roles.department')
                ->where('id', $targetUserId)
                ->where('is_active', true)
                ->where('user_status', 'active')
                ->first();

            if (! $targetUser) {
                throw new \RuntimeException('Selected reallocation user is invalid or inactive.');
            }

            if ($user->company_id !== null && (int) $targetUser->company_id !== (int) $user->company_id) {
                throw new \RuntimeException('Selected reallocation user belongs to a different company.');
            }
        }

        $itemSummaries = [];
        $allocatedCount = 0;

        DB::transaction(function () use ($user, $targetUser, $isSales, &$allocatedCount, &$itemSummaries): void {
            if ($isSales) {
                $leads = Lead::query()
                    ->where('assigned_to', $user->id)
                    ->orderBy('id')
                    ->get(['id', 'company_name', 'contact_name', 'mobile_number']);

                $allocatedCount = $leads->count();
                $itemSummaries = $leads->take(20)->map(function (Lead $lead) {
                    $name = $lead->company_name ?: ($lead->contact_name ?: 'Lead #' . $lead->id);
                    return $lead->mobile_number ? "{$name} ({$lead->mobile_number})" : $name;
                })->all();

                $leadIds = $leads->pluck('id')->all();
                foreach (array_chunk($leadIds, 1000) as $batchIds) {
                    Lead::query()->whereIn('id', $batchIds)->update([
                        'assigned_to' => $targetUser->id,
                        'branch_id' => $targetUser->branch_id,
                        'updated_at' => now(),
                    ]);

                    DB::table('lead_products')
                        ->whereIn('lead_id', $batchIds)
                        ->update(['updated_at' => now()]);
                }
            } else {
                $projects = $this->assignedProjects($user);
                $allocatedCount = $projects->count();

                $itemSummaries = $projects->take(20)->map(function (ProductionInitiation $project) {
                    $name = $project->product_name ?: ($project->company_name ?: 'Project #' . $project->id);
                    return $project->company_name && $project->product_name
                        ? "{$project->product_name} — {$project->company_name}"
                        : $name;
                })->all();

                foreach ($projects as $project) {
                    $this->reassignProjectUser($project, $user->id, $targetUser->id);
                }

                $updatedTasks = ProductionTask::query()
                    ->where('assigned_to', $user->id)
                    ->update(['assigned_to' => $targetUser->id]);

                if ($allocatedCount === 0 && $updatedTasks > 0) {
                    $allocatedCount = $updatedTasks;
                }
            }
        });

        $mailSent = false;
        if ($escalateToHierarchy && $allocatedCount > 0 && ! empty($targetUser->email)) {
            try {
                Mail::to($targetUser->email)->send(new UserDeactivationReallocationMail(
                    deactivatedUser: $user,
                    hierarchyUser: $targetUser,
                    dataType: $dataType,
                    allocatedCount: $allocatedCount,
                    itemSummaries: $itemSummaries,
                    performedBy: $performedBy,
                ));
                $mailSent = true;
            } catch (\Throwable $e) {
                Log::warning('Failed to send hierarchy reallocation email on user deactivation.', [
                    'deactivated_user_id' => $user->id,
                    'hierarchy_user_id' => $targetUser->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'allocated_count' => $allocatedCount,
            'data_type' => $dataType,
            'target_user' => $targetUser,
            'mail_sent' => $mailSent,
        ];
    }

    public function resolveHierarchyUser(User $user): ?User
    {
        $directManager = $user->mappedManagers()
            ->where('users.is_active', true)
            ->where('users.user_status', 'active')
            ->where('users.id', '!=', $user->id)
            ->orderBy('users.name')
            ->first();

        if ($directManager) {
            return $directManager;
        }

        $roleIds = $user->resolvedRoles()->pluck('id')->all();
        if (empty($roleIds)) {
            return null;
        }

        $parentRoleIds = RoleHierarchyMapping::query()
            ->whereIn('role_id', $roleIds)
            ->pluck('parent_role_id')
            ->filter()
            ->unique()
            ->all();

        if (empty($parentRoleIds)) {
            return null;
        }

        return User::query()
            ->where('is_active', true)
            ->where('user_status', 'active')
            ->where('id', '!=', $user->id)
            ->when($user->company_id !== null, fn ($q) => $q->where('company_id', $user->company_id))
            ->whereHas('roles', fn ($rq) => $rq->whereIn('roles.id', $parentRoleIds))
            ->orderByRaw('CASE WHEN branch_id = ? THEN 0 ELSE 1 END', [$user->branch_id ?? 0])
            ->orderBy('name')
            ->first();
    }

    public function eligibleTargetUsers(User $user, bool $isSales): Collection
    {
        $users = User::query()
            ->with('roles.department')
            ->where('is_active', true)
            ->where('user_status', 'active')
            ->where('id', '!=', $user->id)
            ->when($user->company_id !== null, fn ($q) => $q->where('company_id', $user->company_id))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'branch_id']);

        if ($isSales) {
            $salesUsers = $users->filter(fn (User $u) => $this->isSalesUser($u))->values();
            if ($salesUsers->isNotEmpty()) {
                return $salesUsers;
            }
        }

        return $users->values();
    }

    private function assignedProjects(User $user): Collection
    {
        $userId = (int) $user->id;
        $taskProjectIds = ProductionTask::query()
            ->where('assigned_to', $userId)
            ->pluck('production_initiation_id')
            ->filter()
            ->unique()
            ->all();

        $candidates = ProductionInitiation::query()
            ->when($user->company_id !== null, fn ($q) => $q->where('company_id', $user->company_id))
            ->where(function ($q) use ($userId, $taskProjectIds) {
                $q->where('ovp_allocated_to', $userId)
                    ->orWhereNotNull('project_allocated_tl_user_ids')
                    ->orWhereNotNull('project_allocated_employee_user_ids')
                    ->orWhereNotNull('tl_employee_allocations');

                if (! empty($taskProjectIds)) {
                    $q->orWhereIn('id', $taskProjectIds);
                }
            })
            ->orderByDesc('id')
            ->get();

        return $candidates->filter(function (ProductionInitiation $project) use ($userId, $taskProjectIds) {
            if ((int) $project->ovp_allocated_to === $userId) {
                return true;
            }

            if (in_array($project->id, $taskProjectIds, true)) {
                return true;
            }

            $tlIds = array_map('intval', is_array($project->project_allocated_tl_user_ids) ? $project->project_allocated_tl_user_ids : []);
            if (in_array($userId, $tlIds, true)) {
                return true;
            }

            $empIds = array_map('intval', is_array($project->project_allocated_employee_user_ids) ? $project->project_allocated_employee_user_ids : []);
            if (in_array($userId, $empIds, true)) {
                return true;
            }

            $tlAllocs = is_array($project->tl_employee_allocations) ? $project->tl_employee_allocations : [];
            foreach ($tlAllocs as $tlKey => $assignedEmpIds) {
                if ((int) $tlKey === $userId) {
                    return true;
                }
                if (is_array($assignedEmpIds) && in_array($userId, array_map('intval', $assignedEmpIds), true)) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    private function reassignProjectUser(ProductionInitiation $project, int $fromUserId, int $toUserId): void
    {
        $dirty = false;

        if ((int) $project->ovp_allocated_to === $fromUserId) {
            $project->ovp_allocated_to = $toUserId;
            $dirty = true;
        }

        if (is_array($project->project_allocated_tl_user_ids)) {
            $updatedTls = $this->replaceIdInArray($project->project_allocated_tl_user_ids, $fromUserId, $toUserId);
            if ($updatedTls !== null) {
                $project->project_allocated_tl_user_ids = $updatedTls;
                $dirty = true;
            }
        }

        if (is_array($project->project_allocated_employee_user_ids)) {
            $updatedEmps = $this->replaceIdInArray($project->project_allocated_employee_user_ids, $fromUserId, $toUserId);
            if ($updatedEmps !== null) {
                $project->project_allocated_employee_user_ids = $updatedEmps;
                $dirty = true;
            }
        }

        if (is_array($project->tl_employee_allocations)) {
            $allocs = $project->tl_employee_allocations;
            $allocDirty = false;

            if (array_key_exists((string) $fromUserId, $allocs) || array_key_exists($fromUserId, $allocs)) {
                $moved = $allocs[(string) $fromUserId] ?? $allocs[$fromUserId] ?? [];
                unset($allocs[(string) $fromUserId], $allocs[$fromUserId]);
                $existingTarget = $allocs[(string) $toUserId] ?? $allocs[$toUserId] ?? [];
                $merged = array_values(array_unique(array_merge(
                    array_map('intval', is_array($existingTarget) ? $existingTarget : []),
                    array_map('intval', is_array($moved) ? $moved : [])
                )));
                $allocs[(string) $toUserId] = $merged;
                $allocDirty = true;
            }

            foreach ($allocs as $tlKey => $assignedEmpIds) {
                if (! is_array($assignedEmpIds)) {
                    continue;
                }
                $updated = $this->replaceIdInArray($assignedEmpIds, $fromUserId, $toUserId);
                if ($updated !== null) {
                    $allocs[$tlKey] = $updated;
                    $allocDirty = true;
                }
            }

            if ($allocDirty) {
                $project->tl_employee_allocations = $allocs;
                $dirty = true;
            }
        }

        if ($dirty) {
            $project->save();
        }
    }

    private function replaceIdInArray(array $ids, int $fromId, int $toId): ?array
    {
        $intIds = array_map('intval', $ids);
        if (! in_array($fromId, $intIds, true)) {
            return null;
        }

        $replaced = array_map(fn (int $id) => $id === $fromId ? $toId : $id, $intIds);

        return array_values(array_unique($replaced));
    }
}
