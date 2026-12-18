<?php

namespace App\Http\Controllers\HRMS;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchShift;
use App\Models\PayrollSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchShiftController extends Controller
{
    public function index(): View
    {
        $companyId = auth()->user()?->company_id;

        $branches = Branch::query()
            ->active()
            ->orderBy('name')
            ->get();

        $shiftsByBranch = BranchShift::query()
            ->whereIn('branch_id', $branches->pluck('id'))
            ->get()
            ->keyBy('branch_id');

        $payrollSetting = PayrollSetting::forCompany($companyId);
        $defaultTagTime = substr((string) ($payrollSetting->grace_login_time ?: '09:30:00'), 0, 5);
        $defaultEndTime = substr((string) config('hrms.standard_checkout_time', '18:30:00'), 0, 5);

        return view('pages.hrms.masters.shifts.index', compact(
            'branches',
            'shiftsByBranch',
            'defaultTagTime',
            'defaultEndTime'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $companyId = auth()->user()?->company_id;

        $validated = $request->validate([
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where(function ($query) use ($companyId) {
                    if ($companyId) {
                        $query->where('company_id', $companyId);
                    }
                    $query->whereNull('deleted_at');
                }),
            ],
            'shift_name' => ['nullable', 'string', 'max:100'],
            'shift_start_time' => ['required', 'date_format:H:i'],
            'shift_end_time' => ['required', 'date_format:H:i', 'after:shift_start_time'],
            'tag_time' => ['required', 'date_format:H:i', 'after_or_equal:shift_start_time'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        BranchShift::updateOrCreate(
            [
                'company_id' => $companyId,
                'branch_id' => (int) $validated['branch_id'],
            ],
            [
                'shift_name' => $validated['shift_name'] ?: 'General Shift',
                'shift_start_time' => $validated['shift_start_time'] . ':00',
                'shift_end_time' => $validated['shift_end_time'] . ':00',
                'tag_time' => $validated['tag_time'] . ':00',
                'is_active' => $request->boolean('is_active', true),
            ]
        );

        BranchShift::clearCache();

        $branchName = Branch::withoutGlobalScopes()->where('id', $validated['branch_id'])->value('name') ?? 'Branch';

        return back()->with('success', "Shift & tag timing saved for {$branchName}.");
    }

    public function destroy(BranchShift $branchShift): RedirectResponse
    {
        $companyId = auth()->user()?->company_id;
        if ($companyId && (int) $branchShift->company_id !== (int) $companyId) {
            abort(403);
        }

        $branchName = $branchShift->branch?->name ?? 'Branch';
        $branchShift->delete();
        BranchShift::clearCache();

        return back()->with('success', "Custom shift removed for {$branchName}. Default company timing will apply.");
    }
}
