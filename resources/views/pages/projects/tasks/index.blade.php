@extends('layouts.app')

@section('title', 'Production Tasks')

@push('styles')
<style>
.pts-page { min-height:100%; background:linear-gradient(180deg,#f7fbff 0%,#f8fafc 100%); font-family:'Inter',sans-serif; }
.pts-topbar { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; padding:22px 28px; background:#fff; border-bottom:1px solid #e6edf5; }
.pts-title { font-size:24px; font-weight:900; color:#111827; }
.pts-breadcrumb { font-size:12px; color:#64748b; margin-top:4px; }
.pts-actions { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.pts-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:10px 16px; border-radius:10px; border:1px solid #cbd5e1; background:#fff; color:#111827; font-size:13px; font-weight:800; text-decoration:none; cursor:pointer; transition:all 0.2s; }
.pts-btn-primary { background:#ea580c; border-color:#ea580c; color:#fff; }
.pts-btn-primary:hover { background:#c2410c; border-color:#c2410c; color:#fff; }
.pts-btn-outline { border-color:#ea580c; color:#ea580c; background:#fff; }
.pts-btn-outline:hover { background:#fff7ed; }
.pts-btn-danger { background:#ef4444; border-color:#ef4444; color:#fff; }
.pts-btn-danger:hover { background:#dc2626; border-color:#dc2626; color:#fff; }
.pts-btn.is-disabled, .pts-btn:disabled { background:#f1f5f9 !important; border-color:#e2e8f0 !important; color:#94a3b8 !important; cursor:not-allowed !important; box-shadow:none !important; }
.pts-notice-banner { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:14px 18px; border-radius:12px; margin-bottom:2px; box-shadow:0 4px 14px rgba(15,23,42,.03); transition:all 0.3s ease; }
.pts-notice-banner.open { background:linear-gradient(135deg, #f0f9ff 0%, #ecfdf5 100%); border:1px solid #bae6fd; color:#0369a1; }
.pts-notice-banner.closed { background:linear-gradient(135deg, #fff7ed 0%, #fef2f2 100%); border:1px solid #fed7aa; color:#9a3412; }
.pts-notice-icon { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.pts-notice-banner.open .pts-notice-icon { background:#e0f2fe; color:#0284c7; }
.pts-notice-banner.closed .pts-notice-icon { background:#ffedd5; color:#ea580c; }
.pts-notice-title { font-size:13px; font-weight:800; display:flex; align-items:center; gap:8px; }
.pts-notice-desc { font-size:12px; margin-top:2px; opacity:0.95; line-height:1.45; }
.pts-notice-pill { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; font-size:11px; font-weight:800; white-space:nowrap; }
.pts-notice-banner.open .pts-notice-pill { background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; }
.pts-notice-banner.closed .pts-notice-pill { background:#fee2e2; color:#b91c1c; border:1px solid #fecaca; }
.pts-pulse-dot { width:7px; height:7px; border-radius:50%; background:currentColor; display:inline-block; animation:pts-pulse 1.8s infinite; }
@keyframes pts-pulse { 0%, 100% { opacity:1; transform:scale(1); } 50% { opacity:0.3; transform:scale(0.85); } }
.pts-btn.is-loading { opacity: 0.75 !important; cursor: not-allowed !important; pointer-events: none !important; }
@keyframes pts-spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
.pts-spin { display: inline-block; animation: pts-spin 0.8s linear infinite; flex-shrink: 0; }
.pts-body { padding:22px 28px 34px; display:grid; gap:18px; }
.pts-card { background:#fff; border:1px solid #e6edf5; border-radius:14px; overflow:hidden; box-shadow:0 14px 34px rgba(15,23,42,.05); }
.pts-card-head { display:flex; align-items:flex-start; justify-content:space-between; gap:14px; padding:18px 20px; border-bottom:1px solid #edf2f7; background:#fbfdff; }
.pts-card-title { font-size:16px; font-weight:900; color:#111827; }
.pts-card-sub { margin-top:4px; font-size:12px; color:#64748b; }
.pts-card-body { padding:20px; }
.pts-flash { padding:12px 14px; border-radius:10px; font-size:13px; font-weight:700; }
.pts-flash.success { background:#fff7ed; border:1px solid #fed7aa; color:#c2410c; }
.pts-flash.error { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }
.pts-empty { padding:50px 20px; text-align:center; color:#64748b; font-size:13px; }
.pts-table-wrap { overflow-x:auto; }
.pts-table { width:100%; border-collapse:collapse; min-width:980px; }
.pts-table th { padding:14px 16px; text-align:left; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:#64748b; background:#f8fafc; border-bottom:1px solid #edf2f7; }
.pts-table td { padding:16px; border-bottom:1px solid #f1f5f9; font-size:13px; color:#111827; vertical-align:middle; }
.pts-meta { margin-top:4px; font-size:11px; color:#64748b; }
.pts-project { font-weight:900; color:#0f172a; }

.pts-badge { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:800; }
.pts-badge.pending { background:#fff7ed; color:#c2410c; border:1px solid #fed7aa; }
.pts-badge.in_progress { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; }
.pts-badge.completed { background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; }
.pts-badge.count { background:#f1f5f9; color:#334155; border:1px solid #e2e8f0; }

.pts-status-select {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    border: 1px solid transparent;
    cursor: pointer;
    outline: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2212%22%20height%3D%2212%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22currentColor%22%20stroke-width%3D%223%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%3Cpolyline%20points%3D%226%209%2012%2015%2018%209%22%3E%3C%2Fpolyline%3E%3C%2Fsvg%3E");
    background-repeat: no-repeat;
    background-position: right 8px center;
    background-size: 10px;
    padding-right: 24px;
    transition: all 0.2s;
}
.pts-status-select.completed { color:#15803d; background-color:#f0fdf4; border-color:#bbf7d0; }
.pts-status-select.in_progress { color:#1d4ed8; background-color:#eff6ff; border-color:#bfdbfe; }
.pts-status-select.pending { color:#b45309; background-color:#fff7ed; border-color:#fed7aa; }

.pts-filter-card { background:#fff; border:1px solid #e6edf5; border-radius:16px; overflow:hidden; display:block; box-shadow:0 10px 28px rgba(15,23,42,.04); }
.pts-filter-toggle { width:100%; display:flex; align-items:center; justify-content:space-between; gap:14px; padding:16px 20px; border:none; background:linear-gradient(180deg,#fffdfb 0%,#fff 100%); cursor:pointer; text-align:left; font-family:inherit; list-style:none; }
.pts-filter-toggle::-webkit-details-marker { display:none; }
.pts-filter-toggle:hover { background:linear-gradient(180deg,#fff7f1 0%,#fff 100%); }
.pts-filter-card[open] .pts-filter-toggle { border-bottom:1px solid #f2ede8; }
.pts-filter-toggle-right { display:flex; align-items:center; gap:10px; flex-shrink:0; }
.pts-filter-title { font-size:15px; font-weight:900; color:#111827; }
.pts-filter-sub { font-size:12px; color:#7c7c7c; margin-top:2px; }
.pts-filter-pill { display:inline-flex; align-items:center; gap:6px; padding:7px 11px; border-radius:999px; background:#fff7ed; border:1px solid #fed7aa; color:#c2410c; font-size:11px; font-weight:800; }
.pts-filter-chevron { width:34px; height:34px; display:inline-flex; align-items:center; justify-content:center; border-radius:10px; border:1px solid #eee7df; background:#fff; color:#7c7c7c; transition:transform .18s ease, color .18s ease, border-color .18s ease; }
.pts-filter-card[open] .pts-filter-chevron { transform:rotate(180deg); color:#ea580c; border-color:#fed7aa; }
.pts-filter-body { padding:20px; }
.pts-filter-form { display:grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap:14px; align-items:start; }
.pts-filter-actions-row { grid-column: 1 / -1; display:flex; justify-content:flex-end; gap:10px; padding-top:14px; border-top:1px solid #f2ede8; margin-top:4px; }
.pts-filter-group { display:grid; gap:6px; }
.pts-label { display:block; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:#64748b; }
.pts-input, .pts-select { width:100%; min-height:44px; padding:10px 12px; border:1px solid #dbe2ea; border-radius:10px; background:#fff; font-size:13px; color:#111827; }
.pts-input:focus, .pts-select:focus { outline:none; border-color:#ea580c; box-shadow:0 0 0 4px rgba(234,88,12,.12); }
.pts-reset-btn { display:inline-flex; align-items:center; justify-content:center; min-height:44px; padding:10px 14px; border-radius:10px; border:1px solid #cbd5e1; background:#fff; color:#334155; font-size:13px; font-weight:800; text-decoration:none; }
.pts-reset-btn:hover { background:#f1f5f9; color:#0f172a; }

.pts-modal-overlay { position:fixed; inset:0; background:rgba(15,23,42,.48); z-index:1200; display:none; }
.pts-modal-overlay.is-open { display:block; }
.pts-modal { position:fixed; top:50%; left:50%; transform:translate(-50%, -50%); width:min(1040px, calc(100vw - 32px)); max-height:calc(100vh - 48px); overflow:auto; background:#fff; border:1px solid #e5e7eb; border-radius:16px; box-shadow:0 24px 60px rgba(15,23,42,.25); z-index:1210; display:none; }
.pts-modal.is-open { display:block; }
.pts-modal-head { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; padding:20px 24px; border-bottom:1px solid #edf2f7; background:#fbfdff; }
.pts-modal-close { width:38px; height:38px; border-radius:10px; border:1px solid #cbd5e1; background:#fff; color:#334155; font-size:16px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; }
.pts-modal-close:hover { background:#f1f5f9; }
.pts-modal-body { padding:24px; }

.modal-task-table { width:100%; border-collapse:collapse; min-width:760px; table-layout:auto; }
.modal-task-table th { padding:14px 16px; background:#f8fafc; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:#64748b; border-bottom:1px solid #e2e8f0; text-align:left !important; vertical-align:middle; }
.modal-task-table th.th-center, .modal-task-table td.td-center { text-align:center !important; }
.modal-task-table th.th-right, .modal-task-table td.td-right { text-align:right !important; }
.modal-task-table td { padding:14px 16px; border-bottom:1px solid #f1f5f9; vertical-align:middle; font-size:13px; text-align:left !important; color:#111827; }

.select2-container--default .select2-selection--single.pts-select2-selection { height:44px; border:1px solid #dbe2ea; border-radius:10px; background:#fff; }
.select2-container--default .select2-selection--single.pts-select2-selection .select2-selection__rendered { line-height:42px; padding-left:12px; padding-right:34px; font-size:13px; color:#111827; }
.select2-container--default .select2-selection--single.pts-select2-selection .select2-selection__arrow { height:42px; right:8px; }
.select2-container--default .select2-selection--multiple { min-height:44px; border:1px solid #dbe2ea; border-radius:10px; background:#fff; padding:3px 8px; }
.select2-container--default.select2-container--focus .select2-selection--multiple { border-color:#ea580c; box-shadow:0 0 0 4px rgba(234,88,12,.12); }
.select2-container--default .select2-selection--multiple .select2-selection__choice { background:#fff7ed; border:1px solid #fed7aa; color:#ea580c; border-radius:6px; padding:3px 8px; font-size:12px; font-weight:700; }
.select2-container--default .select2-selection--multiple .select2-selection__choice__remove { color:#ea580c; margin-right:5px; }
.select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover { color:#9a3412; }
.pts-textarea { width:100%; border:1px solid #dbe2ea; border-radius:10px; background:#fff; padding:12px 14px; font-size:13px; color:#111827; resize:vertical; line-height:1.55; }
.pts-textarea:focus { outline:none; border-color:#ea580c; box-shadow:0 0 0 4px rgba(234,88,12,.12); }
.select2-dropdown { border:1px solid #dbe2ea; border-radius:10px; overflow:hidden; box-shadow:0 16px 36px rgba(15,23,42,.12); }
.select2-results__option { font-size:13px; padding:8px 12px; }

@media (max-width: 1200px) {
    .pts-filter-form { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 768px) {
    .pts-topbar { padding:18px 16px; flex-direction:column; }
    .pts-body { padding:16px 12px 24px; }
    .pts-filter-form { grid-template-columns:1fr; }
    .pts-modal { width:calc(100vw - 20px); }
}

/* Department Filter Cards (Company Admin) */
.pts-dept-section { display:grid; gap:12px; }
.pts-dept-header { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
.pts-dept-section-title { font-size:13px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:#475569; display:flex; align-items:center; gap:8px; }
.pts-dept-clear-btn { display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:700; color:#64748b; text-decoration:none; padding:5px 12px; border-radius:999px; background:#f1f5f9; border:1px solid #cbd5e1; transition:all 0.2s; }
.pts-dept-clear-btn:hover { background:#e2e8f0; color:#0f172a; }
.pts-dept-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; }
.pts-dept-card { background:#fff; border:1.5px solid #e2e8f0; border-radius:14px; padding:16px 18px; display:flex; align-items:center; justify-content:space-between; gap:14px; cursor:pointer; text-decoration:none; color:inherit; transition:all 0.22s ease-in-out; box-shadow:0 4px 12px rgba(15,23,42,.03); position:relative; overflow:hidden; }
.pts-dept-card:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(15,23,42,.07); border-color:#cbd5e1; }
.pts-dept-card-left { display:flex; align-items:center; gap:14px; min-width:0; }
.pts-dept-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0; transition:all 0.2s ease; }
.pts-dept-info { min-width:0; }
.pts-dept-name { font-size:15px; font-weight:800; color:#0f172a; line-height:1.2; }
.pts-dept-meta { font-size:11px; font-weight:600; color:#64748b; margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.pts-dept-count-badge { display:inline-flex; align-items:center; justify-content:center; min-width:32px; height:32px; padding:0 10px; border-radius:999px; font-size:13px; font-weight:800; flex-shrink:0; transition:all 0.2s; }

/* Development Theme */
.pts-dept-card.dept-dev .pts-dept-icon { background:#eff6ff; color:#2563eb; }
.pts-dept-card.dept-dev .pts-dept-count-badge { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; }
.pts-dept-card.dept-dev:hover { border-color:#93c5fd; }
.pts-dept-card.dept-dev.active { background:linear-gradient(135deg, #ffffff 0%, #f0f7ff 100%); border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,.15), 0 8px 24px rgba(37,99,235,.12); }
.pts-dept-card.dept-dev.active .pts-dept-icon { background:#2563eb; color:#ffffff; }
.pts-dept-card.dept-dev.active .pts-dept-count-badge { background:#2563eb; color:#ffffff; border-color:#2563eb; }

/* Designing Theme */
.pts-dept-card.dept-design .pts-dept-icon { background:#f5f3ff; color:#7c3aed; }
.pts-dept-card.dept-design .pts-dept-count-badge { background:#f5f3ff; color:#6d28d9; border:1px solid #ddd6fe; }
.pts-dept-card.dept-design:hover { border-color:#c4b5fd; }
.pts-dept-card.dept-design.active { background:linear-gradient(135deg, #ffffff 0%, #f7f4ff 100%); border-color:#7c3aed; box-shadow:0 0 0 3px rgba(124,58,237,.15), 0 8px 24px rgba(124,58,237,.12); }
.pts-dept-card.dept-design.active .pts-dept-icon { background:#7c3aed; color:#ffffff; }
.pts-dept-card.dept-design.active .pts-dept-count-badge { background:#7c3aed; color:#ffffff; border-color:#7c3aed; }

/* Digital Marketing Theme */
.pts-dept-card.dept-dm .pts-dept-icon { background:#fff7ed; color:#ea580c; }
.pts-dept-card.dept-dm .pts-dept-count-badge { background:#fff7ed; color:#c2410c; border:1px solid #fed7aa; }
.pts-dept-card.dept-dm:hover { border-color:#fdba74; }
.pts-dept-card.dept-dm.active { background:linear-gradient(135deg, #ffffff 0%, #fff8f0 100%); border-color:#ea580c; box-shadow:0 0 0 3px rgba(234,88,12,.15), 0 8px 24px rgba(234,88,12,.12); }
.pts-dept-card.dept-dm.active .pts-dept-icon { background:#ea580c; color:#ffffff; }
.pts-dept-card.dept-dm.active .pts-dept-count-badge { background:#ea580c; color:#ffffff; border-color:#ea580c; }

@media (max-width: 900px) {
    .pts-dept-grid { grid-template-columns:1fr; }
}

/* View Mode Toggle (Table / Kanban) */
.pts-view-toggle { display:inline-flex; align-items:center; gap:4px; padding:4px; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:10px; }
.pts-view-btn { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border:none; border-radius:7px; background:transparent; color:#64748b; font-size:12px; font-weight:800; cursor:pointer; transition:all 0.18s ease; }
.pts-view-btn:hover { color:#0f172a; background:rgba(255,255,255,0.65); }
.pts-view-btn.is-active { background:#fff; color:#ea580c; box-shadow:0 1px 4px rgba(15,23,42,0.08); border:1px solid #fed7aa; }

/* Kanban Board */
.pts-kanban-board { display:none; gap:16px; padding:20px; background:#f8fafc; overflow-x:auto; align-items:stretch; }
.pts-kanban-board.is-active { display:flex; }
.pts-kanban-col { flex:0 0 320px; min-width:300px; background:#fff; border:1px solid #e2e8f0; border-top:3.5px solid var(--col-color, #ea580c); border-radius:14px; display:flex; flex-direction:column; min-height:380px; max-height:74vh; overflow:visible; position:relative; box-shadow:0 4px 12px rgba(15,23,42,.03); }
.pts-kanban-col-head { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:13px 14px; border-bottom:1px solid #edf2f7; background:#fbfdff; border-radius:11px 11px 0 0; position:relative; }
.pts-kanban-col-head[draggable="true"] { cursor:grab; }
.pts-kanban-col-head[draggable="true"]:active { cursor:grabbing; }
.pts-kanban-col.is-col-dragging { opacity:0.45; transform:scale(0.98); }
.pts-kanban-col.is-col-drag-over { box-shadow:0 0 0 2.5px #ea580c, 0 10px 24px rgba(234,88,12,.15); }
.pts-kanban-col-grip { color:#94a3b8; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0; transition:color 0.15s ease; }
.pts-kanban-col-head:hover .pts-kanban-col-grip { color:#475569; }
.pts-col-move-row { display:flex; align-items:center; justify-content:space-between; gap:6px; padding-top:8px; margin-top:8px; border-top:1px solid #f1f5f9; }
.pts-col-move-btn { flex:1; display:inline-flex; align-items:center; justify-content:center; gap:4px; padding:5px 8px; border:1px solid #e2e8f0; border-radius:7px; background:#f8fafc; color:#334155; font-size:11px; font-weight:800; cursor:pointer; transition:all 0.15s ease; }
.pts-col-move-btn:hover:not(:disabled) { border-color:#ea580c; color:#ea580c; background:#fff7ed; }
.pts-col-move-btn:disabled { opacity:0.4; cursor:not-allowed; }
.pts-kanban-col-title { display:flex; align-items:center; gap:8px; font-size:13px; font-weight:900; color:#0f172a; min-width:0; }
.pts-kanban-dot { width:10px; height:10px; border-radius:50%; flex-shrink:0; background:var(--col-color, #ea580c); }
.pts-kanban-col-actions { display:flex; align-items:center; gap:6px; flex-shrink:0; }
.pts-kanban-col-count { display:inline-flex; align-items:center; justify-content:center; min-width:26px; height:24px; padding:0 8px; border-radius:999px; font-size:11px; font-weight:800; background:color-mix(in srgb, var(--col-color, #ea580c) 12%, #ffffff); color:var(--col-color, #ea580c); border:1px solid color-mix(in srgb, var(--col-color, #ea580c) 30%, #ffffff); }
.pts-kanban-color-btn, .pts-kanban-del-btn { width:26px; height:26px; border-radius:7px; border:1px solid #e2e8f0; background:#fff; color:#64748b; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; transition:all 0.15s ease; padding:0; }
.pts-kanban-color-btn:hover { border-color:var(--col-color, #ea580c); color:var(--col-color, #ea580c); background:#f8fafc; }
.pts-kanban-del-btn:hover { border-color:#fecaca; color:#dc2626; background:#fef2f2; }
.pts-color-popover { position:absolute; top:calc(100% + 6px); right:10px; z-index:40; width:212px; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:12px; box-shadow:0 16px 36px rgba(15,23,42,.14); display:none; }
.pts-color-popover.is-open { display:block; }
.pts-color-popover-title { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:#64748b; margin-bottom:8px; }
.pts-color-swatches { display:grid; grid-template-columns:repeat(5, 1fr); gap:8px; margin-bottom:10px; }
.pts-color-swatch { width:28px; height:28px; border-radius:8px; border:2px solid transparent; cursor:pointer; transition:transform 0.12s ease, box-shadow 0.12s ease; padding:0; }
.pts-color-swatch:hover { transform:scale(1.1); }
.pts-color-swatch.is-selected { border-color:#0f172a; box-shadow:0 0 0 2px #fff inset; }
.pts-color-custom-row { display:flex; align-items:center; justify-content:space-between; gap:8px; padding-top:8px; border-top:1px solid #f1f5f9; font-size:11.5px; font-weight:700; color:#475569; }
.pts-color-native { width:34px; height:26px; padding:0; border:1px solid #cbd5e1; border-radius:6px; cursor:pointer; background:#fff; }
.pts-kanban-col-body { padding:12px; display:flex; flex-direction:column; gap:12px; overflow-y:auto; flex:1; transition:background 0.15s ease; }
.pts-kanban-col-body.is-drag-over { background:#fff7ed; outline:2px dashed #fdba74; outline-offset:-6px; border-radius:8px; }
.pts-kanban-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px; display:flex; flex-direction:column; gap:10px; box-shadow:0 2px 6px rgba(15,23,42,.03); transition:transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease; }
.pts-kanban-card[draggable="true"] { cursor:grab; }
.pts-kanban-card[draggable="true"]:active { cursor:grabbing; }
.pts-kanban-card.is-dragging { opacity:0.5; transform:scale(0.98); }
.pts-kanban-card:hover { border-color:#cbd5e1; box-shadow:0 8px 18px rgba(15,23,42,.06); transform:translateY(-1px); }
.pts-kanban-card-top { display:flex; align-items:flex-start; justify-content:space-between; gap:8px; }
.pts-kanban-company { font-size:13px; font-weight:800; color:#0f172a; line-height:1.3; }
.pts-kanban-product { font-size:12px; font-weight:800; color:#ea580c; display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
.pts-kanban-desc { font-size:12.5px; color:#475569; line-height:1.5; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.pts-kanban-card-foot { display:flex; align-items:center; justify-content:space-between; gap:8px; padding-top:10px; border-top:1px solid #f1f5f9; flex-wrap:wrap; }
.pts-kanban-assignee { display:flex; align-items:center; gap:8px; min-width:0; }
.pts-kanban-avatar { width:28px; height:28px; border-radius:8px; background:#fff7ed; border:1px solid #fed7aa; color:#ea580c; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:11px; flex-shrink:0; }
.pts-kanban-empty { padding:28px 14px; text-align:center; color:#94a3b8; font-size:12px; font-weight:700; border:1.5px dashed #e2e8f0; border-radius:10px; background:#f8fafc; }
.pts-kanban-add-col { flex:0 0 290px; min-width:280px; border:2px dashed #cbd5e1; border-radius:14px; background:rgba(255,255,255,0.7); padding:16px; display:flex; flex-direction:column; align-items:stretch; justify-content:flex-start; min-height:160px; transition:border-color 0.16s ease, background 0.16s ease; }
.pts-kanban-add-col:hover { border-color:#ea580c; background:#fff; }
.pts-kanban-add-trigger { width:100%; display:flex; align-items:center; justify-content:center; gap:8px; padding:14px 16px; border:none; border-radius:10px; background:transparent; color:#475569; font-size:13px; font-weight:800; cursor:pointer; transition:color 0.15s ease, background 0.15s ease; }
.pts-kanban-add-trigger:hover { color:#ea580c; background:#fff7ed; }
.pts-kanban-add-form { display:none; flex-direction:column; gap:12px; }
.pts-kanban-add-form.is-open { display:flex; }
.pts-kanban-toast { position:fixed; bottom:24px; right:24px; z-index:1500; padding:10px 16px; border-radius:10px; font-size:12.5px; font-weight:800; color:#fff; background:#0f172a; box-shadow:0 12px 28px rgba(15,23,42,.22); display:none; align-items:center; gap:8px; }
.pts-kanban-toast.is-visible { display:inline-flex; }
.pts-kanban-toast.is-error { background:#dc2626; }
.pts-kanban-toast.is-success { background:#15803d; }

@media (max-width: 960px) {
    .pts-kanban-col { flex:0 0 85vw; min-width:270px; max-height:none; }
    .pts-kanban-add-col { flex:0 0 82vw; min-width:260px; }
}
</style>
@endpush

@section('content')
<div class="pts-page">
    <div class="pts-topbar">
        <div>
            <div class="pts-title">Production Tasks</div>
            <div class="pts-breadcrumb">Projects &gt; Tasks (Assigned Directory)</div>
        </div>
        <div class="pts-actions">
            <!-- Daily Task Policy / Notification Option Button -->
            <button type="button" class="pts-btn pts-btn-outline" id="ptsTaskNoticeBtn" title="Daily Task Submission Policy">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                <span>Task Notice</span>
                <span class="pts-badge" style="background:#fff7ed; color:#ea580c; border:1px solid #fed7aa; font-size:10px; padding:2px 7px;">11 AM Rule</span>
            </button>

            @can('tasks.create')
                @if($isTaskCreationAllowed)
                    <a href="{{ route('projects.tasks.create') }}" class="pts-btn pts-btn-primary" id="ptsAddTaskBtn" title="Add Task (Allowed until 11:00 AM)">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Add Task</span>
                    </a>
                    <button type="button" class="pts-btn pts-btn-outline" onclick="openSupportTaskModal()" title="Add Support Task for team members">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>+ Support Task</span>
                    </button>
                @else
                    <button type="button" class="pts-btn pts-btn-primary" id="ptsAddTaskBtn" onclick="openSupportTaskModal()" title="Add Support Task (Daily task creation closed at 11:00 AM)">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Add Support Task</span>
                    </button>
                @endif
            @endcan
        </div>
    </div>

    <div class="pts-body">
        @if(session('success'))
            <div class="pts-flash success">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="pts-flash error">{{ session('error') }}</div>
        @endif

        @if($isCompanyAdmin)
            <!-- Department Filter Cards (Company Admin) -->
            <div class="pts-dept-section">
                <div class="pts-dept-header">
                    <div class="pts-dept-section-title">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                        <span>Departments</span>
                    </div>
                    @if(!empty($filters['filter_department']))
                        <a href="{{ request()->fullUrlWithQuery(['filter_department' => null, 'page' => 1]) }}" class="pts-dept-clear-btn" title="View all departments">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            <span>Clear Filter (Showing {{ ucfirst(str_replace('_', ' ', $filters['filter_department'])) }})</span>
                        </a>
                    @else
                        <span style="font-size:12px; font-weight:700; color:#64748b;">
                            Total: {{ $deptCounts['all'] ?? 0 }} Tasks
                        </span>
                    @endif
                </div>

                <div class="pts-dept-grid">
                    {{-- Development Card --}}
                    @php
                        $isDevActive = ($filters['filter_department'] ?? '') === 'development';
                        $devUrl = request()->fullUrlWithQuery([
                            'filter_department' => $isDevActive ? null : 'development',
                            'page' => 1,
                        ]);
                    @endphp
                    <a href="{{ $devUrl }}" class="pts-dept-card dept-dev {{ $isDevActive ? 'active' : '' }}" title="{{ $isDevActive ? 'Click to show all tasks' : 'Click to filter Development tasks' }}">
                        <div class="pts-dept-card-left">
                            <div class="pts-dept-icon">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
                            </div>
                            <div class="pts-dept-info">
                                <div class="pts-dept-name">Development</div>
                                <div class="pts-dept-meta">Web, App &amp; Software Tasks</div>
                            </div>
                        </div>
                        <div class="pts-dept-count-badge">
                            {{ $deptCounts['development'] ?? 0 }}
                        </div>
                    </a>

                    {{-- Designing Card --}}
                    @php
                        $isDesignActive = ($filters['filter_department'] ?? '') === 'designing';
                        $designUrl = request()->fullUrlWithQuery([
                            'filter_department' => $isDesignActive ? null : 'designing',
                            'page' => 1,
                        ]);
                    @endphp
                    <a href="{{ $designUrl }}" class="pts-dept-card dept-design {{ $isDesignActive ? 'active' : '' }}" title="{{ $isDesignActive ? 'Click to show all tasks' : 'Click to filter Designing tasks' }}">
                        <div class="pts-dept-card-left">
                            <div class="pts-dept-icon">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"></circle><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"></circle><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"></circle><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"></circle><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.563-2.512 5.563-5.563C22 6.5 17.5 2 12 2z"></path></svg>
                            </div>
                            <div class="pts-dept-info">
                                <div class="pts-dept-name">Designing</div>
                                <div class="pts-dept-meta">UI/UX, Graphics &amp; Video Tasks</div>
                            </div>
                        </div>
                        <div class="pts-dept-count-badge">
                            {{ $deptCounts['designing'] ?? 0 }}
                        </div>
                    </a>

                    {{-- Digital Marketing Card --}}
                    @php
                        $isDmActive = ($filters['filter_department'] ?? '') === 'digital_marketing';
                        $dmUrl = request()->fullUrlWithQuery([
                            'filter_department' => $isDmActive ? null : 'digital_marketing',
                            'page' => 1,
                        ]);
                    @endphp
                    <a href="{{ $dmUrl }}" class="pts-dept-card dept-dm {{ $isDmActive ? 'active' : '' }}" title="{{ $isDmActive ? 'Click to show all tasks' : 'Click to filter Digital Marketing tasks' }}">
                        <div class="pts-dept-card-left">
                            <div class="pts-dept-icon">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path><line x1="2" y1="8" x2="4" y2="8"></line><line x1="20" y1="8" x2="22" y2="8"></line></svg>
                            </div>
                            <div class="pts-dept-info">
                                <div class="pts-dept-name">Digital Marketing</div>
                                <div class="pts-dept-meta">SEO, Ads &amp; SMM Tasks</div>
                            </div>
                        </div>
                        <div class="pts-dept-count-badge">
                            {{ $deptCounts['digital_marketing'] ?? 0 }}
                        </div>
                    </a>
                </div>
            </div>
        @endif

        <!-- Filter Accordion Card -->
        <details class="pts-filter-card" id="taskFiltersAccordion" @if($hasActiveFilters ?? false) open @endif>
            <summary class="pts-filter-toggle">
                <div>
                    <div class="pts-filter-title">Filter Tasks</div>
                    <div class="pts-filter-sub">Narrow results by quick dates, date range, client, project, member, or status.</div>
                </div>
                <div class="pts-filter-toggle-right">
                    <div class="pts-filter-pill">
                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Filter Options</span>
                        @if($hasActiveFilters ?? false)
                            <span class="pts-badge count" style="background:#ea580c; color:#fff; border:none; margin-left:4px;">Active</span>
                        @endif
                    </div>
                    <span class="pts-filter-chevron">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </span>
                </div>
            </summary>

            <div class="pts-filter-body">
                <form method="GET" action="{{ route('projects.tasks.index') }}" class="pts-filter-form" id="ptsTaskFilterForm">
                    <input type="hidden" name="filter_department" value="{{ $filters['filter_department'] ?? '' }}">
                    {{-- 1. Quick Dates Select --}}
                    <div class="pts-filter-group">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:2px;">
                            <label class="pts-label" for="quick_date_select" style="margin-bottom:0;">Quick Dates</label>
                            <span id="ptsQuickDateRange" style="font-size:11px;font-weight:700;color:#ea580c;"></span>
                        </div>
                        <select id="quick_date_select" name="quick_date" class="pts-select" onchange="onPtsQuickDateChange(this.value)">
                            <option value="today" {{ ($filters['quick_date'] ?? '') === 'today' ? 'selected' : '' }}>Today</option>
                            <option value="week" {{ in_array($filters['quick_date'] ?? '', ['week', 'this_week', 'weekly'], true) ? 'selected' : '' }}>This Week</option>
                            <option value="month" {{ in_array($filters['quick_date'] ?? '', ['month', 'this_month', 'monthly'], true) ? 'selected' : '' }}>This Month</option>
                            <option value="quarter" {{ in_array($filters['quick_date'] ?? '', ['quarter', 'this_quarter', 'quarterly'], true) ? 'selected' : '' }}>This Quarter</option>
                            <option value="year" {{ in_array($filters['quick_date'] ?? '', ['year', 'this_year', 'yearly'], true) ? 'selected' : '' }}>This Year</option>
                            <option value="all" {{ ($filters['quick_date'] ?? '') === 'all' ? 'selected' : '' }}>Show All</option>
                            <option value="custom" {{ in_array($filters['quick_date'] ?? '', ['custom'], true) ? 'selected' : '' }}>Custom Dates</option>
                        </select>
                    </div>

                    {{-- 2. From Date & To Date --}}
                    @php
                        $isCustomDate = in_array($filters['quick_date'] ?? '', ['custom'], true);
                    @endphp
                    <div class="pts-filter-group" id="ptsFromField" style="display: {{ $isCustomDate ? 'grid' : 'none' }};">
                        <label class="pts-label" for="date_from">From Date</label>
                        <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="pts-input">
                    </div>

                    <div class="pts-filter-group" id="ptsToField" style="display: {{ $isCustomDate ? 'grid' : 'none' }};">
                        <label class="pts-label" for="date_to">To Date</label>
                        <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="pts-input">
                    </div>

                    {{-- 3. Lead (Client) --}}
                    <div class="pts-filter-group">
                        <label class="pts-label">Lead (Client)</label>
                        <select name="filter_lead_id" class="pts-select select2 filter-lead-select" data-placeholder="All Leads">
                            <option value="">All Leads</option>
                            @foreach($uniqueLeads as $lead)
                                <option value="{{ $lead['lead_id'] }}" @selected($filters['filter_lead_id'] === (string) $lead['lead_id'])>
                                    LD-{{ str_pad($lead['lead_id'], 4, '0', STR_PAD_LEFT) }} | {{ $lead['company_name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 4. Product / Project --}}
                    <div class="pts-filter-group">
                        <label class="pts-label">Product / Project</label>
                        <select name="filter_project_id" class="pts-select select2 filter-project-select" data-placeholder="All Projects">
                            <option value="">All Projects</option>
                            <option value="other" @selected(($filters['filter_project_id'] ?? '') === 'other')>Other Tasks</option>
                            @foreach($assignedProjects as $project)
                                <option value="{{ $project->id }}" @selected($filters['filter_project_id'] === (string) $project->id)>
                                    {{ $project->product_name }} | {{ $project->company_name ?: ($project->lead?->company_name ?: 'No company') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 5. Assigned Member --}}
                    <div class="pts-filter-group">
                        <label class="pts-label">Assigned Member</label>
                        <select name="filter_user_id" class="pts-select select2 filter-user-select" data-placeholder="All Members">
                            <option value="">All Members</option>
                            @foreach($mappedTeamMembers as $member)
                                <option value="{{ $member->id }}" @selected($filters['filter_user_id'] === (string) $member->id)>
                                    {{ $member->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 6. Status --}}
                    <div class="pts-filter-group">
                        <label class="pts-label">Status</label>
                        <select name="filter_status" class="pts-select">
                            <option value="">All Statuses</option>
                            @foreach($kanbanStatuses as $stOption)
                                <option value="{{ $stOption->slug }}" @selected($filters['filter_status'] === $stOption->slug)>{{ $stOption->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 7. Action buttons row --}}
                    <div class="pts-filter-actions-row">
                        <button type="submit" class="pts-btn pts-btn-primary">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <span>Apply Filter</span>
                        </button>
                        <a href="{{ route('projects.tasks.index') }}" class="pts-reset-btn">Reset</a>
                    </div>
                </form>
            </div>
        </details>

        <!-- Tasks Grouped Table Section -->
        <section class="pts-card">
            <div class="pts-card-head">
                <div>
                    <div class="pts-card-title" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span>Assigned Tasks</span>
                        @if(!empty($filters['filter_department']))
                            <span class="pts-badge count" style="font-size:11px; background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe; font-weight:800;">
                                {{ ucfirst(str_replace('_', ' ', $filters['filter_department'])) }}
                            </span>
                        @endif
                        <span style="font-size:13px; font-weight:600; color:#64748b;">(Grouped by Member &amp; Date)</span>
                    </div>
                    <div class="pts-card-sub">Each row displays the allocated task list for a team member on a specific date.</div>
                </div>
                <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                    <div style="font-size:12px; font-weight:800; color:#64748b;">
                        Total: {{ $groupedTasks->total() }} Member Allocations
                    </div>
                    @if($groupedTasks->isNotEmpty())
                        <div class="pts-view-toggle" role="group" aria-label="View mode">
                            <button type="button" class="pts-view-btn is-active" data-pts-view-btn="table" title="Table View" aria-pressed="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="3" y1="15" x2="21" y2="15"></line><line x1="9" y1="9" x2="9" y2="21"></line></svg>
                                <span>Table</span>
                            </button>
                            <button type="button" class="pts-view-btn" data-pts-view-btn="kanban" title="Kanban View" aria-pressed="false">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line><line x1="15" y1="3" x2="15" y2="21"></line></svg>
                                <span>Kanban</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <div class="pts-card-body" style="padding:0;">
                @if($groupedTasks->isNotEmpty())
                    <div id="ptsTableView">
                        <div class="pts-table-wrap">
                        <table class="pts-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Assigned To</th>
                                    <th>Allocated Lead (Client)</th>
                                    <th>Task Description</th>
                                    <th>Assigned By</th>
                                    <th style="text-align:right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($groupedTasks as $group)
                                    @php
                                        $firstTask = $group->first();
                                        $assignedUser = $firstTask->assignedUser;
                                        $taskDate = $firstTask->task_date;
                                        $creator = $firstTask->creator;
                                        $totalTasks = $group->count();

                                        // Prepare clean JSON representation for modal
                                        $tasksData = $group->map(function($t, $idx) {
                                            $isOther = ($t->product_name === 'Other Tasks') || (empty($t->production_initiation_id) && empty($t->lead_id)) || ($t->project?->product_name === 'Other Tasks');
                                            return [
                                                'id' => $t->id,
                                                'sno' => $idx + 1,
                                                'lead_id' => $t->lead_id ? 'LD-' . str_pad($t->lead_id, 4, '0', STR_PAD_LEFT) : 'N/A',
                                                'lead_company' => $t->lead?->company_name ?: ($t->project?->company_name ?: ($isOther ? 'Other Tasks' : 'No Company')),
                                                'product_name' => $t->product_name ?: ($t->project?->product_name ?: ($isOther ? 'Other Tasks' : 'General Task')),
                                                'task_description' => $t->task_description,
                                                'attachments' => $t->attachment_list,
                                                'status' => $t->status,
                                                'task_type' => $t->task_type ?? 'daily',
                                                'can_delete' => auth()->user()?->hasAdminLikeRole() || auth()->user()?->can('tasks.delete') || $t->created_by === auth()->id(),
                                                'delete_url' => route('projects.tasks.destroy', $t->id),
                                            ];
                                        })->values();

                                        $uniqueCompanies = $group->map(function ($task) {
                                            $isOther = ($task->product_name === 'Other Tasks') || (empty($task->production_initiation_id) && empty($task->lead_id)) || ($task->project?->product_name === 'Other Tasks');
                                            return $task->lead?->company_name ?: ($task->project?->company_name ?: ($isOther ? 'Other Tasks' : 'No Company'));
                                        })->unique()->values();

                                        $groupAttachmentCount = $group->sum(function ($task) {
                                            return is_array($task->attachments) ? count($task->attachments) : 0;
                                        });

                                        $hasSupportTask = $group->contains(fn($t) => ($t->task_type ?? '') === 'support');
                                    @endphp
                                    <tr data-group-row 
                                        data-user-name="{{ $assignedUser?->name ?: 'Team Member' }}"
                                        data-task-date="{{ optional($taskDate)->format('d M Y') }}"
                                        data-tasks='@json($tasksData)'>
                                        <!-- Date -->
                                        <td>
                                            <div style="font-weight:800; color:#0f172a;">
                                                {{ optional($taskDate)->format('d M Y') ?: 'N/A' }}
                                            </div>
                                            <div class="pts-meta">{{ optional($taskDate)->format('l') }}</div>
                                        </td>

                                        <!-- Assigned To -->
                                        <td>
                                            <div style="display:flex; align-items:center; gap:10px;">
                                                <div style="width:36px; height:36px; border-radius:10px; background:#fff7ed; border:1px solid #fed7aa; color:#ea580c; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:13px;">
                                                    {{ strtoupper(substr($assignedUser?->name ?: 'U', 0, 2)) }}
                                                </div>
                                                <div>
                                                    <div style="font-weight:800; color:#0f172a;">
                                                        {{ $assignedUser?->name ?: 'Unassigned' }}
                                                    </div>
                                                    <div class="pts-meta">{{ $assignedUser?->email }}</div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Allocated Lead (Client) -->
                                        <td>
                                            <div style="display:flex; flex-direction:column; gap:6px; max-width:280px;">
                                                @foreach($uniqueCompanies->take(2) as $companyName)
                                                    <div style="font-weight:800; color:#0f172a; display:flex; align-items:center; gap:7px;">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2.5"><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"></path><path d="M12 7h.01"></path><path d="M12 11h.01"></path><path d="M12 15h.01"></path></svg>
                                                        <span>{{ $companyName }}</span>
                                                    </div>
                                                @endforeach
                                                @if($uniqueCompanies->count() > 2)
                                                    <div class="pts-meta" style="font-weight:800; color:#64748b; margin-left:21px;">+ {{ $uniqueCompanies->count() - 2 }} more client(s)</div>
                                                @endif
                                            </div>
                                        </td>

                                        <!-- Task Description with View Tasks Button -->
                                        <td>
                                            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                                <button type="button" 
                                                        class="pts-btn pts-btn-outline open-tasks-modal-btn">
                                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                    <span>View Tasks</span>
                                                    <span class="pts-badge count" style="padding:2px 7px; font-size:10px; margin-left:2px;">{{ $totalTasks }}</span>
                                                </button>
                                                @if($hasSupportTask)
                                                    <span class="pts-badge" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; font-size:10.5px; padding:3px 8px;" title="Includes Support Task allocated by TL">
                                                        Support
                                                    </span>
                                                @endif
                                                @if($groupAttachmentCount > 0)
                                                    <span class="pts-badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:10.5px; padding:3px 8px;" title="{{ $groupAttachmentCount }} file attachment(s) available">
                                                        📎 {{ $groupAttachmentCount }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>

                                        <!-- Assigned By -->
                                        <td>
                                            <div style="font-size:12px; font-weight:700; color:#334155;">
                                                {{ $creator?->name ?: 'System' }}
                                            </div>
                                            <div class="pts-meta">{{ optional($firstTask->created_at)->format('d M, h:i A') }}</div>
                                        </td>

                                        <!-- Actions -->
                                        <td style="text-align:right;">
                                            <button type="button" 
                                                    class="pts-btn pts-btn-primary open-tasks-modal-btn" 
                                                    style="padding:7px 12px; font-size:12px;"
                                                    title="View task items">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                                                <span>Details</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    </div>

                    @php
                        $zohoPalette = ['#ea580c', '#2563eb', '#16a34a', '#7c3aed', '#db2777', '#0891b2', '#d97706', '#dc2626', '#4f46e5', '#475569'];
                        $canManageKanban = auth()->user()?->can('tasks.edit');
                        $validStatusSlugs = $kanbanStatuses->pluck('slug')->all();
                        $allPageTasks = $groupedTasks->flatten(1);
                        $tasksByStatus = $allPageTasks->groupBy(function ($t) use ($validStatusSlugs) {
                            $st = strtolower((string) ($t->status ?? 'pending'));
                            return in_array($st, $validStatusSlugs, true) ? $st : 'pending';
                        });
                    @endphp

                    <div id="ptsKanbanView" class="pts-kanban-board" data-reorder-url="{{ route('projects.tasks.statuses.reorder') }}" aria-label="Kanban Board">
                        @foreach($kanbanStatuses as $kStatus)
                            @php
                                $statusKey = $kStatus->slug;
                                $statusLabel = $kStatus->name;
                                $statusColor = $kStatus->color ?: '#ea580c';
                                $colTasks = $tasksByStatus->get($statusKey, collect());
                            @endphp
                            <div class="pts-kanban-col"
                                 data-kanban-col="{{ $statusKey }}"
                                 data-status-id="{{ $kStatus->id }}"
                                 data-status-url="{{ route('projects.tasks.statuses.update', $kStatus->id) }}"
                                 data-delete-url="{{ route('projects.tasks.statuses.destroy', $kStatus->id) }}"
                                 style="--col-color: {{ $statusColor }};">
                                <div class="pts-kanban-col-head" @if($canManageKanban) draggable="true" title="Drag column to reorder" @endif>
                                    <div class="pts-kanban-col-title">
                                        @if($canManageKanban)
                                            <span class="pts-kanban-col-grip" aria-hidden="true">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="5" r="2"></circle><circle cx="15" cy="5" r="2"></circle><circle cx="9" cy="12" r="2"></circle><circle cx="15" cy="12" r="2"></circle><circle cx="9" cy="19" r="2"></circle><circle cx="15" cy="19" r="2"></circle></svg>
                                            </span>
                                        @endif
                                        <span class="pts-kanban-dot"></span>
                                        <span>{{ $statusLabel }}</span>
                                    </div>
                                    <div class="pts-kanban-col-actions">
                                        <span class="pts-kanban-col-count" data-kanban-count="{{ $statusKey }}">{{ $colTasks->count() }}</span>
                                        @if($canManageKanban)
                                            <button type="button" class="pts-kanban-color-btn" data-open-color-popover title="Change column color" aria-label="Change column color">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"></circle><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"></circle><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"></circle><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"></circle><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"></path></svg>
                                            </button>
                                            @if(!$kStatus->is_default)
                                                <button type="button" class="pts-kanban-del-btn" data-delete-kanban-status title="Delete status" aria-label="Delete status">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                                </button>
                                            @endif
                                        @endif
                                    </div>

                                    @if($canManageKanban)
                                        <div class="pts-color-popover" data-color-popover>
                                            <div class="pts-color-popover-title">Column Color</div>
                                            <div class="pts-color-swatches">
                                                @foreach($zohoPalette as $hex)
                                                    <button type="button"
                                                            class="pts-color-swatch {{ strtolower($statusColor) === $hex ? 'is-selected' : '' }}"
                                                            data-pick-color="{{ $hex }}"
                                                            style="background:{{ $hex }};"
                                                            title="{{ $hex }}"></button>
                                                @endforeach
                                            </div>
                                            <div class="pts-color-custom-row">
                                                <span>Custom Color</span>
                                                <input type="color" class="pts-color-native" data-custom-color value="{{ $statusColor }}">
                                            </div>
                                            <div class="pts-col-move-row">
                                                <button type="button" class="pts-col-move-btn" data-move-col="left" title="Move column left">← Left</button>
                                                <button type="button" class="pts-col-move-btn" data-move-col="right" title="Move column right">Right →</button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                <div class="pts-kanban-col-body" data-kanban-dropzone="{{ $statusKey }}">
                                    @forelse($colTasks as $task)
                                        @php
                                            $isOther = ($task->product_name === 'Other Tasks') || (empty($task->production_initiation_id) && empty($task->lead_id)) || ($task->project?->product_name === 'Other Tasks');
                                            $leadCompany = $task->lead?->company_name ?: ($task->project?->company_name ?: ($isOther ? 'Other Tasks' : 'No Company'));
                                            $productName = $task->product_name ?: ($task->project?->product_name ?: ($isOther ? 'Other Tasks' : 'General Task'));
                                            $leadCode = $task->lead_id ? 'LD-' . str_pad($task->lead_id, 4, '0', STR_PAD_LEFT) : 'N/A';
                                            $assigneeName = $task->assignedUser?->name ?: 'Unassigned';
                                            $taskDateFormatted = optional($task->task_date)->format('d M Y') ?: 'N/A';
                                            $attCount = is_array($task->attachments) ? count($task->attachments) : 0;
                                            $canEditStatus = $canManageKanban && ($isAdminLike || $task->assigned_to === auth()->id() || $task->created_by === auth()->id());
                                            $singleTaskPayload = [[
                                                'id' => $task->id,
                                                'sno' => 1,
                                                'lead_id' => $leadCode,
                                                'lead_company' => $leadCompany,
                                                'product_name' => $productName,
                                                'task_description' => $task->task_description,
                                                'attachments' => $task->attachment_list,
                                                'status' => $statusKey,
                                                'task_type' => $task->task_type ?? 'daily',
                                                'can_delete' => auth()->user()?->hasAdminLikeRole() || auth()->user()?->can('tasks.delete') || $task->created_by === auth()->id(),
                                                'delete_url' => route('projects.tasks.destroy', $task->id),
                                            ]];
                                        @endphp
                                        <div class="pts-kanban-card"
                                             data-kanban-card
                                             data-task-id="{{ $task->id }}"
                                             data-status="{{ $statusKey }}"
                                             data-update-url="{{ route('projects.tasks.update-status', $task->id) }}"
                                             @if($canEditStatus) draggable="true" @endif>
                                            <div class="pts-kanban-card-top">
                                                <div>
                                                    <div class="pts-kanban-company">{{ $leadCompany }}</div>
                                                    <div class="pts-meta" style="margin-top:2px;">{{ $leadCode }}</div>
                                                </div>
                                                <div style="display:flex; align-items:center; gap:4px; flex-wrap:wrap; justify-content:flex-end;">
                                                    @if(($task->task_type ?? '') === 'support')
                                                        <span class="pts-badge" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; font-size:10px; padding:2px 7px;">Support</span>
                                                    @endif
                                                    @if($attCount > 0)
                                                        <span class="pts-badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:10px; padding:2px 7px;" title="{{ $attCount }} attachment(s)">📎 {{ $attCount }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="pts-kanban-product">
                                                <span>{{ $productName }}</span>
                                            </div>

                                            <div class="pts-kanban-desc" title="{{ $task->task_description }}">{{ $task->task_description }}</div>

                                            <div class="pts-kanban-card-foot">
                                                <div class="pts-kanban-assignee">
                                                    <div class="pts-kanban-avatar">{{ strtoupper(substr($assigneeName, 0, 2)) }}</div>
                                                    <div style="min-width:0;">
                                                        <div style="font-size:11.5px; font-weight:800; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $assigneeName }}</div>
                                                        <div style="font-size:10.5px; color:#64748b;">{{ $taskDateFormatted }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="pts-kanban-empty">No {{ strtolower($statusLabel) }} tasks</div>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach

                        @if($canManageKanban)
                            <div class="pts-kanban-add-col" id="ptsKanbanAddCol">
                                <button type="button" class="pts-kanban-add-trigger" id="ptsKanbanAddTrigger">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                    <span>Add Status</span>
                                </button>
                                <form class="pts-kanban-add-form" id="ptsKanbanAddForm" data-store-url="{{ route('projects.tasks.statuses.store') }}">
                                    <div style="font-size:13px; font-weight:900; color:#0f172a;">New Kanban Status</div>
                                    <div>
                                        <label class="pts-label" for="ptsNewStatusName" style="margin-bottom:5px;">Status Name</label>
                                        <input type="text" id="ptsNewStatusName" class="pts-input" placeholder="e.g. Testing, On Hold" maxlength="60" required style="min-height:38px; padding:8px 10px;">
                                    </div>
                                    <div>
                                        <div class="pts-label" style="margin-bottom:6px;">Select Color</div>
                                        <div class="pts-color-swatches" id="ptsNewStatusSwatches">
                                            @foreach($zohoPalette as $idx => $hex)
                                                <button type="button"
                                                        class="pts-color-swatch {{ $idx === 3 ? 'is-selected' : '' }}"
                                                        data-new-color="{{ $hex }}"
                                                        style="background:{{ $hex }};"
                                                        title="{{ $hex }}"></button>
                                            @endforeach
                                        </div>
                                        <div class="pts-color-custom-row">
                                            <span>Custom Hex</span>
                                            <input type="color" id="ptsNewStatusColor" class="pts-color-native" value="#7c3aed">
                                        </div>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:8px; justify-content:flex-end; margin-top:4px;">
                                        <button type="button" class="pts-reset-btn" id="ptsKanbanAddCancel" style="min-height:36px; padding:6px 12px; font-size:12px;">Cancel</button>
                                        <button type="submit" class="pts-btn pts-btn-primary" id="ptsKanbanAddSubmit" style="padding:7px 14px; font-size:12px;">Add Status</button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>

                    <div id="ptsKanbanToast" class="pts-kanban-toast" role="status" aria-live="polite"></div>

                    @if($groupedTasks->hasPages())
                        @include('partials.table-pagination', ['paginator' => $groupedTasks])
                    @endif
                @else
                    <div class="pts-empty">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5" style="margin-bottom:12px;"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                        <div style="font-weight:800; font-size:15px; color:#1e293b; margin-bottom:4px;">No Tasks Found</div>
                        <div>No tasks match your filter criteria. Click below to create a new task.</div>
                        @can('tasks.create')
                        <div style="margin-top:16px;">
                            @if($isTaskCreationAllowed)
                                <a href="{{ route('projects.tasks.create') }}" class="pts-btn pts-btn-primary" id="ptsEmptyAddTaskBtn">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                    <span>Add Task</span>
                                </a>
                            @else
                                <button type="button" class="pts-btn pts-btn-primary" id="ptsEmptyAddTaskBtn" onclick="openSupportTaskModal()" title="Add Support Task">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                    <span>Add Support Task</span>
                                </button>
                            @endif
                        </div>
                        @endcan
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>

<!-- Task List Details Modal Popup -->
<div class="pts-modal-overlay" data-tasks-modal-overlay></div>
<div class="pts-modal" data-tasks-modal>
    <div class="pts-modal-head">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:40px; height:40px; border-radius:10px; background:#fff7ed; border:1px solid #fed7aa; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2.5"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
            </div>
            <div>
                <div class="pts-card-title" id="modalMemberName" style="font-size:17px; font-weight:900; color:#111827; line-height:1.3;">Allocated Tasks</div>
                <div class="pts-card-sub" id="modalSubTitle" style="margin-top:3px; font-size:12px; color:#64748b;">Date: N/A | Total 0 Tasks</div>
            </div>
        </div>
        <button type="button" class="pts-modal-close" data-close-tasks-modal aria-label="Close modal">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
    </div>
    <div class="pts-modal-body" style="padding:0;">
        <div class="pts-table-wrap">
            <table class="modal-task-table">
                <thead>
                    <tr>
                        <th class="th-center" style="width:45px;">#</th>
                        <th style="width:190px;">Lead (Client)</th>
                        <th style="width:170px;">Product / Project</th>
                        <th>Task Description</th>
                        <th style="width:230px;">Attachments</th>
                    </tr>
                </thead>
                <tbody id="modalTasksTableBody">
                    <!-- Populated dynamically via JS -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Support Task Modal Popup -->
<div class="pts-modal-overlay" id="ptsSupportTaskOverlay" style="display:none; z-index:1300;"></div>
<div class="pts-modal" id="ptsSupportTaskModal" style="display:none; max-width:680px; width:min(680px, calc(100vw - 32px)); z-index:1310;">
    <div class="pts-modal-head">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:40px; height:40px; border-radius:10px; background:#fff7ed; border:1px solid #fed7aa; display:flex; align-items:center; justify-content:center; color:#ea580c; flex-shrink:0;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
            </div>
            <div>
                <div class="pts-card-title" style="font-size:17px; font-weight:900; color:#111827;">Add Support Task</div>
                <div class="pts-card-sub" style="margin-top:2px;">
                    Allocate support task to yourself or team members mapped under your supervision.
                </div>
            </div>
        </div>
        <button type="button" class="pts-modal-close" onclick="closeSupportTaskModal()" aria-label="Close modal">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
    </div>
    <form action="{{ route('projects.tasks.support-task.store') }}" method="POST" enctype="multipart/form-data" id="ptsSupportTaskForm" onsubmit="return validateSupportTaskForm(event)">
        @csrf
        <div class="pts-modal-body" style="padding:22px 24px; display:grid; gap:16px;">
            <div id="st_client_error" class="pts-flash error" style="display:none;"></div>

            <!-- Project Name -->
            <div>
                <label class="pts-label" for="st_production_initiation_id">
                    Project Name <span class="req" style="color:#ef4444;">*</span>
                </label>
                <select name="production_initiation_id" id="st_production_initiation_id" class="pts-select pts-modal-select2" required data-placeholder="Choose project...">
                    <option value="">-- Select Project --</option>
                    <option value="other">Other Tasks</option>
                    @foreach($supportTaskProjects ?? [] as $proj)
                        @if(strtolower(trim($proj->resolved_product_name ?? '')) !== 'other tasks' && strtolower(trim($proj->resolved_company_name ?? '')) !== 'other tasks')
                            <option value="{{ $proj->id }}">
                                {{ $proj->resolved_company_name ?? 'Client' }} — {{ $proj->resolved_product_name ?? 'Project' }}{{ !empty($proj->department_name) && $proj->department_name !== 'General / Other' ? ' (' . $proj->department_name . ')' : '' }}
                            </option>
                        @endif
                    @endforeach
                </select>
                <div class="pts-help" style="font-size:12px; color:#64748b; margin-top:4px;">
                    Select <strong>Other Tasks</strong> or search &amp; choose from all available projects.
                </div>
            </div>

            <!-- Allocation (Team Members) -->
            <div>
                <label class="pts-label" for="st_assigned_to_user_ids">
                    Allocation (Team Members) <span class="req" style="color:#ef4444;">*</span>
                </label>
                <select name="assigned_to_user_ids[]" id="st_assigned_to_user_ids" class="pts-select pts-modal-select2" multiple required data-placeholder="Select yourself or team members...">
                    @foreach($supportTaskTeamMembers ?? [] as $member)
                        <option value="{{ $member->id }}">
                            {{ $member->name }} ({{ $member->role_display_name ?: 'Team Member' }}){{ (int)$member->id === (int)auth()->id() ? ' (You)' : '' }}
                        </option>
                    @endforeach
                </select>
                <div class="pts-help" style="font-size:12px; color:#64748b; margin-top:4px;">
                    Select yourself or team members mapped under your supervision.
                </div>
            </div>

            <!-- Description (Minimum 40 Characters) -->
            <div>
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
                    <label class="pts-label" for="st_task_description" style="margin-bottom:0;">
                        Description (Minimum 40 Characters) <span class="req" style="color:#ef4444;">*</span>
                    </label>
                    <span id="st_char_counter" style="font-size:12px; font-weight:800; color:#ef4444;">0 / 40 min characters</span>
                </div>
                <textarea name="task_description" 
                          id="st_task_description" 
                          class="pts-textarea" 
                          rows="4" 
                          minlength="40" 
                          required 
                          placeholder="Provide clear details, instructions, deliverables, or objectives (at least 40 characters required)..." 
                          style="min-height:96px; font-size:13px;"></textarea>
                <div id="st_desc_feedback" class="pts-help" style="font-size:12px; color:#dc2626; margin-top:4px;">
                    Minimum 40 characters required.
                </div>
            </div>

            <!-- Attachment -->
            <div>
                <label class="pts-label" for="st_attachments">
                    Attachments (Optional)
                </label>
                <input type="file" 
                       name="attachments[]" 
                       id="st_attachments" 
                       multiple 
                       class="pts-input" 
                       style="padding:9px 12px; font-size:13px;"
                       accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx,.xls,.xlsx,.zip">
                <div class="pts-help" style="font-size:12px; color:#64748b; margin-top:4px;">
                    Attach files, screenshots, references or specifications (Max 25MB per file).
                </div>
            </div>
        </div>

        <div class="pts-modal-foot" style="display:flex; align-items:center; justify-content:flex-end; gap:10px; padding:16px 24px; border-top:1px solid #edf2f7; background:#fbfdff; border-radius:0 0 16px 16px;">
            <button type="button" class="pts-btn" onclick="closeSupportTaskModal()">Cancel</button>
            <button type="submit" class="pts-btn pts-btn-primary" id="st_submit_btn">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span>Allocate Support Task</span>
            </button>
        </div>
    </form>
</div>

<!-- Daily Task Policy Notification Modal Popup -->
<div class="pts-modal-overlay" id="ptsPolicyModalOverlay" style="display:none; z-index:1300;"></div>
<div class="pts-modal" id="ptsPolicyModal" style="display:none; max-width:540px; z-index:1310;">
    <div class="pts-modal-head">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:40px; height:40px; border-radius:10px; background:#fff7ed; border:1px solid #fed7aa; display:flex; align-items:center; justify-content:center; color:#ea580c; flex-shrink:0;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
            </div>
            <div>
                <div class="pts-card-title" style="font-size:16px;">Daily Task Update Policy</div>
                <div class="pts-card-sub">Daily Cutoff: 11:00 AM IST</div>
            </div>
        </div>
        <button type="button" class="pts-modal-close" id="ptsClosePolicyModalBtn" aria-label="Close modal">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
    </div>
    <div class="pts-modal-body" style="padding:20px 24px; display:grid; gap:16px;">
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px;">
            <div style="font-size:13px; font-weight:800; color:#0f172a; margin-bottom:8px;">Policy Guidelines:</div>
            <ul style="margin:0; padding-left:18px; font-size:13px; color:#334155; line-height:1.7;">
                <li>Daily tasks must be added and allocated <strong>before 11:00 AM</strong> every day.</li>
                <li>The <strong>Add Task</strong> button is enabled until <strong>11:00 AM IST</strong>.</li>
                <li>After <strong>11:00 AM</strong>, daily task creation is closed for the day.</li>
                <li><strong>Support Tasks</strong> can still be added and allocated to team members at any time.</li>
                <li>Existing task status updates (Pending, In Progress, Completed) remain accessible.</li>
            </ul>
        </div>
        <div style="display:flex; align-items:center; justify-content:space-between; padding:12px 16px; background:{{ $isTaskCreationAllowed ? '#f0fdf4' : '#fff7ed' }}; border:1px solid {{ $isTaskCreationAllowed ? '#bbf7d0' : '#fed7aa' }}; border-radius:10px; font-size:13px; font-weight:700;">
            <span style="color:#475569;">Current Status:</span>
            <span id="ptsModalStatusBadge" style="color:{{ $isTaskCreationAllowed ? '#15803d' : '#c2410c' }}; font-weight:800;">
                {{ $isTaskCreationAllowed ? 'Open (Until 11:00 AM IST)' : 'Closed for Today (Support Tasks Allowed)' }}
            </span>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:10px; align-items:center;">
            <button type="button" class="pts-btn" id="ptsAcknowledgePolicyBtn" style="padding:8px 18px;">Close</button>
            @can('tasks.create')
                <button type="button" class="pts-btn pts-btn-primary" onclick="hidePolicyModal(); openSupportTaskModal();" style="padding:8px 18px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Add Support Task</span>
                </button>
            @endcan
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function calcPtsPresetDates(val) {
    const today = new Date();
    const fmt = d => {
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };

    if (val === 'today') {
        const str = fmt(today);
        return { from: str, to: str };
    }
    if (val === 'week') {
        const d = new Date(today);
        const day = d.getDay();
        const diffToMon = d.getDate() - day + (day === 0 ? -6 : 1);
        const monday = new Date(d.setDate(diffToMon));
        const sunday = new Date(monday);
        sunday.setDate(monday.getDate() + 6);
        return { from: fmt(monday), to: fmt(sunday) };
    }
    if (val === 'month') {
        const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        return { from: fmt(firstDay), to: fmt(lastDay) };
    }
    if (val === 'quarter') {
        const qMonth = Math.floor(today.getMonth() / 3) * 3;
        const firstQ = new Date(today.getFullYear(), qMonth, 1);
        const lastQ = new Date(today.getFullYear(), qMonth + 3, 0);
        return { from: fmt(firstQ), to: fmt(lastQ) };
    }
    if (val === 'year') {
        return { from: `${today.getFullYear()}-01-01`, to: `${today.getFullYear()}-12-31` };
    }
    return { from: '', to: '' };
}

function formatPtsDisplayDate(dStr) {
    if (!dStr) return '';
    const parts = dStr.split('-');
    if (parts.length === 3) {
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }
    return dStr;
}

function updatePtsQuickDateRangeSpan(val) {
    const span = document.getElementById('ptsQuickDateRange');
    if (!span) return;
    if (val === 'all' || !val) {
        span.textContent = '';
        return;
    }
    if (val === 'custom') {
        const f = document.getElementById('date_from')?.value;
        const t = document.getElementById('date_to')?.value;
        span.textContent = (f && t) ? `${formatPtsDisplayDate(f)} - ${formatPtsDisplayDate(t)}` : 'Custom Range';
        return;
    }
    const dates = calcPtsPresetDates(val);
    if (dates.from && dates.to) {
        span.textContent = `${formatPtsDisplayDate(dates.from)} - ${formatPtsDisplayDate(dates.to)}`;
    } else {
        span.textContent = '';
    }
}

function onPtsQuickDateChange(val) {
    const fromField = document.getElementById('ptsFromField');
    const toField = document.getElementById('ptsToField');
    const f = document.getElementById('date_from');
    const t = document.getElementById('date_to');

    if (val === 'custom') {
        if (fromField) fromField.style.display = 'grid';
        if (toField) toField.style.display = 'grid';
    } else {
        if (fromField) fromField.style.display = 'none';
        if (toField) toField.style.display = 'none';
        if (val === 'all') {
            if (f) f.value = '';
            if (t) t.value = '';
        } else {
            const dates = calcPtsPresetDates(val);
            if (f) f.value = dates.from;
            if (t) t.value = dates.to;
        }
    }
    updatePtsQuickDateRangeSpan(val);
}

document.addEventListener('DOMContentLoaded', function () {
    const qSelect = document.getElementById('quick_date_select');
    const f = document.getElementById('date_from');
    const t = document.getElementById('date_to');
    const fromField = document.getElementById('ptsFromField');
    const toField = document.getElementById('ptsToField');

    function handleCustomDateInput() {
        if (qSelect && qSelect.value !== 'custom') {
            qSelect.value = 'custom';
        }
        if (fromField) fromField.style.display = 'grid';
        if (toField) toField.style.display = 'grid';
        updatePtsQuickDateRangeSpan('custom');
    }

    if (f) f.addEventListener('change', handleCustomDateInput);
    if (t) t.addEventListener('change', handleCustomDateInput);

    if (qSelect) {
        updatePtsQuickDateRangeSpan(qSelect.value);
    }
    // Select2 Init
    if (window.jQuery && window.jQuery.fn.select2) {
        window.jQuery('.select2').each(function () {
            const $this = window.jQuery(this);
            $this.select2({
                width: '100%',
                placeholder: $this.data('placeholder') || 'Select option',
                allowClear: true
            });
            $this.next('.select2-container').find('.select2-selection--single').addClass('pts-select2-selection');
        });
    }

    // Tasks Modal Logic
    const modal = document.querySelector('[data-tasks-modal]');
    const overlay = document.querySelector('[data-tasks-modal-overlay]');
    const closeBtn = document.querySelector('[data-close-tasks-modal]');
    const modalMemberName = document.getElementById('modalMemberName');
    const modalSubTitle = document.getElementById('modalSubTitle');
    const tableBody = document.getElementById('modalTasksTableBody');

    function setModalOpen(open) {
        if (!modal || !overlay) return;
        modal.classList.toggle('is-open', open);
        overlay.classList.toggle('is-open', open);
        document.body.style.overflow = open ? 'hidden' : '';
    }

    function renderTasksInModal(userName, dateStr, tasks) {
        if (modalMemberName) {
            modalMemberName.textContent = `Allocated Tasks: ${userName}`;
        }
        if (modalSubTitle) {
            modalSubTitle.textContent = `Date: ${dateStr} | Total ${tasks.length} Task(s)`;
        }

        tableBody.innerHTML = '';
        if (!tasks || tasks.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:30px; color:#64748b;">No tasks found.</td></tr>';
            return;
        }

        tasks.forEach((task, idx) => {
            let attachmentsHtml = '';
            if (task.attachments && task.attachments.length > 0) {
                attachmentsHtml = '<div style="display:flex; flex-direction:column; gap:6px;">';
                task.attachments.forEach(att => {
                    const isImg = (att.mime_type && att.mime_type.startsWith('image/')) || /\.(jpg|jpeg|png|webp|gif|svg)$/i.test(att.name || '');
                    const isPdf = (att.mime_type === 'application/pdf') || /\.pdf$/i.test(att.name || '');
                    const iconSvg = isImg 
                        ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>'
                        : (isPdf 
                            ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>'
                            : '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>');

                    attachmentsHtml += `
                        <a href="${escapeHtml(att.url)}" target="_blank" download="${escapeHtml(att.name)}" 
                           style="display:flex; align-items:center; justify-content:space-between; gap:8px; padding:6px 10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; font-size:12px; font-weight:700; color:#0f172a; text-decoration:none; transition:all 0.15s ease;"
                           onmouseover="this.style.background='#fff7ed'; this.style.borderColor='#fed7aa';"
                           onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';"
                           title="Click to view or download: ${escapeHtml(att.name)}">
                            <span style="display:flex; align-items:center; gap:6px; min-width:0;">
                                ${iconSvg}
                                <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:130px;">${escapeHtml(att.name)}</span>
                            </span>
                            <span style="font-size:10px; color:#64748b; font-weight:600; flex-shrink:0;">${escapeHtml(att.formatted_size || '')}</span>
                        </a>
                    `;
                });
                attachmentsHtml += '</div>';
            } else {
                attachmentsHtml = '<span style="color:#94a3b8; font-size:12px; font-style:italic;">No attachments</span>';
            }

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="td-center">
                    <span style="font-weight:800; color:#64748b;">${idx + 1}</span>
                </td>
                <td>
                    <div style="font-weight:800; color:#0f172a;">${escapeHtml(task.lead_company)}</div>
                    <div class="pts-meta">${escapeHtml(task.lead_id)}</div>
                </td>
                <td>
                    <div style="font-weight:800; color:#ea580c; display:flex; align-items:center; flex-wrap:wrap; gap:6px;">
                        <span>${escapeHtml(task.product_name)}</span>
                        ${task.task_type === 'support' ? '<span class="pts-badge" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; font-size:10px; padding:2px 7px;">Support Task</span>' : ''}
                    </div>
                </td>
                <td>
                    <div style="white-space:pre-wrap; line-height:1.55; color:#334155; font-size:13px;">${escapeHtml(task.task_description)}</div>
                </td>
                <td>
                    ${attachmentsHtml}
                </td>
            `;
            tableBody.appendChild(tr);
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    document.querySelectorAll('.open-tasks-modal-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const row = this.closest('tr');
            const userName = this.getAttribute('data-user-name') || row?.getAttribute('data-user-name') || 'Team Member';
            const taskDate = this.getAttribute('data-task-date') || row?.getAttribute('data-task-date') || '';
            let tasks = [];
            try {
                const rawTasks = this.getAttribute('data-tasks') || row?.getAttribute('data-tasks');
                tasks = JSON.parse(rawTasks || '[]');
            } catch (e) {
                console.error('Failed to parse tasks JSON', e);
            }

            renderTasksInModal(userName, taskDate, tasks);
            setModalOpen(true);
        });
    });

    if (closeBtn) closeBtn.addEventListener('click', () => setModalOpen(false));
    if (overlay) overlay.addEventListener('click', () => setModalOpen(false));

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setModalOpen(false);
    });

    // ─────────────────────────────────────────────────────────────
    //  Daily 11:00 AM Cutoff & Policy Notification Logic
    // ─────────────────────────────────────────────────────────────
    const cutoffData = @json($cutoffInfo ?? []);
    let isAllowed = Boolean(@json($isTaskCreationAllowed ?? false));
    let secondsRemaining = parseInt(cutoffData.seconds_remaining, 10) || 0;

    const policyModal = document.getElementById('ptsPolicyModal');
    const policyOverlay = document.getElementById('ptsPolicyModalOverlay');
    const openPolicyBtn = document.getElementById('ptsTaskNoticeBtn');
    const closePolicyBtn = document.getElementById('ptsClosePolicyModalBtn');
    const ackPolicyBtn = document.getElementById('ptsAcknowledgePolicyBtn');

    function showPolicyModal() {
        if (policyModal && policyOverlay) {
            policyModal.style.display = 'block';
            policyOverlay.style.display = 'block';
            policyModal.classList.add('is-open');
            policyOverlay.classList.add('is-open');
        }
    }

    function hidePolicyModal() {
        if (policyModal && policyOverlay) {
            policyModal.style.display = 'none';
            policyOverlay.style.display = 'none';
            policyModal.classList.remove('is-open');
            policyOverlay.classList.remove('is-open');
        }
    }

    if (openPolicyBtn) openPolicyBtn.addEventListener('click', showPolicyModal);
    if (closePolicyBtn) closePolicyBtn.addEventListener('click', hidePolicyModal);
    if (ackPolicyBtn) ackPolicyBtn.addEventListener('click', hidePolicyModal);
    if (policyOverlay) policyOverlay.addEventListener('click', hidePolicyModal);

    // Intercept clicks on disabled Add Task buttons to show Support Task modal
    document.addEventListener('click', function(e) {
        const disabledBtn = e.target.closest('[data-time-closed="true"]');
        if (disabledBtn) {
            e.preventDefault();
            e.stopPropagation();
            openSupportTaskModal();
        }
    });

    // Real-time Countdown and auto-cutoff transition at 11:00 AM
    function updateCountdown() {
        if (!isAllowed) return;

        secondsRemaining--;
        if (secondsRemaining <= 0) {
            isAllowed = false;
            applyCutoffClosed();
            return;
        }

        const mins = Math.ceil(secondsRemaining / 60);
        const formatted = mins > 60
            ? `${Math.floor(mins / 60)}h ${mins % 60}m`
            : `${mins}m`;

        const label = document.getElementById('ptsCountdownLabel');
        if (label) {
            label.textContent = `Window open until 11:00 AM (${formatted} remaining)`;
        }
    }

    function applyCutoffClosed() {
        // 1. Update Topbar Add Task button to Add Support Task
        const topBtn = document.getElementById('ptsAddTaskBtn');
        if (topBtn) {
            topBtn.className = 'pts-btn pts-btn-primary';
            topBtn.removeAttribute('data-time-closed');
            topBtn.setAttribute('title', 'Add Support Task (Daily task creation closed at 11:00 AM)');
            topBtn.removeAttribute('href');
            topBtn.onclick = openSupportTaskModal;
            topBtn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg><span>Add Support Task</span>`;
        }

        // 2. Update Empty State Add Task button
        const emptyBtn = document.getElementById('ptsEmptyAddTaskBtn');
        if (emptyBtn) {
            emptyBtn.className = 'pts-btn pts-btn-primary';
            emptyBtn.removeAttribute('data-time-closed');
            emptyBtn.setAttribute('title', 'Add Support Task');
            emptyBtn.removeAttribute('href');
            emptyBtn.onclick = openSupportTaskModal;
            emptyBtn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg><span>Add Support Task</span>`;
        }

        // 3. Update Banner State
        const banner = document.getElementById('ptsNoticeBanner');
        if (banner) {
            banner.className = 'pts-notice-banner closed';
        }
        const icon = document.getElementById('ptsNoticeIcon');
        if (icon) {
            icon.innerHTML = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>`;
        }
        const title = document.getElementById('ptsNoticeTitle');
        if (title) {
            title.innerHTML = `<span>Daily Task Creation Closed for Today</span>`;
        }
        const desc = document.getElementById('ptsNoticeDesc');
        if (desc) {
            desc.innerHTML = `Daily task creation closed at <strong>11:00 AM</strong>. You can still add <strong>Support Tasks</strong> for your team members anytime.`;
        }
        const pill = document.getElementById('ptsNoticePill');
        if (pill) {
            pill.innerHTML = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg><span>Closed at 11:00 AM IST</span>`;
        }
        const modalStatus = document.getElementById('ptsModalStatusBadge');
        if (modalStatus) {
            modalStatus.style.color = '#c2410c';
            modalStatus.textContent = 'Closed for Today (Support Tasks Allowed)';
        }
    }

    if (isAllowed && secondsRemaining > 0) {
        setInterval(updateCountdown, 1000);
    }

    // ─────────────────────────────────────────────────────────────
    //  Support Task Modal Functions & Live Validation
    // ─────────────────────────────────────────────────────────────
    let isStSubmitting = false;

    window.resetSupportTaskBtn = function() {
        isStSubmitting = false;
        const submitBtn = document.getElementById('st_submit_btn');
        if (submitBtn) {
            submitBtn.classList.remove('is-loading');
            submitBtn.disabled = false;
            submitBtn.style.pointerEvents = '';
            submitBtn.innerHTML = `
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span>Allocate Support Task</span>
            `;
        }
    };

    window.openSupportTaskModal = function() {
        const modal = document.getElementById('ptsSupportTaskModal');
        const overlay = document.getElementById('ptsSupportTaskOverlay');
        if (!modal || !overlay) return;

        resetSupportTaskBtn();

        modal.style.display = 'block';
        overlay.style.display = 'block';
        modal.classList.add('is-open');
        overlay.classList.add('is-open');
        document.body.style.overflow = 'hidden';

        if (window.jQuery && window.jQuery.fn.select2) {
            window.jQuery('.pts-modal-select2').each(function() {
                const $el = window.jQuery(this);
                if (!$el.hasClass('select2-hidden-accessible')) {
                    $el.select2({
                        dropdownParent: window.jQuery('#ptsSupportTaskModal'),
                        width: '100%',
                        placeholder: $el.data('placeholder') || 'Select option',
                        allowClear: !$el.prop('multiple')
                    });
                }
            });
        }

        updateSupportTaskCharCount();
    };

    window.closeSupportTaskModal = function() {
        const modal = document.getElementById('ptsSupportTaskModal');
        const overlay = document.getElementById('ptsSupportTaskOverlay');
        if (!modal || !overlay) return;

        resetSupportTaskBtn();

        modal.style.display = 'none';
        overlay.style.display = 'none';
        modal.classList.remove('is-open');
        overlay.classList.remove('is-open');
        document.body.style.overflow = '';

        const errBox = document.getElementById('st_client_error');
        if (errBox) errBox.style.display = 'none';
    };

    const stOverlay = document.getElementById('ptsSupportTaskOverlay');
    if (stOverlay) {
        stOverlay.addEventListener('click', closeSupportTaskModal);
    }

    window.updateSupportTaskCharCount = function() {
        const desc = document.getElementById('st_task_description');
        const counter = document.getElementById('st_char_counter');
        const feedback = document.getElementById('st_desc_feedback');
        if (!desc || !counter) return;

        const val = desc.value.trim();
        const len = val.length;

        if (len < 40) {
            counter.textContent = `${len} / 40 min characters`;
            counter.style.color = '#ef4444';
            if (feedback) {
                feedback.textContent = `Need ${40 - len} more character${40 - len === 1 ? '' : 's'}. Minimum 40 characters required.`;
                feedback.style.color = '#dc2626';
            }
        } else {
            counter.textContent = `${len} characters (✓ Minimum 40 met)`;
            counter.style.color = '#15803d';
            if (feedback) {
                feedback.textContent = `Description meets the minimum length requirement.`;
                feedback.style.color = '#15803d';
            }
        }
    };

    const stDescInput = document.getElementById('st_task_description');
    if (stDescInput) {
        stDescInput.addEventListener('input', updateSupportTaskCharCount);
        stDescInput.addEventListener('change', updateSupportTaskCharCount);
    }

    window.validateSupportTaskForm = function(e) {
        if (isStSubmitting) {
            e.preventDefault();
            return false;
        }

        const form = document.getElementById('ptsSupportTaskForm');
        if (form && !form.checkValidity()) {
            return true; // Let browser trigger native validation tooltips
        }

        const errBox = document.getElementById('st_client_error');
        if (errBox) errBox.style.display = 'none';

        const proj = document.getElementById('st_production_initiation_id');
        const desc = document.getElementById('st_task_description');
        const usersSelect = document.getElementById('st_assigned_to_user_ids');

        let selectedUsers = [];
        if (window.jQuery && window.jQuery(usersSelect).data('select2')) {
            selectedUsers = window.jQuery(usersSelect).val() || [];
        } else if (usersSelect) {
            selectedUsers = Array.from(usersSelect.selectedOptions).map(o => o.value);
        }

        if (!proj || !proj.value) {
            e.preventDefault();
            resetSupportTaskBtn();
            showStModalError('Please select a project for this support task.');
            return false;
        }

        if (!selectedUsers || selectedUsers.length === 0) {
            e.preventDefault();
            resetSupportTaskBtn();
            showStModalError('Please select at least one team member in Allocation.');
            return false;
        }

        const descText = desc ? desc.value.trim() : '';
        if (descText.length < 40) {
            e.preventDefault();
            resetSupportTaskBtn();
            showStModalError(`Task Description must be at least 40 characters. (Current length: ${descText.length})`);
            if (desc) desc.focus();
            return false;
        }

        // Lock submission and display loading spinner
        isStSubmitting = true;
        const submitBtn = document.getElementById('st_submit_btn');
        if (submitBtn) {
            submitBtn.classList.add('is-loading');
            submitBtn.disabled = true;
            submitBtn.style.pointerEvents = 'none';
            submitBtn.innerHTML = `
                <svg class="pts-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-opacity="0.25"></circle>
                    <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor"></path>
                </svg>
                <span>Allocating Support Task...</span>
            `;
        }
        return true;
    };

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            resetSupportTaskBtn();
        }
    });

    function showStModalError(msg) {
        const errBox = document.getElementById('st_client_error');
        if (errBox) {
            errBox.textContent = msg;
            errBox.style.display = 'block';
            errBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else {
            alert(msg);
        }
    }

    // Auto-open Support Task modal if query parameter open_support_task=1 is present
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('open_support_task') === '1' || @json(session('open_support_task') ? true : false)) {
        setTimeout(openSupportTaskModal, 300);
    }

    // ─────────────────────────────────────────────────────────────
    //  Table / Kanban View Toggle & Kanban Status Interactions
    // ─────────────────────────────────────────────────────────────
    const viewButtons = document.querySelectorAll('[data-pts-view-btn]');
    const tableViewEl = document.getElementById('ptsTableView');
    const kanbanViewEl = document.getElementById('ptsKanbanView');
    const kanbanToastEl = document.getElementById('ptsKanbanToast');
    let kanbanToastTimer = null;

    function showKanbanToast(message, type = 'success') {
        if (!kanbanToastEl) return;
        kanbanToastEl.textContent = message;
        kanbanToastEl.className = `pts-kanban-toast is-visible is-${type}`;
        if (kanbanToastTimer) clearTimeout(kanbanToastTimer);
        kanbanToastTimer = setTimeout(() => {
            kanbanToastEl.classList.remove('is-visible');
        }, 2600);
    }

    function switchTasksView(view) {
        viewButtons.forEach(btn => {
            const isActive = btn.getAttribute('data-pts-view-btn') === view;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
        if (tableViewEl) {
            tableViewEl.style.display = view === 'table' ? '' : 'none';
        }
        if (kanbanViewEl) {
            kanbanViewEl.classList.toggle('is-active', view === 'kanban');
        }
    }

    viewButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const targetView = this.getAttribute('data-pts-view-btn') || 'table';
            switchTasksView(targetView);
        });
    });

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
    const zohoPalette = ['#ea580c', '#2563eb', '#16a34a', '#7c3aed', '#db2777', '#0891b2', '#d97706', '#dc2626', '#4f46e5', '#475569'];

    function refreshKanbanColumnMeta() {
        document.querySelectorAll('[data-kanban-col]').forEach(col => {
            const titleText = col.querySelector('.pts-kanban-col-title span:last-child')?.textContent?.trim() || 'tasks';
            const dropzone = col.querySelector('[data-kanban-dropzone]');
            const countEl = col.querySelector('[data-kanban-count]');
            if (!dropzone) return;

            const cards = dropzone.querySelectorAll('[data-kanban-card]');
            if (countEl) countEl.textContent = String(cards.length);

            const existingEmpty = dropzone.querySelector('.pts-kanban-empty');
            if (cards.length === 0) {
                if (!existingEmpty) {
                    const emptyDiv = document.createElement('div');
                    emptyDiv.className = 'pts-kanban-empty';
                    emptyDiv.textContent = `No ${titleText.toLowerCase()} tasks`;
                    dropzone.appendChild(emptyDiv);
                }
            } else if (existingEmpty) {
                existingEmpty.remove();
            }
        });
    }

    async function updateKanbanTaskStatus(card, newStatus) {
        if (!card) return;
        const oldStatus = card.getAttribute('data-status');
        if (!newStatus || oldStatus === newStatus) return;

        const updateUrl = card.getAttribute('data-update-url');
        const targetDropzone = document.querySelector(`[data-kanban-dropzone="${newStatus}"]`);
        const oldDropzone = document.querySelector(`[data-kanban-dropzone="${oldStatus}"]`);
        const selectEl = card.querySelector('.pts-kanban-status-select');

        if (!updateUrl || !targetDropzone) return;

        // Optimistically move card
        targetDropzone.prepend(card);
        card.setAttribute('data-status', newStatus);
        if (selectEl) {
            selectEl.value = newStatus;
            selectEl.classList.remove('pending', 'in_progress', 'completed');
            if (['pending', 'in_progress', 'completed'].includes(newStatus)) {
                selectEl.classList.add(newStatus);
            }
        }
        refreshKanbanColumnMeta();

        try {
            const res = await fetch(updateUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ status: newStatus })
            });

            if (!res.ok) {
                throw new Error('Failed to update task status');
            }
            showKanbanToast('Task status updated', 'success');
        } catch (err) {
            if (oldDropzone) {
                oldDropzone.prepend(card);
            }
            card.setAttribute('data-status', oldStatus);
            if (selectEl) {
                selectEl.value = oldStatus;
                selectEl.classList.remove('pending', 'in_progress', 'completed');
                if (['pending', 'in_progress', 'completed'].includes(oldStatus)) {
                    selectEl.classList.add(oldStatus);
                }
            }
            refreshKanbanColumnMeta();
            showKanbanToast('Could not update status', 'error');
        }
    }

    let draggedKanbanCard = null;
    function bindKanbanCardEvents(card) {
        if (!card || card.dataset.kanbanBound === '1') return;
        card.dataset.kanbanBound = '1';

        const select = card.querySelector('.pts-kanban-status-select');
        if (select) {
            select.addEventListener('change', function () {
                updateKanbanTaskStatus(card, this.value);
            });
        }

        if (card.getAttribute('draggable') === 'true') {
            card.addEventListener('dragstart', function (e) {
                draggedKanbanCard = this;
                this.classList.add('is-dragging');
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', this.getAttribute('data-task-id') || '');
                }
            });
            card.addEventListener('dragend', function () {
                this.classList.remove('is-dragging');
                draggedKanbanCard = null;
                document.querySelectorAll('[data-kanban-dropzone]').forEach(dz => dz.classList.remove('is-drag-over'));
            });
        }
    }

    function bindKanbanDropzoneEvents(dropzone) {
        if (!dropzone || dropzone.dataset.dzBound === '1') return;
        dropzone.dataset.dzBound = '1';

        dropzone.addEventListener('dragover', function (e) {
            if (!draggedKanbanCard) return;
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
            this.classList.add('is-drag-over');
        });
        dropzone.addEventListener('dragleave', function () {
            this.classList.remove('is-drag-over');
        });
        dropzone.addEventListener('drop', function (e) {
            if (!draggedKanbanCard) return;
            e.preventDefault();
            this.classList.remove('is-drag-over');
            const newStatus = this.getAttribute('data-kanban-dropzone');
            updateKanbanTaskStatus(draggedKanbanCard, newStatus);
        });
    }

    function closeAllColorPopovers(except = null) {
        document.querySelectorAll('[data-color-popover].is-open').forEach(pop => {
            if (pop !== except) pop.classList.remove('is-open');
        });
    }

    async function saveColumnColor(col, newColor) {
        const statusUrl = col.getAttribute('data-status-url');
        if (!statusUrl || !newColor) return;

        const prevColor = col.style.getPropertyValue('--col-color') || '#ea580c';
        col.style.setProperty('--col-color', newColor);

        col.querySelectorAll('[data-pick-color]').forEach(sw => {
            sw.classList.toggle('is-selected', sw.getAttribute('data-pick-color').toLowerCase() === newColor.toLowerCase());
        });
        const nativeInput = col.querySelector('[data-custom-color]');
        if (nativeInput) nativeInput.value = newColor;

        try {
            const res = await fetch(statusUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ color: newColor })
            });
            if (!res.ok) throw new Error('Failed');
            showKanbanToast('Column color updated', 'success');
        } catch (e) {
            col.style.setProperty('--col-color', prevColor);
            showKanbanToast('Could not update color', 'error');
        }
    }

    let draggedKanbanCol = null;

    function refreshKanbanMoveButtons() {
        const cols = Array.from(document.querySelectorAll('#ptsKanbanView [data-kanban-col]'));
        cols.forEach((col, idx) => {
            const leftBtn = col.querySelector('[data-move-col="left"]');
            const rightBtn = col.querySelector('[data-move-col="right"]');
            if (leftBtn) leftBtn.disabled = idx === 0;
            if (rightBtn) rightBtn.disabled = idx === cols.length - 1;
        });
    }

    function syncCardStatusDropdownOrder() {
        const cols = Array.from(document.querySelectorAll('#ptsKanbanView [data-kanban-col]'));
        const orderedMeta = cols.map(c => ({
            slug: c.getAttribute('data-kanban-col'),
            name: c.querySelector('.pts-kanban-col-title span:last-child')?.textContent?.trim() || ''
        }));

        document.querySelectorAll('.pts-kanban-status-select').forEach(sel => {
            const currentVal = sel.value;
            sel.innerHTML = '';
            orderedMeta.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.slug;
                opt.textContent = item.name;
                if (item.slug === currentVal) opt.selected = true;
                sel.appendChild(opt);
            });
        });
    }

    async function persistKanbanColumnOrder() {
        refreshKanbanMoveButtons();
        syncCardStatusDropdownOrder();

        const reorderUrl = kanbanViewEl?.getAttribute('data-reorder-url');
        if (!reorderUrl) return;

        const orderIds = Array.from(document.querySelectorAll('#ptsKanbanView [data-kanban-col]'))
            .map(c => parseInt(c.getAttribute('data-status-id'), 10))
            .filter(id => !Number.isNaN(id));

        try {
            const res = await fetch(reorderUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ order: orderIds })
            });
            if (!res.ok) throw new Error('Failed');
            showKanbanToast('Status sequence updated', 'success');
        } catch (e) {
            showKanbanToast('Could not save status sequence', 'error');
        }
    }

    function bindKanbanColumnControls(col) {
        if (!col || col.dataset.colBound === '1') return;
        col.dataset.colBound = '1';

        const colHead = col.querySelector('.pts-kanban-col-head');
        if (colHead && colHead.getAttribute('draggable') === 'true') {
            colHead.addEventListener('dragstart', function (e) {
                if (e.target.closest('button, input, [data-color-popover]')) {
                    e.preventDefault();
                    return;
                }
                draggedKanbanCol = col;
                col.classList.add('is-col-dragging');
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', 'col:' + (col.getAttribute('data-status-id') || ''));
                }
            });
            colHead.addEventListener('dragend', function () {
                col.classList.remove('is-col-dragging');
                draggedKanbanCol = null;
                document.querySelectorAll('[data-kanban-col]').forEach(c => c.classList.remove('is-col-drag-over'));
            });
        }

        col.addEventListener('dragover', function (e) {
            if (!draggedKanbanCol || draggedKanbanCol === col) return;
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
            col.classList.add('is-col-drag-over');
        });
        col.addEventListener('dragleave', function (e) {
            if (!col.contains(e.relatedTarget)) {
                col.classList.remove('is-col-drag-over');
            }
        });
        col.addEventListener('drop', function (e) {
            if (!draggedKanbanCol || draggedKanbanCol === col) return;
            e.preventDefault();
            col.classList.remove('is-col-drag-over');
            if (!kanbanViewEl) return;

            const cols = Array.from(kanbanViewEl.querySelectorAll('[data-kanban-col]'));
            const fromIdx = cols.indexOf(draggedKanbanCol);
            const toIdx = cols.indexOf(col);
            if (fromIdx < 0 || toIdx < 0) return;

            if (fromIdx < toIdx) {
                col.after(draggedKanbanCol);
            } else {
                col.before(draggedKanbanCol);
            }
            persistKanbanColumnOrder();
        });

        col.querySelectorAll('[data-move-col]').forEach(moveBtn => {
            moveBtn.addEventListener('click', function () {
                const dir = this.getAttribute('data-move-col');
                if (dir === 'left') {
                    const prev = col.previousElementSibling;
                    if (prev && prev.hasAttribute('data-kanban-col')) {
                        prev.before(col);
                        persistKanbanColumnOrder();
                    }
                } else if (dir === 'right') {
                    const next = col.nextElementSibling;
                    if (next && next.hasAttribute('data-kanban-col')) {
                        next.after(col);
                        persistKanbanColumnOrder();
                    }
                }
            });
        });

        const colorBtn = col.querySelector('[data-open-color-popover]');
        const popover = col.querySelector('[data-color-popover]');
        if (colorBtn && popover) {
            colorBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                const willOpen = !popover.classList.contains('is-open');
                closeAllColorPopovers(popover);
                popover.classList.toggle('is-open', willOpen);
            });
            popover.addEventListener('click', e => e.stopPropagation());
        }

        col.querySelectorAll('[data-pick-color]').forEach(sw => {
            sw.addEventListener('click', function () {
                const picked = this.getAttribute('data-pick-color');
                saveColumnColor(col, picked);
                if (popover) popover.classList.remove('is-open');
            });
        });

        const nativeInput = col.querySelector('[data-custom-color]');
        if (nativeInput) {
            nativeInput.addEventListener('change', function () {
                saveColumnColor(col, this.value);
            });
        }

        const delBtn = col.querySelector('[data-delete-kanban-status]');
        if (delBtn) {
            delBtn.addEventListener('click', async function () {
                const statusName = col.querySelector('.pts-kanban-col-title span:last-child')?.textContent?.trim() || 'this status';
                if (!confirm(`Delete "${statusName}"? Tasks in this column will move to Pending.`)) return;

                const deleteUrl = col.getAttribute('data-delete-url');
                const statusSlug = col.getAttribute('data-kanban-col');
                try {
                    const res = await fetch(deleteUrl, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                    if (!res.ok) throw new Error('Failed');

                    const pendingDropzone = document.querySelector('[data-kanban-dropzone="pending"]');
                    if (pendingDropzone) {
                        col.querySelectorAll('[data-kanban-card]').forEach(card => {
                            card.setAttribute('data-status', 'pending');
                            const sel = card.querySelector('.pts-kanban-status-select');
                            if (sel) {
                                sel.value = 'pending';
                                sel.classList.remove('in_progress', 'completed');
                                sel.classList.add('pending');
                            }
                            pendingDropzone.appendChild(card);
                        });
                    }
                    document.querySelectorAll(`.pts-kanban-status-select option[value="${statusSlug}"]`).forEach(opt => opt.remove());
                    col.remove();
                    refreshKanbanColumnMeta();
                    refreshKanbanMoveButtons();
                    showKanbanToast('Status removed', 'success');
                } catch (err) {
                    showKanbanToast('Could not delete status', 'error');
                }
            });
        }

        const dz = col.querySelector('[data-kanban-dropzone]');
        if (dz) bindKanbanDropzoneEvents(dz);
    }

    document.addEventListener('click', () => closeAllColorPopovers());
    document.querySelectorAll('[data-kanban-card]').forEach(bindKanbanCardEvents);
    document.querySelectorAll('[data-kanban-col]').forEach(bindKanbanColumnControls);
    refreshKanbanMoveButtons();

    // Add Status Inline Form (Zoho Projects style)
    const addTriggerBtn = document.getElementById('ptsKanbanAddTrigger');
    const addFormEl = document.getElementById('ptsKanbanAddForm');
    const addCancelBtn = document.getElementById('ptsKanbanAddCancel');
    const newNameInput = document.getElementById('ptsNewStatusName');
    const newColorInput = document.getElementById('ptsNewStatusColor');
    const newSwatches = document.querySelectorAll('[data-new-color]');
    const addColEl = document.getElementById('ptsKanbanAddCol');

    newSwatches.forEach(sw => {
        sw.addEventListener('click', function () {
            const c = this.getAttribute('data-new-color');
            if (newColorInput) newColorInput.value = c;
            newSwatches.forEach(s => s.classList.toggle('is-selected', s === this));
        });
    });
    if (newColorInput) {
        newColorInput.addEventListener('input', function () {
            newSwatches.forEach(s => s.classList.toggle('is-selected', s.getAttribute('data-new-color').toLowerCase() === this.value.toLowerCase()));
        });
    }

    function toggleAddStatusForm(open) {
        if (!addTriggerBtn || !addFormEl) return;
        addTriggerBtn.style.display = open ? 'none' : 'flex';
        addFormEl.classList.toggle('is-open', open);
        if (open && newNameInput) {
            newNameInput.value = '';
            setTimeout(() => newNameInput.focus(), 50);
        }
    }

    if (addTriggerBtn) addTriggerBtn.addEventListener('click', () => toggleAddStatusForm(true));
    if (addCancelBtn) addCancelBtn.addEventListener('click', () => toggleAddStatusForm(false));

    if (addFormEl) {
        addFormEl.addEventListener('submit', async function (e) {
            e.preventDefault();
            const name = (newNameInput?.value || '').trim();
            const color = newColorInput?.value || '#7c3aed';
            if (!name) return;

            const submitBtn = document.getElementById('ptsKanbanAddSubmit');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const res = await fetch(this.getAttribute('data-store-url'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ name, color })
                });
                const data = await res.json();
                if (!res.ok || !data.status) {
                    throw new Error(data.message || 'Failed to add status');
                }

                const st = data.status;
                const updateBase = @json(url('/projects/tasks/statuses'));
                const swatchesHtml = zohoPalette.map(hex =>
                    `<button type="button" class="pts-color-swatch ${st.color.toLowerCase() === hex ? 'is-selected' : ''}" data-pick-color="${hex}" style="background:${hex};" title="${hex}"></button>`
                ).join('');

                const newCol = document.createElement('div');
                newCol.className = 'pts-kanban-col';
                newCol.setAttribute('data-kanban-col', st.slug);
                newCol.setAttribute('data-status-id', st.id);
                newCol.setAttribute('data-status-url', `${updateBase}/${st.id}`);
                newCol.setAttribute('data-delete-url', `${updateBase}/${st.id}`);
                newCol.style.setProperty('--col-color', st.color);
                newCol.innerHTML = `
                    <div class="pts-kanban-col-head" draggable="true" title="Drag column to reorder">
                        <div class="pts-kanban-col-title">
                            <span class="pts-kanban-col-grip" aria-hidden="true">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="5" r="2"></circle><circle cx="15" cy="5" r="2"></circle><circle cx="9" cy="12" r="2"></circle><circle cx="15" cy="12" r="2"></circle><circle cx="9" cy="19" r="2"></circle><circle cx="15" cy="19" r="2"></circle></svg>
                            </span>
                            <span class="pts-kanban-dot"></span>
                            <span>${escapeHtml(st.name)}</span>
                        </div>
                        <div class="pts-kanban-col-actions">
                            <span class="pts-kanban-col-count" data-kanban-count="${escapeHtml(st.slug)}">0</span>
                            <button type="button" class="pts-kanban-color-btn" data-open-color-popover title="Change column color" aria-label="Change column color">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"></circle><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"></circle><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"></circle><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"></circle><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"></path></svg>
                            </button>
                            <button type="button" class="pts-kanban-del-btn" data-delete-kanban-status title="Delete status" aria-label="Delete status">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            </button>
                        </div>
                        <div class="pts-color-popover" data-color-popover>
                            <div class="pts-color-popover-title">Column Color</div>
                            <div class="pts-color-swatches">${swatchesHtml}</div>
                            <div class="pts-color-custom-row">
                                <span>Custom Color</span>
                                <input type="color" class="pts-color-native" data-custom-color value="${escapeHtml(st.color)}">
                            </div>
                            <div class="pts-col-move-row">
                                <button type="button" class="pts-col-move-btn" data-move-col="left" title="Move column left">← Left</button>
                                <button type="button" class="pts-col-move-btn" data-move-col="right" title="Move column right">Right →</button>
                            </div>
                        </div>
                    </div>
                    <div class="pts-kanban-col-body" data-kanban-dropzone="${escapeHtml(st.slug)}">
                        <div class="pts-kanban-empty">No ${escapeHtml(st.name.toLowerCase())} tasks</div>
                    </div>
                `;

                if (kanbanViewEl && addColEl) {
                    kanbanViewEl.insertBefore(newCol, addColEl);
                    bindKanbanColumnControls(newCol);
                    refreshKanbanMoveButtons();
                }

                // Append new status option to all card dropdowns
                document.querySelectorAll('.pts-kanban-status-select').forEach(sel => {
                    const opt = document.createElement('option');
                    opt.value = st.slug;
                    opt.textContent = st.name;
                    sel.appendChild(opt);
                });

                toggleAddStatusForm(false);
                showKanbanToast(`Status "${st.name}" added`, 'success');
            } catch (err) {
                showKanbanToast(err.message || 'Could not add status', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }
});
</script>
@endpush
