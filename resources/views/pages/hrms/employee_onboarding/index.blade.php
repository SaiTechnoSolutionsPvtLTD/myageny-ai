@extends('layouts.app')

@section('title', 'Employee Onboarding')

@push('styles')
    @include('pages.hrms.employee_onboarding.styles')
@endpush

@section('content')
<div class="eob-page">
    <div class="eob-topbar">
        <div>
            <div class="eob-title">Employee Onboarding</div>
            <div class="eob-breadcrumb">HRMS > Employee Onboarding</div>
        </div>
        <div class="eob-actions">
            <a href="{{ route('dashboard') }}" class="eob-btn eob-btn-ghost">Back</a>
            <a href="{{ route('employee-onboarding.create') }}" class="eob-btn eob-btn-primary">Add Employee</a>
        </div>
    </div>

    <div class="eob-body">
        @if(session('success'))
            <div class="eob-alert eob-alert-success">{!! session('success') !!}</div>
        @endif
        @if(session('error'))
            <div class="eob-alert eob-alert-error">{{ session('error') }}</div>
        @endif

        <div class="eob-filter-card">
            <form method="GET" action="{{ route('employee-onboarding.index') }}" class="eob-filter-form">
                <div class="eob-field">
                    <label class="eob-label">Search</label>
                    <input type="text" name="search" class="eob-input" value="{{ request('search') }}" placeholder="Employee ID, name, email, mobile, aadhaar">
                </div>
                <div class="eob-field" style="max-width:200px;">
                    <label class="eob-label">Branch</label>
                    <select name="branch_id" class="eob-select">
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="eob-field" style="max-width:200px;">
                    <label class="eob-label">Department</label>
                    <select name="department_id" class="eob-select">
                        <option value="">All Departments</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) request('department_id') === (string) $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="eob-field" style="max-width:200px;">
                    <label class="eob-label">Role</label>
                    <select name="role_id" class="eob-select">
                        <option value="">All Roles</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" @selected((string) request('role_id') === (string) $role->id)>
                                {{ $role->display_name ?: ucfirst(str_replace(['_', '-'], ' ', Str::afterLast($role->name, '__'))) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="eob-field" style="max-width:170px;">
                    <label class="eob-label">Status</label>
                    <select name="status" class="eob-select">
                        <option value="">All Status</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        <option value="resigned" @selected(request('status') === 'resigned')>Resigned</option>
                    </select>
                </div>
                <div class="eob-actions">
                    <button type="submit" class="eob-btn eob-btn-primary">Filter</button>
                    @if(request()->hasAny(['search', 'branch_id', 'department_id', 'role_id', 'status']))
                        <a href="{{ route('employee-onboarding.index') }}" class="eob-btn eob-btn-ghost">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="eob-table-card">
            <div class="eob-card-head">
                <div>
                    <div class="eob-card-title">Onboarding Records</div>
                    <div class="eob-card-sub">Track candidate profiles, uploaded documents, and onboarding status.</div>
                </div>
                <div class="eob-results">{{ $employees->total() }} employee(s)</div>
            </div>

            @if($employees->isEmpty())
                <div class="eob-empty">No onboarding records found.</div>
            @else
                <div class="eob-table-wrap">
                    <table class="eob-list-table">
                        <thead>
                            <tr>
                                <th>
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'employee_id', 'direction' => (($sortField ?? 'employee_id') === 'employee_id' && ($sortDirection ?? 'desc') === 'desc') ? 'asc' : 'desc']) }}" 
                                       style="color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;" 
                                       title="Sort by Employee ID (Currently: {{ strtoupper($sortDirection ?? 'desc') }})">
                                        <span>Employee ID</span>
                                        @if(($sortField ?? 'employee_id') === 'employee_id')
                                            <i class="bi bi-arrow-{{ ($sortDirection ?? 'desc') === 'desc' ? 'down' : 'up' }}" style="font-size: 11px; color: #fe5f04;"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up" style="font-size: 10px; color: #9e9e9e; opacity: 0.5;"></i>
                                        @endif
                                    </a>
                                </th>
                                <th>Employee</th>
                                <th>Branch</th>
                                <th>Role / Department</th>
                                <th>Progress</th>
                                <th>Contact</th>
                                <th>DOB</th>
                                <th>Status</th>
                                <th>Employee Type</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employees as $employee)
                                <tr>
                                    <td>
                                        <div class="eob-cell-title">{{ $employee->employee_id }}</div>
                                    </td>
                                    <td>
                                        <div class="eob-cell-title">{{ $employee->name }}</div>
                                        <div class="eob-cell-sub">
                                            {{ $employee->sourceIntern ? 'Converted from intern ' . ($employee->sourceIntern->intern_id ?: $employee->sourceIntern->name) : ($employee->father_name ?: 'Father name not added') }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="eob-badge-branch" title="Branch: {{ $employee->branch_name }}">
                                            <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                            {{ $employee->branch_name }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="eob-cell-title">{{ $employee->role?->display_name ?: ($employee->role?->name ?: 'No role') }}</div>
                                        <div class="eob-cell-sub">{{ $employee->department?->name ?: 'No department' }}</div>
                                    </td>
                                    <td>
                                        @php
                                            $pct = $employee->profile_completion_percentage;
                                            $fillClass = $pct >= 80 ? 'eob-progress-high' : ($pct >= 50 ? 'eob-progress-mid' : 'eob-progress-low');
                                        @endphp
                                        <div class="eob-progress-wrap">
                                            <div class="eob-progress-info">
                                                <span>{{ $pct }}%</span>
                                            </div>
                                            <div class="eob-progress-bar-bg">
                                                <div class="eob-progress-bar-fill {{ $fillClass }}" style="width: {{ $pct }}%;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="eob-cell-title" title="{{ $employee->official_mobile ? 'Official: ' . $employee->official_mobile . ' | Personal: ' . $employee->mobile : 'Personal: ' . $employee->mobile }}">
                                            {{ $employee->official_mobile ?: $employee->mobile }}
                                        </div>
                                        <div class="eob-cell-sub" title="{{ $employee->official_email ? 'Official: ' . $employee->official_email . ' | Personal: ' . $employee->email : 'Personal: ' . $employee->email }}">
                                            {{ $employee->official_email ?: $employee->email }}
                                        </div>
                                    </td>
                                    <td>{{ optional($employee->date_of_birth)->format('d M Y') }}</td>
                                    <td>
                                        <button type="button"
                                                class="eob-chip eob-chip-{{ $employee->status }} eob-status-trigger"
                                                data-status-trigger
                                                data-name="{{ $employee->name }}"
                                                data-empid="{{ $employee->employee_id }}"
                                                data-status="{{ $employee->status }}"
                                                data-action="{{ route('employee-onboarding.update-status', $employee) }}"
                                                data-check-url="{{ route('employee-onboarding.deactivation-check', $employee) }}"
                                                title="Click to update status">
                                            <span>{{ ucfirst($employee->status) }}</span>
                                            <svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" style="margin-left:3px; opacity:.7;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        </button>
                                    </td>
                                    <td>
                                        @if($employee->employee_type === 'non_billable')
                                            <span class="eob-chip eob-chip-non-billable">Non Billable</span>
                                        @else
                                            <span class="eob-chip eob-chip-billable">Billable</span>
                                        @endif
                                    </td>
                                    <td>
                                        <details class="eob-table-dropdown">
                                            <summary class="eob-table-dropdown-trigger">Actions</summary>
                                            <div class="eob-table-dropdown-menu">
                                                <a href="{{ route('employee-onboarding.show', $employee) }}" class="eob-table-dropdown-item"><i class="bi bi-eye"></i> View</a>
                                                <a href="{{ route('employee-onboarding.edit', $employee) }}" class="eob-table-dropdown-item"><i class="bi bi-pencil"></i> Edit</a>
                                                <button
                                                    type="button"
                                                    class="eob-table-dropdown-item"
                                                    data-status-trigger
                                                    data-name="{{ $employee->name }}"
                                                    data-empid="{{ $employee->employee_id }}"
                                                    data-status="{{ $employee->status }}"
                                                    data-action="{{ route('employee-onboarding.update-status', $employee) }}"
                                                    data-check-url="{{ route('employee-onboarding.deactivation-check', $employee) }}"
                                                ><i class="bi bi-arrow-repeat"></i> Change Status</button>
                                                <button
                                                    type="button"
                                                    class="eob-table-dropdown-item danger"
                                                    data-delete-trigger
                                                    data-name="{{ $employee->name }}"
                                                    data-action="{{ route('employee-onboarding.destroy', $employee) }}"
                                                ><i class="bi bi-trash"></i> Delete</button>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($employees->hasPages())
                    @include('partials.table-pagination', ['paginator' => $employees])
                @endif
            @endif
        </div>
    </div>
</div>

{{-- Status Update Modal --}}
<div class="eob-modal" id="statusModal">
    <div class="eob-modal-card" style="width:min(100%, 540px); max-height:90vh; overflow-y:auto;">
        <form method="POST" id="statusModalForm">
            @csrf
            @method('PATCH')
            <div class="eob-modal-head">
                <div class="eob-modal-title" style="display:flex; align-items:center; gap:8px;">
                    <span style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:10px; background:#fff7ed; color:#fe5f04;">
                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </span>
                    Update Employee Status
                </div>
                <div class="eob-modal-copy" style="margin-top:6px;">
                    Changing status for <strong id="statusEmployeeName">Employee</strong> (<span id="statusEmployeeId">ID</span>)
                </div>
            </div>
            <div style="padding:0 22px 18px; display:flex; flex-direction:column; gap:14px;">
                <div class="eob-group">
                    <label class="eob-label" style="font-size:12px;">Select New Status <span class="eob-label-required">*</span></label>
                    <select name="status" id="statusModalSelect" class="eob-select no-select2" required>
                        <option value="active">Active (User account active)</option>
                        <option value="inactive">Inactive (User account deactivated)</option>
                        <option value="resigned">Resigned (User account deactivated)</option>
                    </select>
                </div>
                <div id="empReallocationSection" style="display:none; flex-direction:column; gap:12px;"></div>
                <div id="statusNotice" style="font-size:11.5px; padding:10px 12px; border-radius:10px; background:#f8fafc; border:1px solid #e2e8f0; color:#64748b; line-height:1.45;">
                    <span style="font-weight:700;">Note:</span> Setting status to <strong>Inactive</strong> or <strong>Resigned</strong> will automatically deactivate the employee's user portal account.
                </div>
            </div>
            <div class="eob-modal-foot" style="background:#fafafa; border-top:1px solid #f0eef2;">
                <button type="button" class="eob-btn eob-btn-ghost" id="statusModalCancel">Cancel</button>
                <button type="submit" class="eob-btn eob-btn-primary" id="statusModalSubmitBtn">Update Status</button>
            </div>
        </form>
    </div>
</div>

{{-- Delete Confirmation Modal --}}
<div class="eob-modal" id="deleteModal">
    <div class="eob-modal-card">
        <div class="eob-modal-head">
            <div class="eob-modal-title">Delete employee record?</div>
            <div class="eob-modal-copy">This will remove the onboarding profile, repeated details, and all uploaded files for <strong id="deleteEmployeeName">this employee</strong>.</div>
        </div>
        <div class="eob-modal-foot">
            <button type="button" class="eob-btn eob-btn-ghost" id="deleteModalCancel">Cancel</button>
            <form method="POST" id="deleteModalForm">
                @csrf
                @method('DELETE')
                <button type="submit" class="eob-btn eob-btn-danger">Delete</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ── Status Modal ────────────────────────────────────────────────
    const statusModal = document.getElementById('statusModal');
    const statusModalForm = document.getElementById('statusModalForm');
    const statusEmployeeName = document.getElementById('statusEmployeeName');
    const statusEmployeeId = document.getElementById('statusEmployeeId');
    const statusModalSelect = document.getElementById('statusModalSelect');
    const statusModalCancel = document.getElementById('statusModalCancel');
    const statusModalSubmitBtn = document.getElementById('statusModalSubmitBtn');
    const empReallocationSection = document.getElementById('empReallocationSection');
    let currentCheckUrl = '';

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function loadEmployeeReallocationCheck() {
        const selectedStatus = statusModalSelect?.value || 'active';
        if (selectedStatus === 'active' || !currentCheckUrl) {
            empReallocationSection.style.display = 'none';
            empReallocationSection.innerHTML = '';
            statusModalSubmitBtn.disabled = false;
            statusModalSubmitBtn.textContent = 'Update Status';
            return;
        }

        empReallocationSection.style.display = 'flex';
        empReallocationSection.innerHTML = '<div style="font-size:12.5px;color:#64748b;padding:8px 0;">Checking assigned leads/projects...</div>';
        statusModalSubmitBtn.disabled = true;

        try {
            const res = await fetch(currentCheckUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            if (!res.ok || data.error) {
                empReallocationSection.innerHTML = `<div style="padding:10px 12px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:12.5px;">${escHtml(data.error || 'Unable to check assignments.')}</div>`;
                return;
            }

            const typeLabel = data.data_type === 'leads' ? 'Leads' : 'Projects';

            if (!data.count || data.count === 0) {
                empReallocationSection.innerHTML = `
                    <div style="padding:10px 12px;border-radius:10px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:12.5px;">
                        ✓ ${data.department_label ? escHtml(data.department_label) + ': ' : ''}No assigned ${typeLabel.toLowerCase()} found. Ready to update status.
                    </div>
                `;
                statusModalSubmitBtn.disabled = false;
                statusModalSubmitBtn.textContent = 'Update Status';
                return;
            }

            const listHtml = (data.items || []).map(item => `
                <div style="padding:8px 10px;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px;">
                    <div>
                        <div style="font-weight:700;color:#0f172a;">${escHtml(item.title)}</div>
                        ${item.subtitle ? `<div style="font-size:11px;color:#64748b;">${escHtml(item.subtitle)}</div>` : ''}
                    </div>
                    ${item.meta ? `<span style="font-size:10.5px;font-weight:700;color:#475569;background:#fff;border:1px solid #e2e8f0;padding:2px 7px;border-radius:999px;white-space:nowrap;">${escHtml(item.meta)}</span>` : ''}
                </div>
            `).join('');

            const hierarchyId = data.hierarchy_user ? String(data.hierarchy_user.id) : '';
            const optionsHtml = (data.target_users || []).map(u =>
                `<option value="${u.id}" ${hierarchyId && String(u.id) === hierarchyId ? 'selected' : ''}>${escHtml(u.name)} (${escHtml(u.email)})</option>`
            ).join('');

            const hierarchyHtml = data.hierarchy_user
                ? `
                    <label style="padding:10px 12px;border-radius:10px;background:#f0fdf4;border:1px solid #bbf7d0;display:flex;align-items:flex-start;gap:8px;font-size:12px;color:#166534;cursor:pointer;">
                        <input type="checkbox" name="escalate_to_hierarchy" value="1" id="empHierarchyCheck" style="margin-top:2px;">
                        <span>
                            <strong>Escalate & Allocate to Hierarchy User (${escHtml(data.hierarchy_user.name)})</strong><br>
                            <span style="font-size:11px;">All ${data.count} ${typeLabel.toLowerCase()} will be allocated to ${escHtml(data.hierarchy_user.name)} and an email will be sent to ${escHtml(data.hierarchy_user.email)}.</span>
                        </span>
                    </label>
                `
                : `
                    <div style="padding:10px 12px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;display:flex;align-items:flex-start;gap:8px;font-size:12px;color:#64748b;">
                        <input type="checkbox" disabled style="margin-top:2px;">
                        <span>No active hierarchy manager configured for this employee. Please select a target user above.</span>
                    </div>
                `;

            empReallocationSection.innerHTML = `
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                    ${data.department_label ? `<span style="font-size:11px;font-weight:800;padding:3px 9px;border-radius:999px;background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;">${escHtml(data.department_label)}</span>` : ''}
                    <span style="font-size:12px;font-weight:800;color:#dc2626;">${data.count} Assigned ${typeLabel} Must Be Reallocated</span>
                </div>
                <div style="max-height:150px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;">
                    ${listHtml}
                </div>
                <div class="eob-group">
                    <label class="eob-label" style="font-size:12px;">Reallocate ${typeLabel} To <span class="eob-label-required">*</span></label>
                    <select name="reallocate_to_user_id" id="empTargetSelect" class="eob-select no-select2">
                        <option value="">-- Select user to reallocate ${typeLabel.toLowerCase()} --</option>
                        ${optionsHtml}
                    </select>
                </div>
                ${hierarchyHtml}
            `;

            const targetSelect = document.getElementById('empTargetSelect');
            const hierarchyCheck = document.getElementById('empHierarchyCheck');

            function syncEmpSubmit() {
                const useHierarchy = Boolean(hierarchyCheck && hierarchyCheck.checked);
                if (targetSelect) {
                    targetSelect.disabled = useHierarchy;
                    if (useHierarchy) targetSelect.value = '';
                }
                const hasManual = Boolean(targetSelect && targetSelect.value);
                statusModalSubmitBtn.disabled = !(useHierarchy || hasManual);
                statusModalSubmitBtn.textContent = `Reallocate ${typeLabel} & Update`;
            }

            targetSelect?.addEventListener('change', syncEmpSubmit);
            hierarchyCheck?.addEventListener('change', syncEmpSubmit);
            syncEmpSubmit();
        } catch (err) {
            empReallocationSection.innerHTML = '<div style="padding:10px 12px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:12.5px;">Failed to load employee assignments. Please try again.</div>';
        }
    }

    statusModalSelect?.addEventListener('change', loadEmployeeReallocationCheck);

    document.querySelectorAll('[data-status-trigger]').forEach(function (button) {
        button.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            // Close any open dropdowns
            document.querySelectorAll('details.eob-table-dropdown[open]').forEach(d => d.removeAttribute('open'));

            const action = button.getAttribute('data-action');
            const name = button.getAttribute('data-name');
            const empId = button.getAttribute('data-empid');
            const status = button.getAttribute('data-status');
            currentCheckUrl = button.getAttribute('data-check-url') || '';

            statusModalForm.setAttribute('action', action);
            statusEmployeeName.textContent = name;
            statusEmployeeId.textContent = empId;
            if (statusModalSelect) {
                statusModalSelect.value = status || 'active';
            }
            statusModal.classList.add('is-open');
            loadEmployeeReallocationCheck();
        });
    });

    if (statusModalCancel) {
        statusModalCancel.addEventListener('click', function () {
            statusModal.classList.remove('is-open');
        });
    }

    if (statusModal) {
        statusModal.addEventListener('click', function (event) {
            if (event.target === statusModal) {
                statusModal.classList.remove('is-open');
            }
        });
    }

    // ── Delete Modal ────────────────────────────────────────────────
    const deleteModal = document.getElementById('deleteModal');
    const deleteModalForm = document.getElementById('deleteModalForm');
    const deleteEmployeeName = document.getElementById('deleteEmployeeName');
    const deleteModalCancel = document.getElementById('deleteModalCancel');

    document.querySelectorAll('[data-delete-trigger]').forEach(function (button) {
        button.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            // Close any open dropdowns
            document.querySelectorAll('details.eob-table-dropdown[open]').forEach(d => d.removeAttribute('open'));

            deleteModalForm.setAttribute('action', button.getAttribute('data-action'));
            deleteEmployeeName.textContent = button.getAttribute('data-name');
            deleteModal.classList.add('is-open');
        });
    });

    if (deleteModalCancel) {
        deleteModalCancel.addEventListener('click', function () {
            deleteModal.classList.remove('is-open');
        });
    }

    if (deleteModal) {
        deleteModal.addEventListener('click', function (event) {
            if (event.target === deleteModal) {
                deleteModal.classList.remove('is-open');
            }
        });
    }

    // ── Escape key closes modals & dropdowns ────────────────────────
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (statusModal) statusModal.classList.remove('is-open');
            if (deleteModal) deleteModal.classList.remove('is-open');
            document.querySelectorAll('details.eob-table-dropdown[open]').forEach(d => d.removeAttribute('open'));
        }
    });
});
</script>
@endpush
