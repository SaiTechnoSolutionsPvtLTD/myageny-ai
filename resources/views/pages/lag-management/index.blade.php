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

.lag-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; align-items: stretch; }
.lag-stat { position: relative; overflow: hidden; padding: 0; border-radius: 22px; border: 1px solid rgba(255, 255, 255, 0.22); background: var(--stat-grad, linear-gradient(135deg, #f59e0b 0%, #ea580c 100%)); box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.32), 0 14px 30px -6px var(--stat-shadow, rgba(234, 88, 12, 0.28)); transition: transform .22s cubic-bezier(.22,1,.36,1), box-shadow .22s ease; display: flex; flex-direction: column; color: #fff; height: 100%; }
.lag-stat::before { content: ''; position: absolute; left: -30px; bottom: -40px; width: 120px; height: 120px; border-radius: 999px; background: rgba(255, 255, 255, 0.08); pointer-events: none; }
.lag-stat::after { content: ''; position: absolute; right: -28px; top: -28px; width: 136px; height: 136px; border-radius: 999px; background: radial-gradient(circle, rgba(255, 255, 255, 0.22) 0%, rgba(255, 255, 255, 0.04) 70%); pointer-events: none; }
.lag-stat-clickable { cursor: pointer; text-align: left; width: 100%; }
.lag-stat-clickable:hover { transform: translateY(-5px) scale(1.01); box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.4), 0 22px 42px -6px var(--stat-shadow, rgba(234, 88, 12, 0.4)); }
.lag-stat-top { position: relative; z-index: 1; padding: 20px 20px 16px; flex: 1; display: flex; flex-direction: column; justify-content: space-between; gap: 12px; }
.lag-stat-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.lag-stat-icon { width: 42px; height: 42px; border-radius: 13px; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(8px); color: #fff; border: 1px solid rgba(255, 255, 255, 0.3); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; transition: transform .22s ease; }
.lag-stat-clickable:hover .lag-stat-icon { transform: scale(1.08) rotate(-4deg); }
.lag-stat-label { font-size: 15px; font-weight: 800; color: #fff; letter-spacing: -.01em; line-height: 1.25; }
.lag-stat-desc { font-size: 11.5px; color: rgba(255, 255, 255, 0.85); margin-top: 4px; line-height: 1.4; }
.lag-stat-metric { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-top: 4px; }
.lag-stat-value { font-size: 38px; font-weight: 900; color: #fff; letter-spacing: -.04em; line-height: 1; text-shadow: 0 3px 12px rgba(0, 0, 0, 0.14); }
.lag-stat-unit { font-size: 10.5px; font-weight: 800; color: rgba(255, 255, 255, 0.92); text-transform: uppercase; letter-spacing: .08em; padding: 3px 8px; border-radius: 999px; background: rgba(255, 255, 255, 0.16); }
.lag-stat-bar { height: 6px; border-radius: 999px; background: rgba(255, 255, 255, 0.22); overflow: hidden; display: flex; gap: 2px; }
.lag-stat-bar-seg { height: 100%; border-radius: 999px; }
.lag-stat-pills { display: flex; gap: 6px; flex-wrap: wrap; min-height: 26px; align-items: center; }
.lag-stat-pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; background: rgba(15, 23, 42, 0.2); color: #fff; border: 1px solid rgba(255, 255, 255, 0.2); backdrop-filter: blur(4px); }
.lag-stat-pill-dot { width: 6px; height: 6px; border-radius: 999px; background: #fff; flex-shrink: 0; }
.lag-stat-foot { position: relative; z-index: 1; padding: 11px 20px; background: rgba(15, 23, 42, 0.18); border-top: 1px solid rgba(255, 255, 255, 0.18); display: flex; align-items: center; justify-content: space-between; font-size: 12px; font-weight: 700; color: rgba(255, 255, 255, 0.95); transition: background .2s ease; }
.lag-stat-arrow { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 999px; background: rgba(255, 255, 255, 0.2); transition: transform .2s ease, background .2s ease; }
.lag-stat-clickable:hover .lag-stat-foot { background: rgba(15, 23, 42, 0.3); }
.lag-stat-clickable:hover .lag-stat-arrow { transform: translateX(3px); background: rgba(255, 255, 255, 0.32); }

.lag-modal-backdrop { position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.55); display: none; padding: 0; }
.lag-modal-backdrop.is-open { display: flex; }
.lag-modal { width: 100vw; height: 100vh; max-width: 100vw; max-height: 100vh; background: #fff; border-radius: 0; border: none; box-shadow: none; display: flex; flex-direction: column; overflow: hidden; }
.lag-modal-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 22px; border-bottom: 1px solid #f1f5f9; background: #fffdf7; }
.lag-modal-title { font-size: 18px; font-weight: 800; color: #0f172a; margin: 0; }
.lag-modal-sub { font-size: 12px; color: #64748b; margin-top: 2px; }
.lag-modal-close { width: 34px; height: 34px; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #334155; font-size: 20px; line-height: 1; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; }
.lag-modal-close:hover { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
.lag-modal-toolbar { padding: 12px 22px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; background: #f8fafc; }
.lag-modal-body { overflow: auto; flex: 1; }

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
.lag-badge-green { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }
.lag-type-chip { display: inline-flex; padding: 4px 9px; border-radius: 8px; background: #f1f5f9; color: #334155; font-size: 11px; font-weight: 700; white-space: nowrap; }

.lag-emp-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.lag-emp-card { padding: 14px; border-radius: 14px; border: 1px solid #e2e8f0; background: #f8fafc; display: flex; flex-direction: column; gap: 8px; }
.lag-emp-name { font-size: 13px; font-weight: 800; color: #0f172a; }
.lag-emp-counts { display: flex; gap: 6px; flex-wrap: wrap; }
.lag-acc-row { cursor: pointer; user-select: none; }
.lag-acc-row td { background: #f5f3ff !important; border-top: 1px solid #ddd6fe; border-bottom: 1px solid #ddd6fe; padding: 13px 16px; transition: background .15s ease; }
.lag-acc-row:hover td { background: #ede9fe !important; }
.lag-acc-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.lag-acc-title { display: inline-flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 800; color: #4c1d95; }
.lag-acc-chevron { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 7px; background: #ddd6fe; color: #5b21b6; font-size: 12px; transition: transform .18s ease; }
.lag-acc-row.is-open .lag-acc-chevron { transform: rotate(90deg); }
.lag-acc-badges { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.lag-acc-child.is-hidden { display: none; }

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
                <p class="lag-subtitle">Track Reminder Overdue, First Contact Lag, Meeting Overdue, Welcome Call Pending, and Timesheet Pending in one place. Click any card to view full details.</p>
            </div>
            <div class="lag-actions">
                <a href="{{ route('lag-management.index', request()->query()) }}" class="lag-btn lag-btn-primary">Refresh Lags</a>
            </div>
        </div>

        @php
            $cardThemes = [
                'reminder_overdue' => [
                    'grad'   => 'linear-gradient(135deg, #f59e0b 0%, #ea580c 100%)',
                    'shadow' => 'rgba(234, 88, 12, 0.28)',
                    'icon'   => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
                ],
                'first_contact' => [
                    'grad'   => 'linear-gradient(135deg, #3b82f6 0%, #6366f1 100%)',
                    'shadow' => 'rgba(79, 70, 229, 0.28)',
                    'icon'   => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
                ],
                'meeting_overdue' => [
                    'grad'   => 'linear-gradient(135deg, #f43f5e 0%, #dc2626 100%)',
                    'shadow' => 'rgba(220, 38, 38, 0.28)',
                    'icon'   => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
                ],
                'welcome_call' => [
                    'grad'   => 'linear-gradient(135deg, #14b8a6 0%, #059669 100%)',
                    'shadow' => 'rgba(5, 150, 105, 0.28)',
                    'icon'   => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
                ],
                'timesheet_pending' => [
                    'grad'   => 'linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%)',
                    'shadow' => 'rgba(109, 40, 217, 0.28)',
                    'icon'   => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
                ],
                'candidates_leave' => [
                    'grad'   => 'linear-gradient(135deg, #ec4899 0%, #db2777 100%)',
                    'shadow' => 'rgba(219, 39, 119, 0.28)',
                    'icon'   => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="18" y1="8" x2="23" y2="13"/><line x1="23" y1="8" x2="18" y2="13"/></svg>',
                ],
                'employee_permission' => [
                    'grad'   => 'linear-gradient(135deg, #06b6d4 0%, #0284c7 100%)',
                    'shadow' => 'rgba(2, 132, 199, 0.28)',
                    'icon'   => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>',
                ],
                'employee_late_attendance' => [
                    'grad'   => 'linear-gradient(135deg, #f97316 0%, #b91c1c 100%)',
                    'shadow' => 'rgba(185, 28, 28, 0.28)',
                    'icon'   => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 15 15"/><line x1="12" y1="2" x2="12" y2="4"/></svg>',
                ],
                'outstanding_amount' => [
                    'grad'   => 'linear-gradient(135deg, #10b981 0%, #047857 100%)',
                    'shadow' => 'rgba(4, 120, 87, 0.28)',
                    'icon'   => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>',
                ],
            ];
        @endphp
        <div class="lag-stats">
            @foreach($cards as $cardKey => $card)
                @php
                    $theme = $cardThemes[$cardKey] ?? ['grad' => 'linear-gradient(135deg, #0ea5e9 0%, #2563eb 100%)', 'shadow' => 'rgba(37, 99, 235, 0.25)', 'icon' => ''];
                    $totalCount = max(1, (int) $card['total']);
                    $critPct = $card['total'] > 0 ? round(($card['critical'] / $totalCount) * 100) : 0;
                    $overPct = $card['total'] > 0 ? round(($card['overdue'] / $totalCount) * 100) : 0;
                    $todayPct = $card['total'] > 0 ? max(0, 100 - $critPct - $overPct) : 0;
                @endphp
                <button type="button" class="lag-stat lag-stat-clickable" style="--stat-grad: {{ $theme['grad'] }}; --stat-shadow: {{ $theme['shadow'] }};" onclick="openLagModal('{{ $cardKey }}')">
                    <div class="lag-stat-top">
                        <div class="lag-stat-head">
                            <div>
                                <div class="lag-stat-label">{{ $card['title'] }}</div>
                                <div class="lag-stat-desc">{{ $card['note'] }}</div>
                            </div>
                            <div class="lag-stat-icon">{!! $theme['icon'] !!}</div>
                        </div>

                        <div class="lag-stat-metric">
                            <div class="lag-stat-value" style="{{ !empty($card['display_value']) ? 'font-size: 28px;' : '' }}">{{ $card['display_value'] ?? $card['total'] }}</div>
                            <div class="lag-stat-unit">{{ $card['unit_label'] ?? 'Pending Lags' }}</div>
                        </div>

                        <div class="lag-stat-bar">
                            @if($critPct > 0)
                                <div class="lag-stat-bar-seg" style="width: {{ $critPct }}%; background: #fff;"></div>
                            @endif
                            @if($overPct > 0)
                                <div class="lag-stat-bar-seg" style="width: {{ $overPct }}%; background: rgba(255, 255, 255, 0.72);"></div>
                            @endif
                            @if($todayPct > 0)
                                <div class="lag-stat-bar-seg" style="width: {{ $todayPct }}%; background: rgba(255, 255, 255, 0.45);"></div>
                            @endif
                        </div>

                        <div class="lag-stat-pills">
                            @if($card['critical'] > 0)
                                <span class="lag-stat-pill"><span class="lag-stat-pill-dot" style="background:#fecaca;"></span>{{ $card['critical'] }} Critical</span>
                            @endif
                            @if($card['overdue'] > 0)
                                <span class="lag-stat-pill"><span class="lag-stat-pill-dot" style="background:#fed7aa;"></span>{{ $card['overdue'] }} Overdue</span>
                            @endif
                            @if($card['today'] > 0)
                                <span class="lag-stat-pill"><span class="lag-stat-pill-dot" style="background:#fef08a;"></span>{{ $card['today'] }} Today</span>
                            @endif
                            @if($card['total'] === 0)
                                <span class="lag-stat-pill"><span class="lag-stat-pill-dot" style="background:#bbf7d0;"></span>All clear</span>
                            @endif
                        </div>
                    </div>
                    <div class="lag-stat-foot">
                        <span>View Full Details</span>
                        <span class="lag-stat-arrow">&rarr;</span>
                    </div>
                </button>
            @endforeach
        </div>
    </div>
</div>

<div id="lagDetailModal" class="lag-modal-backdrop" onclick="if (event.target === this) closeLagModal();">
    <div class="lag-modal" role="dialog" aria-modal="true" aria-labelledby="lagModalTitle">
        <div class="lag-modal-head">
            <div>
                <h2 id="lagModalTitle" class="lag-modal-title">Lag Details</h2>
                <div id="lagModalSubtitle" class="lag-modal-sub"></div>
            </div>
            <button type="button" class="lag-modal-close" onclick="closeLagModal()" aria-label="Close modal">&times;</button>
        </div>
        <div class="lag-modal-toolbar">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; flex: 1;">
                <input id="lagModalSearch" type="text" class="lag-input" style="max-width: 340px;" placeholder="Search lead, owner, branch..." oninput="renderLagModalRows()">
                <input id="lagModalMonth" type="month" class="lag-input" style="max-width: 190px; display: none;" value="{{ now()->format('Y-m') }}" onchange="renderLagModalRows()">
                <select id="lagModalYear" class="lag-select" style="max-width: 140px; display: none;" onchange="renderLagModalRows()">
                    <option value="{{ now()->year }}">{{ now()->year }}</option>
                    <option value="{{ now()->year - 1 }}">{{ now()->year - 1 }}</option>
                </select>
                <div id="lagOutstandingViewToggle" style="display: none; align-items: center; gap: 6px; background: #e2e8f0; padding: 4px; border-radius: 10px;">
                    <button type="button" id="btnOutUserWise" class="lag-btn lag-btn-sm lag-btn-primary" onclick="setOutstandingView('user')">User Wise</button>
                    <button type="button" id="btnOutProjectWise" class="lag-btn lag-btn-sm" onclick="setOutstandingView('project')">Project Wise</button>
                </div>
            </div>
            <div id="lagModalCount" style="font-size: 12px; font-weight: 700; color: #475569;"></div>
        </div>
        <div class="lag-modal-body">
            <table class="lag-table">
                <thead id="lagModalThead">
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
                <tbody id="lagModalTbody"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const LAG_CARDS_DATA = @json($cards);
let activeLagCardKey = null;
let outstandingViewMode = 'user';

function setOutstandingView(mode) {
    outstandingViewMode = mode;
    const uBtn = document.getElementById('btnOutUserWise');
    const pBtn = document.getElementById('btnOutProjectWise');
    if (uBtn && pBtn) {
        uBtn.classList.toggle('lag-btn-primary', mode === 'user');
        pBtn.classList.toggle('lag-btn-primary', mode === 'project');
    }
    renderLagModalRows();
}

function formatInr(amount) {
    return '₹' + Number(amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeHtml(val) {
    return String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

const MONTH_FILTER_CARDS = [];
const MATRIX_CARDS = {
    employee_late_attendance: { threshold: 3, emptyLabel: 'late attendance' },
    candidates_leave:         { threshold: 1.01, emptyLabel: 'leave' },
    employee_permission:      { threshold: 3.01, emptyLabel: 'permission' },
};

function openLagModal(cardKey) {
    const card = LAG_CARDS_DATA[cardKey];
    if (!card) return;
    activeLagCardKey = cardKey;
    document.getElementById('lagModalTitle').textContent = card.title + ' (' + card.total + ')';
    document.getElementById('lagModalSubtitle').textContent = card.note;
    document.getElementById('lagModalSearch').value = '';
    const monthEl = document.getElementById('lagModalMonth');
    if (monthEl) {
        monthEl.style.display = MONTH_FILTER_CARDS.includes(cardKey) ? 'block' : 'none';
        monthEl.value = '{{ now()->format('Y-m') }}';
    }
    const yearEl = document.getElementById('lagModalYear');
    if (yearEl) {
        yearEl.style.display = MATRIX_CARDS[cardKey] ? 'block' : 'none';
        yearEl.value = '{{ now()->year }}';
    }
    const outToggle = document.getElementById('lagOutstandingViewToggle');
    if (outToggle) {
        outToggle.style.display = cardKey === 'outstanding_amount' ? 'inline-flex' : 'none';
        if (cardKey === 'outstanding_amount') {
            outstandingViewMode = 'user';
            const uBtn = document.getElementById('btnOutUserWise');
            const pBtn = document.getElementById('btnOutProjectWise');
            if (uBtn && pBtn) {
                uBtn.classList.add('lag-btn-primary');
                pBtn.classList.remove('lag-btn-primary');
            }
        }
    }
    renderLagModalRows();
    document.getElementById('lagDetailModal').classList.add('is-open');
}

function closeLagModal() {
    document.getElementById('lagDetailModal').classList.remove('is-open');
    activeLagCardKey = null;
}

const DEFAULT_MODAL_THEAD = '<tr><th>Type</th><th>Title &amp; Details</th><th>Owner</th><th>Branch</th><th>Due / Ref Date</th><th>Lag Status</th><th>Actions</th></tr>';
const LATE_MONTH_LABELS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

function renderLagModalRows() {
    const card = LAG_CARDS_DATA[activeLagCardKey];
    if (!card) return;
    const needle = document.getElementById('lagModalSearch').value.trim().toLowerCase();
    const thead = document.getElementById('lagModalThead');
    const tbody = document.getElementById('lagModalTbody');

    if (activeLagCardKey === 'outstanding_amount') {
        const filtered = (card.items || []).filter(item => {
            if (!needle) return true;
            return [item.project_name, item.client_name, item.owner_name, item.branch_name]
                .some(v => String(v || '').toLowerCase().includes(needle));
        });

        const totalFilteredOutstanding = filtered.reduce((sum, i) => sum + Number(i.outstanding_amount || 0), 0);
        document.getElementById('lagModalCount').textContent = 'Showing ' + filtered.length + ' products | Total Outstanding: ' + formatInr(totalFilteredOutstanding);

        thead.innerHTML = '<tr><th>Project / Product</th><th>Client</th><th>User</th><th>Branch</th><th style="text-align:right;">Total Price</th><th style="text-align:right;">Paid</th><th style="text-align:right;">Outstanding</th><th>Action</th></tr>';

        if (filtered.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:32px; color:#64748b; font-weight:600;">No outstanding converted products found.</td></tr>';
            return;
        }

        const buildOutRow = (row, extraClass = '', extraAttr = '') => {
            return '<tr class="' + extraClass + '" ' + extraAttr + '>'
                + '<td style="font-weight:700; color:#0f172a;">' + escapeHtml(row.project_name) + '<div style="font-size:11px; color:#64748b; font-weight:500;">Converted: ' + escapeHtml(row.converted_date) + '</div></td>'
                + '<td>' + escapeHtml(row.client_name) + '</td>'
                + '<td style="font-weight:600;">' + escapeHtml(row.owner_name) + '</td>'
                + '<td>' + escapeHtml(row.branch_name) + '</td>'
                + '<td style="text-align:right; font-weight:600;">' + formatInr(row.total_price) + '</td>'
                + '<td style="text-align:right; color:#16a34a; font-weight:600;">' + formatInr(row.paid_amount) + '</td>'
                + '<td style="text-align:right;"><span class="lag-badge lag-badge-critical">' + formatInr(row.outstanding_amount) + '</span></td>'
                + '<td><a href="' + escapeHtml(row.action_url) + '" class="lag-btn lag-btn-sm">Open</a></td>'
                + '</tr>';
        };

        if (outstandingViewMode === 'user') {
            const groups = {};
            filtered.forEach(item => {
                const owner = item.owner_name || 'Unassigned';
                if (!groups[owner]) groups[owner] = { items: [], total: 0 };
                groups[owner].items.push(item);
                groups[owner].total += Number(item.outstanding_amount || 0);
            });

            const sortedGroups = Object.entries(groups).sort((a, b) => b[1].total - a[1].total);
            const expandByDefault = needle !== '';
            let html = '';

            sortedGroups.forEach(([owner, grp], idx) => {
                const groupId = 'out-acc-' + idx;
                html += '<tr class="lag-acc-row ' + (expandByDefault ? 'is-open' : '') + '" onclick="toggleTimesheetAcc(\'' + groupId + '\', this)">'
                    + '<td colspan="8"><div class="lag-acc-head">'
                    + '<span class="lag-acc-title"><span class="lag-acc-chevron">&#9654;</span>' + escapeHtml(owner) + ' <span class="lag-type-chip" style="background:#ede9fe; color:#5b21b6;">' + grp.items.length + ' Projects</span></span>'
                    + '<span class="lag-acc-badges"><span class="lag-badge lag-badge-critical">Outstanding: ' + formatInr(grp.total) + '</span></span>'
                    + '</div></td></tr>';

                grp.items.forEach(row => {
                    html += buildOutRow(row, 'lag-acc-child' + (expandByDefault ? '' : ' is-hidden'), 'data-acc-group="' + groupId + '"');
                });
            });

            tbody.innerHTML = html;
            return;
        }

        tbody.innerHTML = filtered.map(row => buildOutRow(row)).join('');
        return;
    }

    if (MATRIX_CARDS[activeLagCardKey]) {
        const cfg = MATRIX_CARDS[activeLagCardKey];
        const yearEl = document.getElementById('lagModalYear');
        const selectedYear = yearEl ? Number(yearEl.value) : {{ now()->year }};
        const yearItems = (card.items || []).filter(i => Number(i.year) === selectedYear);
        const filtered = yearItems.filter(i => {
            if (!needle) return true;
            return [i.employee_name, i.branch_name].some(v => String(v || '').toLowerCase().includes(needle));
        });

        thead.innerHTML = '<tr><th>Employee</th><th>Branch</th>'
            + LATE_MONTH_LABELS.map(m => '<th style="text-align:center;">' + m + '</th>').join('')
            + '<th style="text-align:center;">Total</th></tr>';

        document.getElementById('lagModalCount').textContent = 'Showing ' + filtered.length + ' of ' + yearItems.length + ' employees (' + selectedYear + ')';

        if (filtered.length === 0) {
            tbody.innerHTML = '<tr><td colspan="15" style="text-align:center; padding:32px; color:#64748b; font-weight:600;">No ' + cfg.emptyLabel + ' records found for ' + selectedYear + '.</td></tr>';
            return;
        }

        tbody.innerHTML = filtered.map(row => {
            let hasExceeded = false;
            const monthCells = Array.from({ length: 12 }, (_, idx) => {
                const rawVal = Number((row.months && row.months[idx + 1]) || 0);
                const displayVal = Number.isInteger(rawVal) ? rawVal : Number(rawVal.toFixed(1));
                const isRed = rawVal >= cfg.threshold;
                if (isRed) hasExceeded = true;
                const cls = isRed ? 'lag-badge-critical' : 'lag-badge-green';
                return '<td style="text-align:center;"><span class="lag-badge ' + cls + '">' + displayVal + '</span></td>';
            }).join('');

            const totalRaw = Number(row.total || 0);
            const totalDisplay = Number.isInteger(totalRaw) ? totalRaw : Number(totalRaw.toFixed(1));
            const totalCls = (hasExceeded || totalRaw >= cfg.threshold) ? 'lag-badge-critical' : 'lag-badge-green';

            return '<tr>'
                + '<td style="font-weight:700; color:#0f172a;">' + escapeHtml(row.employee_name) + '</td>'
                + '<td>' + escapeHtml(row.branch_name) + '</td>'
                + monthCells
                + '<td style="text-align:center;"><span class="lag-badge ' + totalCls + '">' + totalDisplay + '</span></td>'
                + '</tr>';
        }).join('');
        return;
    }

    thead.innerHTML = DEFAULT_MODAL_THEAD;
    const monthEl = document.getElementById('lagModalMonth');
    const usesMonthFilter = MONTH_FILTER_CARDS.includes(activeLagCardKey);
    const selectedMonth = (usesMonthFilter && monthEl) ? monthEl.value : '';

    const items = (card.items || []).filter(item => {
        if (selectedMonth && item.month_key !== selectedMonth) {
            return false;
        }
        if (!needle) return true;
        return [item.title, item.subtitle, item.owner_name, item.branch_name, item.type_label, item.due_date]
            .some(v => String(v || '').toLowerCase().includes(needle));
    });

    const totalForScope = usesMonthFilter && selectedMonth
        ? (card.items || []).filter(i => i.month_key === selectedMonth).length
        : (card.items || []).length;

    document.getElementById('lagModalCount').textContent = 'Showing ' + items.length + ' of ' + totalForScope + ' records';

    if (items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:32px; color:#64748b; font-weight:600;">No records found.</td></tr>';
        return;
    }

    const buildRowHtml = (row, extraClass = '', extraAttr = '') => {
        let badge = '<span class="lag-badge lag-badge-today">Due Today</span>';
        if (row.severity === 'critical') {
            badge = '<span class="lag-badge lag-badge-critical">' + escapeHtml(row.lag_days) + 'd Critical</span>';
        } else if (row.severity === 'overdue') {
            badge = '<span class="lag-badge lag-badge-overdue">' + escapeHtml(row.lag_days) + 'd Overdue</span>';
        }

        const closeBtn = row.can_resolve
            ? '<button type="button" class="lag-btn lag-btn-sm lag-btn-success" onclick="quickResolveLag(\'' + escapeHtml(row.source_type) + '\', ' + Number(row.source_id) + ', this)">Close</button>'
            : '';

        return '<tr id="modal-lag-row-' + escapeHtml(row.source_type) + '-' + Number(row.source_id) + '" class="' + extraClass + '" ' + extraAttr + '>'
            + '<td><span class="lag-type-chip">' + escapeHtml(row.type_label) + '</span></td>'
            + '<td><div style="font-weight:700; color:#0f172a;">' + escapeHtml(row.title) + '</div>'
            + '<div style="font-size:12px; color:#64748b; margin-top:2px;">' + escapeHtml(row.subtitle || '-') + '</div></td>'
            + '<td style="font-weight:600;">' + escapeHtml(row.owner_name) + '</td>'
            + '<td>' + escapeHtml(row.branch_name) + '</td>'
            + '<td>' + escapeHtml(row.due_date) + '</td>'
            + '<td>' + badge + '</td>'
            + '<td><div style="display:flex; gap:6px; align-items:center;">'
            + closeBtn
            + '<a href="' + escapeHtml(row.action_url) + '" class="lag-btn lag-btn-sm">Open</a>'
            + '</div></td>'
            + '</tr>';
    };

    const ACCORDION_CARDS = ['timesheet_pending', 'reminder_overdue', 'first_contact'];

    if (ACCORDION_CARDS.includes(activeLagCardKey)) {
        const groups = {};
        items.forEach(item => {
            const owner = item.owner_name || 'Unassigned';
            if (!groups[owner]) groups[owner] = [];
            groups[owner].push(item);
        });

        const sortedGroups = Object.entries(groups).sort((a, b) => b[1].length - a[1].length);
        const expandByDefault = needle !== '';
        let html = '';

        sortedGroups.forEach(([owner, empItems], idx) => {
            const groupId = 'ts-acc-' + idx;
            const critCount = empItems.filter(i => i.severity === 'critical').length;
            const overCount = empItems.filter(i => i.severity === 'overdue').length;
            const todayCount = empItems.filter(i => i.severity === 'today').length;

            html += '<tr class="lag-acc-row ' + (expandByDefault ? 'is-open' : '') + '" data-acc-toggle="' + groupId + '" onclick="toggleTimesheetAcc(\'' + groupId + '\', this)">'
                + '<td colspan="7"><div class="lag-acc-head">'
                + '<span class="lag-acc-title"><span class="lag-acc-chevron">&#9654;</span>' + escapeHtml(owner) + ' <span class="lag-type-chip" style="background:#ede9fe; color:#5b21b6;">' + empItems.length + ' Pending</span></span>'
                + '<span class="lag-acc-badges">'
                + (critCount > 0 ? '<span class="lag-badge lag-badge-critical">' + critCount + ' Critical</span>' : '')
                + (overCount > 0 ? '<span class="lag-badge lag-badge-overdue">' + overCount + ' Overdue</span>' : '')
                + (todayCount > 0 ? '<span class="lag-badge lag-badge-today">' + todayCount + ' Today</span>' : '')
                + '</span>'
                + '</div></td></tr>';

            empItems.forEach(row => {
                html += buildRowHtml(row, 'lag-acc-child' + (expandByDefault ? '' : ' is-hidden'), 'data-acc-group="' + groupId + '"');
            });
        });

        tbody.innerHTML = html;
        return;
    }

    tbody.innerHTML = items.map(row => buildRowHtml(row)).join('');
}

function toggleTimesheetAcc(groupId, headerRow) {
    const isOpen = headerRow.classList.toggle('is-open');
    document.querySelectorAll('tr[data-acc-group="' + groupId + '"]').forEach(r => {
        r.classList.toggle('is-hidden', !isOpen);
    });
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeLagModal();
});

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
            const modalRow = document.getElementById('modal-lag-row-' + sourceType + '-' + sourceId);
            if (modalRow) modalRow.remove();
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
