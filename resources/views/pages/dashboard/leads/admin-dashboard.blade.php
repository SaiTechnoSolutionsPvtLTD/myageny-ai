@extends('layouts.app')



@section('title', auth()->user()->isSuperAdmin() ? 'Super Admin Dashboard' : 'Dashboard')



@push('styles')



<style>



/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•



   SUPER ADMIN DASHBOARD — API Integrated Version



   All data loaded via fetch() from /api/v1/dashboard/admin



   Filters update without page reload



â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */



:root {



    --da-bg:      #f1f2f5;



    --da-white:   #ffffff;



    --da-border:  #e2dfe6;



    --da-text:    #111827;



    --da-muted:   #9ca3af;



    --da-orange:  #fe5f04;



    --da-orange2: #ff7c30;



    --da-green:   #16a34a;



    --da-red:     #dc2626;



    --da-blue:    #2563eb;



    --da-purple:  #7c3aed;



    --da-amber:   #b45309;



}



* { box-sizing: border-box; }



.da-page { display:flex; flex-direction:column; height:100%; overflow:hidden; background:var(--da-bg); font-family:'Inter',sans-serif; color:var(--da-text); }



/* ─── Topbar ─── */



.da-topbar { display:flex; align-items:center; justify-content:space-between; padding:0 24px; height:58px; flex-shrink:0; background:var(--da-white); border-bottom:1px solid var(--da-border); position:sticky; top:0; z-index:50; }



.da-topbar-left { display:flex; align-items:center; gap:10px; }



.da-logo-box { width:36px; height:36px; background:linear-gradient(135deg,var(--da-orange),var(--da-orange2)); border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }



.da-page-title { font-size:17px; font-weight:800; }



.da-page-sub   { font-size:11px; color:var(--da-muted); margin-top:1px; }



.da-topbar-right { display:flex; align-items:center; gap:10px; }



.da-refresh-btn { display:flex; align-items:center; gap:6px; padding:6px 14px; border-radius:8px; border:1px solid var(--da-border); background:var(--da-white); font-size:12px; font-weight:700; color:var(--da-muted); cursor:pointer; font-family:inherit; transition:all .15s; }



.da-refresh-btn:hover { border-color:var(--da-orange); color:var(--da-orange); }



.da-refresh-btn.spinning svg { animation:spin .8s linear infinite; }



@keyframes spin { to { transform:rotate(360deg); } }



.da-filter-badge { font-size:11px; font-weight:700; padding:4px 10px; border-radius:20px; background:rgba(254,95,4,.1); color:var(--da-orange); border:1px solid rgba(254,95,4,.2); }



.da-last-updated { font-size:11px; color:var(--da-muted); }



/* ─── Filter Bar ─── */



.da-filter-wrap { background:var(--da-white); border-bottom:1px solid var(--da-border); flex-shrink:0; position:sticky; top:58px; z-index:40; }



.da-filter-inner { display:flex; align-items:center; gap:8px; flex-wrap:wrap; padding:9px 24px; }



.da-quick-btns { display:flex; gap:4px; }



.da-qb { padding:5px 12px; border-radius:7px; border:1px solid var(--da-border); background:var(--da-bg); font-size:12px; font-weight:700; color:var(--da-muted); cursor:pointer; font-family:inherit; transition:all .15s; }



.da-qb:hover { border-color:var(--da-orange); color:var(--da-orange); background:#fff7ed; }



.da-qb.active { background:var(--da-orange); color:#fff; border-color:var(--da-orange); }



.da-sep { width:1px; height:24px; background:var(--da-border); flex-shrink:0; }



.da-fw { position:relative; display:inline-flex; align-items:center; }



.da-fi { position:absolute; left:9px; top:50%; transform:translateY(-50%); color:var(--da-muted); pointer-events:none; width:12px; height:12px; }



.da-fsel { appearance:none; -webkit-appearance:none; padding:6px 24px 6px 27px; background:var(--da-bg); border:1px solid var(--da-border); border-radius:8px; font-size:12px; font-weight:600; color:#374151; cursor:pointer; outline:none; font-family:inherit; min-width:115px; transition:all .15s; }



.da-fsel:focus { border-color:var(--da-orange); background:var(--da-white); box-shadow:0 0 0 3px rgba(254,95,4,.1); }



.da-fsel.active { border-color:var(--da-orange); color:var(--da-orange); background:#fff7ed; }



.da-fcaret { position:absolute; right:7px; top:50%; transform:translateY(-50%); pointer-events:none; color:var(--da-muted); width:11px; height:11px; }



.da-date-pair { display:flex; align-items:center; gap:5px; }



.da-date-sep  { font-size:11px; color:var(--da-muted); font-weight:600; }



.da-date-inp  { padding:6px 10px; border:1px solid var(--da-border); border-radius:8px; font-size:12px; font-family:inherit; outline:none; background:var(--da-bg); color:var(--da-text); transition:all .15s; }



.da-date-inp:focus { border-color:var(--da-orange); background:var(--da-white); }



.da-date-inp.active { border-color:var(--da-orange); color:var(--da-orange); }



.da-apply-btn { padding:6px 16px; border-radius:8px; background:linear-gradient(135deg,var(--da-orange),var(--da-orange2)); color:#fff; border:none; font-size:12px; font-weight:700; cursor:pointer; font-family:inherit; transition:all .15s; display:flex; align-items:center; gap:5px; }



.da-apply-btn:hover { transform:translateY(-1px); }



.da-reset-btn { display:flex; align-items:center; gap:4px; padding:6px 12px; border-radius:8px; border:1px solid var(--da-border); font-size:12px; font-weight:600; color:var(--da-muted); cursor:pointer; font-family:inherit; text-decoration:none; transition:all .15s; background:var(--da-white); }



.da-reset-btn:hover { border-color:var(--da-red); color:var(--da-red); }



/* ─── Forecasting Button & Grid ─── */



.da-forecast-btn { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:8px; background:linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #9333ea 100%); color:#ffffff; border:1px solid rgba(147, 51, 234, 0.4); font-size:12px; font-weight:700; cursor:pointer; font-family:inherit; transition:all .2s cubic-bezier(0.4, 0, 0.2, 1); box-shadow:0 3px 12px rgba(124, 58, 237, 0.3); letter-spacing:.02em; }



.da-forecast-btn:hover { transform:translateY(-1px); box-shadow:0 6px 18px rgba(124, 58, 237, 0.45); filter:brightness(1.08); }



.da-forecast-btn.active { background:linear-gradient(135deg, #4338ca 0%, #6d28d9 100%); box-shadow:0 0 0 2px #fff, 0 0 0 4px #7c3aed, 0 4px 12px rgba(124, 58, 237, 0.35); }



.da-forecast-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:16px; }



@media (max-width: 1024px) and (min-width: 641px) {



    .da-forecast-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }



}



@media (max-width: 640px) {



}



/* ─── Day Sales Tracker Modal Specific Styles ─── */



.da-dst-cat-select {



    padding: 4px 8px;



    font-size: 12px;



    border-radius: 6px;



    border: 1px solid #cbd5e1;



    background: #ffffff;



    min-width: 145px;



    color: #1e293b;



    outline: none;



    cursor: pointer;



    transition: border-color 0.15s ease;



}



.da-dst-cat-select:focus {



    border-color: #0284c7;



    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15);



}



.da-dst-plus-btn {



    border: 1px solid #cbd5e1;



    background: #f8fafc;



    border-radius: 6px;



    width: 26px;



    height: 26px;



    display: inline-flex;



    align-items: center;



    justify-content: center;



    cursor: pointer;



    font-weight: 800;



    color: #0284c7;



    font-size: 15px;



    padding: 0;



    transition: all 0.15s ease;



    flex-shrink: 0;



}



.da-dst-plus-btn:hover {



    background: #e0f2fe;



    border-color: #0284c7;



    color: #0369a1;



}



/* ─── Total Prospects Key Metrics Full Page Modal ─── */



.da-modal-overlay {



    position: fixed;



    inset: 0;



    z-index: 99999;



    background: rgba(15, 23, 42, 0.6);



    backdrop-filter: blur(4px);



    display: none;



    align-items: stretch;



    justify-content: stretch;



    padding: 0;



}



.da-modal-overlay.open {



    display: flex;



}



.da-modal-container {



    background: #f8fafc;



    border: none;



    border-radius: 0;



    box-shadow: none;



    width: 100vw;



    height: 100vh;



    max-width: 100vw;



    max-height: 100vh;



    overflow: hidden;



    display: flex;



    flex-direction: column;



    animation: daModalPop 0.2s cubic-bezier(0.16, 1, 0.3, 1);



}



@keyframes daModalPop {



    from { opacity: 0; transform: scale(0.99); }



    to { opacity: 1; transform: scale(1); }



}



.da-modal-head {



    padding: 0 32px;



    height: 60px;



    border-bottom: 1px solid var(--da-border);



    display: flex;



    align-items: center;



    justify-content: space-between;



    background: var(--da-white);



    flex-shrink: 0;



    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);



}



.da-modal-title-wrap {



    display: flex;



    align-items: center;



    gap: 12px;



}



.da-modal-title {



    font-size: 19px;



    font-weight: 800;



    color: var(--da-text);



    display: flex;



    align-items: center;



    gap: 10px;



}



.da-modal-close {



    padding: 8px 16px;



    border-radius: 9px;



    border: 1px solid var(--da-border);



    background: var(--da-white);



    color: #475569;



    display: inline-flex;



    align-items: center;



    gap: 6px;



    cursor: pointer;



    font-size: 13px;



    font-weight: 700;



    font-family: inherit;



    transition: all 0.15s ease;



}



.da-modal-close:hover {



    color: var(--da-red);



    border-color: var(--da-red);



    background: #fef2f2;



}



.da-modal-body {



    flex: 1;



    overflow-y: auto;



    padding: 20px 28px 32px;



    display: flex;



    flex-direction: column;



    gap: 18px;



    max-width: 1600px;



    width: 100%;



    margin: 0 auto;



}



.da-modal-split-grid {



    display: grid;



    grid-template-columns: 1fr 1fr;



    gap: 20px;



    align-items: start;



}



@media (max-width: 1100px) {



    .da-modal-split-grid {



        grid-template-columns: 1fr;



    }



}



.da-modal-col-left {



    display: flex;



    flex-direction: column;



    gap: 16px;



}



.da-modal-col-right {



    display: flex;



    flex-direction: column;



}



.da-modal-section-card {



    background: var(--da-white);



    border: 1px solid var(--da-border);



    border-radius: 14px;



    overflow: hidden;



    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);



    flex-shrink: 0;



    height: auto;



}



.da-modal-section-head {



    padding: 12px 18px;



    background: linear-gradient(to right, #ffffff, #f8fafc);



    border-bottom: 1px solid var(--da-border);



    display: flex;



    align-items: center;



    justify-content: space-between;



}



.da-modal-section-heading {



    font-size: 14px;



    font-weight: 800;



    color: #0f172a;



    display: flex;



    align-items: center;



    gap: 8px;



    letter-spacing: 0.01em;



}



.da-modal-kpi-grid {



    display: grid;



    grid-template-columns: repeat(3, minmax(0, 1fr));



    gap: 12px;



    padding: 14px 18px;



}



@media (max-width: 700px) {



    .da-modal-kpi-grid {



        grid-template-columns: 1fr;



    }



}



.da-modal-metric-card {



    display: flex;



    align-items: center;



    gap: 12px;



    padding: 12px 14px;



    border-radius: 12px;



    color: #fff;



    min-height: 74px;



    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);



    transition: transform 0.2s ease, box-shadow 0.2s ease;



    overflow: hidden;



    flex-shrink: 0;



}



.da-modal-metric-card:hover {



    transform: translateY(-2px);



    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1);



}



.da-modal-metric-icon {



    width: 38px;



    height: 38px;



    border-radius: 10px;



    background: rgba(255, 255, 255, 0.22);



    display: flex;



    align-items: center;



    justify-content: center;



    flex-shrink: 0;



    backdrop-filter: blur(4px);



}



.da-modal-metric-content {



    display: flex;



    flex-direction: column;



    justify-content: center;



    gap: 2px;



    min-width: 0;



}



.da-modal-metric-val {



    font-size: 18px;



    font-weight: 900;



    line-height: 1.15;



    letter-spacing: -0.02em;



    color: #fff;



    white-space: nowrap;



    overflow: hidden;



    text-overflow: ellipsis;



}



.da-modal-metric-lbl {



    font-size: 10px;



    font-weight: 800;



    text-transform: uppercase;



    letter-spacing: 0.05em;



    color: rgba(255, 255, 255, 0.95);



    white-space: nowrap;



}



.da-modal-metric-sub {



    font-size: 10px;



    color: rgba(255, 255, 255, 0.85);



    font-weight: 500;



    white-space: nowrap;



    overflow: hidden;



    text-overflow: ellipsis;



}



/* Active Branches Table inside Modal */



.da-modal-table-wrap {



    flex: 1;



    overflow-y: auto;



    max-height: calc(100vh - 150px);



}



.da-modal-table {



    width: 100%;



    border-collapse: collapse;



    font-size: 13px;



    text-align: left;



}



.da-modal-table thead th {



    position: sticky;



    top: 0;



    z-index: 2;



    background: #f8fafc;



    padding: 11px 14px;



    font-size: 11px;



    font-weight: 800;



    text-transform: uppercase;



    letter-spacing: 0.05em;



    color: #475569;



    border-bottom: 1.5px solid var(--da-border);



    white-space: nowrap;



}



.da-modal-table tbody td {



    padding: 10px 14px;



    border-bottom: 1px solid #f1f5f9;



    color: #1e293b;



    vertical-align: middle;



}



.da-modal-table tbody tr:hover {



    background: #fdfaf6;



}



.da-modal-table tfoot th,



.da-modal-table tfoot td {



    position: sticky;



    bottom: 0;



    z-index: 2;



    background: #f8fafc;



    padding: 11px 14px;



    font-size: 12px;



    font-weight: 800;



    color: #0f172a;



    border-top: 2px solid var(--da-border);



    border-bottom: none;



}



@media (max-width: 900px) {



    .da-modal-head {



        padding: 0 16px;



    }



    .da-modal-body {



        padding: 16px 14px 32px;



    }



}



/* ─── Stacked Branch Hot Leads Detail Modal ─── */



.da-submodal-overlay {



    position: fixed;



    inset: 0;



    z-index: 100010; /* Stacked higher than da-modal-overlay (99999) */



    background: rgba(15, 23, 42, 0.65);



    backdrop-filter: blur(4px);



    display: none;



    align-items: center;



    justify-content: center;



    padding: 0;



}



.da-submodal-overlay.open {



    display: flex;



}



.da-submodal-container {



    background: #ffffff;



    border-radius: 0;



    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3);



    width: 100vw;



    max-width: 100vw;



    height: 100vh;



    max-height: 100vh;



    display: flex;



    flex-direction: column;



    overflow: hidden;



    animation: daSubModalPop 0.2s cubic-bezier(0.16, 1, 0.3, 1);



    border: none;



}



@keyframes daSubModalPop {



    from { opacity: 0; transform: scale(0.96); }



    to { opacity: 1; transform: scale(1); }



}



/* ── Date Edit Modal Container (Height Fix) ── */

.da-date-modal-container {

    background: #ffffff;

    border-radius: 16px;

    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);

    width: 90%;

    max-width: 460px;

    height: auto !important;

    min-height: auto !important;

    max-height: 90vh;

    overflow-y: auto;

    padding: 24px;

    border: 1px solid #e2e8f0;

    margin: auto;

    animation: daDateModalPop 0.25s cubic-bezier(0.16, 1, 0.3, 1);

}



@keyframes daDateModalPop {

    from { opacity: 0; transform: scale(0.95) translateY(8px); }

    to { opacity: 1; transform: scale(1) translateY(0); }

}



/* ── Modern Toast Notification System ── */

#daCustomToastContainer {

    position: fixed;

    top: 24px;

    right: 24px;

    z-index: 1000000;

    display: flex;

    flex-direction: column;

    gap: 10px;

    pointer-events: none;

}



.da-toast-alert {

    pointer-events: auto;

    display: flex;

    align-items: center;

    gap: 12px;

    min-width: 320px;

    max-width: 450px;

    padding: 14px 18px;

    background: #ffffff;

    border-radius: 12px;

    box-shadow: 0 10px 30px -5px rgba(15, 23, 42, 0.15), 0 4px 6px -2px rgba(15, 23, 42, 0.05);

    border-left: 5px solid #10b981;

    border-top: 1px solid #f1f5f9;

    border-right: 1px solid #f1f5f9;

    border-bottom: 1px solid #f1f5f9;

    animation: daToastSlideIn 0.35s cubic-bezier(0.16, 1, 0.3, 1);

    transition: all 0.3s ease;

}



.da-toast-alert.da-toast-error {

    border-left-color: #ef4444;

}



.da-toast-alert.hiding {

    opacity: 0;

    transform: translateY(-12px) scale(0.95);

}



@keyframes daToastSlideIn {

    from {

        opacity: 0;

        transform: translateY(-20px) scale(0.92);

    }

    to {

        opacity: 1;

        transform: translateY(0) scale(1);

    }

}



.da-toast-icon {

    width: 34px;

    height: 34px;

    border-radius: 50%;

    background: #d1fae5;

    color: #059669;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 16px;

    font-weight: 800;

    flex-shrink: 0;

}



.da-toast-alert.da-toast-error .da-toast-icon {

    background: #fee2e2;

    color: #dc2626;

}



.da-toast-body {

    flex: 1;

}



.da-toast-title {

    font-size: 13px;

    font-weight: 800;

    color: #0f172a;

    margin: 0 0 2px 0;

}



.da-toast-desc {

    font-size: 12px;

    font-weight: 500;

    color: #475569;

    margin: 0;

}



.da-toast-close {

    background: none;

    border: none;

    color: #94a3b8;

    cursor: pointer;

    font-size: 18px;

    padding: 0 4px;

    line-height: 1;

    transition: color 0.15s;

}



.da-toast-close:hover {

    color: #334155;

}



.da-submodal-head {



    padding: 16px 24px;



    border-bottom: 1px solid var(--da-border);



    display: flex;



    align-items: center;



    justify-content: space-between;



    background: #ffffff;



    flex-shrink: 0;



}



.da-submodal-title-wrap {



    display: flex;



    align-items: center;



    gap: 12px;



}



.da-submodal-icon {



    width: 40px;



    height: 40px;



    border-radius: 10px;



    background: rgba(254, 95, 4, 0.1);



    color: var(--da-orange);



    display: flex;



    align-items: center;



    justify-content: center;



    flex-shrink: 0;



}



.da-submodal-title {



    font-size: 17px;



    font-weight: 800;



    color: var(--da-text);



}



.da-submodal-sub {



    font-size: 12px;



    color: var(--da-muted);



    margin-top: 2px;



}



.da-submodal-body {



    flex: 1;



    overflow-y: auto;



    padding: 0;



    background: #f8fafc;



}



.da-submodal-table-wrap {



    width: 100%;



    overflow-x: auto;



}



.da-submodal-table {



    width: 100%;



    border-collapse: collapse;



    font-size: 13px;



    text-align: left;



    background: #ffffff;



}



.da-submodal-table thead th {



    position: sticky;



    top: 0;



    z-index: 2;



    background: #f1f5f9;



    padding: 11px 14px;



    font-size: 11px;



    font-weight: 800;



    text-transform: uppercase;



    letter-spacing: 0.05em;



    color: #475569;



    border-bottom: 1px solid var(--da-border);



    white-space: nowrap;



}



.da-submodal-table tbody td {



    padding: 11px 14px;



    border-bottom: 1px solid #f1f5f9;



    color: #1e293b;



    vertical-align: middle;



}



.da-submodal-table tbody tr:hover {



    background: #fdfaf6;



}



.da-submodal-table tfoot th,



.da-submodal-table tfoot td {



    position: sticky;



    bottom: 0;



    z-index: 2;



    background: #f8fafc;



    padding: 12px 14px;



    font-size: 12px;



    font-weight: 800;



    color: #0f172a;



    border-top: 2px solid var(--da-border);



    border-bottom: none;



}



/* ─── Active Branches Tabs & Compare View inside Key Metrics Modal ─── */



.da-branch-tabs-bar {



    display: flex;



    align-items: center;



    gap: 6px;



    padding: 8px 14px;



    background: #f8fafc;



    border-bottom: 1px solid var(--da-border);



    flex-wrap: wrap;



}



.da-branch-tab-btn {



    border: 1px solid #e2e8f0;



    background: #ffffff;



    color: #475569;



    font-size: 11px;



    font-weight: 700;



    padding: 5px 11px;



    border-radius: 6px;



    cursor: pointer;



    display: inline-flex;



    align-items: center;



    gap: 6px;



    transition: all 0.15s ease;



}



.da-branch-tab-btn:hover {



    border-color: #cbd5e1;



    color: #0f172a;



    background: #f1f5f9;



}



.da-branch-tab-btn.active {



    background: var(--da-orange);



    border-color: var(--da-orange);



    color: #ffffff;



    box-shadow: 0 1px 3px rgba(254, 95, 4, 0.25);



}



.da-branch-tab-badge {



    background: rgba(0, 0, 0, 0.08);



    color: inherit;



    font-size: 10px;



    font-weight: 800;



    padding: 1px 6px;



    border-radius: 10px;



}



.da-branch-tab-btn.active .da-branch-tab-badge {



    background: rgba(255, 255, 255, 0.25);



    color: #ffffff;



}



/* Compare View Styles */



.da-compare-container {



    padding: 14px;



    display: flex;



    flex-direction: column;



    gap: 14px;



    overflow-y: auto;



    max-height: calc(100vh - 160px);



}



.da-compare-grid {



    display: grid;



    grid-template-columns: repeat(2, 1fr);



    gap: 12px;



}



.da-compare-grid {



    display: grid;



    grid-template-columns: repeat(3, 1fr);



    gap: 16px;



    margin-bottom: 20px;



}



@media (max-width: 900px) {



    .da-compare-grid {



        grid-template-columns: 1fr;



    }



}



.da-compare-card {



    border-radius: 12px;



    padding: 14px 16px;



    display: flex;



    flex-direction: column;



    gap: 10px;



    box-shadow: 0 1px 3px rgba(0,0,0,0.04);



}



.da-compare-card.ho {



    background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);



    border: 1.5px solid #a5b4fc;



}



.da-compare-card.coco {



    background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%);



    border: 1.5px solid #d8b4fe;



}



.da-compare-card.non-coco {



    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);



    border: 1.5px solid #7dd3fc;



}



.da-compare-card-head {



    display: flex;



    align-items: center;



    justify-content: space-between;



}



.da-compare-card-title {



    font-size: 13px;



    font-weight: 800;



    display: flex;



    align-items: center;



    gap: 6px;



}



.da-compare-card.ho .da-compare-card-title { color: #4338ca; }



.da-compare-card.coco .da-compare-card-title { color: #6b21a8; }



.da-compare-card.non-coco .da-compare-card-title { color: #0369a1; }



.da-compare-stat-row {



    display: grid;



    grid-template-columns: repeat(3, 1fr);



    gap: 8px;



    background: rgba(255, 255, 255, 0.75);



    padding: 8px 10px;



    border-radius: 8px;



}



.da-compare-stat-label {



    font-size: 10px;



    color: #64748b;



    font-weight: 700;



    text-transform: uppercase;



}



.da-compare-stat-val {



    font-size: 13px;



    font-weight: 800;



    color: #0f172a;



    margin-top: 2px;



}



.da-compare-btn {



    display: inline-flex;



    align-items: center;



    justify-content: center;



    gap: 6px;



    padding: 6px 12px;



    border-radius: 7px;



    font-size: 11px;



    font-weight: 700;



    cursor: pointer;



    border: none;



    transition: all 0.15s ease;



}



.da-compare-card.ho .da-compare-btn {



    background: #4f46e5;



    color: #ffffff;



}



.da-compare-card.ho .da-compare-btn:hover { background: #4338ca; }



.da-compare-card.coco .da-compare-btn {



    background: #7e22ce;



    color: #ffffff;



}



.da-compare-card.coco .da-compare-btn:hover { background: #6b21a8; }



.da-compare-card.non-coco .da-compare-btn {



    background: #0284c7;



    color: #ffffff;



}



.da-compare-card.non-coco .da-compare-btn:hover { background: #0369a1; }



.da-compare-table-wrap {



    background: #ffffff;



    border: 1px solid var(--da-border);



    border-radius: 10px;



    overflow: hidden;



}



.da-compare-table {



    width: 100%;



    border-collapse: collapse;



    font-size: 12px;



}



.da-compare-table th {



    background: #f8fafc;



    padding: 10px 12px;



    font-size: 11px;



    font-weight: 800;



    color: #475569;



    text-transform: uppercase;



    border-bottom: 1.5px solid var(--da-border);



}



.da-compare-table td {



    padding: 9px 12px;



    border-bottom: 1px solid #f1f5f9;



}



.da-compare-table tr:hover {



    background: #fdfaf6;



}



/* Submodal Toolbar & Pivot Tabs */



.da-submodal-toolbar {



    padding: 10px 20px;



    background: #ffffff;



    border-bottom: 1px solid var(--da-border);



    display: flex;



    align-items: center;



    justify-content: space-between;



    gap: 12px;



    flex-wrap: wrap;



    flex-shrink: 0;



}



.da-submodal-tabs {



    display: flex;



    align-items: center;



    gap: 6px;



    flex-wrap: wrap;



}



.da-submodal-tab-btn {



    border: 1px solid #e2e8f0;



    background: #ffffff;



    color: #475569;



    font-size: 12px;



    font-weight: 700;



    padding: 6px 12px;



    border-radius: 8px;



    cursor: pointer;



    display: inline-flex;



    align-items: center;



    gap: 6px;



    transition: all 0.15s ease;



}



.da-submodal-tab-btn:hover {



    background: #f1f5f9;



    color: #0f172a;



    border-color: #cbd5e1;



}



.da-submodal-tab-btn.active {



    background: var(--da-orange);



    color: #ffffff;



    border-color: var(--da-orange);



    box-shadow: 0 1px 3px rgba(254, 95, 4, 0.25);



}



.da-submodal-tab-btn.active .da-branch-tab-badge {



    background: rgba(255, 255, 255, 0.25);



    color: #ffffff;



}



.da-submodal-search {



    border: 1px solid #cbd5e1;



    border-radius: 8px;



    padding: 6px 12px;



    font-size: 12px;



    min-width: 250px;



    outline: none;



    transition: border-color 0.15s ease;



}



.da-submodal-search:focus {



    border-color: var(--da-orange);



    box-shadow: 0 0 0 2px rgba(254, 95, 4, 0.15);



}



/* Active chips */



.da-chips { display:none; align-items:center; gap:6px; flex-wrap:wrap; padding:6px 24px 8px; }



.da-chips.show { display:flex; }



.da-chip { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:20px; background:rgba(254,95,4,.08); border:1px solid rgba(254,95,4,.2); font-size:11px; font-weight:700; color:var(--da-orange); }



.da-chip-rm { cursor:pointer; font-size:13px; opacity:.7; line-height:1; }



.da-chip-rm:hover { opacity:1; }



/* ─── Body ─── */



.da-body { flex:1; overflow-y:auto; padding:20px 24px 40px; display:flex; flex-direction:column; gap:20px; }



.da-body::-webkit-scrollbar { width:5px; }



.da-body::-webkit-scrollbar-thumb { background:var(--da-border); border-radius:3px; }



/* ─── Loading overlay ─── */



.da-loading { position:fixed; inset:0; z-index:9999; background:rgba(241,242,245,.75); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; flex-direction:column; gap:12px; transition:opacity .3s; }



.da-loading.hidden { opacity:0; pointer-events:none; }



.da-spinner { width:40px; height:40px; border:3px solid var(--da-border); border-top-color:var(--da-orange); border-radius:50%; animation:spin .8s linear infinite; }



.da-loading-text { font-size:13px; font-weight:600; color:var(--da-muted); }



/* ─── Error banner ─── */



.da-error-bar { background:#fef2f2; border:1px solid #fecaca; border-radius:10px; padding:12px 16px; font-size:13px; color:var(--da-red); display:none; align-items:center; gap:10px; }



.da-error-bar.show { display:flex; }



/* ─── Section ─── */



.da-section-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; }



.da-section-title { font-size:14px; font-weight:800; color:var(--da-text); display:flex; align-items:center; gap:7px; }



.da-badge { font-size:11px; font-weight:700; padding:3px 10px; border-radius:20px; background:var(--da-bg); color:var(--da-muted); border:1px solid var(--da-border); }



/* ─── Card ─── */



.da-card { background:var(--da-white); border:1px solid var(--da-border); border-radius:14px; overflow:hidden; }



.da-card-head { padding:13px 18px; border-bottom:1px solid #f3f0f6; display:flex; justify-content:space-between; align-items:center; }



.da-card-title { font-size:13px; font-weight:700; color:var(--da-text); }



.da-card-body { padding:16px 18px; }



/* ─── KPI grid ─── */



.da-kpi-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:16px; }



@media (max-width: 1024px) and (min-width: 641px) {



    .da-kpi-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }



}



@media (max-width: 640px) {



    .da-kpi-grid { grid-template-columns:1fr; }



}



.da-kpi { position:relative; overflow:hidden; border:none; border-radius:16px; padding:20px; box-shadow:0 10px 25px -5px rgba(15,23,42,.05), 0 8px 10px -6px rgba(15,23,42,.03); display:flex; flex-direction:column; justify-content:space-between; transition:all 0.3s cubic-bezier(0.4,0,0.2,1); color:#fff; min-height:140px; }



.da-kpi:hover { transform:translateY(-5px); box-shadow:0 20px 25px -5px rgba(15,23,42,.15),0 10px 10px -5px rgba(15,23,42,.08); }



.da-kpi-icon { display:flex; align-items:center; justify-content:center; width:38px; height:38px; border-radius:12px; background:rgba(255,255,255,0.2); color:#fff; font-size:16px; backdrop-filter:blur(4px); margin-bottom:12px; }



.da-kpi-val  { font-size:26px; font-weight:900; color:#fff; line-height:1.2; margin-top:8px; }



.da-kpi-lbl  { font-size:11px; font-weight:800; color:rgba(255,255,255,0.95); text-transform:uppercase; letter-spacing:.06em; margin-top:4px; }



.da-kpi-sub  { font-size:12px; color:rgba(255,255,255,0.85); font-weight:500; margin-top:8px; }



/* ─── Financial grid ─── */



.da-fin-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:16px; }



@media (max-width: 991px) {



    .da-fin-grid { grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); }



}



@media (max-width: 640px) {



    .da-fin-grid { grid-template-columns:1fr; }



}



/* ─── Activities grid ─── */



.da-activities-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:16px; }



@media (max-width: 991px) {



    .da-activities-grid { grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); }



}



@media (max-width: 640px) {



    .da-activities-grid { grid-template-columns:1fr; }



}



.da-fin { background:var(--da-white); border:1px solid var(--da-border); border-radius:16px; padding:20px; border-left:4px solid transparent; box-shadow:0 10px 25px -5px rgba(15,23,42,.03); transition:all 0.3s cubic-bezier(0.4,0,0.2,1); }



.da-fin:hover { transform:translateY(-5px); box-shadow:0 20px 25px -5px rgba(15,23,42,.1),0 10px 10px -5px rgba(15,23,42,.05); }



.da-fin-lbl { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:var(--da-muted); margin-bottom:8px; }



.da-fin-val { font-size:24px; font-weight:900; line-height:1.2; }



.da-fin-sub { font-size:12px; color:var(--da-muted); margin-top:8px; font-weight:500; }



.da-fin-bar-outer { height:6px; background:#f0eef2; border-radius:3px; margin-top:12px; overflow:hidden; }



.da-fin-bar-inner { height:100%; border-radius:3px; transition:width .8s ease; }



/* ─── Two/three col layouts ─── */



.da-two-col   { display:grid; grid-template-columns:8fr 4fr; gap:16px; }



.da-half      { display:grid; grid-template-columns:1fr 1fr; gap:16px; }



@media (max-width: 991px) {



    .da-two-col, .da-half { grid-template-columns:1fr; }



}



/* ─── Funnel bars ─── */



.da-funnel-row { margin-bottom:12px; }



.da-funnel-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:5px; }



.da-funnel-label { display:flex; align-items:center; gap:7px; font-size:13px; font-weight:700; }



.da-funnel-right { display:flex; align-items:center; gap:8px; }



.da-funnel-pct { font-size:11px; font-weight:700; padding:2px 7px; border-radius:20px; }



.da-funnel-count { font-size:18px; font-weight:900; }



.da-bar-outer { height:8px; background:#f3f0f6; border-radius:4px; overflow:hidden; }



.da-bar-inner { height:100%; border-radius:4px; transition:width .8s ease; }



.da-funnel-visual { margin-top:18px; padding:14px; background:#fafafa; border-radius:10px; border:1px solid #f3f0f6; }



.da-funnel-visual-title { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--da-muted); margin-bottom:10px; }



.da-funnel-step { margin-bottom:3px; transition:all .3s; }



.da-funnel-step-inner { padding:5px 10px; border-radius:5px; display:flex; justify-content:space-between; align-items:center; font-size:11px; font-weight:700; color:#fff; }



/* ─── Source rows ─── */



.da-source-row { margin-bottom:12px; }



.da-source-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:5px; }



.da-source-label { display:flex; align-items:center; gap:7px; font-size:12px; font-weight:700; color:#374151; }



/* ─── Trend chart ─── */



.da-trend-cols { display:flex; align-items:flex-end; justify-content:space-between; gap:8px; height:140px; padding-top:10px; }



.da-trend-col { flex:1; display:flex; flex-direction:column; align-items:center; gap:4px; }



.da-trend-total { font-size:10px; font-weight:700; color:#374151; margin-bottom:4px; }



.da-trend-bars { display:flex; align-items:flex-end; gap:2px; height:90px; }



.da-trend-bar { width:18px; border-radius:3px 3px 0 0; transition:height .8s ease; min-height:2px; }



.da-trend-lbl { font-size:10px; font-weight:700; color:var(--da-muted); }



.da-trend-values { display:flex; justify-content:space-around; margin-top:10px; padding-top:10px; border-top:1px solid #f3f0f6; }



.da-trend-val-item { text-align:center; }



.da-trend-val-lbl { font-size:9px; font-weight:700; color:var(--da-muted); }



.da-trend-val-num { font-size:11px; font-weight:800; color:#059669; }



/* ─── Performance tables ─── */



.da-perf-tbl { width:100%; border-collapse:collapse; }



.da-perf-tbl th { font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.5px; color:var(--da-muted); padding:9px 14px; text-align:left; background:#fafafa; white-space:nowrap; position:sticky; top:0; z-index:2; }



.da-perf-tbl td { padding:11px 14px; font-size:13px; border-top:1px solid #f7f6f9; vertical-align:middle; }



.da-perf-tbl tbody tr { transition:background .12s; }



.da-perf-tbl tbody tr:hover td { background:#fdf9f6; }



.da-rank { width:22px; height:22px; border-radius:7px; font-size:11px; font-weight:800; display:flex; align-items:center; justify-content:center; }



.da-member-av { width:28px; height:28px; border-radius:8px; font-size:11px; font-weight:800; display:flex; align-items:center; justify-content:center; color:#fff; flex-shrink:0; }



/* ─── Follow-up list ─── */



.da-followup-item { display:flex; align-items:flex-start; gap:11px; padding:12px 16px; border-bottom:1px solid #f7f6f9; }



.da-followup-dot { width:8px; height:8px; border-radius:50%; flex-shrink:0; margin-top:5px; }



.da-followup-body { flex:1; min-width:0; }



.da-followup-company { font-size:13px; font-weight:700; color:var(--da-text); text-decoration:none; display:block; }



.da-followup-company:hover { color:var(--da-orange); }



.da-followup-meta { font-size:11px; color:var(--da-muted); margin-top:2px; }



.da-followup-tags { display:flex; align-items:center; gap:6px; margin-top:5px; }



.da-followup-time { font-size:10px; color:var(--da-muted); flex-shrink:0; }



/* ─── Reminder list ─── */



.da-rem-item { display:flex; align-items:flex-start; gap:10px; padding:11px 16px; border-bottom:1px solid #f7f6f9; }



.da-rem-ico { width:32px; height:32px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }



.da-rem-body { flex:1; min-width:0; }



.da-rem-title { font-size:13px; font-weight:700; color:var(--da-text); }



.da-rem-meta  { font-size:11px; color:var(--da-muted); margin-top:2px; }



.da-rem-tags  { display:flex; align-items:center; gap:6px; margin-top:5px; }



/* ─── Recent leads table ─── */



.da-leads-tbl { width:100%; border-collapse:collapse; }



.da-leads-tbl th { font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.5px; color:var(--da-muted); padding:9px 14px; text-align:left; background:#fafafa; white-space:nowrap; }



.da-leads-tbl td { padding:11px 14px; border-top:1px solid #f7f6f9; vertical-align:middle; font-size:12px; }



.da-leads-tbl tbody tr { cursor:pointer; transition:background .12s; }



.da-leads-tbl tbody tr:hover td { background:#fdf9f6; }



.da-lead-co-av { width:30px; height:30px; border-radius:8px; font-size:11px; font-weight:800; color:#fff; display:flex; align-items:center; justify-content:center; flex-shrink:0; }



.da-lead-name { font-size:12px; font-weight:700; color:var(--da-text); }



.da-lead-contact { font-size:10px; color:var(--da-muted); }



/* Skeleton loading */



.da-skel { background:linear-gradient(90deg,#f3f0f6 25%,#e9e5ee 50%,#f3f0f6 75%); background-size:200% 100%; animation:shimmer 1.4s infinite; border-radius:6px; }



@keyframes shimmer { 0%{background-position:200% 0} 100%{background-position:-200% 0} }



.da-skel-card { background:var(--da-white); border:1px solid var(--da-border); border-radius:16px; padding:20px; min-height:140px; display:flex; flex-direction:column; justify-content:space-between; }



/* Utility badge */



.da-pill { display:inline-flex; align-items:center; padding:3px 9px; border-radius:20px; font-size:11px; font-weight:700; border:1px solid transparent; }



/* Empty state */



.da-empty { text-align:center; padding:36px 20px; color:var(--da-muted); }



.da-empty-ico { font-size:32px; margin-bottom:8px; }



.da-empty-title { font-size:13px; font-weight:700; color:#6b7280; }



/* ─── Sales Target Tracking Card Improved UI ─── */



.da-target-card {



    background: var(--da-white);



    border: 1px solid var(--da-border);



    border-radius: 16px;



    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);



    margin-bottom: 24px;



    transition: transform 0.3s ease, box-shadow 0.3s ease;



    overflow: hidden;



}



.da-target-card:hover {



    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05);



}



.da-target-card-head {



    padding: 16px 20px;



    border-bottom: 1px solid #f3f0f6;



    display: flex;



    justify-content: space-between;



    align-items: center;



    background: linear-gradient(to right, #faf9fc, var(--da-white));



}



.da-target-card-body {



    padding: 24px;



}



.target-track-container {



    display: grid;



    grid-template-columns: 180px 1fr;



    gap: 32px;



    align-items: center;



}



@media (max-width: 768px) {



    .target-track-container {



        grid-template-columns: 1fr;



        gap: 24px;



        text-align: center;



    }



}



.target-gauge-wrapper {



    display: flex;



    flex-direction: column;



    align-items: center;



    justify-content: center;



    position: relative;



}



.target-gauge-svg-container {



    position: relative;



    width: 120px;



    height: 120px;



    display: flex;



    align-items: center;



    justify-content: center;



}



.target-gauge-svg {



    width: 120px;



    height: 120px;



}



.target-gauge-text {



    position: absolute;



    top: 50%;



    left: 50%;



    transform: translate(-50%, -50%);



    text-align: center;



    display: flex;



    flex-direction: column;



    justify-content: center;



    align-items: center;



}



.target-gauge-pct {



    font-size: 24px;



    font-weight: 800;



    line-height: 1;



    color: var(--da-text);



}



.target-gauge-lbl {



    font-size: 10px;



    font-weight: 700;



    color: var(--da-muted);



    text-transform: uppercase;



    margin-top: 4px;



    letter-spacing: 0.5px;



}



.target-status-badge {



    margin-top: 14px;



    font-size: 10px;



    font-weight: 800;



    letter-spacing: 0.8px;



    text-transform: uppercase;



    padding: 4px 12px;



    border-radius: 20px;



    display: inline-block;



    transition: all 0.3s ease;



}



.target-widgets-grid {



    display: grid;



    grid-template-columns: repeat(3, 1fr);



    gap: 16px;



}



@media (max-width: 992px) {



    .target-widgets-grid {



        grid-template-columns: 1fr;



        gap: 12px;



    }



}



.target-widget-card {



    background: #faf9fc;



    border: 1px solid #f1eef4;



    border-radius: 12px;



    padding: 16px;



    display: flex;



    align-items: center;



    gap: 14px;



    transition: all 0.2s ease;



}



.target-widget-card:hover {



    transform: translateY(-2px);



    background: var(--da-white);



    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);



}



.target-widget-card.allocated:hover { border-color: rgba(124, 58, 237, 0.3); }



.target-widget-card.achieved:hover { border-color: rgba(22, 163, 74, 0.3); }



.target-widget-card.pending:hover { border-color: rgba(220, 38, 38, 0.3); }



.target-widget-ico {



    width: 40px;



    height: 40px;



    border-radius: 10px;



    display: flex;



    align-items: center;



    justify-content: center;



    flex-shrink: 0;



}



.target-widget-card.allocated .target-widget-ico { background: rgba(124, 58, 237, 0.08); color: var(--da-purple); }



.target-widget-card.achieved .target-widget-ico { background: rgba(22, 163, 74, 0.08); color: var(--da-green); }



.target-widget-card.pending .target-widget-ico { background: rgba(220, 38, 38, 0.08); color: var(--da-red); }



.target-widget-content {



    display: flex;



    flex-direction: column;



}



.target-widget-label {



    font-size: 11px;



    font-weight: 700;



    color: var(--da-muted);



    text-transform: uppercase;



    letter-spacing: 0.5px;



}



.target-widget-val {



    font-size: 18px;



    font-weight: 800;



    color: var(--da-text);



    margin-top: 4px;



    font-family: 'Inter', sans-serif;



}



.target-widget-card.achieved .target-widget-val { color: var(--da-green); }



.target-widget-card.pending .target-widget-val { color: var(--da-red); }



.target-linear-progress-wrap {



    margin-top: 24px;



    border-top: 1px solid #f3f0f6;



    padding-top: 20px;



}



.target-linear-progress-lbls {



    display: flex;



    justify-content: space-between;



    font-size: 11px;



    font-weight: 700;



    color: var(--da-muted);



    margin-bottom: 6px;



}



.target-linear-progress-bar {



    height: 8px;



    background: #f0eef2;



    border-radius: 6px;



    overflow: hidden;



    position: relative;



    border: 1px solid #e1dee3;



}



.target-linear-progress-inner {



    height: 100%;



    width: 0%;



    border-radius: 6px;



    transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);



}



</style>



@endpush



@section('content')



{{-- â•â•â•â• LOADING OVERLAY â•â•â•â• --}}



<div class="da-loading" id="daLoading">



    <div class="da-spinner"></div>



    <div class="da-loading-text">Fetching dashboard data…</div>



</div>



<div class="da-page">



    {{-- â•â•â•â• TOPBAR â•â•â•â• --}}



    <div class="da-topbar">



        <div class="da-topbar-left">



            <div class="da-logo-box">



                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#fff" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>



            </div>



            <div>



                <div class="da-page-title">{{ auth()->user()->isSuperAdmin() ? 'Super Admin Dashboard' : 'Dashboard' }}</div>



                <div class="da-page-sub">myAgenci.ai Â· {{ $today ?? '' }} Â· Live via API</div>



            </div>



        </div>



        <div class="da-topbar-right">



            <span class="da-last-updated" id="daLastUpdated">–</span>



            <span class="da-filter-badge" id="daFilterBadge" style="display:none">0 filters</span>



            <button class="da-refresh-btn" id="daRefreshBtn" onclick="dashboardLoad()">



                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4.36"/></svg>



                Refresh



            </button>



            <div style="font-size:12px;color:var(--da-muted);font-weight:600">



                {{ $userName ?? auth()->user()->name }}



                <span style="background:#f5f4f6;padding:2px 8px;border-radius:20px;margin-left:4px;font-size:11px">{{ $userRole ?? 'Admin' }}</span>



            </div>



        </div>



    </div>



    {{-- â•â•â•â• FILTER BAR â•â•â•â• --}}



    <div class="da-filter-wrap">



        <div class="da-filter-inner">



            {{-- Quick Dates Dropdown --}}



            <div class="da-fw">



                <svg class="da-fi" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>



                <select class="da-fsel" id="fQuickDate" onchange="onQuickDateSelect(this.value)">



                    <option value="today">Today</option>



                    <option value="week">This Week</option>



                    <option value="month" selected>This Month</option>



                    <option value="quarter">This Quarter</option>



                    <option value="year">This Year</option>



                    <option value="all">Show All</option>



                    <option value="custom">Custom Dates</option>



                </select>



                <svg class="da-fcaret" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>



            </div>



            {{-- Date range (Right next to Quick Dates) --}}



            <div class="da-date-pair" id="daCustomDateWrap" style="display:none">



                <input type="date" class="da-date-inp" id="fDateFrom">



                <span class="da-date-sep">→</span>



                <input type="date" class="da-date-inp" id="fDateTo">



            </div>



            <div class="da-sep"></div>



            {{-- Branch --}}



            <div class="da-fw">



                <svg class="da-fi" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>



                <select class="da-fsel" id="fBranch" onchange="onFilterChange()">



                    @if(count($branches ?? []) > 1)



                    <option value="">All Branches</option>



                    @endif



                    @foreach($branches ?? [] as $b)



                    <option value="{{ $b->id }}" {{ count($branches ?? []) === 1 ? 'selected' : '' }}>{{ $b->name }}</option>



                    @endforeach



                </select>



                <svg class="da-fcaret" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>



            </div>



            {{-- User --}}



            <div class="da-fw">



                <svg class="da-fi" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>



                <select class="da-fsel" id="fUser" onchange="onFilterChange()">



                    <option value="">All Users</option>



                    @foreach($users ?? [] as $u)



                    <option value="{{ $u->id }}">{{ $u->name }}</option>



                    @endforeach



                </select>



                <svg class="da-fcaret" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>



            </div>



            {{-- Stage --}}



            <div class="da-fw">



                <svg class="da-fi" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 8 12 12 14 14"/></svg>



                <select class="da-fsel" id="fStage" onchange="onFilterChange()">



                    <option value="">All Stages</option>



                    @foreach($statuses ?? [] as $k => $v)



                    <option value="{{ $k }}">{{ $v }}</option>



                    @endforeach



                </select>



                <svg class="da-fcaret" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>



            </div>



            {{-- Source --}}



            <div class="da-fw">



                <svg class="da-fi" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>



                <select class="da-fsel" id="fSource" onchange="onFilterChange()">



                    <option value="">All Sources</option>



                    @foreach($sources ?? [] as $k => $v)



                    <option value="{{ $k }}">{{ $v }}</option>



                    @endforeach



                </select>



                <svg class="da-fcaret" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>



            </div>



            <button type="button" class="da-apply-btn" onclick="applyFilters()">



                <svg width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>



                Apply



            </button>



            <button type="button" class="da-reset-btn" id="daResetBtn" style="display:none" onclick="resetFilters()">



                <svg width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4.36"/></svg>



                Reset



            </button>



            @php



                $canViewForecasting = $canViewForecasting ?? (bool) (



                    auth()->user()?->isSuperAdmin()



                    || auth()->user()?->isCompanyAdminRole()



                    || auth()->user()?->isCbo()



                );



                $userRoleType = $userRoleType ?? 'company_admin';



                $canViewActiveBranches = $canViewActiveBranches ?? (bool) (



                    auth()->user()?->isSuperAdmin()



                    || auth()->user()?->isCompanyAdminRole()



                    || auth()->user()?->isCbo()



                );



                $userBranchId = $userBranchId ?? auth()->user()?->branch_id;



                $userBranchIds = $userBranchIds ?? (auth()->user() ? auth()->user()->getMyBranchIds() : []);



                $userBranchType = $userBranchType ?? auth()->user()?->branch?->branch_type;



                $hasDefaultBranch = $hasDefaultBranch ?? false;



                $hasCocoBranch    = $hasCocoBranch ?? false;



                $hasNonCocoBranch = $hasNonCocoBranch ?? false;



            @endphp



            <button type="button" class="da-forecast-btn" id="daForecastBtn" onclick="toggleForecasting()" title="View Forecasting &amp; Current Month Hot Prospects">



                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/><circle cx="12" cy="12" r="2.5" fill="currentColor" fill-opacity="0.3"/></svg>



                <span id="daForecastBtnText">Forecasting</span>



            </button>



        </div>



        {{-- Active chips --}}



        <div class="da-chips" id="daChips"></div>



    </div>



    {{-- â•â•â•â• BODY â•â•â•â• --}}



    <div class="da-body" id="daBody">



        {{-- Error bar --}}



        <div class="da-error-bar" id="daError">



            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>



            <span id="daErrorText">Failed to load dashboard data. Please try again.</span>



            <button onclick="dashboardLoad()" style="margin-left:auto;padding:4px 12px;border-radius:7px;border:1px solid #fecaca;background:#fff;font-size:12px;font-weight:700;color:var(--da-red);cursor:pointer">Retry</button>



        </div>



        {{-- ── KPIs ── --}}



        <div id="daKpiSection">



            <div class="da-section-head">



                <div class="da-section-title">



                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>



                    Key Metrics



                </div>



                <span class="da-badge" id="daKpiPeriod">–</span>



            </div>



            <div class="da-kpi-grid" id="daKpiGrid">



                @for($i = 0; $i < 7; $i++)



                <div class="da-skel-card">



                    <div class="da-skel" style="height:38px;width:38px;border-radius:12px;margin-bottom:12px"></div>



                    <div class="da-skel" style="height:26px;width:50%;margin-bottom:8px"></div>



                    <div class="da-skel" style="height:12px;width:70%;margin-bottom:8px"></div>



                    <div class="da-skel" style="height:12px;width:40%"></div>



                </div>



                @endfor



            </div>



        </div>



        {{-- ── Forecasting Section ── --}}



        <div id="daForecastSection" style="display:none;">



            <div class="da-section-head">



                <div class="da-section-title">



                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/><circle cx="12" cy="12" r="2.5" fill="currentColor" fill-opacity="0.3"/></svg>



                    Forecasting



                </div>



                <div style="display:flex; align-items:center; gap:8px;">



                    <span class="da-badge" style="background:#fee2e2; color:#b91c1c; border-color:#fecaca; font-weight:700;">Current Month Hot Prospects</span>



                    <button type="button" onclick="toggleForecasting(false)" class="da-qb" style="padding:3px 10px; font-size:11px; cursor:pointer;" title="Switch back to Key Metrics">



                        â† Back to Key Metrics



                    </button>



                </div>



            </div>



            <div class="da-forecast-grid" id="daForecastGrid">



                <div class="da-skel-card">



                    <div class="da-skel" style="height:38px;width:38px;border-radius:12px;margin-bottom:12px"></div>



                    <div class="da-skel" style="height:26px;width:50%;margin-bottom:8px"></div>



                    <div class="da-skel" style="height:12px;width:70%;margin-bottom:8px"></div>



                    <div class="da-skel" style="height:12px;width:40%"></div>



                </div>



            </div>



        </div>



        {{-- ── Target Tracking Card ── --}}



        <div class="da-target-card" style="display:none;" id="daTargetCard">



            <div class="da-target-card-head">



                <div class="da-card-title" style="font-size: 15px; font-weight: 800; color: var(--da-text); display: flex; align-items: center; gap: 8px;">



                    🎯 Sales Target Tracking



                </div>



                <span class="da-badge" id="daTargetTitle" style="font-size: 11px; font-weight: 800; background: #fff1e8; color: var(--da-orange); padding: 4px 10px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.5px;">Overall Target</span>



            </div>



            <div class="da-target-card-body">



                <div class="target-track-container">



                    <!-- Progress Arc (Left Column) -->



                    <div class="target-gauge-wrapper">



                        <div class="target-gauge-svg-container">



                            <svg class="target-gauge-svg" viewBox="0 0 120 120">



                                <defs>



                                    <linearGradient id="tgtGradLow" x1="0%" y1="0%" x2="100%" y2="100%">



                                        <stop offset="0%" stop-color="#ef4444" />



                                        <stop offset="100%" stop-color="#f97316" />



                                    </linearGradient>



                                    <linearGradient id="tgtGradNormal" x1="0%" y1="0%" x2="100%" y2="100%">



                                        <stop offset="0%" stop-color="#f97316" />



                                        <stop offset="100%" stop-color="#16a34a" />



                                    </linearGradient>



                                    <linearGradient id="tgtGradSuccess" x1="0%" y1="0%" x2="100%" y2="100%">



                                        <stop offset="0%" stop-color="#10b981" />



                                        <stop offset="100%" stop-color="#059669" />



                                    </linearGradient>



                                </defs>



                                <circle cx="60" cy="60" r="50" fill="transparent" stroke="#f3f0f6" stroke-width="8" />



                                <circle cx="60" cy="60" r="50" fill="transparent" stroke="url(#tgtGradNormal)" stroke-width="8"



                                        stroke-dasharray="314.16" stroke-dashoffset="314.16" stroke-linecap="round"



                                        style="transition: stroke-dashoffset 0.8s cubic-bezier(0.4, 0, 0.2, 1); transform: rotate(-90deg); transform-origin: 60px 60px;"



                                        id="circleProgress" />



                            </svg>



                            <div class="target-gauge-text">



                                <div class="target-gauge-pct" id="lblPercentVal">0%</div>



                                <div class="target-gauge-lbl">Achieved</div>



                            </div>



                        </div>



                        <div class="target-status-badge" id="lblStatusText">TARGET TRACKING ACTIVE</div>



                    </div>



                    <!-- Target Metrics (Right Column) -->



                    <div class="target-widgets-grid">



                        <!-- Allocated Target -->



                        <div class="target-widget-card allocated">



                            <div class="target-widget-ico">



                                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">



                                    <circle cx="12" cy="12" r="10" />



                                    <circle cx="12" cy="12" r="6" />



                                    <circle cx="12" cy="12" r="2" />



                                </svg>



                            </div>



                            <div class="target-widget-content">



                                <span class="target-widget-label">Allocated Target</span>



                                <span class="target-widget-val" id="lblTargetVal">₹0.00</span>



                            </div>



                        </div>



                        <!-- Achieved Collection -->



                        <div class="target-widget-card achieved">



                            <div class="target-widget-ico">



                                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">



                                    <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />



                                </svg>



                            </div>



                            <div class="target-widget-content">



                                <span class="target-widget-label">Achieved Collection</span>



                                <span class="target-widget-val" id="lblAchievedVal">₹0.00</span>



                            </div>



                        </div>



                        <!-- Pending Target -->



                        <div class="target-widget-card pending">



                            <div class="target-widget-ico">



                                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">



                                    <circle cx="12" cy="12" r="10" />



                                    <line x1="12" y1="8" x2="12" y2="12" />



                                    <line x1="12" y1="16" x2="12.01" y2="16" />



                                </svg>



                            </div>



                            <div class="target-widget-content">



                                <span class="target-widget-label">Pending Target</span>



                                <span class="target-widget-val" id="lblPendingVal">₹0.00</span>



                            </div>



                        </div>



                    </div>



                </div>



                <!-- Linear Progress Bar -->



                <div class="target-linear-progress-wrap">



                    <div class="target-linear-progress-lbls">



                        <span>Progress Overview</span>



                        <span id="lblLinearProgressPct">0%</span>



                    </div>



                    <div class="target-linear-progress-bar">



                        <div class="target-linear-progress-inner" id="barProgress"></div>



                    </div>



                </div>



            </div>



        </div>



        {{-- ── Financials ── --}}



        <div>



            <div class="da-section-head">



                <div class="da-section-title">



                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>



                    Payment Financials



                </div>



                <span class="da-badge">From Lead Products</span>



            </div>



            <div class="da-fin-grid" id="daFinGrid">



                @for($i = 0; $i < 3; $i++)



                <div class="da-skel-card" style="border-left: 4px solid #e2dfe6; min-height: 135px; justify-content: space-between;">



                    <div class="da-skel" style="height:11px;width:60%;"></div>



                    <div class="da-skel" style="height:24px;width:70%;margin-top:8px;"></div>



                    <div class="da-skel" style="height:12px;width:40%;margin-top:8px;"></div>



                    <div class="da-skel" style="height:6px;width:100%;margin-top:12px;border-radius:3px;"></div>



                </div>



                @endfor



            </div>



        </div>



        {{-- ── Total Activities ── --}}



        <div>



            <div class="da-section-head">



                <div class="da-section-title">



                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>



                    Total Activities



                </div>



                <span class="da-badge">Reminders & Calls</span>



            </div>



            <div class="da-activities-grid" id="daActivitiesGrid">



                @for($i = 0; $i < 3; $i++)



                <div class="da-skel-card">



                    <div class="da-skel" style="height:38px;width:38px;border-radius:12px;margin-bottom:12px"></div>



                    <div class="da-skel" style="height:26px;width:50%;margin-bottom:8px"></div>



                    <div class="da-skel" style="height:12px;width:70%;margin-bottom:8px"></div>



                    <div class="da-skel" style="height:12px;width:40%"></div>



                </div>



                @endfor



            </div>



        </div>



        {{-- ── Funnel + Source ── --}}



        <div class="da-two-col">



            <div class="da-card">



                <div class="da-card-head">



                    <div class="da-card-title">📊 Pipeline Funnel (Product Wise)</div>



                    <span class="da-badge" id="daFunnelTotal">–</span>



                </div>



                <div class="da-card-body" id="daFunnelBody">



                    <div class="da-skel" style="height:280px"></div>



                </div>



            </div>



            <div class="da-card">



                <div class="da-card-head">



                    <div class="da-card-title">📡 Source Distribution</div>



                    <span class="da-badge" id="daSourceTotal">–</span>



                </div>



                <div class="da-card-body" id="daSourceBody">



                    <div class="da-skel" style="height:280px"></div>



                </div>



            </div>



        </div>



        {{-- ── Branch + Team Performance ── --}}



        <div class="da-half">



            <div class="da-card">



                <div class="da-card-head">



                    <div class="da-card-title">ðŸ¢ Branch-wise Performance</div>



                    <span class="da-badge">Highest → Lowest</span>



                </div>



                <div id="daBranchBody" style="overflow-x:auto;max-height:480px;overflow-y:auto">



                    <div style="padding:16px"><div class="da-skel" style="height:200px"></div></div>



                </div>



            </div>



            <div class="da-card">



                <div class="da-card-head">



                    <div class="da-card-title">👥 Team Performance</div>



                    <span class="da-badge">All members</span>



                </div>



                <div id="daTeamBody" style="overflow-x:auto;max-height:480px;overflow-y:auto">



                    <div style="padding:16px"><div class="da-skel" style="height:200px"></div></div>



                </div>



            </div>



        </div>



        {{-- ── Call Updates (8 cols) + Reminders (4 cols) ── --}}



        <div class="da-two-col">



            <div class="da-card">



                <div class="da-card-head">



                    <div class="da-card-title">📞 Recent Call Updates</div>



                    <a href="{{ route('leads.calls.index') }}" style="font-size:12px;font-weight:700;color:var(--da-orange);text-decoration:none">Show all →</a>



                </div>



                <div id="daFollowupBody" style="max-height:400px;overflow-y:auto">



                    <div style="padding:16px"><div class="da-skel" style="height:180px"></div></div>



                </div>



            </div>



            <div class="da-card">



                <div class="da-card-head">



                    <div class="da-card-title">🔔 Reminders</div>



                    <div style="display:flex;gap:10px;align-items:center">



                        <div id="daReminderBadge" style="display:flex;gap:6px;align-items:center">



                            <span class="da-badge">–</span>



                        </div>



                        <a href="{{ route('tasks.index') }}" style="font-size:12px;font-weight:700;color:var(--da-orange);text-decoration:none">Show all →</a>



                    </div>



                </div>



                <div id="daReminderBody" style="max-height:400px;overflow-y:auto">



                    <div style="padding:16px"><div class="da-skel" style="height:180px"></div></div>



                </div>



            </div>



        </div>



        {{-- ── Recent Leads ── --}}



        <div class="da-card">



            <div class="da-card-head">



                <div class="da-card-title">📋 Recent Leads</div>



                <a href="{{ route('leads.index') }}" style="font-size:12px;font-weight:700;color:var(--da-orange);text-decoration:none">View all →</a>



            </div>



            <div style="overflow-x:auto" id="daRecentBody">



                <div style="padding:16px"><div class="da-skel" style="height:200px"></div></div>



            </div>



        </div>



    </div>{{-- /da-body --}}



</div>{{-- /da-page --}}



{{-- ── Total Prospects Key Metrics Modal ── --}}



<div class="da-modal-overlay" id="daTotalProspectsModal" onclick="if(event.target === this) closeTotalProspectsModal()">



    <div class="da-modal-container" role="dialog" aria-modal="true" aria-labelledby="daModalMainTitle" style="position:relative;">



        <div id="daModalPreloader" style="display:none; position:absolute; inset:0; background:rgba(255,255,255,0.85); backdrop-filter:blur(3px); z-index:100; flex-direction:column; align-items:center; justify-content:center;">



            <div style="width:42px; height:42px; border:3px solid #fecaca; border-top-color:#dc2626; border-radius:50%; animation:spin 0.8s linear infinite;"></div>



            <div style="margin-top:14px; font-size:14px; font-weight:700; color:#991b1b; letter-spacing:0.3px;">Loading Key Metrics Data...</div>



        </div>



        <div class="da-modal-head">



            <div class="da-modal-title-wrap">



                <div class="da-modal-title" id="daModalMainTitle">



                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="var(--da-orange)" stroke-width="2.2">



                        <path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>



                    </svg>



                    <span>Key Metrics</span>



                </div>



                <div style="display:inline-flex; align-items:center; gap:6px; background:#fff; padding:4px 10px; border:1px solid #fecaca; border-radius:10px; box-shadow:0 1px 3px rgba(0,0,0,0.05);" title="Select month for Key Metrics">



                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="#dc2626" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="10"/></svg>



                    <input type="month" id="daKeyMetricsMonthPicker" class="da-input" style="padding:2px 4px; font-size:12px; font-weight:700; border:none; background:transparent; color:#b91c1c; outline:none; cursor:pointer;" onchange="onKeyMetricsMonthChange(this.value)">



                </div>



                <span class="da-badge" id="daModalPeriodBadge" style="background:#fee2e2; color:#b91c1c; border-color:#fecaca; font-weight:700;">Current Month</span>



                <span class="da-badge" id="daModalTotalBadge" style="background:#f1f5f9; color:#0f172a; border-color:#cbd5e1; font-weight:800; font-size:12px;">Total Prospects: <span id="daModalTotalProspectsCount">0</span></span>



                @if($canViewActiveBranches ?? true)
                {{-- Active Branches Custom Dropdown — Company Admin / CBO only --}}
                <div class="da-custom-select-wrapper" id="daCustomBranchWrapper" style="position:relative; display:inline-block;">
                    <button type="button" class="da-custom-select-btn" id="daCustomBranchBtn" onclick="toggleBranchCustomDropdown(event)" style="display:inline-flex; align-items:center; gap:8px; background:linear-gradient(135deg,#ecfdf5,#f0fdf4); padding:6px 14px; border:1.5px solid #6ee7b7; border-radius:12px; box-shadow:0 2px 8px rgba(5,150,105,0.12); cursor:pointer; transition:all 0.2s ease; outline:none;" title="Filter Key Metrics by Branch">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="#059669" style="flex-shrink:0;"><path fill-rule="evenodd" d="M3 5.25a.75.75 0 01.75-.75h16.5a.75.75 0 010 1.5H3.75A.75.75 0 013 5.25zm0 4.5A.75.75 0 013.75 9h16.5a.75.75 0 010 1.5H3.75A.75.75 0 013 9.75zm0 4.5a.75.75 0 01.75-.75h16.5a.75.75 0 010 1.5H3.75a.75.75 0 01-.75-.75zm0 4.5a.75.75 0 01.75-.75H12a.75.75 0 010 1.5H3.75a.75.75 0 01-.75-.75z" clip-rule="evenodd" /></svg>
                        <span style="font-size:11px; font-weight:700; color:#047857; white-space:nowrap; flex-shrink:0; letter-spacing:0.3px;">Branch:</span>
                        <span id="daCustomBranchLabel" style="font-size:12px; font-weight:800; color:#065f46; white-space:nowrap; max-width:210px; overflow:hidden; text-overflow:ellipsis;">All Branches (HO View)</span>
                        <svg id="daCustomBranchChevron" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="#059669" stroke-width="2.5" style="transition:transform 0.2s ease; flex-shrink:0;"><path d="M6 9l6 6 6-6"/></svg>
                    </button>

                    {{-- Native select kept hidden for form sync / fallback --}}
                    <select id="daModalBranchDropdown" onchange="onKeyMetricsBranchChange(this.value)" style="display:none;">
                        <option value="">All Branches (HO View)</option>
                    </select>

                    {{-- Floating Dropdown Menu Popup --}}
                    <div class="da-custom-select-menu" id="daCustomBranchMenu" style="display:none; position:absolute; top:calc(100% + 6px); right:0; min-width:320px; max-width:380px; background:#ffffff; border:1px solid #cbd5e1; border-radius:14px; box-shadow:0 14px 36px -4px rgba(0,0,0,0.18), 0 4px 14px rgba(0,0,0,0.06); z-index:99999; overflow:hidden;">
                        {{-- Search Input Header --}}
                        <div style="padding:10px 12px; background:#f8fafc; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; gap:8px;">
                            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="#64748b" stroke-width="2.5" style="flex-shrink:0;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                            <input type="text" id="daBranchSearchInput" placeholder="Search active branch..." oninput="filterBranchCustomDropdown(this.value)" style="width:100%; border:none; background:transparent; font-size:12px; outline:none; font-weight:600; color:#0f172a; font-family:inherit;">
                        </div>

                        {{-- Options List Container --}}
                        <div id="daCustomBranchOptionsList" style="max-height:280px; overflow-y:auto; padding:6px;">
                            <!-- Dynamically populated by JS -->
                        </div>
                    </div>
                </div>
                @endif



            </div>



            <button type="button" class="da-modal-close" onclick="closeTotalProspectsModal()" title="Close (Esc)">



                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>



                <span>Close</span>



            </button>



        </div>



        <div class="da-modal-body">



            <div class="da-modal-split-grid" style="grid-template-columns: 1fr;">



                {{-- ── Key Metrics Cards — shown based on user role ── --}}



                <div class="da-modal-col-left">



                    {{-- ─────────────────────────────────────────────────────



                         Section Card 1: NST - HO



                         Visible to: Company Admin, CBO, or any user with Default/HO branch



                    ───────────────────────────────────────────────────── --}}



                    @if($hasDefaultBranch ?? false)



                    <div class="da-modal-section-card">



                        <div class="da-modal-section-head">



                            <div class="da-modal-section-heading">



                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#4f46e5" stroke-width="2.2">



                                    <path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>



                                </svg>



                                <span id="daModalNstHoHeading">NST - HO</span>



                            </div>



                            <span class="da-badge" style="font-size:10px; font-weight:700; background:rgba(79,70,229,0.08); color:#4f46e5; border-color:rgba(79,70,229,0.2);">



                                @if(in_array($userRoleType ?? 'company_admin', ['nst']))



                                    Your Data • Default Branch (HO)



                                @elseif(($userRoleType ?? '') === 'tl')



                                    Team Data • Default Branch (HO)



                                @elseif(($userRoleType ?? '') === 'branch_manager')



                                    Your Branch • Excl. Channel Partner



                                @elseif(($userRoleType ?? '') === 'branch_admin')



                                    Branch Data • Default Branch (HO)



                                @else



                                    Default Branch (HO) • Excl. Channel Partner



                                @endif



                            </span>



                        </div>



                        <div class="da-modal-kpi-grid">



                            {{-- Card 1: Total Prospect count --}}



                            <div class="da-modal-metric-card" onclick="openBranchHotLeadsModal('nst_ho', document.getElementById('daModalNstHoHeading')?.textContent || 'NST - HO')" style="background:linear-gradient(135deg, #e11d48 0%, #f43f5e 50%, #fb7185 100%); cursor:pointer;" title="Click to view NST - HO hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="#ffffff">



                                        <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.177A7.547 7.547 0 016.648 6.61a.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.545 3.75 3.75 0 013.255 3.717z" clip-rule="evenodd" />



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalProspectCount">0</div>



                                    <div class="da-modal-metric-lbl">Total Prospect count</div>



                                    <div class="da-modal-metric-sub" id="daModalProspectSub">Default Branch (HO) • Excl. CP</div>



                                </div>



                            </div>



                            {{-- Card 2: Deal Value --}}



                            <div class="da-modal-metric-card" onclick="openBranchHotLeadsModal('nst_ho', document.getElementById('daModalNstHoHeading')?.textContent || 'NST - HO')" style="background:linear-gradient(135deg, #4f46e5 0%, #6366f1 50%, #818cf8 100%); cursor:pointer;" title="Click to view NST - HO hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">



                                        <path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalDealValue">₹0.00</div>



                                    <div class="da-modal-metric-lbl">Deal Value</div>



                                    <div class="da-modal-metric-sub">Total Deal value of Hot products</div>



                                </div>



                            </div>



                            {{-- Card 3: Expected Collection value --}}



                            <div class="da-modal-metric-card" onclick="openBranchHotLeadsModal('nst_ho', document.getElementById('daModalNstHoHeading')?.textContent || 'NST - HO')" style="background:linear-gradient(135deg, #059669 0%, #10b981 50%, #34d399 100%); cursor:pointer;" title="Click to view NST - HO hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">



                                        <line x1="12" y1="1" x2="12" y2="23"/>



                                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalExpectedCollection">₹0.00</div>



                                    <div class="da-modal-metric-lbl">Expected value</div>



                                    <div class="da-modal-metric-sub">Expected closure collection</div>



                                </div>



                            </div>



                        </div>



                    </div>



                    @endif



                    {{-- ─────────────────────────────────────────────────────



                         Section Card 2: Channel Partner - NON COCO



                         Visible to: Users associated with NON COCO branches or products



                    ───────────────────────────────────────────────────── --}}



                    @if($hasNonCocoBranch ?? false)



                    <div class="da-modal-section-card">



                        <div class="da-modal-section-head">



                            <div class="da-modal-section-heading">



                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#0284c7" stroke-width="2.2">



                                    <path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>



                                </svg>



                                <span id="daModalNonCocoHeading">Channel Partner - NON COCO Model</span>



                            </div>



                            <span class="da-badge" style="font-size:10px; font-weight:700; background:rgba(2,132,199,0.08); color:#0284c7; border-color:rgba(2,132,199,0.2);">



                                @if(in_array($userRoleType ?? 'company_admin', ['nst']))



                                    Your Data • NON COCO



                                @elseif(($userRoleType ?? '') === 'tl')



                                    Team Data • NON COCO



                                @elseif(in_array($userRoleType ?? '', ['branch_manager', 'branch_admin']))



                                    Branch Data • NON COCO



                                @else



                                    NON COCO Hot Products



                                @endif



                            </span>



                        </div>



                        <div class="da-modal-kpi-grid">



                            {{-- Card 1: Total Prospect count --}}



                            <div class="da-modal-metric-card"



                                onclick="openBranchHotLeadsModal('non_coco', document.getElementById('daModalNonCocoHeading')?.textContent || 'Channel Partner - NON COCO Model')"



                                style="background:linear-gradient(135deg, #e11d48 0%, #f43f5e 50%, #fb7185 100%); cursor:pointer;" title="Click to view NON COCO hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="#ffffff">



                                        <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.177A7.547 7.547 0 016.648 6.61a.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.545 3.75 3.75 0 013.255 3.717z" clip-rule="evenodd" />



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalNonCocoCount">0</div>



                                    <div class="da-modal-metric-lbl">Total Prospect count</div>



                                    <div class="da-modal-metric-sub">NON COCO Hot products</div>



                                </div>



                            </div>



                            {{-- Card 2: Deal Value --}}



                            <div class="da-modal-metric-card"



                                onclick="openBranchHotLeadsModal('non_coco', document.getElementById('daModalNonCocoHeading')?.textContent || 'Channel Partner - NON COCO Model')"



                                style="background:linear-gradient(135deg, #0284c7 0%, #0ea5e9 50%, #38bdf8 100%); cursor:pointer;" title="Click to view NON COCO hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">



                                        <path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalNonCocoDealValue">₹0.00</div>



                                    <div class="da-modal-metric-lbl">Deal Value</div>



                                    <div class="da-modal-metric-sub">Total Deal value of NON COCO</div>



                                </div>



                            </div>



                            {{-- Card 3: Expected Collection value --}}



                            <div class="da-modal-metric-card"



                                onclick="openBranchHotLeadsModal('non_coco', document.getElementById('daModalNonCocoHeading')?.textContent || 'Channel Partner - NON COCO Model')"



                                style="background:linear-gradient(135deg, #059669 0%, #10b981 50%, #34d399 100%); cursor:pointer;" title="Click to view NON COCO hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">



                                        <line x1="12" y1="1" x2="12" y2="23"/>



                                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalNonCocoExpectedValue">₹0.00</div>



                                    <div class="da-modal-metric-lbl">Expected Value</div>



                                    <div class="da-modal-metric-sub">Expected closure value</div>



                                </div>



                            </div>



                        </div>



                    </div>



                    @endif



                    {{-- ─────────────────────────────────────────────────────



                         Section Card 3: Channel Partner - COCO



                         Visible to: Users associated with COCO branches or products



                    ───────────────────────────────────────────────────── --}}



                    @if($hasCocoBranch ?? false)



                    <div class="da-modal-section-card">



                        <div class="da-modal-section-head">



                            <div class="da-modal-section-heading">



                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#7c3aed" stroke-width="2.2">



                                    <path d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>



                                </svg>



                                <span id="daModalCocoHeading">Channel Partner - COCO Model</span>



                            </div>



                            <span class="da-badge" style="font-size:10px; font-weight:700; background:rgba(124,58,237,0.08); color:#7c3aed; border-color:rgba(124,58,237,0.2);">



                                @if(in_array($userRoleType ?? 'company_admin', ['nst']))



                                    Your Data • COCO



                                @elseif(($userRoleType ?? '') === 'tl')



                                    Team Data • COCO



                                @elseif(in_array($userRoleType ?? '', ['branch_manager', 'branch_admin']))



                                    Branch Data • COCO



                                @else



                                    COCO Hot Products



                                @endif



                            </span>



                        </div>



                        <div class="da-modal-kpi-grid">



                            {{-- Card 1: Total Prospect count --}}



                            <div class="da-modal-metric-card"



                                onclick="openBranchHotLeadsModal('coco', document.getElementById('daModalCocoHeading')?.textContent || 'Channel Partner - COCO Model')"



                                style="background:linear-gradient(135deg, #e11d48 0%, #f43f5e 50%, #fb7185 100%); cursor:pointer;" title="Click to view COCO hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="#ffffff">



                                        <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.177A7.547 7.547 0 016.648 6.61a.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.545 3.75 3.75 0 013.255 3.717z" clip-rule="evenodd" />



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalCocoCount">0</div>



                                    <div class="da-modal-metric-lbl">Total Prospect count</div>



                                    <div class="da-modal-metric-sub">COCO Hot products</div>



                                </div>



                            </div>



                            {{-- Card 2: Deal Value --}}



                            <div class="da-modal-metric-card"



                                onclick="openBranchHotLeadsModal('coco', document.getElementById('daModalCocoHeading')?.textContent || 'Channel Partner - COCO Model')"



                                style="background:linear-gradient(135deg, #7c3aed 0%, #9333ea 50%, #a855f7 100%); cursor:pointer;" title="Click to view COCO hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">



                                        <path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalCocoDealValue">₹0.00</div>



                                    <div class="da-modal-metric-lbl">Deal Value</div>



                                    <div class="da-modal-metric-sub">Total Deal value of COCO</div>



                                </div>



                            </div>



                            {{-- Card 3: Expected Collection value --}}



                            <div class="da-modal-metric-card"



                                onclick="openBranchHotLeadsModal('coco', document.getElementById('daModalCocoHeading')?.textContent || 'Channel Partner - COCO Model')"



                                style="background:linear-gradient(135deg, #059669 0%, #10b981 50%, #34d399 100%); cursor:pointer;" title="Click to view COCO hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">



                                        <line x1="12" y1="1" x2="12" y2="23"/>



                                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalCocoExpectedValue">₹0.00</div>



                                    <div class="da-modal-metric-lbl">Expected Value</div>



                                    <div class="da-modal-metric-sub">Expected closure value</div>



                                </div>



                            </div>



                        </div>



                    </div>



                    @endif



                    {{-- ─────────────────────────────────────────────────────



                         Section Card 4: CST



                         Visible to: All dashboard viewers with CST access



                    ───────────────────────────────────────────────────── --}}



                    @if($canViewCst ?? true)



                    <div class="da-modal-section-card">



                        <div class="da-modal-section-head">



                            <div class="da-modal-section-heading">



                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#0d9488" stroke-width="2.2">



                                    <path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>



                                </svg>



                                <span>CST</span>



                            </div>



                            <span class="da-badge" style="font-size:10px; font-weight:700; background:rgba(13,148,136,0.08); color:#0d9488; border-color:rgba(13,148,136,0.2);">



                                Renewals &amp; Development



                            </span>



                        </div>



                        <div class="da-modal-kpi-grid">



                            {{-- Card 1: Total Prospect count --}}



                            <div class="da-modal-metric-card"



                                onclick="openBranchHotLeadsModal('cst', 'CST')"



                                style="background:linear-gradient(135deg, #e11d48 0%, #f43f5e 50%, #fb7185 100%); cursor:pointer;" title="Click to view CST hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="#ffffff">



                                        <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.177A7.547 7.547 0 016.648 6.61a.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.545 3.75 3.75 0 013.255 3.717z" clip-rule="evenodd" />



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalCstCount">0</div>



                                    <div class="da-modal-metric-lbl">Total Prospect count</div>



                                    <div class="da-modal-metric-sub">Renewals &amp; Development</div>



                                </div>



                            </div>



                            {{-- Card 2: Deal Value --}}



                            <div class="da-modal-metric-card"



                                onclick="openBranchHotLeadsModal('cst', 'CST')"



                                style="background:linear-gradient(135deg, #0d9488 0%, #14b8a6 50%, #2dd4bf 100%); cursor:pointer;" title="Click to view CST hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">



                                        <path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalCstDealValue">₹0.00</div>



                                    <div class="da-modal-metric-lbl">Deal Value</div>



                                    <div class="da-modal-metric-sub">Total Deal value of CST</div>



                                </div>



                            </div>



                            {{-- Card 3: Expected Collection value --}}



                            <div class="da-modal-metric-card"



                                onclick="openBranchHotLeadsModal('cst', 'CST')"



                                style="background:linear-gradient(135deg, #059669 0%, #10b981 50%, #34d399 100%); cursor:pointer;" title="Click to view CST hot prospects">



                                <div class="da-modal-metric-icon">



                                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">



                                        <line x1="12" y1="1" x2="12" y2="23"/>



                                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>



                                    </svg>



                                </div>



                                <div class="da-modal-metric-content">



                                    <div class="da-modal-metric-val" id="daModalCstExpectedValue">₹0.00</div>



                                    <div class="da-modal-metric-lbl">Expected Value</div>



                                    <div class="da-modal-metric-sub">Expected closure value</div>



                                </div>



                            </div>



                        </div>



                    </div>



                    @endif



                </div>



                {{-- ── Branch-specific NST & CST cards (shown when a branch is selected from dropdown) — Only for Company Admin ── --}}



                <div id="daModalBranchNstCstSection" style="display:none;">



                    {{-- Branch NST Card --}}

                    <div class="da-modal-section-card" id="daModalBranchNstCard">



                        <div class="da-modal-section-head">



                            <div class="da-modal-section-heading">



                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#4f46e5" stroke-width="2.2"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>



                                <span id="daModalBranchNstHeading">NST</span>



                            </div>



                            <span class="da-badge" style="font-size:10px; font-weight:700; background:rgba(79,70,229,0.08); color:#4f46e5; border-color:rgba(79,70,229,0.2);">New Sales Team</span>



                        </div>



                        <div class="da-modal-kpi-grid">



                            <div class="da-modal-metric-card" onclick="openBranchHotLeadsModal(window.daSelectedBranchId, window.daSelectedBranchName + ' - NST', 'nst')" style="background:linear-gradient(135deg, #e11d48 0%, #f43f5e 50%, #fb7185 100%); cursor:pointer;">

                                <div class="da-modal-metric-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="#ffffff"><path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.177A7.547 7.547 0 016.648 6.61a.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.545 3.75 3.75 0 013.255 3.717z" clip-rule="evenodd" /></svg></div>

                                <div class="da-modal-metric-content">

                                    <div class="da-modal-metric-val" id="daModalBranchNstCount">0</div>

                                    <div class="da-modal-metric-lbl">Total Prospect count</div>

                                    <div class="da-modal-metric-sub">NST Hot products</div>

                                </div>

                            </div>



                            <div class="da-modal-metric-card" onclick="openBranchHotLeadsModal(window.daSelectedBranchId, window.daSelectedBranchName + ' - NST', 'nst')" style="background:linear-gradient(135deg, #4f46e5 0%, #6366f1 50%, #818cf8 100%); cursor:pointer;">

                                <div class="da-modal-metric-icon"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2"><path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>

                                <div class="da-modal-metric-content">

                                    <div class="da-modal-metric-val" id="daModalBranchNstDeal">₹0.00</div>

                                    <div class="da-modal-metric-lbl">Deal Value</div>

                                    <div class="da-modal-metric-sub">NST Total Deal value</div>

                                </div>

                            </div>



                            <div class="da-modal-metric-card" onclick="openBranchHotLeadsModal(window.daSelectedBranchId, window.daSelectedBranchName + ' - NST', 'nst')" style="background:linear-gradient(135deg, #059669 0%, #10b981 50%, #34d399 100%); cursor:pointer;">

                                <div class="da-modal-metric-icon"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>

                                <div class="da-modal-metric-content">

                                    <div class="da-modal-metric-val" id="daModalBranchNstExp">₹0.00</div>

                                    <div class="da-modal-metric-lbl">Expected Value</div>

                                    <div class="da-modal-metric-sub">Expected closure value</div>

                                </div>

                            </div>



                        </div>



                    </div>



                    {{-- Branch CST Card --}}

                    <div class="da-modal-section-card" id="daModalBranchCstCard" style="margin-top:16px;">



                        <div class="da-modal-section-head">



                            <div class="da-modal-section-heading">



                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#0d9488" stroke-width="2.2"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>



                                <span id="daModalBranchCstHeading">CST</span>



                            </div>



                            <span class="da-badge" style="font-size:10px; font-weight:700; background:rgba(13,148,136,0.08); color:#0d9488; border-color:rgba(13,148,136,0.2);">Renewals &amp; Development</span>



                        </div>



                        <div class="da-modal-kpi-grid">



                            <div class="da-modal-metric-card" onclick="openBranchHotLeadsModal(window.daSelectedBranchId, window.daSelectedBranchName + ' - CST', 'cst')" style="background:linear-gradient(135deg, #e11d48 0%, #f43f5e 50%, #fb7185 100%); cursor:pointer;">

                                <div class="da-modal-metric-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="#ffffff"><path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.177A7.547 7.547 0 016.648 6.61a.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.545 3.75 3.75 0 013.255 3.717z" clip-rule="evenodd" /></svg></div>

                                <div class="da-modal-metric-content">

                                    <div class="da-modal-metric-val" id="daModalBranchCstCount">0</div>

                                    <div class="da-modal-metric-lbl">Total Prospect count</div>

                                    <div class="da-modal-metric-sub">CST Renewals &amp; Development</div>

                                </div>

                            </div>



                            <div class="da-modal-metric-card" onclick="openBranchHotLeadsModal(window.daSelectedBranchId, window.daSelectedBranchName + ' - CST', 'cst')" style="background:linear-gradient(135deg, #0d9488 0%, #14b8a6 50%, #2dd4bf 100%); cursor:pointer;">

                                <div class="da-modal-metric-icon"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2"><path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>

                                <div class="da-modal-metric-content">

                                    <div class="da-modal-metric-val" id="daModalBranchCstDeal">₹0.00</div>

                                    <div class="da-modal-metric-lbl">Deal Value</div>

                                    <div class="da-modal-metric-sub">CST Total Deal value</div>

                                </div>

                            </div>



                            <div class="da-modal-metric-card" onclick="openBranchHotLeadsModal(window.daSelectedBranchId, window.daSelectedBranchName + ' - CST', 'cst')" style="background:linear-gradient(135deg, #059669 0%, #10b981 50%, #34d399 100%); cursor:pointer;">

                                <div class="da-modal-metric-icon"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>

                                <div class="da-modal-metric-content">

                                    <div class="da-modal-metric-val" id="daModalBranchCstExp">₹0.00</div>

                                    <div class="da-modal-metric-lbl">Expected Value</div>

                                    <div class="da-modal-metric-sub">Expected closure value</div>

                                </div>

                            </div>



                        </div>



                    </div>



                </div>

                {{-- ── Active Branches Comparison Table Section — Shown when "All Branches Comparison" is selected in dropdown ── --}}
                <div id="daModalActiveBranchesSection" style="display:none; margin-top:8px;">
                    <div class="da-modal-section-card">
                        <div class="da-modal-section-head" style="flex-wrap:wrap; gap:10px;">
                            <div class="da-modal-section-heading">
                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#059669" stroke-width="2.2"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span>Active Branches Performance &amp; Comparison</span>
                            </div>
                            
                            {{-- Filter Tabs --}}
                            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                <button type="button" class="da-branch-tab-btn active" id="daBranchTabAll" onclick="switchBranchTab('all')">All Branches</button>
                                <button type="button" class="da-branch-tab-btn" id="daBranchTabHo" onclick="switchBranchTab('ho')">HO</button>
                                <button type="button" class="da-branch-tab-btn" id="daBranchTabCoco" onclick="switchBranchTab('coco')">COCO</button>
                                <button type="button" class="da-branch-tab-btn" id="daBranchTabNonCoco" onclick="switchBranchTab('non_coco')">NON COCO</button>
                                <button type="button" class="da-branch-tab-btn" id="daBranchTabCompare" onclick="switchBranchTab('compare')">📊 Compare</button>
                            </div>
                        </div>

                        <div style="padding:14px;">
                            {{-- Active Branches Table --}}
                            <div id="daModalBranchTableWrap" style="overflow-x:auto;">
                                <table class="table table-sm table-hover" style="width:100%; border-collapse:collapse; font-size:12px; margin:0;">
                                    <thead>
                                        <tr style="background:#f8fafc; font-size:11px; color:#64748b;">
                                            <th rowspan="2" style="padding:10px 12px; text-align:left; vertical-align:middle; border-bottom:2px solid #e2e8f0; background:#f8fafc;">BRANCH NAME</th>
                                            <th colspan="2" style="padding:7px 10px; text-align:center; background:#e0e7ff; color:#3730a3; font-weight:800; border-right:1px solid #cbd5e1; border-top-left-radius:6px; border-top-right-radius:6px;">NST HOT PROSPECTS</th>
                                            <th colspan="2" style="padding:7px 10px; text-align:center; background:#ccfbf1; color:#115e59; font-weight:800; border-right:1px solid #cbd5e1; border-top-left-radius:6px; border-top-right-radius:6px;">CST HOT PROSPECTS</th>
                                            <th colspan="3" style="padding:7px 10px; text-align:center; background:#f1f5f9; color:#334155; font-weight:800; border-top-left-radius:6px; border-top-right-radius:6px;">OVERALL TOTALS</th>
                                        </tr>
                                        <tr style="background:#f8fafc; font-size:10.5px; color:#64748b; border-bottom:2px solid #e2e8f0;">
                                            <th style="padding:6px 10px; text-align:center; background:#eef2ff; color:#4338ca;">Count</th>
                                            <th style="padding:6px 10px; text-align:right; background:#eef2ff; color:#4338ca; border-right:1px solid #cbd5e1;">EXPECTED VALUE</th>
                                            <th style="padding:6px 10px; text-align:center; background:#f0fdf4; color:#047857;">Count</th>
                                            <th style="padding:6px 10px; text-align:right; background:#f0fdf4; color:#047857; border-right:1px solid #cbd5e1;">EXPECTED VALUE</th>
                                            <th style="padding:6px 10px; text-align:center;">Prospects</th>
                                            <th style="padding:6px 10px; text-align:right;">Deal Value</th>
                                            <th style="padding:6px 10px; text-align:right; color:#059669;">Expected Value</th>
                                        </tr>
                                    </thead>
                                    <tbody id="daModalBranchesTableBody">
                                        <!-- Populated dynamically by JS -->
                                    </tbody>
                                    <tfoot id="daModalBranchesTableFoot" style="font-weight:700; background:#f1f5f9;">
                                        <!-- Totals populated by JS -->
                                    </tfoot>
                                </table>
                            </div>

                            {{-- Compare View --}}
                            <div id="daModalBranchCompareWrap" style="display:none; flex-direction:column; gap:12px;">
                                <!-- Populated dynamically by renderBranchComparison() -->
                            </div>
                        </div>
                    </div>
                </div>



            </div>



        </div>



    </div>



</div>





{{-- ── Day Sales Tracker Full Modal ── --}}



<div class="da-modal-overlay" id="daDaySalesTrackerModal" onclick="if(event.target === this) closeDaySalesTrackerModal()">



    <div class="da-modal-container" role="dialog" aria-modal="true" aria-labelledby="daDstModalMainTitle">



        <div class="da-modal-head">



            <div class="da-modal-title-wrap">



                <div class="da-modal-title" id="daDstModalMainTitle">



                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#0284c7" stroke-width="2.2">



                        <path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>



                    </svg>



                    <span>Day Sales Tracker</span>



                </div>



                <span class="da-badge" id="daDstDateBadge" style="display:none;">Today</span>



                <span class="da-badge" id="daDstCountBadge" style="background:#dcfce7; color:#15803d; border-color:#bbf7d0; font-weight:700;">Total Payment Collection: 0</span>



                <span class="da-badge" id="daDstCollectionBadge" style="background:#fef3c7; color:#b45309; border-color:#fde68a; font-weight:700;">₹0.00 Collection</span>



            </div>



            <div style="display:flex; align-items:center; gap:10px;">



                <div style="display:flex; align-items:center; gap:6px;">



                    <label style="font-size:12px; font-weight:700; color:#64748b; margin:0;">From:</label>



                    <input type="date" id="daDstFromDatePicker" class="form-control" style="font-size:12px; height:34px; padding:4px 8px; border-radius:8px; border:1px solid #cbd5e1; width:130px;" onchange="handleDaySalesTrackerDateChange()">



                </div>



                <div style="display:flex; align-items:center; gap:6px;">



                    <label style="font-size:12px; font-weight:700; color:#64748b; margin:0;">To:</label>



                    <input type="date" id="daDstToDatePicker" class="form-control" style="font-size:12px; height:34px; padding:4px 8px; border-radius:8px; border:1px solid #cbd5e1; width:130px;" onchange="handleDaySalesTrackerDateChange()">



                </div>



                <input type="text" id="daDstSearchInput" placeholder="Quick search..." class="form-control" style="font-size:12px; height:34px; padding:4px 10px; border-radius:8px; border:1px solid #cbd5e1; width:200px;" oninput="filterDaySalesTable(this.value)">



                @if(in_array($userRoleType ?? 'company_admin', ['company_admin', 'cbo'], true))



                <button type="button" class="btn btn-sm" onclick="openAddCategoryModal()" style="background:#f0f9ff; color:#0284c7; border:1px solid #bae6fd; font-size:12px; height:34px; padding:0 12px; border-radius:8px; display:inline-flex; align-items:center; gap:5px; font-weight:700; cursor:pointer;" title="Add new category to list">



                    <span style="font-size:16px; line-height:1;">+</span> Category



                </button>



                <button type="button" class="btn btn-sm" onclick="openDaySalesPivotReportModal()" style="background:#fdf4ff; color:#a21caf; border:1px solid #f5d0fe; font-size:12px; height:34px; padding:0 12px; border-radius:8px; display:inline-flex; align-items:center; gap:5px; font-weight:700; cursor:pointer;" title="Generate Category Pivot Report">



                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg> Generate Report



                </button>



                @endif



                <button type="button" class="da-modal-close" onclick="closeDaySalesTrackerModal()" title="Close (Esc)">



                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>



                    <span>Close</span>



                </button>



            </div>



        </div>



        <div class="da-modal-body" style="padding:16px 28px 28px; max-width:1700px; flex:1; overflow:hidden; display:flex; flex-direction:column;">



            <div class="da-modal-table-wrap" style="background:#ffffff; border-radius:12px; border:1px solid #e2e8f0; overflow:auto; max-height:calc(100vh - 120px); flex:1; box-shadow:0 1px 3px rgba(0,0,0,0.03);">



                <table class="da-modal-table" style="width:100%; border-collapse:collapse;">



                    <thead style="position:sticky; top:0; z-index:10; background:#f8fafc;">



                        <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0;">



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:center; width:45px;">#</th>



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; width:70px;">Mon</th>



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; width:100px;">Date</th>



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Branch</th>



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; width:100px;">Branch Type</th>



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Team Leader</th>



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Team Member name</th>



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; width:180px;">Category</th>



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; width:150px;">Sale Type</th>



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Account name</th>



                            <th style="padding:12px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right; width:160px;">Current Month Collection</th>



                        </tr>



                    </thead>



                    <tbody id="daDstTableBody">



                        <tr><td colspan="11" style="text-align:center; padding:32px; color:#94a3b8;">Loading converted product details...</td></tr>



                    </tbody>



                    <tfoot id="daDstTableFoot" style="position:sticky; bottom:0; background:#f8fafc; z-index:10;">



                    </tfoot>



                </table>



            </div>



        </div>



    </div>



</div>



{{-- ── Add / Manage Category Modal ── --}}



<div class="da-modal-overlay" id="daDstAddCategoryModal" style="display:none; z-index:100001; align-items:center; justify-content:center; background:rgba(15,23,42,0.6);" onclick="if(event.target === this) closeAddCategoryModal()">



    <div style="background:#ffffff; border-radius:14px; width:560px; max-width:92%; padding:22px 24px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25); animation:daModalPop 0.18s ease-out; max-height:90vh; display:flex; flex-direction:column;">



        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid #e2e8f0;">



            <div style="display:flex; align-items:center; gap:10px;">



                <span style="display:inline-flex; width:32px; height:32px; border-radius:8px; background:#e0f2fe; color:#0284c7; align-items:center; justify-content:center; font-weight:bold; font-size:16px;">ðŸ·ï¸</span>



                <div>



                    <h5 style="margin:0; font-size:16px; font-weight:800; color:#0f172a;">Manage Day Sales Categories</h5>



                    <div style="font-size:11px; color:#64748b; margin-top:1px;">Add, view, edit or delete categories</div>



                </div>



            </div>



            <button type="button" onclick="closeAddCategoryModal()" style="border:none; background:transparent; font-size:18px; line-height:1; cursor:pointer; color:#94a3b8;" title="Close (Esc)">✕</button>



        </div>



        {{-- Add Category Form --}}



        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; margin-bottom:16px;">



            <label style="font-size:11px; font-weight:700; color:#475569; margin-bottom:6px; display:block; text-transform:uppercase; letter-spacing:0.5px;">Add New Category</label>



            <div style="display:flex; gap:8px;">



                <input type="text" id="daDstNewCatInput" class="form-control" placeholder="e.g. Social Media Marketing, SEO, ERP..." style="font-size:13px; border-radius:8px; border:1px solid #cbd5e1; height:36px; flex:1;" onkeydown="if(event.key==='Enter') submitNewCategory()">



                <button type="button" class="btn btn-primary btn-sm" id="daDstSubmitCatBtn" onclick="submitNewCategory()" style="font-size:12px; border-radius:8px; font-weight:700; background:#0284c7; border-color:#0284c7; padding:0 16px; white-space:nowrap; display:inline-flex; align-items:center; gap:5px;">



                    <span>+ Add</span>



                </button>



            </div>



            <div id="daDstCatError" style="display:none; color:#e11d48; font-size:11px; margin-top:5px; font-weight:600;"></div>



            <div id="daDstCatSuccess" style="display:none; color:#16a34a; font-size:11px; margin-top:5px; font-weight:600;"></div>



        </div>



        {{-- Categories Table --}}



        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">



            <div style="font-size:12px; font-weight:700; color:#334155;">



                Existing Categories <span id="daDstCatCountBadge" class="da-badge" style="background:#f1f5f9; color:#475569; font-size:11px; font-weight:700; margin-left:4px;">0</span>



            </div>



            <button type="button" onclick="loadDstCategories()" style="background:transparent; border:none; color:#0284c7; font-size:11px; font-weight:700; cursor:pointer;" title="Refresh Categories">↻ Refresh</button>



        </div>



        <div style="flex:1; max-height:280px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:8px;">



            <table style="width:100%; border-collapse:collapse; font-size:12px;">



                <thead>



                    <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; position:sticky; top:0; z-index:1;">



                        <th style="padding:8px 12px; text-align:center; font-weight:700; color:#64748b; width:45px;">#</th>



                        <th style="padding:8px 12px; text-align:left; font-weight:700; color:#475569;">Category Name</th>



                        <th style="padding:8px 12px; text-align:right; font-weight:700; color:#475569; width:130px;">Actions</th>



                    </tr>



                </thead>



                <tbody id="daDstCatTableBody">



                    <tr><td colspan="3" style="text-align:center; padding:20px; color:#94a3b8;">Loading categories...</td></tr>



                </tbody>



            </table>



        </div>



        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:16px; padding-top:10px; border-top:1px solid #f1f5f9;">



            <button type="button" class="btn btn-secondary btn-sm" onclick="closeAddCategoryModal()" style="font-size:12px; border-radius:7px; font-weight:600; padding:6px 16px;">Close</button>



        </div>



    </div>



</div>



{{-- ── Day Sales Tracker Category Pivot Report Modal ── --}}



<div class="da-modal-overlay" id="daDaySalesPivotReportModal" style="display:none; z-index:100002; align-items:center; justify-content:center; background:rgba(15,23,42,0.6);" onclick="if(event.target === this) closeDaySalesPivotReportModal()">



    <div style="background:#ffffff; border-radius:14px; width:800px; max-width:95%; padding:22px 24px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25); animation:daModalPop 0.18s ease-out; max-height:90vh; display:flex; flex-direction:column;">



        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid #e2e8f0;">



            <div style="display:flex; align-items:center; gap:10px;">



                <span style="display:inline-flex; width:34px; height:34px; border-radius:8px; background:#fdf4ff; color:#a21caf; align-items:center; justify-content:center; font-weight:bold; font-size:18px;">📊</span>



                <div>



                    <h5 style="margin:0; font-size:16px; font-weight:800; color:#1e293b;">Category Wise Day Sales Report</h5>



                    <div id="daDstReportSubtitle" style="font-size:11px; color:#64748b; margin-top:2px;">Converted products category pivot count &amp; collection summary</div>



                </div>



            </div>



            <div style="display:flex; align-items:center; gap:10px;">



                <div style="display:flex; align-items:center; gap:6px;">



                    <label style="font-size:12px; font-weight:700; color:#64748b; margin:0;">Month:</label>



                    <select id="daDstReportMonthPicker" class="form-control" style="font-size:12px; height:34px; padding:4px 8px; border-radius:8px; border:1px solid #cbd5e1; width:150px;" onchange="loadDaySalesPivotReportData(this.value, null, null)">



                    </select>



                </div>



                <button type="button" class="da-modal-close" onclick="closeDaySalesPivotReportModal()" title="Close">



                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>



                    <span>Close</span>



                </button>



            </div>



        </div>



        <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:12px; margin-bottom:16px;">



            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px; text-align:center;">



                <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Categories</div>



                <div style="font-size:18px; font-weight:800; color:#0f172a;" id="daDstReportCatCount">0</div>



            </div>



            <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:12px; text-align:center;">



                <div style="font-size:11px; font-weight:700; color:#15803d; text-transform:uppercase;">Converted Products</div>



                <div style="font-size:18px; font-weight:800; color:#166534;" id="daDstReportSalesCount">0</div>



            </div>



            <div style="background:#fef3c7; border:1px solid #fde68a; border-radius:10px; padding:12px; text-align:center;">



                <div style="font-size:11px; font-weight:700; color:#b45309; text-transform:uppercase;">Total Collection</div>



                <div style="font-size:18px; font-weight:800; color:#92400e;" id="daDstReportCollectionVal">₹0.00</div>



            </div>



            <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:12px; text-align:center;">



                <div style="font-size:11px; font-weight:700; color:#1d4ed8; text-transform:uppercase;">Total Deal Value</div>



                <div style="font-size:18px; font-weight:800; color:#1e40af;" id="daDstReportDealVal">₹0.00</div>



            </div>



        </div>



        <div style="flex:1; overflow-y:auto; border:1px solid #e2e8f0; border-radius:10px;">



            <table class="da-modal-table" style="width:100%; border-collapse:collapse;">



                <thead>



                    <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; position:sticky; top:0; z-index:1;">



                        <th style="padding:10px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:center; width:45px;">#</th>



                        <th style="padding:10px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Category Name</th>



                        <th style="padding:10px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:center; width:120px;">Count</th>



                        <th style="padding:10px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right; width:180px;">Collection Value</th>



                        <th style="padding:10px 14px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right; width:180px;">Total Deal Value</th>



                    </tr>



                </thead>



                <tbody id="daDstReportTableBody">



                    <tr><td colspan="5" style="text-align:center; padding:32px; color:#94a3b8;">Loading report...</td></tr>



                </tbody>



                <tfoot id="daDstReportTableFoot" style="background:#f8fafc; font-weight:800; border-top:2px solid #e2e8f0;">



                </tfoot>



            </table>



        </div>



        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:10px; border-top:1px solid #f1f5f9;">



            <button type="button" class="btn btn-secondary btn-sm" onclick="closeDaySalesPivotReportModal()" style="font-size:12px; border-radius:7px; font-weight:600; padding:6px 16px;">Close</button>



        </div>



    </div>



</div>



{{-- ── Day Sales Category Converted Details Submodal (Stacked on Pivot Report) ── --}}



<div class="da-modal-overlay" id="daDaySalesCategoryDetailsModal" style="display:none; z-index:100005; align-items:center; justify-content:center; background:rgba(15,23,42,0.65);" onclick="if(event.target === this) closeDaySalesCategoryDetailsModal()">



    <div style="background:#ffffff; border-radius:14px; width:1000px; max-width:96%; padding:22px 24px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.3); animation:daModalPop 0.18s ease-out; max-height:90vh; display:flex; flex-direction:column;">



        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid #e2e8f0;">



            <div style="display:flex; align-items:center; gap:10px;">



                <span style="display:inline-flex; width:34px; height:34px; border-radius:8px; background:#eff6ff; color:#2563eb; align-items:center; justify-content:center; font-weight:bold; font-size:18px;">📋</span>



                <div>



                    <div style="display:flex; align-items:center; gap:8px;">



                        <h5 style="margin:0; font-size:16px; font-weight:800; color:#1e293b;" id="daCategoryDetailsTitle">Category Prospects</h5>



                        <span class="da-badge" id="daCategoryDetailsMonthBadge" style="font-size:11px; font-weight:700; background:#f0fdf4; color:#15803d; border-color:#bbf7d0;">September 2026</span>



                    </div>



                    <div style="font-size:11px; color:#64748b; margin-top:2px;" id="daCategoryDetailsSub">Detailed list of converted product prospects</div>



                </div>



            </div>



            <div style="display:flex; align-items:center; gap:10px;">



                <button type="button" class="da-modal-close" onclick="closeDaySalesCategoryDetailsModal()" title="Back to Category Report">



                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>



                    <span>Close</span>



                </button>



            </div>



        </div>



        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px; flex-wrap:wrap;">



            <div style="display:flex; align-items:center; gap:12px;">



                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:6px 12px; font-size:12px; font-weight:700; color:#334155;">



                    Sales Count: <span id="daCategoryDetailsCount" style="color:#0284c7; font-weight:800;">0</span>



                </div>



                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:6px 12px; font-size:12px; font-weight:700; color:#15803d;">



                    Collection Value: <span id="daCategoryDetailsCollection" style="color:#166534; font-weight:800;">₹0.00</span>



                </div>



                <div style="background:#fef3c7; border:1px solid #fde68a; border-radius:8px; padding:6px 12px; font-size:12px; font-weight:700; color:#b45309;">



                    Total Deal Value: <span id="daCategoryDetailsValue" style="color:#92400e; font-weight:800;">₹0.00</span>



                </div>



            </div>



            <div style="position:relative; min-width:240px;">



                <input type="text" id="daCategoryDetailsSearch" placeholder="Search account, product, exec..." oninput="filterCategoryDetailsTable(this.value)" class="form-control" style="font-size:12px; height:34px; padding:4px 10px; border-radius:8px; border:1px solid #cbd5e1;" />



            </div>



        </div>



        <div style="flex:1; overflow-y:auto; border:1px solid #e2e8f0; border-radius:10px;">



            <table class="da-modal-table" style="width:100%; border-collapse:collapse; font-size:12px;">



                <thead>



                    <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; position:sticky; top:0; z-index:1;">



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:center; width:40px;">#</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; width:90px;">Date</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Account Name</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Product</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Branch</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Team Leader</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Executive</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; width:90px;">Sale Type</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right; width:120px;">Collection (₹)</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right; width:120px;">Total Price (₹)</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:center; width:80px;">Action</th>



                    </tr>



                </thead>



                <tbody id="daCategoryDetailsTableBody">



                    <tr><td colspan="11" style="text-align:center; padding:32px; color:#94a3b8;">No records found.</td></tr>



                </tbody>



                <tfoot id="daCategoryDetailsTableFoot" style="background:#f8fafc; font-weight:800; border-top:2px solid #e2e8f0;">



                </tfoot>



            </table>



        </div>



        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:10px; border-top:1px solid #f1f5f9;">



            <button type="button" class="btn btn-secondary btn-sm" onclick="closeDaySalesCategoryDetailsModal()" style="font-size:12px; border-radius:7px; font-weight:600; padding:6px 16px;">Back to Report</button>



        </div>



    </div>



</div>



{{-- ── Trend Analysis Modal (Quarterly & YoY Branch Collection) ── --}}



<div class="da-modal-overlay" id="daTrendAnalysisModal" style="display:none; z-index:100002; align-items:center; justify-content:center; background:rgba(15,23,42,0.6);" onclick="if(event.target === this) closeTrendAnalysisModal()">



    <div style="background:#ffffff; border-radius:14px; width:980px; max-width:96%; padding:22px 24px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25); animation:daModalPop 0.18s ease-out; max-height:90vh; display:flex; flex-direction:column;">



        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid #e2e8f0;">



            <div style="display:flex; align-items:center; gap:10px;">



                <span style="display:inline-flex; width:34px; height:34px; border-radius:8px; background:#f3e8ff; color:#7e22ce; align-items:center; justify-content:center; font-weight:bold; font-size:18px;">📈</span>



                <div>



                    <h5 style="margin:0; font-size:16px; font-weight:800; color:#1e293b;">Branch Wise Trend Analysis</h5>



                    <div style="font-size:11px; color:#64748b; margin-top:2px;">Quarterly payment collection breakdown by branch &amp; Year-on-Year trend</div>



                </div>



            </div>



            <div style="display:flex; align-items:center; gap:10px;">



                <div style="display:flex; align-items:center; gap:6px;">



                    <label style="font-size:12px; font-weight:700; color:#64748b; margin:0;">Year:</label>



                    <select id="daTrendYearPicker" class="form-control" style="font-size:12px; height:34px; padding:4px 8px; border-radius:8px; border:1px solid #cbd5e1; width:110px;" onchange="loadTrendAnalysisData()">



                    </select>



                </div>



                <div style="display:flex; align-items:center; gap:6px;">



                    <label style="font-size:12px; font-weight:700; color:#64748b; margin:0;">Mode:</label>



                    <select id="daTrendModePicker" class="form-control" style="font-size:12px; height:34px; padding:4px 8px; border-radius:8px; border:1px solid #cbd5e1; width:170px;" onchange="loadTrendAnalysisData()">



                        <option value="financial" selected>Financial Year (Apr-Mar)</option>



                        <option value="calendar">Calendar Year (Jan-Dec)</option>



                    </select>



                </div>



                <button type="button" class="da-modal-close" onclick="closeTrendAnalysisModal()" title="Close">



                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>



                    <span>Close</span>



                </button>



            </div>



        </div>



        <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:12px; margin-bottom:16px;">



            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px; text-align:center;">



                <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Total Collection</div>



                <div style="font-size:17px; font-weight:800; color:#0f172a;" id="daTrendTotalVal">₹0.00</div>



            </div>



            <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:12px; text-align:center;">



                <div style="font-size:11px; font-weight:700; color:#15803d; text-transform:uppercase;">YoY Growth</div>



                <div style="font-size:17px; font-weight:800; color:#166534;" id="daTrendYoyVal">0%</div>



            </div>



            <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:10px; padding:12px; text-align:center;">



                <div style="font-size:11px; font-weight:700; color:#0369a1; text-transform:uppercase;">Best Quarter</div>



                <div style="font-size:17px; font-weight:800; color:#075985;" id="daTrendBestQ">Q1</div>



            </div>



            <div style="background:#fdf4ff; border:1px solid #f5d0fe; border-radius:10px; padding:12px; text-align:center;">



                <div style="font-size:11px; font-weight:700; color:#a21caf; text-transform:uppercase;">Top Branch</div>



                <div style="font-size:15px; font-weight:800; color:#86198f; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" id="daTrendTopBranch">—</div>



            </div>



        </div>



        <div style="flex:1; overflow-y:auto; border:1px solid #e2e8f0; border-radius:10px;">



            <table class="da-modal-table" style="width:100%; border-collapse:collapse; font-size:12px;">



                <thead>



                    <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; position:sticky; top:0; z-index:1;">



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:center; width:40px;">#</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Branch Name</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right;" id="daThQ1">Q1</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right;" id="daThQ2">Q2</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right;" id="daThQ3">Q3</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right;" id="daThQ4">Q4</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right; background:#f1f5f9;">Total Collection</th>



                        <th style="padding:10px 12px; font-size:11px; font-weight:700; color:#475569; text-transform:uppercase; text-align:right;">YoY Growth</th>



                    </tr>



                </thead>



                <tbody id="daTrendTableBody">



                    <tr><td colspan="8" style="text-align:center; padding:32px; color:#94a3b8;">Loading trend analysis...</td></tr>



                </tbody>



                <tfoot id="daTrendTableFoot" style="background:#f8fafc; font-weight:800; border-top:2px solid #e2e8f0;">



                </tfoot>



            </table>



        </div>



        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:10px; border-top:1px solid #f1f5f9;">



            <button type="button" class="btn btn-secondary btn-sm" onclick="closeTrendAnalysisModal()" style="font-size:12px; border-radius:7px; font-weight:600; padding:6px 16px;">Close</button>



        </div>



    </div>



</div>



{{-- ── Branch Hot Leads Detail Modal (Stacked on top of Key Metrics) ── --}}



<div class="da-submodal-overlay" id="daBranchHotLeadsModal" onclick="if(event.target === this) closeBranchHotLeadsModal()">



    <div class="da-submodal-container" role="dialog" aria-modal="true" aria-labelledby="daBranchModalTitle">



        <div class="da-submodal-head">



            <div class="da-submodal-title-wrap">



                <div class="da-submodal-icon">



                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">



                        <path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>



                    </svg>



                </div>



                <div>



                    <div style="display:flex; align-items:center; gap:8px;">



                        <span class="da-submodal-title" id="daBranchModalTitle">Branch Hot Prospects</span>



                        <span class="da-badge" id="daBranchModalTypeBadge" style="display:none; font-size:11px; font-weight:700;"></span>



                        <span class="da-badge" id="daBranchModalPeriodBadge" style="font-size:11px; font-weight:700; background:#fee2e2; color:#b91c1c; border-color:#fecaca;">Current Month</span>



                    </div>



                    <div class="da-submodal-sub" id="daBranchModalSummary">Hot prospect leads for current month closure</div>



                </div>



            </div>



            <div style="display:flex; align-items:center; gap:10px;">



                <button type="button" class="da-modal-close" onclick="closeBranchHotLeadsModal()" title="Back to Key Metrics (Esc)">



                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>



                    <span>Close</span>



                </button>



            </div>



        </div>



        {{-- ── Submodal Toolbar: 3 Pivot Tabs + Quick Search ── --}}



        <div class="da-submodal-toolbar">



            <div class="da-submodal-tabs">



                <button type="button" class="da-submodal-tab-btn active" id="daSubmodalTabFull" onclick="switchPivotTab('full')">



                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>



                    <span>Full Details</span>



                    <span class="da-branch-tab-badge" id="daSubmodalCountFull">0</span>



                </button>



                <button type="button" class="da-submodal-tab-btn" id="daSubmodalTabBranch" onclick="switchPivotTab('branch')">



                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>



                    <span>Branch Wise Pivot</span>



                    <span class="da-branch-tab-badge" id="daSubmodalCountBranch">0</span>



                </button>



                <button type="button" class="da-submodal-tab-btn" id="daSubmodalTabProduct" onclick="switchPivotTab('product')">



                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>



                    <span>Product Wise Pivot</span>



                    <span class="da-branch-tab-badge" id="daSubmodalCountProduct">0</span>



                </button>



                <button type="button" class="da-submodal-tab-btn" id="daSubmodalTabExecutive" onclick="switchPivotTab('executive')">



                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>



                    <span>Executive Wise Pivot</span>



                    <span class="da-branch-tab-badge" id="daSubmodalCountExecutive">0</span>



                </button>



            </div>



            <div>



                <input type="text" id="daSubmodalSearch" class="da-submodal-search" placeholder="Filter current view..." oninput="onSubmodalSearchChange(this.value)">



            </div>



        </div>



        <div class="da-submodal-body">



            {{-- 1. Full Details View --}}



            <div class="da-submodal-table-wrap" id="daSubmodalWrapFull">



                <table class="da-submodal-table">



                    <thead>



                        <tr>



                            <th style="width: 40px; text-align: center;">#</th>



                            <th>Company Name</th>



                            <th>Customer Name</th>



                            <th>Product Name</th>



                            <th style="text-align: center;">Status</th>



                            <th style="text-align: right;">Deal Value</th>



                            <th style="text-align: right;">Expected Amount</th>



                            <th style="text-align: center;">Closure Date</th>



                            <th>Sales Person</th>



                            <th>CST Person</th>



                        </tr>



                    </thead>



                    <tbody id="daBranchHotLeadsBody">



                        <tr>



                            <td colspan="10" style="text-align: center; padding: 36px; color: #94a3b8;">



                                Loading branch prospects...



                            </td>



                        </tr>



                    </tbody>



                    <tfoot id="daBranchHotLeadsFoot">



                    </tfoot>



                </table>



            </div>



            {{-- 2. Branch Wise Pivot View --}}



            <div class="da-submodal-table-wrap" id="daSubmodalWrapBranch" style="display:none;">



                <table class="da-submodal-table">



                    <thead>



                        <tr>



                            <th style="width: 40px; text-align: center;">#</th>



                            <th>Branch Name</th>



                            <th style="text-align: center;">Prospects Count</th>



                            <th style="text-align: right;">Total Deal Value</th>



                            <th style="text-align: right;">Expected Collection Value</th>



                            <th style="text-align: right;">Avg Deal Value</th>



                            <th style="text-align: center;">Filter</th>



                        </tr>



                    </thead>



                    <tbody id="daBranchPivotBody">



                        <tr>



                            <td colspan="7" style="text-align: center; padding: 36px; color: #94a3b8;">



                                No branch data found.



                            </td>



                        </tr>



                    </tbody>



                    <tfoot id="daBranchPivotFoot">



                    </tfoot>



                </table>



            </div>



            {{-- 2. Product Wise Pivot View --}}



            <div class="da-submodal-table-wrap" id="daSubmodalWrapProduct" style="display:none;">



                <table class="da-submodal-table">



                    <thead>



                        <tr>



                            <th style="width: 40px; text-align: center;">#</th>



                            <th>Product / Service Name</th>



                            <th style="text-align: center;">Prospects Count</th>



                            <th style="text-align: right;">Total Deal Value</th>



                            <th style="text-align: right;">Expected Collection Value</th>



                            <th style="text-align: right;">Avg Deal Value</th>



                            <th style="text-align: center;">Filter</th>



                        </tr>



                    </thead>



                    <tbody id="daBranchProductPivotBody">



                        <tr><td colspan="7" style="text-align: center; padding: 36px; color: #94a3b8;">No product data available</td></tr>



                    </tbody>



                    <tfoot id="daBranchProductPivotFoot">



                    </tfoot>



                </table>



            </div>



            {{-- 3. Executive Wise Pivot View --}}



            <div class="da-submodal-table-wrap" id="daSubmodalWrapExecutive" style="display:none;">



                <table class="da-submodal-table">



                    <thead>



                        <tr>



                            <th style="width: 40px; text-align: center;">#</th>



                            <th>Sales Executive Name</th>



                            <th style="text-align: center;">Prospects Count</th>



                            <th style="text-align: right;">Total Deal Value</th>



                            <th style="text-align: right;">Expected Collection Value</th>



                            <th style="text-align: right;">Avg Deal Value</th>



                            <th style="text-align: center;">Filter</th>



                        </tr>



                    </thead>



                    <tbody id="daBranchExecutivePivotBody">



                        <tr><td colspan="7" style="text-align: center; padding: 36px; color: #94a3b8;">No executive data available</td></tr>



                    </tbody>



                    <tfoot id="daBranchExecutivePivotFoot">



                    </tfoot>



                </table>



            </div>



        </div>



    </div>



</div>



{{-- ── Edit Prospect Date Modal ── --}}

<div class="da-submodal-overlay" id="daEditProspectDateModal" style="display:none; z-index:999999;" onclick="if(event.target === this) closeEditProspectDateModal()">

    <div class="da-date-modal-container">

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom: 1px solid #f1f5f9; padding-bottom:12px;">

            <div style="display:flex; align-items:center; gap:8px;">

                <span style="font-size:18px;">âœï¸</span>

                <h3 style="margin:0; font-size:16px; font-weight:800; color:#0f172a;">Update Closure / Delivery Date</h3>

            </div>

            <button type="button" onclick="closeEditProspectDateModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:#64748b; line-height:1;">&times;</button>

        </div>

        

        <div id="daEditDateCompanyName" style="font-size:13px; font-weight:700; color:#2563eb; margin-bottom:16px; background:#eff6ff; padding:8px 12px; border-radius:8px; border:1px solid #bfdbfe;"></div>

        

        <form id="daEditProspectDateForm" onsubmit="submitProspectDateUpdate(event)">

            <input type="hidden" id="daEditLeadId" value="">

            <input type="hidden" id="daEditPiId" value="">

            <input type="hidden" id="daEditLeadProductId" value="">

            

            <div style="margin-bottom: 16px;">

                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">New Date <span style="color:#ef4444;">*</span></label>

                <input type="date" id="daEditNewDate" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; color:#1e293b; outline:none; box-sizing:border-box;" required>

            </div>

            <div style="margin-bottom: 16px;">

                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Expected Amount (₹)</label>

                <input type="number" step="0.01" min="0" id="daEditExpectedAmount" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; color:#1e293b; outline:none; box-sizing:border-box;" placeholder="e.g. 50000">

            </div>



            <div style="margin-bottom: 16px;">

                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Reason for Change <span style="color:#ef4444;">*</span></label>

                <select id="daEditReason" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; color:#1e293b; outline:none; box-sizing:border-box; background:#fff;" onchange="toggleDateChangeRemarksVisibility()" required>

                    <option value="">-- Select Reason --</option>

                    <option value="Client Not Available">Client Not Available</option>

                    <option value="Fund Issue">Fund Issue</option>

                    <option value="Requirements Pending">Requirements Pending</option>

                    <option value="Client Delay">Client Delay</option>

                    <option value="Scope Revision">Scope Revision</option>

                    <option value="Others">Others</option>

                </select>

            </div>



            <div style="margin-bottom: 20px;" id="daEditRemarksContainer">

                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Remarks <span id="daRemarksRequiredAsterisk" style="color:#ef4444; display:none;">*</span></label>

                <textarea id="daEditRemarks" rows="3" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; color:#1e293b; outline:none; box-sizing:border-box; resize:vertical;" placeholder="Enter remarks..."></textarea>

            </div>



            <div id="daEditDateErrorMessage" style="display:none; font-size:12px; font-weight:600; color:#dc2626; margin-bottom:12px; background:#fef2f2; padding:8px 12px; border-radius:6px; border:1px solid #fecaca;"></div>



            <div style="display:flex; justify-content:flex-end; gap:10px;">

                <button type="button" onclick="closeEditProspectDateModal()" style="padding:10px 18px; border-radius:8px; border:1px solid #cbd5e1; background:#f8fafc; font-weight:700; font-size:13px; color:#475569; cursor:pointer;">Cancel</button>

                <button type="submit" id="daEditSaveBtn" style="padding:10px 22px; border-radius:8px; border:none; background:linear-gradient(135deg, #ea580c 0%, #f97316 100%); color:#ffffff; font-weight:700; font-size:13px; cursor:pointer; box-shadow:0 4px 12px rgba(234, 88, 12, 0.25);">Update Date</button>

            </div>

        </form>

    </div>

</div>



{{-- ── Assign Lead Executive Modal (Sales / CST) ── --}}

<div class="da-submodal-overlay" id="daAssignLeadExecutiveModal" style="display:none; z-index:999999;" onclick="if(event.target === this) closeAssignExecutiveModal()">

    <div class="da-date-modal-container" style="max-width:450px;">

        <div style="display:flex; justify-space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:12px;">

            <div style="display:flex; align-items:center; gap:8px;">

                <span style="font-size:18px;">✏️</span>

                <h3 id="daAssignModalTitle" style="margin:0; font-size:16px; font-weight:800; color:#0f172a;">Assign Executive</h3>

            </div>

            <button type="button" onclick="closeAssignExecutiveModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:#64748b; line-height:1;">&times;</button>

        </div>



        <div id="daAssignCompanyName" style="font-size:13px; font-weight:700; color:#2563eb; margin-bottom:16px; background:#eff6ff; padding:8px 12px; border-radius:8px; border:1px solid #bfdbfe;"></div>



        <form id="daAssignExecutiveForm" onsubmit="submitLeadAssigneeUpdate(event)">

            <input type="hidden" id="daAssignLeadId" value="">

            <input type="hidden" id="daAssignType" value="">



            <div style="margin-bottom:16px;">

                <label id="daAssignSelectLabel" style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Select Executive <span style="color:#ef4444;">*</span></label>

                <select id="daAssignUserSelect" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; color:#1e293b; outline:none; box-sizing:border-box; background:#fff;" required>

                    <option value="">-- Loading users... --</option>

                </select>

            </div>



            <div id="daAssignErrorMessage" style="display:none; font-size:12px; font-weight:600; color:#dc2626; margin-bottom:12px; background:#fef2f2; padding:8px 12px; border-radius:6px; border:1px solid #fecaca;"></div>



            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">

                <button type="button" onclick="closeAssignExecutiveModal()" style="padding:10px 18px; border-radius:8px; border:1px solid #cbd5e1; background:#f8fafc; font-weight:700; font-size:13px; color:#475569; cursor:pointer;">Cancel</button>

                <button type="submit" id="daAssignSubmitBtn" style="padding:10px 22px; border-radius:8px; border:none; background:linear-gradient(135deg, #ea580c 0%, #f97316 100%); color:#ffffff; font-weight:700; font-size:13px; cursor:pointer; box-shadow:0 4px 12px rgba(234, 88, 12, 0.25);">Save Allocation</button>

            </div>

        </form>

    </div>

</div>



@endsection



@push('scripts')



<script>



    document.addEventListener("DOMContentLoaded", function () {



(function () {



'use strict';



/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•



   CONFIG



â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */



var API_URL   = '{{ $apiBase ?? url("/api") }}/dashboard-data';



var API_TOKEN = '{{ $apiToken ?? "" }}';   // Server-issued Sanctum token (2h expiry)



var LEAD_BASE = '{{ $leadBase ?? url("/leads") }}';



var LEAD_PRODUCTS_BASE = '{{ route("leads.products.index") }}';



var COMPANY_ID = '{{ $companyId ?? "" }}';  // Company isolation — ensures navigation pages only show this company's data



// Avatar colors



var AV_COLORS = ['#fe5f04','#7c3aed','#2563eb','#16a34a','#be123c','#0284c7','#b45309','#0f766e'];



var avColor   = function(id) { return AV_COLORS[id % AV_COLORS.length]; };



// Role-based configuration — passed from server



var USER_ROLE_TYPE        = '{{ $userRoleType ?? "company_admin" }}'; // company_admin | cbo | branch_manager | tl | nst



var CAN_VIEW_ACTIVE_BRANCHES = {{ ($canViewActiveBranches ?? true) ? 'true' : 'false' }};



var USER_BRANCH_ID        = '{{ $userBranchId ?? "" }}';



var USER_BRANCH_TYPE      = '{{ $userBranchType ?? "" }}'; // COCO | NON_COCO | etc.



// State



var state = { quick:'month', branch:'', user:'', stage:'', source:'', dateFrom:'', dateTo:'' };



var data  = null;



function calcPresetDates(val) {



    var today = new Date();



    var fmt = function(d) {



        var y = d.getFullYear();



        var m = String(d.getMonth() + 1).padStart(2, '0');



        var day = String(d.getDate()).padStart(2, '0');



        return y + '-' + m + '-' + day;



    };



    if (val === 'today') {



        var d = fmt(today);



        return { from: d, to: d };



    }



    if (val === 'week') {



        var mon = new Date(today);



        var dayOfWeek = today.getDay();



        var diff = dayOfWeek === 0 ? -6 : 1 - dayOfWeek;



        mon.setDate(today.getDate() + diff);



        var sun = new Date(mon);



        sun.setDate(mon.getDate() + 6);



        return { from: fmt(mon), to: fmt(sun) };



    }



    if (val === 'month') {



        var first = new Date(today.getFullYear(), today.getMonth(), 1);



        var last = new Date(today.getFullYear(), today.getMonth() + 1, 0);



        return { from: fmt(first), to: fmt(last) };



    }



    if (val === 'quarter') {



        var qStartMonth = Math.floor(today.getMonth() / 3) * 3;



        var firstQ = new Date(today.getFullYear(), qStartMonth, 1);



        var lastQ = new Date(today.getFullYear(), qStartMonth + 3, 0);



        return { from: fmt(firstQ), to: fmt(lastQ) };



    }



    if (val === 'year') {



        return { from: today.getFullYear() + '-01-01', to: today.getFullYear() + '-12-31' };



    }



    return { from: '', to: '' };



}



/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•



   FILTER HELPERS



â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */



window.onQuickDateSelect = function(val) {



    var customWrap = document.getElementById('daCustomDateWrap');



    if (val === 'custom') {



        if (customWrap) customWrap.style.display = 'inline-flex';



    } else {



        if (customWrap) customWrap.style.display = 'none';



        if (val === 'all') {



            document.getElementById('fDateFrom').value = '';



            document.getElementById('fDateTo').value   = '';



        } else {



            var dates = calcPresetDates(val);



            document.getElementById('fDateFrom').value = dates.from;



            document.getElementById('fDateTo').value   = dates.to;



        }



    }



};



window.onFilterChange = function() {



    updateFilterStyles();



};



window.applyFilters = function() {



    var qSel = document.getElementById('fQuickDate');



    state.quick = qSel ? qSel.value : 'month';



    state.branch = document.getElementById('fBranch').value;



    state.user   = document.getElementById('fUser').value;



    state.stage  = document.getElementById('fStage').value;



    state.source = document.getElementById('fSource').value;



    if (state.quick === 'custom') {



        state.dateFrom = document.getElementById('fDateFrom').value;



        state.dateTo   = document.getElementById('fDateTo').value;



    } else if (state.quick === 'all') {



        state.dateFrom = '';



        state.dateTo   = '';



    } else {



        var dates = calcPresetDates(state.quick);



        state.dateFrom = dates.from;



        state.dateTo   = dates.to;



    }



    updateFilterStyles();



    renderChips();



    dashboardLoad();



};



window.resetFilters = function() {



    var bSel = document.getElementById('fBranch');



    var defaultBranch = (bSel && bSel.options.length === 1) ? bSel.value : '';



    state = { quick:'month', branch: defaultBranch, user:'', stage:'', source:'', dateFrom:'', dateTo:'' };



    ['fBranch','fUser','fStage','fSource'].forEach(function(id) {



        var el = document.getElementById(id);



        if (el) el.value = (id === 'fBranch' ? defaultBranch : '');



    });



    var qSel = document.getElementById('fQuickDate');



    if (qSel) qSel.value = 'month';



    var dates = calcPresetDates('month');



    document.getElementById('fDateFrom').value = dates.from;



    document.getElementById('fDateTo').value   = dates.to;



    var customWrap = document.getElementById('daCustomDateWrap');



    if (customWrap) customWrap.style.display = 'none';



    updateFilterStyles();



    renderChips();



    dashboardLoad();



};



// Auto-switch to custom when date input is manually picked



document.addEventListener('DOMContentLoaded', function() {



    var bSel = document.getElementById('fBranch');



    if (bSel && bSel.value) {



        state.branch = bSel.value;



    }



    var dFrom = document.getElementById('fDateFrom');



    var dTo = document.getElementById('fDateTo');



    if (dFrom) dFrom.addEventListener('change', function() {



        document.getElementById('fQuickDate').value = 'custom';



        var customWrap = document.getElementById('daCustomDateWrap');



        if (customWrap) customWrap.style.display = 'inline-flex';



    });



    if (dTo) dTo.addEventListener('change', function() {



        document.getElementById('fQuickDate').value = 'custom';



        var customWrap = document.getElementById('daCustomDateWrap');



        if (customWrap) customWrap.style.display = 'inline-flex';



    });



    // Initial dates on page load



    var initDates = calcPresetDates('month');



    if (dFrom && !dFrom.value) dFrom.value = initDates.from;



    if (dTo && !dTo.value) dTo.value = initDates.to;



});



function updateFilterStyles() {



    ['fBranch','fUser','fStage','fSource'].forEach(function(id) {



        var el = document.getElementById(id);



        el.classList.toggle('active', !!el.value);



    });



}



function buildParams() {



    var p = {};



    if (state.quick)    p.quick_date = state.quick;



    if (state.branch)   p.branch_id  = state.branch;



    if (state.user)     p.user_id    = state.user;



    if (state.stage)    p.stage      = state.stage;



    if (state.source)   p.source     = state.source;



    if (state.month)    p.month      = state.month;



    if (state.quick === 'custom') {



        if (state.dateFrom) p.date_from  = state.dateFrom;



        if (state.dateTo)   p.date_to    = state.dateTo;



    }



    return p;



}



window.onKeyMetricsMonthChange = function(val) {
    if (!val) return;
    state.month = val;

    var picker = document.getElementById('daKeyMetricsMonthPicker');
    if (picker) picker.value = val;

    // Instantly format month (e.g. "2026-10" -> "October 2026") and update period badge
    var badgeEl = document.getElementById('daModalPeriodBadge');
    if (badgeEl) {
        var parts = val.split('-');
        if (parts.length === 2) {
            var dateObj = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, 1);
            badgeEl.textContent = dateObj.toLocaleString('en-US', { month: 'long', year: 'numeric' });
        }
    }

    var preloader = document.getElementById('daModalPreloader');
    if (preloader) preloader.style.display = 'flex';

    dashboardLoad();
};



function countFilters() {



    return Object.keys(buildParams()).length;



}



  function setLoading(on) {



    const el = document.getElementById('daLoading');



    if (!el) {



        console.error('daLoading element not found');



        return;



    }



    if (on) {



        el.classList.remove('hidden');



    } else {



        el.classList.add('hidden');



    }



}



function renderChips() {



    var chips = document.getElementById('daChips');



    var labels = {



        quick_date: { label:'Period',  sel:'fQuickDate' },



        branch_id:  { label:'Branch',  sel:'fBranch' },



        user_id:    { label:'User',    sel:'fUser' },



        stage:      { label:'Stage',   sel:'fStage' },



        source:     { label:'Source',  sel:'fSource' },



        date_from:  { label:'From',    sel:'fDateFrom' },



        date_to:    { label:'To',      sel:'fDateTo' },



    };



    var params = buildParams();



    var html = '';



    Object.keys(params).forEach(function(k) {



        var cfg = labels[k]; if (!cfg) return;



        var display = params[k];



        if (cfg.sel) {



            var el = document.getElementById(cfg.sel);



            if (el && el.tagName === 'SELECT') display = el.options[el.selectedIndex]?.text || display;



        }



        html += '<span class="da-chip">' + cfg.label + ': <strong>' + display + '</strong> <span class="da-chip-rm" onclick="removeFilter(\'' + k + '\')">✕</span></span>';



    });



    chips.innerHTML = html;



    chips.classList.toggle('show', !!html);



    document.getElementById('daResetBtn').style.display = html ? 'flex' : 'none';



    var cnt = countFilters();



    var badge = document.getElementById('daFilterBadge');



    badge.textContent = cnt + ' filter' + (cnt !== 1 ? 's' : '') + ' active';



    badge.style.display = cnt > 0 ? '' : 'none';



}



window.removeFilter = function(key) {



    var map = { quick_date:'quick', branch_id:'branch', user_id:'user', stage:'stage', source:'source', date_from:'dateFrom', date_to:'dateTo' };



    var k   = map[key];



    if (k) state[k] = '';



    var selMap = { branch:'fBranch', user:'fUser', stage:'fStage', source:'fSource' };



    if (selMap[k]) document.getElementById(selMap[k]).value = '';



    if (k === 'dateFrom') document.getElementById('fDateFrom').value = '';



    if (k === 'dateTo')   document.getElementById('fDateTo').value   = '';



    if (k === 'quick') {



        var qSel = document.getElementById('fQuickDate');



        if (qSel) qSel.value = 'all';



        state.quick = 'all';



        var customWrap = document.getElementById('daCustomDateWrap');



        if (customWrap) customWrap.style.display = 'none';



    }



    updateFilterStyles();



    renderChips();



    dashboardLoad();



};



/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•



   API FETCH



â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */



window.dashboardLoad = function() {



console.log('🔥 dashboardLoad called');



    setLoading(true);



    hideError();



    var btn = document.getElementById('daRefreshBtn');



    btn.classList.add('spinning');



    var params = buildParams();



    var qs = Object.keys(params).map(function(k) {



        return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);



    }).join('&');



    var url = API_URL + (qs ? '?' + qs : '');



    var headers = {



        'Accept':           'application/json',



        'Content-Type':     'application/json',



        'X-Requested-With': 'XMLHttpRequest',



        'Authorization':    'Bearer ' + API_TOKEN



    };



    console.log("Fetch URL"+url);



    fetch(url, { headers: headers, credentials: 'same-origin' })



        .then(function(res) {



            console.log('STATUS:', res.status);



            if (res.status === 401) {



                window.location.href = "{{ route('login') }}";



                throw new Error('Unauthenticated. Redirecting to login page...');



            }



            if (res.status === 403) throw new Error('Access denied. Super Admin role required.');



            if (!res.ok) throw new Error('Server error (' + res.status + ')');



            return res.json();



        })



        .then(function(json) {



            if (!json.success) throw new Error(json.message || 'API returned an error');



            data = json.data;



            renderAll(data);



            setLoading(false);



            var preloader = document.getElementById('daModalPreloader');

            if (preloader) preloader.style.display = 'none';



            btn.classList.remove('spinning');



            document.getElementById('daLastUpdated').textContent = 'Updated ' + new Date().toLocaleTimeString();



            renderChips();



        })



        .catch(function(err) {



            setLoading(false);



            var preloader = document.getElementById('daModalPreloader');

            if (preloader) preloader.style.display = 'none';



            btn.classList.remove('spinning');



            showError(err.message);



            console.error('[Dashboard API]', err);



        });



};



function showError(msg) {



    var el = document.getElementById('daError');



    document.getElementById('daErrorText').textContent = msg;



    el.classList.add('show');



}



function hideError() {



    document.getElementById('daError').classList.remove('show');



}



/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•



   RENDER ALL SECTIONS



â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */



function renderAll(d) {



    window.lastDashboardData = d;



    renderKpis(d.kpis, d.filters_applied);



    renderForecasting(d);



    renderTargetStats(d.sales_target_stats);



    renderFinancials(d.financials);



    renderTotalActivities(d.kpis);



    renderFunnel(d.pipeline_funnel);



    renderSources(d.source_distribution, d.financials.payment_by_mode);



    renderTrend(d.month_trend);



    renderBranchPerf(d.branch_performance);



    renderTeamPerf(d.team_performance);



    renderFollowups(d.today_followups);



    renderReminders(d.reminders);



    renderRecentLeads(d.recent_leads);



    if (window.isForecastingActive) {



        var kpiSec = document.getElementById('daKpiSection');



        var forecastSec = document.getElementById('daForecastSection');



        if (kpiSec) kpiSec.style.display = 'none';



        if (forecastSec) forecastSec.style.display = 'block';



    }



}



/* ── Sales Target Stats ── */



function renderTargetStats(ts) {



    const cardEl = document.getElementById('daTargetCard');



    if (!cardEl) return;



    if (!ts || ts.target <= 0) {



        cardEl.style.display = 'none';



        return;



    }



    cardEl.style.display = 'block';



    const targetVal = ts.target;



    const achievedVal = ts.achieved;



    const pendingVal = ts.pending;



    const percentVal = ts.percent;



    const targetName = ts.name;



    // Update text content



    document.getElementById('daTargetTitle').textContent = ts.title || (ts.is_individual ? `${targetName}'s Target` : 'Overall Sales Target');



    document.getElementById('lblTargetVal').textContent = fmt(targetVal);



    document.getElementById('lblAchievedVal').textContent = fmt(achievedVal);



    document.getElementById('lblPendingVal').textContent = fmt(pendingVal);



    document.getElementById('lblPercentVal').textContent = `${percentVal}%`;



    document.getElementById('lblLinearProgressPct').textContent = `${percentVal}%`;



    // Update circular progress gauge



    const circle = document.getElementById('circleProgress');



    if (circle) {



        // Circumference of r=50 circle is 2 * PI * r = 314.16



        const circumference = 314.16;



        // Clamp percentage for progress visualization, but show real percentage in text



        const visualPercent = Math.min(100, Math.max(0, percentVal));



        const offset = circumference - (visualPercent / 100) * circumference;



        circle.style.strokeDashoffset = offset;



        // Change gradient / stroke color based on target levels



        if (percentVal >= 100) {



            circle.setAttribute('stroke', 'url(#tgtGradSuccess)');



        } else if (percentVal >= 50) {



            circle.setAttribute('stroke', 'url(#tgtGradNormal)');



        } else {



            circle.setAttribute('stroke', 'url(#tgtGradLow)');



        }



    }



    // Update linear progress bar width & background gradient/color



    const bar = document.getElementById('barProgress');



    if (bar) {



        bar.style.width = `${Math.min(100, percentVal)}%`;



        if (percentVal >= 100) {



            bar.style.background = 'linear-gradient(90deg, #10b981, #059669)';



            bar.style.boxShadow = '0 0 8px rgba(16, 185, 129, 0.4)';



        } else if (percentVal >= 50) {



            bar.style.background = 'linear-gradient(90deg, var(--da-orange), #16a34a)';



            bar.style.boxShadow = 'none';



        } else {



            bar.style.background = 'linear-gradient(90deg, var(--da-red), var(--da-orange))';



            bar.style.boxShadow = 'none';



        }



    }



    // Dynamic color coding and label for status text



    const statusLabel = document.getElementById('lblStatusText');



    if (statusLabel) {



        if (percentVal >= 100) {



            statusLabel.textContent = '🚀 Target Achieved!';



            statusLabel.style.color = '#065f46';



            statusLabel.style.background = '#d1fae5';



            statusLabel.style.border = '1px solid #10b981';



        } else if (percentVal >= 50) {



            statusLabel.textContent = '📈 On Track';



            statusLabel.style.color = '#9a3412';



            statusLabel.style.background = '#ffedd5';



            statusLabel.style.border = '1px solid #fed7aa';



        } else {



            statusLabel.textContent = 'âš ï¸ Target Pending';



            statusLabel.style.color = '#991b1b';



            statusLabel.style.background = '#fee2e2';



            statusLabel.style.border = '1px solid #fecaca';



        }



    }



}



/* ── Helpers ── */



function fmt(n) { return '₹' + parseFloat(n || 0).toLocaleString('en-IN', { minimumFractionDigits:2, maximumFractionDigits:2 }); }



function fmtL(n) { var v = parseFloat(n || 0); return v >= 100000 ? '₹' + (v/100000).toFixed(1) + 'L' : fmt(v); }



function pill(text, bg, color, border) { return '<span class="da-pill" style="background:' + bg + ';color:' + color + ';border-color:' + (border||bg) + '">' + text + '</span>'; }



function empty(icon, title) { return '<div class="da-empty"><div class="da-empty-ico">' + icon + '</div><div class="da-empty-title">' + title + '</div></div>'; }



/* ── KPIs ── */



function renderKpis(k, filters) {



    var period = filters.quick_date ? ({ all:'All Time', today:'Today', week:'This Week', month:'This Month', quarter:'This Quarter', year:'This Year' })[filters.quick_date] || '' : (filters.date_from ? filters.date_from + ' → ' + (filters.date_to || '…') : 'All Time');



    document.getElementById('daKpiPeriod').textContent = period;



    var gradients = {



        orange: 'linear-gradient(135deg, #fe5f04 0%, #ff8c42 100%)',



        indigo: 'linear-gradient(135deg, #4f46e5 0%, #6366f1 100%)',



        blue:   'linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%)',



        green:  'linear-gradient(135deg, #047857 0%, #10b981 100%)',



        red:    'linear-gradient(135deg, #b91c1c 0%, #ef4444 100%)',



        purple: 'linear-gradient(135deg, #6d28d9 0%, #8b5cf6 100%)',



        teal:   'linear-gradient(135deg, #0f766e 0%, #0d9488 100%)',



        amber:  'linear-gradient(135deg, #b45309 0%, #f59e0b 100%)',



        rose:   'linear-gradient(135deg, #be123c 0%, #f43f5e 100%)'



    };



    var totalProductsCount = k.total_products_count !== undefined



        ? k.total_products_count



        : (data && data.financials && data.financials.product_status_dist



            ? data.financials.product_status_dist.reduce(function(acc, x){ return acc + (x.count || 0); }, 0)



            : (k.converted_products_count || 0));



    var totalProductsVal = k.total_product_value !== undefined



        ? k.total_product_value



        : (data && data.financials ? (data.financials.total_product_value || 0) : 0);



    var productSub = totalProductsVal > 0



        ? (fmtL(totalProductsVal) + ' Total value')



        : 'All in scope';



    var kpis = [



        { accent:'orange', val:k.total_leads,    label:'Overall Leads Count', sub:'All in scope',



          clickAction: "viewAllLeads()",



          svg:'<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>' },



        { accent:'indigo', val:totalProductsCount, label:'Lead Products', sub:productSub,



          clickAction: "viewLeadProducts()",



          svg:'<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>' },



        { accent:'blue',   val:k.won_leads,      label:'Converted customers', sub:'Converted leads count',



          clickAction: "viewConvertedLeads()",



          svg:'<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>' },



        { accent:'green',  val:k.converted_products_count, label:'Converted Products', sub:'Total Converted Products',



          clickAction: "viewConvertedProducts()",



          svg:'<polyline points="20 6 9 17 4 12"/>' },



        { accent:'teal',   val:fmtL(k.converted_value), label:'Total Deal Values',  sub:'Total Converted Deal value',



          clickAction: "viewConvertedProducts()",



          svg:'<path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>' },



        { accent:'amber',  val:k.converted_percentage + '%', label:'Converted Percentage', sub:'Converted ÷ Total Products',



          svg:'<path d="M3 16l4-4 4 4 4-6 4 4"/>' },



        { accent:'purple', val:fmtL(k.total_received_amount !== undefined ? k.total_received_amount : (k.amount_paid || 0)), label:'Collection Amount', sub:'Total collected payments',



          clickAction: "viewPaymentCollection()",



          svg:'<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>' }



    ];



    var html = kpis.map(function(kpi) {



        var grad = gradients[kpi.accent] || gradients.orange;



        var clickAttr = kpi.clickAction ? ' onclick="' + kpi.clickAction + '" style="background:' + grad + ';cursor:pointer;" title="Click to view details"' : ' style="background:' + grad + ';"';



        return '<div class="da-kpi"' + clickAttr + '>' +



            '<div class="da-kpi-icon">' +



            '<svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">' + kpi.svg + '</svg></div>' +



            '<div class="da-kpi-val">' + kpi.val + '</div>' +



            '<div class="da-kpi-lbl">' + kpi.label + '</div>' +



            '<div class="da-kpi-sub">' + kpi.sub + '</div></div>';



    }).join('');



    document.getElementById('daKpiGrid').innerHTML = html;



}



/* ── Total Activities ── */



function renderTotalActivities(k) {



    var gridEl = document.getElementById('daActivitiesGrid');



    if (!gridEl || !k) return;



    var gradients = {



        orange: 'linear-gradient(135deg, #fe5f04 0%, #ff8c42 100%)',



        teal:   'linear-gradient(135deg, #0f766e 0%, #0d9488 100%)',



        rose:   'linear-gradient(135deg, #be123c 0%, #f43f5e 100%)'



    };



    var activities = [



        { accent:'orange', val:(k.today_reminders_count !== undefined ? k.today_reminders_count : (k.scheduled_followups_count !== undefined ? k.scheduled_followups_count : 0)), label:'Today Remainders', sub:'Remainders set for today',



          svg:'<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>', clickAction: "navigateToTasks('today')" },



        { accent:'rose',   val:(k.overdue_reminders_count !== undefined ? k.overdue_reminders_count : 0), label:'Overdue Reminders', sub:'Pending reminders past due',



          svg:'<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>', clickAction: "navigateToTasks('overdue')" },



        { accent:'teal',   val:(k.today_completed_calls_count !== undefined ? k.today_completed_calls_count : 0), label:'Today Completed Calls', sub:'Call updates logged today',



          svg:'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>', clickAction: "navigateToTodayCalls()" }



    ];



    var html = activities.map(function(act) {



        var grad = gradients[act.accent] || gradients.orange;



        var clickAttr = act.clickAction ? ' onclick="' + act.clickAction + '" style="background:' + grad + ';cursor:pointer;" title="Click to view details"' : ' style="background:' + grad + ';"';



        return '<div class="da-kpi"' + clickAttr + '>' +



            '<div class="da-kpi-icon">' +



            '<svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">' + act.svg + '</svg></div>' +



            '<div class="da-kpi-val">' + act.val + '</div>' +



            '<div class="da-kpi-lbl">' + act.label + '</div>' +



            '<div class="da-kpi-sub">' + act.sub + '</div></div>';



    }).join('');



    gridEl.innerHTML = html;



}



/* ── Forecasting Section ── */



function renderForecasting(d) {



    var gridEl = document.getElementById('daForecastGrid');



    if (!gridEl) return;



    var k = (d && d.kpis) || {};



    var fc = (d && d.forecasting) || {};



    var cst = fc.cst || {



        count: k.cst_prospects_count || 0,



        deal_value: k.cst_deal_value || 0,



        expected_value: k.cst_expected_value || 0,



        product_name: 'CST'



    };



    var cstCount = Number(cst.count || 0);



    var cstDealVal = Number(cst.deal_value || 0);



    var cstExpVal = Number(cst.expected_value || 0);



    var activeBranches = fc.active_branches || [];



    var activeBranchesSum = activeBranches.reduce(function(sum, b) { return sum + (parseInt(b.prospect_count) || 0); }, 0);



    var activeBranchesDealSum = activeBranches.reduce(function(sum, b) { return sum + (parseFloat(b.deal_value) || 0); }, 0);



    var activeBranchesExpSum = activeBranches.reduce(function(sum, b) { return sum + (parseFloat(b.expected_value) || 0); }, 0);



    var monthName = fc.month_name || 'Current Month';



    var nonCoco = fc.non_coco || {



        count: k.non_coco_prospects_count || 0,



        deal_value: k.non_coco_deal_value || 0,



        expected_value: k.non_coco_expected_value || 0,



        product_name: 'Channel Partner NON COCO Model'



    };



    var coco = fc.coco || {



        count: k.coco_prospects_count || 0,



        deal_value: k.coco_deal_value || 0,



        expected_value: k.coco_expected_value || 0,



        product_name: 'Channel Partner COCO Model'



    };



    var nstHo = fc.nst_ho || {



        count: k.nst_ho_prospects_count !== undefined ? k.nst_ho_prospects_count : 0,



        deal_value: k.nst_ho_deal_value !== undefined ? k.nst_ho_deal_value : 0,



        expected_value: k.nst_ho_expected_value !== undefined ? k.nst_ho_expected_value : 0



    };



    var nstHoCount   = Number(nstHo.count || 0);



    var nonCocoCount = Number(nonCoco.count || 0);



    var cocoCount    = Number(coco.count || 0);



    var cstCount     = Number(cst.count || 0);



    var nstHoDeal    = Number(nstHo.deal_value || 0);



    var nonCocoDeal  = Number(nonCoco.deal_value || 0);



    var cocoDeal     = Number(coco.deal_value || 0);



    var cstDeal      = Number(cst.deal_value || 0);



    var nstHoExp     = Number(nstHo.expected_value || 0);



    var nonCocoExp   = Number(nonCoco.expected_value || 0);



    var cocoExp      = Number(coco.expected_value || 0);



    var cstExp       = Number(cst.expected_value || 0);



    var modalSectionsCountSum = 0;



    var modalSectionsDealSum  = 0;



    var modalSectionsExpSum   = 0;



    var showDefault = (fc.show_nst_ho !== undefined ? fc.show_nst_ho : (fc.has_default_branch !== undefined ? fc.has_default_branch : true));



    var showNonCoco = (fc.show_non_coco !== undefined ? fc.show_non_coco : (fc.has_non_coco_branch !== undefined ? fc.has_non_coco_branch : false));



    var showCoco    = (fc.show_coco !== undefined ? fc.show_coco : (fc.has_coco_branch !== undefined ? fc.has_coco_branch : false));



    var showCst     = (fc.show_cst !== undefined ? fc.show_cst : (fc.can_view_cst !== undefined ? fc.can_view_cst : true));



    if (showDefault) {



        modalSectionsCountSum += nstHoCount;



        modalSectionsDealSum  += nstHoDeal;



        modalSectionsExpSum   += nstHoExp;



    }



    if (showNonCoco) {



        modalSectionsCountSum += nonCocoCount;



        modalSectionsDealSum  += nonCocoDeal;



        modalSectionsExpSum   += nonCocoExp;



    }



    if (showCoco) {



        modalSectionsCountSum += cocoCount;



        modalSectionsDealSum  += cocoDeal;



        modalSectionsExpSum   += cocoExp;



    }



    if (showCst) {



        modalSectionsCountSum += cstCount;



        modalSectionsDealSum  += cstDeal;



        modalSectionsExpSum   += cstExp;



    }



    var isCompanyAdminOrCboUser = (USER_ROLE_TYPE === 'company_admin' || USER_ROLE_TYPE === 'cbo' || fc.can_view_active_branches || fc.show_active_branches);



    var hotCount = isCompanyAdminOrCboUser



        ? (activeBranchesSum > 0 ? activeBranchesSum : (fc.total_prospects !== undefined ? Number(fc.total_prospects) : modalSectionsCountSum))



        : modalSectionsCountSum;



    var hotValue = isCompanyAdminOrCboUser



        ? (activeBranchesDealSum > 0 ? activeBranchesDealSum : (fc.deal_value !== undefined ? Number(fc.deal_value) : modalSectionsDealSum))



        : modalSectionsDealSum;



    var expectedCollection = isCompanyAdminOrCboUser



        ? (activeBranchesExpSum > 0 ? activeBranchesExpSum : (fc.expected_collection_value !== undefined ? Number(fc.expected_collection_value) : modalSectionsExpSum))



        : modalSectionsExpSum;



    var activeBranches = fc.active_branches || [];



    // Store metrics for modal popup



    window.currentProspectsMetrics = {



        count: hotCount,



        dealValue: hotValue,



        expectedCollection: expectedCollection,



        monthName: monthName,



        targetMonth: fc.target_month || state.month || new Date().toISOString().slice(0, 7),



        nstHo: nstHo,



        nonCoco: nonCoco,



        coco: coco,



        cst: cst,



        activeBranches: activeBranches



    };



    var modalEl = document.getElementById('daTotalProspectsModal');



    if (modalEl && modalEl.classList.contains('open')) {



        openTotalProspectsModal();



    }



    var subText = hotValue > 0 ? (fmtL(hotValue) + ' deal value • NST & CST Prospects') : 'Current month NST & CST prospects';



    var cardHtml = '<div class="da-kpi" onclick="openTotalProspectsModal()" style="background:linear-gradient(135deg, #e11d48 0%, #f43f5e 50%, #fb7185 100%);cursor:pointer;" title="Click to view Key Metrics">' +



        '<div class="da-kpi-icon">' +



        '<svg width="18" height="18" viewBox="0 0 24 24" fill="#ffffff">' +



        '<path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.177A7.547 7.547 0 016.648 6.61a.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.545 3.75 3.75 0 013.255 3.717z" clip-rule="evenodd" />' +



        '</svg></div>' +



        '<div class="da-kpi-val">' + hotCount + '</div>' +



        '<div class="da-kpi-lbl">Total Prospects</div>' +



        '<div class="da-kpi-sub">' + subText + '</div></div>';



    var daySales = (d && d.day_sales_tracker) || {};



    var daySalesCount = daySales.count !== undefined ? daySales.count : 0;



    var daySalesCol = daySales.total_collection !== undefined ? daySales.total_collection : 0;



    var daySalesSub = daySalesCol > 0 ? (fmtL(daySalesCol) + ' • Today\'s Collection') : 'Current date converted products';



    var daySalesCardHtml = '<div class="da-kpi" onclick="openDaySalesTrackerModal()" style="background:linear-gradient(135deg, #0284c7 0%, #0ea5e9 50%, #38bdf8 100%);cursor:pointer;" title="Click to view Day Sales Tracker">' +



        '<div class="da-kpi-icon">' +



        '<svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">' +



        '<path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>' +



        '</svg></div>' +



        '<div class="da-kpi-val">' + daySalesCount + '</div>' +



        '<div class="da-kpi-lbl">Day Sales Tracker</div>' +



        '<div class="da-kpi-sub">' + daySalesSub + '</div></div>';



    var isCompanyAdmin = (typeof USER_ROLE_TYPE !== 'undefined' && USER_ROLE_TYPE === 'company_admin');



    var trendAnalysisCardHtml = isCompanyAdmin ? ('<div class="da-kpi" onclick="openTrendAnalysisModal()" style="background:linear-gradient(135deg, #7c3aed 0%, #8b5cf6 50%, #a78bfa 100%);cursor:pointer;" title="Click to view Quarterly Trend Analysis">' +



        '<div class="da-kpi-icon">' +



        '<svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#ffffff" stroke-width="2">' +



        '<path d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/><circle cx="12" cy="12" r="2.5" fill="#ffffff"/>' +



        '</svg></div>' +



        '<div class="da-kpi-val">Trend Analysis</div>' +



        '<div class="da-kpi-lbl">Quarterly &amp; YoY Trend</div>' +



        '<div class="da-kpi-sub">Branch-wise Q1, Q2, Q3, Q4 collection</div></div>') : '';



    gridEl.innerHTML = cardHtml + daySalesCardHtml + trendAnalysisCardHtml;



}



window.openTotalProspectsModal = function() {



    var modal = document.getElementById('daTotalProspectsModal');



    if (!modal) return;



    var m = window.currentProspectsMetrics || {};



    var picker = document.getElementById('daKeyMetricsMonthPicker');

    if (picker) {

        picker.value = m.targetMonth || state.month || new Date().toISOString().slice(0, 7);

    }



    var badgeEl = document.getElementById('daModalPeriodBadge');
    var subEl   = document.getElementById('daModalProspectSub');

    if (badgeEl) {
        if (m.monthName) {
            badgeEl.textContent = m.monthName;
        } else if (picker && picker.value) {
            var parts = picker.value.split('-');
            if (parts.length === 2) {
                var dateObj = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, 1);
                badgeEl.textContent = dateObj.toLocaleString('en-US', { month: 'long', year: 'numeric' });
            }
        }
    }



    // ── Role-aware sub-label ──────────────────────────────────────────



    if (subEl) {



        if (USER_ROLE_TYPE === 'nst') {



            subEl.textContent = 'Your Data';



        } else if (USER_ROLE_TYPE === 'tl') {



            subEl.textContent = 'Your Team Data';



        } else if (USER_ROLE_TYPE === 'branch_manager' || USER_ROLE_TYPE === 'branch_admin') {



            subEl.textContent = 'Your Branch Data';



        } else {



            subEl.textContent = 'Default Branch (HO) • Excl. CP';



        }



    }



    // ── Populate section metric cards ─────────────────────────────────



    // The API already scopes data to the user's visible branches & users via applyLeadVisibility().



    // m.nstHo holds their Default/HO branch hot products.



    // m.coco holds their COCO branch hot products.



    // m.nonCoco holds their NON-COCO branch hot products.



    // m.cst holds CST & Development hot prospects.



    var nstHo   = m.nstHo   || {};

    var nonCoco = m.nonCoco || {};

    var coco    = m.coco    || {};

    var cst     = m.cst     || {};



    var nstHoHeadingEl   = document.getElementById('daModalNstHoHeading');

    var nonCocoHeadingEl = document.getElementById('daModalNonCocoHeading');

    var cocoHeadingEl    = document.getElementById('daModalCocoHeading');



    if (nstHoHeadingEl   && nstHo.heading)   nstHoHeadingEl.textContent   = nstHo.heading;

    if (nonCocoHeadingEl && nonCoco.heading) nonCocoHeadingEl.textContent = nonCoco.heading;

    if (cocoHeadingEl    && coco.heading)    cocoHeadingEl.textContent    = coco.heading;



    // 1. NST - HO



    var countEl = document.getElementById('daModalProspectCount');



    var dealEl  = document.getElementById('daModalDealValue');



    var expEl   = document.getElementById('daModalExpectedCollection');



    if (countEl) countEl.textContent = nstHo.count !== undefined ? nstHo.count : 0;



    if (dealEl)  dealEl.textContent  = fmt(nstHo.deal_value || 0);



    if (expEl)   expEl.textContent   = fmt(nstHo.expected_value || 0);



    // 2. Channel Partner - NON COCO



    var nonCocoCountEl = document.getElementById('daModalNonCocoCount');



    var nonCocoDealEl  = document.getElementById('daModalNonCocoDealValue');



    var nonCocoExpEl   = document.getElementById('daModalNonCocoExpectedValue');



    if (nonCocoCountEl) nonCocoCountEl.textContent = nonCoco.count !== undefined ? nonCoco.count : 0;



    if (nonCocoDealEl)  nonCocoDealEl.textContent  = fmt(nonCoco.deal_value || 0);



    if (nonCocoExpEl)   nonCocoExpEl.textContent   = fmt(nonCoco.expected_value || 0);



    // 3. Channel Partner - COCO



    var cocoCountEl = document.getElementById('daModalCocoCount');



    var cocoDealEl  = document.getElementById('daModalCocoDealValue');



    var cocoExpEl   = document.getElementById('daModalCocoExpectedValue');



    if (cocoCountEl) cocoCountEl.textContent = coco.count !== undefined ? coco.count : 0;



    if (cocoDealEl)  cocoDealEl.textContent  = fmt(coco.deal_value || 0);



    if (cocoExpEl)   cocoExpEl.textContent   = fmt(coco.expected_value || 0);



    // 4. CST



    var cstCountEl = document.getElementById('daModalCstCount');



    var cstDealEl  = document.getElementById('daModalCstDealValue');



    var cstExpEl   = document.getElementById('daModalCstExpectedValue');



    if (cstCountEl) cstCountEl.textContent = cst.count !== undefined ? cst.count : 0;



    if (cstDealEl)  cstDealEl.textContent  = fmt(cst.deal_value || 0);



    if (cstExpEl)   cstExpEl.textContent   = fmt(cst.expected_value || 0);



    // Calculate exact sum of visible section cards for non-admin modal header badge



    var nstHoVal   = Number(nstHo.count || 0);



    var nonCocoVal = Number(nonCoco.count || 0);



    var cocoVal    = Number(coco.count || 0);



    var cstVal     = Number(cst.count || 0);



    var visibleCardsSum = nstHoVal + nonCocoVal + cocoVal + cstVal;



    // Total Prospects badge in header



    var totalBadgeEl = document.getElementById('daModalTotalProspectsCount');



    if (totalBadgeEl) {



        var totalModalSum = CAN_VIEW_ACTIVE_BRANCHES



            ? (m.count !== undefined && m.count > 0 ? m.count : (visibleCardsSum > 0 ? visibleCardsSum : 0))



            : (visibleCardsSum > 0 ? visibleCardsSum : (m.count !== undefined ? m.count : 0));



        totalBadgeEl.textContent = totalModalSum;



    }



    // ── Non-admin users (Branch Admin, Branch Manager, TL, Sales Executive) → show Key Metrics modal with their relevant card(s) ──



    if (!CAN_VIEW_ACTIVE_BRANCHES) {



        modal.classList.add('open');



        document.body.style.overflow = 'hidden';



        return;



    }



    // ── Company Admin / CBO → full modal with Active Branches table ───



    window.activeBranchesList = m.activeBranches || [];
    activeBranchesList = window.activeBranchesList;

    var hoBranch = (activeBranchesList || []).find(function(b) {
        return b.is_default || (b.name && (b.name.toLowerCase().includes('coimbatore') || b.name.toLowerCase().includes('ho'))) || (b.branch_type && b.branch_type.toUpperCase().includes('HO'));
    });

    var defaultBranchVal = hoBranch ? String(hoBranch.id) : '';

    // Populate the branch dropdown
    var branchDropdown = document.getElementById('daModalBranchDropdown');
    if (branchDropdown) {
        branchDropdown.innerHTML = '<option value="">All Branches (HO View)</option><option value="all_branches_comparison">All Branches Comparison</option>';
        activeBranchesList.forEach(function(b) {
            var label = (b.name || 'Branch') + (b.code ? ' (' + b.code + ')' : '') + (b.is_default ? ' \u2014 HO' : (b.branch_type ? ' \u2014 ' + b.branch_type : ''));
            var opt = document.createElement('option');
            opt.value = b.id;
            opt.textContent = label;
            if (hoBranch && String(b.id) === String(hoBranch.id)) {
                opt.selected = true;
            }
            branchDropdown.appendChild(opt);
        });
        branchDropdown.value = defaultBranchVal;
    }

    window.currentCustomBranchSelectedVal = defaultBranchVal;

    // Render custom UI branch dropdown list
    if (window.renderCustomBranchOptions) {
        window.renderCustomBranchOptions();
    }
    var customLabel = document.getElementById('daCustomBranchLabel');
    if (customLabel) {
        if (hoBranch) {
            var displayLabel = hoBranch.name + (hoBranch.code ? ' (' + hoBranch.code + ')' : '');
            if (hoBranch.is_default) {
                displayLabel += ' — HO';
            } else if (hoBranch.branch_type) {
                displayLabel += ' — ' + hoBranch.branch_type;
            }
            customLabel.textContent = displayLabel;
        } else {
            customLabel.textContent = 'All Branches (HO View)';
        }
    }

    if (window.onKeyMetricsBranchChange && defaultBranchVal) {
        window.onKeyMetricsBranchChange(defaultBranchVal);
    }



    // Reset branch-specific NST/CST section

    var branchSection = document.getElementById('daModalBranchNstCstSection');

    if (branchSection) branchSection.style.display = 'none';



    window.daSelectedBranchId = null;

    window.daSelectedBranchName = '';

    document.querySelectorAll('.da-modal-col-left .da-modal-section-card').forEach(function(el) {

        el.style.display = '';

    });



    modal.classList.add('open');



    document.body.style.overflow = 'hidden';



};



window.closeTotalProspectsModal = function() {



    var modal = document.getElementById('daTotalProspectsModal');



    if (!modal) return;



    modal.classList.remove('open');



    document.body.style.overflow = '';



};



/* Branch Dropdown Change Handler (Key Metrics Modal) */

window.onKeyMetricsBranchChange = function(branchId) {
    var branchSection = document.getElementById('daModalBranchNstCstSection');
    var activeBranchesSection = document.getElementById('daModalActiveBranchesSection');
    var colLeft = document.querySelector('.da-modal-col-left');

    function resetSectionViews() {
        window.daSelectedBranchId = null;
        window.daSelectedBranchName = '';
        if (branchSection) branchSection.style.display = 'none';
        if (activeBranchesSection) activeBranchesSection.style.display = 'none';
    }

    // Helper: Hide top HO cards (cards not inside branchSection or activeBranchesSection)
    function setTopCardsDisplay(displayVal) {
        if (!colLeft) return;
        colLeft.querySelectorAll('.da-modal-section-card').forEach(function(el) {
            if (!el.closest('#daModalBranchNstCstSection') && !el.closest('#daModalActiveBranchesSection')) {
                el.style.display = displayVal;
            }
        });
    }

    // 1. No branch selected → All Branches (HO View)
    if (!branchId) {
        resetSectionViews();
        setTopCardsDisplay('');
        return;
    }

    // 2. All Branches Comparison selected → show active branches comparison table
    if (branchId === 'all_branches_comparison') {
        resetSectionViews();
        setTopCardsDisplay('none');
        if (activeBranchesSection) {
            activeBranchesSection.style.display = 'block';
            var innerCard = activeBranchesSection.querySelector('.da-modal-section-card');
            if (innerCard) innerCard.style.display = 'block';
            if (window.switchBranchTab) window.switchBranchTab('all');
        }
        return;
    }

    var bid = String(branchId);
    var list = window.activeBranchesList || (window.currentProspectsMetrics && window.currentProspectsMetrics.activeBranches) || [];
    var branch = list.find(function(b) { return String(b.id) === bid; });
    if (!branch) return;

    // 3. If HO/default branch selected → same 4-card view as "All Branches (HO View)"
    if (branch.is_default) {
        resetSectionViews();
        setTopCardsDisplay('');
        return;
    }

    // 4. Non-HO branch selected → show branch-specific NST & CST cards
    resetSectionViews();
    setTopCardsDisplay('none');

    window.daSelectedBranchId = branch.id;
    window.daSelectedBranchName = branch.name || 'Branch';

    if (branchSection) {
        branchSection.style.display = 'block';
        branchSection.querySelectorAll('.da-modal-section-card').forEach(function(c) {
            c.style.display = 'block';
        });
    }



    var nstHeading = document.getElementById('daModalBranchNstHeading');

    var cstHeading = document.getElementById('daModalBranchCstHeading');

    if (nstHeading) nstHeading.textContent = 'NST \u2014 ' + (branch.name || 'Branch');

    if (cstHeading) cstHeading.textContent = 'CST \u2014 ' + (branch.name || 'Branch');



    var nstCount = document.getElementById('daModalBranchNstCount');

    var nstDeal  = document.getElementById('daModalBranchNstDeal');

    var nstExp   = document.getElementById('daModalBranchNstExp');

    if (nstCount) nstCount.textContent = branch.nst_count !== undefined ? branch.nst_count : 0;

    if (nstDeal)  nstDeal.textContent  = fmt(branch.nst_deal || 0);

    if (nstExp)   nstExp.textContent   = fmt(branch.nst_exp || 0);



    var cstCount = document.getElementById('daModalBranchCstCount');

    var cstDeal  = document.getElementById('daModalBranchCstDeal');

    var cstExp   = document.getElementById('daModalBranchCstExp');

    if (cstCount) cstCount.textContent = branch.cst_count !== undefined ? branch.cst_count : 0;

    if (cstDeal)  cstDeal.textContent  = fmt(branch.cst_deal || 0);

    if (cstExp)   cstExp.textContent   = fmt(branch.cst_exp || 0);



};

/* ── Modern Custom Branch Dropdown UI Functions ── */

window.toggleBranchCustomDropdown = function(e) {
    if (e) e.stopPropagation();
    var menu = document.getElementById('daCustomBranchMenu');
    var chevron = document.getElementById('daCustomBranchChevron');
    if (!menu) return;

    var isOpen = (menu.style.display !== 'none');
    if (isOpen) {
        menu.style.display = 'none';
        if (chevron) chevron.style.transform = 'rotate(0deg)';
    } else {
        menu.style.display = 'block';
        if (chevron) chevron.style.transform = 'rotate(180deg)';
        var searchInput = document.getElementById('daBranchSearchInput');
        if (searchInput) {
            searchInput.value = '';
            searchInput.focus();
            window.filterBranchCustomDropdown('');
        }
    }
};

// Close dropdown on click outside
document.addEventListener('click', function(e) {
    var wrapper = document.getElementById('daCustomBranchWrapper');
    if (wrapper && !wrapper.contains(e.target)) {
        var menu = document.getElementById('daCustomBranchMenu');
        var chevron = document.getElementById('daCustomBranchChevron');
        if (menu) menu.style.display = 'none';
        if (chevron) chevron.style.transform = 'rotate(0deg)';
    }
});

window.filterBranchCustomDropdown = function(query) {
    var q = (query || '').toLowerCase().trim();
    var items = document.querySelectorAll('#daCustomBranchOptionsList .da-branch-opt-item');
    items.forEach(function(item) {
        var text = (item.getAttribute('data-search-text') || '').toLowerCase();
        if (!q || text.includes(q)) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
};

window.renderCustomBranchOptions = function() {
    var list = document.getElementById('daCustomBranchOptionsList');
    if (!list) return;

    var currentVal = window.currentCustomBranchSelectedVal !== undefined ? window.currentCustomBranchSelectedVal : (window.daSelectedBranchId !== null && window.daSelectedBranchId !== undefined ? String(window.daSelectedBranchId) : '');
    var html = '';

    // 1. All Branches (HO View) Option
    var isHoSelected = (currentVal === '');
    html += '<div class="da-branch-opt-item ' + (isHoSelected ? 'selected' : '') + '" data-search-text="all branches ho view" onclick="selectCustomBranchOption(\'\')" style="display:flex; align-items:center; justify-content:space-between; padding:9px 12px; border-radius:10px; cursor:pointer; transition:all 0.15s ease; margin-bottom:4px; ' + (isHoSelected ? 'background:#ecfdf5; border:1px solid #a7f3d0;' : 'background:#ffffff; border:1px solid transparent;') + '">';
    html += '  <div style="display:flex; align-items:center; gap:10px;">';
    html += '    <div style="width:28px; height:28px; border-radius:8px; background:#dcfce7; display:flex; align-items:center; justify-content:center; font-size:13px; color:#059669; flex-shrink:0;">🏢</div>';
    html += '    <div>';
    html += '      <div style="font-size:12px; font-weight:700; color:' + (isHoSelected ? '#047857' : '#1e293b') + ';">All Branches (HO View)</div>';
    html += '      <div style="font-size:10px; color:#64748b;">Company-wide Overview</div>';
    html += '    </div>';
    html += '  </div>';
    html += '  <div style="display:flex; align-items:center; gap:6px;">';
    html += '    <span style="font-size:10px; font-weight:800; background:#dcfce7; color:#15803d; border:1px solid #86efac; padding:2px 7px; border-radius:6px;">HO</span>';
    if (isHoSelected) {
        html += '    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
    }
    html += '  </div>';
    html += '</div>';

    // 2. All Branches Comparison Option
    var isCompareSelected = (currentVal === 'all_branches_comparison');
    html += '<div class="da-branch-opt-item ' + (isCompareSelected ? 'selected' : '') + '" data-search-text="all branches comparison active branches table" onclick="selectCustomBranchOption(\'all_branches_comparison\')" style="display:flex; align-items:center; justify-content:space-between; padding:9px 12px; border-radius:10px; cursor:pointer; transition:all 0.15s ease; margin-bottom:4px; ' + (isCompareSelected ? 'background:#ecfdf5; border:1px solid #a7f3d0;' : 'background:#ffffff; border:1px solid transparent;') + '">';
    html += '  <div style="display:flex; align-items:center; gap:10px;">';
    html += '    <div style="width:28px; height:28px; border-radius:8px; background:#eff6ff; display:flex; align-items:center; justify-content:center; font-size:13px; color:#2563eb; flex-shrink:0;">📊</div>';
    html += '    <div>';
    html += '      <div style="font-size:12px; font-weight:700; color:' + (isCompareSelected ? '#047857' : '#1e293b') + ';">All Branches Comparison</div>';
    html += '      <div style="font-size:10px; color:#64748b;">Active Branches Performance Table</div>';
    html += '    </div>';
    html += '  </div>';
    html += '  <div style="display:flex; align-items:center; gap:6px;">';
    html += '    <span style="font-size:10px; font-weight:800; background:#e0e7ff; color:#4338ca; border:1px solid #c7d2fe; padding:2px 7px; border-radius:6px;">TABLE</span>';
    if (isCompareSelected) {
        html += '    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
    }
    html += '  </div>';
    html += '</div>';

    // 3. Active Branch Items
    (activeBranchesList || []).forEach(function(b) {
        var bIdStr = String(b.id);
        var isSelected = (currentVal === bIdStr);

        var typeBadge = '';
        var bType = (b.branch_type || '').toUpperCase();
        if (b.is_default || bType.includes('HO')) {
            typeBadge = '<span style="font-size:10px; font-weight:800; background:#dcfce7; color:#15803d; border:1px solid #86efac; padding:2px 7px; border-radius:6px; flex-shrink:0;">HO</span>';
        } else if (bType.includes('NON COCO') || bType.includes('NON-COCO')) {
            typeBadge = '<span style="font-size:10px; font-weight:800; background:#fef3c7; color:#b45309; border:1px solid #fde68a; padding:2px 7px; border-radius:6px; flex-shrink:0;">NON COCO</span>';
        } else if (bType.includes('COCO')) {
            typeBadge = '<span style="font-size:10px; font-weight:800; background:#e0e7ff; color:#4338ca; border:1px solid #c7d2fe; padding:2px 7px; border-radius:6px; flex-shrink:0;">COCO</span>';
        } else {
            typeBadge = '<span style="font-size:10px; font-weight:800; background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:2px 7px; border-radius:6px; flex-shrink:0;">' + (b.branch_type || 'BRANCH') + '</span>';
        }

        var dotColor = b.is_default ? '#10b981' : (bType.includes('COCO') && !bType.includes('NON') ? '#6366f1' : '#f59e0b');
        var searchText = (b.name + ' ' + (b.code || '') + ' ' + (b.branch_type || '')).toLowerCase();

        html += '<div class="da-branch-opt-item ' + (isSelected ? 'selected' : '') + '" data-search-text="' + searchText + '" onclick="selectCustomBranchOption(\'' + b.id + '\')" style="display:flex; align-items:center; justify-content:space-between; padding:9px 12px; border-radius:10px; cursor:pointer; transition:all 0.15s ease; margin-bottom:3px; ' + (isSelected ? 'background:#ecfdf5; border:1px solid #a7f3d0;' : 'background:#ffffff; border:1px solid transparent;') + '">';
        html += '  <div style="display:flex; align-items:center; gap:10px;">';
        html += '    <span style="width:8px; height:8px; border-radius:50%; background:' + dotColor + '; flex-shrink:0;"></span>';
        html += '    <div>';
        html += '      <div style="font-size:12px; font-weight:700; color:' + (isSelected ? '#047857' : '#1e293b') + ';">' + (b.name || 'Branch') + (b.code ? ' <span style="font-size:11px; color:#64748b; font-weight:600;">(' + b.code + ')</span>' : '') + '</div>';
        html += '    </div>';
        html += '  </div>';
        html += '  <div style="display:flex; align-items:center; gap:6px;">';
        html += '    ' + typeBadge;
        if (isSelected) {
            html += '    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
        }
        html += '  </div>';
        html += '</div>';
    });

    list.innerHTML = html;

    list.querySelectorAll('.da-branch-opt-item').forEach(function(el) {
        el.addEventListener('mouseenter', function() {
            if (!this.classList.contains('selected')) {
                this.style.background = '#f8fafc';
            }
        });
        el.addEventListener('mouseleave', function() {
            if (!this.classList.contains('selected')) {
                this.style.background = '#ffffff';
            }
        });
    });
};

window.selectCustomBranchOption = function(branchId) {
    window.currentCustomBranchSelectedVal = branchId;

    var nativeDropdown = document.getElementById('daModalBranchDropdown');
    if (nativeDropdown) {
        nativeDropdown.value = branchId;
    }

    var labelEl = document.getElementById('daCustomBranchLabel');
    if (labelEl) {
        if (!branchId) {
            labelEl.textContent = 'All Branches (HO View)';
        } else if (branchId === 'all_branches_comparison') {
            labelEl.textContent = 'All Branches Comparison';
        } else {
            var branch = (activeBranchesList || []).find(function(b) { return String(b.id) === String(branchId); });
            if (branch) {
                var displayLabel = branch.name + (branch.code ? ' (' + branch.code + ')' : '');
                if (branch.is_default) {
                    displayLabel += ' — HO';
                } else if (branch.branch_type) {
                    displayLabel += ' — ' + branch.branch_type;
                }
                labelEl.textContent = displayLabel;
            }
        }
    }

    var menu = document.getElementById('daCustomBranchMenu');
    var chevron = document.getElementById('daCustomBranchChevron');
    if (menu) menu.style.display = 'none';
    if (chevron) chevron.style.transform = 'rotate(0deg)';

    if (window.onKeyMetricsBranchChange) {
        window.onKeyMetricsBranchChange(branchId);
    }

    renderCustomBranchOptions();
};



/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•



   DAY SALES TRACKER MODAL LOGIC



â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */



function escapeHtml(str) {



    if (str === null || str === undefined) return '';



    return String(str).replace(/[&<>"']/g, function(m) {



        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];



    });



}



window.dstData = { items: [], categories: [], date: '' };



window.dstTargetLeadProductId = null;



window.openDaySalesTrackerModal = function() {



    var modal = document.getElementById('daDaySalesTrackerModal');



    if (!modal) return;



    modal.classList.add('open');



    document.body.style.overflow = 'hidden';



    var fromPicker = document.getElementById('daDstFromDatePicker');



    var toPicker = document.getElementById('daDstToDatePicker');



    var todayStr = new Date().toISOString().split('T')[0];



    if (fromPicker && !fromPicker.value) {



        fromPicker.value = todayStr;



    }



    if (toPicker && !toPicker.value) {



        toPicker.value = todayStr;



    }



    var fromDate = (fromPicker && fromPicker.value) ? fromPicker.value : todayStr;



    var toDate = (toPicker && toPicker.value) ? toPicker.value : todayStr;



    loadDaySalesTrackerData(fromDate, toDate);



};



window.handleDaySalesTrackerDateChange = function() {



    var fromPicker = document.getElementById('daDstFromDatePicker');



    var toPicker = document.getElementById('daDstToDatePicker');



    var fromDate = fromPicker ? fromPicker.value : '';



    var toDate = toPicker ? toPicker.value : '';



    loadDaySalesTrackerData(fromDate, toDate);



};



window.closeDaySalesTrackerModal = function() {



    var modal = document.getElementById('daDaySalesTrackerModal');



    if (!modal) return;



    modal.classList.remove('open');



    document.body.style.overflow = '';



};



window.loadDaySalesTrackerData = function(dateFrom, dateTo) {



    var tbody = document.getElementById('daDstTableBody');



    if (tbody) {



        tbody.innerHTML = '<tr><td colspan="11" style="text-align:center; padding:32px; color:#94a3b8;"><span class="spinner-border spinner-border-sm" role="status" style="margin-right:6px;"></span> Loading converted product details...</td></tr>';



    }



    var url = '{{ url("/api/day-sales-tracker/data") }}';



    var params = [];



    if (dateFrom) params.push('date_from=' + encodeURIComponent(dateFrom));



    if (dateTo)   params.push('date_to=' + encodeURIComponent(dateTo));



    if (params.length > 0) {



        url += '?' + params.join('&');



    }



    var headers = {



        'Accept': 'application/json',



        'X-Requested-With': 'XMLHttpRequest'



    };



    if (typeof API_TOKEN !== 'undefined' && API_TOKEN) {



        headers['Authorization'] = 'Bearer ' + API_TOKEN;



    }



    fetch(url, { headers: headers, credentials: 'same-origin' })



        .then(function(res) {



            if (!res.ok) throw new Error('Network error (' + res.status + ')');



            return res.json();



        })



        .then(function(res) {



            if (!res.success) throw new Error(res.message || 'Failed to load data');



            var d = res.data || {};



            window.dstData.items = d.items || [];



            window.dstData.categories = d.categories || [];



            window.dstData.date = d.date || '';



            var dateBadge = document.getElementById('daDstDateBadge');



            var countBadge = document.getElementById('daDstCountBadge');



            var colBadge = document.getElementById('daDstCollectionBadge');



            if (dateBadge) dateBadge.style.display = 'none';



            if (countBadge) countBadge.textContent = 'Total Payment Collection: ' + (d.total_count || 0);



            if (colBadge) colBadge.textContent = fmt(d.total_collection || 0) + ' Collection';



            renderDaySalesTrackerTable(window.dstData.items, window.dstData.categories);



        })



        .catch(function(err) {



            if (tbody) {



                tbody.innerHTML = '<tr><td colspan="11" style="text-align:center; padding:32px; color:#e11d48;">Failed to load data: ' + escapeHtml(err.message || 'Unknown error') + '</td></tr>';



            }



        });



};



window.renderDaySalesTrackerTable = function(items, categories) {



    var tbody = document.getElementById('daDstTableBody');



    var tfoot = document.getElementById('daDstTableFoot');



    if (!tbody) return;



    if (!items || items.length === 0) {



        tbody.innerHTML = '<tr><td colspan="11" style="text-align:center; padding:36px; color:#64748b; font-size:13px;">No converted products found for this date.</td></tr>';



        if (tfoot) tfoot.innerHTML = '';



        return;



    }



    // Sort date-wise descending (newest date first)

    items.sort(function(a, b) {

        var keyA = a.raw_date || a.date || '';

        var keyB = b.raw_date || b.date || '';

        if (keyA < keyB) return 1;

        if (keyA > keyB) return -1;

        return (b.id || 0) - (a.id || 0);

    });



    // Company Admin and CBO can edit Category and Sale Type
    var canEdit = (typeof USER_ROLE_TYPE !== 'undefined' && (USER_ROLE_TYPE === 'company_admin' || USER_ROLE_TYPE === 'cbo'));



    var totalCollection = 0;



    var html = items.map(function(item, idx) {



        totalCollection += parseFloat(item.current_month_collection || 0);



        // ── Category cell ─────────────────────────────────────────



        var catHtml;



        if (canEdit) {



            var catOptions = (categories || []).map(function(c) {



                var selected = (item.category && item.category.trim().toLowerCase() === c.trim().toLowerCase()) ? 'selected' : '';



                return '<option value="' + escapeHtml(c) + '" ' + selected + '>' + escapeHtml(c) + '</option>';



            }).join('');



            catHtml = '<div style="display:inline-flex; align-items:center; gap:5px;">' +



                '<select class="da-dst-cat-select" data-id="' + item.id + '" onchange="saveDstCategory(' + item.id + ', this.value)">' +



                    '<option value="">Select Category</option>' +



                    catOptions +



                '</select>' +



                '<span id="daDstSaved_' + item.id + '" style="display:none; font-size:12px; color:#16a34a; font-weight:800; margin-left:2px;">✓</span>' +



            '</div>';



        } else {



            var catLabel = item.category ? escapeHtml(item.category) : '—';



            catHtml = '<span style="font-size:12px; font-weight:600; color:#334155;">' + catLabel + '</span>';



        }



        // ── Sale Type cell ────────────────────────────────────────



        var saleTypeVal = (item.sale_type || '').toUpperCase();



        var saleTypeHtml;



        if (canEdit) {



            saleTypeHtml = '<div style="display:inline-flex; align-items:center; gap:5px;">' +



                '<select class="da-dst-cat-select" data-id="' + item.id + '" onchange="saveDstSaleType(' + item.id + ', this.value)" style="min-width:130px;">' +



                    '<option value="">Select Sale Type</option>' +
                    '<option value="NST" ' + (saleTypeVal === 'NST' ? 'selected' : '') + '>NST</option>' +
                    '<option value="CST" ' + (saleTypeVal === 'CST' ? 'selected' : '') + '>CST</option>' +
                    '<option value="Balance Payment" ' + (saleTypeVal === 'BALANCE PAYMENT' ? 'selected' : '') + '>Balance Payment</option>' +



                '</select>' +



                '<span id="daDstSaleTypeSaved_' + item.id + '" style="display:none; font-size:12px; color:#16a34a; font-weight:800; margin-left:2px;">✓</span>' +



            '</div>';



        } else {



            var stColor = saleTypeVal === 'NST' ? 'background:#ede9fe; color:#6d28d9; border-color:#ddd6fe;'
                        : saleTypeVal === 'CST' ? 'background:#dcfce7; color:#15803d; border-color:#bbf7d0;'
                        : saleTypeVal === 'BALANCE PAYMENT' ? 'background:#fff7ed; color:#c2410c; border-color:#fed7aa;'
                        : 'background:#f1f5f9; color:#64748b; border-color:#e2e8f0;';



            var stLabel = saleTypeVal || '—';



            saleTypeHtml = '<span class="da-badge" style="font-size:11px; font-weight:700; ' + stColor + '">' + escapeHtml(stLabel) + '</span>';



        }



        return '<tr style="border-bottom:1px solid #f1f5f9; transition:background 0.1s ease;" onmouseover="this.style.background=\'#f8fafc\'" onmouseout="this.style.background=\'#ffffff\'">' +



            '<td style="padding:10px 14px; text-align:center; font-weight:700; color:#64748b; font-size:12px;">' + (idx + 1) + '</td>' +



            '<td style="padding:10px 14px; font-weight:600; color:#0f172a; font-size:12px;"><span class="da-badge" style="background:#e0f2fe; color:#0369a1; border-color:#bae6fd; font-size:10px; font-weight:700;">' + escapeHtml(item.mon) + '</span></td>' +



            '<td style="padding:10px 14px; font-size:12px; color:#334155; font-weight:500;">' + escapeHtml(item.date) + '</td>' +



            '<td style="padding:10px 14px; font-size:12px; color:#0f172a; font-weight:600;">' + escapeHtml(item.branch) + '</td>' +



            '<td style="padding:10px 14px; font-size:12px; color:#475569;"><span class="da-badge" style="font-size:10px; font-weight:600; background:#f1f5f9; color:#475569; border-color:#e2e8f0;">' + escapeHtml(item.branch_type) + '</span></td>' +



            '<td style="padding:10px 14px; font-size:12px; color:#0f172a; font-weight:500;">' + escapeHtml(item.team_leader) + '</td>' +



            '<td style="padding:10px 14px; font-size:12px; color:#0f172a; font-weight:600;">' + escapeHtml(item.team_member) + '</td>' +



            '<td style="padding:10px 14px;">' + catHtml + '</td>' +



            '<td style="padding:10px 14px;">' + saleTypeHtml + '</td>' +



            '<td style="padding:10px 14px; font-size:12px;">' +



                '<a href="' + escapeHtml(item.lead_url) + '" target="_blank" style="color:#0284c7; font-weight:600; text-decoration:none;" title="Open Lead Details">' + escapeHtml(item.account_name) + '</a>' +



                '<div style="font-size:11px; color:#64748b;">' + escapeHtml(item.product_name) + '</div>' +



            '</td>' +



            '<td style="padding:10px 14px; font-size:13px; font-weight:700; color:#16a34a; text-align:right;">' + fmt(item.current_month_collection) + '</td>' +



        '</tr>';



    }).join('');



    tbody.innerHTML = html;



    if (tfoot) {



        tfoot.innerHTML = '<tr style="background:#f8fafc; border-top:2px solid #cbd5e1; font-weight:800;">' +



            '<td colspan="10" style="padding:12px 14px; text-align:right; font-size:12px; color:#1e293b; text-transform:uppercase;">Total Converted Collection (' + items.length + ' Products):</td>' +



            '<td style="padding:12px 14px; text-align:right; font-size:14px; color:#16a34a;">' + fmt(totalCollection) + '</td>' +



        '</tr>';



    }



};



window.filterDaySalesTable = function(q) {



    if (!window.dstData || !window.dstData.items) return;



    var query = (q || '').trim().toLowerCase();



    if (!query) {



        renderDaySalesTrackerTable(window.dstData.items, window.dstData.categories);



        return;



    }



    var cleanQuery = query.replace(/[₹,$\s]/g, '');



    var filtered = window.dstData.items.filter(function(item) {



        var textMatch = (item.account_name && item.account_name.toLowerCase().indexOf(query) !== -1) ||



                       (item.branch && item.branch.toLowerCase().indexOf(query) !== -1) ||



                       (item.branch_type && item.branch_type.toLowerCase().indexOf(query) !== -1) ||



                       (item.team_leader && item.team_leader.toLowerCase().indexOf(query) !== -1) ||



                       (item.team_member && item.team_member.toLowerCase().indexOf(query) !== -1) ||



                       (item.category && item.category.toLowerCase().indexOf(query) !== -1) ||



                       (item.sale_type && item.sale_type.toLowerCase().indexOf(query) !== -1) ||



                       (item.product_name && item.product_name.toLowerCase().indexOf(query) !== -1) ||



                       (item.date && item.date.toLowerCase().indexOf(query) !== -1) ||



                       (item.mon && item.mon.toLowerCase().indexOf(query) !== -1);



        if (textMatch) return true;



        var colVal = parseFloat(item.current_month_collection) || 0;

        var colStr = colVal.toString();

        var colFmt = (typeof fmt === 'function' ? fmt(colVal) : ('₹' + colVal)).toLowerCase();

        var cleanColFmt = colFmt.replace(/[₹,$\s]/g, '');



        var totalVal = parseFloat(item.total_price) || 0;

        var totalStr = totalVal.toString();

        var totalFmt = (typeof fmt === 'function' ? fmt(totalVal) : ('₹' + totalVal)).toLowerCase();

        var cleanTotalFmt = totalFmt.replace(/[₹,$\s]/g, '');



        var amountMatch = (colStr.indexOf(query) !== -1) ||

                          (colFmt.indexOf(query) !== -1) ||

                          (cleanQuery !== '' && cleanColFmt.indexOf(cleanQuery) !== -1) ||

                          (cleanQuery !== '' && colStr.indexOf(cleanQuery) !== -1) ||

                          (totalStr.indexOf(query) !== -1) ||

                          (totalFmt.indexOf(query) !== -1) ||

                          (cleanQuery !== '' && cleanTotalFmt.indexOf(cleanQuery) !== -1) ||

                          (cleanQuery !== '' && totalStr.indexOf(cleanQuery) !== -1);



        return amountMatch;



    });



    renderDaySalesTrackerTable(filtered, window.dstData.categories);



};



window.saveDstCategory = function(leadProductId, category) {



    var indicator = document.getElementById('daDstSaved_' + leadProductId);



    var url = '{{ url("/api/day-sales-tracker/update-category") }}';



    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';



    var headers = {



        'Accept': 'application/json',



        'Content-Type': 'application/json',



        'X-Requested-With': 'XMLHttpRequest',



        'X-CSRF-TOKEN': csrfToken



    };



    if (typeof API_TOKEN !== 'undefined' && API_TOKEN) {



        headers['Authorization'] = 'Bearer ' + API_TOKEN;



    }



    fetch(url, {



        method: 'POST',



        headers: headers,



        credentials: 'same-origin',



        body: JSON.stringify({



            lead_product_id: leadProductId,



            category: category



        })



    })



    .then(function(res) { return res.json(); })



    .then(function(res) {



        if (res.success) {



            var itm = (window.dstData.items || []).find(function(x) { return x.id === leadProductId; });



            if (itm) itm.category = category;



            if (indicator) {



                indicator.style.display = 'inline';



                setTimeout(function() { indicator.style.display = 'none'; }, 2000);



            }



        }



    })



    .catch(function(err) {



        console.error('Failed to save category:', err);



    });



};



window.saveDstSaleType = function(leadProductId, saleType) {



    var indicator = document.getElementById('daDstSaleTypeSaved_' + leadProductId);



    var url = '{{ url("/api/day-sales-tracker/update-sale-type") }}';



    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';



    var headers = {



        'Accept': 'application/json',



        'Content-Type': 'application/json',



        'X-Requested-With': 'XMLHttpRequest',



        'X-CSRF-TOKEN': csrfToken



    };



    if (typeof API_TOKEN !== 'undefined' && API_TOKEN) {



        headers['Authorization'] = 'Bearer ' + API_TOKEN;



    }



    fetch(url, {



        method: 'POST',



        headers: headers,



        credentials: 'same-origin',



        body: JSON.stringify({



            lead_product_id: leadProductId,



            sale_type: saleType



        })



    })



    .then(function(res) { return res.json(); })



    .then(function(res) {



        if (res.success) {



            var itm = (window.dstData.items || []).find(function(x) { return x.id === leadProductId; });



            if (itm) itm.sale_type = saleType;



            if (indicator) {



                indicator.style.display = 'inline';



                setTimeout(function() { indicator.style.display = 'none'; }, 2000);



            }



        }



    })



    .catch(function(err) {



        console.error('Failed to save sale type:', err);



    });



};



window.dstCategoriesList = [];



window.openAddCategoryModal = function(leadProductId) {



    window.dstTargetLeadProductId = leadProductId || null;



    var modal = document.getElementById('daDstAddCategoryModal');



    var input = document.getElementById('daDstNewCatInput');



    var err = document.getElementById('daDstCatError');



    var succ = document.getElementById('daDstCatSuccess');



    if (err) err.style.display = 'none';



    if (succ) succ.style.display = 'none';



    if (input) input.value = '';



    if (modal) {



        modal.style.display = 'flex';



        setTimeout(function() { if (input) input.focus(); }, 100);



    }



    loadDstCategories();



};



window.closeAddCategoryModal = function() {



    var modal = document.getElementById('daDstAddCategoryModal');



    if (modal) modal.style.display = 'none';



    window.dstTargetLeadProductId = null;



};



window.loadDstCategories = function() {



    var tbody = document.getElementById('daDstCatTableBody');



    if (tbody) {



        tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; padding:18px; color:#94a3b8;"><span class="spinner-border spinner-border-sm" role="status" style="margin-right:6px;"></span> Loading categories...</td></tr>';



    }



    var url = '{{ url("/api/day-sales-tracker/categories") }}';



    var headers = {



        'Accept': 'application/json',



        'X-Requested-With': 'XMLHttpRequest'



    };



    if (typeof API_TOKEN !== 'undefined' && API_TOKEN) {



        headers['Authorization'] = 'Bearer ' + API_TOKEN;



    }



    fetch(url, { headers: headers, credentials: 'same-origin' })



        .then(function(res) { return res.json(); })



        .then(function(res) {



            if (res.success) {



                window.dstCategoriesList = res.data || [];



                renderDstCategoriesList(window.dstCategoriesList);



                if (window.dstData) {



                    window.dstData.categories = window.dstCategoriesList.map(function(c) { return c.name; });



                }



            } else {



                if (tbody) tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; padding:18px; color:#e11d48;">Failed to load categories.</td></tr>';



            }



        })



        .catch(function(err) {



            if (tbody) tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; padding:18px; color:#e11d48;">Error: ' + escapeHtml(err.message || 'Unknown error') + '</td></tr>';



        });



};



window.renderDstCategoriesList = function(list) {



    var tbody = document.getElementById('daDstCatTableBody');



    var badge = document.getElementById('daDstCatCountBadge');



    if (badge) badge.textContent = (list || []).length;



    if (!tbody) return;



    if (!list || list.length === 0) {



        tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; padding:24px; color:#94a3b8;">No categories found. Add one above!</td></tr>';



        return;



    }



    var rowsHtml = list.map(function(c, idx) {



        var safeName = (c.name || '').replace(/'/g, "\\'");



        return '<tr id="daDstCatRow_' + c.id + '" style="border-bottom:1px solid #f1f5f9;">' +



            '<td style="padding:8px 12px; text-align:center; font-weight:700; color:#94a3b8; font-size:11px;">' + (idx + 1) + '</td>' +



            '<td style="padding:8px 12px;">' +



                '<span id="daDstCatText_' + c.id + '" style="font-weight:600; color:#1e293b; font-size:12px;">' + escapeHtml(c.name) + '</span>' +



                '<div id="daDstCatEditWrap_' + c.id + '" style="display:none; align-items:center; gap:6px;">' +



                    '<input type="text" id="daDstCatEditInput_' + c.id + '" value="' + escapeHtml(c.name) + '" class="form-control" style="height:30px; font-size:12px; padding:2px 8px; border-radius:6px; flex:1;" onkeydown="if(event.key===\'Enter\') saveEditDstCat(' + c.id + ')">' +



                    '<button type="button" onclick="saveEditDstCat(' + c.id + ')" style="background:#16a34a; color:#fff; border:none; border-radius:5px; padding:3px 8px; font-size:11px; font-weight:700; cursor:pointer;" title="Save">✓</button>' +



                    '<button type="button" onclick="cancelEditDstCat(' + c.id + ')" style="background:#64748b; color:#fff; border:none; border-radius:5px; padding:3px 8px; font-size:11px; font-weight:700; cursor:pointer;" title="Cancel">✕</button>' +



                '</div>' +



            '</td>' +



            '<td style="padding:8px 12px; text-align:right; white-space:nowrap;" id="daDstCatActionWrap_' + c.id + '">' +



                '<button type="button" onclick="startEditDstCat(' + c.id + ')" style="background:#f1f5f9; color:#0284c7; border:1px solid #cbd5e1; border-radius:6px; padding:3px 8px; font-size:11px; font-weight:700; cursor:pointer; margin-right:5px;" title="Edit Category">✎ Edit</button>' +



                '<button type="button" onclick="deleteDstCat(' + c.id + ', \'' + safeName + '\')" style="background:#fef2f2; color:#dc2626; border:1px solid #fecaca; border-radius:6px; padding:3px 8px; font-size:11px; font-weight:700; cursor:pointer;" title="Delete Category">🗑 Delete</button>' +



            '</td>' +



        '</tr>';



    }).join('');



    tbody.innerHTML = rowsHtml;



};



window.submitNewCategory = function() {



    var input = document.getElementById('daDstNewCatInput');



    var err = document.getElementById('daDstCatError');



    var succ = document.getElementById('daDstCatSuccess');



    var btn = document.getElementById('daDstSubmitCatBtn');



    var val = (input ? input.value : '').trim();



    if (err) err.style.display = 'none';



    if (succ) succ.style.display = 'none';



    if (!val) {



        if (err) { err.textContent = 'Please enter a category name.'; err.style.display = 'block'; }



        return;



    }



    if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }



    var url = '{{ url("/api/day-sales-tracker/categories") }}';



    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';



    var headers = {



        'Accept': 'application/json',



        'Content-Type': 'application/json',



        'X-Requested-With': 'XMLHttpRequest',



        'X-CSRF-TOKEN': csrfToken



    };



    if (typeof API_TOKEN !== 'undefined' && API_TOKEN) {



        headers['Authorization'] = 'Bearer ' + API_TOKEN;



    }



    fetch(url, {



        method: 'POST',



        headers: headers,



        credentials: 'same-origin',



        body: JSON.stringify({ name: val })



    })



    .then(function(res) { return res.json(); })



    .then(function(res) {



        if (btn) { btn.disabled = false; btn.textContent = '+ Add'; }



        if (res.success) {



            if (input) input.value = '';



            if (succ) {



                succ.textContent = 'Category added successfully!';



                succ.style.display = 'block';



                setTimeout(function() { if (succ) succ.style.display = 'none'; }, 2500);



            }



            window.dstCategoriesList = res.categories_list || [];



            renderDstCategoriesList(window.dstCategoriesList);



            if (window.dstData) {



                window.dstData.categories = res.categories || [];



                renderDaySalesTrackerTable(window.dstData.items, window.dstData.categories);



            }



            var targetId = window.dstTargetLeadProductId;



            if (targetId) {



                var selectEl = document.querySelector('.da-dst-cat-select[data-id="' + targetId + '"]');



                if (selectEl) {



                    selectEl.value = res.category;



                    saveDstCategory(targetId, res.category);



                }



            }



        } else {



            if (err) { err.textContent = res.message || 'Failed to save.'; err.style.display = 'block'; }



        }



    })



    .catch(function(e) {



        if (btn) { btn.disabled = false; btn.textContent = '+ Add'; }



        if (err) { err.textContent = e.message || 'Failed to save category.'; err.style.display = 'block'; }



    });



};



window.startEditDstCat = function(id) {



    var textEl = document.getElementById('daDstCatText_' + id);



    var editWrap = document.getElementById('daDstCatEditWrap_' + id);



    var actionWrap = document.getElementById('daDstCatActionWrap_' + id);



    var input = document.getElementById('daDstCatEditInput_' + id);



    if (textEl) textEl.style.display = 'none';



    if (actionWrap) actionWrap.style.display = 'none';



    if (editWrap) {



        editWrap.style.display = 'flex';



        if (input) {



            input.focus();



            input.select();



        }



    }



};



window.cancelEditDstCat = function(id) {



    var textEl = document.getElementById('daDstCatText_' + id);



    var editWrap = document.getElementById('daDstCatEditWrap_' + id);



    var actionWrap = document.getElementById('daDstCatActionWrap_' + id);



    if (editWrap) editWrap.style.display = 'none';



    if (textEl) textEl.style.display = 'inline';



    if (actionWrap) actionWrap.style.display = 'table-cell';



};



window.saveEditDstCat = function(id) {



    var input = document.getElementById('daDstCatEditInput_' + id);



    var val = (input ? input.value : '').trim();



    if (!val) {



        alert('Category name cannot be empty.');



        return;



    }



    var url = '{{ url("/api/day-sales-tracker/categories") }}/' + id + '/update';



    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';



    var headers = {



        'Accept': 'application/json',



        'Content-Type': 'application/json',



        'X-Requested-With': 'XMLHttpRequest',



        'X-CSRF-TOKEN': csrfToken



    };



    if (typeof API_TOKEN !== 'undefined' && API_TOKEN) {



        headers['Authorization'] = 'Bearer ' + API_TOKEN;



    }



    fetch(url, {



        method: 'POST',



        headers: headers,



        credentials: 'same-origin',



        body: JSON.stringify({ name: val })



    })



    .then(function(res) { return res.json(); })



    .then(function(res) {



        if (res.success) {



            window.dstCategoriesList = res.categories_list || [];



            renderDstCategoriesList(window.dstCategoriesList);



            if (window.dstData) {



                window.dstData.categories = res.categories || [];



                renderDaySalesTrackerTable(window.dstData.items, window.dstData.categories);



            }



        } else {



            alert(res.message || 'Failed to update category.');



        }



    })



    .catch(function(err) {



        alert(err.message || 'Error updating category.');



    });



};



window.deleteDstCat = function(id, name) {



    if (!confirm('Are you sure you want to delete category "' + name + '"?\nThis will remove it from the category list.')) {



        return;



    }



    var url = '{{ url("/api/day-sales-tracker/categories") }}/' + id + '/delete';



    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';



    var headers = {



        'Accept': 'application/json',



        'Content-Type': 'application/json',



        'X-Requested-With': 'XMLHttpRequest',



        'X-CSRF-TOKEN': csrfToken



    };



    if (typeof API_TOKEN !== 'undefined' && API_TOKEN) {



        headers['Authorization'] = 'Bearer ' + API_TOKEN;



    }



    fetch(url, {



        method: 'POST',



        headers: headers,



        credentials: 'same-origin'



    })



    .then(function(res) { return res.json(); })



    .then(function(res) {



        if (res.success) {



            window.dstCategoriesList = res.categories_list || [];



            renderDstCategoriesList(window.dstCategoriesList);



            if (window.dstData) {



                window.dstData.categories = res.categories || [];



                if (window.dstData.items) {



                    window.dstData.items.forEach(function(item) {



                        if (item.category === name) {



                            item.category = '';



                        }



                    });



                }



                renderDaySalesTrackerTable(window.dstData.items, window.dstData.categories);



            }



        } else {



            alert(res.message || 'Failed to delete category.');



        }



    })



    .catch(function(err) {



        alert(err.message || 'Error deleting category.');



    });



};



/* ── Day Sales Pivot Report Modal JS ── */



window.openDaySalesPivotReportModal = function() {



    var modal = document.getElementById('daDaySalesPivotReportModal');



    if (!modal) return;



    modal.style.display = 'flex';



    var fromPicker = document.getElementById('daDstFromDatePicker');



    var toPicker = document.getElementById('daDstToDatePicker');



    var fromVal = fromPicker ? fromPicker.value : '';



    var toVal = toPicker ? toPicker.value : '';



    if (fromVal || toVal) {



        loadDaySalesPivotReportData(null, fromVal, toVal);



    } else {



        var currentMonthStr = new Date().toISOString().slice(0, 7);



        loadDaySalesPivotReportData(currentMonthStr, null, null);



    }



};



window.closeDaySalesPivotReportModal = function() {



    var modal = document.getElementById('daDaySalesPivotReportModal');



    if (!modal) return;



    modal.style.display = 'none';



};



window.loadDaySalesPivotReportData = function(selectedMonth, dateFrom, dateTo) {



    var tbody = document.getElementById('daDstReportTableBody');



    var tfoot = document.getElementById('daDstReportTableFoot');



    var monthPicker = document.getElementById('daDstReportMonthPicker');



    if (tbody) {



        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:32px; color:#94a3b8;"><div style="display:inline-flex; align-items:center; gap:8px;"><svg class="spinning" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> <span>Loading report data...</span></div></td></tr>';



    }



    if (tfoot) tfoot.innerHTML = '';



    var url = '{{ url("/api/day-sales-tracker/report") }}';



    var params = [];



    if (dateFrom || dateTo) {



        if (dateFrom) params.push('date_from=' + encodeURIComponent(dateFrom));



        if (dateTo) params.push('date_to=' + encodeURIComponent(dateTo));



    } else if (selectedMonth) {



        params.push('month=' + encodeURIComponent(selectedMonth));



    }



    if (params.length > 0) {



        url += '?' + params.join('&');



    }



    var headers = { 'Accept': 'application/json' };



    if (typeof API_TOKEN !== 'undefined' && API_TOKEN) {



        headers['Authorization'] = 'Bearer ' + API_TOKEN;



    }



    fetch(url, { headers: headers, credentials: 'same-origin' })



        .then(function(res) { return res.json(); })



        .then(function(res) {



            if (!res.success) {



                if (tbody) tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:32px; color:#ef4444;">' + (res.message || 'Failed to load report.') + '</td></tr>';



                return;



            }



            var data = res.data || {};



            var items = data.items || [];



            var monthsList = data.months_list || [];



            window.dstReportCategoriesData = items;



            window.dstReportMonthLabel = data.date_label || data.formatted_month || 'Selected Period';



            var subtitleEl = document.getElementById('daDstReportSubtitle');



            if (subtitleEl) {



                subtitleEl.textContent = 'Converted products category pivot (' + (data.date_label || data.formatted_month) + ')';



            }



            if (monthPicker && monthsList.length > 0) {



                monthPicker.innerHTML = monthsList.map(function(m) {



                    return '<option value="' + m.value + '"' + (m.value === data.month ? ' selected' : '') + '>' + m.label + '</option>';



                }).join('');



            }



            var catCountEl = document.getElementById('daDstReportCatCount');



            var salesCountEl = document.getElementById('daDstReportSalesCount');



            var collectionValEl = document.getElementById('daDstReportCollectionVal');



            var dealValEl = document.getElementById('daDstReportDealVal');



            if (catCountEl) catCountEl.textContent = data.total_categories || 0;



            if (salesCountEl) salesCountEl.textContent = data.total_count || 0;



            if (collectionValEl) collectionValEl.textContent = fmt(data.total_collection || 0);



            if (dealValEl) dealValEl.textContent = fmt(data.total_value || 0);



            if (items.length === 0) {



                if (tbody) tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:32px; color:#94a3b8;">No converted sales found for ' + (data.date_label || data.formatted_month || 'selected period') + '.</td></tr>';



                return;



            }



            var rowsHtml = '';



            items.forEach(function(item, idx) {



                rowsHtml += '<tr onclick="openDaySalesCategoryDetailsModal(' + idx + ')" style="cursor:pointer;" title="Click to view detailed prospects for ' + (item.category || 'Unassigned') + '">' +



                    '<td style="text-align:center; font-weight:700; color:#94a3b8;">' + (idx + 1) + '</td>' +



                    '<td style="font-weight:700; color:#0284c7;">' +



                        '<div style="display:flex; align-items:center; justify-content:space-between;">' +



                            '<span>' + (item.category || 'Unassigned') + '</span>' +



                            '<span style="font-size:10px; font-weight:600; color:#0284c7; background:#e0f2fe; padding:2px 7px; border-radius:4px;">Details →</span>' +



                        '</div>' +



                    '</td>' +



                    '<td style="text-align:center;"><span style="display:inline-block; min-width:24px; padding:2px 8px; border-radius:12px; font-weight:800; font-size:12px; background:#dcfce7; color:#15803d;">' + item.count + '</span></td>' +



                    '<td style="text-align:right; font-weight:800; color:#92400e;">' + fmt(item.total_collection) + '</td>' +



                    '<td style="text-align:right; font-weight:700; color:#475569;">' + fmt(item.total_value) + '</td>' +



                '</tr>';



            });



            if (tbody) tbody.innerHTML = rowsHtml;



            if (tfoot) {



                tfoot.innerHTML = '<tr>' +



                    '<td colspan="2">Total (' + data.total_categories + ' Categories)</td>' +



                    '<td style="text-align:center; font-weight:800;">' + (data.total_count || 0) + '</td>' +



                    '<td style="text-align:right; font-weight:800; color:#92400e;">' + fmt(data.total_collection || 0) + '</td>' +



                    '<td style="text-align:right; font-weight:800;">' + fmt(data.total_value || 0) + '</td>' +



                '</tr>';



            }



        })



        .catch(function(err) {



            console.error('[Day Sales Report Error]', err);



            if (tbody) tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:32px; color:#ef4444;">Error loading report: ' + (err.message || 'Server error') + '</td></tr>';



        });



};



/* ── Day Sales Category Details Submodal JS ── */



var _currentCatDetailsItems = [];



window.openDaySalesCategoryDetailsModal = function(catIndex) {



    if (!window.dstReportCategoriesData || !window.dstReportCategoriesData[catIndex]) return;



    var catData = window.dstReportCategoriesData[catIndex];



    var modal = document.getElementById('daDaySalesCategoryDetailsModal');



    if (!modal) return;



    var titleEl = document.getElementById('daCategoryDetailsTitle');



    var monthBadgeEl = document.getElementById('daCategoryDetailsMonthBadge');



    var countEl = document.getElementById('daCategoryDetailsCount');



    var collectionEl = document.getElementById('daCategoryDetailsCollection');



    var valueEl = document.getElementById('daCategoryDetailsValue');



    var searchInput = document.getElementById('daCategoryDetailsSearch');



    if (titleEl) titleEl.textContent = (catData.category || 'Unassigned') + ' - Prospect Details';



    if (monthBadgeEl) monthBadgeEl.textContent = window.dstReportMonthLabel || 'Selected Month';



    if (countEl) countEl.textContent = catData.count || 0;



    if (collectionEl) collectionEl.textContent = fmt(catData.total_collection || 0);



    if (valueEl) valueEl.textContent = fmt(catData.total_value || 0);



    if (searchInput) searchInput.value = '';



    _currentCatDetailsItems = catData.items || [];



    renderCategoryDetailsTable(_currentCatDetailsItems);



    modal.style.display = 'flex';



};



window.closeDaySalesCategoryDetailsModal = function() {



    var modal = document.getElementById('daDaySalesCategoryDetailsModal');



    if (!modal) return;



    modal.style.display = 'none';



};



window.filterCategoryDetailsTable = function(q) {



    q = (q || '').trim().toLowerCase();



    if (!q) {



        renderCategoryDetailsTable(_currentCatDetailsItems);



        return;



    }



    var filtered = _currentCatDetailsItems.filter(function(item) {



        return (item.account_name || '').toLowerCase().includes(q)



            || (item.product_name || '').toLowerCase().includes(q)



            || (item.branch || '').toLowerCase().includes(q)



            || (item.team_leader || '').toLowerCase().includes(q)



            || (item.team_member || '').toLowerCase().includes(q)



            || (item.sale_type || '').toLowerCase().includes(q)



            || (item.date || '').toLowerCase().includes(q);



    });



    renderCategoryDetailsTable(filtered);



};



function renderCategoryDetailsTable(items) {



    var tbody = document.getElementById('daCategoryDetailsTableBody');



    var tfoot = document.getElementById('daCategoryDetailsTableFoot');



    if (!tbody) return;



    if (!items || items.length === 0) {



        tbody.innerHTML = '<tr><td colspan="11" style="text-align:center; padding:32px; color:#94a3b8;">No prospects found.</td></tr>';



        if (tfoot) tfoot.innerHTML = '';



        return;



    }



    var totalColl = 0;



    var totalVal = 0;



    var html = items.map(function(item, idx) {



        totalColl += (item.current_month_collection || 0);



        totalVal += (item.total_price || 0);



        return '<tr>' +



            '<td style="text-align:center; font-weight:700; color:#94a3b8;">' + (idx + 1) + '</td>' +



            '<td style="white-space:nowrap; color:#475569;">' + (item.date || '—') + '</td>' +



            '<td style="font-weight:700; color:#1e293b;">' + (item.account_name || 'N/A') + '</td>' +



            '<td><span class="da-pill" style="background:#e0f2fe; color:#0369a1; font-weight:700;">' + (item.product_name || 'Product') + '</span></td>' +



            '<td style="color:#475569;">' + (item.branch || '—') + '</td>' +



            '<td style="color:#475569;">' + (item.team_leader || '—') + '</td>' +



            '<td style="color:#475569;">' + (item.team_member || '—') + '</td>' +



            '<td><span class="da-pill" style="background:#f1f5f9; color:#475569;">' + (item.sale_type || '—') + '</span></td>' +



            '<td style="text-align:right; font-weight:800; color:#166534;">' + fmt(item.current_month_collection) + '</td>' +



            '<td style="text-align:right; font-weight:700; color:#0f172a;">' + fmt(item.total_price) + '</td>' +



            '<td style="text-align:center;"><a href="' + (item.lead_url || '#') + '" target="_blank" class="btn btn-xs btn-outline-primary" style="font-size:11px; padding:2px 8px; border-radius:6px;">View →</a></td>' +



        '</tr>';



    }).join('');



    tbody.innerHTML = html;



    if (tfoot) {



        tfoot.innerHTML = '<tr>' +



            '<td colspan="8">Total (' + items.length + ' Prospects)</td>' +



            '<td style="text-align:right; font-weight:800; color:#166534;">' + fmt(totalColl) + '</td>' +



            '<td style="text-align:right; font-weight:800;">' + fmt(totalVal) + '</td>' +



            '<td></td>' +



        '</tr>';



    }



}



/* ── Trend Analysis Modal JS ── */



window.openTrendAnalysisModal = function() {



    if (typeof USER_ROLE_TYPE !== 'undefined' && USER_ROLE_TYPE !== 'company_admin') {



        return;



    }



    var modal = document.getElementById('daTrendAnalysisModal');



    if (!modal) return;



    modal.style.display = 'flex';



    var currentYear = new Date().getFullYear();



    var yearPicker = document.getElementById('daTrendYearPicker');



    if (yearPicker && yearPicker.options.length === 0) {



        var yearsHtml = '';



        for (var y = currentYear; y >= currentYear - 4; y--) {



            yearsHtml += '<option value="' + y + '"' + (y === currentYear ? ' selected' : '') + '>' + y + '</option>';



        }



        yearPicker.innerHTML = yearsHtml;



    }



    loadTrendAnalysisData();



};



window.closeTrendAnalysisModal = function() {



    var modal = document.getElementById('daTrendAnalysisModal');



    if (!modal) return;



    modal.style.display = 'none';



};



window.loadTrendAnalysisData = function() {



    var tbody = document.getElementById('daTrendTableBody');



    var tfoot = document.getElementById('daTrendTableFoot');



    var yearPicker = document.getElementById('daTrendYearPicker');



    var modePicker = document.getElementById('daTrendModePicker');



    var selectedYear = yearPicker ? yearPicker.value : new Date().getFullYear();



    var selectedMode = modePicker ? modePicker.value : 'financial';



    if (tbody) {



        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:32px; color:#94a3b8;"><div style="display:inline-flex; align-items:center; gap:8px;"><svg class="spinning" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> <span>Loading quarterly trend analysis...</span></div></td></tr>';



    }



    if (tfoot) tfoot.innerHTML = '';



    var url = '{{ url("/api/day-sales-tracker/trend-analysis") }}?year=' + encodeURIComponent(selectedYear) + '&mode=' + encodeURIComponent(selectedMode);



    var headers = { 'Accept': 'application/json' };



    if (typeof API_TOKEN !== 'undefined' && API_TOKEN) {



        headers['Authorization'] = 'Bearer ' + API_TOKEN;



    }



    fetch(url, { headers: headers, credentials: 'same-origin' })



        .then(function(res) { return res.json(); })



        .then(function(res) {



            if (!res.success) {



                if (tbody) tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:32px; color:#ef4444;">' + (res.message || 'Failed to load trend analysis.') + '</td></tr>';



                return;



            }



            var data = res.data || {};



            var branches = data.branches || [];



            var totals = data.totals || {};



            var qLabels = data.quarter_labels || {};



            if (qLabels.q1) document.getElementById('daThQ1').textContent = qLabels.q1;



            if (qLabels.q2) document.getElementById('daThQ2').textContent = qLabels.q2;



            if (qLabels.q3) document.getElementById('daThQ3').textContent = qLabels.q3;



            if (qLabels.q4) document.getElementById('daThQ4').textContent = qLabels.q4;



            var totalValEl = document.getElementById('daTrendTotalVal');



            var yoyValEl = document.getElementById('daTrendYoyVal');



            var bestQEl = document.getElementById('daTrendBestQ');



            var topBranchEl = document.getElementById('daTrendTopBranch');



            if (totalValEl) totalValEl.textContent = fmt(totals.total || 0);



            if (yoyValEl) {



                var yoy = totals.yoy_growth || 0;



                yoyValEl.textContent = (yoy > 0 ? '+' : '') + yoy + '%';



                yoyValEl.style.color = yoy >= 0 ? '#166534' : '#b91c1c';



            }



            if (bestQEl) bestQEl.textContent = totals.best_quarter || 'Q1';



            if (topBranchEl) topBranchEl.textContent = totals.top_branch || 'N/A';



            if (branches.length === 0) {



                if (tbody) tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:32px; color:#94a3b8;">No trend data available.</td></tr>';



                return;



            }



            var rowsHtml = '';



            branches.forEach(function(b, idx) {



                var growth = b.yoy_growth || 0;



                var growthColor = growth >= 0 ? '#16a34a' : '#dc2626';



                var growthSign = growth > 0 ? '+' : '';



                rowsHtml += '<tr>' +



                    '<td style="text-align:center; font-weight:700; color:#94a3b8;">' + (idx + 1) + '</td>' +



                    '<td style="font-weight:700; color:#1e293b;">' + b.branch_name + '</td>' +



                    '<td style="text-align:right; color:#334155;">' + fmt(b.q1) + '</td>' +



                    '<td style="text-align:right; color:#334155;">' + fmt(b.q2) + '</td>' +



                    '<td style="text-align:right; color:#334155;">' + fmt(b.q3) + '</td>' +



                    '<td style="text-align:right; color:#334155;">' + fmt(b.q4) + '</td>' +



                    '<td style="text-align:right; font-weight:800; color:#0f172a; background:#f8fafc;">' + fmt(b.total) + '</td>' +



                    '<td style="text-align:right; font-weight:800; color:' + growthColor + ';">' + growthSign + growth + '%</td>' +



                '</tr>';



            });



            if (tbody) tbody.innerHTML = rowsHtml;



            if (tfoot) {



                var overallYoySign = totals.yoy_growth > 0 ? '+' : '';



                var overallYoyColor = totals.yoy_growth >= 0 ? '#16a34a' : '#dc2626';



                tfoot.innerHTML = '<tr>' +



                    '<td colspan="2">Total (' + branches.length + ' Branches)</td>' +



                    '<td style="text-align:right; font-weight:800;">' + fmt(totals.q1 || 0) + '</td>' +



                    '<td style="text-align:right; font-weight:800;">' + fmt(totals.q2 || 0) + '</td>' +



                    '<td style="text-align:right; font-weight:800;">' + fmt(totals.q3 || 0) + '</td>' +



                    '<td style="text-align:right; font-weight:800;">' + fmt(totals.q4 || 0) + '</td>' +



                    '<td style="text-align:right; font-weight:800; color:#0284c7; background:#f1f5f9;">' + fmt(totals.total || 0) + '</td>' +



                    '<td style="text-align:right; font-weight:800; color:' + overallYoyColor + ';">' + overallYoySign + (totals.yoy_growth || 0) + '%</td>' +



                '</tr>';



            }



        })



        .catch(function(err) {



            console.error('[Trend Analysis Error]', err);



            if (tbody) tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:32px; color:#ef4444;">Error loading trend analysis: ' + (err.message || 'Server error') + '</td></tr>';



        });



};



/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•



   ACTIVE BRANCHES TABS & COMPARISON LOGIC



â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */



var currentBranchTab = 'all';



var activeBranchesList = [];



window.switchBranchTab = function(tab) {



    currentBranchTab = tab;



    var tabMap = {



        'all': 'daBranchTabAll',



        'ho': 'daBranchTabHo',



        'coco': 'daBranchTabCoco',



        'non_coco': 'daBranchTabNonCoco',



        'compare': 'daBranchTabCompare'



    };



    Object.keys(tabMap).forEach(function(t) {



        var btn = document.getElementById(tabMap[t]);



        if (btn) {



            if (t === tab) btn.classList.add('active');



            else btn.classList.remove('active');



        }



    });



    var tableWrap = document.getElementById('daModalBranchTableWrap');



    var compareWrap = document.getElementById('daModalBranchCompareWrap');



    if (tab === 'compare') {



        if (tableWrap) tableWrap.style.display = 'none';



        if (compareWrap) compareWrap.style.display = 'flex';



        renderBranchComparison();



    } else {



        if (compareWrap) compareWrap.style.display = 'none';



        if (tableWrap) tableWrap.style.display = 'block';



        renderActiveBranchesTable(tab);



    }



};



function renderActiveBranchesTable(filterType) {



    var tbody = document.getElementById('daModalBranchesTableBody');



    var tfoot = document.getElementById('daModalBranchesTableFoot');



    if (!tbody) return;



    var branchList = (window.activeBranchesList && window.activeBranchesList.length)
        ? window.activeBranchesList
        : ((window.currentProspectsMetrics && window.currentProspectsMetrics.activeBranches)
            ? window.currentProspectsMetrics.activeBranches
            : (typeof activeBranchesList !== 'undefined' ? activeBranchesList : []));

    var filtered = branchList;

    if (filterType === 'ho') {
        filtered = branchList.filter(function(b) {
            return b.is_default;
        });
    } else if (filterType === 'coco') {
        filtered = branchList.filter(function(b) {
            return !b.is_default && (b.branch_type || '').toUpperCase() === 'COCO';
        });
    } else if (filterType === 'non_coco') {
        filtered = branchList.filter(function(b) {
            return !b.is_default && (b.branch_type || '').toUpperCase() !== 'COCO';
        });
    }

    if (filtered.length === 0) {
        var catLabel = filterType === 'ho' ? 'HO (Head Office)' : (filterType === 'coco' ? 'COCO' : (filterType === 'non_coco' ? 'NON COCO' : 'selected category'));
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:24px; color:#94a3b8;">No branches found for ' + catLabel + '.</td></tr>';
        if (tfoot) tfoot.innerHTML = '';
        return;
    }

    var rowsHtml = '';
    var totalProspectsSum = 0;
    var totalDealSum = 0;
    var totalExpSum = 0;
    var totalNstCountSum = 0;
    var totalNstExpSum = 0;
    var totalCstCountSum = 0;
    var totalCstExpSum = 0;

    filtered.forEach(function(b) {
        var nstCount = parseInt(b.nst_count) || 0;
        var nstExp   = parseFloat(b.nst_exp) || 0;
        var cstCount = parseInt(b.cst_count) || 0;
        var cstExp   = parseFloat(b.cst_exp) || 0;
        var nstDeal  = parseFloat(b.nst_deal) || 0;
        var cstDeal  = parseFloat(b.cst_deal) || 0;
        var pCount   = parseInt(b.prospect_count) || (nstCount + cstCount);
        var dVal     = parseFloat(b.deal_value) || (nstDeal + cstDeal);
        var eVal     = parseFloat(b.expected_value) || (nstExp + cstExp);

        totalNstCountSum += nstCount;
        totalNstExpSum   += nstExp;
        totalCstCountSum += cstCount;
        totalCstExpSum   += cstExp;
        totalProspectsSum += pCount;
        totalDealSum     += dVal;
        totalExpSum      += eVal;

        var badgesHtml = '';
        if (b.is_default) {
            badgesHtml += ' <span style="font-size:10px; font-weight:700; background:#e0e7ff; color:#4338ca; padding:1px 6px; border-radius:4px; margin-left:4px;">HO</span>';
        }
        if (b.branch_type) {
            var typeBg = b.branch_type === 'COCO' ? '#f3e8ff' : '#e0f2fe';
            var typeColor = b.branch_type === 'COCO' ? '#7e22ce' : '#0369a1';
            badgesHtml += ' <span style="font-size:10px; font-weight:700; background:' + typeBg + '; color:' + typeColor + '; padding:1px 6px; border-radius:4px; margin-left:4px;">' + b.branch_type + '</span>';
        }

        var safeName = (b.name ? b.name.replace(/'/g, "\\'") : '');
        var clickAction = 'openBranchHotLeadsModal(' + b.id + ', \'' + safeName + '\')';

        rowsHtml += '<tr onclick="' + clickAction + '" style="cursor:pointer;" title="Click to view hot prospects for ' + (b.name || '') + '">' +
            '<td>' +
                '<div style="font-weight:700; color:var(--da-text); display:flex; align-items:center; flex-wrap:wrap; gap:4px;">' +
                    '<span style="color:var(--da-orange); text-decoration:underline; text-underline-offset:2px;">' + (b.name || 'Unnamed Branch') + '</span>' +
                    badgesHtml +
                '</div>' +
                (b.code ? '<div style="font-size:10px; color:#94a3b8;">' + b.code + '</div>' : '') +
            '</td>' +
            '<td style="text-align:center; background:#f8fafc;">' +
                '<span style="display:inline-block; min-width:24px; padding:2px 8px; border-radius:12px; font-weight:800; font-size:12px; background:' + (nstCount > 0 ? '#e0e7ff; color:#3730a3;' : '#f1f5f9; color:#94a3b8;') + '">' +
                    nstCount +
                '</span>' +
            '</td>' +
            '<td style="text-align:right; font-weight:700; color:' + (nstExp > 0 ? '#4338ca' : '#94a3b8') + '; background:#f8fafc; border-right:1px solid #e2e8f0;">' +
                fmt(nstExp) +
            '</td>' +
            '<td style="text-align:center; background:#f0fdf4;">' +
                '<span style="display:inline-block; min-width:24px; padding:2px 8px; border-radius:12px; font-weight:800; font-size:12px; background:' + (cstCount > 0 ? '#ccfbf1; color:#115e59;' : '#f1f5f9; color:#94a3b8;') + '">' +
                    cstCount +
                '</span>' +
            '</td>' +
            '<td style="text-align:right; font-weight:700; color:' + (cstExp > 0 ? '#047857' : '#94a3b8') + '; background:#f0fdf4; border-right:1px solid #e2e8f0;">' +
                fmt(cstExp) +
            '</td>' +
            '<td style="text-align:center; font-weight:800;">' +
                '<span style="display:inline-block; min-width:24px; padding:2px 8px; border-radius:12px; font-weight:800; font-size:12px; background:' + (pCount > 0 ? '#fee2e2; color:#b91c1c;' : '#f1f5f9; color:#64748b;') + '">' +
                    pCount +
                '</span>' +
            '</td>' +
            '<td style="text-align:right; font-weight:700; color:' + (dVal > 0 ? 'var(--da-text)' : '#94a3b8') + ';">' +
                fmt(dVal) +
            '</td>' +
            '<td style="text-align:right; font-weight:800; color:' + (eVal > 0 ? '#059669' : '#94a3b8') + ';">' +
                fmt(eVal) +
            '</td>' +
        '</tr>';
    });

    tbody.innerHTML = rowsHtml;

    if (tfoot) {
        var label = filterType === 'ho' ? 'HO (Head Office)' : (filterType === 'coco' ? 'COCO Branches' : (filterType === 'non_coco' ? 'NON COCO Branches' : 'All Branches'));
        tfoot.innerHTML = '<tr style="font-weight:800; background:#f1f5f9; border-top:2px solid #cbd5e1;">' +
            '<td style="padding:10px 12px;">Total (' + filtered.length + ' ' + label + ')</td>' +
            '<td style="padding:10px; text-align:center; color:#3730a3; background:#eef2ff;">' + totalNstCountSum + '</td>' +
            '<td style="padding:10px; text-align:right; color:#3730a3; background:#eef2ff; border-right:1px solid #cbd5e1;">' + fmt(totalNstExpSum) + '</td>' +
            '<td style="padding:10px; text-align:center; color:#115e59; background:#f0fdf4;">' + totalCstCountSum + '</td>' +
            '<td style="padding:10px; text-align:right; color:#115e59; background:#f0fdf4; border-right:1px solid #cbd5e1;">' + fmt(totalCstExpSum) + '</td>' +
            '<td style="padding:10px; text-align:center; color:#0f172a;">' + totalProspectsSum + '</td>' +
            '<td style="padding:10px; text-align:right; color:#0f172a;">' + fmt(totalDealSum) + '</td>' +
            '<td style="padding:10px; text-align:right; color:#059669;">' + fmt(totalExpSum) + '</td>' +
        '</tr>';
    }
}

function renderBranchComparison() {
    var compareWrap = document.getElementById('daModalBranchCompareWrap');
    if (!compareWrap) return;

    var branchList = (window.activeBranchesList && window.activeBranchesList.length)
        ? window.activeBranchesList
        : ((window.currentProspectsMetrics && window.currentProspectsMetrics.activeBranches)
            ? window.currentProspectsMetrics.activeBranches
            : (typeof activeBranchesList !== 'undefined' ? activeBranchesList : []));

    var hoList = branchList.filter(function(b) { return b.is_default; });
    var cocoList = branchList.filter(function(b) { return !b.is_default && (b.branch_type || '').toUpperCase() === 'COCO'; });
    var nonCocoList = branchList.filter(function(b) { return !b.is_default && (b.branch_type || '').toUpperCase() !== 'COCO'; });

    var hoP = 0, hoD = 0, hoE = 0, hoNstP = 0, hoNstD = 0, hoNstE = 0, hoCstP = 0, hoCstD = 0, hoCstE = 0;
    hoList.forEach(function(b) {
        hoP += parseInt(b.prospect_count) || 0;
        hoD += parseFloat(b.deal_value) || 0;
        hoE += parseFloat(b.expected_value) || 0;
        hoNstP += parseInt(b.nst_count) || 0;
        hoNstD += parseFloat(b.nst_deal) || 0;
        hoNstE += parseFloat(b.nst_exp) || 0;
        hoCstP += parseInt(b.cst_count) || 0;
        hoCstD += parseFloat(b.cst_deal) || 0;
        hoCstE += parseFloat(b.cst_exp) || 0;
    });

    var cocoP = 0, cocoD = 0, cocoE = 0, cocoNstP = 0, cocoNstD = 0, cocoNstE = 0, cocoCstP = 0, cocoCstD = 0, cocoCstE = 0;
    cocoList.forEach(function(b) {
        cocoP += parseInt(b.prospect_count) || 0;
        cocoD += parseFloat(b.deal_value) || 0;
        cocoE += parseFloat(b.expected_value) || 0;
        cocoNstP += parseInt(b.nst_count) || 0;
        cocoNstD += parseFloat(b.nst_deal) || 0;
        cocoNstE += parseFloat(b.nst_exp) || 0;
        cocoCstP += parseInt(b.cst_count) || 0;
        cocoCstD += parseFloat(b.cst_deal) || 0;
        cocoCstE += parseFloat(b.cst_exp) || 0;
    });

    var nonCocoP = 0, nonCocoD = 0, nonCocoE = 0, nonCocoNstP = 0, nonCocoNstD = 0, nonCocoNstE = 0, nonCocoCstP = 0, nonCocoCstD = 0, nonCocoCstE = 0;
    nonCocoList.forEach(function(b) {
        nonCocoP += parseInt(b.prospect_count) || 0;
        nonCocoD += parseFloat(b.deal_value) || 0;
        nonCocoE += parseFloat(b.expected_value) || 0;
        nonCocoNstP += parseInt(b.nst_count) || 0;
        nonCocoNstD += parseFloat(b.nst_deal) || 0;
        nonCocoNstE += parseFloat(b.nst_exp) || 0;
        nonCocoCstP += parseInt(b.cst_count) || 0;
        nonCocoCstD += parseFloat(b.cst_deal) || 0;
        nonCocoCstE += parseFloat(b.cst_exp) || 0;
    });

    var totalBranches = hoList.length + cocoList.length + nonCocoList.length;
    var totalP = hoP + cocoP + nonCocoP;
    var totalD = hoD + cocoD + nonCocoD;
    var totalE = hoE + cocoE + nonCocoE;
    var totalNstP = hoNstP + cocoNstP + nonCocoNstP;
    var totalNstD = hoNstD + cocoNstD + nonCocoNstD;
    var totalNstE = hoNstE + cocoNstE + nonCocoNstE;
    var totalCstP = hoCstP + cocoCstP + nonCocoCstP;
    var totalCstD = hoCstD + cocoCstD + nonCocoCstD;
    var totalCstE = hoCstE + cocoCstE + nonCocoCstE;

    var hoAvgDeal = hoList.length > 0 ? (hoD / hoList.length) : 0;
    var cocoAvgDeal = cocoList.length > 0 ? (cocoD / cocoList.length) : 0;
    var nonCocoAvgDeal = nonCocoList.length > 0 ? (nonCocoD / nonCocoList.length) : 0;
    var overallAvgDeal = totalBranches > 0 ? (totalD / totalBranches) : 0;

    var hoAvgP = hoList.length > 0 ? (hoP / hoList.length).toFixed(1) : '0';
    var cocoAvgP = cocoList.length > 0 ? (cocoP / cocoList.length).toFixed(1) : '0';
    var nonCocoAvgP = nonCocoList.length > 0 ? (nonCocoP / nonCocoList.length).toFixed(1) : '0';
    var overallAvgP = totalBranches > 0 ? (totalP / totalBranches).toFixed(1) : '0';

    var hoShare = totalD > 0 ? ((hoD / totalD) * 100).toFixed(1) + '%' : '0%';
    var cocoShare = totalD > 0 ? ((cocoD / totalD) * 100).toFixed(1) + '%' : '0%';
    var nonCocoShare = totalD > 0 ? ((nonCocoD / totalD) * 100).toFixed(1) + '%' : '0%';

    var rows = [
        { metric: 'Active Branches Count', ho: hoList.length, coco: cocoList.length, nonCoco: nonCocoList.length, total: totalBranches, isBold: true },
        { metric: 'Hot Prospects Count (Total)', ho: hoP, coco: cocoP, nonCoco: nonCocoP, total: totalP, isBold: true },
        { metric: '↳ NST Hot Prospects', ho: hoNstP, coco: cocoNstP, nonCoco: nonCocoNstP, total: totalNstP, isSub: true, subColor: '#4f46e5' },
        { metric: '↳ CST Prospects (Renewal & Dev)', ho: hoCstP, coco: cocoCstP, nonCoco: nonCocoCstP, total: totalCstP, isSub: true, subColor: '#0d9488' },
        { metric: 'Total Deal Value', ho: fmt(hoD), coco: fmt(cocoD), nonCoco: fmt(nonCocoD), total: fmt(totalD), isBold: true },
        { metric: '↳ NST Deal Value', ho: fmt(hoNstD), coco: fmt(cocoNstD), nonCoco: fmt(nonCocoNstD), total: fmt(totalNstD), isSub: true, subColor: '#4f46e5' },
        { metric: '↳ CST Deal Value', ho: fmt(hoCstD), coco: fmt(cocoCstD), nonCoco: fmt(nonCocoCstD), total: fmt(totalCstD), isSub: true, subColor: '#0d9488' },
        { metric: 'Expected Collection Value', ho: fmt(hoE), coco: fmt(cocoE), nonCoco: fmt(nonCocoE), total: fmt(totalE), isGreen: true },
        { metric: '↳ NST Expected Collection', ho: fmt(hoNstE), coco: fmt(cocoNstE), nonCoco: fmt(nonCocoNstE), total: fmt(totalNstE), isSub: true, subColor: '#4f46e5' },
        { metric: '↳ CST Expected Collection', ho: fmt(hoCstE), coco: fmt(cocoCstE), nonCoco: fmt(nonCocoCstE), total: fmt(totalCstE), isSub: true, subColor: '#0d9488' },
        { metric: 'Avg Deal Value per Branch', ho: fmt(hoAvgDeal), coco: fmt(cocoAvgDeal), nonCoco: fmt(nonCocoAvgDeal), total: fmt(overallAvgDeal) },
        { metric: 'Avg Prospects per Branch', ho: hoAvgP, coco: cocoAvgP, nonCoco: nonCocoAvgP, total: overallAvgP },
        { metric: '% Contribution to Deal Value', ho: hoShare, coco: cocoShare, nonCoco: nonCocoShare, total: '100%' }
    ];

    var tableRowsHtml = rows.map(function(r) {
        var indentStyle = r.isSub ? 'padding-left: 24px; font-size:12px; font-weight:600; color:#475569;' : (r.isBold ? 'font-weight:700; color:#1e293b;' : 'color:#334155;');
        var colorHo = r.isGreen ? 'color:#059669; font-weight:800;' : (r.isSub ? 'color:' + r.subColor + '; font-weight:600;' : (r.isBold ? 'font-weight:700; color:#4f46e5;' : ''));
        var colorCoco = r.isGreen ? 'color:#059669; font-weight:800;' : (r.isSub ? 'color:' + r.subColor + '; font-weight:600;' : (r.isBold ? 'font-weight:700; color:#7e22ce;' : ''));
        var colorNonCoco = r.isGreen ? 'color:#059669; font-weight:800;' : (r.isSub ? 'color:' + r.subColor + '; font-weight:600;' : (r.isBold ? 'font-weight:700; color:#0284c7;' : ''));
        var colorTotal = r.isGreen ? 'color:#059669; font-weight:800;' : (r.isSub ? 'color:' + r.subColor + '; font-weight:700;' : (r.isBold ? 'font-weight:800;' : 'font-weight:600;'));

        return '<tr style="' + (r.isSub ? 'background:rgba(248,250,252,0.7);' : '') + '">' +
            '<td style="' + indentStyle + ' padding:8px 10px;">' + r.metric + '</td>' +
            '<td style="text-align:right; padding:8px 10px; ' + colorHo + '">' + r.ho + '</td>' +
            '<td style="text-align:right; padding:8px 10px; ' + colorCoco + '">' + r.coco + '</td>' +
            '<td style="text-align:right; padding:8px 10px; ' + colorNonCoco + '">' + r.nonCoco + '</td>' +
            '<td style="text-align:right; padding:8px 10px; background:#f8fafc; ' + colorTotal + '">' + r.total + '</td>' +
        '</tr>';
    }).join('');

    var cardsHtml = 
        '<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px; margin-bottom:14px;">' +
            '<div style="background:#ffffff; border:1px solid #e0e7ff; border-radius:10px; padding:12px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">' +
                '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">' +
                    '<span style="font-weight:800; font-size:13px; color:#3730a3;">Head Office (HO)</span>' +
                    '<span style="font-size:10px; font-weight:700; background:#e0e7ff; color:#4338ca; padding:2px 7px; border-radius:12px;">' + hoList.length + ' Branch</span>' +
                '</div>' +
                '<div style="display:flex; justify-content:space-between; margin-bottom:4px; font-size:12px;">' +
                    '<span style="color:#64748b;">Hot Prospects:</span>' +
                    '<span style="font-weight:800; color:#1e293b;">' + hoP + '</span>' +
                '</div>' +
                '<div style="display:flex; justify-content:space-between; margin-bottom:4px; font-size:12px;">' +
                    '<span style="color:#64748b;">Total Deal Value:</span>' +
                    '<span style="font-weight:700; color:#4338ca;">' + fmt(hoD) + '</span>' +
                '</div>' +
                '<div style="display:flex; justify-content:space-between; font-size:12px;">' +
                    '<span style="color:#64748b;">Expected Value:</span>' +
                    '<span style="font-weight:800; color:#059669;">' + fmt(hoE) + '</span>' +
                '</div>' +
                '<div style="margin-top:8px; padding-top:6px; border-top:1px dashed #e2e8f0; font-size:10px; color:#64748b; display:flex; justify-content:space-between;">' +
                    '<span>NST: <strong>' + hoNstP + '</strong> (' + fmt(hoNstD) + ')</span>' +
                    '<span>CST: <strong>' + hoCstP + '</strong> (' + fmt(hoCstD) + ')</span>' +
                '</div>' +
            '</div>' +

            '<div style="background:#ffffff; border:1px solid #f3e8ff; border-radius:10px; padding:12px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">' +
                '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">' +
                    '<span style="font-weight:800; font-size:13px; color:#6b21a8;">COCO Branches</span>' +
                    '<span style="font-size:10px; font-weight:700; background:#f3e8ff; color:#7e22ce; padding:2px 7px; border-radius:12px;">' + cocoList.length + ' Branches</span>' +
                '</div>' +
                '<div style="display:flex; justify-content:space-between; margin-bottom:4px; font-size:12px;">' +
                    '<span style="color:#64748b;">Hot Prospects:</span>' +
                    '<span style="font-weight:800; color:#1e293b;">' + cocoP + '</span>' +
                '</div>' +
                '<div style="display:flex; justify-content:space-between; margin-bottom:4px; font-size:12px;">' +
                    '<span style="color:#64748b;">Total Deal Value:</span>' +
                    '<span style="font-weight:700; color:#7e22ce;">' + fmt(cocoD) + '</span>' +
                '</div>' +
                '<div style="display:flex; justify-content:space-between; font-size:12px;">' +
                    '<span style="color:#64748b;">Expected Value:</span>' +
                    '<span style="font-weight:800; color:#059669;">' + fmt(cocoE) + '</span>' +
                '</div>' +
                '<div style="margin-top:8px; padding-top:6px; border-top:1px dashed #e2e8f0; font-size:10px; color:#64748b; display:flex; justify-content:space-between;">' +
                    '<span>NST: <strong>' + cocoNstP + '</strong> (' + fmt(cocoNstD) + ')</span>' +
                    '<span>CST: <strong>' + cocoCstP + '</strong> (' + fmt(cocoCstD) + ')</span>' +
                '</div>' +
            '</div>' +

            '<div style="background:#ffffff; border:1px solid #e0f2fe; border-radius:10px; padding:12px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">' +
                '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">' +
                    '<span style="font-weight:800; font-size:13px; color:#075985;">NON COCO Branches</span>' +
                    '<span style="font-size:10px; font-weight:700; background:#e0f2fe; color:#0369a1; padding:2px 7px; border-radius:12px;">' + nonCocoList.length + ' Branches</span>' +
                '</div>' +
                '<div style="display:flex; justify-content:space-between; margin-bottom:4px; font-size:12px;">' +
                    '<span style="color:#64748b;">Hot Prospects:</span>' +
                    '<span style="font-weight:800; color:#1e293b;">' + nonCocoP + '</span>' +
                '</div>' +
                '<div style="display:flex; justify-content:space-between; margin-bottom:4px; font-size:12px;">' +
                    '<span style="color:#64748b;">Total Deal Value:</span>' +
                    '<span style="font-weight:700; color:#0369a1;">' + fmt(nonCocoD) + '</span>' +
                '</div>' +
                '<div style="display:flex; justify-content:space-between; font-size:12px;">' +
                    '<span style="color:#64748b;">Expected Value:</span>' +
                    '<span style="font-weight:800; color:#059669;">' + fmt(nonCocoE) + '</span>' +
                '</div>' +
                '<div style="margin-top:8px; padding-top:6px; border-top:1px dashed #e2e8f0; font-size:10px; color:#64748b; display:flex; justify-content:space-between;">' +
                    '<span>NST: <strong>' + nonCocoNstP + '</strong> (' + fmt(nonCocoNstD) + ')</span>' +
                    '<span>CST: <strong>' + nonCocoCstP + '</strong> (' + fmt(nonCocoCstD) + ')</span>' +
                '</div>' +
            '</div>' +
        '</div>';

    var tableHtml = 
        '<div style="overflow-x:auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:10px;">' +
            '<table class="table table-sm" style="width:100%; border-collapse:collapse; font-size:12px; margin:0;">' +
                '<thead>' +
                    '<tr style="background:#f8fafc; font-size:11px; color:#475569; border-bottom:1px solid #e2e8f0;">' +
                        '<th style="padding:10px 12px; text-align:left;">Metric Breakdown</th>' +
                        '<th style="padding:10px 12px; text-align:right;">HO</th>' +
                        '<th style="padding:10px 12px; text-align:right;">COCO</th>' +
                        '<th style="padding:10px 12px; text-align:right;">NON COCO</th>' +
                        '<th style="padding:10px 12px; text-align:right; font-weight:800; background:#f1f5f9;">Total</th>' +
                    '</tr>' +
                '</thead>' +
                '<tbody>' + tableRowsHtml + '</tbody>' +
            '</table>' +
        '</div>';

    compareWrap.innerHTML = cardsHtml + tableHtml;
}



/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•



   BRANCH HOT LEADS & PIVOT VIEWS (FULL, PRODUCT, EXECUTIVE)



â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */



var currentLoadedLeads = [];



var currentSubmodalTab = 'full';



var currentSubmodalSearch = '';



window.switchPivotTab = function(tab) {



    currentSubmodalTab = tab;



    ['full', 'branch', 'product', 'executive'].forEach(function(t) {



        var btnId = t === 'full' ? 'daSubmodalTabFull' : (t === 'branch' ? 'daSubmodalTabBranch' : (t === 'product' ? 'daSubmodalTabProduct' : 'daSubmodalTabExecutive'));



        var wrapId = t === 'full' ? 'daSubmodalWrapFull' : (t === 'branch' ? 'daSubmodalWrapBranch' : (t === 'product' ? 'daSubmodalWrapProduct' : 'daSubmodalWrapExecutive'));



        var btn = document.getElementById(btnId);



        var wrap = document.getElementById(wrapId);



        if (btn) {



            if (t === tab) btn.classList.add('active');



            else btn.classList.remove('active');



        }



        if (wrap) {



            wrap.style.display = (t === tab) ? 'block' : 'none';



        }



    });



    filterSubmodalViews();



};



window.onSubmodalSearchChange = function(val) {



    currentSubmodalSearch = (val || '').toLowerCase().trim();



    filterSubmodalViews();



};



window.filterFullByItem = function(val) {



    var searchInput = document.getElementById('daSubmodalSearch');



    if (searchInput) searchInput.value = val;



    currentSubmodalSearch = (val || '').toLowerCase().trim();



    switchPivotTab('full');



};



function renderSubmodalViews(leads) {



    currentLoadedLeads = leads || [];



    filterSubmodalViews();



}



function filterSubmodalViews() {



    var q = currentSubmodalSearch;



    // 1. Filtered Leads for Full Details



    var filteredLeads = currentLoadedLeads.filter(function(l) {



        if (!q) return true;



        var text = ((l.company_name || '') + ' ' + (l.customer_name || '') + ' ' + (l.product_name || '') + ' ' + (l.executive_name || '') + ' ' + (l.sales_person_name || '') + ' ' + (l.cst_person_name || '') + ' ' + (l.branch_name || '') + ' ' + (l.status || '')).toLowerCase();



        return text.indexOf(q) !== -1;



    });



    renderFullDetailsTable(filteredLeads);



    // 2. Branch Wise Pivot



    renderBranchPivotTable(currentLoadedLeads, q);



    // 3. Product Wise Pivot



    renderProductPivotTable(currentLoadedLeads, q);



    // 4. Executive Wise Pivot



    renderExecutivePivotTable(currentLoadedLeads, q);



}



function buildAccordionSubTableHtml(leads) {

    if (!leads || leads.length === 0) {

        return '<div style="padding:12px; text-align:center; color:#94a3b8; font-size:12px;">No leads found in this category.</div>';

    }



    var canEditProspectDate = @json(auth()->check());



    var rows = leads.map(function(l, i) {

        var dVal = parseFloat(l.deal_value) || 0;

        var eVal = parseFloat(l.expected_value) || 0;



        var custCol = l.lead_view_url

            ? '<a href="' + l.lead_view_url + '" target="_blank" style="font-weight:700; color:var(--da-orange); text-decoration:none;" title="View Lead details">' + (l.customer_name || '-') + ' ↗</a>'

            : (l.project_view_url

                ? '<a href="' + l.project_view_url + '" target="_blank" style="font-weight:700; color:var(--da-orange); text-decoration:none;" title="View Project details">' + (l.customer_name || '-') + ' ↗</a>'

                : '<span style="font-weight:700; color:var(--da-text);">' + (l.customer_name || '-') + '</span>');



        var prodCol = l.project_view_url

            ? '<a href="' + l.project_view_url + '" target="_blank" style="font-weight:600; color:#1e40af; text-decoration:none;" title="View Project details">' + (l.product_name || '-') + ' ↗</a>'

            : (l.product_name || '-');



        var statusIcon = (l.source_type === 'renewal' || l.status === 'Renewal') ? '🔄 ' : ((l.source_type === 'development') ? '💻 ' : '🔥 ');

        var statusBg = (l.source_type === 'renewal' || l.status === 'Renewal') ? '#f0fdf4' : ((l.source_type === 'development') ? '#eff6ff' : '#fef2f2');

        var statusColor = (l.source_type === 'renewal' || l.status === 'Renewal') ? '#16a34a' : ((l.source_type === 'development') ? '#2563eb' : '#dc2626');

        var statusBorder = (l.source_type === 'renewal' || l.status === 'Renewal') ? '#bbf7d0' : ((l.source_type === 'development') ? '#bfdbfe' : '#fecaca');



        var salesPerson = l.sales_person_name || l.executive_name || '-';

        var cstPerson   = l.cst_person_name || '-';

        var safeComp = (l.company_name || '').replace(/'/g, "\\'").replace(/"/g, "&quot;");

        var salesPersonCell = salesPerson;

        if (l.lead_id && (!salesPerson || salesPerson === '-' || salesPerson.trim() === '' || salesPerson === 'Unassigned')) {

            salesPersonCell = '<div style="display:inline-flex; align-items:center; gap:4px;">' +

                '<span style="color:#94a3b8;">-</span>' +

                '<button type="button" onclick="event.stopPropagation(); openAssignExecutiveModal(' + l.lead_id + ', \'sales\', \'' + safeComp + '\')" style="background:none; border:none; cursor:pointer; font-size:13px; padding:2px 4px; border-radius:4px; color:#2563eb;" title="Assign Sales Person">✏️</button>' +

                '</div>';

        } else if (l.lead_id) {

            salesPersonCell = '<div style="display:inline-flex; align-items:center; gap:4px;">' +

                '<span>' + salesPerson + '</span>' +

                '<button type="button" onclick="event.stopPropagation(); openAssignExecutiveModal(' + l.lead_id + ', \'sales\', \'' + safeComp + '\')" style="background:none; border:none; cursor:pointer; font-size:12px; padding:1px 3px; border-radius:4px; color:#64748b;" title="Edit Sales Person">✏️</button>' +

                '</div>';

        }

        var cstPersonCell = cstPerson;

        if (l.lead_id && (!cstPerson || cstPerson === '-' || cstPerson.trim() === '' || cstPerson === 'Unassigned')) {

            cstPersonCell = '<div style="display:inline-flex; align-items:center; gap:4px;">' +

                '<span style="color:#94a3b8;">-</span>' +

                '<button type="button" onclick="event.stopPropagation(); openAssignExecutiveModal(' + l.lead_id + ', \'cst\', \'' + safeComp + '\')" style="background:none; border:none; cursor:pointer; font-size:13px; padding:2px 4px; border-radius:4px; color:#0d9488;" title="Allocate CST Person">✏️</button>' +

                '</div>';

        } else if (l.lead_id) {

            cstPersonCell = '<div style="display:inline-flex; align-items:center; gap:4px;">' +

                '<span>' + cstPerson + '</span>' +

                '<button type="button" onclick="event.stopPropagation(); openAssignExecutiveModal(' + l.lead_id + ', \'cst\', \'' + safeComp + '\')" style="background:none; border:none; cursor:pointer; font-size:12px; padding:1px 3px; border-radius:4px; color:#64748b;" title="Edit CST Person">✏️</button>' +

                '</div>';

        }



        var closureDateCell = (l.closure_date || '-');

        if (canEditProspectDate) {

            closureDateCell = '<div style="display:inline-flex; align-items:center; justify-content:center; gap:4px;">' +

                '<span>' + (l.closure_date || '-') + '</span>' +

                '<button type="button" onclick="event.stopPropagation(); openEditProspectDateModal(' + (l.lead_id || 'null') + ', ' + (l.pi_id || 'null') + ', \'' + (l.closure_date_raw || '') + '\', \'' + safeComp + '\', ' + (l.expected_value !== undefined && l.expected_value !== null ? l.expected_value : 'null') + ', ' + (l.lead_product_id || 'null') + ')" style="background:none; border:none; cursor:pointer; font-size:13px; padding:2px 4px; border-radius:4px; color:#2563eb;" title="Edit Closure / Delivery Date">✏️</button>' +

                '</div>';

        }



        return '<tr>' +

            '<td style="text-align:center; font-weight:700; color:#94a3b8; font-size:11px;">' + (i + 1) + '</td>' +

            '<td style="font-weight:600; color:var(--da-text); font-size:12px;">' + (l.company_name || '-') + '</td>' +

            '<td style="font-size:12px;">' + custCol + '</td>' +

            '<td style="font-weight:600; color:#334155; font-size:12px;">' + prodCol + '</td>' +

            '<td style="text-align:center;">' +

                '<span style="display:inline-flex; align-items:center; gap:3px; padding:1px 6px; border-radius:10px; font-weight:700; font-size:10px; background:' + statusBg + '; color:' + statusColor + '; border:1px solid ' + statusBorder + ';">' +

                    statusIcon + (l.status || 'Hot') +

                '</span>' +

            '</td>' +

            '<td style="text-align:right; font-weight:700; color:var(--da-text); font-size:12px;">' + fmt(dVal) + '</td>' +

            '<td style="text-align:right; font-weight:800; color:#059669; font-size:12px;">' + fmt(eVal) + '</td>' +

            '<td style="text-align:center; font-size:11px; color:#475569; white-space:nowrap;">' + closureDateCell + '</td>' +

            '<td style="font-weight:600; color:#1e293b; font-size:11px;">' + salesPersonCell + '</td>' +

            '<td style="font-weight:600; color:#0d9488; font-size:11px;">' + cstPersonCell + '</td>' +

        '</tr>';

    }).join('');



    return '<div style="background:#ffffff; border:1px solid #cbd5e1; border-radius:8px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.05); margin:4px 0;">' +

        '<div style="padding:8px 14px; background:#f1f5f9; font-weight:700; font-size:12px; color:#334155; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">' +

            '<span>📋 Associated Hot Prospects (' + leads.length + ')</span>' +

            '<span style="font-size:11px; font-weight:500; color:#64748b;">Click ✏️ to update Closure Date</span>' +

        '</div>' +

        '<div style="overflow-x:auto;">' +

            '<table style="width:100%; border-collapse:collapse; margin:0;" class="table table-sm table-hover">' +

                '<thead>' +

                    '<tr style="background:#f8fafc; font-size:11px; color:#64748b;">' +

                        '<th style="text-align:center; width:30px; padding:6px 8px;">#</th>' +

                        '<th style="padding:6px 8px;">Company Name</th>' +

                        '<th style="padding:6px 8px;">Customer Name</th>' +

                        '<th style="padding:6px 8px;">Product Name</th>' +

                        '<th style="text-align:center; padding:6px 8px;">Status</th>' +

                        '<th style="text-align:right; padding:6px 8px;">Deal Value</th>' +

                        '<th style="text-align:right; padding:6px 8px;">Expected Amt</th>' +

                        '<th style="text-align:center; padding:6px 8px;">Closure Date</th>' +

                        '<th style="padding:6px 8px;">Sales Exec</th>' +

                        '<th style="padding:6px 8px;">CST Person</th>' +

                    '</tr>' +

                '</thead>' +

                '<tbody>' + rows + '</tbody>' +

            '</table>' +

        '</div>' +

    '</div>';

}



window.togglePivotAccordion = function(pivotType, itemKey) {

    var accordionRowId = 'da-accordion-' + pivotType + '-' + itemKey;

    var targetRow = document.getElementById(accordionRowId);

    var iconEl = document.getElementById('da-accordion-icon-' + pivotType + '-' + itemKey);

    var btnIconEl = document.getElementById('da-accordion-btn-icon-' + pivotType + '-' + itemKey);



    if (!targetRow) return;



    var isCurrentlyOpen = (targetRow.style.display !== 'none');



    // 1. Close ALL accordion rows across pivot tables ("onnu open pana another onnu close aganum")

    var allAccordionRows = document.querySelectorAll('.da-pivot-accordion-row');

    allAccordionRows.forEach(function(row) {

        row.style.display = 'none';

    });



    // Reset all accordion arrow icons

    var allIcons = document.querySelectorAll('[id^="da-accordion-icon-"]');

    allIcons.forEach(function(ic) {

        ic.textContent = '▶';

    });

    var allBtnIcons = document.querySelectorAll('[id^="da-accordion-btn-icon-"]');

    allBtnIcons.forEach(function(bic) {

        bic.textContent = '▼';

    });



    // 2. If target row was NOT open, expand it now!

    if (!isCurrentlyOpen) {

        targetRow.style.display = 'table-row';

        if (iconEl) {

            iconEl.textContent = '▼';

        }

        if (btnIconEl) {

            btnIconEl.textContent = '▲';

        }

    }

};



function renderFullDetailsTable(leads) {

    var tbody = document.getElementById('daBranchHotLeadsBody');

    var tfoot = document.getElementById('daBranchHotLeadsFoot');

    var countBadge = document.getElementById('daSubmodalCountFull');



    if (countBadge) countBadge.textContent = leads.length;



    if (!tbody) return;



    if (leads.length === 0) {

        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:36px; color:#94a3b8;">' + (currentSubmodalSearch ? 'No matching leads found.' : 'No hot prospects found in current month.') + '</td></tr>';

        if (tfoot) tfoot.innerHTML = '';

        return;

    }



    var rowsHtml = '';

    var sumDeal = 0;

    var sumExp = 0;



    var canEditProspectDate = @json(auth()->check());



    leads.forEach(function(l, i) {

        var dVal = parseFloat(l.deal_value) || 0;

        var eVal = parseFloat(l.expected_value) || 0;

        sumDeal += dVal;

        sumExp += eVal;



        var custCol = l.lead_view_url

            ? '<a href="' + l.lead_view_url + '" target="_blank" style="font-weight:700; color:var(--da-orange); text-decoration:none;" title="View Lead details">' + (l.customer_name || '-') + ' ↗</a>'

            : (l.project_view_url

                ? '<a href="' + l.project_view_url + '" target="_blank" style="font-weight:700; color:var(--da-orange); text-decoration:none;" title="View Project details">' + (l.customer_name || '-') + ' ↗</a>'

                : '<span style="font-weight:700; color:var(--da-text);">' + (l.customer_name || '-') + '</span>');



        var prodCol = l.project_view_url

            ? '<a href="' + l.project_view_url + '" target="_blank" style="font-weight:600; color:#1e40af; text-decoration:none;" title="View Project details">' + (l.product_name || '-') + ' ↗</a>'

            : (l.product_name || '-');



        var statusIcon = (l.source_type === 'renewal' || l.status === 'Renewal') ? '🔄 ' : ((l.source_type === 'development') ? '💻 ' : '🔥 ');

        var statusBg = (l.source_type === 'renewal' || l.status === 'Renewal') ? '#f0fdf4' : ((l.source_type === 'development') ? '#eff6ff' : '#fef2f2');

        var statusColor = (l.source_type === 'renewal' || l.status === 'Renewal') ? '#16a34a' : ((l.source_type === 'development') ? '#2563eb' : '#dc2626');

        var statusBorder = (l.source_type === 'renewal' || l.status === 'Renewal') ? '#bbf7d0' : ((l.source_type === 'development') ? '#bfdbfe' : '#fecaca');



        var salesPerson = l.sales_person_name || l.executive_name || '-';

        var cstPerson   = l.cst_person_name || '-';

        var safeComp = (l.company_name || '').replace(/'/g, "\\'").replace(/"/g, "&quot;");

        var salesPersonCell = salesPerson;

        if (l.lead_id && (!salesPerson || salesPerson === '-' || salesPerson.trim() === '' || salesPerson === 'Unassigned')) {

            salesPersonCell = '<div style="display:inline-flex; align-items:center; gap:4px;">' +

                '<span style="color:#94a3b8;">-</span>' +

                '<button type="button" onclick="event.stopPropagation(); openAssignExecutiveModal(' + l.lead_id + ', \'sales\', \'' + safeComp + '\')" style="background:none; border:none; cursor:pointer; font-size:13px; padding:2px 4px; border-radius:4px; color:#2563eb;" title="Assign Sales Person">✏️</button>' +

                '</div>';

        } else if (l.lead_id) {

            salesPersonCell = '<div style="display:inline-flex; align-items:center; gap:4px;">' +

                '<span>' + salesPerson + '</span>' +

                '<button type="button" onclick="event.stopPropagation(); openAssignExecutiveModal(' + l.lead_id + ', \'sales\', \'' + safeComp + '\')" style="background:none; border:none; cursor:pointer; font-size:12px; padding:1px 3px; border-radius:4px; color:#64748b;" title="Edit Sales Person">✏️</button>' +

                '</div>';

        }

        var cstPersonCell = cstPerson;

        if (l.lead_id && (!cstPerson || cstPerson === '-' || cstPerson.trim() === '' || cstPerson === 'Unassigned')) {

            cstPersonCell = '<div style="display:inline-flex; align-items:center; gap:4px;">' +

                '<span style="color:#94a3b8;">-</span>' +

                '<button type="button" onclick="event.stopPropagation(); openAssignExecutiveModal(' + l.lead_id + ', \'cst\', \'' + safeComp + '\')" style="background:none; border:none; cursor:pointer; font-size:13px; padding:2px 4px; border-radius:4px; color:#0d9488;" title="Allocate CST Person">✏️</button>' +

                '</div>';

        } else if (l.lead_id) {

            cstPersonCell = '<div style="display:inline-flex; align-items:center; gap:4px;">' +

                '<span>' + cstPerson + '</span>' +

                '<button type="button" onclick="event.stopPropagation(); openAssignExecutiveModal(' + l.lead_id + ', \'cst\', \'' + safeComp + '\')" style="background:none; border:none; cursor:pointer; font-size:12px; padding:1px 3px; border-radius:4px; color:#64748b;" title="Edit CST Person">✏️</button>' +

                '</div>';

        }



        var closureDateCell = (l.closure_date || '-');

        if (canEditProspectDate) {

            closureDateCell = '<div style="display:inline-flex; align-items:center; justify-content:center; gap:4px;">' +

                '<span>' + (l.closure_date || '-') + '</span>' +

                '<button type="button" onclick="event.stopPropagation(); openEditProspectDateModal(' + (l.lead_id || 'null') + ', ' + (l.pi_id || 'null') + ', \'' + (l.closure_date_raw || '') + '\', \'' + safeComp + '\', ' + (l.expected_value !== undefined && l.expected_value !== null ? l.expected_value : 'null') + ', ' + (l.lead_product_id || 'null') + ')" style="background:none; border:none; cursor:pointer; font-size:13px; padding:2px 4px; border-radius:4px; color:#2563eb;" title="Edit Closure / Delivery Date">✏️</button>' +

                '</div>';

        }



        rowsHtml += '<tr>' +

            '<td style="text-align:center; font-weight:700; color:#94a3b8;">' + (i + 1) + '</td>' +

            '<td style="font-weight:600; color:var(--da-text);">' + (l.company_name || '-') + '</td>' +

            '<td>' + custCol + '</td>' +

            '<td style="font-weight:600; color:#334155;">' + prodCol + '</td>' +

            '<td style="text-align:center;">' +

                '<span style="display:inline-flex; align-items:center; gap:4px; padding:2px 8px; border-radius:12px; font-weight:700; font-size:11px; background:' + statusBg + '; color:' + statusColor + '; border:1px solid ' + statusBorder + ';">' +

                    statusIcon + (l.status || 'Hot') +

                '</span>' +

            '</td>' +

            '<td style="text-align:right; font-weight:700; color:var(--da-text);">' + fmt(dVal) + '</td>' +

            '<td style="text-align:right; font-weight:800; color:#059669;">' + fmt(eVal) + '</td>' +

            '<td style="text-align:center; font-size:12px; color:#475569; white-space:nowrap;">' + closureDateCell + '</td>' +

            '<td style="font-weight:600; color:#1e293b;">' + salesPersonCell + '</td>' +

            '<td style="font-weight:600; color:#0d9488;">' + cstPersonCell + '</td>' +

        '</tr>';

    });



    tbody.innerHTML = rowsHtml;



    if (tfoot) {

        tfoot.innerHTML = '<tr>' +

            '<td colspan="5" style="font-weight:800;">Total (' + leads.length + ' Hot Prospects)</td>' +

            '<td style="text-align:right; font-weight:800;">' + fmt(sumDeal) + '</td>' +

            '<td style="text-align:right; font-weight:800; color:#059669;">' + fmt(sumExp) + '</td>' +

            '<td colspan="3"></td>' +

        '</tr>';

    }

}



function renderBranchPivotTable(allLeads, searchQ) {

    var tbody = document.getElementById('daBranchPivotBody');

    var tfoot = document.getElementById('daBranchPivotFoot');

    var countBadge = document.getElementById('daSubmodalCountBranch');



    var branchMap = {};

    var totalOverallDeal = 0;



    allLeads.forEach(function(l) {

        var bName = (l.branch_name || 'Coimbatore (HO)').trim();

        var dVal = parseFloat(l.deal_value) || 0;

        var eVal = parseFloat(l.expected_value) || 0;

        totalOverallDeal += dVal;



        if (!branchMap[bName]) {

            branchMap[bName] = {

                name: bName,

                count: 0,

                deal_value: 0,

                expected_value: 0,

                leads: []

            };

        }

        branchMap[bName].count += 1;

        branchMap[bName].deal_value += dVal;

        branchMap[bName].expected_value += eVal;

        branchMap[bName].leads.push(l);

    });



    var branchList = Object.keys(branchMap).map(function(k) {

        return branchMap[k];

    });



    branchList.sort(function(a, b) {

        return b.deal_value - a.deal_value;

    });



    if (countBadge) countBadge.textContent = branchList.length;



    var filteredBranches = branchList.filter(function(b) {

        if (!searchQ) return true;

        return b.name.toLowerCase().indexOf(searchQ) !== -1;

    });



    if (!tbody) return;



    if (filteredBranches.length === 0) {

        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:36px; color:#94a3b8;">' + (searchQ ? 'No matching branches found.' : 'No active branches found.') + '</td></tr>';

        if (tfoot) tfoot.innerHTML = '';

        return;

    }



    var rowsHtml = '';

    var sumCount = 0;

    var sumDeal = 0;

    var sumExp = 0;



    filteredBranches.forEach(function(b, i) {

        sumCount += b.count;

        sumDeal += b.deal_value;

        sumExp += b.expected_value;

        var avgVal = b.count > 0 ? (b.deal_value / b.count) : 0;



        rowsHtml += '<tr style="cursor:pointer;" onclick="togglePivotAccordion(\'branch\', \'' + i + '\')">' +

            '<td style="text-align:center; font-weight:700; color:#94a3b8;">' + (i + 1) + '</td>' +

            '<td style="font-weight:700; color:var(--da-text);">' +

                '<span style="display:inline-flex; align-items:center; gap:6px;">' +

                    '<span id="da-accordion-icon-branch-' + i + '" style="font-size:10px; color:var(--da-orange);">▶</span>' +

                    '<span>' + b.name + '</span>' +

                '</span>' +

            '</td>' +

            '<td style="text-align:center;">' +

                '<span style="display:inline-block; min-width:24px; padding:2px 8px; border-radius:12px; font-weight:800; font-size:12px; background:#e0f2fe; color:#0369a1;">' +

                    b.count +

                '</span>' +

            '</td>' +

            '<td style="text-align:right; font-weight:700; color:var(--da-text);">' + fmt(b.deal_value) + '</td>' +

            '<td style="text-align:right; font-weight:800; color:#059669;">' + fmt(b.expected_value) + '</td>' +

            '<td style="text-align:right; font-weight:600; color:#475569;">' + fmt(avgVal) + '</td>' +

            '<td style="text-align:center;">' +

                '<button type="button" class="da-compare-btn" onclick="event.stopPropagation(); togglePivotAccordion(\'branch\', \'' + i + '\')" style="padding:3px 8px; font-size:11px; background:rgba(254,95,4,0.1); color:var(--da-orange); border:1px solid rgba(254,95,4,0.3);">' +

                    'View Leads <span id="da-accordion-btn-icon-branch-' + i + '">▼</span>' +

                '</button>' +

            '</td>' +

        '</tr>' +

        '<tr id="da-accordion-branch-' + i + '" class="da-pivot-accordion-row" style="display:none; background:#f8fafc;">' +

            '<td colspan="7" style="padding:10px 14px; border-bottom:2px solid #cbd5e1;">' +

                buildAccordionSubTableHtml(b.leads) +

            '</td>' +

        '</tr>';

    });



    tbody.innerHTML = rowsHtml;



    if (tfoot) {

        tfoot.innerHTML = '<tr>' +

            '<td colspan="2" style="font-weight:800;">Total (' + filteredBranches.length + ' Branches)</td>' +

            '<td style="text-align:center; font-weight:800;">' + sumCount + '</td>' +

            '<td style="text-align:right; font-weight:800;">' + fmt(sumDeal) + '</td>' +

            '<td style="text-align:right; font-weight:800; color:#059669;">' + fmt(sumExp) + '</td>' +

            '<td colspan="2"></td>' +

        '</tr>';

    }

}



function renderProductPivotTable(allLeads, searchQ) {

    var tbody = document.getElementById('daBranchProductPivotBody');

    var tfoot = document.getElementById('daBranchProductPivotFoot');

    var countBadge = document.getElementById('daSubmodalCountProduct');



    var productMap = {};

    var totalOverallDeal = 0;



    allLeads.forEach(function(l) {

        var pName = (l.product_name || 'Unspecified Product').trim();

        var dVal = parseFloat(l.deal_value) || 0;

        var eVal = parseFloat(l.expected_value) || 0;

        totalOverallDeal += dVal;



        if (!productMap[pName]) {

            productMap[pName] = {

                name: pName,

                count: 0,

                deal_value: 0,

                expected_value: 0,

                leads: []

            };

        }

        productMap[pName].count += 1;

        productMap[pName].deal_value += dVal;

        productMap[pName].expected_value += eVal;

        productMap[pName].leads.push(l);

    });



    var productList = Object.keys(productMap).map(function(k) {

        return productMap[k];

    });



    productList.sort(function(a, b) {

        return b.deal_value - a.deal_value;

    });



    if (countBadge) countBadge.textContent = productList.length;



    var filteredProducts = productList.filter(function(p) {

        if (!searchQ) return true;

        return p.name.toLowerCase().indexOf(searchQ) !== -1;

    });



    if (!tbody) return;



    if (filteredProducts.length === 0) {

        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:36px; color:#94a3b8;">' + (searchQ ? 'No matching products found.' : 'No products found.') + '</td></tr>';

        if (tfoot) tfoot.innerHTML = '';

        return;

    }



    var rowsHtml = '';

    var sumCount = 0;

    var sumDeal = 0;

    var sumExp = 0;



    filteredProducts.forEach(function(p, i) {

        sumCount += p.count;

        sumDeal += p.deal_value;

        sumExp += p.expected_value;

        var avgVal = p.count > 0 ? (p.deal_value / p.count) : 0;



        rowsHtml += '<tr style="cursor:pointer;" onclick="togglePivotAccordion(\'product\', \'' + i + '\')">' +

            '<td style="text-align:center; font-weight:700; color:#94a3b8;">' + (i + 1) + '</td>' +

            '<td style="font-weight:700; color:var(--da-text);">' +

                '<span style="display:inline-flex; align-items:center; gap:6px;">' +

                    '<span id="da-accordion-icon-product-' + i + '" style="font-size:10px; color:var(--da-orange);">▶</span>' +

                    '<span>' + p.name + '</span>' +

                '</span>' +

            '</td>' +

            '<td style="text-align:center;">' +

                '<span style="display:inline-block; min-width:24px; padding:2px 8px; border-radius:12px; font-weight:800; font-size:12px; background:#fee2e2; color:#b91c1c;">' +

                    p.count +

                '</span>' +

            '</td>' +

            '<td style="text-align:right; font-weight:700; color:var(--da-text);">' + fmt(p.deal_value) + '</td>' +

            '<td style="text-align:right; font-weight:800; color:#059669;">' + fmt(p.expected_value) + '</td>' +

            '<td style="text-align:right; font-weight:600; color:#475569;">' + fmt(avgVal) + '</td>' +

            '<td style="text-align:center;">' +

                '<button type="button" class="da-compare-btn" onclick="event.stopPropagation(); togglePivotAccordion(\'product\', \'' + i + '\')" style="padding:3px 8px; font-size:11px; background:rgba(254,95,4,0.1); color:var(--da-orange); border:1px solid rgba(254,95,4,0.3);">' +

                    'View Leads <span id="da-accordion-btn-icon-product-' + i + '">▼</span>' +

                '</button>' +

            '</td>' +

        '</tr>' +

        '<tr id="da-accordion-product-' + i + '" class="da-pivot-accordion-row" style="display:none; background:#f8fafc;">' +

            '<td colspan="7" style="padding:10px 14px; border-bottom:2px solid #cbd5e1;">' +

                buildAccordionSubTableHtml(p.leads) +

            '</td>' +

        '</tr>';

    });



    tbody.innerHTML = rowsHtml;



    if (tfoot) {

        tfoot.innerHTML = '<tr>' +

            '<td colspan="2" style="font-weight:800;">Total (' + filteredProducts.length + ' Products)</td>' +

            '<td style="text-align:center; font-weight:800;">' + sumCount + '</td>' +

            '<td style="text-align:right; font-weight:800;">' + fmt(sumDeal) + '</td>' +

            '<td style="text-align:right; font-weight:800; color:#059669;">' + fmt(sumExp) + '</td>' +

            '<td colspan="2"></td>' +

        '</tr>';

    }

}



function renderExecutivePivotTable(allLeads, searchQ) {

    var tbody = document.getElementById('daBranchExecutivePivotBody');

    var tfoot = document.getElementById('daBranchExecutivePivotFoot');

    var countBadge = document.getElementById('daSubmodalCountExecutive');



    var execMap = {};

    var totalOverallDeal = 0;



    allLeads.forEach(function(l) {

        var eName = (l.executive_name || 'Unassigned').trim();

        var dVal = parseFloat(l.deal_value) || 0;

        var eVal = parseFloat(l.expected_value) || 0;

        totalOverallDeal += dVal;



        if (!execMap[eName]) {

            execMap[eName] = {

                name: eName,

                count: 0,

                deal_value: 0,

                expected_value: 0,

                leads: []

            };

        }

        execMap[eName].count += 1;

        execMap[eName].deal_value += dVal;

        execMap[eName].expected_value += eVal;

        execMap[eName].leads.push(l);

    });



    var execList = Object.keys(execMap).map(function(k) {

        return execMap[k];

    });



    execList.sort(function(a, b) {

        return b.deal_value - a.deal_value;

    });



    if (countBadge) countBadge.textContent = execList.length;



    var filteredExecs = execList.filter(function(e) {

        if (!searchQ) return true;

        return e.name.toLowerCase().indexOf(searchQ) !== -1;

    });



    if (!tbody) return;



    if (filteredExecs.length === 0) {

        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:36px; color:#94a3b8;">' + (searchQ ? 'No matching executives found.' : 'No sales executives found.') + '</td></tr>';

        if (tfoot) tfoot.innerHTML = '';

        return;

    }



    var rowsHtml = '';

    var sumCount = 0;

    var sumDeal = 0;

    var sumExp = 0;



    filteredExecs.forEach(function(e, i) {

        sumCount += e.count;

        sumDeal += e.deal_value;

        sumExp += e.expected_value;

        var avgVal = e.count > 0 ? (e.deal_value / e.count) : 0;



        rowsHtml += '<tr style="cursor:pointer;" onclick="togglePivotAccordion(\'executive\', \'' + i + '\')">' +

            '<td style="text-align:center; font-weight:700; color:#94a3b8;">' + (i + 1) + '</td>' +

            '<td style="font-weight:700; color:var(--da-text);">' +

                '<span style="display:inline-flex; align-items:center; gap:6px;">' +

                    '<span id="da-accordion-icon-executive-' + i + '" style="font-size:10px; color:var(--da-orange);">▶</span>' +

                    '<span>' + e.name + '</span>' +

                '</span>' +

            '</td>' +

            '<td style="text-align:center;">' +

                '<span style="display:inline-block; min-width:24px; padding:2px 8px; border-radius:12px; font-weight:800; font-size:12px; background:#fee2e2; color:#b91c1c;">' +

                    e.count +

                '</span>' +

            '</td>' +

            '<td style="text-align:right; font-weight:700; color:var(--da-text);">' + fmt(e.deal_value) + '</td>' +

            '<td style="text-align:right; font-weight:800; color:#059669;">' + fmt(e.expected_value) + '</td>' +

            '<td style="text-align:right; font-weight:600; color:#475569;">' + fmt(avgVal) + '</td>' +

            '<td style="text-align:center;">' +

                '<button type="button" class="da-compare-btn" onclick="event.stopPropagation(); togglePivotAccordion(\'executive\', \'' + i + '\')" style="padding:3px 8px; font-size:11px; background:rgba(254,95,4,0.1); color:var(--da-orange); border:1px solid rgba(254,95,4,0.3);">' +

                    'View Leads <span id="da-accordion-btn-icon-executive-' + i + '">▼</span>' +

                '</button>' +

            '</td>' +

        '</tr>' +

        '<tr id="da-accordion-executive-' + i + '" class="da-pivot-accordion-row" style="display:none; background:#f8fafc;">' +

            '<td colspan="7" style="padding:10px 14px; border-bottom:2px solid #cbd5e1;">' +

                buildAccordionSubTableHtml(e.leads) +

            '</td>' +

        '</tr>';

    });



    tbody.innerHTML = rowsHtml;



    if (tfoot) {

        tfoot.innerHTML = '<tr>' +

            '<td colspan="2" style="font-weight:800;">Total (' + filteredExecs.length + ' Executives)</td>' +

            '<td style="text-align:center; font-weight:800;">' + sumCount + '</td>' +

            '<td style="text-align:right; font-weight:800;">' + fmt(sumDeal) + '</td>' +

            '<td style="text-align:right; font-weight:800; color:#059669;">' + fmt(sumExp) + '</td>' +

            '<td colspan="2"></td>' +

        '</tr>';

    }

}





/* ── Branch Hot Leads Stacked Modal ── */



/* ── Branch Hot Leads Stacked Modal ── */



window.openBranchHotLeadsModal = function(target, targetName, subtype) {



    window.currentBranchHotLeadsTarget = target;

    window.currentBranchHotLeadsTargetName = targetName;

    window.currentBranchHotLeadsSubtype = subtype || null;



    var modal = document.getElementById('daBranchHotLeadsModal');



    if (!modal) return;



    var titleEl = document.getElementById('daBranchModalTitle');



    var badgeTypeEl = document.getElementById('daBranchModalTypeBadge');



    var summaryEl = document.getElementById('daBranchModalSummary');



    var tbody = document.getElementById('daBranchHotLeadsBody');



    var tfoot = document.getElementById('daBranchHotLeadsFoot');



    var searchInput = document.getElementById('daSubmodalSearch');



    if (titleEl) titleEl.textContent = (targetName || 'Hot Prospects');



    if (summaryEl) summaryEl.textContent = 'Loading hot prospects for ' + (targetName || 'category') + '...';



    if (badgeTypeEl) badgeTypeEl.style.display = 'none';



    if (searchInput) searchInput.value = '';



    currentSubmodalSearch = '';



    // Reset view to 'full'



    switchPivotTab('full');



    if (tbody) {



        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:36px; color:#94a3b8;"><div style="display:inline-flex; align-items:center; gap:8px;"><svg class="spinning" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> <span>Loading hot prospects...</span></div></td></tr>';



    }



    if (tfoot) tfoot.innerHTML = '';



    modal.classList.add('open');



    // Build URL: support target string ('nst_ho', 'non_coco', 'coco') or numeric branch ID



    var isType = typeof target === 'string' && isNaN(Number(target));



    var queryParam = isType ? ('type=' + encodeURIComponent(target)) : ('branch_id=' + encodeURIComponent(target));



    var url = '{{ url("/dashboard/branch-hot-leads") }}?' + queryParam;



    var currentSubtype = subtype || window.currentBranchHotLeadsSubtype;

    if (currentSubtype) {

        url += '&subtype=' + encodeURIComponent(currentSubtype);

    }



    if (state.user) {



        url += '&user_id=' + encodeURIComponent(state.user);



    }



    var currentKmMonth = state.month || document.getElementById('daKeyMetricsMonthPicker')?.value;



    if (currentKmMonth) {



        url += '&month=' + encodeURIComponent(currentKmMonth);



    }



    var headers = { 'Accept': 'application/json' };



    if (API_TOKEN) {



        headers['Authorization'] = 'Bearer ' + API_TOKEN;



    }



    fetch(url, { headers: headers, credentials: 'same-origin' })



        .then(function(res) {



            if (!res.ok) {



                // Try API endpoint fallback



                return fetch('{{ url("/api/dashboard/branch-hot-leads") }}?' + queryParam + (state.user ? '&user_id=' + encodeURIComponent(state.user) : '') + (currentKmMonth ? '&month=' + encodeURIComponent(currentKmMonth) : ''), {



                    headers: headers,



                    credentials: 'same-origin'



                }).then(function(r2) { return r2.json(); });



            }



            return res.json();



        })



        .then(function(res) {



            var data = (res && res.data) || {};

            if (data.cst_users) window.daCstUsers = data.cst_users;
            if (data.sales_users) window.daSalesUsers = data.sales_users;



            var branch = data.branch || {};



            var leads = data.leads || [];



            if (titleEl) titleEl.textContent = (branch.name || targetName || 'Hot Prospects') + ' - Hot Prospects';



            if (badgeTypeEl) {



                if (branch.branch_type) {



                    badgeTypeEl.textContent = branch.branch_type;



                    badgeTypeEl.style.display = 'inline-block';



                    badgeTypeEl.style.background = branch.branch_type === 'COCO' ? '#f3e8ff' : '#e0f2fe';



                    badgeTypeEl.style.color = branch.branch_type === 'COCO' ? '#7e22ce' : '#0369a1';



                } else {



                    badgeTypeEl.style.display = 'none';



                }



            }



            if (summaryEl) {



                var subPrefix = branch.subtitle ? (branch.subtitle + ' • ') : '';



                summaryEl.innerHTML = subPrefix + 'Showing <strong>' + leads.length + '</strong> Hot prospect' + (leads.length !== 1 ? 's' : '') +



                    ' • Total Deal: <strong>' + fmt(data.total_deal || 0) + '</strong>' +



                    ' • Expected Collection: <strong style="color:#059669;">' + fmt(data.total_expected || 0) + '</strong>';



            }



            // Render all views: Full details, Product Pivot, Executive Pivot



            renderSubmodalViews(leads);



        })



        .catch(function(err) {



            console.error('[Branch Hot Leads Error]', err);



            if (tbody) {



                tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:36px; color:#ef4444;">Failed to load branch leads: ' + (err.message || 'Server error') + '</td></tr>';



            }



        });



};



window.closeBranchHotLeadsModal = function() {



    var modal = document.getElementById('daBranchHotLeadsModal');



    if (!modal) return;



    modal.classList.remove('open');



};



// Close modal on Escape key



document.addEventListener('keydown', function(e) {



    if (e.key === 'Escape') {



        var dstAddCatModal = document.getElementById('daDstAddCategoryModal');



        if (dstAddCatModal && dstAddCatModal.classList.contains('open')) {



            window.closeAddCategoryModal();



            return;



        }



        var dstModal = document.getElementById('daDaySalesTrackerModal');



        if (dstModal && dstModal.classList.contains('open')) {



            window.closeDaySalesTrackerModal();



            return;



        }



        var subModal = document.getElementById('daBranchHotLeadsModal');



        if (subModal && subModal.classList.contains('open')) {



            window.closeBranchHotLeadsModal();



            return;



        }



        var modal = document.getElementById('daTotalProspectsModal');



        if (modal && modal.classList.contains('open')) {



            window.closeTotalProspectsModal();



        }



    }



});



window.viewHotProducts = function() {



    window.location.href = LEAD_BASE + '/products?product_status=hot';



};



window.isForecastingActive = false;



window.toggleForecasting = function(forcedState) {



    var kpiSec = document.getElementById('daKpiSection');



    var forecastSec = document.getElementById('daForecastSection');



    var btn = document.getElementById('daForecastBtn');



    var btnText = document.getElementById('daForecastBtnText');



    if (!forecastSec) return;



    if (typeof forcedState === 'boolean') {



        window.isForecastingActive = forcedState;



    } else {



        window.isForecastingActive = !window.isForecastingActive;



    }



    if (window.isForecastingActive) {



        if (kpiSec) kpiSec.style.display = 'none';



        if (forecastSec) forecastSec.style.display = 'block';



        if (btn) btn.classList.add('active');



        if (btnText) btnText.textContent = 'Forecasting Active';



        if (window.lastDashboardData) {



            renderForecasting(window.lastDashboardData);



        }



    } else {



        if (kpiSec) kpiSec.style.display = 'block';



        if (forecastSec) forecastSec.style.display = 'none';



        if (btn) btn.classList.remove('active');



        if (btnText) btnText.textContent = 'Forecasting';



    }



};



/* ── Financials ── */



function renderFinancials(f) {



    var convertedVal = parseFloat(f.converted_value) || 0;



    var paidVal      = parseFloat(f.amount_paid) || 0;



    var pendingVal   = (f.amount_pending !== undefined && f.amount_pending !== null)



        ? parseFloat(f.amount_pending)



        : Math.max(0, convertedVal - paidVal);



    var payPct       = convertedVal > 0



        ? Math.min(100, Math.round((paidVal / convertedVal) * 100))



        : (parseFloat(f.payment_percent) || 0);



    var cards = [



        { cls:'fc-conv',    bc:'#7c3aed', label:'Converted Products',    val:convertedVal,      sub:f.converted_count + ' Product(s)',  bar: f.total_product_value > 0 ? Math.round(convertedVal/f.total_product_value*100) : (f.converted_count > 0 ? 100 : 0), clickAction: "viewConvertedProducts()" },



        { cls:'fc-paid',    bc:'#16a34a', label:'Amount Received',       val:paidVal,          sub:payPct + '% Collected',             bar:payPct },



        { cls:'fc-pending', bc:'#dc2626', label:'Amount Pending',        val:pendingVal,       sub:'Outstanding balance',              bar:Math.max(0, 100 - payPct) },



    ];



    var html = cards.map(function(c) {



        var clickAttr = c.clickAction ? ' onclick="' + c.clickAction + '" style="border-left-color:' + c.bc + ';cursor:pointer;" title="Click to view Converted Products"' : ' style="border-left-color:' + c.bc + '"';



        return '<div class="da-fin"' + clickAttr + '>' +



            '<div class="da-fin-lbl">' + c.label + '</div>' +



            '<div class="da-fin-val" style="color:' + c.bc + '">' + fmt(c.val) + '</div>' +



            '<div class="da-fin-sub">' + c.sub + '</div>' +



            '<div class="da-fin-bar-outer"><div class="da-fin-bar-inner" style="width:' + Math.min(100, Math.max(0,c.bar)) + '%;background:' + c.bc + '"></div></div></div>';



    }).join('');



    document.getElementById('daFinGrid').innerHTML = html;



}



function getFilterDates() {



    var from = state.dateFrom || '';



    var to = state.dateTo || '';



    if (!from && !to && state.quick) {



        var now = new Date();



        var y = now.getFullYear();



        var m = now.getMonth();



        var pad = function(n) { return String(n).padStart(2, '0'); };



        var formatDate = function(d) {



            return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());



        };



        if (state.quick === 'today') {



            from = formatDate(now);



            to = formatDate(now);



        } else if (state.quick === 'week') {



            var day = now.getDay();



            var diffToMon = (day + 6) % 7;



            var mon = new Date(y, m, now.getDate() - diffToMon);



            var sun = new Date(y, m, now.getDate() - diffToMon + 6);



            from = formatDate(mon);



            to = formatDate(sun);



        } else if (state.quick === 'month') {



            var first = new Date(y, m, 1);



            var last = new Date(y, m + 1, 0);



            from = formatDate(first);



            to = formatDate(last);



        } else if (state.quick === 'quarter') {



            var qStartMonth = Math.floor(m / 3) * 3;



            var firstQ = new Date(y, qStartMonth, 1);



            var lastQ = new Date(y, qStartMonth + 3, 0);



            from = formatDate(firstQ);



            to = formatDate(lastQ);



        } else if (state.quick === 'year') {



            var firstY = new Date(y, 0, 1);



            var lastY = new Date(y, 11, 31);



            from = formatDate(firstY);



            to = formatDate(lastY);



        }



    }



    return { from: from, to: to };



}



window.viewAllLeads = function() {



    var dates = getFilterDates();



    var params = new URLSearchParams();



    if (COMPANY_ID) {



        params.set('company_id', COMPANY_ID);



    }



    if (state.quick) {



        params.set('quick_date', state.quick);



    }



    if (dates.from) {



        params.set('date_from', dates.from);



    }



    if (dates.to) {



        params.set('date_to', dates.to);



    }



    if (state.branch) {



        params.set('branch_id', state.branch);



    }



    if (state.user) {



        params.set('assigned_to', state.user);



    }



    if (state.source) {



        params.set('lead_source', state.source);



    }



    if (state.stage) {



        params.set('lead_status', state.stage);



    }



    window.location.href = LEAD_BASE + '?' + params.toString();



};



window.viewConvertedLeads = function() {



    var dates = getFilterDates();



    var params = new URLSearchParams();



    params.set('lead_status', 'converted');



    if (COMPANY_ID) {



        params.set('company_id', COMPANY_ID);



    }



    if (state.quick) {



        params.set('quick_date', state.quick);



    }



    if (dates.from) {



        params.set('date_from', dates.from);



    }



    if (dates.to) {



        params.set('date_to', dates.to);



    }



    if (state.branch) {



        params.set('branch_id', state.branch);



    }



    if (state.user) {



        params.set('assigned_to', state.user);



    }



    window.location.href = '{{ url("/leads") }}?' + params.toString();



};



window.viewLeadProducts = function() {



    var dates = getFilterDates();



    var params = new URLSearchParams();



    if (COMPANY_ID) {



        params.set('company_id', COMPANY_ID);



    }



    if (state.quick) {



        params.set('quick_date', state.quick);



    }



    if (dates.from) {



        params.set('date_from', dates.from);



    }



    if (dates.to) {



        params.set('date_to', dates.to);



    }



    if (state.branch) {



        params.set('branch_id', state.branch);



    }



    if (state.user) {



        params.set('assigned_to', state.user);



    }



    if (state.source) {



        params.set('source', state.source);



        params.set('lead_source', state.source);



    }



    if (state.stage) {



        params.set('product_status', state.stage);



    }



    window.location.href = LEAD_PRODUCTS_BASE + '?' + params.toString();



};



window.viewConvertedProducts = function() {



    var dates = getFilterDates();



    var params = new URLSearchParams();



    params.set('product_status', 'converted');



    if (COMPANY_ID) {



        params.set('company_id', COMPANY_ID);



    }



    if (state.quick) {



        params.set('quick_date', state.quick);



    }



    if (dates.from) {



        params.set('date_from', dates.from);



    }



    if (dates.to) {



        params.set('date_to', dates.to);



    }



    if (state.branch) {



        params.set('branch_id', state.branch);



    }



    if (state.user) {



        params.set('assigned_to', state.user);



    }



    window.location.href = LEAD_PRODUCTS_BASE + '?' + params.toString();



};



window.viewPaymentCollection = function() {



    var dates = getFilterDates();



    var params = new URLSearchParams();



    if (COMPANY_ID) {



        params.set('company_id', COMPANY_ID);



    }



    if (state.quick) {



        params.set('quick_date', state.quick);



    }



    if (dates.from) {



        params.set('date_from', dates.from);



    }



    if (dates.to) {



        params.set('date_to', dates.to);



    }



    if (state.branch) {



        params.set('branch_id', state.branch);



    }



    if (state.user) {



        params.set('sales_executive_id', state.user);



        params.set('user_id', state.user);



    }



    window.location.href = '{{ route("reports.crm.payment-collection") }}?' + params.toString();



};



window.navigateToTasks = function(tab) {



    var params = new URLSearchParams();



    params.set('tab', tab || 'today');



    if (COMPANY_ID) {



        params.set('company_id', COMPANY_ID);



    }



    if (state.branch) {



        params.set('branch_id', state.branch);



    }



    if (state.user) {



        params.set('user_id', state.user);



    }



    window.location.href = '{{ route("tasks.index") }}?' + params.toString();



};



window.navigateToTodayCalls = function() {



    var now = new Date();



    var pad = function(n) { return String(n).padStart(2, '0'); };



    var todayStr = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());



    var params = new URLSearchParams();



    params.set('date_from', todayStr);



    params.set('date_to', todayStr);



    if (COMPANY_ID) {



        params.set('company_id', COMPANY_ID);



    }



    if (state.branch) {



        params.set('branch_id', state.branch);



    }



    if (state.user) {



        params.set('user_id', state.user);



    }



    window.location.href = '{{ route("leads.calls.index") }}?' + params.toString();



};



window.navigateToFunnelStage = function(stageVal) {



    var dates = getFilterDates();



    var params = new URLSearchParams();



    if (stageVal) {



        params.set('product_status', stageVal);



    }



    if (COMPANY_ID) {



        params.set('company_id', COMPANY_ID);



    }



    if (state.quick) {



        params.set('quick_date', state.quick);



    }



    if (dates.from) {



        params.set('date_from', dates.from);



    }



    if (dates.to) {



        params.set('date_to', dates.to);



    }



    if (state.branch) {



        params.set('branch_id', state.branch);



    }



    if (state.user) {



        params.set('assigned_to', state.user);



    }



    window.location.href = LEAD_PRODUCTS_BASE + '?' + params.toString();



};



/* ── Pipeline Funnel ── */



function renderFunnel(f) {



    if (!f || !f.stages || !Array.isArray(f.stages) || f.stages.length === 0) {



        if (document.getElementById('daFunnelTotal')) document.getElementById('daFunnelTotal').textContent = '0 total';



        if (document.getElementById('daFunnelBody')) {



            document.getElementById('daFunnelBody').innerHTML = '<div style="padding:24px;text-align:center;color:#94a3b8;font-size:13px">No pipeline funnel data available.</div>';



        }



        return;



    }



    if (document.getElementById('daFunnelTotal')) {



        document.getElementById('daFunnelTotal').textContent = (f.total || 0) + ' total';



    }



    var counts = f.stages.map(function(s) { return Number(s.count) || 0; });



    var maxCount = counts.length ? Math.max.apply(null, counts) : 1;



    if (!maxCount || maxCount <= 0 || !isFinite(maxCount)) maxCount = 1;



    var rows = f.stages.map(function(s) {



        var cnt  = Number(s.count) || 0;



        var barW = Math.min(100, Math.max(0, Math.round(cnt / maxCount * 100)));



        var c    = s.color || { bg: '#eff6ff', text: '#2563eb', border: '#bfdbfe' };



        var textColor = c.text || '#2563eb';



        var bgColor = c.bg || '#eff6ff';



        var borderColor = c.border || '#bfdbfe';



        var stageKey = s.key || s.id || s.label || '';



        var safeKey  = String(stageKey).replace(/'/g, "\\'");



        return '<div class="da-funnel-row" onclick="navigateToFunnelStage(\'' + safeKey + '\')" style="cursor:pointer;transition:transform .15s ease;" title="Click to view ' + (s.label || 'Stage') + ' leads">' +



            '<div class="da-funnel-top">' +



            '<div class="da-funnel-label" style="color:' + textColor + ';cursor:pointer;">' +



            (s.label || 'Stage') +



            '</div>' +



            '<div class="da-funnel-right">' +



            '<span class="da-funnel-pct" style="background:' + bgColor + ';color:' + textColor + ';border:1px solid ' + borderColor + '">' + (s.percent || 0) + '%</span>' +



            '<span class="da-funnel-count" style="color:' + textColor + ';">' + cnt + '</span></div></div>' +



            '<div class="da-bar-outer"><div class="da-bar-inner" style="width:' + barW + '%;background:' + textColor + '"></div></div></div>';



    }).join('');



    var widths = [100, 85, 72, 60, 50, 40];



    var visual = '<div class="da-funnel-visual"><div class="da-funnel-visual-title">Visual Funnel</div>' +



        f.stages.map(function(s, i) {



            var w  = widths[i] || 35;



            var ml = (100 - w) / 2;



            var c  = s.color || { text: '#fe5f04' };



            var textColor = c.text || '#fe5f04';



            var cnt = Number(s.count) || 0;



            var stageKey = s.key || s.id || s.label || '';



            var safeKey  = String(stageKey).replace(/'/g, "\\'");



            return '<div class="da-funnel-step" onclick="navigateToFunnelStage(\'' + safeKey + '\')" style="margin-left:' + ml + '%;width:' + w + '%;margin-bottom:3px;cursor:pointer;" title="Click to view ' + (s.label || 'Stage') + ' leads">' +



                '<div class="da-funnel-step-inner" style="background:' + textColor + ';opacity:' + (0.65 + i * 0.07) + '">' +



                '<span>' + (s.label || 'Stage') + '</span><span>' + cnt + '</span></div></div>';



        }).join('') + '</div>';



    if (document.getElementById('daFunnelBody')) {



        document.getElementById('daFunnelBody').innerHTML = rows + visual;



    }



}



window.navigateToSource = function(sourceVal) {



    var dates = getFilterDates();



    var params = new URLSearchParams();



    if (sourceVal) {



        params.set('lead_source', sourceVal);



    }



    if (state.quick) {



        params.set('quick_date', state.quick);



    }



    if (dates.from) {



        params.set('date_from', dates.from);



    }



    if (dates.to) {



        params.set('date_to', dates.to);



    }



    if (state.branch) {



        params.set('branch_id', state.branch);



    }



    if (state.user) {



        params.set('assigned_to', state.user);



    }



    if (state.stage) {



        params.set('lead_status', state.stage);



    }



    window.location.href = LEAD_BASE + '?' + params.toString();



};



window.navigateToBranch = function(branchId, statusVal) {



    var dates = getFilterDates();



    var params = new URLSearchParams();



    if (branchId) params.set('branch_id', branchId);



    if (statusVal) params.set('lead_status', statusVal);



    if (COMPANY_ID) params.set('company_id', COMPANY_ID);



    if (state.quick) params.set('quick_date', state.quick);



    if (dates.from) params.set('date_from', dates.from);



    if (dates.to) params.set('date_to', dates.to);



    if (state.user) params.set('assigned_to', state.user);



    if (state.source) params.set('lead_source', state.source);



    window.location.href = LEAD_BASE + '?' + params.toString();



};



window.navigateToUser = function(userId, statusVal) {



    var dates = getFilterDates();



    var params = new URLSearchParams();



    if (userId === 'unassigned') {



        params.set('assigned_to', 'unassigned');



    } else if (userId) {



        params.set('assigned_to', userId);



    }



    if (statusVal) params.set('lead_status', statusVal);



    if (COMPANY_ID) params.set('company_id', COMPANY_ID);



    if (state.quick) params.set('quick_date', state.quick);



    if (dates.from) params.set('date_from', dates.from);



    if (dates.to) params.set('date_to', dates.to);



    if (state.branch) params.set('branch_id', state.branch);



    if (state.source) params.set('lead_source', state.source);



    window.location.href = LEAD_BASE + '?' + params.toString();



};



/* ── Source Distribution ── */



function renderSources(sd, payModes) {



    document.getElementById('daSourceTotal').textContent = sd.total + ' leads';



    var emojiMap = { reference:'👥', ad_campaign:'📢', direct_visit:'🚶', invitation:'💌', cold_outreach:'📞', social_media:'📱', website:'ðŸŒ', unassigned:'â“' };



    var colorMap = { reference:'#2563eb', ad_campaign:'#dc2626', direct_visit:'#16a34a', invitation:'#7c3aed', cold_outreach:'#b45309', social_media:'#0284c7', website:'#059669', unassigned:'#94a3b8' };



    var maxSrc   = Math.max.apply(null, sd.sources.map(function(s) { return s.count; })) || 1;



    var rows = sd.sources.map(function(s) {



        var barW  = Math.round(s.count / maxSrc * 100);



        var color = colorMap[s.key] || '#7c7c7c';



        var emoji = emojiMap[s.key] || '📌';



        var sourceKey = s.key || s.id || s.label || '';



        var safeKey  = String(sourceKey).replace(/'/g, "\\'");



        return '<div class="da-source-row" onclick="navigateToSource(\'' + safeKey + '\')" style="cursor:pointer;transition:transform .15s ease;" title="Click to view ' + (s.label || 'Source') + ' leads">' +



            '<div class="da-source-top">' +



            '<div class="da-source-label" style="cursor:pointer;"><span>' + emoji + '</span>' + (s.label || 'Source') + '</div>' +



            '<div style="display:flex;align-items:center;gap:7px">' +



            '<span style="font-size:10px;color:var(--da-muted);font-weight:600">' + (s.percent || 0) + '%</span>' +



            '<span style="font-size:14px;font-weight:800;color:' + color + ';">' + s.count + '</span></div></div>' +



            '<div class="da-bar-outer" style="height:6px"><div class="da-bar-inner" style="width:' + barW + '%;background:' + color + '"></div></div></div>';



    }).join('');



    // Payment modes mini section



    var modeIcons  = { cash:'💵', bank_transfer:'ðŸ¦', cheque:'ðŸ“', upi:'📱', card:'💳' };



    var modeColors = { cash:'#16a34a', bank_transfer:'#2563eb', cheque:'#7c3aed', upi:'#ea580c', card:'#0284c7' };



    var modeHtml   = '';



    if (payModes && payModes.length) {



        modeHtml = '<div style="margin-top:18px;padding-top:14px;border-top:1px solid #f3f0f6">' +



            '<div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--da-muted);margin-bottom:10px">Payments by Mode</div>' +



            payModes.map(function(pm) {



                return '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">' +



                    '<div style="display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:#374151">' +



                    '<span>' + (modeIcons[pm.mode] || '💰') + '</span>' + pm.mode_label +



                    '<span style="font-size:10px;color:var(--da-muted)">(' + pm.txn_count + ')</span></div>' +



                    '<span style="font-size:13px;font-weight:800;color:' + (modeColors[pm.mode] || '#374151') + '">' + fmt(pm.total) + '</span></div>';



            }).join('') + '</div>';



    }



    document.getElementById('daSourceBody').innerHTML = rows + modeHtml;



}



/* ── 6-Month Trend ── */



function renderTrend(months) {



    var el = document.getElementById('daTrendBody');



    if (!el || !months || !Array.isArray(months)) return;



    var maxVal = Math.max.apply(null, months.map(function(m) { return m.total; })) || 1;



    var cols   = months.map(function(m) {



        var bh = Math.round(m.total / maxVal * 100);



        var wh = Math.round(m.convert  / maxVal * 100);



        var lh = Math.round(m.lost / maxVal * 100);



        return '<div class="da-trend-col">' +



            '<div class="da-trend-total">' + m.total + '</div>' +



            '<div class="da-trend-bars">' +



            '<div class="da-trend-bar" style="height:' + bh + '%;background:var(--da-orange)" title="Total:' + m.total + '"></div>' +



            '<div class="da-trend-bar" style="height:' + wh + '%;background:var(--da-green)"  title="Convert:' + m.convert + '"></div>' +



            '<div class="da-trend-bar" style="height:' + lh + '%;background:#fca5a5"          title="Lost:'  + m.lost  + '"></div>' +



            '</div><div class="da-trend-lbl">' + m.month_short + '</div></div>';



    }).join('');



    var vals = months.map(function(m) {



        return '<div class="da-trend-val-item"><div class="da-trend-val-lbl">Convert ₹</div><div class="da-trend-val-num">' + (m.convert_value >= 100000 ? (m.convert_value/100000).toFixed(1)+'L' : Math.round(m.convert_value).toLocaleString('en-IN')) + '</div></div>';



    }).join('');



    document.getElementById('daTrendBody').innerHTML =



        '<div class="da-trend-cols">' + cols + '</div>' +



        '<div class="da-trend-values">' + vals + '</div>';



}



/* ── Branch Performance ── */



function renderBranchPerf(branches) {



    if (!branches.length) { document.getElementById('daBranchBody').innerHTML = empty('ðŸ¢','No branch data'); return; }



    var rankColors = ['#fe5f04','#7c3aed','#2563eb','#16a34a','#b45309'];



    var maxVal = branches.reduce(function(m, b) {



        var val = b.converted_value !== undefined ? b.converted_value : (b.won_value || 0);



        return Math.max(m, val);



    }, 1);



    var rows = branches.map(function(b, i) {



        var rc        = rankColors[i] || '#9ca3af';



        var convVal   = b.converted_value !== undefined ? b.converted_value : (b.won_value || 0);



        var convCnt   = b.converted_count !== undefined ? b.converted_count : (b.converted_leads !== undefined ? b.converted_leads : (b.won_leads || 0));



        var convPct   = b.converted_percentage !== undefined ? b.converted_percentage : (b.conversion_rate || 0);



        var bpct      = Math.round(convVal / maxVal * 100);



        var branchArg = b.branch_id ? b.branch_id : "''";



        return '<tr onclick="navigateToBranch(' + branchArg + ')" style="cursor:pointer;" title="Click to view leads for ' + (b.branch_name || 'Branch') + '">' +



            '<td><div class="da-rank" style="background:' + rc + '20;color:' + rc + '">' + (i+1) + '</div></td>' +



            '<td><div style="font-size:13px;font-weight:700;color:var(--da-text)">' + b.branch_name + '</div>' +



            '<div style="height:3px;background:#f0eef2;border-radius:2px;margin-top:5px;width:100%"><div style="height:100%;width:' + bpct + '%;background:' + rc + ';border-radius:2px"></div></div></td>' +



            '<td style="text-align:right;font-weight:700;color:#374151">' + b.total_leads + '</td>' +



            '<td style="text-align:right;font-weight:700;color:var(--da-green);cursor:pointer;" onclick="event.stopPropagation();navigateToBranch(' + branchArg + ',\'converted\')" title="Click to view converted leads for ' + (b.branch_name || 'Branch') + '">' + convCnt + '</td>' +



            '<td style="text-align:right;font-weight:800;color:' + rc + '">' + fmtL(convVal) + '</td>' +



            '<td style="text-align:right">' +



            '<span style="font-size:11px;font-weight:700;padding:2px 7px;border-radius:20px;background:' + (convPct>=50?'#f0fdf4':'#fffbeb') + ';color:' + (convPct>=50?'#16a34a':'#b45309') + '">' + convPct + '%</span>' +



            '</td></tr>';



    }).join('');



    document.getElementById('daBranchBody').innerHTML =



        '<table class="da-perf-tbl"><thead><tr>' +



        '<th>#</th><th>Branch</th><th style="text-align:right">Leads</th><th style="text-align:right">Converted Count</th><th style="text-align:right">Converted Value</th><th style="text-align:right">Converted %</th>' +



        '</tr></thead><tbody>' + rows + '</tbody></table>';



}



/* ── Team Performance ── */



function renderTeamPerf(team) {



    if (!team.length) { document.getElementById('daTeamBody').innerHTML = empty('👥','No team data for selected filters'); return; }



    var maxVal = team.reduce(function(m, u) { return Math.max(m, u.convert_value); }, 1);



    var rows = team.map(function(u, i) {



        var mc      = avColor(u.user_id);



        var tpct    = Math.round(u.convert_value / maxVal * 100);



        var userArg = u.user_id ? u.user_id : "'unassigned'";



        return '<tr onclick="navigateToUser(' + userArg + ')" style="cursor:pointer;" title="Click to view leads for ' + (u.user_name || 'Member') + '">' +



            '<td><div class="da-rank" style="background:' + mc + '20;color:' + mc + '">' + (i+1) + '</div></td>' +



            '<td><div style="display:flex;align-items:center;gap:8px">' +



            '<div class="da-member-av" style="background:' + mc + '">' + (u.user_name ? u.user_name.charAt(0).toUpperCase() : '?') + '</div>' +



            '<div><div style="font-size:12px;font-weight:700;color:var(--da-text)">' + u.user_name + '</div>' +



            '<div style="font-size:10px;color:var(--da-muted)">' + (u.role || 'Staff') + '</div></div></div>' +



            '<div style="height:3px;background:#f0eef2;border-radius:2px;margin-top:6px"><div style="height:100%;width:' + tpct + '%;background:' + mc + ';border-radius:2px"></div></div></td>' +



            '<td style="text-align:right;font-weight:700;color:#374151">' + u.total_leads + '</td>' +



            '<td style="text-align:right"><span style="color:var(--da-green);font-weight:700;cursor:pointer;" onclick="event.stopPropagation();navigateToUser(' + userArg + ',\'converted\')" title="Click to view converted leads">' + u.convert_leads + ' C</span> <span style="color:var(--da-red);font-weight:700">' + u.lost_leads + 'L</span></td>' +



            '<td style="text-align:right;font-weight:800;color:' + mc + '">' + fmtL(u.convert_value) + '</td></tr>';



    }).join('');



    document.getElementById('daTeamBody').innerHTML =



        '<table class="da-perf-tbl"><thead><tr>' +



        '<th>#</th><th>Member</th><th style="text-align:right">Leads</th><th style="text-align:right">C/L</th><th style="text-align:right">Convert Value</th>' +



        '</tr></thead><tbody>' + rows + '</tbody></table>';



}



/* ── Recent Call Updates ── */



function renderFollowups(fu) {



    if (!fu || !fu.items || !fu.items.length) {



        document.getElementById('daFollowupBody').innerHTML = empty('📭','No recent call updates');



        return;



    }



    var html = fu.items.map(function(f) {



        var oc = f.outcome_color || { bg:'#f5f4f6', text:'#7c7c7c' };



        var leadId = f.lead?.id;



        var clickAttr = leadId ? 'onclick="window.location=\'' + LEAD_BASE + '/' + leadId + '\'" style="cursor:pointer;"' : '';



        var callTimeStr = '';



        if (f.called_at_formatted) {



            callTimeStr = f.called_at_formatted;



        } else if (f.called_at) {



            var parsed = new Date(f.called_at);



            if (!isNaN(parsed.getTime())) {



                callTimeStr = parsed.toLocaleDateString([], {month:'short', day:'numeric'}) + ' ' + parsed.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});



            } else {



                callTimeStr = f.called_at;



            }



        }



        return '<div class="da-followup-item" ' + clickAttr + '>' +



            '<div class="da-followup-dot" style="background:' + oc.text + '"></div>' +



            '<div class="da-followup-body">' +



            '<div class="da-followup-company" style="font-weight:700;color:var(--da-dark);font-size:14px">' + (f.lead?.company_name || f.lead?.contact_name || ('Lead #' + (f.lead?.id || ''))) + '</div>' +



            '<div class="da-followup-meta">' + (f.lead?.contact_name || '') + (f.lead?.mobile_number ? ' Â· ' + f.lead.mobile_number : '') + '</div>' +



            '<div class="da-followup-tags" style="margin-top:4px;display:flex;align-items:center;gap:5px;flex-wrap:wrap;">' +



            '<span class="da-pill" style="font-size:10px;background:' + oc.bg + ';color:' + oc.text + '">' + (f.outcome_label || f.outcome || 'Call Update') + '</span>' +



            (f.outcome_subcategory_label ? '<span class="da-pill" style="font-size:10px;background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe">' + f.outcome_subcategory_label + '</span>' : '') +



            (f.notes ? '<span style="font-size:11px;color:var(--da-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:220px">' + f.notes + '</span>' : '') +



            '</div>' +



            '<div style="font-size:11px;color:var(--da-muted);margin-top:4px">' +



            (f.lead?.assigned_to?.name ? 'Assigned to: <strong>' + f.lead.assigned_to.name + '</strong>' : '') +



            (f.logged_by?.name ? ' Â· By: ' + f.logged_by.name : '') +



            '</div>' +



            '</div>' +



            '<div style="margin-left:auto;display:flex;flex-direction:column;align-items:flex-end;gap:4px">' +



            (callTimeStr ? '<div class="da-followup-time" style="font-weight:600">' + callTimeStr + '</div>' : (f.next_follow_up ? '<div class="da-followup-time" style="font-weight:600">' + f.next_follow_up + '</div>' : '')) +



            (leadId ? '<span style="font-size:11px;color:var(--da-orange);font-weight:700">View Lead →</span>' : '') +



            '</div></div>';



    }).join('');



    document.getElementById('daFollowupBody').innerHTML = html;



}



/* ── Reminders ── */



var _remindersData = null;



var _activeReminderTab = 'today';



window.switchReminderTab = function(tab, shouldScroll) {



    _activeReminderTab = tab;



    if (_remindersData) {



        drawRemindersList(_remindersData);



    }



    if (shouldScroll) {



        var card = document.getElementById('daReminderBody');



        if (card) {



            card.scrollIntoView({ behavior: 'smooth', block: 'center' });



        }



    }



};



function renderReminders(r) {



    _remindersData = r || {};



    drawRemindersList(_remindersData);



}



function drawRemindersList(r) {



    r = r || {};



    var todayCnt = r.today_count !== undefined ? r.today_count : (r.items ? r.items.length : 0);



    var overdueCnt = r.overdue_count !== undefined ? r.overdue_count : (r.overdue_items ? r.overdue_items.length : 0);



    var badgeContainer = document.getElementById('daReminderBadge');



    if (badgeContainer) {



        badgeContainer.innerHTML =



            '<button type="button" onclick="switchReminderTab(\'today\')" style="cursor:pointer;border:none;border-radius:12px;padding:3px 8px;font-size:11px;font-weight:700;' +



            (_activeReminderTab === 'today' ? 'background:var(--da-orange);color:#fff;' : 'background:#f5f4f6;color:var(--da-dark);') + '">Today (' + todayCnt + ')</button>' +



            '<button type="button" onclick="switchReminderTab(\'overdue\')" style="cursor:pointer;border:none;border-radius:12px;padding:3px 8px;font-size:11px;font-weight:700;' +



            (_activeReminderTab === 'overdue' ? 'background:var(--da-red);color:#fff;' : 'background:#fef2f2;color:var(--da-red);') + '">Overdue (' + overdueCnt + ')</button>';



    }



    var items = _activeReminderTab === 'overdue' ? (r.overdue_items || []) : (r.items || []);



    if (!items.length) {



        var emptyMsg = _activeReminderTab === 'overdue' ? 'No overdue reminders' : 'No pending reminders today';



        document.getElementById('daReminderBody').innerHTML = empty(_activeReminderTab === 'overdue' ? '🎉' : '✅', emptyMsg);



        return;



    }



    var priBg  = { low:'#f0fdf4', medium:'#fffbeb', high:'#fef2f2' };



    var priClr = { low:'#16a34a', medium:'#b45309', high:'#dc2626' };



    var html = items.map(function(rem) {



        var bg  = priBg[rem.priority]  || '#f5f4f6';



        var clr = priClr[rem.priority] || '#7c7c7c';



        var overdue = rem.is_overdue || _activeReminderTab === 'overdue';



        var leadId = rem.lead?.id;



        var dateStr = '—';



        if (rem.remind_at) {



            var parsedDate = new Date(rem.remind_at);



            if (!isNaN(parsedDate.getTime())) {



                dateStr = parsedDate.toLocaleDateString([], {month:'short', day:'numeric'}) + ' ' + parsedDate.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});



            } else {



                dateStr = rem.remind_at;



            }



        }



        return '<div class="da-rem-item" ' + (leadId ? 'onclick="window.location=\'' + LEAD_BASE + '/' + leadId + '\'" style="cursor:pointer;' + (overdue ? 'background:#fffafa' : '') + '"' : 'style="' + (overdue ? 'background:#fffafa' : '') + '"') + '>' +



            '<div class="da-rem-ico" style="background:' + (overdue ? '#fef2f2' : '#f5f4f6') + '">' + (rem.type_icon || '📌') + '</div>' +



            '<div class="da-rem-body">' +



            '<div class="da-rem-title" style="font-weight:700;color:var(--da-dark)">' + rem.title + '</div>' +



            '<div class="da-rem-meta">' + (rem.lead?.company_name ? '<strong>' + rem.lead.company_name + '</strong>' : '—') + (rem.user?.name ? ' · ' + rem.user.name : '') + '</div>' +



            '<div class="da-rem-tags">' +



            '<span style="font-size:10px;font-weight:700;color:' + (overdue ? 'var(--da-red)' : 'var(--da-muted)') + '">' + dateStr + (overdue ? ' (Overdue)' : '') + '</span>' +



            '<span class="da-pill" style="font-size:10px;background:' + bg + ';color:' + clr + '">' + (rem.priority ? (rem.priority.charAt(0).toUpperCase() + rem.priority.slice(1)) : '—') + '</span>' +



            '</div></div>' +



            (leadId ? '<div style="margin-left:auto;font-size:11px;color:var(--da-orange);font-weight:700;white-space:nowrap;padding-left:6px">View Lead →</div>' : '') +



            '</div>';



    }).join('');



    document.getElementById('daReminderBody').innerHTML = html;



}



/* ── Recent Leads ── */



function renderRecentLeads(leads) {



    if (!leads.length) { document.getElementById('daRecentBody').innerHTML = empty('📋','No recent leads'); return; }



    var rows = leads.map(function(l) {



        var pc  = l.priority_color || { bg:'#f5f4f6', text:'#7c7c7c' };



        var ac  = avColor(l.id);



        return '<tr onclick="window.location=\'' + LEAD_BASE + '/' + l.id + '\'">' +



            '<td><div style="display:flex;align-items:center;gap:8px">' +



            '<div class="da-lead-co-av" style="background:' + ac + '">' + (l.company_name ? l.company_name.charAt(0).toUpperCase() : '?') + '</div>' +



            '<div><div class="da-lead-name">' + l.company_name + '</div><div class="da-lead-contact">' + l.contact_name + '</div></div></div></td>' +



            '<td style="font-family:monospace">' + l.mobile_number + '</td>' +



            '<td>' + (l.source_label || l.lead_source || '—') + '</td>' +



            '<td>' + '<span class="da-pill" style="background:' + pc.bg + ';color:' + pc.text + '">' + l.priority_label + '</span>' + '</td>' +



            '<td style="font-weight:800">' + l.deal_value_formatted + '</td>' +



            '<td>' + (l.assigned_to?.name || '—') + '</td>' +



            '<td>' + (l.branch?.name || '—') + '</td>' +



            '<td style="color:var(--da-muted)">' + l.lead_date + '</td>' +



        '</tr>';



    }).join('');



    document.getElementById('daRecentBody').innerHTML =



        '<table class="da-leads-tbl"><thead><tr>' +



        '<th>Lead</th><th>Mobile</th><th>Source</th><th>Priority</th><th>Deal Value</th><th>Assigned To</th><th>Branch</th><th>Date</th>' +



        '</tr></thead><tbody>' + rows + '</tbody></table>';



}



/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•



   BOOT



â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */



// Token is server-issued via SuperAdminDashboardWebController



// No localStorage needed — it's already set in API_TOKEN above



    if (typeof dashboardLoad === 'function') {



        dashboardLoad();



    } else {



        console.error('âŒ dashboardLoad not found');



    }



window.showToast = function(title, desc, type) {

    type = type || 'success';

    var container = document.getElementById('daCustomToastContainer');

    if (!container) {

        container = document.createElement('div');

        container.id = 'daCustomToastContainer';

        document.body.appendChild(container);

    }



    var toast = document.createElement('div');

    toast.className = 'da-toast-alert' + (type === 'error' ? ' da-toast-error' : '');



    var iconSymbol = type === 'error' ? '✕' : '✓';

    var descHtml = desc ? ('<p class="da-toast-desc">' + escapeHtml(desc) + '</p>') : '';



    toast.innerHTML = 

        '<div class="da-toast-icon">' + iconSymbol + '</div>' +

        '<div class="da-toast-body">' +

            '<h4 class="da-toast-title">' + escapeHtml(title) + '</h4>' +

            descHtml +

        '</div>' +

        '<button type="button" class="da-toast-close" onclick="this.parentElement.remove()">&times;</button>';



    container.appendChild(toast);



    setTimeout(function() {

        toast.classList.add('hiding');

        setTimeout(function() {

            if (toast.parentNode) toast.parentNode.removeChild(toast);

        }, 300);

    }, 3500);

};



window.openEditProspectDateModal = function(leadId, piId, currentDateRaw, companyName, expectedAmount, leadProductId) {

    var leadIdEl = document.getElementById('daEditLeadId');

    var piIdEl = document.getElementById('daEditPiId');

    var leadProductIdEl = document.getElementById('daEditLeadProductId');

    var newDateEl = document.getElementById('daEditNewDate');

    var expectedAmountEl = document.getElementById('daEditExpectedAmount');

    var reasonEl = document.getElementById('daEditReason');

    var remarksEl = document.getElementById('daEditRemarks');

    var errorMsgEl = document.getElementById('daEditDateErrorMessage');

    var companyNameEl = document.getElementById('daEditDateCompanyName');



    if (leadIdEl) leadIdEl.value = (leadId && leadId !== 'null') ? leadId : '';

    if (piIdEl) piIdEl.value = (piId && piId !== 'null') ? piId : '';

    if (leadProductIdEl) leadProductIdEl.value = (leadProductId && leadProductId !== 'null') ? leadProductId : '';

    if (newDateEl) newDateEl.value = currentDateRaw || '';

    if (expectedAmountEl) expectedAmountEl.value = (expectedAmount !== undefined && expectedAmount !== null && expectedAmount !== 'null' && expectedAmount !== '') ? expectedAmount : '';

    if (reasonEl) reasonEl.value = '';

    if (remarksEl) remarksEl.value = '';

    if (errorMsgEl) errorMsgEl.style.display = 'none';

    if (companyNameEl) companyNameEl.textContent = 'Company: ' + (companyName || 'Prospect Item');



    if (typeof window.toggleDateChangeRemarksVisibility === 'function') {

        window.toggleDateChangeRemarksVisibility();

    }



    var modal = document.getElementById('daEditProspectDateModal');

    if (modal) modal.style.display = 'flex';

};



window.closeEditProspectDateModal = function() {

    var modal = document.getElementById('daEditProspectDateModal');

    if (modal) modal.style.display = 'none';

};



window.toggleDateChangeRemarksVisibility = function() {

    var reasonSelect = document.getElementById('daEditReason');

    var remarksAsterisk = document.getElementById('daRemarksRequiredAsterisk');

    var remarksTextarea = document.getElementById('daEditRemarks');



    if (reasonSelect && reasonSelect.value === 'Others') {

        if (remarksAsterisk) remarksAsterisk.style.display = 'inline';

        if (remarksTextarea) remarksTextarea.required = true;

    } else {

        if (remarksAsterisk) remarksAsterisk.style.display = 'none';

        if (remarksTextarea) remarksTextarea.required = false;

    }

};



window.submitProspectDateUpdate = function(event) {

    if (event) event.preventDefault();



    var leadId = document.getElementById('daEditLeadId')?.value || '';

    var piId = document.getElementById('daEditPiId')?.value || '';

    var leadProductId = document.getElementById('daEditLeadProductId')?.value || '';

    var newDate = document.getElementById('daEditNewDate')?.value || '';

    var expectedAmount = document.getElementById('daEditExpectedAmount')?.value || '';

    var reason = document.getElementById('daEditReason')?.value || '';

    var remarks = document.getElementById('daEditRemarks')?.value || '';

    var errorMsgEl = document.getElementById('daEditDateErrorMessage');

    var saveBtn = document.getElementById('daEditSaveBtn');



    if (!newDate) {

        if (errorMsgEl) {

            errorMsgEl.textContent = 'Please select a new date.';

            errorMsgEl.style.display = 'block';

        }

        return;

    }



    if (!reason) {

        if (errorMsgEl) {

            errorMsgEl.textContent = 'Please select a reason for the date change.';

            errorMsgEl.style.display = 'block';

        }

        return;

    }



    if (reason === 'Others' && !remarks.trim()) {

        if (errorMsgEl) {

            errorMsgEl.textContent = 'Remarks are required when reason is "Others".';

            errorMsgEl.style.display = 'block';

        }

        return;

    }



    if (errorMsgEl) errorMsgEl.style.display = 'none';

    if (saveBtn) {

        saveBtn.disabled = true;

        saveBtn.textContent = 'Updating...';

    }



    var token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';



    fetch('{{ url("/dashboard/update-prospect-date") }}', {

        method: 'POST',

        headers: {

            'Content-Type': 'application/json',

            'X-CSRF-TOKEN': token,

            'Accept': 'application/json'

        },

        body: JSON.stringify({

            lead_id: leadId ? parseInt(leadId) : null,

            pi_id: piId ? parseInt(piId) : null,

            lead_product_id: leadProductId ? parseInt(leadProductId) : null,

            new_date: newDate,

            expected_amount: expectedAmount ? parseFloat(expectedAmount) : null,

            reason: reason,

            remarks: remarks

        })

    })

    .then(function(res) { return res.json(); })

    .then(function(data) {

        if (saveBtn) {

            saveBtn.disabled = false;

            saveBtn.textContent = 'Update Date';

        }



        if (data.success) {

            window.closeEditProspectDateModal();



            // 1. REALTIME IN-MEMORY UPDATE & DOM RE-RENDER

            if (typeof currentLoadedLeads !== 'undefined' && Array.isArray(currentLoadedLeads)) {

                var targetLeadId = leadId ? parseInt(leadId) : null;

                var targetPiId = piId ? parseInt(piId) : null;

                var targetLpId = leadProductId ? parseInt(leadProductId) : null;



                currentLoadedLeads.forEach(function(item) {

                    var match = false;

                    if (targetPiId && item.pi_id && item.pi_id == targetPiId) {

                        match = true;

                    } else if (targetLpId && item.lead_product_id && item.lead_product_id == targetLpId) {

                        match = true;

                    } else if (!targetPiId && !targetLpId && targetLeadId && item.lead_id == targetLeadId) {

                        match = true;

                    }



                    if (match) {

                        item.closure_date = data.closure_date;

                        item.closure_date_raw = data.closure_date_raw;

                        if (data.expected_value !== undefined && data.expected_value !== null) {

                            item.expected_value = data.expected_value;

                        }

                    }

                });



                if (typeof filterSubmodalViews === 'function') {

                    filterSubmodalViews();

                }

            }



            if (typeof Swal !== 'undefined') {

                Swal.fire({

                    icon: 'success',

                    title: 'Date Updated',

                    text: data.message || 'Date updated successfully and recorded in timeline.',

                    timer: 2000,

                    showConfirmButton: false

                });

            } else {

                window.showToast('Date Updated Successfully', data.message || 'Date updated & recorded in project timeline.', 'success');

            }



            // 2. BACKGROUND SERVER SYNC

            if (window.currentBranchHotLeadsTarget && typeof window.openBranchHotLeadsModal === 'function') {

                window.openBranchHotLeadsModal(window.currentBranchHotLeadsTarget, window.currentBranchHotLeadsTargetName);

            }

        } else {

            if (errorMsgEl) {

                errorMsgEl.textContent = data.message || 'Failed to update date.';

                errorMsgEl.style.display = 'block';

            }

        }

    })

    .catch(function(err) {

        if (saveBtn) {

            saveBtn.disabled = false;

            saveBtn.textContent = 'Update Date';

        }

        if (errorMsgEl) {

            errorMsgEl.textContent = 'An error occurred while updating the date.';

            errorMsgEl.style.display = 'block';

        }

        console.error(err);

    });

};



window.daCstUsers = @json(\App\Http\Controllers\SuperAdminDashboardController::getActiveCstUsers());

window.daSalesUsers = @json(\App\Http\Controllers\SuperAdminDashboardController::getActiveSalesUsers());



window.openAssignExecutiveModal = function(leadId, type, companyName) {

    var leadIdEl = document.getElementById('daAssignLeadId');

    var typeEl = document.getElementById('daAssignType');

    var titleEl = document.getElementById('daAssignModalTitle');

    var companyNameEl = document.getElementById('daAssignCompanyName');

    var labelEl = document.getElementById('daAssignSelectLabel');

    var selectEl = document.getElementById('daAssignUserSelect');

    var errorMsgEl = document.getElementById('daAssignErrorMessage');



    if (!leadIdEl || !selectEl) return;



    leadIdEl.value = leadId || '';

    typeEl.value = type || 'sales';

    if (errorMsgEl) errorMsgEl.style.display = 'none';



    if (companyNameEl) {

        companyNameEl.textContent = 'Company: ' + (companyName || 'Prospect Item');

    }



    if (type === 'cst') {

        if (titleEl) titleEl.textContent = 'Allocate CST Person';

        if (labelEl) labelEl.innerHTML = 'Select CST Department User <span style="color:#ef4444;">*</span>';

    } else {

        if (titleEl) titleEl.textContent = 'Assign Sales Person';

        if (labelEl) labelEl.innerHTML = 'Select Sales Department User <span style="color:#ef4444;">*</span>';

    }



    var users = (type === 'cst') ? (window.daCstUsers || []) : (window.daSalesUsers || []);



    function populateOptions(userList) {

        selectEl.innerHTML = '<option value="">-- Select ' + (type === 'cst' ? 'CST Person' : 'Sales Person') + ' --</option>';

        if (Array.isArray(userList) && userList.length > 0) {

            userList.forEach(function(u) {

                var opt = document.createElement('option');

                opt.value = u.id;

                opt.textContent = u.name;

                selectEl.appendChild(opt);

            });

        } else {

            selectEl.innerHTML = '<option value="">No active users found</option>';

        }

    }



    if (users && users.length > 0) {

        populateOptions(users);

    } else {

        selectEl.innerHTML = '<option value="">Loading active users...</option>';

        fetch('{{ url("/dashboard/lead-assignees-list") }}')

            .then(function(res) { return res.json(); })

            .then(function(data) {

                if (data.success) {

                    window.daCstUsers = data.cst_users || [];

                    window.daSalesUsers = data.sales_users || [];

                    populateOptions(type === 'cst' ? window.daCstUsers : window.daSalesUsers);

                }

            })

            .catch(function(err) {

                console.error('Failed to load assignees list', err);

                selectEl.innerHTML = '<option value="">Error loading users</option>';

            });

    }



    var modal = document.getElementById('daAssignLeadExecutiveModal');

    if (modal) modal.style.display = 'flex';

};



window.closeAssignExecutiveModal = function() {

    var modal = document.getElementById('daAssignLeadExecutiveModal');

    if (modal) modal.style.display = 'none';

};



window.submitLeadAssigneeUpdate = function(event) {

    if (event) event.preventDefault();



    var leadId = document.getElementById('daAssignLeadId')?.value || '';

    var type   = document.getElementById('daAssignType')?.value || '';

    var userId = document.getElementById('daAssignUserSelect')?.value || '';

    var submitBtn = document.getElementById('daAssignSubmitBtn');

    var errorMsg = document.getElementById('daAssignErrorMessage');



    if (!leadId || !userId) {

        if (errorMsg) {

            errorMsg.textContent = 'Please select a valid user.';

            errorMsg.style.display = 'block';

        }

        return;

    }



    if (errorMsg) errorMsg.style.display = 'none';

    if (submitBtn) {

        submitBtn.disabled = true;

        submitBtn.textContent = 'Saving...';

    }



    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';



    fetch('{{ url("/dashboard/update-lead-assignee") }}', {

        method: 'POST',

        headers: {

            'Content-Type': 'application/json',

            'Accept': 'application/json',

            'X-CSRF-TOKEN': csrfToken

        },

        body: JSON.stringify({

            lead_id: parseInt(leadId),

            type: type,

            user_id: parseInt(userId)

        })

    })

    .then(function(res) { return res.json(); })

    .then(function(data) {

        if (submitBtn) {

            submitBtn.disabled = false;

            submitBtn.textContent = 'Save Allocation';

        }



        if (data.success) {

            window.closeAssignExecutiveModal();



            if (typeof currentLoadedLeads !== 'undefined' && Array.isArray(currentLoadedLeads)) {

                currentLoadedLeads.forEach(function(l) {

                    if (l.lead_id == leadId) {

                        if (type === 'sales') {

                            l.sales_person_name = data.user_name;

                            l.executive_name = data.user_name;

                        } else if (type === 'cst') {

                            l.cst_person_name = data.user_name;

                        }

                    }

                });



                if (typeof filterSubmodalViews === 'function') {

                    filterSubmodalViews();

                }

            }



            if (typeof Swal !== 'undefined') {

                Swal.fire({

                    icon: 'success',

                    title: 'Updated!',

                    text: data.message || 'Assignee updated successfully.',

                    timer: 2000,

                    showConfirmButton: false

                });

            } else if (typeof window.showToast === 'function') {

                window.showToast('Assignee Updated', data.message || 'Assignee updated successfully.', 'success');

            } else {

                alert(data.message || 'Assignee updated successfully.');

            }

        } else {

            if (errorMsg) {

                errorMsg.textContent = data.message || 'Failed to update assignee.';

                errorMsg.style.display = 'block';

            }

        }

    })

    .catch(function(err) {

        if (submitBtn) {

            submitBtn.disabled = false;

            submitBtn.textContent = 'Save Allocation';

        }

        if (errorMsg) {

            errorMsg.textContent = 'An error occurred while saving. Please try again.';

            errorMsg.style.display = 'block';

        }

        console.error('Error updating assignee:', err);

    });

};



}());



});



</script>



@endpush



