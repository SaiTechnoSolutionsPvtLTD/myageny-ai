@extends('layouts.app')

@section('title', 'Project Details')

@push('styles')
<style>
.ps-page { min-height:100%; background:linear-gradient(180deg,#f8fafc 0%,#eef2ff 100%); font-family:'Inter',sans-serif; }
.ps-topbar { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; padding:20px 28px; background:#fff; border-bottom:1px solid #e5e7eb; }
.ps-title { font-size:22px; font-weight:900; color:#111827; }
.ps-breadcrumb { font-size:12px; color:#6b7280; margin-top:4px; }
.ps-actions { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.ps-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:10px 14px; border-radius:12px; border:1px solid #d1d5db; background:#fff; color:#111827; font-size:13px; font-weight:800; text-decoration:none; cursor:pointer; }
.ps-btn-primary { background:#166534; border-color:#166534; color:#fff; }
.ps-body { padding:22px 28px 34px; display:grid; gap:18px; }
.ps-tabbar { display:flex; align-items:center; gap:12px; flex-wrap:wrap; padding:18px 22px; background:#fff; border:1px solid #e5e7eb; border-radius:22px; box-shadow:0 14px 34px rgba(15,23,42,.05); }
.ps-tabbar > .ps-tab-btn:nth-of-type(n+7) { display:none; }
.ps-tab-btn { border:none; background:#fff7ed; color:#c2410c; padding:11px 16px; border-radius:999px; font-size:13px; font-weight:800; cursor:pointer; transition:all .18s ease; border:1px solid #fed7aa; }
.ps-tab-btn:hover { background:#ffedd5; color:#ea580c; border-color:#fdba74; }
.ps-tab-btn.is-active { background:linear-gradient(135deg,#fe5f04,#ff8a3d); color:#fff; border-color:transparent; box-shadow:0 10px 22px rgba(254,95,4,.24); }
.ps-tab-more { position:relative; display:inline-flex; align-items:center; }
.ps-tab-more-btn { display:inline-flex; align-items:center; gap:7px; border:1px solid #fed7aa; background:#fff7ed; color:#c2410c; padding:11px 16px; border-radius:999px; font-size:13px; font-weight:800; cursor:pointer; transition:all .18s ease; }
.ps-tab-more-btn:hover { background:#ffedd5; color:#ea580c; border-color:#fdba74; }
.ps-tab-more-btn.is-active { background:linear-gradient(135deg,#fe5f04,#ff8a3d); color:#fff; border-color:transparent; box-shadow:0 10px 22px rgba(254,95,4,.24); }
.ps-tab-more-chevron { font-size:11px; transition:transform .18s ease; display:inline-flex; align-items:center; }
.ps-tab-more.is-open .ps-tab-more-chevron { transform:rotate(180deg); }
.ps-tab-more-menu { position:absolute; top:calc(100% + 8px); right:0; min-width:220px; max-width:calc(100vw - 32px); background:#fff; border:1px solid #e5e7eb; border-radius:16px; box-shadow:0 18px 40px rgba(15,23,42,.14); padding:8px; display:none; flex-direction:column; gap:4px; z-index:40; }
.ps-tab-more.is-open .ps-tab-more-menu { display:flex; }
.ps-tab-more-menu .ps-tab-btn { width:100%; text-align:left; border-radius:10px; padding:10px 12px; border:1px solid transparent; background:transparent; color:#374151; display:flex; align-items:center; justify-content:flex-start; box-shadow:none; }
.ps-tab-more-menu .ps-tab-btn:hover { background:#fff7ed; color:#c2410c; border-color:#fed7aa; }
.ps-tab-more-menu .ps-tab-btn.is-active { background:linear-gradient(135deg,#fe5f04,#ff8a3d); color:#fff; border-color:transparent; box-shadow:none; }
.ps-dash-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; }
.ps-dash-kpi { background:#fff; border:1px solid #e5e7eb; border-radius:20px; padding:16px 18px; box-shadow:0 12px 28px rgba(15,23,42,.05); display:flex; align-items:center; justify-content:space-between; gap:12px; }
.ps-dash-kpi-label { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:#64748b; }
.ps-dash-kpi-val { font-size:26px; font-weight:900; color:#0f172a; line-height:1.15; margin-top:4px; }
.ps-dash-kpi-sub { font-size:12px; color:#6b7280; margin-top:3px; }
.ps-dash-kpi-icon { width:44px; height:44px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.ps-dash-grid { display:grid; grid-template-columns:1.15fr .85fr; gap:18px; align-items:start; }
.ps-dash-overdue-list { display:grid; gap:10px; }
.ps-dash-overdue-item { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:12px 14px; border:1px solid #fecaca; background:#fff5f5; border-radius:14px; }
.ps-dash-overdue-title { font-size:13px; font-weight:800; color:#111827; line-height:1.4; }
.ps-dash-overdue-meta { font-size:12px; color:#6b7280; margin-top:4px; display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
.ps-dash-overdue-badge { display:inline-flex; align-items:center; padding:4px 9px; border-radius:999px; font-size:11px; font-weight:800; background:#fee2e2; color:#b91c1c; border:1px solid #fca5a5; white-space:nowrap; }
.ps-dash-empty { padding:20px; border:1px dashed #d1d5db; border-radius:14px; background:#f9fafb; text-align:center; font-size:13px; color:#6b7280; }
.ps-dash-link-btn { border:1px solid #fed7aa; background:#fff7ed; color:#c2410c; padding:6px 12px; border-radius:999px; font-size:12px; font-weight:800; cursor:pointer; }
.ps-dash-link-btn:hover { background:#ffedd5; color:#ea580c; }
@media (max-width: 1024px) {
    .ps-dash-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .ps-dash-grid { grid-template-columns:1fr; }
}
@media (max-width: 640px) {
    .ps-dash-kpis { grid-template-columns:1fr; }
}
.ps-tab-panel { display:none; }
.ps-tab-panel.is-active { display:grid; gap:18px; }
.ps-grid { display:grid; grid-template-columns:1.2fr .8fr; gap:18px; align-items:start; }
.ps-stack { display:grid; gap:18px; }
.ps-card { background:#fff; border:1px solid #e5e7eb; border-radius:24px; box-shadow:0 16px 38px rgba(15,23,42,.06); overflow:hidden; }
.ps-card-head { padding:18px 20px; border-bottom:1px solid #eef2f7; background:#fcfcfd; }
.ps-card-title { font-size:16px; font-weight:900; color:#111827; }
.ps-card-sub { margin-top:4px; font-size:12px; color:#6b7280; }
.ps-card-body { padding:20px; }
.ps-detail-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
.ps-detail { display:grid; gap:6px; padding:14px; border:1px solid #eef2f7; border-radius:16px; background:#fafcff; }
.ps-label { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:#64748b; }
.ps-value { font-size:14px; color:#111827; font-weight:700; word-break:break-word; }
.ps-value-soft { font-weight:600; color:#475569; }
.ps-full { grid-column:1/-1; }
.ps-pill { display:inline-flex; align-items:center; padding:6px 10px; border-radius:999px; font-size:11px; font-weight:800; border:1px solid transparent; text-transform:uppercase; letter-spacing:.06em; }
.ps-pill.pending { color:#b45309; background:#fff7ed; border-color:#fed7aa; }
.ps-pill.done { color:#166534; background:#f0fdf4; border-color:#bbf7d0; }
.ps-pill.ontrack { color:#1d4ed8; background:#eff6ff; border-color:#bfdbfe; }
.ps-pill.hold { color:#b45309; background:#fff7ed; border-color:#fed7aa; }
.ps-pill.delivered { color:#166534; background:#f0fdf4; border-color:#bbf7d0; }
.ps-text-block { padding:14px; border:1px solid #eef2f7; border-radius:16px; background:#fafcff; color:#1f2937; font-size:14px; line-height:1.65; white-space:pre-wrap; }
.ps-link { color:#1d4ed8; font-weight:800; text-decoration:none; }
.ps-link:hover { text-decoration:underline; }
.ps-timeline { display:grid; gap:14px; }
.ps-timeline-item { position:relative; padding:16px 16px 16px 18px; border:1px solid #eef2f7; border-radius:18px; background:#fff; }
.ps-timeline-item::before { content:''; position:absolute; left:0; top:16px; bottom:16px; width:4px; border-radius:999px; background:var(--timeline-color,#2563eb); }
.ps-timeline-title { font-size:14px; font-weight:900; color:#111827; }
.ps-timeline-sub { margin-top:4px; font-size:12px; color:#6b7280; }
.ps-timeline-meta { margin-top:10px; font-size:13px; color:#334155; line-height:1.7; }
.ps-update-form { display:grid; gap:16px; }
.ps-form-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:16px; align-items:start; }
.ps-form-grid-single { grid-template-columns:1fr; }
.ps-form-editor { display:grid; gap:8px; }
.ps-input, .ps-textarea { width:100%; border:1px solid #dbe1e8; border-radius:14px; background:#fff; font-size:14px; color:#111827; }
.ps-input { padding:12px 14px; min-height:48px; }
.ps-textarea { min-height:240px; padding:14px; resize:vertical; }
.ps-input:focus, .ps-textarea:focus { outline:none; border-color:#fdba74; box-shadow:0 0 0 4px rgba(254,95,4,.12); }
.ps-update-list { display:grid; gap:14px; }
.ps-update-overview { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; margin-bottom:18px; }
.ps-update-overview-card { position:relative; overflow:hidden; border:1px solid #e5e7eb; border-radius:20px; background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%); padding:18px; box-shadow:0 12px 28px rgba(15,23,42,.05); }
.ps-update-overview-card::after { content:''; position:absolute; inset:auto 16px 0 16px; height:4px; border-radius:999px; background:var(--update-accent,#2563eb); }
.ps-update-overview-label { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:#64748b; }
.ps-update-overview-value { margin-top:8px; font-size:24px; line-height:1; font-weight:900; color:#111827; }
.ps-update-filter-shell { margin-bottom:18px; padding:16px; border:1px solid #e5e7eb; border-radius:20px; background:linear-gradient(135deg,#fffdf8 0%,#f8fbff 100%); }
.ps-update-item { position:relative; border:1px solid #eef2f7; border-radius:22px; background:linear-gradient(180deg,#fff 0%,#fcfdff 100%); padding:18px; box-shadow:0 14px 32px rgba(15,23,42,.05); overflow:hidden; }
.ps-update-item::before { content:''; position:absolute; left:0; top:0; bottom:0; width:5px; background:var(--update-accent,#2563eb); }
.ps-update-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap; }
.ps-update-type { display:inline-flex; align-items:center; padding:6px 10px; border-radius:999px; background:var(--type-soft-bg,#fff7ed); border:1px solid var(--type-soft-border,#fed7aa); color:var(--type-soft-text,#c2410c); font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; }
.ps-update-title { margin-top:10px; font-size:17px; font-weight:900; color:#0f172a; }
.ps-update-meta { font-size:12px; color:#64748b; }
.ps-update-content { margin-top:14px; padding-top:14px; border-top:1px solid #edf2f7; color:#1f2937; font-size:14px; line-height:1.8; }
.ps-update-empty { padding:26px 18px; border:1px dashed #dbe1e8; border-radius:18px; background:#fafcff; color:#64748b; font-size:13px; text-align:center; }
.ps-update-toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px; flex-wrap:wrap; }
.ps-update-filters { display:flex; align-items:end; gap:12px; flex-wrap:wrap; margin-bottom:16px; }
.ps-filter-group { display:grid; gap:6px; min-width:180px; }
.ps-filter-actions { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.ps-update-composer { display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
.ps-update-composer-copy { font-size:12px; color:#64748b; line-height:1.6; }
.ps-modal-note { margin-top:14px; padding:14px 16px; border:1px solid #e5e7eb; border-radius:16px; background:#fafcff; display:grid; gap:8px; }
.ps-modal-note strong { font-size:13px; color:#0f172a; }
.ps-modal-note span { font-size:12px; color:#64748b; line-height:1.6; }
.ps-modal-overlay { position:fixed; inset:0; background:rgba(15,23,42,.42); z-index:1200; display:none; }
.ps-modal-overlay.is-open { display:block !important; }
.ps-modal { position:fixed; top:50%; left:50%; transform:translate(-50%, -50%); width:min(860px, calc(100vw - 32px)); max-height:calc(100vh - 48px); overflow:auto; background:#fff; border:1px solid #e5e7eb; border-radius:24px; box-shadow:0 24px 60px rgba(15,23,42,.22); z-index:1210; display:none; }
.ps-modal.is-open { display:block !important; }
#bug-status-modal.is-open, #bug-history-modal.is-open { display:flex !important; flex-direction:column !important; }
.ps-modal-head { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; padding:20px 22px; border-bottom:1px solid #eef2f7; background:#fffdfb; }
.ps-modal-close { width:42px; height:42px; border-radius:14px; border:1px solid #e5e7eb; background:#fff; color:#334155; font-size:16px; cursor:pointer; }
.ps-modal-body { padding:22px; }
.tox-tinymce { border-radius:16px !important; border-color:#dbe1e8 !important; }
.ps-flash { padding:12px 14px; border-radius:14px; font-size:13px; font-weight:700; }
.ps-flash.success { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; }
.ps-flash.error { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; }
.ps-allocate-list { display:grid; gap:12px; margin-top:16px; }
.ps-allocate-item { display:flex; align-items:flex-start; gap:12px; padding:14px; border:1px solid #e5e7eb; border-radius:16px; background:#fff; }
.ps-allocate-item input { margin-top:3px; }
.ps-allocate-name { font-size:14px; font-weight:800; color:#111827; }
.ps-allocate-sub { margin-top:4px; font-size:12px; color:#64748b; line-height:1.55; }
.ps-allocate-note { margin-top:10px; font-size:12px; color:#475569; }
.ps-inline-form { display:grid; gap:16px; }
.ps-inline-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
.ps-selected-list { display:grid; gap:10px; }
.ps-selected-chip { padding:12px 14px; border:1px solid #dbeafe; border-radius:14px; background:#eff6ff; }
.ps-selected-chip.team { border-color:#fed7aa; background:#fff7ed; }
.ps-allocation-group { display:grid; gap:14px; }
.ps-allocation-card { border:1px solid #e5e7eb; border-radius:18px; background:linear-gradient(180deg,#fff 0%,#fafcff 100%); padding:16px; box-shadow:0 10px 24px rgba(15,23,42,.04); }
.ps-allocation-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap; }
.ps-allocation-meta { margin-top:10px; font-size:12px; color:#64748b; line-height:1.7; }
.ps-allocation-team { display:grid; gap:10px; margin-top:14px; }
.ps-select { width:100%; min-height:44px; padding:10px 12px; border:1px solid #dbe1e8; border-radius:12px; background:#fff; font-size:13px; color:#111827; }
.ps-select:focus { outline:none; border-color:#93c5fd; box-shadow:0 0 0 4px rgba(59,130,246,.12); }
.ps-select-help { margin-top:8px; font-size:12px; color:#64748b; line-height:1.55; }
.select2-container--default .select2-selection--multiple.ps-select2-selection {
    min-height: 44px;
    border: 1px solid #dbe1e8;
    border-radius: 12px;
    background: #fff;
    padding: 6px 10px;
    display: flex;
    align-items: center;
}
.select2-container--default.select2-container--focus .select2-selection--multiple.ps-select2-selection,
.select2-container--default.select2-container--open .select2-selection--multiple.ps-select2-selection {
    border-color: #93c5fd;
    box-shadow: 0 0 0 4px rgba(59,130,246,.12);
}
.select2-container--default .select2-selection--multiple.ps-select2-selection .select2-selection__rendered {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    padding: 0;
    width: 100%;
}
.select2-container--default .select2-selection--multiple.ps-select2-selection .select2-selection__choice {
    margin: 2px 0;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1d4ed8;
    border-radius: 999px;
    padding: 3px 10px;
    font-size: 12px;
    font-weight: 700;
}
.select2-container--default .select2-selection--multiple.ps-select2-selection .select2-selection__choice__remove {
    color: #1d4ed8;
    margin-right: 6px;
    border-right: none;
}
.select2-container--default .select2-selection--multiple.ps-select2-selection .select2-search--inline {
    margin: 2px 0;
}
.select2-container--default .select2-selection--multiple.ps-select2-selection .select2-search--inline .select2-search__field {
    margin-top: 0;
    font-size: 13px;
    height: 28px;
    line-height: 28px;
}
.select2-dropdown {
    border: 1px solid #dbe1e8;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 16px 36px rgba(15,23,42,.12);
}
.select2-search--dropdown {
    padding: 10px;
}
.select2-search--dropdown .select2-search__field {
    border: 1px solid #dbe1e8;
    border-radius: 10px;
    padding: 8px 10px;
    font-size: 13px;
}
.select2-results__option {
    font-size: 13px;
    padding: 10px 12px;
}
.select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
    background: #2563eb;
    color: #fff;
}
@media (max-width: 1024px) {
    .ps-grid { grid-template-columns:1fr; }
    .ps-form-grid { grid-template-columns:1fr; }
    .ps-inline-grid { grid-template-columns:1fr; }
    .ps-update-overview { grid-template-columns:1fr; }
}
@media (max-width: 768px) {
    .ps-topbar { padding:18px 16px; flex-direction:column; }
    .ps-body { padding:18px 16px 24px; }
    .ps-tabbar { padding:14px; gap:10px; }
    .ps-tab-more-menu { left:0; right:auto; }
    .ps-detail-grid { grid-template-columns:1fr; }
    .ps-modal-body, .ps-modal-head { padding:16px; }
    .ps-update-filters { align-items:stretch; }
    .ps-filter-group { min-width:100%; }
}
/* ── Content Calendar ─────────────────────────────────── */
.cc-header { display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; margin-bottom:18px; }
.cc-title-group { display:grid; gap:4px; }
.cc-title { font-size:17px; font-weight:900; color:#0f172a; }
.cc-subtitle { font-size:12px; color:#64748b; }
.cc-sheet-form { background:linear-gradient(135deg,#f0fdf4 0%,#eff6ff 100%); border:1px solid #d1fae5; border-radius:20px; padding:20px; margin-bottom:22px; }
.cc-sheet-form-title { font-size:13px; font-weight:800; color:#065f46; margin-bottom:12px; display:flex; align-items:center; gap:8px; }
.cc-sheet-input-row { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.cc-sheet-input { flex:1; min-width:220px; border:1px solid #a7f3d0; border-radius:12px; padding:10px 14px; font-size:13px; color:#0f172a; background:#fff; }
.cc-sheet-input:focus { outline:none; border-color:#10b981; box-shadow:0 0 0 3px rgba(16,185,129,.14); }
.cc-sheet-btn { padding:10px 18px; border-radius:12px; border:none; background:linear-gradient(135deg,#059669,#10b981); color:#fff; font-size:13px; font-weight:800; cursor:pointer; white-space:nowrap; }
.cc-sheet-btn:hover { background:linear-gradient(135deg,#047857,#059669); }
.cc-sheet-hint { font-size:11px; color:#6b7280; margin-top:10px; line-height:1.6; }
.cc-sync-bar { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:14px; }
.cc-sync-badge { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; background:#f0fdf4; border:1px solid #a7f3d0; font-size:11px; font-weight:700; color:#065f46; }
.cc-sync-dot { width:7px; height:7px; border-radius:50%; background:#10b981; animation:cc-pulse 1.8s ease-in-out infinite; }
@keyframes cc-pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.45;transform:scale(1.3)} }
.cc-refresh-btn { display:inline-flex; align-items:center; gap:6px; padding:7px 14px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; color:#334155; font-size:12px; font-weight:700; cursor:pointer; }
.cc-refresh-btn:hover { background:#f8fafc; }
.cc-table-wrap { overflow-x:auto; border-radius:16px; border:1px solid #e5e7eb; box-shadow:0 8px 22px rgba(15,23,42,.05); }
.cc-table { width:100%; border-collapse:collapse; font-size:13px; min-width:520px; }
.cc-table thead tr { background:linear-gradient(135deg,#1e3a5f 0%,#1e40af 100%); }
.cc-table thead th { padding:13px 14px; text-align:left; font-size:11px; font-weight:800; color:#e0f2fe; letter-spacing:.07em; text-transform:uppercase; white-space:nowrap; border-right:1px solid rgba(255,255,255,.08); }
.cc-table thead th:last-child { border-right:none; }
.cc-table tbody tr { border-bottom:1px solid #f1f5f9; transition:background .12s; }
.cc-table tbody tr:hover { background:#f8faff; }
.cc-table tbody tr:nth-child(even) { background:#f9fafb; }
.cc-table tbody tr:nth-child(even):hover { background:#f0f4ff; }
.cc-table td { padding:11px 14px; color:#1e293b; vertical-align:top; border-right:1px solid #f1f5f9; line-height:1.55; }
.cc-table td:last-child { border-right:none; }
.cc-empty-state { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding:52px 24px; text-align:center; }
.cc-empty-icon { font-size:44px; opacity:.35; }
.cc-empty-title { font-size:15px; font-weight:800; color:#374151; }
.cc-empty-sub { font-size:13px; color:#6b7280; max-width:340px; line-height:1.6; }
.cc-loading { display:flex; align-items:center; gap:10px; padding:30px 16px; color:#64748b; font-size:13px; }
.cc-spinner { width:18px; height:18px; border:2px solid #e5e7eb; border-top-color:#2563eb; border-radius:50%; animation:cc-spin .7s linear infinite; }
@keyframes cc-spin { to{transform:rotate(360deg)} }
.cc-error { padding:18px 16px; border:1px solid #fca5a5; border-radius:14px; background:#fff5f5; color:#b91c1c; font-size:13px; line-height:1.7; }
.cc-cell-link { color:#2563eb; font-weight:700; text-decoration:none; border-bottom:1px dashed #bfdbfe; transition:color .12s,border-color .12s; }
.cc-cell-link:hover { color:#1d4ed8; border-bottom-color:#1d4ed8; }

/* Project Tasks Tab (Table + Kanban) */
.ps-task-view-toggle { display:inline-flex; align-items:center; gap:4px; padding:4px; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:10px; }
.ps-task-view-btn { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border:none; border-radius:7px; background:transparent; color:#64748b; font-size:12px; font-weight:800; cursor:pointer; transition:all 0.18s ease; }
.ps-task-view-btn:hover { color:#0f172a; background:rgba(255,255,255,0.65); }
.ps-task-view-btn.is-active { background:#fff; color:#fe5f04; box-shadow:0 1px 4px rgba(15,23,42,0.08); border:1px solid #fed7aa; }
.ps-task-table-wrap { overflow-x:auto; }
.ps-task-table { width:100%; border-collapse:collapse; min-width:780px; }
.ps-task-table th { padding:12px 16px; text-align:left; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:#64748b; background:#f8fafc; border-bottom:1px solid #edf2f7; }
.ps-task-table td { padding:14px 16px; border-bottom:1px solid #f1f5f9; font-size:13px; color:#111827; vertical-align:top; }
.ps-task-badge { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:800; }
.ps-task-status-select { padding:5px 24px 5px 10px; border-radius:999px; font-size:11px; font-weight:800; border:1px solid #cbd5e1; cursor:pointer; outline:none; background-color:#fff; color:#0f172a; }
.ps-task-kanban { display:none; gap:16px; padding:18px; background:#f8fafc; overflow-x:auto; align-items:stretch; }
.ps-task-kanban.is-active { display:flex; }
.ps-task-kcol { flex:0 0 300px; min-width:280px; background:#fff; border:1px solid #e2e8f0; border-top:3.5px solid var(--col-color, #fe5f04); border-radius:14px; display:flex; flex-direction:column; min-height:320px; max-height:70vh; box-shadow:0 4px 12px rgba(15,23,42,.03); transition:box-shadow .16s ease, opacity .16s ease, transform .16s ease; }
.ps-task-kcol.is-col-dragging { opacity:.45; transform:scale(.98); }
.ps-task-kcol.is-col-drag-over { box-shadow:0 0 0 2.5px #fe5f04, 0 10px 24px rgba(254,95,4,.15); }
.ps-task-kcol-head { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:12px 14px; border-bottom:1px solid #edf2f7; background:#fbfdff; border-radius:11px 11px 0 0; position:relative; }
.ps-task-kcol-head[draggable="true"] { cursor:grab; }
.ps-task-kcol-head[draggable="true"]:active { cursor:grabbing; }
.ps-task-kcol-title { display:flex; align-items:center; gap:8px; font-size:13px; font-weight:900; color:#0f172a; min-width:0; }
.ps-task-kgrip { color:#94a3b8; display:inline-flex; align-items:center; flex-shrink:0; }
.ps-task-kcol-actions { display:flex; align-items:center; gap:6px; flex-shrink:0; }
.ps-task-kcolor-btn, .ps-task-kdel-btn { width:26px; height:26px; border-radius:7px; border:1px solid #e2e8f0; background:#fff; color:#64748b; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; padding:0; transition:all .14s ease; }
.ps-task-kcolor-btn:hover { border-color:#cbd5e1; color:#0f172a; background:#f8fafc; }
.ps-task-kdel-btn:hover { border-color:#fecaca; color:#dc2626; background:#fef2f2; }
.ps-task-color-popover { position:absolute; top:calc(100% + 6px); right:10px; z-index:45; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:10px; box-shadow:0 12px 28px rgba(15,23,42,.14); width:210px; display:none; }
.ps-task-color-popover.is-open { display:block; }
.ps-task-color-grid { display:grid; grid-template-columns:repeat(5, 1fr); gap:6px; margin-bottom:8px; }
.ps-task-color-swatch { width:28px; height:28px; border-radius:7px; border:2px solid transparent; cursor:pointer; }
.ps-task-color-swatch.is-selected { border-color:#0f172a; box-shadow:0 0 0 2px #fff inset; }
.ps-task-color-custom { display:flex; align-items:center; justify-content:space-between; gap:8px; padding-top:8px; border-top:1px solid #f1f5f9; font-size:11.5px; font-weight:700; color:#475569; }
.ps-task-color-native { width:34px; height:26px; padding:0; border:1px solid #cbd5e1; border-radius:6px; cursor:pointer; background:#fff; }
.ps-task-kadd-col { flex:0 0 280px; min-width:260px; border:2px dashed #cbd5e1; border-radius:14px; background:rgba(255,255,255,.75); padding:14px; display:flex; flex-direction:column; justify-content:flex-start; min-height:150px; transition:border-color .15s ease, background .15s ease; }
.ps-task-kadd-col:hover { border-color:#fe5f04; background:#fff; }
.ps-task-kadd-trigger { width:100%; display:flex; align-items:center; justify-content:center; gap:8px; padding:12px 14px; border:none; border-radius:10px; background:transparent; color:#475569; font-size:13px; font-weight:800; cursor:pointer; }
.ps-task-kadd-trigger:hover { color:#ea580c; background:#fff7ed; }
.ps-task-kadd-form { display:none; flex-direction:column; gap:10px; }
.ps-task-kadd-form.is-open { display:flex; }
.ps-task-kinput { width:100%; border:1px solid #cbd5e1; border-radius:9px; padding:8px 10px; font-size:13px; color:#0f172a; background:#fff; outline:none; }
.ps-task-kinput:focus { border-color:#fe5f04; box-shadow:0 0 0 3px rgba(254,95,4,.12); }
.ps-task-kdot { width:9px; height:9px; border-radius:50%; background:var(--col-color, #fe5f04); flex-shrink:0; }
.ps-task-kcount { display:inline-flex; align-items:center; justify-content:center; min-width:24px; height:22px; padding:0 8px; border-radius:999px; font-size:11px; font-weight:800; background:color-mix(in srgb, var(--col-color, #fe5f04) 12%, #ffffff); color:var(--col-color, #fe5f04); border:1px solid color-mix(in srgb, var(--col-color, #fe5f04) 30%, #ffffff); }
.ps-task-kcol-body { padding:12px; display:flex; flex-direction:column; gap:10px; overflow-y:auto; flex:1; transition:background 0.15s ease; }
.ps-task-kcol-body.is-drag-over { background:#fff7ed; outline:2px dashed #fdba74; outline-offset:-6px; border-radius:8px; }
.ps-task-kcard { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:12px 14px; display:flex; flex-direction:column; gap:8px; box-shadow:0 2px 6px rgba(15,23,42,.03); transition:transform 0.15s ease, box-shadow 0.15s ease; }
.ps-task-kcard[draggable="true"] { cursor:grab; }
.ps-task-kcard[draggable="true"]:active { cursor:grabbing; }
.ps-task-kcard.is-dragging { opacity:0.5; transform:scale(0.98); }
.ps-task-kcard:hover { border-color:#cbd5e1; box-shadow:0 6px 14px rgba(15,23,42,.06); }
.ps-task-kdesc { font-size:12.5px; color:#334155; line-height:1.5; white-space:pre-wrap; }
.ps-task-kfoot { display:flex; align-items:center; justify-content:space-between; gap:8px; padding-top:8px; border-top:1px solid #f1f5f9; flex-wrap:wrap; }
.ps-task-kempty { padding:24px 12px; text-align:center; color:#94a3b8; font-size:12px; font-weight:700; border:1.5px dashed #e2e8f0; border-radius:10px; background:#f8fafc; }
.ps-task-toast { position:fixed; bottom:24px; right:24px; z-index:1500; padding:10px 16px; border-radius:10px; font-size:12.5px; font-weight:800; color:#fff; background:#0f172a; box-shadow:0 12px 28px rgba(15,23,42,.22); display:none; }
.ps-task-toast.is-visible { display:inline-flex; }
.ps-task-toast.is-success { background:#15803d; }
.ps-task-toast.is-error { background:#dc2626; }
</style>
@endpush

@section('content')
@php
    $lead = $projectItem->lead;
    $leadProduct = $projectItem->leadProduct;
    $salesPerson = $lead?->assignedTo ?: $lead?->createdBy;
    $rawSalesDesignation = trim((string) ($salesPerson?->designation ?? ''));
    $salesPersonRole = (!empty($salesPerson?->role_display_name) && $salesPerson->role_display_name !== 'No Role')
        ? $salesPerson->role_display_name
        : ($salesPerson?->employeeOnboarding?->role?->display_name
            ?: (!preg_match('/^[0-9+\s\-().]{6,}$/', $rawSalesDesignation) ? $rawSalesDesignation : 'Sales Executive'));
    $leadDisplayId = $lead?->id ? 'LD-' . str_pad((string) $lead->id, 4, '0', STR_PAD_LEFT) : 'Not available';
    $productValue = (float) ($leadProduct?->total_price ?? 0);
    $receivedAmount = (float) ($leadProduct?->payments?->sum('amount') ?? $leadProduct?->amount_paid ?? 0);
    $pendingAmount = max(0, $productValue - $receivedAmount);
    $customFormEntries = collect($projectItem->custom_form_data ?? [])
        ->filter(fn ($entry) => filled(data_get($entry, 'label')) || filled(data_get($entry, 'field_name')))
        ->values();
    $currentTeamStatus = $isTlScopedView
        ? (string) ($projectItem->current_team_status ?? 'allocation_pending')
        : (string) $projectItem->employee_allocation_status;
    $currentTeamAllocatedAt = $isTlScopedView
        ? ($projectItem->current_team_allocated_at ?? null)
        : $projectItem->employee_allocated_at;
    $currentTeamAllocatedByName = $isTlScopedView
        ? (($projectItem->current_team_allocated_by_name ?? null) ?: 'Pending')
        : ($projectItem->employeeAllocatedBy?->name ?: 'Pending');
    $isEmployeeAllocated = strtolower($currentTeamStatus) === 'allocated';
    $updateTypeMeta = [
        'production_update' => [
            'label' => 'Production Update',
            'title' => '',
            'description' => '',
            'accent' => '#2563eb',
            'soft_bg' => '#eff6ff',
            'soft_border' => '#bfdbfe',
            'soft_text' => '#1d4ed8',
        ],
        'welcome_call_update' => [
            'label' => 'Welcome Call Update',
            'title' => '',
            'description' => '',
            'accent' => '#0d9488',
            'soft_bg' => '#f0fdfa',
            'soft_border' => '#ccfbf1',
            'soft_text' => '#0f766e',
        ],
        'meeting_update' => [
            'label' => 'Meeting Update',
            'title' => '',
            'description' => '',
            'accent' => '#7c3aed',
            'soft_bg' => '#f5f3ff',
            'soft_border' => '#ddd6fe',
            'soft_text' => '#6d28d9',
        ],
        'weekly_update' => [
            'label' => 'Weekly Update',
            'title' => '',
            'description' => '',
            'accent' => '#ea580c',
            'soft_bg' => '#fff7ed',
            'soft_border' => '#fed7aa',
            'soft_text' => '#c2410c',
        ],
        'timesheet' => [
            'label' => 'Timesheet',
            'title' => '',
            'description' => '',
            'accent' => '#10b981',
            'soft_bg' => '#f0fdf4',
            'soft_border' => '#bbf7d0',
            'soft_text' => '#15803d',
        ],
        'schedule_history' => [
            'label' => 'Schedule & Status Changed',
            'title' => '',
            'description' => '',
            'accent' => '#b91c1c',
            'soft_bg' => '#fef2f2',
            'soft_border' => '#fecaca',
            'soft_text' => '#991b1b',
        ],
    ];
    $allocationStatusTone = $isTlScopedView
        ? ($isEmployeeAllocated ? 'done' : 'pending')
        : (strtolower((string) $projectItem->project_allocation_status) === 'allocated' ? 'done' : 'pending');
    $projectExecutionStatus = strtolower((string) ($projectItem->project_execution_status ?: 'ontrack'));
    $projectExecutionLabel = match ($projectExecutionStatus) {
        'hold' => 'Hold',
        'delivered' => 'Delivered',
        default => 'Ontrack',
    };
    $pageTitle = $isTlScopedView ? 'My Project Details' : 'Project Full Details';
    $pageCrumb = $isTlScopedView ? 'Projects Dashboard > My Projects > View' : 'CRM Dashboard > Projects Details > View';
    $hasUpdateErrors = $errors->has('type') || $errors->has('content');
    $hasScheduleErrors = $errors->has('project_delivery_date') || $errors->has('project_execution_status');
    $hasDocumentErrors = $errors->has('document_name') || $errors->has('document_file');
    $activeTab = $hasUpdateErrors
        ? 'updates'
        : ($hasScheduleErrors
            ? 'overview'
            : ($hasDocumentErrors ? 'documents' : request('tab', 'dashboard')));
    // Content Calendar: show only for Designing / Digital Marketing departments
    $deptName = strtolower(trim((string) ($projectItem->department?->name ?? '')));
    $isContentCalendarDept = in_array($deptName, ['designing', 'digital marketing'], true);
    $contentCalendarSheetUrl = (string) ($projectItem->content_calendar_sheet_url ?? '');

    // Testing Tab: show for Development department / Development team or Testing department
    $currentUser = auth()->user();
    $isSuperOrCompanyAdmin = $currentUser && (
        $currentUser->isSuperAdmin() ||
        $currentUser->isCompanyAdmin()
    );

    $isTestingMember = $currentUser && (
        $currentUser->belongsToTestingDepartment() ||
        $currentUser->hasTestingLikeRole()
    );

    $isDevMember = $currentUser && ! $isTestingMember && (
        $currentUser->belongsToDevelopmentDepartment() ||
        $currentUser->hasDevelopmentLikeRole() ||
        $currentUser->isDevelopmentProjectCoordinator() ||
        $currentUser->isDevelopmentTeam()
    );

    $isDevUser = $isDevMember || $isSuperOrCompanyAdmin;
    $isTestingUser = $isTestingMember;

    $canAddBug = $isTestingMember || $isSuperOrCompanyAdmin;
    $canEditDeveloperStatus = ! $isTestingMember && ($isDevMember || $isSuperOrCompanyAdmin);
    $canEditTesterStatus = $isTestingMember || $isSuperOrCompanyAdmin;

    $isDevDept = str_contains($deptName, 'development') || str_contains($deptName, 'dev') || str_contains($deptName, 'software') || str_contains($deptName, 'web') || str_contains($deptName, 'app');
    $isNonDevDept = str_contains($deptName, 'digital') || str_contains($deptName, 'marketing') || str_contains($deptName, 'design') || str_contains($deptName, 'dm');
    $isDmDept = str_contains($deptName, 'digital') || str_contains($deptName, 'marketing') || str_contains($deptName, 'dm');
    $customerCampaigns = $customerCampaigns ?? collect();

    $canSeeTestingTab = ($isDevDept || $isDevUser || $isTestingUser) && ! $isNonDevDept;

    $canSeeProspectTab = $canSeeProspectTab ?? ($currentUser && (
        $currentUser->canAccessProjectProspect() ||
        $currentUser->isDevelopmentProjectCoordinator() ||
        $currentUser->isProjectCoordinator() ||
        $currentUser->isCustomerSuccessUser() ||
        $currentUser->isCbo() ||
        $currentUser->isSuperAdmin() ||
        $currentUser->isCompanyAdmin()
    ));

    $formExpiryDate = $projectItem->getFormExpiryDate();
    $prospectExpectedDate = $projectItem->expected_date
        ?? $projectItem->leadProduct?->closure_date
        ?? ($formExpiryDate ? $formExpiryDate->toDateString() : null)
        ?? $projectItem->project_delivery_date;
    $prospectExpectedValue = $projectItem->expected_value
        ?? $projectItem->leadProduct?->expected_value
        ?? ($projectItem->leadProduct?->total_price ?? $projectItem->lead_budget_amount ?? null);

    if ($activeTab === 'testing' && ! $canSeeTestingTab) {
        $activeTab = 'dashboard';
    }
    if ($activeTab === 'prospect' && ! $canSeeProspectTab) {
        $activeTab = 'dashboard';
    }
@endphp
<div class="ps-page">
    <div class="ps-topbar">
        <div>
            <div class="ps-title">{{ $pageTitle }}</div>
            <div class="ps-breadcrumb">{{ $pageCrumb }}</div>
        </div>
        <div class="ps-actions">
            @if($lead?->id && (str_contains($deptName, 'digital') || str_contains($deptName, 'marketing')))
                <a href="{{ route('projects.campaigns.show', $lead->id) }}" class="ps-btn ps-btn-primary" style="background:linear-gradient(135deg,#fe5f04,#ea580c); border-color:#ea580c; color:#fff;">
                    <i class="bx bx-bullseye"></i> Campaigns & Extensions
                </a>
            @endif
            <a href="{{ route('projects.index') }}" class="ps-btn">Back</a>
        </div>
    </div>

    <div class="ps-body">
        @if(session('success'))
            <div class="ps-flash success" style="margin-bottom: 20px;">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="ps-flash error" style="margin-bottom: 20px;">{{ session('error') }}</div>
        @endif

        <div class="ps-tabbar" role="tablist" aria-label="Project details sections">
            <button type="button" class="ps-tab-btn {{ $activeTab === 'dashboard' ? 'is-active' : '' }}" data-tab-target="dashboard">
                <i class="bi bi-speedometer2" style="margin-right:5px;"></i>Dashboard
            </button>
            <button type="button" class="ps-tab-btn {{ $activeTab === 'overview' ? 'is-active' : '' }}" data-tab-target="overview">Overview</button>
            @if($isDmDept)
            <button type="button" class="ps-tab-btn {{ $activeTab === 'campaigns' ? 'is-active' : '' }}" data-tab-target="campaigns">
                <i class="bx bx-bullseye" style="margin-right:4px;"></i>Campaigns & Extensions
            </button>
            @endif
            <button type="button" class="ps-tab-btn {{ $activeTab === 'approvals' ? 'is-active' : '' }}" data-tab-target="approvals">Approvals</button>
            <button type="button" class="ps-tab-btn {{ $activeTab === 'allocation' ? 'is-active' : '' }}" data-tab-target="allocation">{{ $isTlScopedView ? 'Team Allocation' : 'TL Allocation' }}</button>
            @if(auth()->user()?->allowsProductionUpdates())
            <button type="button" class="ps-tab-btn {{ $activeTab === 'updates' ? 'is-active' : '' }}" data-tab-target="updates">Production Update</button>
            @endif
            <button type="button" class="ps-tab-btn {{ $activeTab === 'timeline' ? 'is-active' : '' }}" data-tab-target="timeline">Timeline</button>
            <button type="button" class="ps-tab-btn {{ $activeTab === 'tasks' ? 'is-active' : '' }}" data-tab-target="tasks">
                <i class="bi bi-check2-square" style="margin-right:5px;"></i>Task
                @if(($projectTasks ?? collect())->isNotEmpty())
                    <span style="margin-left:5px; padding:1px 7px; border-radius:999px; font-size:11px; background:rgba(254,95,4,0.12); border:1px solid currentColor;">{{ $projectTasks->count() }}</span>
                @endif
            </button>
            @if($canSeeTestingTab)
            <button type="button" class="ps-tab-btn {{ $activeTab === 'testing' ? 'is-active' : '' }}" data-tab-target="testing">
                <i class="bi bi-bug" style="margin-right:5px;"></i>Testing
            </button>
            @endif
            @if($canSeeProspectTab)
            <button type="button" class="ps-tab-btn {{ $activeTab === 'prospect' ? 'is-active' : '' }}" data-tab-target="prospect" id="prospect-tab-btn">
                <i class="bi bi-graph-up-arrow" style="margin-right:5px; color:#fe5f04;"></i>Prospect
            </button>
            @endif
            @if($isContentCalendarDept)
            <button type="button" class="ps-tab-btn {{ $activeTab === 'content_calendar' ? 'is-active' : '' }}" data-tab-target="content_calendar" id="cc-tab-btn">
                <i class="bi bi-calendar2-week" style="margin-right:5px;"></i>Content Calendar
            </button>
            @endif
            <button type="button" class="ps-tab-btn {{ $activeTab === 'documents' ? 'is-active' : '' }}" data-tab-target="documents">
                <i class="bi bi-file-earmark-text" style="margin-right:5px;"></i>Documents
                @if(($projectDocuments ?? collect())->isNotEmpty())
                    <span style="margin-left:5px; padding:1px 7px; border-radius:999px; font-size:11px; background:rgba(254,95,4,0.12); border:1px solid currentColor;">{{ $projectDocuments->count() }}</span>
                @endif
            </button>
        </div>

        <section class="ps-tab-panel {{ $activeTab === 'dashboard' ? 'is-active' : '' }}" data-tab-panel="dashboard">
            @php
                $dashTasks = $projectTasks ?? collect();
                $dashTotalTasks = $dashTasks->count();
                $dashCompletedTasks = $dashTasks->filter(fn ($t) => strtolower((string) ($t->status ?? '')) === 'completed')->count();
                $dashInProgressTasks = $dashTasks->filter(fn ($t) => strtolower((string) ($t->status ?? '')) === 'in_progress')->count();
                $dashPendingTasks = $dashTasks->filter(fn ($t) => ! in_array(strtolower((string) ($t->status ?? 'pending')), ['completed', 'in_progress'], true))->count();
                $dashToday = now()->startOfDay();
                $dashOverdueTasks = $dashTasks->filter(function ($t) use ($dashToday) {
                    $st = strtolower((string) ($t->status ?? 'pending'));
                    return $st !== 'completed' && $t->task_date && $t->task_date->copy()->startOfDay()->lt($dashToday);
                })->sortBy('task_date')->values();
                $dashOverdueCount = $dashOverdueTasks->count();
                $dashCompletionPct = $dashTotalTasks > 0 ? (int) round(($dashCompletedTasks / $dashTotalTasks) * 100) : 0;
                $dashKanbanStatuses = $kanbanStatuses ?? collect([
                    (object) ['slug' => 'pending', 'name' => 'Pending', 'color' => '#ea580c'],
                    (object) ['slug' => 'in_progress', 'name' => 'In Progress', 'color' => '#2563eb'],
                    (object) ['slug' => 'completed', 'name' => 'Completed', 'color' => '#16a34a'],
                ]);
                $dashStatusMap = $dashKanbanStatuses->keyBy('slug');
                $dashValidSlugs = $dashKanbanStatuses->pluck('slug')->all();
                $dashTasksByStatus = $dashTasks->groupBy(function ($t) use ($dashValidSlugs) {
                    $st = strtolower((string) ($t->status ?? 'pending'));
                    return in_array($st, $dashValidSlugs, true) ? $st : 'pending';
                });
                $dashChartLabels = $dashKanbanStatuses->pluck('name')->values()->all();
                $dashChartSeries = $dashKanbanStatuses->map(fn ($st) => $dashTasksByStatus->get($st->slug, collect())->count())->values()->all();
                $dashChartColors = $dashKanbanStatuses->map(fn ($st) => $st->color ?: '#ea580c')->values()->all();
            @endphp

            <div class="ps-dash-kpis">
                <div class="ps-dash-kpi">
                    <div>
                        <div class="ps-dash-kpi-label">Created Tasks</div>
                        <div class="ps-dash-kpi-val">{{ $dashTotalTasks }}</div>
                        <div class="ps-dash-kpi-sub">Total project tasks</div>
                    </div>
                    <div class="ps-dash-kpi-icon" style="background:#eef2ff; color:#4f46e5;">
                        <i class="bi bi-list-check"></i>
                    </div>
                </div>
                <div class="ps-dash-kpi">
                    <div>
                        <div class="ps-dash-kpi-label">Completed Tasks</div>
                        <div class="ps-dash-kpi-val" style="color:#15803d;">{{ $dashCompletedTasks }}</div>
                        <div class="ps-dash-kpi-sub">{{ $dashCompletionPct }}% completion rate</div>
                    </div>
                    <div class="ps-dash-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                </div>
                <div class="ps-dash-kpi">
                    <div>
                        <div class="ps-dash-kpi-label">Open / In Progress</div>
                        <div class="ps-dash-kpi-val" style="color:#2563eb;">{{ $dashInProgressTasks + $dashPendingTasks }}</div>
                        <div class="ps-dash-kpi-sub">{{ $dashInProgressTasks }} in progress, {{ $dashPendingTasks }} pending</div>
                    </div>
                    <div class="ps-dash-kpi-icon" style="background:#dbeafe; color:#2563eb;">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
                <div class="ps-dash-kpi">
                    <div>
                        <div class="ps-dash-kpi-label">Overdue Tasks</div>
                        <div class="ps-dash-kpi-val" style="color:{{ $dashOverdueCount > 0 ? '#dc2626' : '#0f172a' }};">{{ $dashOverdueCount }}</div>
                        <div class="ps-dash-kpi-sub">{{ $dashOverdueCount > 0 ? 'Needs immediate attention' : 'All tasks on schedule' }}</div>
                    </div>
                    <div class="ps-dash-kpi-icon" style="background:{{ $dashOverdueCount > 0 ? '#fee2e2' : '#f1f5f9' }}; color:{{ $dashOverdueCount > 0 ? '#dc2626' : '#64748b' }};">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
            </div>

            <div class="ps-dash-grid">
                <div class="ps-stack">
                    <section class="ps-card">
                        <div class="ps-card-head" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                            <div>
                                <div class="ps-card-title">Task Status Overview</div>
                                <div class="ps-card-sub">Task distribution across this project's statuses</div>
                            </div>
                            <button type="button" class="ps-dash-link-btn" data-switch-tab="tasks">View All Tasks</button>
                        </div>
                        <div class="ps-card-body">
                            <div
                                id="psDashboardTaskChart"
                                data-labels='@json($dashChartLabels)'
                                data-series='@json($dashChartSeries)'
                                data-colors='@json($dashChartColors)'
                                style="min-height: 290px;"
                            ></div>
                        </div>
                    </section>

                    <section class="ps-card">
                        <div class="ps-card-head" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                            <div>
                                <div class="ps-card-title">Overdue Task Details</div>
                                <div class="ps-card-sub">Tasks past their scheduled date and not yet completed ({{ $dashOverdueCount }})</div>
                            </div>
                            <button type="button" class="ps-dash-link-btn" data-switch-tab="tasks">Manage Tasks</button>
                        </div>
                        <div class="ps-card-body">
                            @if($dashOverdueTasks->isNotEmpty())
                                <div class="ps-dash-overdue-list">
                                    @foreach($dashOverdueTasks as $oTask)
                                        @php
                                            $oStatus = strtolower((string) ($oTask->status ?? 'pending'));
                                            $oStObj = $dashStatusMap->get($oStatus);
                                            $oStName = $oStObj->name ?? ucfirst(str_replace('_', ' ', $oStatus));
                                            $oStColor = $oStObj->color ?? '#ea580c';
                                            $daysLate = $oTask->task_date ? (int) $oTask->task_date->copy()->startOfDay()->diffInDays($dashToday) : 0;
                                        @endphp
                                        <div class="ps-dash-overdue-item">
                                            <div style="min-width:0; flex:1;">
                                                <div class="ps-dash-overdue-title">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($oTask->task_description ?: 'Untitled Task')), 140) }}</div>
                                                <div class="ps-dash-overdue-meta">
                                                    <span><strong>Assigned To:</strong> {{ $oTask->assignedUser?->name ?: 'Unassigned' }}</span>
                                                    <span>&bull;</span>
                                                    <span><strong>Task Date:</strong> {{ optional($oTask->task_date)->format('d M Y') ?: 'N/A' }}</span>
                                                    <span>&bull;</span>
                                                    <span style="padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; color:{{ $oStColor }}; background:#fff; border:1px solid {{ $oStColor }}33;">{{ $oStName }}</span>
                                                </div>
                                            </div>
                                            <span class="ps-dash-overdue-badge">{{ $daysLate }} {{ $daysLate === 1 ? 'day' : 'days' }} overdue</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="ps-dash-empty">
                                    <i class="bi bi-check-circle" style="font-size:20px; color:#16a34a; display:block; margin-bottom:6px;"></i>
                                    No overdue tasks! All scheduled tasks are on track.
                                </div>
                            @endif
                        </div>
                    </section>
                </div>

                <div class="ps-stack">
                    <section class="ps-card">
                        <div class="ps-card-head" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                            <div>
                                <div class="ps-card-title">Team Allocation</div>
                                <div class="ps-card-sub">Allocated TLs and team members for this project</div>
                            </div>
                            <button type="button" class="ps-dash-link-btn" data-switch-tab="allocation">Open Allocation</button>
                        </div>
                        <div class="ps-card-body">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:14px;">
                                <span class="ps-label">Allocation Status</span>
                                <span class="ps-pill {{ $allocationStatusTone }}">{{ str_replace('_', ' ', $isTlScopedView ? $currentTeamStatus : (string) $projectItem->project_allocation_status) }}</span>
                            </div>

                            <div class="ps-label" style="margin-bottom:8px;">Allocated TLs ({{ $allocatedTlUsers->count() }})</div>
                            @if($allocatedTlUsers->isNotEmpty())
                                <div class="ps-selected-list" style="margin-bottom:16px;">
                                    @foreach($allocatedTlUsers as $tlUser)
                                        <div class="ps-selected-chip">
                                            <div class="ps-allocate-name">{{ $tlUser->name }}</div>
                                            <div class="ps-allocate-sub">{{ $tlUser->department_label }}@if(! empty($tlUser->role_names)) | {{ implode(', ', $tlUser->role_names) }}@endif</div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="ps-dash-empty" style="margin-bottom:16px; padding:12px;">No TLs allocated yet.</div>
                            @endif

                            <div class="ps-label" style="margin-bottom:8px;">Allocated Team Members ({{ $allocatedEmployees->count() }})</div>
                            @if($tlAllocationSummaries->isNotEmpty())
                                <div class="ps-allocation-group">
                                    @foreach($tlAllocationSummaries as $tlAllocation)
                                        <div class="ps-allocation-card" style="padding:12px 14px;">
                                            <div class="ps-allocation-head" style="margin-bottom:8px;">
                                                <div class="ps-allocate-name" style="font-size:13px;">{{ $tlAllocation->tl_user?->name ?: 'Unknown TL' }}</div>
                                                <span class="ps-pill {{ strtolower($tlAllocation->status) === 'allocated' ? 'done' : 'pending' }}">{{ str_replace('_', ' ', $tlAllocation->status) }}</span>
                                            </div>
                                            @if($tlAllocation->employees->isNotEmpty())
                                                <div class="ps-allocation-team">
                                                    @foreach($tlAllocation->employees as $employee)
                                                        <div class="ps-selected-chip team">
                                                            <div class="ps-allocate-name">{{ $employee->name }}</div>
                                                            <div class="ps-allocate-sub">{{ $employee->department_label }}</div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div style="font-size:12px; color:#6b7280;">No team members allocated under this TL yet.</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @elseif($allocatedEmployees->isNotEmpty())
                                <div class="ps-allocation-team">
                                    @foreach($allocatedEmployees as $employee)
                                        <div class="ps-selected-chip team">
                                            <div class="ps-allocate-name">{{ $employee->name }}</div>
                                            <div class="ps-allocate-sub">{{ $employee->department_label }}@if(! empty($employee->role_names)) | {{ implode(', ', $employee->role_names) }}@endif</div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="ps-dash-empty" style="padding:12px;">No team members allocated yet.</div>
                            @endif
                        </div>
                    </section>

                    <section class="ps-card">
                        <div class="ps-card-head" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                            <div>
                                <div class="ps-card-title">Project Related Details</div>
                                <div class="ps-card-sub">Key project, client, schedule & financial snapshot</div>
                            </div>
                            <button type="button" class="ps-dash-link-btn" data-switch-tab="overview">Full Overview</button>
                        </div>
                        <div class="ps-card-body">
                            <div class="ps-detail-grid">
                                <div class="ps-detail">
                                    <div class="ps-label">Project Name</div>
                                    <div class="ps-value">{{ $projectItem->product_name }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Lead ID</div>
                                    <div class="ps-value">{{ $leadDisplayId }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Customer Name</div>
                                    <div class="ps-value">{{ $projectItem->client_name ?: ($lead?->contact_name ?: 'Not available') }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Company Name</div>
                                    <div class="ps-value">{{ $projectItem->company_name ?: ($lead?->company_name ?: 'Not available') }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Department</div>
                                    <div class="ps-value">{{ $projectItem->department?->name ?: 'Not available' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Project Status</div>
                                    <div class="ps-value"><span class="ps-pill {{ $projectExecutionStatus }}">{{ $projectExecutionLabel }}</span></div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Delivery Date</div>
                                    <div class="ps-value">{{ optional($projectDeliveryDate ?? null)->format('d M Y') ?: 'Not set' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Working Days</div>
                                    <div class="ps-value">{{ $projectItem->total_working_days ?: 'N/A' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Product Value</div>
                                    <div class="ps-value">&#8377;{{ number_format($productValue, 2) }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Pending Amount</div>
                                    <div class="ps-value">&#8377;{{ number_format($pendingAmount, 2) }}</div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="ps-card">
                        <div class="ps-card-head" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                            <div>
                                <div class="ps-card-title">Project Documents</div>
                                <div class="ps-card-sub">Uploaded project files ({{ ($projectDocuments ?? collect())->count() }})</div>
                            </div>
                            <button type="button" class="ps-dash-link-btn" data-switch-tab="documents">Upload / View All</button>
                        </div>
                        <div class="ps-card-body">
                            @php
                                $dashDocs = $projectDocuments ?? collect();
                            @endphp
                            @if($dashDocs->isNotEmpty())
                                <div style="display:grid; gap:10px;">
                                    @foreach($dashDocs->take(5) as $dDoc)
                                        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 12px; border:1px solid #eef2f7; border-radius:12px; background:#fafcff;">
                                            <div style="min-width:0; flex:1;">
                                                <div style="font-size:13px; font-weight:800; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $dDoc->document_name }}</div>
                                                <div style="font-size:11.5px; color:#64748b; margin-top:2px;">
                                                    {{ $dDoc->formatted_size }} &bull; {{ $dDoc->uploadedBy?->name ?: 'User' }} &bull; {{ optional($dDoc->created_at)->format('d M Y') }}
                                                </div>
                                            </div>
                                            <a href="{{ asset($dDoc->file_path) }}" target="_blank" download="{{ $dDoc->original_name ?: basename($dDoc->file_path) }}" class="ps-btn" style="padding:6px 10px; font-size:11.5px; flex-shrink:0;">
                                                <i class="bi bi-download"></i> View
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="ps-dash-empty" style="padding:14px;">No project documents uploaded yet.</div>
                            @endif
                        </div>
                    </section>
                </div>
            </div>
        </section>

        <section class="ps-tab-panel {{ $activeTab === 'overview' ? 'is-active' : '' }}" data-tab-panel="overview">
            <div class="ps-grid">
                <div class="ps-stack">
                    <section class="ps-card">
                        <div class="ps-card-head">
                            <div class="ps-card-title">Customer And Project</div>
                            <div class="ps-card-sub">Customer details and project initiation snapshot</div>
                        </div>
                        <div class="ps-card-body">
                            <div class="ps-detail-grid">
                                <div class="ps-detail">
                                    <div class="ps-label">Lead ID</div>
                                    <div class="ps-value">{{ $leadDisplayId }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Customer Name</div>
                                    <div class="ps-value">{{ $projectItem->client_name ?: ($lead?->contact_name ?: 'Not available') }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Company Name</div>
                                    <div class="ps-value">{{ $projectItem->company_name ?: ($lead?->company_name ?: 'Not available') }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Email</div>
                                    <div class="ps-value ps-value-soft">{{ $lead?->email ?: 'Not available' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Mobile Number</div>
                                    <div class="ps-value ps-value-soft">{{ $lead?->mobile_number ?: 'Not available' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Project Name</div>
                                    <div class="ps-value">{{ $projectItem->product_name }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Department</div>
                                    <div class="ps-value">{{ $projectItem->department?->name ?: 'Not available' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Product Value</div>
                                    <div class="ps-value">₹{{ number_format($productValue, 2) }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Received Amount</div>
                                    <div class="ps-value">₹{{ number_format($receivedAmount, 2) }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Pending Amount</div>
                                    <div class="ps-value">₹{{ number_format($pendingAmount, 2) }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Working Days</div>
                                    <div class="ps-value">{{ $projectItem->total_working_days }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">UI Available</div>
                                    <div class="ps-value">{{ $projectItem->ui_available ? 'Yes' : 'No' }}</div>
                                </div>
                                <div class="ps-detail ps-full">
                                    <div class="ps-label">Current Allocation Status</div>
                                    <div class="ps-value">
                                        <span class="ps-pill {{ $allocationStatusTone }}">{{ str_replace('_', ' ', $isTlScopedView ? $currentTeamStatus : (string) $projectItem->project_allocation_status) }}</span>
                                    </div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Delivery Date</div>
                                    <div class="ps-value">{{ optional($projectDeliveryDate ?? null)->format('d M Y') ?: 'Not set' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Project Status</div>
                                    <div class="ps-value">
                                        <span class="ps-pill {{ $projectExecutionStatus }}">{{ $projectExecutionLabel }}</span>
                                    </div>
                                </div>
                                <div class="ps-detail ps-full">
                                    <div class="ps-label">Initiation Remarks</div>
                                    <div class="ps-text-block">{{ $projectItem->requirements ?: 'No remarks provided.' }}</div>
                                </div>
                                <div class="ps-detail ps-full">
                                    <div class="ps-label">Attachment</div>
                                    <div class="ps-value">
                                        @if($projectItem->attachment_path)
                                            @php
                                                $attUrl = (str_starts_with($projectItem->attachment_path, 'uploads/') || str_starts_with($projectItem->attachment_path, 'http'))
                                                    ? asset($projectItem->attachment_path)
                                                    : asset('storage/' . $projectItem->attachment_path);
                                            @endphp
                                            <a class="ps-link" href="{{ $attUrl }}" target="_blank" download="{{ $projectItem->attachment_name ?: basename($projectItem->attachment_path) }}">{{ $projectItem->attachment_name ?: 'View / Download attachment' }}</a>
                                        @else
                                            <span class="ps-value-soft">No attachment available</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>


                </div>

                <section class="ps-card">
                    <div class="ps-card-head">
                        <div class="ps-card-title">Quick Summary</div>
                        <div class="ps-card-sub">Current project state at a glance</div>
                    </div>
                    <div class="ps-card-body">
                            <div class="ps-detail-grid">
                                <div class="ps-detail">
                                    <div class="ps-label">Sales Person</div>
                                    <div class="ps-value">{{ $salesPerson?->name ?: 'Not available' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Sales Person Email</div>
                                    <div class="ps-value ps-value-soft">{{ $salesPerson?->email ?: 'Not available' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Sales Person Role</div>
                                    <div class="ps-value">{{ $salesPersonRole !== '' ? $salesPersonRole : 'Not available' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Initiated By</div>
                                    <div class="ps-value">{{ $projectItem->initiatedBy?->name ?: 'Not available' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Initiated On</div>
                                    <div class="ps-value">{{ optional($projectItem->created_at)->format('d M Y h:i A') ?: 'Not available' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Project Approval</div>
                                    <div class="ps-value">{{ $projectItem->productionApprovalReviewedBy?->name ?: 'Pending' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">TL Name</div>
                                    <div class="ps-value">
                                        @if($allocatedTlUsers->isNotEmpty())
                                            {{ $allocatedTlUsers->pluck('name')->implode(', ') }}
                                        @else
                                            <span class="ps-value-soft">Pending Allocation</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Team Name</div>
                                    <div class="ps-value">
                                        @php
                                            $allAllocatedEmployees = $allocatedEmployees->concat(
                                                $tlAllocationSummaries->flatMap(fn ($s) => $s->employees)
                                            )->unique('id')->filter();
                                        @endphp
                                        @if($allAllocatedEmployees->isNotEmpty())
                                            {{ $allAllocatedEmployees->pluck('name')->implode(', ') }}
                                        @else
                                            <span class="ps-value-soft">Pending Allocation</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Delivery Date</div>
                                    <div class="ps-value">{{ optional($projectDeliveryDate ?? null)->format('d M Y') ?: 'Not set' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Project Status</div>
                                    <div class="ps-value"><span class="ps-pill {{ $projectExecutionStatus }}">{{ $projectExecutionLabel }}</span></div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">{{ $isTlScopedView ? 'Employee Allocated By' : 'Allocated By' }}</div>
                                    <div class="ps-value">{{ $isTlScopedView ? ($projectItem->employeeAllocatedBy?->name ?: 'Pending') : ($projectItem->projectAllocatedBy?->name ?: 'Pending') }}</div>
                                </div>
                            </div>
                        </div>
                </section>

                @if($canManageProjectSchedule ?? false)
                    <section class="ps-card">
                        <div class="ps-card-head">
                            <div class="ps-card-title">Delivery And Status Update</div>
                            <div class="ps-card-sub">TL and Project Coordinator can update delivery date and current project status here.</div>
                        </div>
                        <div class="ps-card-body">
                            <form method="POST" action="{{ route('projects.schedule.update', $projectItem) }}" class="ps-inline-form">
                                @csrf
                                <div class="ps-inline-grid">
                                    <div>
                                        <label class="ps-label" style="margin-bottom:8px;">Delivery Date</label>
                                        <input
                                            type="date"
                                            name="project_delivery_date"
                                            class="ps-input"
                                            value="{{ old('project_delivery_date', optional($projectDeliveryDate ?? null)->toDateString()) }}"
                                        >
                                        @error('project_delivery_date')
                                            <div class="ps-allocate-note" style="color:#b91c1c;">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="ps-label" style="margin-bottom:8px;">Project Status</label>
                                        <select name="project_execution_status" class="ps-input" required>
                                            <option value="ontrack" @selected(old('project_execution_status', $projectExecutionStatus) === 'ontrack')>Ontrack</option>
                                            <option value="hold" @selected(old('project_execution_status', $projectExecutionStatus) === 'hold')>Hold</option>
                                            <option value="delivered" @selected(old('project_execution_status', $projectExecutionStatus) === 'delivered')>Delivered</option>
                                            <option value="lost" @selected(old('project_execution_status', $projectExecutionStatus) === 'lost')>Lost</option>
                                        </select>
                                        @error('project_execution_status')
                                            <div class="ps-allocate-note" style="color:#b91c1c;">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="ps-actions">
                                    <button type="submit" class="ps-btn ps-btn-primary">Update Delivery & Status</button>
                                </div>
                            </form>
                        </div>
                    </section>
                @endif
            </div>
        </section>

                {{-- Campaigns & Extensions Tab Panel --}}
        @if($isDmDept)
        <section class="ps-tab-panel {{ $activeTab === 'campaigns' ? 'is-active' : '' }}" data-tab-panel="campaigns">
            @php
                $extendedParentIds = $customerCampaigns->pluck('extended_from_id')->filter()->unique()->toArray();
                $latestActiveCampaigns = $customerCampaigns->reject(fn($c) => in_array($c->id, $extendedParentIds, true))->values();
                $latestRunningCampaign = $latestActiveCampaigns->first();
                $activeCampaignsCount = $customerCampaigns->where('status', 'active')->count();
                $totalCampaignsCount = $customerCampaigns->count();
                $dailySpendSum = $customerCampaigns->where('status', 'active')->sum(fn($c) => $c->calculateDailyBudget());
            @endphp

            {{-- 1. Hero Overview Card --}}
            <section class="ps-card" style="border: 1px solid #fed7aa; background: linear-gradient(180deg, #fffaf5 0%, #ffffff 100%);">
                <div class="ps-card-head" style="background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); border-bottom: 1px solid #fed7aa; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; padding: 20px 24px;">
                    <div>
                        <div class="ps-card-title" style="color: #c2410c; font-size: 18px; font-weight: 900; display: flex; align-items: center; gap: 8px;">
                            <span>📢 Digital Marketing Campaigns & Extensions</span>
                        </div>
                        <div class="ps-card-sub" style="color: #9a3412; font-size: 13px; margin-top: 4px;">
                            Client: <strong>{{ $projectItem->company_name ?: ($lead?->company_name ?: ($lead?->contact_name ?: 'Customer')) }}</strong>
                            @if($lead?->contact_name) • Contact: <strong>{{ $lead->contact_name }}</strong> @endif
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        @if($latestRunningCampaign)
                            <button type="button" class="ps-btn ps-btn-primary" style="background: linear-gradient(135deg,#fe5f04,#ea580c); border-color:#ea580c; color:#fff; font-size:13px; font-weight:800; padding:8px 16px; border-radius:12px; box-shadow:0 4px 14px rgba(234,88,12,.2);" onclick="openProjectExtendModal({{ $latestRunningCampaign->id }})">
                                🔄 Extend / Renew Campaign
                            </button>
                        @endif
                        @if($lead?->id)
                            <a href="{{ route('projects.campaigns.show', $lead->id) }}" class="ps-btn" style="background:#fff; border-color:#fed7aa; color:#c2410c; font-size:13px; font-weight:800; padding:8px 16px; border-radius:12px;" title="Open full campaigns module">
                                ↗ Open Full Campaigns Board
                            </a>
                        @endif
                    </div>
                </div>

                {{-- 2. Mini KPI Stats --}}
                <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; background: #fff;">
                    <div class="ps-detail" style="border-color: #e2e8f0; background: #f8fafc; padding: 12px 16px;">
                        <div class="ps-label" style="font-size: 11px; color: #64748b;">Total Campaigns</div>
                        <div class="ps-value" style="font-size: 20px; font-weight: 900; color: #0f172a; margin-top: 4px;">
                            {{ $totalCampaignsCount }}
                        </div>
                    </div>
                    <div class="ps-detail" style="border-color: #bbf7d0; background: #f0fdf4; padding: 12px 16px;">
                        <div class="ps-label" style="font-size: 11px; color: #166534;">Active Campaigns</div>
                        <div class="ps-value" style="font-size: 20px; font-weight: 900; color: #15803d; margin-top: 4px;">
                            {{ $activeCampaignsCount }}
                        </div>
                    </div>
                    <div class="ps-detail" style="border-color: #fed7aa; background: #fff7ed; padding: 12px 16px;">
                        <div class="ps-label" style="font-size: 11px; color: #c2410c;">Active Daily Spend</div>
                        <div class="ps-value" style="font-size: 20px; font-weight: 900; color: #ea580c; margin-top: 4px;">
                            ₹{{ number_format((float)$dailySpendSum, 2) }} <span style="font-size: 11px; font-weight: 600; color: #9a3412;">/day</span>
                        </div>
                    </div>
                    <div class="ps-detail" style="border-color: #ddd6fe; background: #f5f3ff; padding: 12px 16px;">
                        <div class="ps-label" style="font-size: 11px; color: #6d28d9;">Campaign Extensions</div>
                        <div class="ps-value" style="font-size: 20px; font-weight: 900; color: #7c3aed; margin-top: 4px;">
                            {{ $customerCampaigns->whereNotNull('extended_from_id')->count() }}
                        </div>
                    </div>
                </div>

                <div class="ps-card-body" style="padding: 22px;">
                    @if($latestRunningCampaign)
                        <div style="font-size: 13px; font-weight: 900; color: #0f172a; text-transform: uppercase; letter-spacing: .05em; margin-bottom: 12px;">
                            ⭐ Current Live Campaign Snapshot
                        </div>
                        <div class="ps-detail-grid" style="margin-bottom: 20px;">
                            <div class="ps-detail" style="border-color:#fed7aa; background:#fffdfa;">
                                <div class="ps-label" style="color:#ea580c;">Current Campaign Name</div>
                                <div class="ps-value" style="color:#0f172a; font-size:15px; font-weight:900;">
                                    {{ $latestRunningCampaign->campaign_name }}
                                </div>
                                @if($latestRunningCampaign->extendedFrom)
                                    <div style="font-size:11.5px; color:#7c3aed; font-weight:700; margin-top:4px;">
                                        🔄 Extended from: <strong>{{ $latestRunningCampaign->extendedFrom->campaign_name }}</strong>
                                    </div>
                                @endif
                            </div>
                            <div class="ps-detail" style="border-color:#fed7aa; background:#fffdfa;">
                                <div class="ps-label" style="color:#ea580c;">Live Status</div>
                                <div class="ps-value">
                                    @if($latestRunningCampaign->status === 'active')
                                        <span class="ps-pill done">● Active</span>
                                    @elseif($latestRunningCampaign->status === 'paused')
                                        <span class="ps-pill pending">❚❚ Paused</span>
                                    @elseif($latestRunningCampaign->status === 'stopped')
                                        <span class="ps-pill hold">🛑 Stopped</span>
                                    @else
                                        <span class="ps-pill">{{ ucfirst($latestRunningCampaign->status) }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="ps-detail" style="border-color:#fed7aa; background:#fffdfa;">
                                <div class="ps-label" style="color:#ea580c;">Platform & Ad Account</div>
                                <div class="ps-value" style="font-size:13.5px; font-weight:700;">
                                    {{ $latestRunningCampaign->platform ?: 'Meta / Google Ads' }}
                                    @if($latestRunningCampaign->ad_account_name)
                                        <div style="font-size:12px; color:#475569; font-weight:600; margin-top:3px;">💼 {{ $latestRunningCampaign->ad_account_name }}</div>
                                    @endif
                                </div>
                            </div>
                            <div class="ps-detail" style="border-color:#fed7aa; background:#fffdfa;">
                                <div class="ps-label" style="color:#ea580c;">Budget & Run Period</div>
                                <div class="ps-value" style="font-size:13.5px;">
                                    @if($latestRunningCampaign->budget_amount)
                                        <strong>₹{{ number_format((float)$latestRunningCampaign->budget_amount, 2) }}</strong> (₹{{ number_format($latestRunningCampaign->calculateDailyBudget(), 2) }}/d)
                                    @else
                                        <span style="color:#94a3b8;">No budget set</span>
                                    @endif
                                    <div style="font-size:11.5px; color:#64748b; margin-top:3px;">
                                        📅 {{ $latestRunningCampaign->start_date ? $latestRunningCampaign->start_date->format('d M Y') : 'Start' }} → {{ $latestRunningCampaign->end_date ? $latestRunningCampaign->end_date->format('d M Y') : 'Ongoing' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Customer Campaigns List Table in Tab --}}
                        <div style="font-size: 13px; font-weight: 900; color: #0f172a; text-transform: uppercase; letter-spacing: .05em; margin-bottom: 12px; margin-top: 24px;">
                            📋 Customer Campaigns Overview (Latest Extended Versions)
                        </div>
                        <div class="cc-table-wrap" style="overflow-x:auto; border-radius:14px; border:1px solid #e2e8f0;">
                            <table class="cc-table" style="width:100%; border-collapse:collapse; min-width:680px; font-size:13px;">
                                <thead>
                                    <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0;">
                                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:800; color:#475569; text-transform:uppercase;">Campaign</th>
                                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:800; color:#475569; text-transform:uppercase;">Platform & Account</th>
                                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:800; color:#475569; text-transform:uppercase;">Status</th>
                                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:800; color:#475569; text-transform:uppercase;">Budget</th>
                                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:800; color:#475569; text-transform:uppercase;">Dates</th>
                                        <th style="padding:12px 16px; text-align:right; font-size:11px; font-weight:800; color:#475569; text-transform:uppercase;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($latestActiveCampaigns as $cItem)
                                        <tr style="border-bottom:1px solid #f1f5f9;">
                                            <td style="padding:12px 16px; vertical-align:middle;">
                                                <div style="font-weight:800; color:#0f172a;">{{ $cItem->campaign_name }}</div>
                                                @if($cItem->extendedFrom)
                                                    <div style="font-size:11px; color:#7c3aed; font-weight:700;">
                                                        🔄 Extended from: {{ $cItem->extendedFrom->campaign_name }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td style="padding:12px 16px; vertical-align:middle;">
                                                <div style="font-weight:600; color:#334155;">{{ $cItem->platform ?: 'Meta / Google' }}</div>
                                                @if($cItem->ad_account_name)
                                                    <div style="font-size:11px; color:#64748b;">💼 {{ $cItem->ad_account_name }}</div>
                                                @endif
                                            </td>
                                            <td style="padding:12px 16px; vertical-align:middle;">
                                                @if($cItem->status === 'active')
                                                    <span class="ps-pill done">● Active</span>
                                                @elseif($cItem->status === 'paused')
                                                    <span class="ps-pill pending">❚❚ Paused</span>
                                                @elseif($cItem->status === 'stopped')
                                                    <span class="ps-pill hold">🛑 Stopped</span>
                                                @else
                                                    <span class="ps-pill">{{ ucfirst($cItem->status) }}</span>
                                                @endif
                                            </td>
                                            <td style="padding:12px 16px; vertical-align:middle;">
                                                @if($cItem->budget_amount)
                                                    <div style="font-weight:800; color:#0f172a;">₹{{ number_format((float)$cItem->budget_amount, 2) }}</div>
                                                    <div style="font-size:11px; color:#64748b;">(₹{{ number_format($cItem->calculateDailyBudget(), 2) }}/d)</div>
                                                @else
                                                    <span style="color:#94a3b8;">—</span>
                                                @endif
                                            </td>
                                            <td style="padding:12px 16px; vertical-align:middle; font-size:12px; color:#334155;">
                                                {{ $cItem->start_date ? $cItem->start_date->format('d M Y') : 'Start' }} → {{ $cItem->end_date ? $cItem->end_date->format('d M Y') : 'Ongoing' }}
                                            </td>
                                            <td style="padding:12px 16px; text-align:right; vertical-align:middle;">
                                                <button type="button" class="ps-btn ps-btn-primary" style="background:#ea580c; border-color:#ea580c; color:#fff; font-size:11.5px; padding:4px 10px; border-radius:8px;" onclick="openProjectExtendModal({{ $cItem->id }})">
                                                    🔄 Extend
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" style="text-align:center; padding:24px; color:#94a3b8;">No campaigns found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div style="text-align:center; padding:36px 16px; color:#64748b; font-size:13px;">
                            <div style="font-size:32px; margin-bottom:8px;">📢</div>
                            <div style="font-weight:800; color:#1e293b; font-size:16px;">No Campaigns Created Yet For This Customer</div>
                            <div style="font-size:13px; color:#94a3b8; margin-top:4px;">You can initialize and manage ad campaigns for this client directly.</div>
                            @if($lead?->id)
                                <div style="margin-top:16px;">
                                    <a href="{{ route('projects.campaigns.show', $lead->id) }}" class="ps-btn ps-btn-primary" style="background: linear-gradient(135deg,#fe5f04,#ea580c); border-color:#ea580c; color:#fff; font-size:13px; font-weight:800; padding:10px 20px; border-radius:12px;">
                                        + Create First Campaign in Campaigns Module
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        </section>
        @endif

        <section class="ps-tab-panel {{ $activeTab === 'approvals' ? 'is-active' : '' }}" data-tab-panel="approvals">
            <div class="ps-grid">
                <div class="ps-stack">
                    <section class="ps-card">
                        <div class="ps-card-head">
                            <div class="ps-card-title">OVP And Approval Inputs</div>
                            <div class="ps-card-sub">Details added during OVP and production approval stages</div>
                        </div>
                        <div class="ps-card-body">
                            <div class="ps-detail-grid">
                                {{--  <div class="ps-detail">
                                    <div class="ps-label">Welcome Call Date</div>
                                    <div class="ps-value">{{ optional($projectItem->welcome_call_date)->format('d M Y') ?: 'Not available' }}</div>
                                </div>
                                <div class="ps-detail">
                                    <div class="ps-label">Welcome Call Time</div>
                                    <div class="ps-value">{{ $projectItem->welcome_call_time ? \Illuminate\Support\Str::of((string) $projectItem->welcome_call_time)->substr(0, 5) : 'Not available' }}</div>
                                </div>  --}}
                                @forelse($customFormEntries as $entry)
                                    @php
                                        $entryLabel = data_get($entry, 'label') ?: \Illuminate\Support\Str::of((string) data_get($entry, 'field_name'))->replace('_', ' ')->title()->value();
                                        $entryType = strtolower((string) data_get($entry, 'type'));
                                        $entryValue = data_get($entry, 'value');
                                    @endphp
                                    <div class="ps-detail {{ $entryType === 'textarea' ? 'ps-full' : '' }}">
                                        <div class="ps-label">{{ $entryLabel }}</div>
                                        <div class="ps-value ps-value-soft">
                                            @if($entryType === 'file' && is_array($entryValue))
                                                @if(! empty($entryValue['url']))
                                                    <a class="ps-link" href="{{ $entryValue['url'] }}" target="_blank">{{ $entryValue['name'] ?? 'View attachment' }}</a>
                                                @else
                                                    {{ $entryValue['name'] ?? 'File uploaded' }}
                                                @endif
                                            @elseif(is_array($entryValue))
                                                {{ collect($entryValue)->filter(fn ($item) => filled($item))->implode(', ') ?: 'Not available' }}
                                            @elseif(filled($entryValue))
                                                {{ $entryValue }}
                                            @else
                                                Not available
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="ps-detail ps-full">
                                        <div class="ps-label">OVP Form Details</div>
                                        <div class="ps-text-block">No dynamic OVP form details available for this project.</div>
                                    </div>
                                @endforelse
                                @if(auth()->user()->canViewBudgetApprovalDetails() && $projectItem->lead_budget_amount)
                                    <div class="ps-detail">
                                        <div class="ps-label">Lead Budget Amount</div>
                                        <div class="ps-value" style="color: #166534;">₹{{ number_format($projectItem->lead_budget_amount, 2) }}</div>
                                    </div>
                                    <div class="ps-detail">
                                        <div class="ps-label">Budget Amount Type</div>
                                        <div class="ps-value">{{ $projectItem->budget_amount_type }}</div>
                                    </div>
                                @endif
                                <div class="ps-detail ps-full">
                                    <div class="ps-label">Production Approval Remarks</div>
                                    <div class="ps-text-block">{{ $projectItem->production_approval_remarks ?: 'No production approval remarks provided.' }}</div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <section class="ps-card">
                    <div class="ps-card-head">
                        <div class="ps-card-title">Approval Owners</div>
                        <div class="ps-card-sub">Reviewers and timestamps for approval stages</div>
                    </div>
                    <div class="ps-card-body">
                        <div class="ps-detail-grid">
                            <div class="ps-detail">
                                <div class="ps-label">OVP Approved By</div>
                                <div class="ps-value">{{ $projectItem->reviewedBy?->name ?: 'Not available' }}</div>
                            </div>
                            <div class="ps-detail">
                                <div class="ps-label">OVP Approved On</div>
                                <div class="ps-value">{{ optional($projectItem->reviewed_at)->format('d M Y h:i A') ?: 'Not available' }}</div>
                            </div>
                            <div class="ps-detail">
                                <div class="ps-label">Project Approved By</div>
                                <div class="ps-value">{{ $projectItem->productionApprovalReviewedBy?->name ?: 'Not available' }}</div>
                            </div>
                            <div class="ps-detail">
                                <div class="ps-label">Project Approved On</div>
                                <div class="ps-value">{{ optional($projectItem->production_approval_reviewed_at)->format('d M Y h:i A') ?: 'Not available' }}</div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </section>

        <section class="ps-tab-panel {{ $activeTab === 'allocation' ? 'is-active' : '' }}" data-tab-panel="allocation">
            <div class="ps-stack">
                <section class="ps-card">
                    <div class="ps-card-head">
                        <div class="ps-card-title">TL Allocation</div>
                        <div class="ps-card-sub">All department TLs are shown here. You can allocate this project to multiple TLs.</div>
                    </div>
                    <div class="ps-card-body">

                        @if($allocatedTlUsers->isNotEmpty())
                            <div class="ps-selected-list">
                                @foreach($allocatedTlUsers as $tlUser)
                                    <div class="ps-selected-chip">
                                        <div class="ps-allocate-name">{{ $tlUser->name }}</div>
                                        <div class="ps-allocate-sub">{{ $tlUser->department_label }} | {{ implode(', ', $tlUser->role_names) }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="ps-allocate-note">TL allocation has not been completed yet. You can select TLs from the dropdown below and allocate them directly.</div>
                        @endif
                            
                        @if($canAllocate)
                            <form method="POST" action="{{ route('projects.allocate', $projectItem) }}" id="tl-allocation-form">
                                @csrf
                                @if($tlUsers->isNotEmpty())
                                    <div class="ps-label" style="margin-bottom:8px;">Available TLs</div>
                                    <select name="tl_user_ids[]" class="ps-select select2 ps-tl-select" data-placeholder="Select TLs for allocation" multiple required>
                                        @foreach($tlUsers as $tlUser)
                                            <option
                                                value="{{ $tlUser->id }}"
                                                @selected(in_array($tlUser->id, old('tl_user_ids', []), true))
                                            >
                                                {{ $tlUser->name }} | {{ $tlUser->department_label }} | {{ implode(', ', $tlUser->role_names) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="ps-select-help">
                                        You can search and select multiple TLs from all departments here.
                                    </div>
                                @else
                                    <div class="ps-allocate-note">No TL users found right now. Create or assign TL role users to make them available for allocation.</div>
                                @endif

                                @error('tl_user_ids')
                                    <div class="ps-allocate-note" style="color:#b91c1c;">{{ $message }}</div>
                                @enderror
                                @error('tl_user_ids.*')
                                    <div class="ps-allocate-note" style="color:#b91c1c;">{{ $message }}</div>
                                @enderror

                                @if($tlUsers->isNotEmpty())
                                    <div class="ps-actions" style="margin-top:16px;">
                                        <button type="submit" class="ps-btn ps-btn-primary">Allocate Selected TLs</button>
                                    </div>
                                @endif
                            </form>
                        @endif
                    </div>
                </section>

                @if($canAllocateEmployees || $isAssignedTl || $allocatedEmployees->isNotEmpty() || auth()->user()?->isDesigningTl() || auth()->user()?->hasAdminLikeRole())
                    <section class="ps-card">
                        <div class="ps-card-head">
                            <div class="ps-card-title">Employee Allocation</div>
                            <div class="ps-card-sub">Each allocated TL's team status and selected employees are shown here.</div>
                        </div>
                        <div class="ps-card-body">
                            @if($tlAllocationSummaries->isNotEmpty())
                                <div class="ps-allocation-group">
                                    @foreach($tlAllocationSummaries as $tlAllocation)
                                        @php
                                            $allocationDone = strtolower($tlAllocation->status) === 'allocated';
                                        @endphp
                                        <div class="ps-allocation-card">
                                            <div class="ps-allocation-head">
                                                <div>
                                                    <div class="ps-allocate-name">{{ $tlAllocation->tl_user?->name ?: 'Unknown TL' }}</div>
                                                    <div class="ps-allocate-sub">
                                                        {{ $tlAllocation->tl_user?->department_label ?: 'Department not available' }}
                                                        @if(! empty($tlAllocation->tl_user?->role_names))
                                                            | {{ implode(', ', $tlAllocation->tl_user->role_names) }}
                                                        @endif
                                                    </div>
                                                </div>
                                                <span class="ps-pill {{ $allocationDone ? 'done' : 'pending' }}">{{ str_replace('_', ' ', $tlAllocation->status) }}</span>
                                            </div>
                                            <div class="ps-allocation-meta">
                                                Allocated By: {{ $tlAllocation->allocated_by_name }}<br>
                                                Allocated On: {{ optional($tlAllocation->allocated_at)->format('d M Y h:i A') ?: 'Pending' }}
                                            </div>

                                            @if($tlAllocation->employees->isNotEmpty())
                                                <div class="ps-allocation-team">
                                                    @foreach($tlAllocation->employees as $employee)
                                                        <div class="ps-selected-chip team">
                                                            <div class="ps-allocate-name">{{ $employee->name }}</div>
                                                            <div class="ps-allocate-sub">{{ $employee->department_label }} | {{ implode(', ', $employee->role_names) }}</div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div class="ps-allocate-note">This TL has not allocated team members yet.</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="ps-allocate-note">Employee allocation is pending for this project. Select one or more mapped employees below and allocate them directly.</div>
                            @endif

                            @if($canAllocateEmployees)
                                <form method="POST" action="{{ route('projects.employee-allocate', $projectItem) }}" id="employee-allocation-form">
                                    @csrf
                                    @if($teamMembers->isNotEmpty())
                                        <div class="ps-label" style="margin:16px 0 8px;">Mapped Employees</div>
                                        <select name="employee_user_ids[]" class="ps-select select2 ps-employee-select" data-placeholder="Select employees for this project" multiple required>
                                            @foreach($teamMembers as $teamMember)
                                                <option
                                                    value="{{ $teamMember->id }}"
                                                    @selected(in_array($teamMember->id, old('employee_user_ids', $allocatedEmployees->pluck('id')->all()), true))
                                                >
                                                    {{ $teamMember->name }} | {{ $teamMember->department_label }} | {{ implode(', ', $teamMember->role_names) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="ps-select-help">
                                            Mapped employees and the logged-in TL are shown here. You can search, allocate, or reallocate multiple users at once.
                                        </div>
                                    @else
                                        <div class="ps-allocate-note">No mapped employees were found under this TL right now.</div>
                                    @endif

                                    @error('employee_user_ids')
                                        <div class="ps-allocate-note" style="color:#b91c1c;">{{ $message }}</div>
                                    @enderror
                                    @error('employee_user_ids.*')
                                        <div class="ps-allocate-note" style="color:#b91c1c;">{{ $message }}</div>
                                    @enderror

                                    @if($teamMembers->isNotEmpty())
                                        <div class="ps-actions" style="margin-top:16px;">
                                            <button type="submit" class="ps-btn ps-btn-primary">{{ $allocatedEmployees->isNotEmpty() ? 'Reallocate Employees' : 'Allocate Selected Employees' }}</button>
                                        </div>
                                    @endif
                                </form>
                            @endif
                        </div>
                    </section>
                @endif
            </div>
        </section>

        @if(auth()->user()?->allowsProductionUpdates())
        <section class="ps-tab-panel {{ $activeTab === 'updates' ? 'is-active' : '' }}" data-tab-panel="updates">
            <section class="ps-card">
                <div class="ps-card-head">
                    <div class="ps-card-title">Production Updates</div>
                    <div class="ps-card-sub">Track production movement, weekly summaries, and meeting decisions in one clean timeline.</div>
                </div>
                <div class="ps-card-body">
                    <div class="ps-update-toolbar">
                        <div class="ps-update-composer">
                            <div class="ps-update-composer-copy">Latest update appears first. Use filters to quickly jump between production, meeting, and weekly notes.</div>
                        </div>
                        <button type="button" class="ps-btn ps-btn-primary" data-open-update-modal>Add New Update</button>
                    </div>

                    <div class="ps-update-overview">
                        @if(auth()->user()->canViewBudgetApprovalDetails() && $projectItem->lead_budget_amount)
                            <div class="ps-update-overview-card" style="--update-accent:#16a34a; background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 1.5px solid #86efac;">
                                <div class="ps-update-overview-label" style="color: #166534; font-weight: 800; font-size: 11px; text-transform: uppercase;">💰 Lead Budget Amount</div>
                                <div class="ps-update-overview-value" style="color: #15803d; font-size: 20px; font-weight: 900;">
                                    ₹{{ number_format($projectItem->lead_budget_amount, 2) }}
                                    @if($projectItem->budget_amount_type)
                                        <span style="font-size: 12px; font-weight: 700; color: #166534;">({{ $projectItem->budget_amount_type }})</span>
                                    @endif
                                </div>
                            </div>
                        @endif
                        @foreach($updateTypeMeta as $typeKey => $typeMeta)
                            <div class="ps-update-overview-card" style="--update-accent:{{ $typeMeta['accent'] }};">
                                <div class="ps-update-overview-label">{{ $typeMeta['label'] }}</div>
                                <div class="ps-update-overview-value">{{ (int) ($projectUpdateCounts[$typeKey] ?? 0) }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="ps-update-filter-shell">
                        <form method="GET" action="{{ route('projects.show', $projectItem) }}" class="ps-update-filters">
                            <input type="hidden" name="tab" value="updates">
                            <div class="ps-filter-group">
                                <label class="ps-label">Filter By Type</label>
                                <select name="update_type" class="ps-input">
                                    <option value="">All Types</option>
                                    <option value="production_update" @selected($selectedUpdateType === 'production_update')>Production Update</option>
                                    <option value="welcome_call_update" @selected($selectedUpdateType === 'welcome_call_update')>Welcome Call Update</option>
                                    <option value="meeting_update" @selected($selectedUpdateType === 'meeting_update')>Meeting Update</option>
                                    <option value="weekly_update" @selected($selectedUpdateType === 'weekly_update')>Weekly Update</option>
                                    <option value="timesheet" @selected($selectedUpdateType === 'timesheet')>Timesheet</option>
                                </select>
                            </div>
                            <div class="ps-filter-group">
                                <label class="ps-label">Filter By Date</label>
                                <input type="date" name="update_date" value="{{ $selectedUpdateDate }}" class="ps-input">
                            </div>
                            <div class="ps-filter-actions">
                                <button type="submit" class="ps-btn ps-btn-primary">Apply Filter</button>
                                <a href="{{ route('projects.show', ['productionInitiation' => $projectItem, 'tab' => 'updates']) }}" class="ps-btn">Reset</a>
                            </div>
                        </form>
                    </div>

                    @if($projectUpdates->isNotEmpty())
                        <div class="ps-update-list">
                            @foreach($projectUpdates as $update)
                                @php
                                    $typeMeta = $updateTypeMeta[$update->type] ?? [
                                        'label' => str_replace('_', ' ', (string) $update->type),
                                        'title' => 'Project Update',
                                        'accent' => '#2563eb',
                                        'soft_bg' => '#eff6ff',
                                        'soft_border' => '#bfdbfe',
                                        'soft_text' => '#1d4ed8',
                                    ];
                                    $isLifecycleUpdate = str_contains((string)$update->content, 'Production Initiation')
                                        || str_contains((string)$update->content, 'OVP Review')
                                        || str_contains((string)$update->content, 'Production Approval')
                                        || str_contains((string)$update->content, 'Team Lead Allocation')
                                        || str_contains((string)$update->content, 'Team Member Allocation')
                                        || str_contains((string)$update->content, 'OVP Executive Allocation')
                                        || str_contains((string)$update->content, 'Welcome Call Completed');
                                @endphp
                                <article class="ps-update-item" style="--update-accent:{{ $typeMeta['accent'] }};">
                                    <div class="ps-update-head">
                                        <div>
                                            <span
                                                class="ps-update-type"
                                                style="--type-soft-bg:{{ $typeMeta['soft_bg'] }}; --type-soft-border:{{ $typeMeta['soft_border'] }}; --type-soft-text:{{ $typeMeta['soft_text'] }};"
                                            >
                                                {{ $typeMeta['label'] }}
                                            </span>
                                            @if(!empty($typeMeta['title']))
                                                <div class="ps-update-title">{{ $typeMeta['title'] }}</div>
                                            @endif
                                        </div>
                                        @if(!$isLifecycleUpdate)
                                            <div class="ps-update-meta">
                                                Added By: {{ $update->createdBy?->name ?: 'Unknown user' }}<br>
                                                Added On: {{ optional($update->created_at)->format('d M Y h:i A') }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="ps-update-content">
                                        {!! $update->content !!}
                                        @if(auth()->user()->canViewBudgetApprovalDetails() && $projectItem->lead_budget_amount && (str_contains((string)$update->content, 'Production Approval') || str_contains((string)$update->content, 'Production Initiation')))
                                            <div style="margin-top: 10px; padding: 8px 12px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; display: inline-flex; align-items: center; gap: 8px;">
                                                <span style="font-size: 11px; font-weight: 800; color: #166534; text-transform: uppercase;">💰 Lead Budget:</span>
                                                <span style="font-size: 13px; font-weight: 800; color: #15803d;">₹{{ number_format($projectItem->lead_budget_amount, 2) }}</span>
                                                @if($projectItem->budget_amount_type)
                                                    <span style="font-size: 11px; font-weight: 700; color: #166534;">({{ $projectItem->budget_amount_type }})</span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="ps-update-empty">No production updates are available for the selected filters.</div>
                    @endif
                </div>
            </section>
        </section>
        @endif

        <section class="ps-tab-panel {{ $activeTab === 'timeline' ? 'is-active' : '' }}" data-tab-panel="timeline">
            <section class="ps-card">
                <div class="ps-card-head">
                    <div class="ps-card-title">Process Timeline</div>
                    <div class="ps-card-sub">Who handled each stage with date and time</div>
                </div>
                <div class="ps-card-body">
                    <div class="ps-timeline">
                        <div class="ps-timeline-item" style="--timeline-color:#2563eb;">
                            <div class="ps-timeline-title">Project Initiated</div>
                            <div class="ps-timeline-sub">Initial project request creation</div>
                            <div class="ps-timeline-meta">
                                Initiated By: {{ $projectItem->initiatedBy?->name ?: 'Not available' }}<br>
                                Initiated On: {{ optional($projectItem->created_at)->format('d M Y h:i A') ?: 'Not available' }}
                            </div>
                        </div>

                        <div class="ps-timeline-item" style="--timeline-color:#0f766e;">
                            <div class="ps-timeline-title">OVP Approval</div>
                            <div class="ps-timeline-sub">OVP review and confirmation</div>
                            <div class="ps-timeline-meta">
                                OVP Approved By: {{ $projectItem->reviewedBy?->name ?: 'Not available' }}<br>
                                OVP Approved On: {{ optional($projectItem->reviewed_at)->format('d M Y h:i A') ?: 'Not available' }}
                            </div>
                        </div>

                        <div class="ps-timeline-item" style="--timeline-color:#7c3aed;">
                            <div class="ps-timeline-title">Project Approval</div>
                            <div class="ps-timeline-sub">Production approval stage action</div>
                            <div class="ps-timeline-meta">
                                Approved By: {{ $projectItem->productionApprovalReviewedBy?->name ?: 'Not available' }}<br>
                                Approved On: {{ optional($projectItem->production_approval_reviewed_at)->format('d M Y h:i A') ?: 'Not available' }}
                            </div>
                        </div>

                        <div class="ps-timeline-item" style="--timeline-color:#166534;">
                            <div class="ps-timeline-title">TL Allocation</div>
                            <div class="ps-timeline-sub">Latest TL allocation ownership status</div>
                            <div class="ps-timeline-meta">
                                Current Status: {{ str_replace('_', ' ', (string) $projectItem->project_allocation_status) ?: 'Not available' }}<br>
                                Allocated By: {{ $projectItem->projectAllocatedBy?->name ?: 'Pending' }}<br>
                                Allocated On: {{ optional($projectItem->project_allocated_at)->format('d M Y h:i A') ?: 'Pending' }}
                            </div>
                        </div>

                        <div class="ps-timeline-item" style="--timeline-color:#ea580c;">
                            <div class="ps-timeline-title">Employee Allocation</div>
                            <div class="ps-timeline-sub">Mapped employee assignment for execution</div>
                            <div class="ps-timeline-meta">
                                Employee Allocation Status: {{ str_replace('_', ' ', $currentTeamStatus) ?: 'Pending' }}<br>
                                Allocated By: {{ $currentTeamAllocatedByName }}<br>
                                Allocated On: {{ optional($currentTeamAllocatedAt)->format('d M Y h:i A') ?: 'Pending' }}<br>
                                Team Members:
                                {{ $allocatedEmployees->isNotEmpty() ? $allocatedEmployees->pluck('name')->implode(', ') : 'Pending' }}
                            </div>
                        </div>

                        @foreach(($projectItem->projectUpdates ?? collect())->where('type', 'schedule_history')->sortBy('created_at') as $historyUpdate)
                            <div class="ps-timeline-item" style="--timeline-color:#b91c1c;">
                                <div class="ps-timeline-title">Schedule & Status Changed</div>
                                <div class="ps-timeline-sub">Project delivery date and status update history</div>
                                <div class="ps-timeline-meta">
                                    Changed By: {{ $historyUpdate->createdBy?->name ?: 'System' }}<br>
                                    Changed On: {{ optional($historyUpdate->created_at)->format('d M Y h:i A') }}<br>
                                    <div style="margin-top: 8px; padding: 10px; background: #fff5f5; border: 1px solid #fecaca; border-radius: 8px; font-size: 13px; color: #7f1d1d; line-height: 1.5;">
                                        {!! $historyUpdate->content !!}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </section>

        <section class="ps-tab-panel {{ $activeTab === 'tasks' ? 'is-active' : '' }}" data-tab-panel="tasks">
            @php
                $psTasks = $projectTasks ?? collect();
                $psKanbanStatuses = $kanbanStatuses ?? collect([
                    (object) ['slug' => 'pending', 'name' => 'Pending', 'color' => '#ea580c'],
                    (object) ['slug' => 'in_progress', 'name' => 'In Progress', 'color' => '#2563eb'],
                    (object) ['slug' => 'completed', 'name' => 'Completed', 'color' => '#16a34a'],
                ]);
                $psStatusMap = $psKanbanStatuses->keyBy('slug');
                $psValidSlugs = $psKanbanStatuses->pluck('slug')->all();
                $psTasksByStatus = $psTasks->groupBy(function ($t) use ($psValidSlugs) {
                    $st = strtolower((string) ($t->status ?? 'pending'));
                    return in_array($st, $psValidSlugs, true) ? $st : 'pending';
                });
                $canEditProjectTasks = auth()->user()?->can('tasks.edit');
                $canManageKanban = $canEditProjectTasks || auth()->user()?->hasAdminLikeRole() || auth()->user()?->hasTlLikeRole();
                $psPalette = ['#ea580c', '#2563eb', '#16a34a', '#7c3aed', '#db2777', '#0891b2', '#d97706', '#dc2626', '#4f46e5', '#475569'];
                $isAdminLikeUser = auth()->user()?->hasAdminLikeRole();
            @endphp
            <section class="ps-card">
                <div class="ps-card-head" style="display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap;">
                    <div>
                        <div class="ps-card-title">Project Tasks</div>
                        <div class="ps-card-sub">Tasks allocated against this project ({{ $psTasks->count() }} total).</div>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <button type="button" class="ps-btn" id="psTaskNoticeBtn" title="Daily Task Submission Policy" style="padding:8px 12px; font-size:12px;">
                            <i class="bi bi-bell"></i>
                            <span>Task Notice</span>
                            <span style="padding:2px 7px; border-radius:999px; background:#fff7ed; color:#ea580c; border:1px solid #fed7aa; font-size:10px; font-weight:800;">11 AM Rule</span>
                        </button>

                        @can('tasks.create')
                            @if($isTaskCreationAllowed ?? false)
                                <a href="{{ route('projects.tasks.create') }}" class="ps-btn ps-btn-primary" id="psAddTaskBtn" title="Add Task (Allowed until 11:00 AM)" style="padding:8px 14px; font-size:12.5px;">
                                    <i class="bi bi-plus-lg"></i>
                                    <span>Add Task</span>
                                </a>
                                <button type="button" class="ps-btn" id="psSupportTaskBtn" onclick="openPsSupportTaskModal()" title="Add Support Task for team members" style="padding:8px 12px; font-size:12.5px;">
                                    <i class="bi bi-plus-lg"></i>
                                    <span>+ Support Task</span>
                                </button>
                            @else
                                <button type="button" class="ps-btn ps-btn-primary" id="psAddTaskBtn" onclick="openPsSupportTaskModal()" title="Add Support Task (Daily task creation closed at 11:00 AM)" style="padding:8px 14px; font-size:12.5px;">
                                    <i class="bi bi-plus-lg"></i>
                                    <span>Add Support Task</span>
                                </button>
                            @endif
                        @endcan

                        @if($psTasks->isNotEmpty())
                            <div class="ps-task-view-toggle" role="group" aria-label="Task view mode">
                                <button type="button" class="ps-task-view-btn is-active" data-ps-task-view="table" aria-pressed="true" title="Table View">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="3" y1="15" x2="21" y2="15"></line><line x1="9" y1="9" x2="9" y2="21"></line></svg>
                                    <span>Table</span>
                                </button>
                                <button type="button" class="ps-task-view-btn" data-ps-task-view="kanban" aria-pressed="false" title="Kanban View">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line><line x1="15" y1="3" x2="15" y2="21"></line></svg>
                                    <span>Kanban</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                @if($psTasks->isNotEmpty())
                    {{-- Table View (Default) --}}
                    <div id="psTaskTableView" class="ps-task-table-wrap">
                        <table class="ps-task-table">
                            <thead>
                                <tr>
                                    <th style="width:120px;">Date</th>
                                    <th style="width:190px;">Assigned To</th>
                                    <th>Task Description</th>
                                    <th style="width:160px;">Status</th>
                                    <th style="width:160px;">Assigned By</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($psTasks as $pTask)
                                    @php
                                        $tStatus = strtolower((string) ($pTask->status ?? 'pending'));
                                        $stObj = $psStatusMap->get($tStatus);
                                        $stColor = $stObj->color ?? '#ea580c';
                                        $stName = $stObj->name ?? ucfirst(str_replace('_', ' ', $tStatus));
                                        $canEditThisTask = $canEditProjectTasks && ($isAdminLikeUser || $pTask->assigned_to === auth()->id() || $pTask->created_by === auth()->id());
                                        $attList = $pTask->attachment_list ?? [];
                                    @endphp
                                    <tr data-ps-task-row="{{ $pTask->id }}">
                                        <td>
                                            <div style="font-weight:800; color:#0f172a;">{{ optional($pTask->task_date)->format('d M Y') ?: 'N/A' }}</div>
                                            <div style="font-size:11px; color:#64748b;">{{ optional($pTask->task_date)->format('l') }}</div>
                                        </td>
                                        <td>
                                            <div style="display:flex; align-items:center; gap:8px;">
                                                <div style="width:30px; height:30px; border-radius:8px; background:#fff7ed; border:1px solid #fed7aa; color:#ea580c; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:11px; flex-shrink:0;">
                                                    {{ strtoupper(substr($pTask->assignedUser?->name ?: 'U', 0, 2)) }}
                                                </div>
                                                <div>
                                                    <div style="font-weight:800; color:#0f172a;">{{ $pTask->assignedUser?->name ?: 'Unassigned' }}</div>
                                                    <div style="font-size:11px; color:#64748b;">{{ $pTask->assignedUser?->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-bottom:4px;">
                                                @if(($pTask->task_type ?? '') === 'support')
                                                    <span class="ps-task-badge" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; font-size:10px; padding:2px 8px;">Support</span>
                                                @endif
                                                @if(!empty($attList))
                                                    <span class="ps-task-badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:10px; padding:2px 8px;">📎 {{ count($attList) }}</span>
                                                @endif
                                            </div>
                                            <div style="white-space:pre-wrap; line-height:1.5; color:#334155;">{{ $pTask->task_description }}</div>
                                            @if(!empty($attList))
                                                <div style="display:flex; flex-wrap:wrap; gap:6px; margin-top:8px;">
                                                    @foreach($attList as $att)
                                                        <a href="{{ $att['url'] }}" target="_blank" style="font-size:11px; font-weight:700; color:#2563eb; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:3px 8px; text-decoration:none;">
                                                            {{ $att['name'] }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="ps-task-badge" style="background:color-mix(in srgb, {{ $stColor }} 12%, #ffffff); color:{{ $stColor }}; border:1px solid color-mix(in srgb, {{ $stColor }} 30%, #ffffff);">
                                                {{ $stName }}
                                            </span>
                                        </td>
                                        <td>
                                            <div style="font-size:12px; font-weight:700; color:#334155;">{{ $pTask->creator?->name ?: 'System' }}</div>
                                            <div style="font-size:11px; color:#64748b;">{{ optional($pTask->created_at)->format('d M, h:i A') }}</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Kanban View --}}
                    <div id="psTaskKanbanView"
                         class="ps-task-kanban"
                         data-project-id="{{ $projectItem->id }}"
                         data-reorder-url="{{ route('projects.tasks.statuses.reorder') }}"
                         aria-label="Project Tasks Kanban">
                        @foreach($psKanbanStatuses as $kSt)
                            @php
                                $kSlug = $kSt->slug;
                                $kColor = $kSt->color ?: '#ea580c';
                                $kColTasks = $psTasksByStatus->get($kSlug, collect());
                            @endphp
                            <div class="ps-task-kcol"
                                 data-ps-kcol="{{ $kSlug }}"
                                 data-status-id="{{ $kSt->id ?? '' }}"
                                 data-is-default="{{ !empty($kSt->is_default) ? '1' : '0' }}"
                                 style="--col-color: {{ $kColor }};">
                                <div class="ps-task-kcol-head" @if($canManageKanban && !empty($kSt->id)) draggable="true" title="Drag column to reorder" @endif>
                                    <div class="ps-task-kcol-title">
                                        @if($canManageKanban && !empty($kSt->id))
                                            <span class="ps-task-kgrip" aria-hidden="true">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.8"/><circle cx="15" cy="6" r="1.8"/><circle cx="9" cy="12" r="1.8"/><circle cx="15" cy="12" r="1.8"/><circle cx="9" cy="18" r="1.8"/><circle cx="15" cy="18" r="1.8"/></svg>
                                            </span>
                                        @endif
                                        <span class="ps-task-kdot"></span>
                                        <span>{{ $kSt->name }}</span>
                                    </div>
                                    <div class="ps-task-kcol-actions">
                                        <span class="ps-task-kcount" data-ps-kcount="{{ $kSlug }}">{{ $kColTasks->count() }}</span>
                                        @if($canManageKanban && !empty($kSt->id))
                                            <button type="button" class="ps-task-kcolor-btn" data-ps-open-color-popover title="Change column color" aria-label="Change column color">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                                            </button>
                                            @if(empty($kSt->is_default))
                                                <button type="button" class="ps-task-kdel-btn" data-ps-delete-kanban-status title="Delete status" aria-label="Delete status">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
                                                </button>
                                            @endif
                                            <div class="ps-task-color-popover" data-ps-color-popover data-update-url="{{ route('projects.tasks.statuses.update', $kSt->id) }}">
                                                <div class="ps-task-color-grid">
                                                    @foreach($psPalette as $hex)
                                                        <button type="button"
                                                                class="ps-task-color-swatch {{ strtolower($kColor) === strtolower($hex) ? 'is-selected' : '' }}"
                                                                data-ps-pick-color="{{ $hex }}"
                                                                style="background:{{ $hex }};"
                                                                title="{{ $hex }}"></button>
                                                    @endforeach
                                                </div>
                                                <div class="ps-task-color-custom">
                                                    <span>Custom</span>
                                                    <input type="color" class="ps-task-color-native" data-ps-native-color value="{{ $kColor }}">
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="ps-task-kcol-body" data-ps-kdropzone="{{ $kSlug }}">
                                    @forelse($kColTasks as $pTask)
                                        @php
                                            $canEditThisTask = $canEditProjectTasks && ($isAdminLikeUser || $pTask->assigned_to === auth()->id() || $pTask->created_by === auth()->id());
                                            $assigneeName = $pTask->assignedUser?->name ?: 'Unassigned';
                                            $attCount = is_array($pTask->attachments) ? count($pTask->attachments) : 0;
                                        @endphp
                                        <div class="ps-task-kcard"
                                             data-ps-kcard
                                             data-task-id="{{ $pTask->id }}"
                                             data-status="{{ $kSlug }}"
                                             data-update-url="{{ route('projects.tasks.update-status', $pTask->id) }}"
                                             @if($canEditThisTask) draggable="true" @endif>
                                            <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                                                <span style="font-size:11px; font-weight:800; color:#64748b;">{{ optional($pTask->task_date)->format('d M Y') ?: 'N/A' }}</span>
                                                <div style="display:flex; align-items:center; gap:4px;">
                                                    @if(($pTask->task_type ?? '') === 'support')
                                                        <span class="ps-task-badge" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; font-size:10px; padding:2px 7px;">Support</span>
                                                    @endif
                                                    @if($attCount > 0)
                                                        <span class="ps-task-badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:10px; padding:2px 7px;">📎 {{ $attCount }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="ps-task-kdesc">{{ $pTask->task_description }}</div>
                                            <div class="ps-task-kfoot">
                                                <div style="display:flex; align-items:center; gap:7px; min-width:0;">
                                                    <div style="width:26px; height:26px; border-radius:7px; background:#fff7ed; border:1px solid #fed7aa; color:#ea580c; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:10px; flex-shrink:0;">
                                                        {{ strtoupper(substr($assigneeName, 0, 2)) }}
                                                    </div>
                                                    <span style="font-size:11.5px; font-weight:800; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $assigneeName }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="ps-task-kempty">No {{ strtolower($kSt->name) }} tasks</div>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach

                        @if($canManageKanban)
                            <div class="ps-task-kadd-col" id="psKanbanAddCol">
                                <button type="button" class="ps-task-kadd-trigger" id="psKanbanAddTrigger">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                    <span>Add Status</span>
                                </button>
                                <form class="ps-task-kadd-form" id="psKanbanAddForm" data-store-url="{{ route('projects.tasks.statuses.store') }}">
                                    <div style="font-size:13px; font-weight:900; color:#0f172a;">New Project Status</div>
                                    <div>
                                        <label class="ps-label" for="psNewStatusName" style="display:block; margin-bottom:5px;">Status Name</label>
                                        <input type="text" id="psNewStatusName" class="ps-task-kinput" placeholder="e.g. Testing, Client Review" maxlength="60" required>
                                    </div>
                                    <div>
                                        <span class="ps-label" style="display:block; margin-bottom:6px;">Column Color</span>
                                        <div class="ps-task-color-grid" style="margin-bottom:6px;">
                                            @foreach($psPalette as $hex)
                                                <button type="button"
                                                        class="ps-task-color-swatch {{ $hex === '#7c3aed' ? 'is-selected' : '' }}"
                                                        data-ps-new-color="{{ $hex }}"
                                                        style="background:{{ $hex }};"
                                                        title="{{ $hex }}"></button>
                                            @endforeach
                                        </div>
                                        <div class="ps-task-color-custom">
                                            <span>Custom Hex</span>
                                            <input type="color" id="psNewStatusColor" class="ps-task-color-native" value="#7c3aed">
                                        </div>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:8px; justify-content:flex-end; margin-top:4px;">
                                        <button type="button" class="ps-btn" id="psKanbanAddCancel" style="padding:6px 12px; font-size:12px;">Cancel</button>
                                        <button type="submit" class="ps-btn ps-btn-primary" id="psKanbanAddSubmit" style="padding:7px 14px; font-size:12px;">Add Status</button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                @else
                    <div style="padding:46px 20px; text-align:center; color:#64748b; font-size:13px;">
                        <div style="font-weight:800; font-size:15px; color:#1e293b; margin-bottom:4px;">No Tasks Found</div>
                        <div>No tasks have been allocated against this project yet.</div>
                        @can('tasks.create')
                            <div style="margin-top:14px; display:flex; align-items:center; justify-content:center; gap:10px; flex-wrap:wrap;">
                                @if($isTaskCreationAllowed ?? false)
                                    <a href="{{ route('projects.tasks.create') }}" class="ps-btn ps-btn-primary" id="psEmptyAddTaskBtn">
                                        <i class="bi bi-plus-lg"></i> Add Task
                                    </a>
                                @else
                                    <button type="button" class="ps-btn ps-btn-primary" id="psEmptyAddTaskBtn" onclick="openPsSupportTaskModal()">
                                        <i class="bi bi-plus-lg"></i> Add Support Task
                                    </button>
                                @endif
                            </div>
                        @endcan
                    </div>
                @endif
            </section>
            <div id="psTaskToast" class="ps-task-toast" role="status" aria-live="polite"></div>
        </section>

        {{-- 11 AM Policy Modal --}}
        <div id="ps-policy-modal-overlay" class="ps-modal-overlay" onclick="hidePsPolicyModal()"></div>
        <div id="ps-policy-modal" class="ps-modal" style="max-width: 540px; width: calc(100vw - 32px);" role="dialog" aria-modal="true" aria-labelledby="psPolicyModalTitle">
            <div class="ps-modal-head">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:40px; height:40px; border-radius:10px; background:#fff7ed; border:1px solid #fed7aa; display:flex; align-items:center; justify-content:center; color:#ea580c; flex-shrink:0;">
                        <i class="bi bi-bell" style="font-size:18px;"></i>
                    </div>
                    <div>
                        <div class="ps-card-title" id="psPolicyModalTitle">Daily Task Update Policy</div>
                        <div class="ps-card-sub">Daily Cutoff: 11:00 AM IST</div>
                    </div>
                </div>
                <button type="button" class="ps-modal-close" onclick="hidePsPolicyModal()" aria-label="Close modal">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="ps-modal-body" style="display:grid; gap:16px;">
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px;">
                    <div style="font-size:13px; font-weight:800; color:#0f172a; margin-bottom:8px;">Policy Guidelines:</div>
                    <ul style="margin:0; padding-left:18px; font-size:13px; color:#334155; line-height:1.7;">
                        <li>Daily tasks must be added and allocated <strong>before 11:00 AM</strong> every day.</li>
                        <li>The <strong>Add Task</strong> button is enabled until <strong>11:00 AM IST</strong>.</li>
                        <li>After <strong>11:00 AM</strong>, daily task creation is closed for the day.</li>
                        <li><strong>Support Tasks</strong> can still be added and allocated to team members at any time.</li>
                    </ul>
                </div>
                <div id="psPolicyStatusBox" style="display:flex; align-items:center; justify-content:space-between; padding:12px 16px; background:{{ ($isTaskCreationAllowed ?? false) ? '#f0fdf4' : '#fff7ed' }}; border:1px solid {{ ($isTaskCreationAllowed ?? false) ? '#bbf7d0' : '#fed7aa' }}; border-radius:10px; font-size:13px; font-weight:700;">
                    <span style="color:#475569;">Current Status:</span>
                    <span id="psPolicyStatusBadge" style="color:{{ ($isTaskCreationAllowed ?? false) ? '#15803d' : '#c2410c' }}; font-weight:800;">
                        {{ ($isTaskCreationAllowed ?? false) ? 'Open (Until 11:00 AM IST)' : 'Closed for Today (Support Tasks Allowed)' }}
                    </span>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; align-items:center;">
                    <button type="button" class="ps-btn" onclick="hidePsPolicyModal()">Close</button>
                    @can('tasks.create')
                        <button type="button" class="ps-btn ps-btn-primary" onclick="hidePsPolicyModal(); openPsSupportTaskModal();">
                            <i class="bi bi-plus-lg"></i> Add Support Task
                        </button>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Support Task Modal (Project Scoped) --}}
        @can('tasks.create')
        <div id="ps-support-task-overlay" class="ps-modal-overlay" onclick="closePsSupportTaskModal()"></div>
        <div id="ps-support-task-modal" class="ps-modal" style="max-width: 640px; width: calc(100vw - 32px);" role="dialog" aria-modal="true" aria-labelledby="psSupportModalTitle">
            <div class="ps-modal-head">
                <div>
                    <div class="ps-card-title" id="psSupportModalTitle">Add Support Task</div>
                    <div class="ps-card-sub">Create and assign a support task for <strong>{{ $projectItem->product_name }}</strong>.</div>
                </div>
                <button type="button" class="ps-modal-close" onclick="closePsSupportTaskModal()" aria-label="Close modal">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="ps-modal-body">
                <form id="psSupportTaskForm" method="POST" action="{{ route('projects.tasks.support-task.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="production_initiation_id" value="{{ $projectItem->id }}">
                    <div style="display:grid; gap:14px;">
                        <div>
                            <label class="ps-label" for="psSupportAssignees" style="display:block; margin-bottom:6px;">Assign To Team Member(s) <span style="color:#dc2626;">*</span></label>
                            <select id="psSupportAssignees" name="assigned_to_user_ids[]" class="ps-select select2" multiple required data-placeholder="Select team members" style="width:100%;">
                                @foreach(($supportTaskMembers ?? collect()) as $stMember)
                                    <option value="{{ $stMember->id }}">{{ $stMember->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
                                <label class="ps-label" for="psSupportTaskDesc">Task Description <span style="color:#dc2626;">*</span></label>
                                <span id="psSupportCharCount" style="font-size:11px; font-weight:700; color:#64748b;">0 / 40 min chars</span>
                            </div>
                            <textarea id="psSupportTaskDesc"
                                      name="task_description"
                                      rows="4"
                                      required
                                      minlength="40"
                                      placeholder="Describe the support task clearly (minimum 40 characters)..."
                                      class="ps-task-kinput"
                                      style="padding:10px 12px; resize:vertical;"></textarea>
                        </div>
                        <div>
                            <label class="ps-label" for="psSupportAttachments" style="display:block; margin-bottom:6px;">Attachments (Optional, Max 25 MB each)</label>
                            <input type="file" id="psSupportAttachments" name="attachments[]" multiple class="ps-task-kinput" style="padding:8px 10px;">
                        </div>
                        <div id="psSupportFormError" style="display:none; padding:10px 12px; border-radius:10px; background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; font-size:12.5px; font-weight:700;"></div>
                    </div>
                    <div class="ps-actions" style="margin-top:18px; justify-content:flex-end;">
                        <button type="button" class="ps-btn" onclick="closePsSupportTaskModal()">Cancel</button>
                        <button type="submit" class="ps-btn ps-btn-primary" id="psSupportSubmitBtn">
                            <i class="bi bi-check2-circle"></i> <span>Create Support Task</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcan

        <section class="ps-tab-panel {{ $activeTab === 'documents' ? 'is-active' : '' }}" data-tab-panel="documents">
            @php
                $docList = $projectDocuments ?? collect();
            @endphp
            <div class="ps-stack">
                <section class="ps-card">
                    <div class="ps-card-head" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                        <div>
                            <div class="ps-card-title">Uploaded Documents ({{ $docList->count() }})</div>
                            <div class="ps-card-sub">All documents uploaded for this project (max 10 MB per file).</div>
                        </div>
                        <button type="button" class="ps-btn ps-btn-primary" onclick="openPsDocumentModal()">
                            <i class="bi bi-cloud-arrow-up"></i> Upload Document
                        </button>
                    </div>
                    <div class="ps-card-body" style="padding:0;">
                        @if($docList->isNotEmpty())
                            <div class="ps-task-table-wrap">
                                <table class="ps-task-table">
                                    <thead>
                                        <tr>
                                            <th>Document Name</th>
                                            <th>File</th>
                                            <th style="width:110px;">Size</th>
                                            <th style="width:170px;">Uploaded By</th>
                                            <th style="width:160px;">Uploaded On</th>
                                            <th style="width:180px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($docList as $doc)
                                            @php
                                                $canDeleteDoc = auth()->user() && (auth()->user()->hasAdminLikeRole() || (int) $doc->uploaded_by === (int) auth()->id());
                                            @endphp
                                            <tr>
                                                <td style="font-weight:800; color:#0f172a;">{{ $doc->document_name }}</td>
                                                <td style="color:#475569;">{{ $doc->original_name ?: basename($doc->file_path) }}</td>
                                                <td style="font-weight:700; color:#334155;">{{ $doc->formatted_size }}</td>
                                                <td>{{ $doc->uploadedBy?->name ?: 'User' }}</td>
                                                <td style="color:#64748b;">{{ optional($doc->created_at)->format('d M Y, h:i A') }}</td>
                                                <td>
                                                    <div style="display:flex; align-items:center; gap:8px;">
                                                        <a href="{{ asset($doc->file_path) }}"
                                                           target="_blank"
                                                           download="{{ $doc->original_name ?: basename($doc->file_path) }}"
                                                           class="ps-btn"
                                                           style="padding:6px 10px; font-size:12px;">
                                                            <i class="bi bi-download"></i> View
                                                        </a>
                                                        @if($canDeleteDoc)
                                                            <form method="POST"
                                                                  action="{{ route('projects.documents.destroy', [$projectItem, $doc]) }}"
                                                                  onsubmit="return confirm('Delete this document?');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit"
                                                                        class="ps-btn"
                                                                        style="padding:6px 10px; font-size:12px; color:#dc2626; border-color:#fecaca; background:#fef2f2;">
                                                                    Delete
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div style="padding:36px 20px; text-align:center; color:#64748b; font-size:13px;">
                                No documents have been uploaded for this project yet.
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </section>

        {{-- Upload Project Document Modal --}}
        <div id="ps-doc-modal-overlay" class="ps-modal-overlay {{ $hasDocumentErrors ? 'is-open' : '' }}" onclick="closePsDocumentModal()"></div>
        <div id="ps-doc-modal" class="ps-modal {{ $hasDocumentErrors ? 'is-open' : '' }}" style="max-width: 560px; width: calc(100vw - 32px);" role="dialog" aria-modal="true" aria-labelledby="psDocModalTitle">
            <div class="ps-modal-head">
                <div>
                    <div class="ps-card-title" id="psDocModalTitle">Upload Project Document</div>
                    <div class="ps-card-sub">Upload project-related files (maximum file size: 10 MB).</div>
                </div>
                <button type="button" class="ps-modal-close" onclick="closePsDocumentModal()" aria-label="Close modal">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="ps-modal-body">
                <form method="POST"
                      action="{{ route('projects.documents.store', $projectItem) }}"
                      enctype="multipart/form-data"
                      id="psDocumentUploadForm">
                    @csrf
                    <div style="display:grid; gap:14px;">
                        <div>
                            <label class="ps-label" for="psDocumentNameInput" style="display:block; margin-bottom:6px;">Document Name <span style="color:#dc2626;">*</span></label>
                            <input type="text"
                                   id="psDocumentNameInput"
                                   name="document_name"
                                   value="{{ old('document_name') }}"
                                   maxlength="150"
                                   required
                                   placeholder="e.g. SRS Document, Wireframe, Final Contract"
                                   class="ps-task-kinput"
                                   style="padding:10px 12px;">
                            @error('document_name')
                                <div style="font-size:12px; color:#dc2626; font-weight:700; margin-top:5px;">{{ $message }}</div>
                            @enderror
                        </div>
                        <div>
                            <label class="ps-label" for="psDocumentFileInput" style="display:block; margin-bottom:6px;">Upload Document (Max 10 MB) <span style="color:#dc2626;">*</span></label>
                            <input type="file"
                                   id="psDocumentFileInput"
                                   name="document_file"
                                   required
                                   class="ps-task-kinput"
                                   style="padding:8px 10px;">
                            <div id="psDocumentFileError" style="font-size:12px; color:#dc2626; font-weight:700; margin-top:5px; {{ $errors->has('document_file') ? '' : 'display:none;' }}">
                                @error('document_file'){{ $message }}@enderror
                            </div>
                        </div>
                    </div>
                    <div class="ps-actions" style="margin-top:18px; justify-content:flex-end;">
                        <button type="button" class="ps-btn" onclick="closePsDocumentModal()">Cancel</button>
                        <button type="submit" class="ps-btn ps-btn-primary" id="psDocSubmitBtn">
                            <i class="bi bi-cloud-arrow-up"></i> <span>Upload Document</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if($isContentCalendarDept)
        <section class="ps-tab-panel {{ $activeTab === 'content_calendar' ? 'is-active' : '' }}" data-tab-panel="content_calendar" id="content-calendar-panel">
            <section class="ps-card">
                <div class="ps-card-head" style="background:linear-gradient(135deg,#f0fdf4 0%,#eff6ff 100%);">
                    <div>
                        <div class="ps-card-title" style="display:flex;align-items:center;gap:8px;">
                            <i class="bi bi-calendar2-week" style="color:#059669;font-size:18px;"></i>
                            Content Calendar
                        </div>
                        <div class="ps-card-sub">Google Sheets-integrated content calendar with real-time auto-refresh and live data synchronization.</div>
                    </div>
                    <div id="cc-sync-status" style="display:none;">
                        <div class="cc-sync-badge">
                            <span class="cc-sync-dot"></span>
                            <span id="cc-sync-text">Live</span>
                        </div>
                    </div>
                </div>
                <div class="ps-card-body">
                    {{-- Remarks Display / Approval status banner --}}
                    @if($projectItem->content_calendar_approved)
                        <div class="cc-approval-banner" style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 16px; margin-bottom: 20px; display: flex; align-items: flex-start; gap: 12px;">
                            <div style="background-color: #dcfce7; color: #166534; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="bi bi-patch-check-fill" style="font-size: 20px;"></i>
                            </div>
                            <div style="flex-grow: 1;">
                                <div style="font-weight: 700; color: #166534; font-size: 15px; margin-bottom: 4px;">Content Calendar Approved</div>
                                <div style="color: #1e293b; font-size: 14px; line-height: 1.5;">
                                    <strong>Remarks:</strong> {{ $projectItem->content_calendar_remarks }}
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Approve Button (only for designing department) --}}
                    @if(!$projectItem->content_calendar_approved && $contentCalendarSheetUrl && auth()->user()?->belongsToDesigningDepartment())
                        <div style="margin-bottom: 20px; display: flex; justify-content: flex-end;">
                            <button type="button" class="ps-btn" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; font-weight: 600; padding: 10px 20px; border-radius: 6px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); cursor: pointer; display: inline-flex; align-items: center; gap: 8px;" id="cc-approve-btn">
                                <i class="bi bi-patch-check"></i> Approve Content Calendar
                            </button>
                        </div>
                    @endif

                    {{-- Sheet URL Configure Form --}}
                    @if(auth()->user()?->belongsToDesigningDepartment())
                        @if($contentCalendarSheetUrl)
                            <div style="margin-bottom: 20px;">
                                <a href="{{ $contentCalendarSheetUrl }}" target="_blank" class="ps-btn" style="gap:6px; display:inline-flex; align-items:center; background:#fff; border:1px solid #dbe1e8; border-radius:8px; padding:10px 16px; font-weight:600; color:#374151; text-decoration:none;">
                                    <i class="bi bi-box-arrow-up-right"></i> Open Content Calendar Sheet
                                </a>
                            </div>
                        @endif
                    @else
                        <div class="cc-sheet-form">
                            <div class="cc-sheet-form-title">
                                <i class="bi bi-link-45deg" style="font-size:16px;"></i>
                                Google Sheet URL Configure
                            </div>
                            <form method="POST" action="{{ route('projects.content-calendar-sheet.update', $projectItem) }}" class="" id="cc-sheet-url-form">
                                @csrf
                                @method('PATCH')
                                <div class="cc-sheet-input-row">
                                    <input
                                        type="url"
                                        name="content_calendar_sheet_url"
                                        id="cc-sheet-url-input"
                                        class="cc-sheet-input"
                                        placeholder="https://docs.google.com/spreadsheets/d/YOUR_SHEET_ID/edit..."
                                        value="{{ $contentCalendarSheetUrl }}"
                                        @if($projectItem->content_calendar_approved) disabled @endif
                                    >
                                    @if(!$projectItem->content_calendar_approved)
                                        <button type="submit" class="cc-sheet-btn">
                                            <i class="bi bi-save"></i> Save URL
                                        </button>
                                    @else
                                        <button type="button" class="cc-sheet-btn disabled" style="background: #cbd5e1; cursor: not-allowed; border-color: #cbd5e1; color: #64748b;" disabled>
                                            <i class="bi bi-lock-fill"></i> Locked
                                        </button>
                                    @endif
                                    @if($contentCalendarSheetUrl)
                                        <a href="{{ $contentCalendarSheetUrl }}" target="_blank" class="ps-btn" style="gap:6px;">
                                            <i class="bi bi-box-arrow-up-right"></i> Open Sheet
                                        </a>
                                    @endif
                                </div>
                                @error('content_calendar_sheet_url')
                                    <div class="ps-allocate-note" style="color:#b91c1c;margin-top:8px;">{{ $message }}</div>
                                @enderror
                            </form>
                        </div>
                    @endif

                    {{-- Content Calendar Table --}}
                    @if($contentCalendarSheetUrl)
                        <div class="cc-sync-bar">
                            <div class="cc-sync-badge" id="cc-live-badge">
                                <span class="cc-sync-dot"></span>
                                <span id="cc-last-synced">Connecting...</span>
                            </div>
                            <button type="button" class="cc-refresh-btn" id="cc-manual-refresh" onclick="ccFetchSheet()">
                                <i class="bi bi-arrow-clockwise"></i> Refresh Now
                            </button>
                        </div>
                        <div id="cc-table-area">
                            <div class="cc-loading" id="cc-loading">
                                <div class="cc-spinner"></div>
                                <span>Loading Content Calendar data from Google Sheet...</span>
                            </div>
                        </div>
                    @else
                        <div class="cc-empty-state">
                            <div class="cc-empty-icon">📋</div>
                            <div class="cc-empty-title">Content Calendar Not Configured</div>
                            {{--  <div class="cc-empty-sub">Enter your Google Sheet URL above and click Save. The spreadsheet data will automatically display here.</div>  --}}
                        </div>
                    @endif

                </div>
            </section>
        </section>
        @endif

        {{-- Testing Panel Section --}}
        @if($canSeeTestingTab)
        <section class="ps-tab-panel {{ $activeTab === 'testing' ? 'is-active' : '' }}" data-tab-panel="testing">
            <section class="ps-card">
                <div class="ps-card-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <div>
                        <div class="ps-card-title">🧪 Project Testing Handover</div>
                        <div class="ps-card-sub">Development team testing links, credentials, and QA status logs.</div>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px;">
                        @if($canAddBug)
                        <button type="button" class="ps-btn" style="background: #dc2626; color: #ffffff; border: none; font-weight: 700; padding: 10px 18px; border-radius: 999px; box-shadow: 0 4px 12px rgba(220,38,38,0.25); cursor: pointer; display: inline-flex; align-items: center; gap: 6px;" onclick="openAddBugModal()">
                            <i class="bi bi-bug-fill"></i> + Add Bug
                        </button>
                        @endif
                        <button type="button" class="ps-btn" style="background: linear-gradient(135deg, #fe5f04, #ff8a3d); color: #ffffff; border: none; font-weight: 700; padding: 10px 20px; border-radius: 999px; box-shadow: 0 4px 12px rgba(254,95,4,0.25); cursor: pointer; display: inline-flex; align-items: center; gap: 8px;" onclick="openMoveToTestingModal()">
                            <i class="bi bi-send-check-fill"></i> Move to Testing
                        </button>
                    </div>
                </div>
                <div class="ps-card-body">
                    @forelse($testingDetails as $detail)
                        <div style="background: #ffffff; border-radius: 16px; padding: 20px; margin-bottom: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 14px rgba(0,0,0,0.03); position: relative;">
                            <div style="position: absolute; top: 0; left: 0; bottom: 0; width: 5px; background: linear-gradient(180deg, #fe5f04, #ff8745); border-radius: 16px 0 0 16px;"></div>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                    @php
                                        $dtStatus = $detail->status ?? 'moved_to_testing';
                                        $dtBadge = match($dtStatus) {
                                            'ready_launch', 'ready_to_launch' => ['bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0', 'label' => '🚀 Ready Launch', 'icon' => 'bi-rocket-takeoff-fill'],
                                            'completed' => ['bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0', 'label' => 'QA Completed', 'icon' => 'bi-check-circle-fill'],
                                            'retesting' => ['bg' => '#f5f3ff', 'color' => '#6d28d9', 'border' => '#ddd6fe', 'label' => 'Retesting Phase', 'icon' => 'bi-arrow-repeat'],
                                            'ongoing' => ['bg' => '#f0f9ff', 'color' => '#0369a1', 'border' => '#bae6fd', 'label' => 'Ongoing Testing', 'icon' => 'bi-play-circle-fill'],
                                            default => ['bg' => '#fff7ed', 'color' => '#c2410c', 'border' => '#fed7aa', 'label' => 'Moved to Testing', 'icon' => 'bi-bug-fill'],
                                        };
                                    @endphp
                                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 14px; border-radius: 30px; background: {{ $dtBadge['bg'] }}; color: {{ $dtBadge['color'] }}; border: 1px solid {{ $dtBadge['border'] }}; font-size: 12px; font-weight: 700;">
                                        <i class="bi {{ $dtBadge['icon'] }}"></i> {{ $dtBadge['label'] }}
                                    </span>
                                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 30px; background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 600;">
                                        <i class="bi bi-clock-history"></i>
                                        {{ $detail->created_at?->format('d M Y, h:i A') }}
                                    </span>
                                    <a href="{{ route('projects.testing-details', $projectItem) }}" style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: #0284c7; background: #f0f9ff; padding: 4px 10px; border-radius: 8px; border: 1px solid #bae6fd; text-decoration: none;">
                                        <i class="bi bi-box-arrow-up-right"></i> QA Details
                                    </a>
                                </div>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    @if($detail->testingTl)
                                        <div style="font-size: 13px; font-weight: 600; color: #0284c7;">
                                            <i class="bi bi-person-check-fill" style="margin-right:4px;"></i>Testing TL: {{ $detail->testingTl->name }}
                                        </div>
                                    @endif
                                    <div style="display: inline-flex; align-items: center; gap: 8px; background: #f8fafc; padding: 4px 14px 4px 6px; border-radius: 30px; border: 1px solid #e2e8f0;">
                                        <div style="width: 26px; height: 26px; border-radius: 50%; background: linear-gradient(135deg, #fe5f04 0%, #ff8745 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700;">
                                            {{ strtoupper(substr($detail->movedBy?->name ?? 'D', 0, 1)) }}
                                        </div>
                                        <span style="font-size: 12.5px; font-weight: 600; color: #334155;">{{ $detail->movedBy?->name ?? 'Developer' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div style="margin-top: 14px;">
                                @if($detail->credentials)
                                    <div style="background: #f8fafc; padding: 14px 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
                                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 6px;">🔑 Credentials / Access Details</div>
                                        <div style="font-size: 13px; color: #1e293b; font-family: monospace; white-space: pre-line;">{!! e($detail->credentials) !!}</div>
                                    </div>
                                @endif
                            </div>

                            @if($detail->notes)
                                <div style="margin-top: 14px; background: #fff8f3; padding: 14px 16px; border-radius: 12px; border: 1px solid #ffd8bf;">
                                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #c2410c; margin-bottom: 6px;">📝 Developer Remarks / Instructions</div>
                                    <div style="font-size: 13px; color: #334155; line-height: 1.6; white-space: pre-line;">{!! e($detail->notes) !!}</div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div style="text-align: center; padding: 48px 20px; background: #f8fafc; border-radius: 16px; border: 2px dashed #cbd5e1;">
                            <div style="font-size: 40px; margin-bottom: 12px;">🧪</div>
                            <div style="font-size: 16px; font-weight: 700; color: #334155;">Project Not Moved to Testing Yet</div>
                            <div style="font-size: 13px; color: #64748b; margin-top: 4px; max-width: 480px; margin-left: auto; margin-right: auto;">
                                Development team can click <strong>Move to Testing</strong> above to submit testing URL, access credentials, and send notification email to the Testing TL.
                            </div>
                        </div>
                    @endforelse

                    {{-- Reported Bugs List Section --}}
                    @if(isset($bugs) && $bugs->isNotEmpty())
                        <div style="margin-top: 24px; padding-top: 20px; border-top: 2px dashed #cbd5e1;">
                            <div style="font-size: 15px; font-weight: 800; color: #0f172a; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="bi bi-bug-fill" style="color: #dc2626;"></i> Reported Project Bugs
                                    <span style="font-size: 12px; font-weight: 700; background: #fee2e2; color: #991b1b; padding: 2px 10px; border-radius: 20px;">{{ $bugs->count() }}</span>
                                </div>
                            </div>

                            <div style="display: grid; gap: 12px;">
                                @php $allBugDataMap = []; @endphp
                                @foreach($bugs as $bug)
                                    <div style="background: #ffffff; border-radius: 12px; padding: 16px; border: 1px solid #fecaca; box-shadow: 0 2px 8px rgba(220,38,38,0.04);">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 8px;">
                                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                                @php
                                                    $priorityBadge = match($bug->priority) {
                                                        'High' => ['bg' => '#fef2f2', 'color' => '#dc2626', 'border' => '#fecaca', 'icon' => 'bi-exclamation-triangle-fill'],
                                                        'Low' => ['bg' => '#f0f9ff', 'color' => '#0284c7', 'border' => '#bae6fd', 'icon' => 'bi-info-circle-fill'],
                                                        default => ['bg' => '#fff7ed', 'color' => '#c2410c', 'border' => '#fed7aa', 'icon' => 'bi-exclamation-circle-fill'],
                                                    };
                                                @endphp
                                                <span style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; background: {{ $priorityBadge['bg'] }}; color: {{ $priorityBadge['color'] }}; border: 1px solid {{ $priorityBadge['border'] }}; font-size: 11px; font-weight: 800;">
                                                    <i class="bi {{ $priorityBadge['icon'] }}"></i> {{ $bug->priority }} Priority Bug
                                                </span>
                                                <span style="font-size: 12px; color: #64748b;">
                                                    <i class="bi bi-clock-history"></i> {{ $bug->created_at?->format('d M Y, h:i A') }}
                                                </span>
                                                @if(($bug->reopen_count ?? 0) > 0)
                                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 20px; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-size: 11px; font-weight: 800;" title="Reopened {{ $bug->reopen_count }} {{ $bug->reopen_count === 1 ? 'time' : 'times' }}">
                                                        <i class="bi bi-arrow-repeat"></i> Reopened: {{ $bug->reopen_count }} {{ $bug->reopen_count === 1 ? 'time' : 'times' }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                                <div style="font-size: 12px; color: #475569; font-weight: 600;">
                                                    👤 Reported by {{ $bug->createdBy?->name ?? 'Tester' }}
                                                </div>

                                                @php
                                                    $rawDevStatus = strtolower(trim((string) ($bug->developer_status ?: ($bug->status === 'ongoing' ? 'ongoing' : (in_array($bug->status, ['completed', 'fixed', 'closed']) ? 'completed' : 'pending')))));
                                                    if (! in_array($rawDevStatus, ['ongoing', 'pending', 'completed'], true)) {
                                                        $rawDevStatus = 'pending';
                                                    }
                                                    $devStatusInfo = match($rawDevStatus) {
                                                        'ongoing' => ['color' => '#0284c7', 'border' => '#bae6fd', 'bg' => '#f0f9ff', 'label' => 'Ongoing', 'icon' => '🔄'],
                                                        'completed' => ['color' => '#16a34a', 'border' => '#bbf7d0', 'bg' => '#f0fdf4', 'label' => 'Completed', 'icon' => '✅'],
                                                        default => ['color' => '#ea580c', 'border' => '#fed7aa', 'bg' => '#fff7ed', 'label' => 'Pending', 'icon' => '⏳'],
                                                    };

                                                    $rawTesterStatus = strtolower(trim((string) ($bug->tester_status ?: ($bug->status === 'closed' ? 'closed' : ($bug->status === 'reopen' ? 'reopen' : 'pending')))));
                                                    if (! in_array($rawTesterStatus, ['closed', 'reopen', 'pending'], true)) {
                                                        $rawTesterStatus = 'pending';
                                                    }
                                                    $testerStatusInfo = match($rawTesterStatus) {
                                                        'reopen' => ['color' => '#dc2626', 'border' => '#fecaca', 'bg' => '#fef2f2', 'label' => 'Reopen', 'icon' => '🔁'],
                                                        'closed' => ['color' => '#475569', 'border' => '#cbd5e1', 'bg' => '#f8fafc', 'label' => 'Closed', 'icon' => '🔒'],
                                                        default => ['color' => '#ea580c', 'border' => '#fed7aa', 'bg' => '#fff7ed', 'label' => 'Pending', 'icon' => '⏳'],
                                                    };

                                                    $bugHistory = is_array($bug->status_history) ? $bug->status_history : [];
                                                    $bugModalData = [
                                                        'id' => $bug->id,
                                                        'index' => $loop->iteration,
                                                        'priority' => $bug->priority,
                                                        'priority_badge' => $priorityBadge,
                                                        'description' => $bug->description,
                                                        'created_by' => $bug->createdBy?->name ?? 'QA Tester',
                                                        'created_at' => $bug->created_at?->format('d M Y, h:i A'),
                                                        'dev_status' => $rawDevStatus,
                                                        'tester_status' => $rawTesterStatus,
                                                        'dev_status_info' => $devStatusInfo,
                                                        'tester_status_info' => $testerStatusInfo,
                                                        'can_edit_dev' => $canEditDeveloperStatus,
                                                        'can_edit_tester' => $canEditTesterStatus,
                                                        'update_url' => route('projects.bugs.update-status', $bug),
                                                        'reopen_count' => (int) ($bug->reopen_count ?? 0),
                                                        'developer_remarks' => $bug->developer_remarks,
                                                        'tester_remarks' => $bug->tester_remarks,
                                                        'latest_remarks' => $bug->latest_remarks,
                                                        'status_history' => $bugHistory,
                                                        'attachments' => $bug->attachment_list,
                                                    ];
                                                    $allBugDataMap[$bug->id] = $bugModalData;
                                                @endphp

                                                {{-- 1. Developer Status: Ongoing, Pending, Completed --}}
                                                <div style="display: inline-flex; align-items: center; gap: 6px; background: #f8fafc; padding: 4px 10px; border-radius: 10px; border: 1px solid #e2e8f0;">
                                                    <span style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Dev:</span>
                                                    <button type="button" 
                                                        onclick="openBugStatusModalById({{ $bug->id }}, 'developer')" 
                                                        style="display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 800; border: 1.5px solid {{ $devStatusInfo['border'] }}; background: {{ $devStatusInfo['bg'] }}; color: {{ $devStatusInfo['color'] }}; cursor: pointer; transition: all 0.2s ease;"
                                                        title="{{ $canEditDeveloperStatus ? 'Click to update Developer Status & Remarks' : 'Click to view Bug Status & Remarks (Read-only for Testing)' }}">
                                                        <span>{{ $devStatusInfo['icon'] }} {{ $devStatusInfo['label'] }}</span>
                                                        @if($canEditDeveloperStatus)
                                                            <i class="bi bi-pencil-square" style="font-size: 10px; opacity: 0.7;"></i>
                                                        @else
                                                            <i class="bi bi-eye" style="font-size: 10px; opacity: 0.7;"></i>
                                                        @endif
                                                    </button>
                                                </div>

                                                {{-- 2. Tester Status: Closed, Reopen, Pending --}}
                                                <div style="display: inline-flex; align-items: center; gap: 6px; background: #f8fafc; padding: 4px 10px; border-radius: 10px; border: 1px solid #e2e8f0;">
                                                    <span style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Tester:</span>
                                                    <button type="button" 
                                                        onclick="openBugStatusModalById({{ $bug->id }}, 'tester')" 
                                                        style="display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 800; border: 1.5px solid {{ $testerStatusInfo['border'] }}; background: {{ $testerStatusInfo['bg'] }}; color: {{ $testerStatusInfo['color'] }}; cursor: pointer; transition: all 0.2s ease;"
                                                        title="{{ $canEditTesterStatus ? 'Click to update Tester Status & Remarks' : 'Click to view Bug Status & Remarks (Read-only for Development)' }}">
                                                        <span>{{ $testerStatusInfo['icon'] }} {{ $testerStatusInfo['label'] }}</span>
                                                        @if($canEditTesterStatus)
                                                            <i class="bi bi-pencil-square" style="font-size: 10px; opacity: 0.7;"></i>
                                                        @else
                                                            <i class="bi bi-eye" style="font-size: 10px; opacity: 0.7;"></i>
                                                        @endif
                                                    </button>
                                                </div>

                                                {{-- 3. Audit History Button --}}
                                                <button type="button" 
                                                    onclick="openBugHistoryModalById({{ $bug->id }})"
                                                    style="display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 700; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 10px; border-radius: 8px; cursor: pointer; transition: all 0.2s ease;">
                                                    <i class="bi bi-clock-history"></i> History ({{ count($bugHistory) }})
                                                </button>
                                            </div>
                                        </div>

                                        <div style="font-size: 13.5px; color: #1e293b; line-height: 1.6; white-space: pre-line;">{!! e($bug->description) !!}</div>

                                        {{-- Developer & Tester Remarks Display --}}
                                        @if($bug->developer_remarks || $bug->tester_remarks)
                                            <div style="margin-top: 10px; display: flex; flex-direction: column; gap: 6px;">
                                                @if($bug->developer_remarks)
                                                    <div style="font-size: 12px; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 6px 12px; color: #0369a1;">
                                                        <strong>🛠️ Dev Fix Remarks:</strong> {{ $bug->developer_remarks }}
                                                    </div>
                                                @endif
                                                @if($bug->tester_remarks)
                                                    <div style="font-size: 12px; background: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 8px; padding: 6px 12px; color: #6d28d9;">
                                                        <strong>🧪 QA Verification Remarks:</strong> {{ $bug->tester_remarks }}
                                                    </div>
                                                @endif
                                            </div>
                                        @endif

                                        @php
                                            $showAttList = $bug->attachment_list;
                                        @endphp
                                        @if(!empty($showAttList))
                                            <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #f1f5f9; display: flex; flex-wrap: wrap; gap: 8px;">
                                                @foreach($showAttList as $att)
                                                    <a href="{{ $att['url'] }}" target="_blank" style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: #0284c7; background: #f0f9ff; padding: 4px 10px; border-radius: 8px; border: 1px solid #bae6fd; text-decoration: none;">
                                                        <i class="bi bi-paperclip" style="font-size: 13px;"></i> {{ $att['name'] }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            @if(!empty($allBugDataMap))
                                <script>
                                window._bugDataMap = window._bugDataMap || {};
                                Object.assign(window._bugDataMap, @json($allBugDataMap));
                                </script>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        </section>
        @endif

        {{-- Prospect Panel Section --}}
        @if($canSeeProspectTab)
        <section class="ps-tab-panel {{ $activeTab === 'prospect' ? 'is-active' : '' }}" data-tab-panel="prospect">
            <div class="ps-grid">
                <div class="ps-stack" style="grid-column: 1 / -1;">
                    <section class="ps-card" style="box-shadow: 0 4px 20px rgba(0,0,0,0.06); border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden;">
                        <div class="ps-card-head" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%); border-bottom: 1.5px solid #edf2f7; padding: 20px 24px;">
                            <div style="display: flex; align-items: center; gap: 14px;">
                                <div style="width: 46px; height: 46px; border-radius: 12px; background: linear-gradient(135deg, #fff7ed, #ffedd5); color: #ea580c; display: flex; align-items: center; justify-content: center; font-size: 22px; border: 1px solid #fed7aa; box-shadow: 0 2px 6px rgba(234, 88, 12, 0.15);">
                                    📈
                                </div>
                                <div>
                                    <div class="ps-card-title" style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">
                                        Project Prospect Tracking
                                    </div>
                                    <div class="ps-card-sub" style="font-size: 13px; color: #64748b; margin-top: 3px;">
                                        Manage Expected Closure Date &amp; Expected Value (Authorized for CST Team, CBO &amp; Project Coordinator)
                                    </div>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-size: 12px; font-weight: 700; color: #0369a1; background: #f0f9ff; border: 1px solid #bae6fd; padding: 5px 12px; border-radius: 20px; display: inline-flex; align-items: center; gap: 5px;">
                                    <i class="bi bi-shield-check"></i> CST &amp; CBO Managed
                                </span>
                            </div>
                        </div>

                        <div class="ps-card-body" style="padding: 24px;">
                            {{-- Metrics Highlights --}}
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 28px;">
                                {{-- Card 1: Expected Date --}}
                                <div style="background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%); border: 1.5px solid #dbeafe; border-radius: 14px; padding: 18px 20px; position: relative;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                                        <span style="font-size: 11.5px; font-weight: 800; color: #1e40af; text-transform: uppercase; letter-spacing: 0.05em;">Expected Closure Date</span>
                                        <span style="width: 32px; height: 32px; border-radius: 8px; background: #dbeafe; color: #1e40af; display: flex; align-items: center; justify-content: center; font-size: 15px;">📅</span>
                                    </div>
                                    <div id="prospectCardExpectedDate" style="font-size: 20px; font-weight: 900; color: #0f172a; letter-spacing: -0.02em;">
                                        {{ $prospectExpectedDate ? \Illuminate\Support\Carbon::parse($prospectExpectedDate)->format('d M Y') : 'Not Set' }}
                                    </div>
                                    <div id="prospectCardExpectedDateSub" style="font-size: 12px; color: #64748b; margin-top: 4px; font-weight: 600;">
                                        @if($prospectExpectedDate)
                                            @php $cDate = \Illuminate\Support\Carbon::parse($prospectExpectedDate); @endphp
                                            {{ $cDate->isPast() ? 'Overdue (' . $cDate->diffForHumans() . ')' : 'Target: ' . $cDate->diffForHumans() }}
                                        @else
                                            No date specified yet
                                        @endif
                                    </div>
                                </div>

                                {{-- Card 2: Expected Value --}}
                                <div style="background: linear-gradient(135deg, #f0fdf4 0%, #f8fafc 100%); border: 1.5px solid #dcfce7; border-radius: 14px; padding: 18px 20px; position: relative;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                                        <span style="font-size: 11.5px; font-weight: 800; color: #166534; text-transform: uppercase; letter-spacing: 0.05em;">Expected Value</span>
                                        <span style="width: 32px; height: 32px; border-radius: 8px; background: #dcfce7; color: #166534; display: flex; align-items: center; justify-content: center; font-size: 15px;">💰</span>
                                    </div>
                                    <div id="prospectCardExpectedValue" style="font-size: 20px; font-weight: 900; color: #15803d; letter-spacing: -0.02em;">
                                        {{ $prospectExpectedValue !== null && $prospectExpectedValue !== '' ? '₹' . number_format((float) $prospectExpectedValue, 2) : 'Not Set' }}
                                    </div>
                                    <div style="font-size: 12px; color: #64748b; margin-top: 4px; font-weight: 600;">
                                        Forecasted Collection Value
                                    </div>
                                </div>

                                {{-- Card 3: Product & Department Info --}}
                                <div style="background: linear-gradient(135deg, #fdf4ff 0%, #f8fafc 100%); border: 1.5px solid #fae8ff; border-radius: 14px; padding: 18px 20px;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                                        <span style="font-size: 11.5px; font-weight: 800; color: #86198f; text-transform: uppercase; letter-spacing: 0.05em;">Product / Service</span>
                                        <span style="width: 32px; height: 32px; border-radius: 8px; background: #fae8ff; color: #86198f; display: flex; align-items: center; justify-content: center; font-size: 15px;">📦</span>
                                    </div>
                                    <div style="font-size: 16px; font-weight: 800; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $projectItem->product_name ?: ($projectItem->leadProduct?->product_name ?? '-') }}">
                                        {{ $projectItem->product_name ?: ($projectItem->leadProduct?->product_name ?? '-') }}
                                    </div>
                                    <div style="font-size: 12px; color: #64748b; margin-top: 4px; font-weight: 600;">
                                        Department: {{ $projectItem->department?->name ?? 'Development' }}
                                    </div>
                                </div>

                                {{-- Card 4: Client & Company Info --}}
                                <div style="background: linear-gradient(135deg, #fff7ed 0%, #f8fafc 100%); border: 1.5px solid #ffedd5; border-radius: 14px; padding: 18px 20px;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                                        <span style="font-size: 11.5px; font-weight: 800; color: #c2410c; text-transform: uppercase; letter-spacing: 0.05em;">Client Details</span>
                                        <span style="width: 32px; height: 32px; border-radius: 8px; background: #ffedd5; color: #c2410c; display: flex; align-items: center; justify-content: center; font-size: 15px;">👤</span>
                                    </div>
                                    <div style="font-size: 16px; font-weight: 800; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $projectItem->client_name ?: ($lead?->contact_name ?: ($projectItem->lead?->contact_name ?: '-')) }}">
                                        {{ $projectItem->client_name ?: ($lead?->contact_name ?: ($projectItem->lead?->contact_name ?: '-')) }}
                                    </div>
                                    <div style="font-size: 12px; color: #64748b; margin-top: 4px; font-weight: 600;">
                                        {{ $projectItem->company_name ?: ($lead?->company_name ?: ($projectItem->lead?->company_name ?? '-')) }}
                                    </div>
                                </div>
                            </div>

                            {{-- Update / Entry Form Section --}}
                            <div style="background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
                                <div style="font-size: 15px; font-weight: 800; color: #0f172a; margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
                                    <span>✏️</span> Enter / Update Prospect Details
                                </div>

                                <form id="prospectUpdateForm" method="POST" action="{{ route('projects.prospect.update', $projectItem) }}" onsubmit="handleProspectSubmit(event, this)">
                                    @csrf
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 22px;">
                                        {{-- Expected Date Field --}}
                                        <div>
                                            <label for="prospect_expected_date" style="display: block; font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 8px;">
                                                Expected Date <span style="font-size: 11px; font-weight: 500; color: #64748b;">(Target Closure / Renewal Date)</span>
                                            </label>
                                            <input type="date"
                                                   id="prospect_expected_date"
                                                   name="expected_date"
                                                   value="{{ old('expected_date', $prospectExpectedDate ? \Illuminate\Support\Carbon::parse($prospectExpectedDate)->format('Y-m-d') : '') }}"
                                                   style="width: 100%; height: 44px; padding: 8px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1; font-size: 14px; font-weight: 600; color: #0f172a; outline: none; background: #f8fafc; transition: border-color 0.2s, box-shadow 0.2s;"
                                                   onfocus="this.style.borderColor='#fe5f04'; this.style.boxShadow='0 0 0 3px rgba(254,95,4,0.15)';"
                                                   onblur="this.style.borderColor='#cbd5e1'; this.style.boxShadow='none';">
                                            <div style="font-size: 11.5px; color: #64748b; margin-top: 5px;">
                                                Set the forecasted milestone or project closure date.
                                            </div>
                                        </div>

                                        {{-- Expected Value Field --}}
                                        <div>
                                            <label for="prospect_expected_value" style="display: block; font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 8px;">
                                                Expected Value (₹) <span style="font-size: 11px; font-weight: 500; color: #64748b;">(Expected Collection / Deal Value)</span>
                                            </label>
                                            <div style="position: relative;">
                                                <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-weight: 800; color: #64748b; font-size: 15px;">₹</span>
                                                <input type="number"
                                                       step="0.01"
                                                       min="0"
                                                       id="prospect_expected_value"
                                                       name="expected_value"
                                                       placeholder="e.g. 50000"
                                                       value="{{ old('expected_value', $prospectExpectedValue !== null ? $prospectExpectedValue : '') }}"
                                                       style="width: 100%; height: 44px; padding: 8px 14px 8px 32px; border-radius: 10px; border: 1.5px solid #cbd5e1; font-size: 14px; font-weight: 700; color: #0f172a; outline: none; background: #f8fafc; transition: border-color 0.2s, box-shadow 0.2s;"
                                                       onfocus="this.style.borderColor='#fe5f04'; this.style.boxShadow='0 0 0 3px rgba(254,95,4,0.15)';"
                                                       onblur="this.style.borderColor='#cbd5e1'; this.style.boxShadow='none';">
                                            </div>
                                            <div style="font-size: 11.5px; color: #64748b; margin-top: 5px;">
                                                Enter the expected collection or prospect valuation in INR.
                                            </div>
                                        </div>
                                    </div>

                                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; border-top: 1px solid #f1f5f9; padding-top: 18px;">
                                        <div id="prospectFeedbackMsg" style="display: none; font-size: 13px; font-weight: 700; align-items: center; gap: 6px;"></div>
                                        <button type="submit"
                                                id="prospectSubmitBtn"
                                                class="ps-btn"
                                                style="background: linear-gradient(135deg, #fe5f04, #ea580c); color: #ffffff; border: none; font-weight: 800; padding: 11px 26px; border-radius: 10px; box-shadow: 0 4px 14px rgba(254, 95, 4, 0.3); cursor: pointer; display: inline-flex; align-items: center; gap: 8px; font-size: 13.5px; transition: transform 0.15s, box-shadow 0.15s;">
                                            <i class="bi bi-check2-circle" style="font-size: 16px;"></i>
                                            <span id="prospectSubmitBtnText">Save Prospect Details</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </section>
        @endif

    </div>
</div>

{{-- Bug Status Update & Mandatory Remarks Modal --}}
<div id="bug-status-modal-overlay" class="ps-modal-overlay" onclick="closeBugStatusModal()"></div>
<div id="bug-status-modal" class="ps-modal" style="max-width: 560px; width: calc(100vw - 32px); border-radius: 24px; padding: 0; border: 1px solid #e2e8f0; box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.35); overflow: hidden;">
    <form id="bugStatusForm" method="POST" action="" style="margin: 0; display: flex; flex-direction: column; width: 100%;">
        @csrf
        @method('PATCH')
        <input type="hidden" id="bsmStatusType" name="status_type" value="">
        <input type="hidden" id="bsmBugId" name="bug_id" value="">

        <div style="padding: 20px 24px; background: #ffffff; border-bottom: 1.5px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div id="bsmRoleIcon" style="width: 44px; height: 44px; border-radius: 14px; background: #f0f9ff; color: #0284c7; font-size: 22px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #bae6fd;">
                    🔄
                </div>
                <div>
                    <div id="bsmTitle" style="font-size: 17px; font-weight: 900; color: #0f172a; letter-spacing: -0.02em;">
                        Update Bug Status
                    </div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                        Select development/testing status &amp; provide mandatory remarks.
                    </div>
                </div>
            </div>
            <button type="button" class="ps-modal-close" onclick="closeBugStatusModal()" aria-label="Close modal" style="position: static; width: 34px; height: 34px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; color: #64748b; display: flex; align-items: center; justify-content: center; cursor: pointer;">
                <i class="bi bi-x-lg" style="font-size: 13px;"></i>
            </button>
        </div>

        <div style="padding: 20px 24px; max-height: calc(85vh - 140px); overflow-y: auto;">
            {{-- Bug Summary Card --}}
            <div style="margin-bottom: 16px; padding: 12px 16px; border-radius: 14px; background: #f8fafc; border: 1.5px solid #e2e8f0;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px;">
                    <div id="bsmPriorityBadge"></div>
                    <div id="bsmIndexText" style="font-size: 11.5px; font-weight: 800; color: #64748b;"></div>
                </div>
                <div id="bsmDescSnippet" style="font-size: 13px; color: #1e293b; line-height: 1.5; font-weight: 500; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"></div>
            </div>

            {{-- Two-column Status Selectors: Developer Status & Testing Status --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 16px;">
                {{-- Development Status Box --}}
                <div id="bsmDevBox" style="background: #f0f9ff; border: 1.5px solid #bae6fd; border-radius: 14px; padding: 12px 14px; transition: all 0.2s ease;">
                    <label for="bsmDevStatus" style="display: flex; align-items: center; justify-content: space-between; font-size: 11.5px; font-weight: 800; color: #0369a1; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 8px;">
                        <span>🛠️ Dev Status</span>
                        <span id="bsmDevPermBadge" style="font-size: 10px; padding: 1px 6px; border-radius: 6px; background: #e0f2fe; color: #0369a1; font-weight: 800;">Developer</span>
                    </label>
                    <select id="bsmDevStatus" name="developer_status" style="width: 100%; border-radius: 10px; border: 1.5px solid #93c5fd; padding: 7px 10px; font-size: 13px; font-weight: 800; color: #0f172a; background: #ffffff; cursor: pointer; outline: none;">
                        <option value="pending">⏳ Pending</option>
                        <option value="ongoing">🔄 Ongoing</option>
                        <option value="completed">✅ Completed</option>
                    </select>
                    <div id="bsmDevStatusDisabled" style="display: none; padding: 7px 10px; border-radius: 10px; background: #e2e8f0; color: #475569; font-size: 12px; font-weight: 700; border: 1px solid #cbd5e1;"></div>
                </div>

                {{-- Testing / QA Status Box --}}
                <div id="bsmTesterBox" style="background: #faf5ff; border: 1.5px solid #e9d5ff; border-radius: 14px; padding: 12px 14px; transition: all 0.2s ease;">
                    <label for="bsmTesterStatus" style="display: flex; align-items: center; justify-content: space-between; font-size: 11.5px; font-weight: 800; color: #6d28d9; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 8px;">
                        <span>🧪 QA / Tester Status</span>
                        <span id="bsmTesterPermBadge" style="font-size: 10px; padding: 1px 6px; border-radius: 6px; background: #f3e8ff; color: #7e22ce; font-weight: 800;">QA Tester</span>
                    </label>
                    <select id="bsmTesterStatus" name="tester_status" style="width: 100%; border-radius: 10px; border: 1.5px solid #d8b4fe; padding: 7px 10px; font-size: 13px; font-weight: 800; color: #0f172a; background: #ffffff; cursor: pointer; outline: none;">
                        <option value="pending">⏳ Pending</option>
                        <option value="reopen">🔁 Reopen</option>
                        <option value="closed">🔒 Closed</option>
                    </select>
                    <div id="bsmTesterStatusDisabled" style="display: none; padding: 7px 10px; border-radius: 10px; background: #e2e8f0; color: #475569; font-size: 12px; font-weight: 700; border: 1px solid #cbd5e1;"></div>
                </div>
            </div>

            {{-- Previous Remarks Preview (if available) --}}
            <div id="bsmPrevRemarksBox" style="display: none; margin-bottom: 16px; padding: 10px 14px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; font-size: 12px;">
                <div style="font-weight: 800; color: #64748b; font-size: 10.5px; text-transform: uppercase; margin-bottom: 5px;">Previous Remarks on Record:</div>
                <div id="bsmPrevDevRemarks" style="display: none; color: #0369a1; margin-bottom: 4px; line-height: 1.4;"><strong>🛠️ Dev:</strong> <span></span></div>
                <div id="bsmPrevTesterRemarks" style="display: none; color: #6d28d9; line-height: 1.4;"><strong>🧪 QA:</strong> <span></span></div>
            </div>

            {{-- Mandatory Remarks Textarea --}}
            <div>
                <label for="bsmRemarksInput" style="display: block; font-size: 12px; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 6px;">
                    Mandatory Remarks / Update Notes <span style="color: #dc2626; font-size: 14px;">*</span>
                </label>
                <textarea id="bsmRemarksInput" name="remarks" rows="3" placeholder="Explain fixes, changes made, test verification results, or reason for status update (Mandatory)..." required style="width: 100%; border-radius: 12px; border: 1.5px solid #cbd5e1; padding: 10px 14px; font-size: 13.5px; color: #0f172a; outline: none; transition: border-color 0.2s ease; box-sizing: border-box; resize: vertical;" oninput="document.getElementById('bsmRemarksError').style.display = 'none';"></textarea>
                <div id="bsmRemarksError" style="display: none; color: #dc2626; font-size: 11.5px; font-weight: 700; margin-top: 5px;">
                    <i class="bi bi-exclamation-circle-fill"></i> Please provide remarks explaining this status change (minimum 2 characters).
                </div>
            </div>
        </div>

        <div style="padding: 14px 24px; background: #f8fafc; border-top: 1.5px solid #f1f5f9; display: flex; gap: 10px; justify-content: flex-end;">
            <button type="button" class="ps-btn" onclick="closeBugStatusModal()" style="padding: 9px 20px; border-radius: 12px; background: #f1f5f9; color: #475569; border: 1.5px solid #cbd5e1; font-weight: 700; cursor: pointer;">
                Cancel
            </button>
            <button type="button" id="bsmSubmitBtn" onclick="submitBugStatusWithRemarks()" class="ps-btn" style="padding: 9px 22px; border-radius: 12px; background: linear-gradient(135deg, #0284c7, #0369a1); color: #ffffff; border: none; font-weight: 800; cursor: pointer; box-shadow: 0 4px 14px rgba(2,132,199,0.3); display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-check2-circle"></i> Confirm &amp; Save
            </button>
        </div>
    </form>
</div>

{{-- Bug History & Remarks Modal --}}
<div id="bug-history-modal-overlay" class="ps-modal-overlay" onclick="closeBugHistoryModal()"></div>
<div id="bug-history-modal" class="ps-modal" style="max-width: 640px; width: calc(100vw - 32px); max-height: 88vh; border-radius: 24px; padding: 0; border: 1px solid #e2e8f0; box-shadow: 0 25px 65px rgba(0,0,0,0.35); overflow: hidden;">
    <div style="padding: 18px 24px; background: #ffffff; border-bottom: 1.5px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="width: 44px; height: 44px; border-radius: 14px; background: #eef2ff; color: #4338ca; font-size: 22px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #c7d2fe;">
                📜
            </div>
            <div>
                <div style="font-size: 17px; font-weight: 900; color: #0f172a; letter-spacing: -0.02em; display: flex; align-items: center; gap: 8px;">
                    <span>Bug Status &amp; Remarks History</span>
                    <span id="bhmIndexBadge" style="font-size: 11px; padding: 2px 8px; border-radius: 8px; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;">Bug #1</span>
                </div>
                <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                    Full chronological audit log of Developer and Tester updates with remarks.
                </div>
            </div>
        </div>
        <button type="button" class="ps-modal-close" onclick="closeBugHistoryModal()" aria-label="Close modal" style="position: static; width: 34px; height: 34px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; color: #64748b; display: flex; align-items: center; justify-content: center; cursor: pointer;">
            <i class="bi bi-x-lg" style="font-size: 13px;"></i>
        </button>
    </div>

    <div style="padding: 20px 24px; overflow-y: auto; flex: 1; max-height: calc(85vh - 130px);">
        {{-- Bug Summary Snippet --}}
        <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 14px; padding: 12px 16px; margin-bottom: 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px;">
                <div id="bhmPriorityBadge" style="font-size: 11px; font-weight: 800;"></div>
                <div id="bhmReporter" style="font-size: 11.5px; color: #64748b; font-weight: 600;"></div>
            </div>
            <div id="bhmDescSnippet" style="font-size: 13px; color: #1e293b; line-height: 1.5; font-weight: 500;"></div>
        </div>

        {{-- Latest Remarks Highlights --}}
        <div id="bhmLatestRemarksContainer" style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 18px;">
            {{-- Dynamically populated with Dev and QA latest remarks cards --}}
        </div>

        {{-- Timeline Container --}}
        <div>
            <div style="font-size: 12px; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 12px; display: flex; align-items: center; gap: 6px;">
                <i class="bi bi-clock-history"></i> Audit Trail Timeline
            </div>
            <div id="bhmTimelineList" style="position: relative;">
                {{-- Dynamically populated via JS --}}
            </div>
        </div>
    </div>

    <div style="padding: 14px 24px; background: #f8fafc; border-top: 1.5px solid #f1f5f9; display: flex; justify-content: flex-end;">
        <button type="button" class="ps-btn" onclick="closeBugHistoryModal()" style="padding: 8px 22px; border-radius: 12px; background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; font-weight: 800; cursor: pointer;">
            Close
        </button>
    </div>
</div>

{{-- Move to Testing Modal --}}
<div class="ps-modal-overlay" id="move-to-testing-modal-overlay" onclick="closeMoveToTestingModal()"></div>
<div class="ps-modal" id="move-to-testing-modal" style="max-width: 600px; overflow: hidden;">
    {{-- Process Loading Overlay --}}
    <div id="moveToTestingLoadingOverlay" style="display: none; position: absolute; inset: 0; background: rgba(255, 255, 255, 0.94); backdrop-filter: blur(4px); z-index: 100; align-items: center; justify-content: center; flex-direction: column; gap: 14px; text-align: center; padding: 24px;">
        <div style="width: 48px; height: 48px; border: 4px solid #fed7aa; border-top-color: #fe5f04; border-radius: 50%; animation: psSpin 0.85s linear infinite;"></div>
        <div>
            <div style="font-size: 16px; font-weight: 800; color: #1e293b;">Sending Notification Email...</div>
            <div style="font-size: 13px; color: #64748b; margin-top: 4px;">Notifying Testing TL & Team Leads. Please wait a moment...</div>
        </div>
    </div>

    <div class="ps-modal-head">
        <div>
            <div class="ps-card-title" style="display:flex; align-items:center; gap:8px; color:#ea580c;">
                🧪 Move Project to Testing
            </div>
            <div class="ps-card-sub">Submit testing credentials to transfer project to QA/Testing TL.</div>
        </div>
        <button type="button" class="ps-modal-close" onclick="closeMoveToTestingModal()" aria-label="Close modal">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="ps-modal-body">
        <form id="moveToTestingForm" method="POST" action="{{ route('projects.move-to-testing', $projectItem) }}" onsubmit="handleMoveToTestingSubmit(event, this)">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                        Select Testing TL <span style="color: #ef4444;">*</span>
                    </label>
                    <select name="testing_tl_id" class="pjd-select" style="width: 100%; min-height: 42px; padding: 8px 12px; border-radius: 10px; border: 1px solid #cbd5e1;" required>
                        <option value="">-- Select Testing TL --</option>
                        @foreach($testingTlUsers as $tlUser)
                            <option value="{{ $tlUser->id }}">{{ $tlUser->name }} ({{ $tlUser->role_display_name }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 13px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                        Testing Credentials / Access Info
                    </label>
                    <textarea name="credentials" rows="3" class="cc-sheet-input" style="width: 100%; min-height: 80px; padding: 10px; border-radius: 10px; font-family: monospace;" placeholder="Username: admin@test.com&#10;Password: Test@1234&#10;Admin URL: https://admin.test.com"></textarea>
                </div>

                <div>
                    <label style="display: block; font-size: 13px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                        Developer Notes / Instructions
                    </label>
                    <textarea name="notes" rows="3" class="cc-sheet-input" style="width: 100%; min-height: 80px; padding: 10px; border-radius: 10px;" placeholder="Please test user authentication, payment checkout flow, and PDF report generation..."></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 8px;">
                    <button type="button" class="ps-btn" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;" onclick="closeMoveToTestingModal()">
                        Cancel
                    </button>
                    <button type="submit" id="btnMoveToTestingSubmit" class="ps-btn" style="background: linear-gradient(135deg, #fe5f04, #ff8745); color: #ffffff; border: none; font-weight: 700; padding: 10px 22px; border-radius: 8px; display: inline-flex; align-items: center; gap: 8px;">
                        <span id="btnMoveToTestingIcon">🚀</span>
                        <span id="btnMoveToTestingText">Submit & Send Mail to Testing TL</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Add Bug Modal --}}
@if($canAddBug)
<div class="ps-modal-overlay" id="add-bug-modal-overlay" onclick="closeAddBugModal()"></div>
<div class="ps-modal" id="add-bug-modal" style="max-width: 560px; overflow: hidden;">
    <div class="ps-modal-head">
        <div>
            <div class="ps-card-title" style="display:flex; align-items:center; gap:8px; color:#dc2626;">
                🐞 Report Project Bug
            </div>
            <div class="ps-card-sub">Log bug description, set priority level, and upload screenshot or attachment.</div>
        </div>
        <button type="button" class="ps-modal-close" onclick="closeAddBugModal()" aria-label="Close modal">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="ps-modal-body">
        <form method="POST" action="{{ route('projects.bugs.store', $projectItem) }}" enctype="multipart/form-data" onsubmit="handleAddBugSubmit(event, this)">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                        Priority Level <span style="color: #ef4444;">*</span>
                    </label>
                    <select name="priority" class="pjd-select" style="width: 100%; min-height: 42px; padding: 8px 12px; border-radius: 10px; border: 1px solid #cbd5e1;" required>
                        <option value="High">🔴 High Priority</option>
                        <option value="Medium" selected>🟠 Medium Priority</option>
                        <option value="Low">🔵 Low Priority</option>
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 13px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                        Bug Description <span style="color: #ef4444;">*</span>
                    </label>
                    <textarea name="description" rows="4" class="cc-sheet-input" style="width: 100%; min-height: 100px; padding: 10px; border-radius: 10px;" placeholder="Describe the issue, step-by-step reproduction, or expected vs actual behavior..." required></textarea>
                </div>

                <div>
                    <label style="display: flex; align-items: center; justify-content: space-between; font-size: 13px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                        <span>Attachments / Files Upload (Multiple Allowed)</span>
                        <span style="font-size: 11px; color: #64748b; font-weight: 500;">Screenshots, PDFs, Logs, Docs</span>
                    </label>
                    <input type="file" name="attachments[]" id="bugAttachmentsInputShow" class="cc-sheet-input" style="width: 100%; padding: 8px 10px;" accept="image/*,.pdf,.doc,.docx,.zip,.txt,.log" multiple onchange="handleBugFilesChangeShow(this)">
                    <div id="bugFilesPreviewListShow" style="margin-top: 8px; display: flex; flex-direction: column; gap: 4px;"></div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">
                        <i class="bi bi-info-circle"></i> You can select <strong>multiple files</strong> at once (Images, PDF, Log, Word, Zip). Max 20MB per file.
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 8px;">
                    <button type="button" class="ps-btn" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;" onclick="closeAddBugModal()">
                        Cancel
                    </button>
                    <button type="submit" id="btnSubmitBugShow" class="ps-btn" style="background: #dc2626; color: #ffffff; border: none; font-weight: 700; padding: 10px 22px; border-radius: 8px; display: inline-flex; align-items: center; gap: 8px;">
                        <span id="btnSubmitBugIconShow">🐞</span>
                        <span id="btnSubmitBugTextShow">Submit Bug Report</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif

<style>
@keyframes psSpin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
.ps-spin-icon {
    display: inline-block;
    animation: psSpin 0.85s linear infinite;
}
</style>

<script>
function handleBugFilesChangeShow(input) {
    const list = document.getElementById('bugFilesPreviewListShow');
    if (!list) return;
    list.innerHTML = '';
    if (!input.files || input.files.length === 0) return;

    for (let i = 0; i < input.files.length; i++) {
        const file = input.files[i];
        const sizeKb = (file.size / 1024).toFixed(1);
        const item = document.createElement('div');
        item.style.cssText = 'display:flex; align-items:center; justify-content:space-between; padding:4px 10px; background:#f1f5f9; border-radius:6px; font-size:12px; color:#334155;';
        item.innerHTML = `
            <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:380px;">
                📎 <strong>${file.name}</strong>
            </span>
            <span style="color:#64748b; font-size:11px; margin-left:8px;">${sizeKb} KB</span>
        `;
        list.appendChild(item);
    }
}

function openAddBugModal() {
    const btn = document.getElementById('btnSubmitBugShow');
    if (btn) {
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.style.cursor = 'pointer';
        const icon = document.getElementById('btnSubmitBugIconShow');
        const text = document.getElementById('btnSubmitBugTextShow');
        if (icon) icon.innerHTML = '🐞';
        if (text) text.textContent = 'Submit Bug Report';
    }
    const preview = document.getElementById('bugFilesPreviewListShow');
    if (preview) preview.innerHTML = '';
    const fileInp = document.getElementById('bugAttachmentsInputShow');
    if (fileInp) fileInp.value = '';

    const overlay = document.getElementById('add-bug-modal-overlay');
    const modal = document.getElementById('add-bug-modal');
    if (overlay) overlay.classList.add('is-open');
    if (modal) modal.classList.add('is-open');
}
function closeAddBugModal() {
    const overlay = document.getElementById('add-bug-modal-overlay');
    const modal = document.getElementById('add-bug-modal');
    if (overlay) overlay.classList.remove('is-open');
    if (modal) modal.classList.remove('is-open');
}
function handleAddBugSubmit(event, form) {
    const btn = document.getElementById('btnSubmitBugShow');
    if (btn) {
        if (btn.disabled) {
            event.preventDefault();
            return false;
        }
        btn.disabled = true;
        btn.style.opacity = '0.7';
        btn.style.cursor = 'wait';
        const icon = document.getElementById('btnSubmitBugIconShow');
        const text = document.getElementById('btnSubmitBugTextShow');
        if (icon) icon.innerHTML = '<i class="bi bi-arrow-repeat ps-spin-icon"></i>';
        if (text) text.textContent = ' Submitting Bug Report...';
    }
}
function handleBugStatusChange(selectElem) {
    const newStatus = selectElem.value;
    const oldStatus = selectElem.getAttribute('data-current');
    if (newStatus === oldStatus) return;

    const statusTitle = selectElem.getAttribute('data-title') || 'status';
    const statusLabels = {
        'pending': 'Pending',
        'ongoing': 'Ongoing',
        'completed': 'Completed',
        'reopen': 'Reopen',
        'closed': 'Closed'
    };
    const label = statusLabels[newStatus] || newStatus;

    const confirmed = confirm('Are you sure you want to update ' + statusTitle + ' to "' + label + '"?');
    if (!confirmed) {
        selectElem.value = oldStatus;
        return false;
    }

    selectElem.form.submit();
}
function openMoveToTestingModal() {
    const overlay = document.getElementById('moveToTestingLoadingOverlay');
    if (overlay) overlay.style.display = 'none';
    const btn = document.getElementById('btnMoveToTestingSubmit');
    if (btn) {
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.style.cursor = 'pointer';
        document.getElementById('btnMoveToTestingIcon').innerHTML = '🚀';
        document.getElementById('btnMoveToTestingText').textContent = 'Submit & Send Mail to Testing TL';
    }
    document.getElementById('move-to-testing-modal-overlay').classList.add('is-open');
    document.getElementById('move-to-testing-modal').classList.add('is-open');
}
function closeMoveToTestingModal() {
    document.getElementById('move-to-testing-modal-overlay').classList.remove('is-open');
    document.getElementById('move-to-testing-modal').classList.remove('is-open');
}
function handleMoveToTestingSubmit(event, form) {
    const overlay = document.getElementById('moveToTestingLoadingOverlay');
    if (overlay) {
        overlay.style.display = 'flex';
    }
    const btn = document.getElementById('btnMoveToTestingSubmit');
    if (btn) {
        btn.disabled = true;
        btn.style.opacity = '0.75';
        btn.style.cursor = 'wait';
        const icon = document.getElementById('btnMoveToTestingIcon');
        const text = document.getElementById('btnMoveToTestingText');
        if (icon) icon.innerHTML = '<i class="bi bi-arrow-repeat ps-spin-icon"></i>';
        if (text) text.textContent = ' Sending Notification Mail...';
    }
}


</script>

<div class="ps-modal-overlay {{ $hasUpdateErrors ? 'is-open' : '' }}" data-update-modal-overlay></div>
<div class="ps-modal {{ $hasUpdateErrors ? 'is-open' : '' }}" data-update-modal>
    <div class="ps-modal-head">
        <div>
            <div class="ps-card-title">Add Production Update</div>
            <div class="ps-card-sub">Add production update, meeting update, or weekly update with rich text formatting.</div>
        </div>
        <button type="button" class="ps-modal-close" data-close-update-modal aria-label="Close update modal">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="ps-modal-body">
        @include('pages.projects.partials.update-form', [
            'updateFormAction' => route('projects.updates.store', $projectItem),
            'updateEditorId' => 'projectUpdateEditor',
            'showProjectSelector' => false,
            'projectItem' => $projectItem,
        ])
    </div>
</div>

{{-- Content Calendar Approval Modal --}}
<div class="ps-modal-overlay" id="cc-approve-modal-overlay"></div>
<div class="ps-modal" id="cc-approve-modal" style="max-width: 500px;">
    <div class="ps-modal-head">
        <div>
            <div class="ps-card-title" style="color: #059669; display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-patch-check-fill"></i> Approve Content Calendar
            </div>
            <div class="ps-card-sub">Please enter your mandatory remarks to approve this calendar.</div>
        </div>
        <button type="button" class="ps-modal-close" id="cc-close-approve-modal" aria-label="Close modal">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <form method="POST" action="{{ route('projects.content-calendar.approve', $projectItem) }}" id="cc-approve-form">
        @csrf
        @method('PATCH')
        <div class="ps-modal-body">
            <div class="ps-input-group" style="margin-bottom: 16px;">
                <label for="cc-remarks-input" class="ps-label" style="font-weight: 600; margin-bottom: 6px; display: block; color: #1e293b;">
                    Remarks <span style="color: #ef4444;">*</span>
                </label>
                <textarea
                    name="remarks"
                    id="cc-remarks-input"
                    class="ps-textarea"
                    rows="4"
                    placeholder="Enter approval remarks (required)..."
                    style="width: 100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; font-size: 14px; resize: vertical;"
                    required
                ></textarea>
                <div id="cc-remarks-error" style="color: #ef4444; font-size: 13px; margin-top: 4px; display: none;">Remarks are required to approve.</div>
            </div>
        </div>
        <div class="ps-modal-foot" style="display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid #f1f5f9; background-color: #f8fafc; border-bottom-left-radius: 8px; border-bottom-right-radius: 8px;">
            <button type="button" class="ps-btn text" id="cc-cancel-approve-btn" style="border: 1px solid #cbd5e1; color: #475569; background: white;">Cancel</button>
            <button type="submit" class="ps-btn" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; font-weight: 600;">Confirm & Approve</button>
        </div>
    </form>
</div>

{{-- Quick Extend Campaign Modal in Project Details --}}
@if($isDmDept && $lead)
<div class="ps-modal-overlay" id="projectExtendCampaignModalOverlay" style="display: none; z-index: 1300;"></div>
<div class="ps-modal" id="projectExtendCampaignModal" style="display: none; z-index: 1310; max-width: 620px;">
    <div class="ps-modal-head">
        <div class="ps-modal-title" style="font-size: 16px; font-weight: 800; color: #0f172a;">🔄 Quick Extend / Renew Campaign</div>
        <button type="button" class="ps-modal-close" onclick="closeProjectExtendModal()">&times;</button>
    </div>
    <form method="POST" id="projectExtendForm" action="">
        @csrf
        <div class="ps-modal-body" style="display: grid; gap: 14px; padding: 22px;">
            <div style="padding: 10px 14px; background: #fff7ed; border: 1px solid #fed7aa; border-radius: 10px; font-size: 12px; color: #9a3412;">
                Extending from original campaign: <strong id="projectExtendParentName">Campaign</strong>
            </div>

            <div class="ps-inline-grid">
                <div>
                    <label class="ps-label">New Campaign Name *</label>
                    <input type="text" id="proj_extend_campaign_name" name="campaign_name" required class="ps-input" style="min-height: 40px; font-size: 13px;">
                </div>
                <div>
                    <label class="ps-label">Ad Account Name</label>
                    <input type="text" id="proj_extend_ad_account_name" name="ad_account_name" class="ps-input" style="min-height: 40px; font-size: 13px;">
                </div>
            </div>

            <div class="ps-inline-grid">
                <div>
                    <label class="ps-label">Platform</label>
                    <select id="proj_extend_platform" name="platform" class="ps-select">
                        <option value="Facebook / Meta">Facebook / Meta</option>
                        <option value="Instagram">Instagram</option>
                        <option value="Google Ads">Google Ads</option>
                        <option value="YouTube Ads">YouTube Ads</option>
                        <option value="LinkedIn Ads">LinkedIn Ads</option>
                        <option value="SEO / SEM">SEO / SEM</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="ps-label">Status *</label>
                    <select id="proj_extend_status" name="status" required class="ps-select">
                        <option value="active" selected>Active</option>
                        <option value="paused">Paused</option>
                        <option value="expired">Expired</option>
                    </select>
                </div>
            </div>

            <div class="ps-inline-grid">
                <div>
                    <label class="ps-label">Budget Amount (₹)</label>
                    <input type="number" step="0.01" min="0" id="proj_extend_budget_amount" name="budget_amount" class="ps-input" style="min-height: 40px; font-size: 13px;">
                </div>
                <div>
                    <label class="ps-label">Budget Type</label>
                    <select id="proj_extend_budget_type" name="budget_type" class="ps-select">
                        <option value="Daily">Daily</option>
                        <option value="Monthly" selected>Monthly</option>
                        <option value="Total">Total</option>
                        <option value="Custom">Custom</option>
                    </select>
                </div>
            </div>

            <div class="ps-inline-grid">
                <div>
                    <label class="ps-label">Renewal Start Date</label>
                    <input type="date" id="proj_extend_start_date" name="start_date" class="ps-input" style="min-height: 40px; font-size: 13px;">
                </div>
                <div>
                    <label class="ps-label">Renewal End Date</label>
                    <input type="date" id="proj_extend_end_date" name="end_date" class="ps-input" style="min-height: 40px; font-size: 13px;">
                </div>
            </div>

            <div>
                <label class="ps-label">Remarks / Notes</label>
                <textarea id="proj_extend_remarks" name="remarks" rows="2" class="ps-textarea" style="min-height: 60px; padding: 10px; font-size: 13px;"></textarea>
            </div>
        </div>
        <div class="ps-modal-head" style="border-top: 1px solid #eef2f7; border-bottom: none; background: #fafcff; justify-content: flex-end; gap: 10px;">
            <button type="button" class="ps-btn" onclick="closeProjectExtendModal()">Cancel</button>
            <button type="submit" class="ps-btn ps-btn-primary" style="background: linear-gradient(135deg,#fe5f04,#ea580c); border-color:#ea580c; color:#fff; font-weight:800;">
                Confirm & Extend Campaign
            </button>
        </div>
    </form>
</div>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js" referrerpolicy="origin">

</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const updateModal = document.querySelector('[data-update-modal]');
    const updateModalOverlay = document.querySelector('[data-update-modal-overlay]');
    const updateOpenButtons = document.querySelectorAll('[data-open-update-modal]');
    const updateCloseButtons = document.querySelectorAll('[data-close-update-modal]');

    function setUpdateModalState(isOpen) {
        if (!updateModal || !updateModalOverlay) {
            return;
        }

        updateModal.classList.toggle('is-open', isOpen);
        updateModalOverlay.classList.toggle('is-open', isOpen);
        document.body.style.overflow = isOpen ? 'hidden' : '';
    }

    updateOpenButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            setUpdateModalState(true);
        });
    });

    updateCloseButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            setUpdateModalState(false);
        });
    });

    if (updateModalOverlay) {
        updateModalOverlay.addEventListener('click', function () {
            setUpdateModalState(false);
        });
    }

    const tabbar = document.querySelector('.ps-tabbar');
    const allTabButtons = Array.from(document.querySelectorAll('.ps-tabbar [data-tab-target]'));
    const maxVisibleTabs = 6;
    let moreWrapper = null;
    let moreButton = null;
    let moreLabel = null;
    let moreMenu = null;

    function syncMoreTabState() {
        if (!moreWrapper || !moreButton || !moreLabel || !moreMenu) {
            return;
        }
        const activeOverflowBtn = moreMenu.querySelector('[data-tab-target].is-active');
        if (activeOverflowBtn) {
            const labelText = (activeOverflowBtn.textContent || '').replace(/\s+/g, ' ').trim();
            moreButton.classList.add('is-active');
            moreLabel.textContent = labelText ? 'More: ' + labelText : 'More';
        } else {
            moreButton.classList.remove('is-active');
            moreLabel.textContent = 'More';
        }
    }

    function closeMoreMenu() {
        if (!moreWrapper || !moreButton) {
            return;
        }
        moreWrapper.classList.remove('is-open');
        moreButton.setAttribute('aria-expanded', 'false');
    }

    if (tabbar && allTabButtons.length > maxVisibleTabs) {
        moreWrapper = document.createElement('div');
        moreWrapper.className = 'ps-tab-more';

        moreButton = document.createElement('button');
        moreButton.type = 'button';
        moreButton.className = 'ps-tab-more-btn';
        moreButton.setAttribute('aria-haspopup', 'true');
        moreButton.setAttribute('aria-expanded', 'false');

        moreLabel = document.createElement('span');
        moreLabel.textContent = 'More';

        const chevron = document.createElement('span');
        chevron.className = 'ps-tab-more-chevron';
        chevron.innerHTML = '&#9662;';

        moreButton.appendChild(moreLabel);
        moreButton.appendChild(chevron);

        moreMenu = document.createElement('div');
        moreMenu.className = 'ps-tab-more-menu';
        moreMenu.setAttribute('role', 'menu');

        allTabButtons.slice(maxVisibleTabs).forEach(function (overflowBtn) {
            overflowBtn.setAttribute('role', 'menuitem');
            moreMenu.appendChild(overflowBtn);
        });

        moreWrapper.appendChild(moreButton);
        moreWrapper.appendChild(moreMenu);
        tabbar.appendChild(moreWrapper);

        moreButton.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = moreWrapper.classList.toggle('is-open');
            moreButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (moreWrapper && !moreWrapper.contains(e.target)) {
                closeMoreMenu();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeMoreMenu();
            }
        });

        syncMoreTabState();
    }

    allTabButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const target = button.getAttribute('data-tab-target');

            allTabButtons.forEach(function (item) {
                item.classList.toggle('is-active', item === button);
            });

            document.querySelectorAll('[data-tab-panel]').forEach(function (panel) {
                panel.classList.toggle('is-active', panel.getAttribute('data-tab-panel') === target);
            });

            syncMoreTabState();
            closeMoreMenu();

            if (target === 'dashboard') {
                setTimeout(function () {
                    window.dispatchEvent(new Event('resize'));
                }, 40);
            }
        });
    });

    document.querySelectorAll('[data-switch-tab]').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            const target = trigger.getAttribute('data-switch-tab');
            const targetBtn = document.querySelector('.ps-tabbar [data-tab-target="' + target + '"]');
            if (targetBtn) {
                targetBtn.click();
                targetBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });

    const dashChartEl = document.getElementById('psDashboardTaskChart');
    if (dashChartEl && typeof ApexCharts !== 'undefined') {
        try {
            const labels = JSON.parse(dashChartEl.getAttribute('data-labels') || '[]');
            const seriesData = JSON.parse(dashChartEl.getAttribute('data-series') || '[]');
            const colors = JSON.parse(dashChartEl.getAttribute('data-colors') || '[]');

            const dashChart = new ApexCharts(dashChartEl, {
                chart: {
                    type: 'bar',
                    height: 290,
                    toolbar: { show: false },
                    fontFamily: 'Inter, sans-serif',
                },
                series: [{
                    name: 'Tasks',
                    data: seriesData,
                }],
                colors: colors,
                plotOptions: {
                    bar: {
                        distributed: true,
                        borderRadius: 8,
                        columnWidth: '48%',
                        dataLabels: { position: 'top' },
                    },
                },
                dataLabels: {
                    enabled: true,
                    offsetY: -20,
                    style: {
                        fontSize: '12px',
                        fontWeight: 800,
                        colors: ['#0f172a'],
                    },
                },
                legend: { show: false },
                xaxis: {
                    categories: labels,
                    labels: {
                        style: {
                            fontSize: '12px',
                            fontWeight: 700,
                            colors: '#475569',
                        },
                    },
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                },
                yaxis: {
                    min: 0,
                    forceNiceScale: true,
                    labels: {
                        formatter: function (val) {
                            return Math.round(val);
                        },
                        style: {
                            fontSize: '11px',
                            colors: '#64748b',
                        },
                    },
                },
                grid: {
                    borderColor: '#eef2f7',
                    strokeDashArray: 4,
                    padding: { top: 12 },
                },
                tooltip: {
                    y: {
                        formatter: function (val) {
                            return val + (val === 1 ? ' task' : ' tasks');
                        },
                    },
                },
            });
            dashChart.render();
        } catch (err) {
            dashChartEl.innerHTML = '<div class="ps-dash-empty">Unable to render task status chart.</div>';
        }
    }

    if (window.jQuery && window.jQuery.fn.select2) {
        const $selects = window.jQuery('.ps-tl-select, .ps-employee-select');

        $selects.each(function () {
            const $select = window.jQuery(this);

            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }

            $select.select2({
                width: '100%',
                placeholder: $select.data('placeholder') || 'Select options',
                closeOnSelect: false,
            });

            $select.next('.select2-container').find('.select2-selection--multiple').addClass('ps-select2-selection');
        });
    }

    if (window.tinymce && document.getElementById('projectUpdateEditor')) {
        window.tinymce.remove('#projectUpdateEditor');
        window.tinymce.init({
            selector: 'textarea#projectUpdateEditor',
            base_url: 'https://cdn.jsdelivr.net/npm/tinymce@6.8.5',
            menubar: false,
            height: 280,
            plugins: 'lists link table code',
            toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link table | alignleft aligncenter alignright | code',
            content_style: 'body { font-family: Inter, sans-serif; font-size: 14px; }',
            setup: function (editor) {
                editor.on('change keyup', function () {
                    window.tinymce.triggerSave();
                });
            },
        });
    }

    document.querySelectorAll('form[action$="/updates"]').forEach(function (form) {
        form.addEventListener('submit', function () {
            if (window.tinymce) {
                window.tinymce.triggerSave();
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setUpdateModalState(false);
        }
    });

    // Content Calendar Approve Modal Logic
    const ccApproveBtn = document.getElementById('cc-approve-btn');
    const ccApproveModal = document.getElementById('cc-approve-modal');
    const ccApproveOverlay = document.getElementById('cc-approve-modal-overlay');
    const ccCancelBtn = document.getElementById('cc-cancel-approve-btn');
    const ccCloseBtn = document.getElementById('cc-close-approve-modal');
    const ccApproveForm = document.getElementById('cc-approve-form');
    const ccRemarksInput = document.getElementById('cc-remarks-input');
    const ccRemarksError = document.getElementById('cc-remarks-error');

    function setCcApproveModalState(isOpen) {
        if (!ccApproveModal || !ccApproveOverlay) return;
        ccApproveModal.classList.toggle('is-open', isOpen);
        ccApproveOverlay.classList.toggle('is-open', isOpen);
        document.body.style.overflow = isOpen ? 'hidden' : '';
        if (isOpen) {
            ccRemarksInput.value = '';
            ccRemarksError.style.display = 'none';
            ccRemarksInput.focus();
        }
    }

    if (ccApproveBtn) {
        ccApproveBtn.addEventListener('click', function () {
            setCcApproveModalState(true);
        });
    }

    if (ccCancelBtn) {
        ccCancelBtn.addEventListener('click', function () {
            setCcApproveModalState(false);
        });
    }

    if (ccCloseBtn) {
        ccCloseBtn.addEventListener('click', function () {
            setCcApproveModalState(false);
        });
    }

    if (ccApproveOverlay) {
        ccApproveOverlay.addEventListener('click', function () {
            setCcApproveModalState(false);
        });
    }

    if (ccApproveForm) {
        ccApproveForm.addEventListener('submit', function (e) {
            if (!ccRemarksInput.value.trim()) {
                e.preventDefault();
                ccRemarksError.style.display = 'block';
            } else {
                ccRemarksError.style.display = 'none';
            }
        });
    }

    // Also close CC Approve modal on Escape
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setCcApproveModalState(false);
        }
    });
});


</script>

@if($isContentCalendarDept && $contentCalendarSheetUrl)
<script>
(function () {
    'use strict';

    // ── Config ──────────────────────────────────────────────────────
    // Laravel endpoint — no CORS, no third-party proxy needed
    var FETCH_URL    = @json(route('projects.content-calendar-data', $projectItem));
    var REFRESH_SECS = 30;
    var ccTimer      = null;
    var ccCountdown  = REFRESH_SECS;

    // ── DOM refs ─────────────────────────────────────────────────────
    var tableArea  = document.getElementById('cc-table-area');
    var lastSynced = document.getElementById('cc-last-synced');
    var liveBadge  = document.getElementById('cc-live-badge');

    if (!tableArea) { return; }

    // ── CSV parser (handles quoted fields & embedded commas) ─────────
    function parseCsv(text) {
        var rows  = [];
        var lines = text.split(/\r?\n/);
        lines.forEach(function (line) {
            if (line.trim() === '') { return; }
            var row = [], inQuote = false, cell = '';
            for (var i = 0; i < line.length; i++) {
                var ch = line[i];
                if (ch === '"') {
                    if (inQuote && line[i + 1] === '"') { cell += '"'; i++; }
                    else { inQuote = !inQuote; }
                } else if (ch === ',' && !inQuote) {
                    row.push(cell.trim()); cell = '';
                } else {
                    cell += ch;
                }
            }
            row.push(cell.trim());
            rows.push(row);
        });
        return rows;
    }

    // ── Render one cell: auto-hyperlink URLs ─────────────────────────
    function renderCell(val) {
        if (!val || val.trim() === '') {
            return '<span style="color:#cbd5e1;">—</span>';
        }
        var str = String(val);
        if (/^https?:\/\//i.test(str)) {
            var display = str.length > 50 ? str.substring(0, 47) + '…' : str;
            return '<a href="' + escAttr(str) + '" target="_blank" rel="noopener noreferrer" class="cc-cell-link">'
                + escHtml(display) + '</a>';
        }
        return escHtml(str);
    }

    // ── Render parsed rows as a styled table ─────────────────────────
    function renderTable(rows) {
        if (!rows || rows.length === 0) {
            tableArea.innerHTML = '<div class="cc-empty-state">'
                + '<div class="cc-empty-icon">📭</div>'
                + '<div class="cc-empty-title">Sheet is Empty</div>'
                + '<div class="cc-empty-sub">Google Sheet-la data illai. Sheet-la data add pannunga — 30 seconds-la auto-refresh aagum.</div>'
                + '</div>';
            return;
        }

        var headerRow = rows[0];
        var dataRows  = rows.slice(1).filter(function (r) {
            return r.some(function (c) { return c && c.trim() !== ''; });
        });

        var countBadge = '<div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;">'
            + '<span style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.06em;">📊 ' + headerRow.length + ' Columns</span>'
            + '<span style="width:4px;height:4px;border-radius:50%;background:#d1d5db;display:inline-block;"></span>'
            + '<span style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.06em;">' + dataRows.length + ' Rows</span>'
            + '</div>';

        var html = countBadge + '<div class="cc-table-wrap"><table class="cc-table"><thead><tr>';
        headerRow.forEach(function (h, i) {
            html += '<th><span style="display:flex;align-items:center;gap:5px;">'
                + '<span style="opacity:.4;font-size:10px;">' + (i + 1) + '</span>'
                + escHtml(h || '–')
                + '</span></th>';
        });
        html += '</tr></thead><tbody>';

        if (dataRows.length === 0) {
            html += '<tr><td colspan="' + headerRow.length + '" style="text-align:center;color:#94a3b8;padding:32px;font-size:13px;">No data rows found</td></tr>';
        } else {
            dataRows.forEach(function (row) {
                html += '<tr>';
                headerRow.forEach(function (_, ci) {
                    html += '<td>' + renderCell(row[ci] || '') + '</td>';
                });
                html += '</tr>';
            });
        }

        html += '</tbody></table></div>';
        tableArea.innerHTML = html;
    }

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function escAttr(s) {
        return String(s).replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }

    // ── Core fetch — calls our own Laravel endpoint (no CORS) ────────
    function ccFetchSheet() {
        if (lastSynced) { lastSynced.textContent = 'Syncing…'; }
        if (liveBadge)  { liveBadge.style.borderColor = '#fde68a'; }

        fetch(FETCH_URL, {
            method:      'GET',
            credentials: 'same-origin',
            headers:     { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.error) { throw new Error(data.error); }
            var rows = parseCsv(data.csv);
            renderTable(rows);
            var now = new Date();
            ccCountdown = REFRESH_SECS;
            if (lastSynced) {
                lastSynced.textContent = 'Synced ' + now.toLocaleTimeString();
            }
            if (liveBadge) { liveBadge.style.borderColor = '#a7f3d0'; }
            scheduleCountdown();
        })
        .catch(function (err) {
            tableArea.innerHTML = '<div class="cc-error">'
                + '<strong>⚠ ' + escHtml(err.message) + '</strong><br>'
                + 'Sheet URL confirm pannunga — "Published to web" or "Anyone with link → Viewer" permission venum.<br><br>'
                + '<button onclick="ccFetchSheet()" style="padding:7px 14px;border-radius:8px;border:1px solid #fca5a5;background:#fff;color:#b91c1c;font-size:12px;font-weight:700;cursor:pointer;">↺ Retry</button>'
                + '</div>';
            if (lastSynced) { lastSynced.textContent = 'Sync failed'; }
            if (liveBadge)  { liveBadge.style.borderColor = '#fca5a5'; }
            if (ccTimer) { clearInterval(ccTimer); }
            ccCountdown = REFRESH_SECS;
            scheduleCountdown();
        });
    }

    // ── Countdown ticker ─────────────────────────────────────────────
    function scheduleCountdown() {
        if (ccTimer) { clearInterval(ccTimer); }
        ccTimer = setInterval(function () {
            ccCountdown--;
            if (lastSynced && lastSynced.textContent.indexOf('Synced') !== -1) {
                lastSynced.textContent = lastSynced.textContent.replace(/ · Next.*/, '')
                    + ' · Next in ' + ccCountdown + 's';
            }
            if (ccCountdown <= 0) {
                clearInterval(ccTimer);
                ccFetchSheet();
            }
        }, 1000);
    }

    // ── Tab activation wiring ─────────────────────────────────────────
    var ccPanel  = document.getElementById('content-calendar-panel');
    var ccTabBtn = document.getElementById('cc-tab-btn');

    if (ccPanel && ccPanel.classList.contains('is-active')) {
        ccFetchSheet();
    }

    if (ccTabBtn) {
        ccTabBtn.addEventListener('click', function () {
            if (ccTimer) { clearInterval(ccTimer); }
            ccCountdown = REFRESH_SECS;
            setTimeout(ccFetchSheet, 100);
        });
    }

    window.ccFetchSheet = ccFetchSheet;
})();


</script>
@endif

{{-- Support Portal Style Process Overlay for TL Allocation --}}
<div id="tlAllocationProcessOverlay" class="support-process-overlay" style="display: none;">
    <div class="support-process-card">
        <div class="support-process-icon-wrap">
            <div class="support-process-spinner"></div>
            <i class="bi bi-envelope-paper-fill support-process-icon"></i>
        </div>
        <h4 id="tlProcessOverlayTitle" class="support-process-title">Allocating TL &amp; Sending Email...</h4>
        <p id="tlProcessOverlaySubtitle" class="support-process-subtitle">Please wait while project allocation details are sent to allocated Team Lead(s)...</p>

        <div class="support-progress-wrapper">
            <div class="support-progress-bar">
                <div id="tlSupportProgressFill" class="support-progress-fill"></div>
            </div>
            <div class="support-progress-status">
                <span id="tlSupportProgressText">Connecting to server...</span>
                <span id="tlSupportProgressPercent">0%</span>
            </div>
        </div>
    </div>
</div>

{{-- TL Allocation Confirmation Modal --}}
<div id="tlConfirmModal" class="support-process-overlay" style="display: none;">
    <div class="support-process-card" style="width: 520px; max-width: calc(100vw - 32px); text-align: left; padding: 0; overflow: hidden;">
        <div style="background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); padding: 20px 24px; color: #ffffff; display: flex; align-items: center; justify-content: space-between;">
            <div>
                <h3 style="margin: 0; font-size: 18px; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                    <i class="bi bi-person-check-fill"></i> Confirm TL Allocation
                </h3>
                <p style="margin: 4px 0 0; font-size: 12px; opacity: 0.9;">Project #{{ $projectItem->id }} - {{ $projectItem->product_name ?: 'Product' }}</p>
            </div>
            <button type="button" id="tlConfirmCloseBtn" style="background: rgba(255,255,255,0.2); border: none; color: #fff; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; font-size: 18px; font-weight: 700; display: flex; align-items: center; justify-content: center;">✕</button>
        </div>

        <div style="padding: 24px;">
            <p style="font-size: 14px; font-weight: 700; color: #0f172a; margin: 0 0 8px;">Are you sure you want to allocate this project to the selected Team Lead(s)?</p>
            <p style="font-size: 13px; color: #475569; margin: 0 0 16px; line-height: 1.5;">
                An email notification with complete project details will be dispatched automatically to:
            </p>
            
            <div id="tlConfirmNamesList" style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 14px 16px; margin-bottom: 16px; font-size: 13px; color: #1e40af; font-weight: 700;">
                <!-- Selected TL names injected dynamically -->
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; font-size: 12px; color: #64748b; line-height: 1.6;">
                <strong>Project:</strong> {{ $projectItem->product_name ?: 'Product' }}<br>
                <strong>Client/Company:</strong> {{ $projectItem->lead?->company_name ?: $projectItem->lead?->contact_name ?: 'N/A' }}<br>
                <strong>Department:</strong> {{ $projectItem->department?->name ?: 'Production' }}
            </div>
        </div>

        <div style="padding: 16px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 12px;">
            <button type="button" id="tlConfirmCancelBtn" style="padding: 10px 18px; border-radius: 10px; border: 1px solid #cbd5e1; background: #fff; color: #334155; font-size: 13px; font-weight: 700; cursor: pointer;">Cancel</button>
            <button type="button" id="tlConfirmSubmitBtn" style="padding: 10px 22px; border-radius: 10px; border: none; background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: #fff; font-size: 13px; font-weight: 800; cursor: pointer; box-shadow: 0 4px 12px rgba(30,64,175,0.3);">
                Yes, Allocate &amp; Send Mail
            </button>
        </div>
    </div>
</div>

<style>
.support-process-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 99999;
    animation: fadeInOverlay 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes fadeInOverlay {
    from { opacity: 0; }
    to { opacity: 1; }
}
.support-process-card {
    background: #ffffff;
    border-radius: 24px;
    padding: 40px 36px;
    width: 460px;
    max-width: calc(100vw - 32px);
    box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.35);
    text-align: center;
    transform: scale(0.95);
    animation: scaleInCard 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes scaleInCard {
    to { transform: scale(1); }
}
.support-process-icon-wrap {
    position: relative;
    width: 80px;
    height: 80px;
    margin: 0 auto 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.support-process-spinner {
    position: absolute;
    inset: 0;
    border: 3.5px solid #dbeafe;
    border-top-color: #2563eb;
    border-radius: 50%;
    animation: spinOverlay 0.8s linear infinite;
}
@keyframes spinOverlay {
    to { transform: rotate(360deg); }
}
.support-process-icon {
    font-size: 32px;
    color: #2563eb;
}
.support-process-title {
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 8px;
}
.support-process-subtitle {
    font-size: 13px;
    color: #64748b;
    margin: 0 0 28px;
    line-height: 1.5;
}
.support-progress-wrapper {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 16px 20px;
}
.support-progress-bar {
    height: 8px;
    background: #e2e8f0;
    border-radius: 999px;
    overflow: hidden;
    margin-bottom: 12px;
}
.support-progress-fill {
    height: 100%;
    width: 0%;
    background: linear-gradient(90deg, #1d4ed8 0%, #3b82f6 100%);
    border-radius: 999px;
    transition: width 0.3s ease;
}
.support-progress-status {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var tlForm = document.getElementById('tl-allocation-form');
    var tlConfirmModal = document.getElementById('tlConfirmModal');
    var tlConfirmCloseBtn = document.getElementById('tlConfirmCloseBtn');
    var tlConfirmCancelBtn = document.getElementById('tlConfirmCancelBtn');
    var tlConfirmSubmitBtn = document.getElementById('tlConfirmSubmitBtn');
    var tlConfirmNamesList = document.getElementById('tlConfirmNamesList');
    var tlOverlay = document.getElementById('tlAllocationProcessOverlay');
    var progressInterval = null;

    if (!tlForm) return;

    tlForm.addEventListener('submit', function (e) {
        e.preventDefault();

        var selectEl = tlForm.querySelector('select[name="tl_user_ids[]"]');
        if (!selectEl) return;

        var selectedOptions = Array.from(selectEl.selectedOptions);
        if (selectedOptions.length === 0) {
            alert('Please select at least one Team Lead (TL) for allocation.');
            return;
        }

        var selectedNames = selectedOptions.map(function (opt) {
            return opt.text.split('|')[0].trim();
        });

        if (tlConfirmNamesList) {
            tlConfirmNamesList.innerHTML = '<div style="margin-bottom:6px; color:#475569; font-weight:600;">📧 Selected Team Lead(s):</div>' +
                selectedNames.map(function (name) {
                    return '<div style="font-size:14px; font-weight:800; color:#1e40af; margin-bottom:2px;">✓ ' + escapeHtml(name) + '</div>';
                }).join('');
        }

        if (tlConfirmModal) tlConfirmModal.style.display = 'flex';
    });

    function escapeHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function closeConfirmModal() {
        if (tlConfirmModal) tlConfirmModal.style.display = 'none';
    }

    if (tlConfirmCloseBtn) tlConfirmCloseBtn.addEventListener('click', closeConfirmModal);
    if (tlConfirmCancelBtn) tlConfirmCancelBtn.addEventListener('click', closeConfirmModal);

    if (tlConfirmSubmitBtn) {
        tlConfirmSubmitBtn.addEventListener('click', function () {
            closeConfirmModal();
            showTlProgressOverlay();
            setTimeout(function () {
                tlForm.submit();
            }, 600);
        });
    }

    function showTlProgressOverlay() {
        var fill = document.getElementById('tlSupportProgressFill');
        var percentText = document.getElementById('tlSupportProgressPercent');
        var statusText = document.getElementById('tlSupportProgressText');
        if (!tlOverlay || !fill || !percentText || !statusText) return;

        tlOverlay.style.display = 'flex';
        var currentProgress = 5;
        fill.style.width = currentProgress + '%';
        percentText.innerText = currentProgress + '%';
        statusText.innerText = 'Connecting to server...';

        if (progressInterval) clearInterval(progressInterval);

        progressInterval = setInterval(function() {
            if (currentProgress < 30) {
                currentProgress += Math.floor(Math.random() * 8) + 4;
                statusText.innerText = 'Building project & requirement details...';
            } else if (currentProgress < 75) {
                currentProgress += Math.floor(Math.random() * 6) + 3;
                statusText.innerText = 'Sending email notification to allocated Team Lead(s)...';
            } else if (currentProgress < 94) {
                currentProgress += Math.floor(Math.random() * 3) + 1;
                statusText.innerText = 'Finalizing TL project allocation...';
            }

            if (currentProgress > 94) {
                currentProgress = 94;
            }

            fill.style.width = currentProgress + '%';
            percentText.innerText = currentProgress + '%';
        }, 250);
    }
});


</script>

{{-- Support Portal Style Process Overlay for Team / Employee Allocation (Orange Theme) --}}
<div id="teamAllocationProcessOverlay" class="support-process-overlay" style="display: none;">
    <div class="support-process-card" style="border: 1px solid #ffedd5;">
        <div class="support-process-icon-wrap">
            <div class="support-process-spinner" style="border: 3.5px solid #ffedd5; border-top-color: #ea580c;"></div>
            <i class="bi bi-people-fill support-process-icon" style="color: #ea580c;"></i>
        </div>
        <h4 id="teamProcessOverlayTitle" class="support-process-title">Allocating Team &amp; Sending Email...</h4>
        <p id="teamProcessOverlaySubtitle" class="support-process-subtitle">Please wait while project details are sent to allocated Team Members...</p>

        <div class="support-progress-wrapper" style="background: #fff7ed; border-color: #ffedd5;">
            <div class="support-progress-bar" style="background: #fed7aa;">
                <div id="teamSupportProgressFill" class="support-progress-fill" style="background: linear-gradient(90deg, #ea580c 0%, #f97316 100%);"></div>
            </div>
            <div class="support-progress-status" style="color: #9a3412;">
                <span id="teamSupportProgressText">Connecting to server...</span>
                <span id="teamSupportProgressPercent">0%</span>
            </div>
        </div>
    </div>
</div>

{{-- Team Allocation Confirmation Modal (Orange Theme) --}}
<div id="teamConfirmModal" class="support-process-overlay" style="display: none;">
    <div class="support-process-card" style="width: 520px; max-width: calc(100vw - 32px); text-align: left; padding: 0; overflow: hidden; border: 1px solid #ffedd5;">
        <div style="background: linear-gradient(135deg, #ea580c 0%, #f97316 100%); padding: 20px 24px; color: #ffffff; display: flex; align-items: center; justify-content: space-between;">
            <div>
                <h3 style="margin: 0; font-size: 18px; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                    <i class="bi bi-people-fill"></i> Confirm Team Allocation
                </h3>
                <p style="margin: 4px 0 0; font-size: 12px; opacity: 0.95;">Project #{{ $projectItem->id }} - {{ $projectItem->product_name ?: 'Product' }}</p>
            </div>
            <button type="button" id="teamConfirmCloseBtn" style="background: rgba(255,255,255,0.2); border: none; color: #fff; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; font-size: 18px; font-weight: 700; display: flex; align-items: center; justify-content: center;">✕</button>
        </div>

        <div style="padding: 24px;">
            <p style="font-size: 14px; font-weight: 700; color: #0f172a; margin: 0 0 8px;">Are you sure you want to allocate these Team Members to this project?</p>
            <p style="font-size: 13px; color: #475569; margin: 0 0 16px; line-height: 1.5;">
                An email notification with complete project details will be dispatched automatically to:
            </p>
            
            <div id="teamConfirmNamesList" style="background: #fff7ed; border: 1px solid #ffedd5; border-radius: 12px; padding: 14px 16px; margin-bottom: 16px; font-size: 13px; color: #c2410c; font-weight: 700;">
                <!-- Selected Team Member names injected dynamically -->
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; font-size: 12px; color: #64748b; line-height: 1.6;">
                <strong>Project:</strong> {{ $projectItem->product_name ?: 'Product' }}<br>
                <strong>Client/Company:</strong> {{ $projectItem->lead?->company_name ?: $projectItem->lead?->contact_name ?: 'N/A' }}<br>
                <strong>Department:</strong> {{ $projectItem->department?->name ?: 'Production' }}
            </div>
        </div>

        <div style="padding: 16px 24px; background: #fff7ed; border-top: 1px solid #ffedd5; display: flex; justify-content: flex-end; gap: 12px;">
            <button type="button" id="teamConfirmCancelBtn" style="padding: 10px 18px; border-radius: 10px; border: 1px solid #cbd5e1; background: #fff; color: #334155; font-size: 13px; font-weight: 700; cursor: pointer;">Cancel</button>
            <button type="button" id="teamConfirmSubmitBtn" style="padding: 10px 22px; border-radius: 10px; border: none; background: linear-gradient(135deg, #ea580c 0%, #f97316 100%); color: #fff; font-size: 13px; font-weight: 800; cursor: pointer; box-shadow: 0 4px 12px rgba(234,88,12,0.35);">
                Yes, Allocate Team &amp; Send Mail
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var teamForm = document.getElementById('employee-allocation-form');
    var teamConfirmModal = document.getElementById('teamConfirmModal');
    var teamConfirmCloseBtn = document.getElementById('teamConfirmCloseBtn');
    var teamConfirmCancelBtn = document.getElementById('teamConfirmCancelBtn');
    var teamConfirmSubmitBtn = document.getElementById('teamConfirmSubmitBtn');
    var teamConfirmNamesList = document.getElementById('teamConfirmNamesList');
    var teamOverlay = document.getElementById('teamAllocationProcessOverlay');
    var teamProgressInterval = null;

    if (!teamForm) return;

    teamForm.addEventListener('submit', function (e) {
        e.preventDefault();

        var selectEl = teamForm.querySelector('select[name="employee_user_ids[]"]');
        if (!selectEl) return;

        var selectedOptions = Array.from(selectEl.selectedOptions);
        if (selectedOptions.length === 0) {
            alert('Please select at least one team member for allocation.');
            return;
        }

        var selectedNames = selectedOptions.map(function (opt) {
            return opt.text.split('|')[0].trim();
        });

        if (teamConfirmNamesList) {
            teamConfirmNamesList.innerHTML = '<div style="margin-bottom:6px; color:#9a3412; font-weight:600;">📧 Selected Team Member(s):</div>' +
                selectedNames.map(function (name) {
                    return '<div style="font-size:14px; font-weight:800; color:#ea580c; margin-bottom:2px;">✓ ' + escapeHtml(name) + '</div>';
                }).join('');
        }

        if (teamConfirmModal) teamConfirmModal.style.display = 'flex';
    });

    function escapeHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function closeTeamConfirmModal() {
        if (teamConfirmModal) teamConfirmModal.style.display = 'none';
    }

    if (teamConfirmCloseBtn) teamConfirmCloseBtn.addEventListener('click', closeTeamConfirmModal);
    if (teamConfirmCancelBtn) teamConfirmCancelBtn.addEventListener('click', closeTeamConfirmModal);

    if (teamConfirmSubmitBtn) {
        teamConfirmSubmitBtn.addEventListener('click', function () {
            closeTeamConfirmModal();
            showTeamProgressOverlay();
            setTimeout(function () {
                teamForm.submit();
            }, 600);
        });
    }

    function showTeamProgressOverlay() {
        var fill = document.getElementById('teamSupportProgressFill');
        var percentText = document.getElementById('teamSupportProgressPercent');
        var statusText = document.getElementById('teamSupportProgressText');
        if (!teamOverlay || !fill || !percentText || !statusText) return;

        teamOverlay.style.display = 'flex';
        var currentProgress = 5;
        fill.style.width = currentProgress + '%';
        percentText.innerText = currentProgress + '%';
        statusText.innerText = 'Connecting to server...';

        if (teamProgressInterval) clearInterval(teamProgressInterval);

        teamProgressInterval = setInterval(function() {
            if (currentProgress < 30) {
                currentProgress += Math.floor(Math.random() * 8) + 4;
                statusText.innerText = 'Preparing project details for team...';
            } else if (currentProgress < 75) {
                currentProgress += Math.floor(Math.random() * 6) + 3;
                statusText.innerText = 'Sending email notifications to team members...';
            } else if (currentProgress < 94) {
                currentProgress += Math.floor(Math.random() * 3) + 1;
                statusText.innerText = 'Finalizing team allocation...';
            }

            if (currentProgress > 94) {
                currentProgress = 94;
            }

            fill.style.width = currentProgress + '%';
            percentText.innerText = currentProgress + '%';
        }, 250);
    }
});


</script>
<script>
const allProjectCustomerCampaigns = @json($customerCampaigns ?? []);

function openProjectExtendModal(campaignOrId) {
    let campaign = null;
    if (typeof campaignOrId === 'object' && campaignOrId !== null) {
        campaign = campaignOrId;
    } else if (typeof campaignOrId === 'number' || typeof campaignOrId === 'string') {
        campaign = allProjectCustomerCampaigns.find(c => c.id == campaignOrId);
    }
    if (!campaign) {
        console.warn('Campaign not found for ID:', campaignOrId);
        return;
    }

    const form = document.getElementById('projectExtendForm');
    if (!form) return;
    form.action = '/projects/campaigns/' + campaign.id + '/extend';

    const parentNameEl = document.getElementById('projectExtendParentName');
    if (parentNameEl) {
        parentNameEl.textContent = campaign.campaign_name || ('Campaign #' + campaign.id);
    }

    let rawName = campaign.campaign_name || 'Campaign';
    let cleanBase = rawName.replace(/\s*\((Renewal|Extension)(\s*#?\d*)?\)/gi, '').trim();

    let extensionsCount = campaign.extensions ? campaign.extensions.length : 0;
    let nextIndex = extensionsCount + 1;
    let suggestedName = nextIndex > 1 ? `${cleanBase} (Renewal #${nextIndex})` : `${cleanBase} (Renewal)`;

    const nameInput = document.getElementById('proj_extend_campaign_name');
    if (nameInput) nameInput.value = suggestedName;

    const adAccInput = document.getElementById('proj_extend_ad_account_name');
    if (adAccInput) adAccInput.value = campaign.ad_account_name || '';

    const platformInput = document.getElementById('proj_extend_platform');
    if (platformInput) platformInput.value = campaign.platform || 'Facebook / Meta';

    const statusInput = document.getElementById('proj_extend_status');
    if (statusInput) statusInput.value = 'active';

    const budgetInput = document.getElementById('proj_extend_budget_amount');
    if (budgetInput) budgetInput.value = campaign.budget_amount || '';

    const budgetTypeInput = document.getElementById('proj_extend_budget_type');
    if (budgetTypeInput) budgetTypeInput.value = campaign.budget_type || 'Monthly';

    let nextStartDate = '';
    if (campaign.end_date) {
        let d = new Date(campaign.end_date);
        d.setDate(d.getDate() + 1);
        nextStartDate = d.toISOString().substring(0, 10);
    } else {
        nextStartDate = new Date().toISOString().substring(0, 10);
    }
    const startInput = document.getElementById('proj_extend_start_date');
    if (startInput) startInput.value = nextStartDate;

    const endInput = document.getElementById('proj_extend_end_date');
    if (endInput) endInput.value = '';

    const remarksInput = document.getElementById('proj_extend_remarks');
    if (remarksInput) remarksInput.value = 'Renewal from ' + cleanBase;

    const overlay = document.getElementById('projectExtendCampaignModalOverlay');
    const modal = document.getElementById('projectExtendCampaignModal');
    if (overlay) {
        overlay.classList.add('is-open');
        overlay.style.display = 'block';
    }
    if (modal) {
        modal.classList.add('is-open');
        modal.style.display = 'block';
    }
}

function closeProjectExtendModal() {
    const overlay = document.getElementById('projectExtendCampaignModalOverlay');
    const modal = document.getElementById('projectExtendCampaignModal');
    if (overlay) {
        overlay.classList.remove('is-open');
        overlay.style.display = 'none';
    }
    if (modal) {
        modal.classList.remove('is-open');
        modal.style.display = 'none';
    }
}

document.addEventListener('click', function(e) {
    const overlay = document.getElementById('projectExtendCampaignModalOverlay');
    if (overlay && e.target === overlay) {
        closeProjectExtendModal();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeProjectExtendModal();
        closeBugStatusModal();
        closeBugHistoryModal();
    }
});

/* ==========================================================================
   Bug Status Update & Remarks Modal (Developer & Tester)
   ========================================================================== */

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

let currentBugModalData = null;

function openBugStatusModalById(bugId, targetRole) {
    try {
        const bug = (window._bugDataMap && window._bugDataMap[bugId]) ? window._bugDataMap[bugId] : null;
        if (!bug) {
            console.error('Bug not found in _bugDataMap for ID:', bugId);
            return;
        }
        openBugStatusModalWithData(bug, targetRole);
    } catch (e) {
        console.error('Error in openBugStatusModalById:', e);
    }
}

function openBugStatusModalDirect(btn, targetRole) {
    try {
        if (typeof btn === 'number' || (typeof btn === 'string' && !isNaN(btn))) {
            openBugStatusModalById(Number(btn), targetRole);
            return;
        }
        let bug = null;
        const raw = btn ? btn.getAttribute('data-bug') : null;
        if (raw) {
            bug = JSON.parse(raw);
        } else if (btn && btn.getAttribute('data-bug-id')) {
            const bId = btn.getAttribute('data-bug-id');
            bug = window._bugDataMap ? window._bugDataMap[bId] : null;
        }
        if (!bug) return;
        openBugStatusModalWithData(bug, targetRole, btn ? btn.getAttribute('data-update-url') : null);
    } catch (e) {
        console.error('Error opening status modal:', e);
    }
}

function openBugStatusModalWithData(bug, targetRole, customUpdateUrl = null) {
    try {
        currentBugModalData = bug;

        const updateUrl = customUpdateUrl || bug.update_url;
        const form = document.getElementById('bugStatusForm');
        if (form && updateUrl) {
            form.action = updateUrl;
        }

        const idInput = document.getElementById('bsmBugId');
        if (idInput) idInput.value = bug.id;

        const typeInput = document.getElementById('bsmStatusType');
        if (typeInput) typeInput.value = targetRole || '';

        const title = document.getElementById('bsmTitle');
        if (title) {
            title.textContent = 'Update Bug Status (Bug #' + bug.index + ')';
        }

        const indexText = document.getElementById('bsmIndexText');
        if (indexText) {
            indexText.textContent = 'Bug #' + bug.index;
        }

        const descElem = document.getElementById('bsmDescSnippet');
        if (descElem) {
            descElem.textContent = bug.description || 'No description provided.';
        }

        const pBadge = document.getElementById('bsmPriorityBadge');
        if (pBadge && bug.priority_badge) {
            pBadge.innerHTML = `<span style="display:inline-flex; align-items:center; gap:4px; padding:2px 8px; border-radius:6px; background:${bug.priority_badge.bg}; color:${bug.priority_badge.color}; border:1px solid ${bug.priority_badge.border}; font-size:11px; font-weight:800;"><i class="bi ${bug.priority_badge.icon}"></i> ${escapeHtml(bug.priority)} Priority</span>`;
        }

        // Developer Status setup
        const devSelect = document.getElementById('bsmDevStatus');
        const devDisabled = document.getElementById('bsmDevStatusDisabled');
        const devBox = document.getElementById('bsmDevBox');
        const canEditDev = (bug.can_edit_dev === true || bug.can_edit_dev === 1);

        if (devSelect && devDisabled) {
            if (canEditDev) {
                devSelect.style.display = 'block';
                devSelect.disabled = false;
                devDisabled.style.display = 'none';
                devSelect.value = bug.dev_status || 'pending';
            } else {
                devSelect.style.display = 'none';
                devSelect.disabled = true;
                devDisabled.style.display = 'block';
                const dLabel = bug.dev_status_info ? bug.dev_status_info.label : (bug.dev_status || 'Pending');
                const dIcon = bug.dev_status_info ? bug.dev_status_info.icon : '⏳';
                devDisabled.innerHTML = `${dIcon} ${dLabel} <span style="font-size:10px; opacity:0.75; font-weight:500;">(Non-editable in Testing login)</span>`;
            }
        }

        // Tester Status setup
        const testerSelect = document.getElementById('bsmTesterStatus');
        const testerDisabled = document.getElementById('bsmTesterStatusDisabled');
        const testerBox = document.getElementById('bsmTesterBox');
        const canEditTester = (bug.can_edit_tester === true || bug.can_edit_tester === 1);

        if (testerSelect && testerDisabled) {
            if (canEditTester) {
                testerSelect.style.display = 'block';
                testerSelect.disabled = false;
                testerDisabled.style.display = 'none';
                testerSelect.value = bug.tester_status || 'pending';
            } else {
                testerSelect.style.display = 'none';
                testerSelect.disabled = true;
                testerDisabled.style.display = 'block';
                const tLabel = bug.tester_status_info ? bug.tester_status_info.label : (bug.tester_status || 'Pending');
                const tIcon = bug.tester_status_info ? bug.tester_status_info.icon : '⏳';
                testerDisabled.innerHTML = `${tIcon} ${tLabel} <span style="font-size:10px; opacity:0.75; font-weight:500;">(Non-editable in Developer login)</span>`;
            }
        }

        // Highlight based on target role
        if (devBox) devBox.style.borderColor = (targetRole === 'developer') ? '#0284c7' : '#bae6fd';
        if (testerBox) testerBox.style.borderColor = (targetRole === 'tester') ? '#7c3aed' : '#e9d5ff';

        // Previous Remarks display
        const prevBox = document.getElementById('bsmPrevRemarksBox');
        const prevDev = document.getElementById('bsmPrevDevRemarks');
        const prevTester = document.getElementById('bsmPrevTesterRemarks');
        let hasPrev = false;

        if (prevDev) {
            if (bug.developer_remarks) {
                prevDev.style.display = 'block';
                prevDev.querySelector('span').textContent = bug.developer_remarks;
                hasPrev = true;
            } else {
                prevDev.style.display = 'none';
            }
        }
        if (prevTester) {
            if (bug.tester_remarks) {
                prevTester.style.display = 'block';
                prevTester.querySelector('span').textContent = bug.tester_remarks;
                hasPrev = true;
            } else {
                prevTester.style.display = 'none';
            }
        }
        if (prevBox) {
            prevBox.style.display = hasPrev ? 'block' : 'none';
        }

        // Reset Remarks Input
        const remarksInput = document.getElementById('bsmRemarksInput');
        const remarksError = document.getElementById('bsmRemarksError');
        if (remarksInput) {
            remarksInput.value = '';
            remarksInput.style.borderColor = '#cbd5e1';
            if (targetRole === 'developer') {
                remarksInput.placeholder = 'Explain fixes applied, code modifications, or development progress (Mandatory)...';
            } else if (targetRole === 'tester') {
                remarksInput.placeholder = 'Explain QA verification findings, edge cases tested, or reopen/close reason (Mandatory)...';
            } else {
                remarksInput.placeholder = 'Enter reason or update notes (Mandatory)...';
            }
        }
        if (remarksError) {
            remarksError.style.display = 'none';
        }

        const overlay = document.getElementById('bug-status-modal-overlay');
        const modal = document.getElementById('bug-status-modal');
        if (overlay) {
            overlay.style.display = '';
            overlay.classList.add('is-open');
        }
        if (modal) {
            modal.style.display = '';
            modal.classList.add('is-open');
        }

        setTimeout(() => {
            if (targetRole === 'developer' && canEditDev && devSelect) {
                devSelect.focus();
            } else if (targetRole === 'tester' && canEditTester && testerSelect) {
                testerSelect.focus();
            } else if (remarksInput) {
                remarksInput.focus();
            }
        }, 80);
    } catch (e) {
        console.error('Error opening status modal with data:', e);
    }
}

function handleBugStatusChange(selectElem) {
    const isDev = (selectElem.getAttribute('data-title') || '').toLowerCase().includes('dev');
    openBugStatusModalDirect(selectElem, isDev ? 'developer' : 'tester');
}

function closeBugStatusModal() {
    currentBugModalData = null;
    const overlay = document.getElementById('bug-status-modal-overlay');
    const modal = document.getElementById('bug-status-modal');
    if (overlay) {
        overlay.classList.remove('is-open');
        overlay.style.display = '';
    }
    if (modal) {
        modal.classList.remove('is-open');
        modal.style.display = '';
    }
}

function submitBugStatusWithRemarks() {
    const remarksInput = document.getElementById('bsmRemarksInput');
    const remarksError = document.getElementById('bsmRemarksError');
    const val = remarksInput ? remarksInput.value.trim() : '';

    if (!val || val.length < 2) {
        if (remarksError) remarksError.style.display = 'block';
        if (remarksInput) {
            remarksInput.focus();
            remarksInput.style.borderColor = '#dc2626';
        }
        return;
    }

    const form = document.getElementById('bugStatusForm');
    if (!form) return;

    closeBugStatusModal();
    const submitBtn = document.getElementById('bsmSubmitBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="bi bi-arrow-repeat ps-spin-icon"></i> Updating...';
    }
    form.submit();
}

function openBugHistoryModalById(bugId) {
    try {
        const bug = (window._bugDataMap && window._bugDataMap[bugId]) ? window._bugDataMap[bugId] : null;
        if (!bug) {
            console.error('Bug not found for ID:', bugId);
            return;
        }
        openBugHistoryModalWithData(bug);
    } catch (e) {
        console.error('Error in openBugHistoryModalById:', e);
    }
}

function openBugHistoryModal(btn) {
    try {
        if (typeof btn === 'number' || (typeof btn === 'string' && !isNaN(btn))) {
            openBugHistoryModalById(Number(btn));
            return;
        }
        let bug = null;
        const raw = btn ? btn.getAttribute('data-bug') : null;
        if (raw) {
            bug = JSON.parse(raw);
        } else if (btn && btn.getAttribute('data-bug-id')) {
            const bId = btn.getAttribute('data-bug-id');
            bug = window._bugDataMap ? window._bugDataMap[bId] : null;
        }
        if (!bug) return;
        openBugHistoryModalWithData(bug);
    } catch (e) {
        console.error('Error opening bug history modal:', e);
    }
}

function openBugHistoryModalWithData(bug) {
    try {
        const indexBadge = document.getElementById('bhmIndexBadge');
        if (indexBadge) indexBadge.textContent = 'Bug #' + bug.index;

        const pBadge = document.getElementById('bhmPriorityBadge');
        if (pBadge && bug.priority_badge) {
            pBadge.innerHTML = `<span style="display:inline-flex; align-items:center; gap:4px; padding:3px 10px; border-radius:12px; background:${bug.priority_badge.bg}; color:${bug.priority_badge.color}; border:1px solid ${bug.priority_badge.border}; font-size:11px; font-weight:800;"><i class="bi ${bug.priority_badge.icon}"></i> ${escapeHtml(bug.priority)} Priority</span>`;
        }

        const repElem = document.getElementById('bhmReporter');
        if (repElem) repElem.textContent = 'Reported by ' + (bug.created_by || 'QA Tester') + ' • ' + (bug.created_at || 'Recently');

        const descElem = document.getElementById('bhmDescSnippet');
        if (descElem) descElem.textContent = bug.description || 'No description';

        renderBugTimeline(bug.status_history, bug);

        const overlay = document.getElementById('bug-history-modal-overlay');
        const modal = document.getElementById('bug-history-modal');
        if (overlay) {
            overlay.style.display = '';
            overlay.classList.add('is-open');
        }
        if (modal) {
            modal.style.display = '';
            modal.classList.add('is-open');
        }
    } catch (e) {
        console.error('Error opening bug history modal with data:', e);
    }
}

function closeBugHistoryModal() {
    const overlay = document.getElementById('bug-history-modal-overlay');
    const modal = document.getElementById('bug-history-modal');
    if (overlay) {
        overlay.classList.remove('is-open');
        overlay.style.display = '';
    }
    if (modal) {
        modal.classList.remove('is-open');
        modal.style.display = '';
    }
}

function renderBugTimeline(history, bug) {
    const remarksContainer = document.getElementById('bhmLatestRemarksContainer');
    if (remarksContainer) {
        let rHtml = '';
        if (bug.developer_remarks) {
            rHtml += `
                <div style="background: #f0f9ff; border: 1.5px solid #bae6fd; border-radius: 12px; padding: 10px 14px;">
                    <div style="font-size: 11px; font-weight: 800; color: #0369a1; text-transform: uppercase; margin-bottom: 3px; display: flex; align-items: center; gap: 6px;">
                        <span>🛠️</span> Latest Developer Remarks
                    </div>
                    <div style="font-size: 13px; color: #0c4a6e; font-weight: 600; line-height: 1.5;">${escapeHtml(bug.developer_remarks)}</div>
                </div>
            `;
        }
        if (bug.tester_remarks) {
            rHtml += `
                <div style="background: #faf5ff; border: 1.5px solid #e9d5ff; border-radius: 12px; padding: 10px 14px;">
                    <div style="font-size: 11px; font-weight: 800; color: #7e22ce; text-transform: uppercase; margin-bottom: 3px; display: flex; align-items: center; gap: 6px;">
                        <span>🧪</span> Latest Tester Remarks
                    </div>
                    <div style="font-size: 13px; color: #581c87; font-weight: 600; line-height: 1.5;">${escapeHtml(bug.tester_remarks)}</div>
                </div>
            `;
        }
        remarksContainer.innerHTML = rHtml;
        remarksContainer.style.display = rHtml ? 'flex' : 'none';
    }

    const list = document.getElementById('bhmTimelineList');
    if (!list) return;
    list.innerHTML = '';

    const entries = Array.isArray(history) ? history : [];
    if (entries.length === 0) {
        if (bug.developer_remarks || bug.tester_remarks) {
            let html = '';
            if (bug.developer_remarks) {
                html += createTimelineItemHtml({
                    role_type: 'developer',
                    user_name: 'Developer',
                    formatted_date: 'Recorded',
                    from_status: 'pending',
                    to_status: bug.dev_status?.label || 'ongoing',
                    remarks: bug.developer_remarks
                });
            }
            if (bug.tester_remarks) {
                html += createTimelineItemHtml({
                    role_type: 'tester',
                    user_name: bug.created_by || 'QA Tester',
                    formatted_date: 'Recorded',
                    from_status: 'pending',
                    to_status: bug.tester_status?.label || 'pending',
                    remarks: bug.tester_remarks
                });
            }
            list.innerHTML = html;
            return;
        }

        list.innerHTML = `
            <div style="text-align: center; padding: 28px 16px; background: #f8fafc; border-radius: 14px; border: 1.5px dashed #cbd5e1; color: #64748b;">
                <div style="font-size: 26px; margin-bottom: 6px;">📝</div>
                <div style="font-size: 13.5px; font-weight: 700; color: #334155;">No Status Updates Recorded Yet</div>
                <div style="font-size: 12px; margin-top: 4px;">When a Developer or Tester updates the status with mandatory remarks, each step will be logged here in chronological order.</div>
            </div>
        `;
        return;
    }

    let html = '<div style="position: absolute; top: 12px; bottom: 12px; left: 19px; width: 2px; background: #e2e8f0; z-index: 0;"></div>';
    entries.forEach((item) => {
        html += createTimelineItemHtml(item);
    });
    list.innerHTML = html;
}

function createTimelineItemHtml(item) {
    const isDev = (item.role_type === 'developer');
    const roleIcon = isDev ? '👨‍💻' : '🧪';
    const roleBadgeBg = isDev ? '#f0f9ff' : '#f5f3ff';
    const roleBadgeColor = isDev ? '#0284c7' : '#6d28d9';
    const roleBadgeBorder = isDev ? '#bae6fd' : '#ddd6fe';
    const roleName = isDev ? 'Developer' : 'QA Tester';

    const fromLabel = escapeHtml(item.from_status || 'pending');
    const toLabel = escapeHtml(item.to_status || 'updated');
    const remarks = escapeHtml(item.remarks || '');
    const dateStr = escapeHtml(item.formatted_date || item.created_at || 'Recently');
    const userName = escapeHtml(item.user_name || (isDev ? 'Developer' : 'Tester'));

    return `
        <div style="position: relative; z-index: 1; display: flex; gap: 14px; margin-bottom: 18px;">
            <div style="width: 40px; height: 40px; border-radius: 12px; background: ${roleBadgeBg}; border: 1.5px solid ${roleBadgeBorder}; color: ${roleBadgeColor}; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
                ${roleIcon}
            </div>
            <div style="flex: 1; background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 14px; padding: 12px 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 6px; background: ${roleBadgeBg}; color: ${roleBadgeColor}; border: 1px solid ${roleBadgeBorder}; text-transform: uppercase;">
                            ${roleName}
                        </span>
                        <strong style="font-size: 13px; color: #0f172a;">${userName}</strong>
                    </div>
                    <span style="font-size: 11.5px; color: #64748b; font-weight: 500;">
                        <i class="bi bi-clock"></i> ${dateStr}
                    </span>
                </div>
                <div style="display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 8px;">
                    <span style="padding: 2px 7px; border-radius: 6px; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 11px; text-transform: capitalize;">${fromLabel}</span>
                    <span style="color: #94a3b8;">➔</span>
                    <span style="padding: 2px 7px; border-radius: 6px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 11px; text-transform: capitalize;">${toLabel}</span>
                </div>
                <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-left: 3px solid ${roleBadgeColor}; border-radius: 6px; padding: 8px 12px; font-size: 12.5px; color: #1e293b; line-height: 1.5; white-space: pre-wrap; word-break: break-word;">
                    ${remarks}
                </div>
            </div>
        </div>
    `;
}

function handleProspectSubmit(event, form) {
    event.preventDefault();
    const btn = document.getElementById('prospectSubmitBtn');
    const btnText = document.getElementById('prospectSubmitBtnText');
    const feedback = document.getElementById('prospectFeedbackMsg');

    if (btn) btn.disabled = true;
    if (btnText) btnText.textContent = 'Saving...';
    if (feedback) feedback.style.display = 'none';

    const formData = new FormData(form);

    fetch(form.action, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
        },
        body: formData
    })
    .then(function (res) {
        return res.json().then(function (data) {
            return { status: res.status, data: data };
        });
    })
    .then(function (result) {
        if (btn) btn.disabled = false;
        if (btnText) btnText.textContent = 'Save Prospect Details';

        const data = result.data;
        if (result.status >= 200 && result.status < 300 && data.success) {
            // Update Card 1: Expected Date
            const cardDate = document.getElementById('prospectCardExpectedDate');
            const cardDateSub = document.getElementById('prospectCardExpectedDateSub');
            if (cardDate) {
                cardDate.textContent = data.expected_date_formatted || 'Not Set';
            }
            if (cardDateSub) {
                cardDateSub.textContent = data.expected_date ? 'Target updated' : 'No date specified yet';
            }

            // Update Card 2: Expected Value
            const cardValue = document.getElementById('prospectCardExpectedValue');
            if (cardValue) {
                cardValue.textContent = data.expected_value_formatted || 'Not Set';
            }

            // Show success feedback
            if (feedback) {
                feedback.style.display = 'inline-flex';
                feedback.style.color = '#15803d';
                feedback.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + (data.message || 'Prospect details updated successfully.');
                setTimeout(function () {
                    feedback.style.display = 'none';
                }, 4000);
            }

            if (typeof window.showNotification === 'function') {
                window.showNotification('success', data.message || 'Prospect details updated successfully.');
            }
        } else {
            const errorMsg = (data && data.message) ? data.message : 'Failed to update prospect details.';
            if (feedback) {
                feedback.style.display = 'inline-flex';
                feedback.style.color = '#dc2626';
                feedback.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> ' + errorMsg;
            }
            alert(errorMsg);
        }
    })
    .catch(function (err) {
        if (btn) btn.disabled = false;
        if (btnText) btnText.textContent = 'Save Prospect Details';
        console.error('Prospect update error:', err);
        form.submit();
    });
}

(function () {
    const viewBtns = document.querySelectorAll('[data-ps-task-view]');
    const tableView = document.getElementById('psTaskTableView');
    const kanbanView = document.getElementById('psTaskKanbanView');
    const toastEl = document.getElementById('psTaskToast');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
    let toastTimer = null;

    function showPsTaskToast(msg, type = 'success') {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.className = `ps-task-toast is-visible is-${type}`;
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2500);
    }

    viewBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const target = this.getAttribute('data-ps-task-view') || 'table';
            viewBtns.forEach(b => {
                const active = b.getAttribute('data-ps-task-view') === target;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            if (tableView) tableView.style.display = target === 'table' ? '' : 'none';
            if (kanbanView) kanbanView.classList.toggle('is-active', target === 'kanban');
        });
    });

    function refreshPsKanbanMeta() {
        document.querySelectorAll('[data-ps-kcol]').forEach(col => {
            const titleText = col.querySelector('.ps-task-kcol-title span:last-child')?.textContent?.trim() || 'tasks';
            const dz = col.querySelector('[data-ps-kdropzone]');
            const countEl = col.querySelector('[data-ps-kcount]');
            if (!dz) return;
            const cards = dz.querySelectorAll('[data-ps-kcard]');
            if (countEl) countEl.textContent = String(cards.length);
            const emptyEl = dz.querySelector('.ps-task-kempty');
            if (cards.length === 0) {
                if (!emptyEl) {
                    const div = document.createElement('div');
                    div.className = 'ps-task-kempty';
                    div.textContent = `No ${titleText.toLowerCase()} tasks`;
                    dz.appendChild(div);
                }
            } else if (emptyEl) {
                emptyEl.remove();
            }
        });
    }

    async function updatePsTaskStatus(taskId, newStatus, updateUrl, oldStatus = null) {
        if (!taskId || !newStatus || !updateUrl) return;
        const card = document.querySelector(`[data-ps-kcard][data-task-id="${taskId}"]`);
        const tableSelect = document.querySelector(`[data-ps-task-status-select][data-task-id="${taskId}"]`);
        const targetDz = document.querySelector(`[data-ps-kdropzone="${newStatus}"]`);
        const prevStatus = oldStatus || card?.getAttribute('data-status');

        if (card && targetDz && prevStatus !== newStatus) {
            targetDz.prepend(card);
            card.setAttribute('data-status', newStatus);
            const cardSel = card.querySelector('[data-ps-kcard-select]');
            if (cardSel) cardSel.value = newStatus;
            refreshPsKanbanMeta();
        }
        if (tableSelect) tableSelect.value = newStatus;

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
            if (!res.ok) throw new Error('Failed');
            showPsTaskToast('Task status updated', 'success');
        } catch (err) {
            if (card && prevStatus) {
                const oldDz = document.querySelector(`[data-ps-kdropzone="${prevStatus}"]`);
                if (oldDz) oldDz.prepend(card);
                card.setAttribute('data-status', prevStatus);
                const cardSel = card.querySelector('[data-ps-kcard-select]');
                if (cardSel) cardSel.value = prevStatus;
                if (tableSelect) tableSelect.value = prevStatus;
                refreshPsKanbanMeta();
            }
            showPsTaskToast('Could not update status', 'error');
        }
    }

    document.querySelectorAll('[data-ps-task-status-select]').forEach(sel => {
        sel.addEventListener('change', function () {
            updatePsTaskStatus(this.getAttribute('data-task-id'), this.value, this.getAttribute('data-update-url'));
        });
    });

    document.querySelectorAll('[data-ps-kcard-select]').forEach(sel => {
        sel.addEventListener('change', function () {
            const card = this.closest('[data-ps-kcard]');
            if (!card) return;
            updatePsTaskStatus(card.getAttribute('data-task-id'), this.value, card.getAttribute('data-update-url'));
        });
    });

    let draggedPsCard = null;
    document.querySelectorAll('[data-ps-kcard][draggable="true"]').forEach(card => {
        card.addEventListener('dragstart', function (e) {
            draggedPsCard = this;
            this.classList.add('is-dragging');
            if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
        });
        card.addEventListener('dragend', function () {
            this.classList.remove('is-dragging');
            draggedPsCard = null;
            document.querySelectorAll('[data-ps-kdropzone]').forEach(dz => dz.classList.remove('is-drag-over'));
        });
    });

    function bindPsDropzoneEvents(dz) {
        if (!dz || dz.dataset.psDzBound === '1') return;
        dz.dataset.psDzBound = '1';

        dz.addEventListener('dragover', function (e) {
            if (!draggedPsCard) return;
            e.preventDefault();
            this.classList.add('is-drag-over');
        });
        dz.addEventListener('dragleave', function () {
            this.classList.remove('is-drag-over');
        });
        dz.addEventListener('drop', function (e) {
            if (!draggedPsCard) return;
            e.preventDefault();
            this.classList.remove('is-drag-over');
            const newStatus = this.getAttribute('data-ps-kdropzone');
            updatePsTaskStatus(
                draggedPsCard.getAttribute('data-task-id'),
                newStatus,
                draggedPsCard.getAttribute('data-update-url')
            );
        });
    }

    document.querySelectorAll('[data-ps-kdropzone]').forEach(bindPsDropzoneEvents);

    const psKanbanBoard = document.getElementById('psTaskKanbanView');
    const psProjectId = psKanbanBoard ? Number(psKanbanBoard.getAttribute('data-project-id')) : null;
    const psPalette = ['#ea580c', '#2563eb', '#16a34a', '#7c3aed', '#db2777', '#0891b2', '#d97706', '#dc2626', '#4f46e5', '#475569'];
    let draggedPsCol = null;

    function escapePsHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function closeAllPsColorPopovers(exceptEl = null) {
        document.querySelectorAll('[data-ps-color-popover].is-open').forEach(pop => {
            if (pop !== exceptEl) pop.classList.remove('is-open');
        });
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('[data-ps-color-popover]') && !e.target.closest('[data-ps-open-color-popover]')) {
            closeAllPsColorPopovers();
        }
    });

    async function persistPsColumnColor(col, hexColor) {
        const popover = col.querySelector('[data-ps-color-popover]');
        const updateUrl = popover ? popover.getAttribute('data-update-url') : '';
        if (!updateUrl) return;

        const prevColor = col.style.getPropertyValue('--col-color');
        col.style.setProperty('--col-color', hexColor);
        popover.querySelectorAll('.ps-task-color-swatch').forEach(sw => {
            sw.classList.toggle('is-selected', (sw.getAttribute('data-ps-pick-color') || '').toLowerCase() === hexColor.toLowerCase());
        });
        const nativeInput = popover.querySelector('[data-ps-native-color]');
        if (nativeInput) nativeInput.value = hexColor;

        try {
            const res = await fetch(updateUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ color: hexColor })
            });
            if (!res.ok) throw new Error('Failed');
            showPsTaskToast('Column color updated', 'success');
        } catch (err) {
            col.style.setProperty('--col-color', prevColor);
            showPsTaskToast('Could not update column color', 'error');
        }
    }

    async function persistPsColumnOrder() {
        if (!psKanbanBoard) return;
        const reorderUrl = psKanbanBoard.getAttribute('data-reorder-url');
        if (!reorderUrl) return;
        const order = Array.from(psKanbanBoard.querySelectorAll('[data-ps-kcol][data-status-id]'))
            .map(c => Number(c.getAttribute('data-status-id')))
            .filter(id => id > 0);
        if (!order.length) return;

        try {
            const res = await fetch(reorderUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    order: order,
                    production_initiation_id: psProjectId
                })
            });
            if (!res.ok) throw new Error('Failed');
            showPsTaskToast('Column order saved', 'success');
        } catch (err) {
            showPsTaskToast('Could not save column order', 'error');
        }
    }

    function bindPsColumnControls(col) {
        if (!col || col.dataset.psColBound === '1') return;
        col.dataset.psColBound = '1';

        const dz = col.querySelector('[data-ps-kdropzone]');
        if (dz) bindPsDropzoneEvents(dz);

        const head = col.querySelector('.ps-task-kcol-head[draggable="true"]');
        if (head) {
            head.addEventListener('dragstart', function (e) {
                if (e.target.closest('button, input, [data-ps-color-popover]')) {
                    e.preventDefault();
                    return;
                }
                draggedPsCol = col;
                col.classList.add('is-col-dragging');
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', 'col:' + (col.getAttribute('data-status-id') || ''));
                }
            });
            head.addEventListener('dragend', function () {
                col.classList.remove('is-col-dragging');
                draggedPsCol = null;
                document.querySelectorAll('[data-ps-kcol].is-col-drag-over').forEach(c => c.classList.remove('is-col-drag-over'));
            });
        }

        col.addEventListener('dragover', function (e) {
            if (!draggedPsCol || draggedPsCol === col) return;
            e.preventDefault();
            col.classList.add('is-col-drag-over');
        });
        col.addEventListener('dragleave', function () {
            col.classList.remove('is-col-drag-over');
        });
        col.addEventListener('drop', function (e) {
            if (!draggedPsCol || draggedPsCol === col || !psKanbanBoard) return;
            e.preventDefault();
            col.classList.remove('is-col-drag-over');
            const rect = col.getBoundingClientRect();
            const insertAfter = (e.clientX - rect.left) > (rect.width / 2);
            if (insertAfter) {
                col.after(draggedPsCol);
            } else {
                col.before(draggedPsCol);
            }
            persistPsColumnOrder();
        });

        const colorBtn = col.querySelector('[data-ps-open-color-popover]');
        const popover = col.querySelector('[data-ps-color-popover]');
        if (colorBtn && popover) {
            colorBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                const willOpen = !popover.classList.contains('is-open');
                closeAllPsColorPopovers(willOpen ? popover : null);
                popover.classList.toggle('is-open', willOpen);
            });
            popover.querySelectorAll('[data-ps-pick-color]').forEach(sw => {
                sw.addEventListener('click', function () {
                    const hex = this.getAttribute('data-ps-pick-color');
                    if (hex) {
                        persistPsColumnColor(col, hex);
                        closeAllPsColorPopovers();
                    }
                });
            });
            const nativeInput = popover.querySelector('[data-ps-native-color]');
            if (nativeInput) {
                nativeInput.addEventListener('change', function () {
                    if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) {
                        persistPsColumnColor(col, this.value);
                    }
                });
            }
        }

        const delBtn = col.querySelector('[data-ps-delete-kanban-status]');
        if (delBtn) {
            delBtn.addEventListener('click', async function () {
                const statusId = col.getAttribute('data-status-id');
                const statusName = col.querySelector('.ps-task-kcol-title span:last-child')?.textContent || 'this status';
                if (!statusId || !confirm(`Delete status "${statusName}"? Any tasks in it will move to Pending.`)) {
                    return;
                }

                try {
                    const res = await fetch(`{{ url('/projects/tasks/statuses') }}/${statusId}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) throw new Error(data.message || 'Delete failed');

                    const pendingDz = document.querySelector('[data-ps-kdropzone="pending"]');
                    if (pendingDz) {
                        col.querySelectorAll('[data-ps-kcard]').forEach(card => {
                            card.setAttribute('data-status', 'pending');
                            pendingDz.prepend(card);
                        });
                    }
                    col.remove();
                    refreshPsKanbanMeta();
                    showPsTaskToast('Status removed', 'success');
                } catch (err) {
                    showPsTaskToast(err.message || 'Could not delete status', 'error');
                }
            });
        }
    }

    document.querySelectorAll('[data-ps-kcol]').forEach(bindPsColumnControls);

    const psAddTriggerBtn = document.getElementById('psKanbanAddTrigger');
    const psAddFormEl = document.getElementById('psKanbanAddForm');
    const psAddCancelBtn = document.getElementById('psKanbanAddCancel');
    const psNewStatusNameInput = document.getElementById('psNewStatusName');
    const psNewStatusColorInput = document.getElementById('psNewStatusColor');
    const psAddColEl = document.getElementById('psKanbanAddCol');

    if (psAddTriggerBtn && psAddFormEl && psNewStatusNameInput) {
        psAddTriggerBtn.addEventListener('click', function () {
            psAddTriggerBtn.style.display = 'none';
            psAddFormEl.classList.add('is-open');
            psNewStatusNameInput.focus();
        });

        if (psAddCancelBtn) {
            psAddCancelBtn.addEventListener('click', function () {
                psAddFormEl.reset();
                psAddFormEl.classList.remove('is-open');
                psAddTriggerBtn.style.display = 'flex';
            });
        }

        document.querySelectorAll('[data-ps-new-color]').forEach(sw => {
            sw.addEventListener('click', function () {
                const hex = this.getAttribute('data-ps-new-color');
                if (!hex) return;
                if (psNewStatusColorInput) psNewStatusColorInput.value = hex;
                document.querySelectorAll('[data-ps-new-color]').forEach(s => s.classList.toggle('is-selected', s === sw));
            });
        });

        if (psNewStatusColorInput) {
            psNewStatusColorInput.addEventListener('input', function () {
                const val = this.value.toLowerCase();
                document.querySelectorAll('[data-ps-new-color]').forEach(s => {
                    s.classList.toggle('is-selected', (s.getAttribute('data-ps-new-color') || '').toLowerCase() === val);
                });
            });
        }

        psAddFormEl.addEventListener('submit', async function (e) {
            e.preventDefault();
            const storeUrl = psAddFormEl.getAttribute('data-store-url');
            const name = psNewStatusNameInput.value.trim();
            const color = psNewStatusColorInput ? psNewStatusColorInput.value : '#7c3aed';
            if (!name || !storeUrl) return;

            const submitBtn = document.getElementById('psKanbanAddSubmit');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const res = await fetch(storeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        name: name,
                        color: color,
                        production_initiation_id: psProjectId
                    })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success || !data.status) {
                    throw new Error(data.message || 'Could not add status');
                }

                const st = data.status;
                const newCol = document.createElement('div');
                newCol.className = 'ps-task-kcol';
                newCol.setAttribute('data-ps-kcol', st.slug);
                newCol.setAttribute('data-status-id', st.id);
                newCol.setAttribute('data-is-default', '0');
                newCol.style.setProperty('--col-color', st.color);

                const swatchesHtml = psPalette.map(hex => `
                    <button type="button"
                            class="ps-task-color-swatch ${st.color.toLowerCase() === hex.toLowerCase() ? 'is-selected' : ''}"
                            data-ps-pick-color="${hex}"
                            style="background:${hex};"
                            title="${hex}"></button>
                `).join('');

                newCol.innerHTML = `
                    <div class="ps-task-kcol-head" draggable="true" title="Drag column to reorder">
                        <div class="ps-task-kcol-title">
                            <span class="ps-task-kgrip" aria-hidden="true">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.8"/><circle cx="15" cy="6" r="1.8"/><circle cx="9" cy="12" r="1.8"/><circle cx="15" cy="12" r="1.8"/><circle cx="9" cy="18" r="1.8"/><circle cx="15" cy="18" r="1.8"/></svg>
                            </span>
                            <span class="ps-task-kdot"></span>
                            <span>${escapePsHtml(st.name)}</span>
                        </div>
                        <div class="ps-task-kcol-actions">
                            <span class="ps-task-kcount" data-ps-kcount="${escapePsHtml(st.slug)}">0</span>
                            <button type="button" class="ps-task-kcolor-btn" data-ps-open-color-popover title="Change column color" aria-label="Change column color">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                            </button>
                            <button type="button" class="ps-task-kdel-btn" data-ps-delete-kanban-status title="Delete status" aria-label="Delete status">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
                            </button>
                            <div class="ps-task-color-popover" data-ps-color-popover data-update-url="{{ url('/projects/tasks/statuses') }}/${st.id}">
                                <div class="ps-task-color-grid">${swatchesHtml}</div>
                                <div class="ps-task-color-custom">
                                    <span>Custom</span>
                                    <input type="color" class="ps-task-color-native" data-ps-native-color value="${escapePsHtml(st.color)}">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ps-task-kcol-body" data-ps-kdropzone="${escapePsHtml(st.slug)}">
                        <div class="ps-task-kempty">No ${escapePsHtml(st.name.toLowerCase())} tasks</div>
                    </div>
                `;

                if (psKanbanBoard && psAddColEl) {
                    psKanbanBoard.insertBefore(newCol, psAddColEl);
                    bindPsColumnControls(newCol);
                }

                psAddFormEl.reset();
                psAddFormEl.classList.remove('is-open');
                psAddTriggerBtn.style.display = 'flex';
                showPsTaskToast(`Status "${st.name}" added`, 'success');
            } catch (err) {
                showPsTaskToast(err.message || 'Could not add status', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    const psDocForm = document.getElementById('psDocumentUploadForm');
    const psDocFileInput = document.getElementById('psDocumentFileInput');
    const psDocFileError = document.getElementById('psDocumentFileError');
    const psDocSubmitBtn = document.getElementById('psDocSubmitBtn');
    const maxDocBytes = 10 * 1024 * 1024;
    let isPsDocSubmitting = false;

    function validatePsDocFileSize() {
        if (!psDocFileInput || !psDocFileError) return true;
        const file = psDocFileInput.files && psDocFileInput.files[0];
        if (file && file.size > maxDocBytes) {
            psDocFileError.textContent = 'Document size must not exceed 10 MB.';
            psDocFileError.style.display = 'block';
            psDocFileInput.value = '';
            return false;
        }
        psDocFileError.textContent = '';
        psDocFileError.style.display = 'none';
        return true;
    }

    if (psDocFileInput) {
        psDocFileInput.addEventListener('change', validatePsDocFileSize);
    }

    if (psDocForm) {
        psDocForm.addEventListener('submit', function (e) {
            if (!validatePsDocFileSize() || isPsDocSubmitting) {
                e.preventDefault();
                return;
            }
            isPsDocSubmitting = true;
            if (psDocSubmitBtn) {
                psDocSubmitBtn.disabled = true;
                psDocSubmitBtn.style.opacity = '0.65';
                psDocSubmitBtn.style.cursor = 'not-allowed';
                const labelSpan = psDocSubmitBtn.querySelector('span');
                if (labelSpan) labelSpan.textContent = 'Uploading...';
            }
        });
    }

    window.openPsDocumentModal = function () {
        const overlay = document.getElementById('ps-doc-modal-overlay');
        const modal = document.getElementById('ps-doc-modal');
        if (overlay) overlay.classList.add('is-open');
        if (modal) modal.classList.add('is-open');
        const nameInput = document.getElementById('psDocumentNameInput');
        if (nameInput) setTimeout(() => nameInput.focus(), 40);
    };

    window.closePsDocumentModal = function () {
        const overlay = document.getElementById('ps-doc-modal-overlay');
        const modal = document.getElementById('ps-doc-modal');
        if (overlay) overlay.classList.remove('is-open');
        if (modal) modal.classList.remove('is-open');
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            window.closePsDocumentModal();
            window.hidePsPolicyModal();
            window.closePsSupportTaskModal();
        }
    });

    const psCutoffInfo = @json($taskCutoffInfo ?? []);
    let psIsTaskAllowed = Boolean(@json($isTaskCreationAllowed ?? false));
    let psSecondsRemaining = parseInt(psCutoffInfo.seconds_remaining, 10) || 0;

    window.showPsPolicyModal = function () {
        const overlay = document.getElementById('ps-policy-modal-overlay');
        const modal = document.getElementById('ps-policy-modal');
        if (overlay) overlay.classList.add('is-open');
        if (modal) modal.classList.add('is-open');
    };

    window.hidePsPolicyModal = function () {
        const overlay = document.getElementById('ps-policy-modal-overlay');
        const modal = document.getElementById('ps-policy-modal');
        if (overlay) overlay.classList.remove('is-open');
        if (modal) modal.classList.remove('is-open');
    };

    window.openPsSupportTaskModal = function () {
        const overlay = document.getElementById('ps-support-task-overlay');
        const modal = document.getElementById('ps-support-task-modal');
        if (overlay) overlay.classList.add('is-open');
        if (modal) modal.classList.add('is-open');
        if (window.jQuery && window.jQuery.fn.select2) {
            const $sel = window.jQuery('#psSupportAssignees');
            if ($sel.length && !$sel.hasClass('select2-hidden-accessible')) {
                $sel.select2({ width: '100%', placeholder: 'Select team members', closeOnSelect: false, dropdownParent: window.jQuery('#ps-support-task-modal') });
            }
        }
    };

    window.closePsSupportTaskModal = function () {
        const overlay = document.getElementById('ps-support-task-overlay');
        const modal = document.getElementById('ps-support-task-modal');
        if (overlay) overlay.classList.remove('is-open');
        if (modal) modal.classList.remove('is-open');
    };

    const psTaskNoticeBtn = document.getElementById('psTaskNoticeBtn');
    if (psTaskNoticeBtn) {
        psTaskNoticeBtn.addEventListener('click', window.showPsPolicyModal);
    }

    function applyPsCutoffClosed() {
        const addBtn = document.getElementById('psAddTaskBtn');
        const extraSupportBtn = document.getElementById('psSupportTaskBtn');
        const emptyAddBtn = document.getElementById('psEmptyAddTaskBtn');
        const badge = document.getElementById('psPolicyStatusBadge');
        const box = document.getElementById('psPolicyStatusBox');

        if (extraSupportBtn) extraSupportBtn.style.display = 'none';
        [addBtn, emptyAddBtn].forEach(btn => {
            if (!btn) return;
            btn.removeAttribute('href');
            btn.setAttribute('title', 'Add Support Task (Daily task creation closed at 11:00 AM)');
            btn.innerHTML = '<i class="bi bi-plus-lg"></i> <span>Add Support Task</span>';
            btn.onclick = function (e) {
                e.preventDefault();
                window.openPsSupportTaskModal();
            };
        });
        if (badge) {
            badge.textContent = 'Closed for Today (Support Tasks Allowed)';
            badge.style.color = '#c2410c';
        }
        if (box) {
            box.style.background = '#fff7ed';
            box.style.borderColor = '#fed7aa';
        }
    }

    if (psIsTaskAllowed && psSecondsRemaining > 0) {
        const psCutoffTimer = setInterval(function () {
            psSecondsRemaining--;
            if (psSecondsRemaining <= 0) {
                psIsTaskAllowed = false;
                clearInterval(psCutoffTimer);
                applyPsCutoffClosed();
            }
        }, 1000);
    }

    const psSupportDesc = document.getElementById('psSupportTaskDesc');
    const psSupportCharCount = document.getElementById('psSupportCharCount');
    if (psSupportDesc && psSupportCharCount) {
        psSupportDesc.addEventListener('input', function () {
            const len = this.value.trim().length;
            psSupportCharCount.textContent = len + ' / 40 min chars';
            psSupportCharCount.style.color = len >= 40 ? '#16a34a' : '#64748b';
        });
    }

    const psSupportForm = document.getElementById('psSupportTaskForm');
    if (psSupportForm) {
        let isSupportSubmitting = false;
        psSupportForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (isSupportSubmitting) return;

            const errBox = document.getElementById('psSupportFormError');
            const submitBtn = document.getElementById('psSupportSubmitBtn');
            if (errBox) { errBox.style.display = 'none'; errBox.textContent = ''; }

            isSupportSubmitting = true;
            if (submitBtn) {
                submitBtn.disabled = true;
                const span = submitBtn.querySelector('span');
                if (span) span.textContent = 'Creating...';
            }

            try {
                const formData = new FormData(psSupportForm);
                const res = await fetch(psSupportForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    throw new Error(firstErr || data.message || 'Could not create support task.');
                }

                window.closePsSupportTaskModal();
                window.location.href = "{{ route('projects.show', ['productionInitiation' => $projectItem->id, 'tab' => 'tasks']) }}";
            } catch (err) {
                if (errBox) {
                    errBox.textContent = err.message || 'Could not create support task.';
                    errBox.style.display = 'block';
                }
                isSupportSubmitting = false;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    const span = submitBtn.querySelector('span');
                    if (span) span.textContent = 'Create Support Task';
                }
            }
        });
    }
})();
</script>
@endpush
