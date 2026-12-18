@extends('layouts.app')

@section('title', 'Shift Management - HRMS Masters')

@push('styles')
<style>
.shift-page {
    min-height: 100%;
    padding: 28px;
    background: linear-gradient(180deg, #f8f6f2 0%, #f3f5f8 100%);
}
.shift-shell {
    max-width: 1120px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.shift-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 18px;
    padding: 24px;
    box-shadow: 0 10px 28px rgba(15, 23, 42, .04);
}
.shift-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
}
.shift-title {
    margin: 0;
    font-size: 24px;
    font-weight: 800;
    color: #111827;
}
.shift-sub {
    margin: 8px 0 0;
    font-size: 14px;
    line-height: 1.7;
    color: #6b7280;
    max-width: 720px;
}
.shift-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.shift-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 16px;
    border-radius: 10px;
    border: 1px solid transparent;
    background: #fff;
    color: #121212;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all .15s ease;
}
.shift-btn-primary {
    background: linear-gradient(135deg, #fe5f04, #ff7c30);
    border-color: #fe5f04;
    color: #fff;
}
.shift-btn-primary:hover {
    opacity: .94;
}
.shift-btn-ghost {
    border-color: #e1dee3;
}
.shift-btn-ghost:hover {
    background: #f9fafb;
}
.shift-btn-danger {
    border-color: #fecaca;
    background: #fef2f2;
    color: #b91c1c;
    padding: 7px 12px;
    font-size: 12px;
}
.shift-btn-sm {
    padding: 7px 12px;
    font-size: 12px;
}
.shift-banner {
    padding: 14px 16px;
    border-radius: 12px;
    background: #eff6ff;
    border: 1px solid #dbeafe;
    color: #1d4ed8;
    font-size: 13px;
    font-weight: 600;
}
.shift-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
.shift-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.shift-label {
    font-size: 12px;
    font-weight: 700;
    color: #374151;
}
.shift-input,
.shift-select {
    height: 42px;
    border: 1px solid #e1dee3;
    border-radius: 10px;
    padding: 0 12px;
    background: #fff;
    color: #20222a;
    font-size: 14px;
}
.shift-hint {
    font-size: 11px;
    color: #6b7280;
    line-height: 1.5;
}
.shift-table-wrap {
    overflow-x: auto;
}
.shift-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.shift-table th {
    text-align: left;
    padding: 12px 14px;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: #6b7280;
}
.shift-table td {
    padding: 14px;
    border-bottom: 1px solid #f1f5f9;
    color: #1f2937;
    vertical-align: middle;
}
.shift-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
}
.shift-badge-active {
    background: #ecfdf5;
    color: #047857;
}
.shift-badge-default {
    background: #f3f4f6;
    color: #4b5563;
}
.shift-badge-inactive {
    background: #fef2f2;
    color: #b91c1c;
}
.shift-time-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 8px;
    background: #fff7ed;
    color: #c2410c;
    font-weight: 700;
    font-size: 12px;
}
.shift-tag-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 8px;
    background: #f5f3ff;
    color: #6d28d9;
    font-weight: 700;
    font-size: 12px;
}
@media (max-width: 900px) {
    .shift-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 640px) {
    .shift-page {
        padding: 18px;
    }
    .shift-grid {
        grid-template-columns: 1fr;
    }
    .shift-head {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
@endpush

@section('content')
<div class="shift-page">
    <div class="shift-shell">
        @if(session('success'))
            <div class="shift-card" style="border-color:#bbf7d0;background:#f0fdf4;color:#166534;font-size:13px;font-weight:700;">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="shift-card" style="border-color:#fecaca;background:#fef2f2;color:#b91c1c;font-size:13px;">
                <ul style="margin:0;padding-left:18px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="shift-card">
            <div class="shift-head">
                <div>
                    <h2 class="shift-title">Shift Management</h2>
                    <p class="shift-sub">Configure branch-wise shift timings (start &amp; end time) and morning login tag time. Attendance late tracking, dashboard counts, early-checkout alerts, and payroll LOP calculations automatically follow each branch's configured shift &amp; tag time.</p>
                </div>
                <div class="shift-actions">
                    <a href="{{ route('hrms.masters.index') }}" class="shift-btn shift-btn-ghost">Back to HRMS Masters</a>
                </div>
            </div>
        </div>

        <div class="shift-card">
            <div class="shift-banner">
                Example: For <strong>Coimbatore HO</strong>, set Shift Start <strong>09:30 AM</strong>, Shift End <strong>06:30 PM</strong>, and Morning Tag Time <strong>09:40 AM</strong>. Logins after Tag Time are marked Late across attendance &amp; payroll.
            </div>

            <form method="POST" action="{{ route('hrms.masters.shifts.store') }}" id="shiftConfigForm" style="margin-top:20px;">
                @csrf
                <div style="font-size:16px;font-weight:800;color:#111827;margin-bottom:14px;">Configure Branch Shift &amp; Tag Time</div>

                <div class="shift-grid">
                    <div class="shift-field">
                        <label class="shift-label" for="branch_id">Branch <span style="color:#dc2626;">*</span></label>
                        <select name="branch_id" id="branch_id" class="shift-select" required>
                            <option value="">Select Branch</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ (string) old('branch_id') === (string) $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}@if($branch->code) ({{ $branch->code }})@endif
                                </option>
                            @endforeach
                        </select>
                        <div class="shift-hint">Select the branch to assign shift &amp; tag timing.</div>
                    </div>

                    <div class="shift-field">
                        <label class="shift-label" for="shift_name">Shift Name</label>
                        <input type="text" name="shift_name" id="shift_name" class="shift-input" placeholder="e.g. General Shift" value="{{ old('shift_name', 'General Shift') }}">
                        <div class="shift-hint">Optional label for this branch shift.</div>
                    </div>

                    <div class="shift-field">
                        <label class="shift-label" for="shift_start_time">Shift Start Time <span style="color:#dc2626;">*</span></label>
                        <input type="time" name="shift_start_time" id="shift_start_time" class="shift-input" value="{{ old('shift_start_time', '09:30') }}" required>
                        <div class="shift-hint">Standard shift start (e.g. 09:30).</div>
                    </div>

                    <div class="shift-field">
                        <label class="shift-label" for="shift_end_time">Shift End Time <span style="color:#dc2626;">*</span></label>
                        <input type="time" name="shift_end_time" id="shift_end_time" class="shift-input" value="{{ old('shift_end_time', $defaultEndTime) }}" required>
                        <div class="shift-hint">Standard checkout time (e.g. 18:30).</div>
                    </div>

                    <div class="shift-field">
                        <label class="shift-label" for="tag_time">Tag Time (Morning Login) <span style="color:#dc2626;">*</span></label>
                        <input type="time" name="tag_time" id="tag_time" class="shift-input" value="{{ old('tag_time', '09:40') }}" required>
                        <div class="shift-hint">Grace cutoff for morning login (e.g. 09:40). Logins after this are Late.</div>
                    </div>

                    <div class="shift-field">
                        <label class="shift-label" for="is_active">Status</label>
                        <select name="is_active" id="is_active" class="shift-select">
                            <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ old('is_active') === '0' ? 'selected' : '' }}>Inactive (Use Company Default)</option>
                        </select>
                        <div class="shift-hint">Inactive shifts fall back to company defaults.</div>
                    </div>
                </div>

                <div style="margin-top:18px;display:flex;justify-content:flex-end;gap:10px;">
                    <button type="button" class="shift-btn shift-btn-ghost" onclick="resetShiftForm()">Reset</button>
                    <button type="submit" class="shift-btn shift-btn-primary">Save Branch Shift</button>
                </div>
            </form>
        </div>

        <div class="shift-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;gap:12px;flex-wrap:wrap;">
                <div>
                    <div style="font-size:16px;font-weight:800;color:#111827;">Branch-Wise Shift Configuration</div>
                    <div class="shift-hint">Branches without a custom shift inherit company default (Tag Time: {{ \Carbon\Carbon::createFromFormat('H:i', $defaultTagTime)->format('h:i A') }}, Checkout: {{ \Carbon\Carbon::createFromFormat('H:i', $defaultEndTime)->format('h:i A') }}).</div>
                </div>
            </div>

            <div class="shift-table-wrap">
                <table class="shift-table">
                    <thead>
                        <tr>
                            <th>Branch</th>
                            <th>Shift Name</th>
                            <th>Shift Timing</th>
                            <th>Tag Time (Morning Login)</th>
                            <th>Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($branches as $branch)
                            @php
                                $shift = $shiftsByBranch->get($branch->id);
                                $startShort = $shift ? substr((string) $shift->shift_start_time, 0, 5) : '09:30';
                                $endShort = $shift ? substr((string) $shift->shift_end_time, 0, 5) : $defaultEndTime;
                                $tagShort = $shift ? substr((string) $shift->tag_time, 0, 5) : $defaultTagTime;
                            @endphp
                            <tr>
                                <td>
                                    <div style="font-weight:700;color:#111827;">{{ $branch->name }}</div>
                                    @if($branch->code)
                                        <div style="font-size:11px;color:#6b7280;">{{ $branch->code }}</div>
                                    @endif
                                </td>
                                <td>{{ $shift?->shift_name ?: 'Company Default' }}</td>
                                <td>
                                    <span class="shift-time-pill">
                                        {{ \Carbon\Carbon::createFromFormat('H:i', $startShort)->format('h:i A') }}
                                        &ndash;
                                        {{ \Carbon\Carbon::createFromFormat('H:i', $endShort)->format('h:i A') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="shift-tag-pill">
                                        {{ \Carbon\Carbon::createFromFormat('H:i', $tagShort)->format('h:i A') }}
                                    </span>
                                </td>
                                <td>
                                    @if(!$shift)
                                        <span class="shift-badge shift-badge-default">Default Fallback</span>
                                    @elseif($shift->is_active)
                                        <span class="shift-badge shift-badge-active">Active</span>
                                    @else
                                        <span class="shift-badge shift-badge-inactive">Inactive</span>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <button
                                        type="button"
                                        class="shift-btn shift-btn-ghost shift-btn-sm js-edit-shift"
                                        data-branch-id="{{ $branch->id }}"
                                        data-shift-name="{{ $shift?->shift_name ?? 'General Shift' }}"
                                        data-start-time="{{ $startShort }}"
                                        data-end-time="{{ $endShort }}"
                                        data-tag-time="{{ $tagShort }}"
                                        data-is-active="{{ $shift ? ($shift->is_active ? '1' : '0') : '1' }}"
                                    >
                                        {{ $shift ? 'Edit' : 'Configure' }}
                                    </button>
                                    @if($shift)
                                        <form method="POST" action="{{ route('hrms.masters.shifts.destroy', $shift) }}" style="display:inline-block;margin-left:6px;" onsubmit="return confirm('Remove custom shift for {{ addslashes($branch->name) }} and revert to company default?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="shift-btn shift-btn-danger">Reset</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center;color:#6b7280;padding:24px;">No active branches found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function setSelectValue(selectId, value) {
    const el = document.getElementById(selectId);
    if (!el) return;

    const strVal = String(value ?? '');
    el.value = strVal;

    if (window.jQuery && window.jQuery(el).data('select2')) {
        window.jQuery(el).val(strVal).trigger('change');
    } else {
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }
}

function editBranchShift(branchId, shiftName, startTime, endTime, tagTime, isActive) {
    setSelectValue('branch_id', branchId);
    document.getElementById('shift_name').value = shiftName || 'General Shift';
    document.getElementById('shift_start_time').value = startTime || '09:30';
    document.getElementById('shift_end_time').value = endTime || '18:30';
    document.getElementById('tag_time').value = tagTime || '09:40';
    setSelectValue('is_active', isActive ?? '1');

    const form = document.getElementById('shiftConfigForm');
    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    setTimeout(() => document.getElementById('shift_start_time').focus(), 250);
}

function resetShiftForm() {
    setSelectValue('branch_id', '');
    document.getElementById('shift_name').value = 'General Shift';
    document.getElementById('shift_start_time').value = '09:30';
    document.getElementById('shift_end_time').value = '{{ $defaultEndTime }}';
    document.getElementById('tag_time').value = '09:40';
    setSelectValue('is_active', '1');
}

document.addEventListener('click', function (event) {
    const btn = event.target.closest('.js-edit-shift');
    if (!btn) return;

    editBranchShift(
        btn.dataset.branchId,
        btn.dataset.shiftName,
        btn.dataset.startTime,
        btn.dataset.endTime,
        btn.dataset.tagTime,
        btn.dataset.isActive
    );
});
</script>
@endpush
