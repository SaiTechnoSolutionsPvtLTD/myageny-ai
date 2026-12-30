<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeadReallocationController extends Controller
{
    public function index(): View
    {
        $leadCounts = Lead::query()
            ->whereNotNull('assigned_to')
            ->selectRaw('assigned_to, COUNT(*) as total')
            ->groupBy('assigned_to')
            ->pluck('total', 'assigned_to');

        $users = User::query()
            ->with('roles.department')
            ->where('user_status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'branch_id'])
            ->each(function (User $user) use ($leadCounts): void {
                $user->setAttribute('assigned_leads_count', (int) ($leadCounts[$user->id] ?? 0));
            });

        $destinationUsers = $users
            ->filter(fn (User $user) => $user->belongsToSalesDepartment())
            ->values();

        return view('pages.settings.lead-reallocation.index', compact('users', 'destinationUsers'));
    }

    public function reallocate(Request $request)
    {
        $validated = $request->validate([
            'from_user_id' => ['required', 'integer', 'exists:users,id'],
            'to_user_ids' => ['required', 'array', 'min:1'],
            'to_user_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ]);

        $fromUserId = (int) $validated['from_user_id'];
        $toUserIds = array_values(array_map('intval', $validated['to_user_ids']));

        if (in_array($fromUserId, $toUserIds, true)) {
            return back()->withInput()->with('error', 'Source user cannot be included in the destination users list.');
        }

        $fromUser = User::withoutGlobalScopes()->find($fromUserId);
        $toUsersById = User::withoutGlobalScopes()
            ->with('roles.department')
            ->whereIn('id', $toUserIds)
            ->where('user_status', 'active')
            ->get()
            ->keyBy('id');

        if (! $fromUser || $toUsersById->count() !== count($toUserIds)) {
            return back()->withInput()->with('error', 'One or more selected users are invalid or inactive.');
        }

        $nonSalesUsers = $toUsersById->filter(fn (User $user) => ! $user->belongsToSalesDepartment());
        if ($nonSalesUsers->isNotEmpty()) {
            return back()->withInput()->with('error', 'Destination users must belong to the Sales Department.');
        }

        DB::beginTransaction();

        try {
            $leadIds = Lead::query()
                ->where('assigned_to', $fromUserId)
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $totalLeads = count($leadIds);

            if ($totalLeads === 0) {
                DB::rollBack();

                return back()->withInput()->with('error', "No leads found assigned to {$fromUser->name}.");
            }

            $destCount = count($toUserIds);
            $baseCount = intdiv($totalLeads, $destCount);
            $remainder = $totalLeads % $destCount;
            $offset = 0;
            $isPreSales = auth()->check() && auth()->user()?->hasPreSalesLikeRole();
            $breakdown = [];

            foreach ($toUserIds as $index => $toUserId) {
                $take = $baseCount + ($index < $remainder ? 1 : 0);
                $toUser = $toUsersById->get($toUserId);

                if ($take === 0 || ! $toUser) {
                    $breakdown[] = "{$toUser->name} (0 leads)";
                    continue;
                }

                $slice = array_slice($leadIds, $offset, $take);
                $offset += $take;

                $updateLeadData = [
                    'assigned_to' => $toUser->id,
                    'branch_id' => $toUser->branch_id,
                    'updated_at' => now(),
                ];

                if ($isPreSales) {
                    $updateLeadData['pre_sale_executive_id'] = auth()->id();
                }

                foreach (array_chunk($slice, 1000) as $batchIds) {
                    Lead::query()
                        ->whereIn('id', $batchIds)
                        ->update($updateLeadData);

                    DB::table('lead_products')
                        ->whereIn('lead_id', $batchIds)
                        ->update(['updated_at' => now()]);
                }

                $breakdown[] = "{$toUser->name} (" . number_format($take) . ' leads)';
            }

            DB::commit();

            return back()->with(
                'success',
                'Successfully reallocated ' . number_format($totalLeads) . " leads from {$fromUser->name} to: " . implode(', ', $breakdown) . '.'
            );
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'An error occurred during reallocation: ' . $e->getMessage());
        }
    }
}