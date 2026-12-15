@extends('layouts.app')

@section('title', 'Lag Management - myAgenci.ai')

@push('styles')
<style>
.lag-page { min-height: 100%; padding: 24px; background: linear-gradient(180deg, #f7f5f1 0%, #f3f6fa 100%); }
.lag-shell { max-width: 1440px; margin: 0 auto; display: flex; flex-direction: column; gap: 18px; }
.lag-topbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 24px; border: 1px solid #e7e5e4; border-radius: 24px; background: linear-gradient(135deg, #fffbeb 0%, #ffffff 58%, #fff7ed 100%); box-shadow: 0 14px 38px rgba(15, 23, 42, 0.05); flex-wrap: wrap; }
.lag-kicker { display: inline-flex; align-items: center; gap: 8px; padding: 7px 12px; border-radius: 999px; background: #fef3c7; color: #b45309; font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
.lag-title { margin: 12px 0 6px; font-size: 28px; font-weight: 800; color: #111827; }
.lag-subtitle { margin: 0; font-size: 14px; line-height: 1.6; color: #6b7280; max-width: 780px; }
.lag-actions { display: flex; align-items: center; gap: 10px; }
.lag-btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 14px; border-radius: 12px; border: 1px solid #e5e7eb; background: #fff; color: #111827; font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; transition: all .15s ease; }
.lag-btn:hover { border-color: #fde68a; background: #fffbeb; color: #b45309; }
.lag-btn-primary { border-color: transparent; background: linear-gradient(135deg, #d97706, #f59e0b); color: #fff; box-shadow: 0 6px 18px rgba(217, 119, 6, 0.22); }
.lag-btn-primary:hover { color: #fff; background: linear-gradient(135deg, #b45309, #d97706); }
.lag-btn-sm { padding: 6px 10px; font-size: 12px; border-radius: 8px; }
.lag-btn-success { border-color: #bbf7d0; background: #f0fdf4; color: #15803d; }
.lag-btn-success:hover { border-color: #86efac; background: #dcfce7; color: #166534; }

.lag-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.lag-stat { position: relative; overflow: hidden; padding: 20px; border-radius: 22px; border: 1px solid #e7e5e4; background: #fff; box-shadow: 0 10px 28px rgba(15, 23, 42, 0.04); }
.lag-stat::before { content: ''; position: absolute; inset: 0 auto 0 0; width: 5px; border-radius: 999px; background: var(--stat-accent, #f59e0b); }
.lag-stat-label { font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #94a3b8; }
.lag-stat-value { margin-top: 8px; font-size: 30px; font-weight: 900; color: #0f172a; letter-spacing: -.03em; }
.lag-stat-note { margin-top: 8px; padding-top: 8px; border-top: 1px solid #f1f5f9; font-size: 12px; color: #64748b; }

.lag-tabs { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 10px; border-radius: 18px; background: #fff; border: 1px solid #e5e7eb; box-shadow: 0 6px 20px rgba(15, 23, 42, 0.03); }
.lag-tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; border-radius: 12px; border: 1px solid transparent; background: #f8fafc; color: #475569; font-size: 13px; font-weight: 700; text-decoration: none; transition: all .15s ease; }
.lag-tab:hover { background: #fffbeb; color: #b45309; border-color: #fde68a; }
.lag-tab.is-active { background: linear-gradient(135deg, #d97706, #f59e0b); color: #fff; box-shadow: 0 6px 16px rgba(217, 119, 6, 0.22); }
.lag-tab-badge { padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 800; background: rgba(15, 23, 42, 0.08); color: inherit; }
.lag-tab.is-active .lag-tab-badge { background: rgba(255, 255, 255, 0.24); color: #fff; }

.lag-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04); }
.lag-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 20px; border-bottom: 1px solid #f1f5f9; flex-wrap: wrap; }
.lag-card-title { font-size: 15px; font-weight: 800; color: #111827; }
.lag-card-subtitle { margin-top: 2px; font-size: 12px; color: #6b7280; }
.lag-body { padding: 18px 20px; }

.lag-form { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; align-items: end; }
.lag-field { display: flex; flex-direction: column; gap: 6px; }
.lag-label { font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #64748b; }
.lag-input, .lag-select { width: 100%; padding: 10px 12px; border-radius: 10px; border: 1px solid #e2e8f0; background: #f8fafc; color: #0f172a; font-size: 13px; outline: none; }
.lag-input:focus, .lag-select:focus { border-color: #f59e0b; background: #fff; box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.12); }

.lag-table-wrap { overflow-x: auto; }
.lag-table { width: 100%; border-collapse: collapse; min-width: 1050px; }
.lag-table th { padding: 12px 16px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #64748b; white-space: nowrap; }
.lag-table td { padding: 14px 16px; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #1e293b; vertical-align: middle; }
.lag-table tr:hover td { background: #fffdf7; }

.lag-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; white-space: nowrap; }
.lag-badge-critical { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.lag-badge-overdue { background: #fff7ed; color: #ea580c; border: 1px solid #fed7aa; }
.lag-badge-today { background: #fefce8; color: #ca8a04; border: 1px solid #fef08a; }
.lag-type-chip { display: inline-flex; padding: 4px 9px; border-radius: 8px; background: #f1f5f9; color: #334155; font-size: 11px; font-weight: 700; white-space: nowrap; }

.lag-emp-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.lag-emp-card { padding: 14px; border-radius: 14px; border: 1px solid #e2e8f0; background: #f8fafc; display: flex; flex-direction: column; gap: 8px; }
.lag-emp-name { font-size: 13px; font-weight: 800; color: #0f172a; }
.lag-emp-counts { display: flex; gap: 6px; flex-wrap: wrap; }

@media (max-width: 1100px) {
    .lag-stats, .lag-emp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .lag-form { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 640px) {
    .lag-stats, .lag-emp-grid, .lag-form { grid-template-columns: 1fr; }
}
</style>
@endpush

@section('content')
<div class="lag-page">
    <div class="lag-shell">
        <div class="lag-topbar">
            <div>
                <span class="lag-kicker">Workflow Bottleneck &amp; SLA Tracker</span>
                <h1 class="lag-title">Lag Management</h1>
                <p class="lag-subtitle">Track unclosed today tasks, overdue CRM follow-ups, pending welcome calls, stuck approvals, overdue project deliveries, and open support tickets in one place.</p>
            </div>
            <div class="lag-actions">
                <a href="{{ route('lag-management.index', request()->query()) }}" class="lag-btn lag-btn-primary">Refresh Lags</a>
            </div>
        </div>

        <div class="lag-stats">
            <div class="lag-stat" style="--stat-accent: #f59e0b;">
                <div class="lag-stat-label">Total Active Lags</div>
                <div class="lag-stat-value">{{ $summary['total'] }}</div>
                <div class="lag-stat-note">Across tasks, welcome calls, approvals &amp; delivery</div>
            </div>
            <div class="lag-stat" style="--stat-accent: #dc2626;">
                <div class="lag-stat-label">Critical Lags (3+ Days)</div>
                <div class="lag-stat-value" style="color: #dc2626;">{{ $summary['critical'] }}</div>
                <div class="lag-stat-note">Immediate escalation needed</div>
            </div>
            <div class="lag-stat" style="--stat-accent: #ea580c;">
                <div class="lag-stat-label">Today &amp; Overdue Tasks</div>
                <div class="lag-stat-value" style="color: #ea580c;">{{ $summary['tasks'] }}</div>
                <div class="lag-stat-note">CRM reminders, Production tasks &amp; HRMS tasks</div>
            </div>
            <div class="lag-stat" style="--stat-accent: #2563eb;">
                <div class="lag-stat-label">Welcome Calls Pending</div>
                <div class="lag-stat-value" style="color: #2563eb;">{{ $summary['welcome_call'] }}</div>
                <div class="lag-stat-note">OVP / Welcome call not yet completed</div>
            </div>
        </div>

        @php
            $baseParams = request()->except(['page', 'category']);
        @endphp
        <div class="lag-tabs">
            <a href="{{ route('lag-management.index', array_merge($baseParams, ['category' => 'all'])) }}" class="lag-tab {{ $category === 'all' ? 'is-active' : '' }}">
                All Lags <span class="lag-tab-badge">{{ $summary['total'] }}</span>
            </a>
            <a href="{{ route('lag-management.index', array_merge($baseParams, ['category' => 'tasks'])) }}" class="lag-tab {{ $category === 'tasks' ? 'is-active' : '' }}">
                Tasks &amp; Follow-ups <span class="lag-tab-badge">{{ $summary['tasks'] }}</span>
            </a>
            <a href="{{ route('lag-management.index', array_merge($baseParams, ['category' => 'welcome_call'])) }}" class="lag-tab {{ $category === 'welcome_call' ? 'is-active' : '' }}">
                Welcome Calls <span class="lag-tab-badge">{{ $summary['welcome_call'] }}</span>
            </a>
            <a href="{{ route('lag-management.index', array_merge($baseParams, ['category' => 'approvals'])) }}" class="lag-tab {{ $category === 'approvals' ? 'is-active' : '' }}">
                Pending Approvals <span class="lag-tab-badge">{{ $summary['approvals'] }}</span>
            </a>
            <a href="{{ route('lag-management.index', array_merge($baseParams, ['category' => 'delivery'])) }}" class="lag-tab {{ $category === 'delivery' ? 'is-active' : '' }}">
                Delivery, Support &amp; Invoices <span class="lag-tab-badge">{{ $summary['delivery'] }}</span>
            </a>
        </div>

        <div class="lag-card">
            <div class="lag-head">
                <div>
                    <div class="lag-card-title">Filter Lags</div>
                    <div class="lag-card-subtitle">Narrow down delays by severity, branch, employee, or keyword</div>
                </div>
            </div>
            <div class="lag-body">
                <form method="GET" action="{{ route('lag-management.index') }}" class="lag-form">
                    <input type="hidden" name="category" value="{{ $category }}">
                    <div class="lag-field">
                        <label class="lag-label" for="severity">Severity</label>
                        <select id="severity" name="severity" class="lag-select">
                            <option value="all" {{ $severity === 'all' ? 'selected' : '' }}>All Severities</option>
                            <option value="critical" {{ $severity === 'critical' ? 'selected' : '' }}>Critical (3+ Days)</option>
                            <option value="overdue" {{ $severity === 'overdue' ? 'selected' : '' }}>Overdue (1-2 Days)</option>
                            <option value="today" {{ $severity === 'today' ? 'selected' : '' }}>Due Today / Pending</option>
                        </select>
                    </div>
                    <div class="lag-field">
                        <label class="lag-label" for="branch_id">Branch</label>
                        <select id="branch_id" name="branch_id" class="lag-select">
                            <option value="">All Branches</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" @selected((string) $branchId === (string) $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lag-field">
                        <label class="lag-label" for="assigned_to">Employee</label>
                        <select id="assigned_to" name="assigned_to" class="lag-select">
                            <option value="">All Employees</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" @selected((string) $assignedTo === (string) $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lag-field">
                        <label class="lag-label" for="search">Search</label>
                        <input id="search" type="text" name="search" class="lag-input" value="{{ $search }}" placeholder="Client, task, employee...">
                    </div>
                    <div class="lag-field" style="flex-direction: row; gap: 8px;">
                        <button type="submit" class="lag-btn lag-btn-primary">Apply</button>
                        <a href="{{ route('lag-management.index') }}" class="lag-btn">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        @if($employeeBreakdown->isNotEmpty())
        <div class="lag-card">
            <div class="lag-head">
                <div>
                    <div class="lag-card-title">Employee Lag Breakdown</div>
                    <div class="lag-card-subtitle">Top owners with pending lags in current scope</div>
                </div>
            </div>
            <div class="lag-body">
                <div class="lag-emp-grid">
                    @foreach($employeeBreakdown as $emp)
                        <div class="lag-emp-card">
                            <div class="lag-emp-name">{{ $emp['name'] }} ({{ $emp['total'] }})</div>
                            <div class="lag-emp-counts">
                                @if($emp['critical'] > 0)
                                    <span class="lag-badge lag-badge-critical">{{ $emp['critical'] }} Critical</span>
                                @endif
                                @if($emp['overdue'] > 0)
                                    <span class="lag-badge lag-badge-overdue">{{ $emp['overdue'] }} Overdue</span>
                                @endif
                                @if($emp['today'] > 0)
                                    <span class="lag-badge lag-badge-today">{{ $emp['today'] }} Today</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        <div class="lag-card">
            <div class="lag-head">
                <div>
                    <div class="lag-card-title">Lag Action List</div>
                    <div class="lag-card-subtitle">Showing {{ $paginatedLags->total() }} pending items sorted by highest delay</div>
                </div>
            </div>
            <div class="lag-table-wrap">
                <table class="lag-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Title &amp; Details</th>
                            <th>Owner</th>
                            <th>Branch</th>
                            <th>Due / Ref Date</th>
                            <th>Lag Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($paginatedLags as $row)
                            <tr id="lag-row-{{ $row['source_type'] }}-{{ $row['source_id'] }}">
                                <td><span class="lag-type-chip">{{ $row['type_label'] }}</span></td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a;">{{ $row['title'] }}</div>
                                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">{{ $row['subtitle'] ?: '-' }}</div>
                                </td>
                                <td style="font-weight: 600;">{{ $row['owner_name'] }}</td>
                                <td>{{ $row['branch_name'] }}</td>
                                <td>{{ $row['due_date'] }}</td>
                                <td>
                                    @if($row['severity'] === 'critical')
                                        <span class="lag-badge lag-badge-critical">{{ $row['lag_days'] }}d Critical</span>
                                    @elseif($row['severity'] === 'overdue')
                                        <span class="lag-badge lag-badge-overdue">{{ $row['lag_days'] }}d Overdue</span>
                                    @else
                                        <span class="lag-badge lag-badge-today">Due Today</span>
                                    @endif
                                </td>
                                <td>
                                    <div style="display: flex; gap: 6px; align-items: center;">
                                        @if(!empty($row['can_resolve']))
                                            <button type="button"
                                                class="lag-btn lag-btn-sm lag-btn-success"
                                                onclick="quickResolveLag('{{ $row['source_type'] }}', {{ $row['source_id'] }}, this)">
                                                Close
                                            </button>
                                        @endif
                                        <a href="{{ $row['action_url'] }}" class="lag-btn lag-btn-sm">Open</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 36px; color: #64748b; font-weight: 600;">
                                    No active lags found for the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($paginatedLags->hasPages())
                <div class="lag-body" style="border-top: 1px solid #f1f5f9;">
                    {{ $paginatedLags->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
async function quickResolveLag(sourceType, sourceId, btn) {
    if (!confirm('Mark this task as completed?')) return;
    btn.disabled = true;
    btn.textContent = 'Closing...';
    try {
        const res = await fetch('{{ route("lag-management.quick-resolve") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ source_type: sourceType, source_id: sourceId })
        });
        const data = await res.json();
        if (res.ok && data.success) {
            const row = document.getElementById('lag-row-' + sourceType + '-' + sourceId);
            if (row) row.remove();
        } else {
            alert(data.message || 'Failed to close task');
            btn.disabled = false;
            btn.textContent = 'Close';
        }
    } catch (e) {
        alert('Error closing task');
        btn.disabled = false;
        btn.textContent = 'Close';
    }
}
</script>
@endpush
