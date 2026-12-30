{{-- FILE: resources/views/settings/quotation.blade.php --}}
@extends('layouts.app')

@section('title', 'Quotation Settings — myAgenci.ai')

@push('styles')
<style>
/* ===== QUOTATION SETTINGS PAGE ===== */

/* TinyMCE editor */
.tox-tinymce {
    border: 1px solid #e1dee3 !important;
    border-radius: 9px !important;
}
.tox .tox-toolbar,
.tox .tox-toolbar__overflow,
.tox .tox-toolbar__primary {
    background: #fcfcfc !important;
}

.settings-container {
    display: grid;
    grid-template-columns: 240px 1fr;
    gap: 0;
    min-height: calc(100vh - 72px);
}

/* ─── Left Nav ──────────────────────────────────────────── */
.settings-nav {
    border-right: 1px solid #e1dee3;
    padding: 24px 16px;
    background: #fafafa;
    position: sticky;
    top: 72px;
    height: calc(100vh - 72px);
    overflow-y: auto;
}
.settings-nav-title {
    font-size: 11px;
    font-weight: 700;
    color: #9e9e9e;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    padding: 0 12px;
    margin-bottom: 8px;
}
.settings-nav-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 12px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 500;
    color: #4e4e4e;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s;
    margin-bottom: 2px;
}
.settings-nav-item:hover { background: #f0f0f0; color: #121212; }
.settings-nav-item.active {
    background: linear-gradient(135deg, #fff0e6, #fde8d8);
    color: #fe5f04;
    font-weight: 600;
    border: 1px solid #fdd5be;
}
.settings-nav-item .nav-icon {
    width: 28px; height: 28px;
    background: #f5f5f5;
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}
.settings-nav-item.active .nav-icon { background: #ffe8d4; }

/* ─── Main Panel ────────────────────────────────────────── */
.settings-panel {
    padding: 32px;
    overflow-y: auto;
    max-height: calc(100vh - 72px);
}

/* ─── Page Header ───────────────────────────────────────── */
.settings-page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 32px;
    padding-bottom: 24px;
    border-bottom: 1px solid #f0f0f0;
}
.page-title { font-size: 22px; font-weight: 700; color: #121212; margin-bottom: 4px; }
.page-subtitle { font-size: 14px; color: #8e8e8e; }

/* ─── Section Cards ─────────────────────────────────────── */
.settings-section {
    background: #fff;
    border: 1px solid #e8e5eb;
    border-radius: 14px;
    margin-bottom: 20px;
    overflow: clip;
    transition: box-shadow 0.2s;
}
.settings-section:hover { box-shadow: 0 4px 24px rgba(0,0,0,0.06); }

.section-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px 24px;
    border-bottom: 1px solid #f5f3f7;
    cursor: pointer;
    user-select: none;
}
.section-icon {
    width: 36px; height: 36px;
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}
.icon-brand   { background: #fff3e6; }
.icon-color   { background: #fff8e6; }
.icon-terms   { background: #e8f5e9; }
.icon-sig     { background: #f3e8ff; }
.icon-company { background: #e3f2fd; }
.icon-number  { background: #fce4ec; }
.icon-bank    { background: #e0f7fa; }

.section-title-text {
    flex-grow: 1;
}
.section-title-text h3 { font-size: 15px; font-weight: 600; color: #121212; margin-bottom: 2px; }
.section-title-text p  { font-size: 12px; color: #9e9e9e; }
.section-toggle { font-size: 18px; color: #c0c0c0; transition: transform 0.2s; }
.section-toggle.open { transform: rotate(180deg); }

.section-body { padding: 24px; }

/* ─── Form Elements ─────────────────────────────────────── */
.form-group { margin-bottom: 20px; }
.form-group:last-child { margin-bottom: 0; }
.form-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #2e2e2e;
    margin-bottom: 7px;
}
.form-label span { color: #fe5f04; }
.form-hint { font-size: 11px; color: #9e9e9e; margin-top: 5px; }

.form-input {
    width: 100%;
    padding: 9px 13px;
    border: 1px solid #e1dee3;
    border-radius: 9px;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    color: #121212;
    background: #fcfcfc;
    transition: border 0.15s, box-shadow 0.15s;
    outline: none;
}
.form-input:focus {
    border-color: #fe5f04;
    box-shadow: 0 0 0 3px rgba(254, 95, 4, 0.1);
    background: #fff;
}

.form-textarea {
    resize: vertical;
    min-height: 100px;
}

/* ─── File Upload ───────────────────────────────────────── */
.upload-zone {
    border: 2px dashed #e1dee3;
    border-radius: 12px;
    padding: 28px 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    background: #fafafa;
    position: relative;
}
.upload-zone:hover, .upload-zone.drag-over {
    border-color: #fe5f04;
    background: #fff8f4;
}
.upload-zone input[type="file"] {
    position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
}
.upload-icon { font-size: 32px; margin-bottom: 8px; }
.upload-label { font-size: 14px; font-weight: 600; color: #2e2e2e; margin-bottom: 4px; }
.upload-sub   { font-size: 12px; color: #9e9e9e; }

.file-preview {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 12px 16px;
    background: #f8f6fb;
    border: 1px solid #ede9f2;
    border-radius: 10px;
    margin-top: 12px;
}
.preview-img {
    height: 48px;
    max-width: 120px;
    object-fit: contain;
    border-radius: 6px;
}
.preview-sig {
    height: 40px;
    max-width: 160px;
    object-fit: contain;
}
.preview-actions { margin-left: auto; display: flex; gap: 8px; }
.btn-icon-danger {
    width: 28px; height: 28px;
    background: #fff0f0;
    border: 1px solid #ffcdd2;
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    color: #e53935;
    font-size: 13px;
    transition: all 0.15s;
}
.btn-icon-danger:hover { background: #ffcdd2; }

/* ─── Color Picker ──────────────────────────────────────── */
.color-picker-row {
    display: flex;
    align-items: center;
    gap: 12px;
}
.color-swatch {
    width: 44px; height: 44px;
    border-radius: 10px;
    border: 2px solid #e1dee3;
    cursor: pointer;
    overflow: hidden;
    flex-shrink: 0;
    position: relative;
}
.color-swatch input[type="color"] {
    position: absolute; inset: -4px;
    width: calc(100% + 8px); height: calc(100% + 8px);
    border: none; outline: none; cursor: pointer; padding: 0;
}
.color-hex-input {
    width: 120px;
    font-family: 'Courier New', monospace;
    font-size: 14px;
    letter-spacing: 1px;
}
.color-presets {
    display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px;
}
.preset-color {
    width: 28px; height: 28px;
    border-radius: 6px;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.15s;
}
.preset-color:hover, .preset-color.selected { border-color: #121212; transform: scale(1.1); }

/* ─── Quotation Number Preview ──────────────────────────── */
.number-preview {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    background: #f8f8f8;
    border: 1px solid #e1dee3;
    border-radius: 10px;
    font-family: 'Courier New', monospace;
    font-size: 16px;
    font-weight: 700;
    color: #121212;
    margin-top: 12px;
}
.number-preview .preview-label {
    font-size: 11px;
    color: #9e9e9e;
    font-family: 'Inter', sans-serif;
    font-weight: 500;
    margin-right: 4px;
}

/* ─── Two Column Grid ───────────────────────────────────── */
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; }

/* ─── Save Bar ──────────────────────────────────────────── */
.save-bar {
    position: fixed;
    bottom: 100px;
    margin: 0 -32px -32px;
    padding: 16px 32px;
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(8px);
    border-top: 1px solid #e8e5eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
    z-index: 20;
}
.save-status { font-size: 13px; color: #9e9e9e; }

.btn-save {
    display: flex; align-items: center; gap: 8px;
    padding: 10px 24px;
    background: linear-gradient(135deg, #fe5f04, #ff8c42);
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    font-family: 'Inter', sans-serif;
}
.btn-save:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(254,95,4,0.3); }
.btn-save:active { transform: translateY(0); }
.btn-save:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }

.btn-secondary {
    padding: 10px 20px;
    background: #fff;
    border: 1px solid #e1dee3;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 500;
    color: #4e4e4e;
    cursor: pointer;
    transition: all 0.15s;
    font-family: 'Inter', sans-serif;
}
.btn-secondary:hover { background: #f8f8f8; }

/* ─── Alert ─────────────────────────────────────────────── */
.alert-success {
    display: flex; align-items: center; gap: 10px;
    padding: 12px 16px;
    background: #e8f5e9;
    border: 1px solid #c8e6c9;
    border-radius: 10px;
    font-size: 14px;
    color: #2e7d32;
    margin-bottom: 24px;
}

/* ─── Preview Modal ─────────────────────────────────────── */
.preview-modal-overlay {
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.preview-modal-overlay.show { display: flex; }
.preview-modal {
    background: #fff;
    border-radius: 16px;
    width: 100%;
    max-width: 700px;
    max-height: 85vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}
.modal-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 20px 24px;
    border-bottom: 1px solid #f0f0f0;
}
.modal-header h3 { font-size: 16px; font-weight: 700; }
.modal-close {
    width: 32px; height: 32px;
    background: #f5f5f5;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
}

/* ─── Quotation PDF Preview ─────────────────────────────── */
.quotation-preview {
    padding: 32px;
    font-family: 'Inter', sans-serif;
}
.qp-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 24px;
    padding-bottom: 20px;
}
.qp-company-name { font-size: 20px; font-weight: 700; }
.qp-title { font-size: 28px; font-weight: 800; text-align: right; }
.qp-divider { height: 4px; border-radius: 2px; margin-bottom: 24px; }
.qp-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px; }
.qp-label { font-size: 11px; font-weight: 600; color: #9e9e9e; text-transform: uppercase; margin-bottom: 4px; }
.qp-val { font-size: 13px; color: #121212; }
.qp-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
.qp-table th { font-size: 11px; text-transform: uppercase; padding: 10px 12px; text-align: left; }
.qp-table td { padding: 10px 12px; font-size: 13px; border-bottom: 1px solid #f5f5f5; }
.qp-totals { display: flex; justify-content: flex-end; margin-bottom: 24px; }
.qp-totals-box { width: 240px; }
.qp-total-row { display: flex; justify-content: space-between; font-size: 13px; padding: 5px 0; }
.qp-total-row.grand { font-weight: 700; font-size: 15px; padding-top: 10px; margin-top: 5px; border-top: 2px solid #e0e0e0; }
.qp-footer { display: flex; justify-content: space-between; margin-top: 24px; padding-top: 20px; border-top: 1px solid #f0f0f0; }
.qp-terms h4 { font-size: 12px; font-weight: 700; margin-bottom: 8px; text-transform: uppercase; }
.qp-terms p { font-size: 11px; color: #7e7e7e; margin-bottom: 4px; }
.qp-signature { text-align: right; }
.qp-signature img { height: 48px; margin-bottom: 4px; }
.qp-sig-line { font-size: 11px; color: #9e9e9e; }

/* ─── Layout Spacing Card UI ────────────────────────────── */
.sp-layout-grid {
    display: grid;
    grid-template-columns: minmax(300px, 1fr) minmax(340px, 1.15fr);
    gap: 24px;
    align-items: start;
}
@media (max-width: 1100px) {
    .sp-layout-grid { grid-template-columns: 1fr; }
}
.sp-controls-col { display: flex; flex-direction: column; gap: 14px; }
.sp-group {
    background: #fafafa;
    border: 1px solid #ece9f0;
    border-radius: 11px;
    padding: 14px 16px;
}
.sp-group-title {
    font-size: 11.5px;
    font-weight: 700;
    color: #3f3f46;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.sp-unit-badge {
    font-size: 10px;
    font-weight: 700;
    color: #fe5f04;
    background: #fff3e6;
    border: 1px solid #ffd8b8;
    padding: 1px 7px;
    border-radius: 999px;
    text-transform: lowercase;
}
.sp-grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
.sp-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.sp-grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
.sp-field { display: flex; flex-direction: column; gap: 4px; }
.sp-field label {
    font-size: 11px;
    font-weight: 600;
    color: #52525b;
}
.sp-field input {
    width: 100%;
    padding: 7px 10px;
    border: 1px solid #e1dee3;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #18181b;
    background: #ffffff;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.sp-field input:focus {
    outline: none;
    border-color: #fe5f04;
    box-shadow: 0 0 0 3px rgba(254, 95, 4, 0.1);
}
.sp-field select {
    width: 100%;
    padding: 7px 10px;
    border: 1px solid #e1dee3;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #18181b;
    background: #ffffff;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.sp-field select:focus {
    outline: none;
    border-color: #fe5f04;
    box-shadow: 0 0 0 3px rgba(254, 95, 4, 0.1);
}
.sp-color-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 4px 8px;
    border: 1px solid #e1dee3;
    border-radius: 8px;
    background: #ffffff;
}
.sp-color-wrap input[type="color"] {
    width: 26px;
    height: 24px;
    padding: 0;
    border: none;
    background: transparent;
    cursor: pointer;
}
.sp-color-hex {
    font-size: 12px;
    font-weight: 600;
    color: #3f3f46;
    font-family: monospace;
}
.sp-preview-sticky {
    position: -webkit-sticky;
    position: sticky;
    top: 16px;
    z-index: 5;
    align-self: start;
}
.sp-preview-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}
.sp-preview-canvas {
    background: #cbd5e1;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    padding: 16px;
    max-height: calc(100vh - 140px);
    overflow: auto;
}
.sp-preview-paper {
    background: #ffffff;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
    margin: 0 auto;
    transition: all 0.15s ease;
}
.sp-reset-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 13px;
    border-radius: 8px;
    border: 1px solid #e1dee3;
    background: #ffffff;
    color: #3f3f46;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.sp-reset-btn:hover { background: #fff3e6; border-color: #ffd8b8; color: #fe5f04; }
</style>
@endpush

@section('content')
<main class="main-content">

    {{-- Top Header --}}


    <div class="settings-container">

        {{-- ─── Left Navigation ─────────────────────────────── --}}
        <nav class="settings-nav">
            <div class="settings-nav-title">Quotation</div>

            <a href="#section-branding" class="settings-nav-item active" data-section="branding">
                <div class="nav-icon">🖼️</div> Branding
            </a>
            <a href="#section-appearance" class="settings-nav-item" data-section="appearance">
                <div class="nav-icon">🎨</div> Appearance
            </a>
            <a href="#section-company" class="settings-nav-item" data-section="company">
                <div class="nav-icon">🏢</div> Company Info
            </a>
            <a href="#section-numbering" class="settings-nav-item" data-section="numbering">
                <div class="nav-icon">#️⃣</div> Numbering
            </a>
            <a href="#section-terms" class="settings-nav-item" data-section="terms">
                <div class="nav-icon">📄</div> Terms & Conditions
            </a>
            <a href="#section-signature" class="settings-nav-item" data-section="signature">
                <div class="nav-icon">✍️</div> Signature
            </a>
            <a href="#section-bank" class="settings-nav-item" data-section="bank">
                <div class="nav-icon">🏦</div> Bank Details
            </a>
            <a href="#spacing-settings" class="settings-nav-item" data-section="spacing">
                <div class="nav-icon">📐</div> Layout Spacing
            </a>
        </nav>

        {{-- ─── Settings Panel ──────────────────────────────── --}}
        <div class="settings-panel">

            @if(session('success'))
            <div class="alert-success">
                <i class="bi bi-check-circle-fill"></i>
                {{ session('success') }}
            </div>
            @endif

            <div class="settings-page-header">
                <div>
                    <h1 class="page-title">Quotation Settings</h1>
                    <p class="page-subtitle">Configure how your quotations look and behave across the system.</p>
                </div>
            </div>

            <form action="{{ route('settings.quotation.update') }}" method="POST" enctype="multipart/form-data" id="settingsForm">
                @csrf
                @method('POST')

                {{-- ══════════════════════════════════════════════
                    SECTION 1: BRANDING (Logo)
                ══════════════════════════════════════════════ --}}
                <div class="settings-section" id="section-branding">
                    <div class="section-header" onclick="toggleSection(this)">
                        <div class="section-icon icon-brand">🖼️</div>
                        <div class="section-title-text">
                            <h3>Company Logo</h3>
                            <p>Upload your logo to display on quotations</p>
                        </div>
                        <span class="section-toggle open bi bi-chevron-down"></span>
                    </div>
                    <div class="section-body">

                        @if(!empty($data['logo']))
                        <div class="file-preview" id="logoPreview">
                            <img src="/{{ $data['logo'] }}" alt="Logo" class="preview-img" id="logoImg">
                            <div>
                                <div style="font-size:13px;font-weight:600;">Current Logo</div>
                                <div style="font-size:12px;color:#9e9e9e;">Click upload to replace</div>
                            </div>
                            <div class="preview-actions">
                                <button type="button" class="btn-icon-danger" onclick="deleteFile('logo')" title="Remove logo">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </div>
                        @endif

                        <div class="upload-zone" id="logoZone" style="{{ !empty($data['logo']) ? 'margin-top:12px;' : '' }}"
                             ondragover="handleDragOver(event,this)" ondragleave="handleDragLeave(this)" ondrop="handleDrop(event,'logo')">
                            <input type="file" name="logo" id="logoInput" accept="image/png,image/jpeg,image/jpg,image/svg+xml"
                                   onchange="previewFile(this,'logoPreviewNew','logoZone')">
                            <div class="upload-icon">☁️</div>
                            <div class="upload-label">Drop logo here or click to upload</div>
                            <div class="upload-sub">PNG, JPG, SVG — max 2MB · Recommended: 300×80px transparent PNG</div>
                        </div>
                        <div id="logoPreviewNew"></div>
                        @error('logo')<div style="color:#e53935;font-size:12px;margin-top:6px;">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- ══════════════════════════════════════════════
                    SECTION 2: APPEARANCE (Theme Color)
                ══════════════════════════════════════════════ --}}
                <div class="settings-section" id="section-appearance">
                    <div class="section-header" onclick="toggleSection(this)">
                        <div class="section-icon icon-color">🎨</div>
                        <div class="section-title-text">
                            <h3>Theme Color</h3>
                            <p>Applied to headers, dividers and highlights in quotations</p>
                        </div>
                        <span class="section-toggle open bi bi-chevron-down"></span>
                    </div>
                    <div class="section-body">
                        <div class="form-group">
                            <label class="form-label">Primary Color</label>
                            <div class="color-picker-row">
                                <div class="color-swatch" id="colorSwatch" style="background:{{ $data['theme_color'] ?? '#fe5f04' }}">
                                    <input type="color" name="theme_color" id="colorPicker"
                                           value="{{ $data['theme_color'] ?? '#fe5f04' }}"
                                           oninput="syncColor(this.value)">
                                </div>
                                <input type="text" class="form-input color-hex-input" id="colorHex"
                                       value="{{ $data['theme_color'] ?? '#fe5f04' }}"
                                       placeholder="#fe5f04" maxlength="7"
                                       oninput="syncColorFromHex(this.value)">
                                <span style="font-size:13px;color:#9e9e9e;">Select or type hex value</span>
                            </div>

                            {{-- Preset palette --}}
                            <div class="color-presets">
                                @foreach(['#fe5f04','#e53935','#8e24aa','#1e88e5','#00897b','#43a047','#f57c00','#546e7a','#121212'] as $clr)
                                <div class="preset-color {{ ($data['theme_color'] ?? '#fe5f04') === $clr ? 'selected' : '' }}"
                                     style="background:{{ $clr }}"
                                     onclick="syncColor('{{ $clr }}')"
                                     title="{{ $clr }}"></div>
                                @endforeach
                            </div>
                            <div class="form-hint">This color will be applied to the quotation header, dividers, and total row background.</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Secondary Color</label>
                            <div class="color-picker-row">
                                <div class="color-swatch" id="colorSwatch2" style="background:{{ $data['secondary_color'] ?? '#fe5f04' }}">
                                    <input type="color" name="secondary_color" id="colorPicker2"
                                           value="{{ $data['secondary_color'] ?? '#fe5f04' }}"
                                           oninput="syncColor2(this.value)">
                                </div>
                                <input type="text" class="form-input color-hex-input" id="colorHex2"
                                       value="{{ $data['secondary_color'] ?? '#fe5f04' }}"
                                       placeholder="#fe5f04" maxlength="7"
                                       oninput="syncColorFromHex2(this.value)">
                                <span style="font-size:13px;color:#9e9e9e;">Select or type hex value</span>
                            </div>

                            {{-- Preset palette --}}
                            <div class="color-presets">
                                @foreach(['#fe5f04','#e53935','#8e24aa','#1e88e5','#00897b','#43a047','#f57c00','#546e7a','#121212'] as $clr)
                                <div class="preset-color {{ ($data['secondary_color'] ?? '#fe5f04') === $clr ? 'selected' : '' }}"
                                     style="background:{{ $clr }}"
                                     onclick="syncColor2('{{ $clr }}')"
                                     title="{{ $clr }}"></div>
                                @endforeach
                            </div>
                            <div class="form-hint">This color will be applied to the quotation header, dividers, and total row background.</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Header Text Color</label>
                            <div class="color-picker-row">
                                <div class="color-swatch" id="colorSwatch3" style="background:{{ $data['header_text_color'] ?? '#ffffff' }}">
                                    <input type="color" name="header_text_color" id="colorPicker3"
                                           value="{{ $data['header_text_color'] ?? '#ffffff' }}"
                                           oninput="syncColor3(this.value)">
                                </div>
                                <input type="text" class="form-input color-hex-input" id="colorHex3"
                                       value="{{ $data['header_text_color'] ?? '#ffffff' }}"
                                       placeholder="#ffffff" maxlength="7"
                                       oninput="syncColorFromHex3(this.value)">
                                <span style="font-size:13px;color:#9e9e9e;">Select or type hex value</span>
                            </div>

                            <div class="color-presets">
                                @foreach(['#ffffff','#f8fafc','#fef3c7','#dbeafe','#dcfce7','#111827','#1f2937','#4b5563','#7f1d1d'] as $clr)
                                <div class="preset-color"
                                     style="background:{{ $clr }}"
                                     onclick="syncColor3('{{ $clr }}')"
                                     title="{{ $clr }}"></div>
                                @endforeach
                            </div>
                            <div class="form-hint">This color will be used for the company details and quotation info inside the header area.</div>
                        </div>

                        {{-- Watermark --}}
                        <div class="form-group">
                            <label class="form-label">Watermark Text <span style="font-size:11px;color:#9e9e9e;font-weight:400;">(optional)</span></label>
                            <input type="text" name="watermark_text" class="form-input"
                                   value="{{ $data['watermark_text'] ?? '' }}"
                                   placeholder="e.g. DRAFT, CONFIDENTIAL, SAMPLE"
                                   maxlength="50">
                            <div class="form-hint">Displayed diagonally across the quotation as a light watermark.</div>
                        </div>
                        <div class="form-group" style="display:flex;align-items:center;gap:10px;">
                            <label class="form-label" style="margin:0;">Show Watermark on PDFs</label>
                            <label class="toggle-switch" style="margin-left:auto;">
                                <input type="hidden" name="show_watermark" value="0">
                                <input type="checkbox" name="show_watermark" value="1"
                                       {{ ($data['show_watermark'] ?? false) ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- ══════════════════════════════════════════════
                    SECTION 3: COMPANY INFO
                ══════════════════════════════════════════════ --}}
                <div class="settings-section" id="section-company">
                    <div class="section-header" onclick="toggleSection(this)">
                        <div class="section-icon icon-company">🏢</div>
                        <div class="section-title-text">
                            <h3>Company Information</h3>
                            <p>Appears in the quotation header / sender section</p>
                        </div>
                        <span class="section-toggle open bi bi-chevron-down"></span>
                    </div>
                    <div class="section-body">
                        <div class="form-group">
                            <label class="form-label">Company Name <span>*</span></label>
                            <input type="text" name="company_name" class="form-input"
                                   value="{{ $data['company_name'] ?? '' }}"
                                   placeholder="myAgenci.ai Private Limited" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Company Address</label>
                            <textarea name="company_address" class="form-input form-textarea"
                                      placeholder="No. 123, Main Street&#10;Chennai - 600001&#10;Tamil Nadu, India">{{ $data['company_address'] ?? '' }}</textarea>
                        </div>
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Phone / WhatsApp</label>
                                <input type="text" name="company_phone" class="form-input"
                                       value="{{ $data['company_phone'] ?? '' }}" placeholder="+91 9999999999">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" name="company_email" class="form-input"
                                       value="{{ $data['company_email'] ?? '' }}" placeholder="hello@company.com">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">GSTIN / Tax ID</label>
                            <input type="text" name="company_gstin" class="form-input"
                                   value="{{ $data['company_gstin'] ?? '' }}" placeholder="29ABCDE1234F1Z5" maxlength="20">
                        </div>
                    </div>
                </div>

                {{-- ══════════════════════════════════════════════
                    SECTION 4: QUOTATION NUMBERING
                ══════════════════════════════════════════════ --}}
                <div class="settings-section" id="section-numbering">
                    <div class="section-header" onclick="toggleSection(this)">
                        <div class="section-icon icon-number">#️⃣</div>
                        <div class="section-title-text">
                            <h3>Quotation Numbering</h3>
                            <p>Configure how quotation numbers are auto-generated</p>
                        </div>
                        <span class="section-toggle open bi bi-chevron-down"></span>
                    </div>
                    <div class="section-body">
                        <div class="grid-3">
                            <div class="form-group">
                                <label class="form-label">Number Prefix <span>*</span></label>
                                <input type="text" name="prefix" id="prefixInput" class="form-input"
                                       value="{{ $data['prefix'] ?? 'QT-' }}"
                                       placeholder="QT-" maxlength="10"
                                       oninput="updateNumberPreview()">
                                <div class="form-hint">Examples: QT-, QUO-, EST-</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Next Quotation Number <span>*</span></label>
                                <input type="number" name="next_number" id="nextNumberInput" class="form-input"
                                       value="{{ $data['next_number'] ?? 1805 }}"
                                       min="1"
                                       oninput="updateNumberPreview()">
                                <div class="form-hint">Continuous sequence counter (e.g. 1805)</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Number Padding</label>
                                <input type="number" name="number_padding" id="paddingInput" class="form-input"
                                       value="{{ $data['number_padding'] ?? 6 }}"
                                       min="3" max="10" oninput="updateNumberPreview()">
                                <div class="form-hint">Total digits: 6 → QT-001805</div>
                            </div>
                        </div>

                        {{-- Live Preview --}}
                        <div>
                            <div class="form-label">Preview</div>
                            <div class="number-preview">
                                <span class="preview-label">Next number:</span>
                                <span id="numberPreview">{{ ($data['prefix'] ?? 'QT-') . str_pad($data['next_number'] ?? 1805, $data['number_padding'] ?? 6, '0', STR_PAD_LEFT) }}</span>
                            </div>
                        </div>
                        <div class="form-hint" style="margin-top:8px;">
                            ⚠️ Changing the prefix or next number only affects future quotations. Existing quotation numbers remain unchanged.
                        </div>
                    </div>
                </div>

                {{-- ══════════════════════════════════════════════
                    SECTION 5: TERMS & CONDITIONS
                ══════════════════════════════════════════════ --}}
                <div class="settings-section" id="section-terms">
                    <div class="section-header" onclick="toggleSection(this)">
                        <div class="section-icon icon-terms">📄</div>
                        <div class="section-title-text">
                            <h3>Terms & Conditions</h3>
                            <p>Auto-displayed at the bottom of every quotation</p>
                        </div>
                        <span class="section-toggle open bi bi-chevron-down"></span>
                    </div>
                    <div class="section-body">
                        <div class="form-group">
                            <label class="form-label">Terms Content</label>
                            <textarea id="termsEditor" name="terms" class="form-input form-textarea"
                                      style="min-height:220px;">{{ old('terms', $data['terms'] ?? '') }}</textarea>
                            <div class="form-hint">
                                Uses rich text formatting. You can use numbered lists, bold, links, etc.
                                These terms will be copied to each new quotation (and can be edited per-quotation).
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ══════════════════════════════════════════════
                    SECTION 6: SIGNATURE
                ══════════════════════════════════════════════ --}}
                <div class="settings-section" id="section-signature">
                    <div class="section-header" onclick="toggleSection(this)">
                        <div class="section-icon icon-sig">✍️</div>
                        <div class="section-title-text">
                            <h3>Authorized Signature</h3>
                            <p>Shown in the footer of every quotation</p>
                        </div>
                        <span class="section-toggle open bi bi-chevron-down"></span>
                    </div>
                    <div class="section-body">
                        @if(!empty($data['signature']))
                        <div class="file-preview" id="sigPreview">
                            <img src="/{{ $data['signature'] }}" alt="Signature" class="preview-sig" id="sigImg">
                            <div>
                                <div style="font-size:13px;font-weight:600;">Current Signature</div>
                                <div style="font-size:12px;color:#9e9e9e;">Click upload to replace</div>
                            </div>
                            <div class="preview-actions">
                                <button type="button" class="btn-icon-danger" onclick="deleteFile('signature')">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </div>
                        @endif

                        <div class="upload-zone" id="sigZone" style="{{ !empty($data['signature']) ? 'margin-top:12px;' : '' }}"
                             ondragover="handleDragOver(event,this)" ondragleave="handleDragLeave(this)">
                            <input type="file" name="signature" id="sigInput" accept="image/png,image/jpeg"
                                   onchange="previewFile(this,'sigPreviewNew','sigZone')">
                            <div class="upload-icon">✍️</div>
                            <div class="upload-label">Upload signature image</div>
                            <div class="upload-sub">PNG with transparent background recommended · max 1MB</div>
                        </div>
                        <div id="sigPreviewNew"></div>
                        @error('signature')<div style="color:#e53935;font-size:12px;margin-top:6px;">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- ══════════════════════════════════════════════
                    SECTION 7: BANK DETAILS
                ══════════════════════════════════════════════ --}}
                <div class="settings-section" id="section-bank">
                    <div class="section-header" onclick="toggleSection(this)">
                        <div class="section-icon icon-bank">🏦</div>
                        <div class="section-title-text">
                            <h3>Bank Details</h3>
                            <p>Shown in quotation footer for payment reference</p>
                        </div>
                        <span class="section-toggle open bi bi-chevron-down"></span>
                    </div>
                    <div class="section-body">
                        <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Bank Name</label>
                            <input type="text" name="bank_name" class="form-input"
                                   value="{{ $data['bank_name'] ?? '' }}" placeholder="HDFC Bank">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Account Name</label>
                            <input type="text" name="account_name" class="form-input"
                                   value="{{ $data['account_name'] ?? '' }}" placeholder="Account Holder Name">
                        </div>
                        </div>
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Account Number</label>
                                <input type="text" name="bank_account" class="form-input"
                                       value="{{ $data['bank_account'] ?? '' }}" placeholder="XXXXXXXXXXXX">
                            </div>
                            <div class="form-group">
                                <label class="form-label">IFSC Code</label>
                                <input type="text" name="bank_ifsc" class="form-input"
                                       value="{{ $data['bank_ifsc'] ?? '' }}" placeholder="HDFC0001234" maxlength="15">
                            </div>
                        </div>
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Branch</label>
                                <input type="text" name="bank_branch" class="form-input"
                                       value="{{ $data['bank_branch'] ?? '' }}" placeholder="Chennai">
                            </div>
                            <div class="form-group">
                                <label class="form-label">UPI</label>
                                <input type="text" name="bank_upi" class="form-input"
                                       value="{{ $data['bank_upi'] ?? '' }}" placeholder="test@oksbi" maxlength="100">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ─── Layout Spacing (Margin & Padding) + Live Preview ─── --}}
                <div class="settings-section" id="spacing-settings">
                    <div class="section-header" style="cursor:default;">
                        <div class="section-icon icon-brand">📐</div>
                        <div class="section-title-text">
                            <h3>Layout Margin &amp; Padding</h3>
                            <p>Customize quotation page margins and section padding with live preview</p>
                        </div>
                        <button type="button" class="sp-reset-btn" onclick="resetSpacingDefaults()">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset Defaults
                        </button>
                    </div>
                    <div class="section-body">
                        <div class="sp-layout-grid">
                            {{-- Controls --}}
                            <div class="sp-controls-col">
                                <div class="sp-group">
                                    <div class="sp-group-title">
                                        <span>Font, Header BG &amp; Borders</span>
                                        <span class="sp-unit-badge">style</span>
                                    </div>
                                    <div class="sp-grid-2" style="margin-bottom:10px;">
                                        <div class="sp-field">
                                            <label for="sp_font_family">Font Family</label>
                                            <select name="font_family" id="sp_font_family" class="spacing-input">
                                                @foreach(['DejaVu Sans', 'Inter', 'Verdana', 'Arial', 'Georgia', 'Times New Roman'] as $fontOpt)
                                                    <option value="{{ $fontOpt }}" {{ ($data['font_family'] ?? 'DejaVu Sans') === $fontOpt ? 'selected' : '' }}>{{ $fontOpt }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_border_size">Border Size (px)</label>
                                            <input type="number" name="border_size" id="sp_border_size" class="spacing-input" min="0" max="5" value="{{ $data['border_size'] ?? 1 }}">
                                        </div>
                                    </div>
                                    <div class="sp-grid-2">
                                        <div class="sp-field">
                                            <label for="sp_section_header_bg">Header Background</label>
                                            <div class="sp-color-wrap">
                                                <input type="color" name="section_header_bg" id="sp_section_header_bg" class="spacing-input" value="{{ $data['section_header_bg'] ?? '#f2f3f4' }}">
                                                <span class="sp-color-hex" id="sp_section_header_bg_hex">{{ $data['section_header_bg'] ?? '#f2f3f4' }}</span>
                                            </div>
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_border_color">Border Color</label>
                                            <div class="sp-color-wrap">
                                                <input type="color" name="border_color" id="sp_border_color" class="spacing-input" value="{{ $data['border_color'] ?? '#9ca3af' }}">
                                                <span class="sp-color-hex" id="sp_border_color_hex">{{ $data['border_color'] ?? '#9ca3af' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="sp-group">
                                    <div class="sp-group-title">
                                        <span>Page Margin</span>
                                        <span class="sp-unit-badge">mm</span>
                                    </div>
                                    <div class="sp-grid-4">
                                        <div class="sp-field">
                                            <label for="sp_page_margin_top">Top</label>
                                            <input type="number" name="page_margin_top" id="sp_page_margin_top" class="spacing-input" min="0" max="50" value="{{ $data['page_margin_top'] ?? 14 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_page_margin_right">Right</label>
                                            <input type="number" name="page_margin_right" id="sp_page_margin_right" class="spacing-input" min="0" max="50" value="{{ $data['page_margin_right'] ?? 16 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_page_margin_bottom">Bottom</label>
                                            <input type="number" name="page_margin_bottom" id="sp_page_margin_bottom" class="spacing-input" min="0" max="50" value="{{ $data['page_margin_bottom'] ?? 14 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_page_margin_left">Left</label>
                                            <input type="number" name="page_margin_left" id="sp_page_margin_left" class="spacing-input" min="0" max="50" value="{{ $data['page_margin_left'] ?? 16 }}">
                                        </div>
                                    </div>
                                </div>

                                <div class="sp-group">
                                    <div class="sp-group-title">
                                        <span>Header &amp; Estimate Numbers</span>
                                        <span class="sp-unit-badge">px</span>
                                    </div>
                                    <div class="sp-grid-2" style="margin-bottom:10px;">
                                        <div class="sp-field">
                                            <label for="sp_header_padding_y">Header Top / Bottom</label>
                                            <input type="number" name="header_padding_y" id="sp_header_padding_y" class="spacing-input" min="0" max="60" value="{{ $data['header_padding_y'] ?? 14 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_header_padding_x">Header Left / Right</label>
                                            <input type="number" name="header_padding_x" id="sp_header_padding_x" class="spacing-input" min="0" max="60" value="{{ $data['header_padding_x'] ?? 18 }}">
                                        </div>
                                    </div>
                                    <div class="sp-grid-2" style="margin-bottom:10px;">
                                        <div class="sp-field">
                                            <label for="sp_header_align_h">Header Horizontal</label>
                                            <select name="header_align_h" id="sp_header_align_h" class="spacing-input">
                                                @foreach(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['header_align_h'] ?? 'left') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_header_align_v">Header Vertical</label>
                                            <select name="header_align_v" id="sp_header_align_v" class="spacing-input">
                                                @foreach(['top' => 'Top', 'middle' => 'Middle', 'bottom' => 'Bottom'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['header_align_v'] ?? 'middle') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="sp-grid-4" style="margin-bottom:10px;">
                                        <div class="sp-field">
                                            <label for="sp_meta_padding_y">Est Pad Y</label>
                                            <input type="number" name="meta_padding_y" id="sp_meta_padding_y" class="spacing-input" min="0" max="40" value="{{ $data['meta_padding_y'] ?? 6 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_meta_padding_x">Est Pad X</label>
                                            <input type="number" name="meta_padding_x" id="sp_meta_padding_x" class="spacing-input" min="0" max="60" value="{{ $data['meta_padding_x'] ?? 14 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_meta_margin_y">Est Margin Y</label>
                                            <input type="number" name="meta_margin_y" id="sp_meta_margin_y" class="spacing-input" min="0" max="40" value="{{ $data['meta_margin_y'] ?? 0 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_meta_row_padding_y">Row Pad Y</label>
                                            <input type="number" name="meta_row_padding_y" id="sp_meta_row_padding_y" class="spacing-input" min="0" max="20" value="{{ $data['meta_row_padding_y'] ?? 3 }}">
                                        </div>
                                    </div>
                                    <div class="sp-grid-2">
                                        <div class="sp-field">
                                            <label for="sp_meta_align_h">Estimate Horizontal</label>
                                            <select name="meta_align_h" id="sp_meta_align_h" class="spacing-input">
                                                @foreach(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['meta_align_h'] ?? 'left') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_meta_align_v">Estimate Vertical</label>
                                            <select name="meta_align_v" id="sp_meta_align_v" class="spacing-input">
                                                @foreach(['top' => 'Top', 'middle' => 'Middle', 'bottom' => 'Bottom'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['meta_align_v'] ?? 'top') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="sp-group">
                                    <div class="sp-group-title">
                                        <span>Bill To &amp; Ship To</span>
                                        <span class="sp-unit-badge">px</span>
                                    </div>
                                    <div class="sp-grid-3" style="margin-bottom:10px;">
                                        <div class="sp-field">
                                            <label for="sp_party_head_padding_y">Head Pad Y</label>
                                            <input type="number" name="party_head_padding_y" id="sp_party_head_padding_y" class="spacing-input" min="0" max="40" value="{{ $data['party_head_padding_y'] ?? 0 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_party_head_padding_x">Head Pad X</label>
                                            <input type="number" name="party_head_padding_x" id="sp_party_head_padding_x" class="spacing-input" min="0" max="60" value="{{ $data['party_head_padding_x'] ?? 0 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_party_margin_y">Margin Y</label>
                                            <input type="number" name="party_margin_y" id="sp_party_margin_y" class="spacing-input" min="0" max="40" value="{{ $data['party_margin_y'] ?? 0 }}">
                                        </div>
                                    </div>
                                    <div class="sp-grid-2" style="margin-bottom:10px;">
                                        <div class="sp-field">
                                            <label for="sp_party_body_padding_y">Body Pad Y</label>
                                            <input type="number" name="party_body_padding_y" id="sp_party_body_padding_y" class="spacing-input" min="0" max="40" value="{{ $data['party_body_padding_y'] ?? 0 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_party_body_padding_x">Body Pad X</label>
                                            <input type="number" name="party_body_padding_x" id="sp_party_body_padding_x" class="spacing-input" min="0" max="60" value="{{ $data['party_body_padding_x'] ?? 0 }}">
                                        </div>
                                    </div>
                                    <div class="sp-grid-2">
                                        <div class="sp-field">
                                            <label for="sp_party_align_h">Horizontal Align</label>
                                            <select name="party_align_h" id="sp_party_align_h" class="spacing-input">
                                                @foreach(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['party_align_h'] ?? 'left') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_party_align_v">Vertical Align</label>
                                            <select name="party_align_v" id="sp_party_align_v" class="spacing-input">
                                                @foreach(['top' => 'Top', 'middle' => 'Middle', 'bottom' => 'Bottom'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['party_align_v'] ?? 'top') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="sp-group">
                                    <div class="sp-group-title">
                                        <span>Product Table &amp; Bottom Padding</span>
                                        <span class="sp-unit-badge">px</span>
                                    </div>
                                    <div class="sp-grid-2" style="margin-bottom:10px;">
                                        <div class="sp-field">
                                            <label for="sp_table_cell_padding_y">Cell Top / Bottom</label>
                                            <input type="number" name="table_cell_padding_y" id="sp_table_cell_padding_y" class="spacing-input" min="0" max="40" value="{{ $data['table_cell_padding_y'] ?? 5 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_table_cell_padding_x">Cell Left / Right</label>
                                            <input type="number" name="table_cell_padding_x" id="sp_table_cell_padding_x" class="spacing-input" min="0" max="60" value="{{ $data['table_cell_padding_x'] ?? 8 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_bottom_padding_y">Bottom Top / Bottom</label>
                                            <input type="number" name="bottom_padding_y" id="sp_bottom_padding_y" class="spacing-input" min="0" max="60" value="{{ $data['bottom_padding_y'] ?? 12 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_bottom_padding_x">Bottom Left / Right</label>
                                            <input type="number" name="bottom_padding_x" id="sp_bottom_padding_x" class="spacing-input" min="0" max="60" value="{{ $data['bottom_padding_x'] ?? 14 }}">
                                        </div>
                                    </div>
                                    <div class="sp-grid-2">
                                        <div class="sp-field">
                                            <label for="sp_table_align_h">Table Horizontal</label>
                                            <select name="table_align_h" id="sp_table_align_h" class="spacing-input">
                                                @foreach(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['table_align_h'] ?? 'left') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_table_align_v">Table Vertical</label>
                                            <select name="table_align_v" id="sp_table_align_v" class="spacing-input">
                                                @foreach(['top' => 'Top', 'middle' => 'Middle', 'bottom' => 'Bottom'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['table_align_v'] ?? 'top') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="sp-group">
                                    <div class="sp-group-title">
                                        <span>Notes, Payment Terms &amp; Bank Details</span>
                                        <span class="sp-unit-badge">px</span>
                                    </div>
                                    <div class="sp-grid-3" style="margin-bottom:8px;">
                                        <div class="sp-field">
                                            <label for="sp_notes_margin_top">Notes Margin Top</label>
                                            <input type="number" name="notes_margin_top" id="sp_notes_margin_top" class="spacing-input" min="0" max="60" value="{{ $data['notes_margin_top'] ?? 12 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_notes_padding_y">Notes Pad Y</label>
                                            <input type="number" name="notes_padding_y" id="sp_notes_padding_y" class="spacing-input" min="0" max="60" value="{{ $data['notes_padding_y'] ?? 0 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_notes_padding_x">Notes Pad X</label>
                                            <input type="number" name="notes_padding_x" id="sp_notes_padding_x" class="spacing-input" min="0" max="60" value="{{ $data['notes_padding_x'] ?? 0 }}">
                                        </div>
                                    </div>
                                    <div class="sp-grid-2" style="margin-bottom:10px;">
                                        <div class="sp-field">
                                            <label for="sp_notes_align_h">Notes Horizontal</label>
                                            <select name="notes_align_h" id="sp_notes_align_h" class="spacing-input">
                                                @foreach(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['notes_align_h'] ?? 'left') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_notes_align_v">Notes Vertical</label>
                                            <select name="notes_align_v" id="sp_notes_align_v" class="spacing-input">
                                                @foreach(['top' => 'Top', 'middle' => 'Middle', 'bottom' => 'Bottom'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['notes_align_v'] ?? 'top') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="sp-grid-3" style="margin-bottom:8px;">
                                        <div class="sp-field">
                                            <label for="sp_payment_terms_margin_top">Pay Terms Top</label>
                                            <input type="number" name="payment_terms_margin_top" id="sp_payment_terms_margin_top" class="spacing-input" min="0" max="60" value="{{ $data['payment_terms_margin_top'] ?? 12 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_payment_terms_padding_y">Pay Terms Pad Y</label>
                                            <input type="number" name="payment_terms_padding_y" id="sp_payment_terms_padding_y" class="spacing-input" min="0" max="60" value="{{ $data['payment_terms_padding_y'] ?? 0 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_payment_terms_padding_x">Pay Terms Pad X</label>
                                            <input type="number" name="payment_terms_padding_x" id="sp_payment_terms_padding_x" class="spacing-input" min="0" max="60" value="{{ $data['payment_terms_padding_x'] ?? 0 }}">
                                        </div>
                                    </div>
                                    <div class="sp-grid-2" style="margin-bottom:10px;">
                                        <div class="sp-field">
                                            <label for="sp_payment_terms_align_h">Pay Terms Horizontal</label>
                                            <select name="payment_terms_align_h" id="sp_payment_terms_align_h" class="spacing-input">
                                                @foreach(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['payment_terms_align_h'] ?? 'left') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_payment_terms_align_v">Pay Terms Vertical</label>
                                            <select name="payment_terms_align_v" id="sp_payment_terms_align_v" class="spacing-input">
                                                @foreach(['top' => 'Top', 'middle' => 'Middle', 'bottom' => 'Bottom'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['payment_terms_align_v'] ?? 'top') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="sp-grid-3" style="margin-bottom:8px;">
                                        <div class="sp-field">
                                            <label for="sp_bank_details_margin_top">Bank Margin Top</label>
                                            <input type="number" name="bank_details_margin_top" id="sp_bank_details_margin_top" class="spacing-input" min="0" max="60" value="{{ $data['bank_details_margin_top'] ?? 12 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_bank_details_padding_y">Bank Pad Y</label>
                                            <input type="number" name="bank_details_padding_y" id="sp_bank_details_padding_y" class="spacing-input" min="0" max="60" value="{{ $data['bank_details_padding_y'] ?? 0 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_bank_details_padding_x">Bank Pad X</label>
                                            <input type="number" name="bank_details_padding_x" id="sp_bank_details_padding_x" class="spacing-input" min="0" max="60" value="{{ $data['bank_details_padding_x'] ?? 0 }}">
                                        </div>
                                    </div>
                                    <div class="sp-grid-2">
                                        <div class="sp-field">
                                            <label for="sp_bank_details_align_h">Bank Horizontal</label>
                                            <select name="bank_details_align_h" id="sp_bank_details_align_h" class="spacing-input">
                                                @foreach(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['bank_details_align_h'] ?? 'left') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_bank_details_align_v">Bank Vertical</label>
                                            <select name="bank_details_align_v" id="sp_bank_details_align_v" class="spacing-input">
                                                @foreach(['top' => 'Top', 'middle' => 'Middle', 'bottom' => 'Bottom'] as $val => $lbl)
                                                    <option value="{{ $val }}" {{ ($data['bank_details_align_v'] ?? 'top') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="sp-group">
                                    <div class="sp-group-title">
                                        <span>Signature Size &amp; Alignment</span>
                                        <span class="sp-unit-badge">px</span>
                                    </div>
                                    <div class="sp-grid-2" style="margin-bottom:10px;">
                                        <div class="sp-field">
                                            <label for="sp_signature_height">Height (px)</label>
                                            <input type="number" name="signature_height" id="sp_signature_height" class="spacing-input" min="20" max="200" value="{{ $data['signature_height'] ?? 55 }}">
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_signature_width">Max Width (px)</label>
                                            <input type="number" name="signature_width" id="sp_signature_width" class="spacing-input" min="40" max="320" value="{{ $data['signature_width'] ?? 150 }}">
                                        </div>
                                    </div>
                                    <div class="sp-grid-2">
                                        <div class="sp-field">
                                            <label for="sp_signature_align">Horizontal Align</label>
                                            <select name="signature_align" id="sp_signature_align" class="spacing-input">
                                                <option value="left" {{ ($data['signature_align'] ?? 'center') === 'left' ? 'selected' : '' }}>Left</option>
                                                <option value="center" {{ ($data['signature_align'] ?? 'center') === 'center' ? 'selected' : '' }}>Center</option>
                                                <option value="right" {{ ($data['signature_align'] ?? 'center') === 'right' ? 'selected' : '' }}>Right</option>
                                            </select>
                                        </div>
                                        <div class="sp-field">
                                            <label for="sp_signature_align_v">Vertical Align</label>
                                            <select name="signature_align_v" id="sp_signature_align_v" class="spacing-input">
                                                <option value="top" {{ ($data['signature_align_v'] ?? 'bottom') === 'top' ? 'selected' : '' }}>Top</option>
                                                <option value="middle" {{ ($data['signature_align_v'] ?? 'bottom') === 'middle' ? 'selected' : '' }}>Middle</option>
                                                <option value="bottom" {{ ($data['signature_align_v'] ?? 'bottom') === 'bottom' ? 'selected' : '' }}>Bottom</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Live Preview --}}
                            <div class="sp-preview-sticky">
                                <div class="sp-preview-topbar">
                                    <span style="font-size:12.5px; font-weight:700; color:#27272a;"><i class="bi bi-eye" style="color:#fe5f04;"></i> Live Quotation Preview</span>
                                    <span style="font-size:11px; font-weight:600; color:#52525b; background:#f4f4f5; padding:3px 9px; border-radius:999px;" id="spMarginReadout"></span>
                                </div>
                                <div id="spacingPreviewPage" class="sp-preview-canvas">
                                    <div id="spacingPreviewMarginBox" class="sp-preview-paper" style="border:1px dashed #94a3b8;">
                                        <div id="spacingPreviewSheet" style="border:1px solid #9ca3af; background:#ffffff; color:#000; font-family:Verdana, sans-serif; font-size:10px; line-height:1.35;">
                                            {{-- Header --}}
                                            <div id="spPrevHeader" style="display:flex; justify-content:space-between; align-items:center; gap:10px; border-bottom:1px solid #9ca3af;">
                                                <div id="spPrevHeaderInfo" style="display:flex; align-items:center; gap:8px; min-width:0; flex:1;">
                                                    <img id="spPrevLogoImg"
                                                         src="{{ !empty($data['logo']) ? '/' . $data['logo'] : '' }}"
                                                         alt="Logo"
                                                         style="display:{{ !empty($data['logo']) ? 'block' : 'none' }}; max-height:36px; max-width:72px; object-fit:contain; flex-shrink:0;">
                                                    <div>
                                                        <div style="font-weight:700; font-size:11px;">{{ $data['company_name'] ?: 'Company Name' }}</div>
                                                        <div style="font-size:9px; color:#334155;">Address Line, City, State</div>
                                                    </div>
                                                </div>
                                                <div style="font-size:16px; flex-shrink:0;">Estimate</div>
                                            </div>
                                            {{-- Metadata --}}
                                            <div id="spPrevMetaWrap" style="display:grid; grid-template-columns:1fr 1fr; border-bottom:1px solid #9ca3af;">
                                                <div id="spPrevMeta1" style="font-size:9px; display:flex; flex-direction:column;">
                                                    <div class="sp-prev-meta-row">Estimate No : <strong>QT-001872</strong></div>
                                                    <div class="sp-prev-meta-row">Estimate Date : <strong>26/12/2026</strong></div>
                                                </div>
                                                <div id="spPrevMeta2" style="border-left:1px solid #9ca3af; font-size:9px; display:flex; flex-direction:column;">
                                                    <div class="sp-prev-meta-row">Place Of Supply : <strong>Tamil Nadu (33)</strong></div>
                                                    <div class="sp-prev-meta-row">Sales Person : <strong>Admin</strong></div>
                                                </div>
                                            </div>
                                            {{-- Bill To / Ship To --}}
                                            <div id="spPrevPartiesWrap" style="border-bottom:1px solid #9ca3af;">
                                                <div id="spPrevPartyHeaderRow" style="display:grid; grid-template-columns:1fr 1fr; border-bottom:1px solid #9ca3af; background:#f2f3f4;">
                                                    <div id="spPrevPartyHead1" style="font-weight:600; font-size:9.5px;">Bill To</div>
                                                    <div id="spPrevPartyHead2" style="font-weight:600; font-size:9.5px; border-left:1px solid #9ca3af;">Ship To</div>
                                                </div>
                                                <div style="display:grid; grid-template-columns:1fr 1fr;">
                                                    <div id="spPrevPartyBody1" style="font-size:9px; display:flex; flex-direction:column;">
                                                        <div><strong>Client Company</strong><br>211, Sample Street, Chennai</div>
                                                    </div>
                                                    <div id="spPrevPartyBody2" style="font-size:9px; border-left:1px solid #9ca3af; display:flex; flex-direction:column;">
                                                        <div><strong>Client Company</strong><br>211, Sample Street, Chennai</div>
                                                    </div>
                                                </div>
                                            </div>
                                            {{-- Items Table --}}
                                            <table id="spPrevItemsTable" style="width:100%; border-collapse:collapse; border-bottom:1px solid #9ca3af;">
                                                <thead>
                                                    <tr id="spPrevTableHeaderRow" style="background:#f2f3f4;">
                                                        <th class="sp-prev-cell" style="border-bottom:1px solid #9ca3af; border-right:1px solid #9ca3af; text-align:center; width:8%;">#</th>
                                                        <th class="sp-prev-cell" style="border-bottom:1px solid #9ca3af; border-right:1px solid #9ca3af; text-align:left;">Item &amp; Description</th>
                                                        <th class="sp-prev-cell" style="border-bottom:1px solid #9ca3af; border-right:1px solid #9ca3af; text-align:center; width:16%;">HSN</th>
                                                        <th class="sp-prev-cell" style="border-bottom:1px solid #9ca3af; text-align:right; width:20%;">Amount</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td class="sp-prev-cell" style="border-right:1px solid #9ca3af; text-align:center;">1</td>
                                                        <td class="sp-prev-cell" style="border-right:1px solid #9ca3af;"><strong>Website Development</strong><br><span style="font-size:8.5px; color:#334155;">Dynamic 5-page site</span></td>
                                                        <td class="sp-prev-cell" style="border-right:1px solid #9ca3af; text-align:center;">9983</td>
                                                        <td class="sp-prev-cell" style="text-align:right;">22,000.00</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                            {{-- Bottom --}}
                                            <div style="display:grid; grid-template-columns:1.4fr 1fr;">
                                                <div id="spPrevBottomLeft" style="border-right:1px solid #9ca3af; font-size:9px;">
                                                    <div>Total In Words</div>
                                                    <div style="font-weight:700; font-style:italic;">Twenty-Five Thousand Nine Hundred Sixty Only</div>
                                                    <div id="spPrevNotes">
                                                        <div>Notes</div>
                                                        <div>Looking forward for your business.</div>
                                                    </div>
                                                    <div id="spPrevPaymentTerms">
                                                        <div>Payment Terms</div>
                                                        <div>50% advance, 50% on delivery.</div>
                                                    </div>
                                                    <div id="spPrevBankDetails" style="font-size:8.5px; line-height:1.45;">
                                                        <div>Bank Name - {{ $data['bank_name'] ?: 'ICICI BANK' }}</div>
                                                        <div>Account No - {{ $data['bank_account'] ?: '461505000312' }}</div>
                                                        <div>IFSC Code - {{ $data['bank_ifsc'] ?: 'ICIC0004615' }}</div>
                                                    </div>
                                                </div>
                                                <div style="display:flex; flex-direction:column;">
                                                    <div style="padding:6px 8px; font-size:9px; text-align:right; border-bottom:1px solid #9ca3af;">
                                                        <div>Sub Total: <strong>22,000.00</strong></div>
                                                        <div>Total: <strong>₹25,960.00</strong></div>
                                                    </div>
                                                    <div id="spPrevSigWrap" style="padding:8px; text-align:center; font-size:8.5px; flex:1; display:flex; flex-direction:column; justify-content:flex-end;">
                                                        <div>For {{ $data['company_name'] ?: 'Company Name' }}</div>
                                                        @if(!empty($data['signature']))
                                                            <div><img id="spPrevSigImg" src="/{{ $data['signature'] }}" alt="Signature" style="display:inline-block; object-fit:contain; margin:4px 0;"></div>
                                                        @else
                                                            <div><div id="spPrevSigImg" style="display:inline-block; border:1px dashed #94a3b8; color:#64748b; font-size:8px; padding:6px 10px; margin:4px 0;">Signature</div></div>
                                                        @endif
                                                        <div style="font-weight:700;">Authorized Signature</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ─── Save Bar ─────────────────────────────── --}}
                <div class="save-bar">
                    <span class="save-status" id="saveStatus">All changes will be applied to newly created quotations.</span>
                    <div style="display:flex;gap:10px;">
                        <button type="button" class="btn-secondary" onclick="window.location.reload()">Discard</button>
                        <button type="submit" class="btn-save" id="saveBtn">
                            <i class="bi bi-check2-circle"></i>
                            Save Settings
                        </button>
                    </div>
                </div>

            </form>{{-- end form --}}
        </div>{{-- end settings-panel --}}
    </div>{{-- end settings-container --}}
</main>




{{-- Toggle Switch CSS (inline) --}}
<style>
.toggle-switch { position:relative; display:inline-block; width:44px; height:24px; }
.toggle-switch input { opacity:0; width:0; height:0; }
.toggle-slider {
    position:absolute; cursor:pointer; inset:0;
    background:#e1dee3; border-radius:24px; transition:.3s;
}
.toggle-slider:before {
    content:''; position:absolute; height:18px; width:18px;
    left:3px; bottom:3px; background:white; border-radius:50%; transition:.3s;
}
input:checked + .toggle-slider { background:#fe5f04; }
input:checked + .toggle-slider:before { transform:translateX(20px); }
</style>
@endsection


@push('scripts')
{{-- TinyMCE self-hosted build via jsDelivr (no Tiny Cloud API key required) --}}
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js" referrerpolicy="origin"></script>
<script>
    // ─── TinyMCE Init ───────────────────────────────────────
    var syncTermsEditor = function() {};

    function initTermsEditor() {
        const termsEditor = document.getElementById('termsEditor');
        if (!termsEditor || !window.tinymce) return;

        tinymce.remove('#termsEditor');
        tinymce.init({
            selector: 'textarea#termsEditor',
            base_url: 'https://cdn.jsdelivr.net/npm/tinymce@6.8.5',
            suffix: '.min',
            plugins: 'lists link table code autoresize',
            toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | alignleft aligncenter alignright | link table | removeformat code',
            menubar: false,
            branding: false,
            promotion: false,
            min_height: 260,
            content_style: "body { font-family: Inter, Arial, sans-serif; font-size: 14px; color: #121212; }",
            setup: function(editor) {
                syncTermsEditor = function() {
                    editor.save();
                };

                editor.on('change keyup input undo redo SetContent', syncTermsEditor);
            },
            init_instance_callback: function(editor) {
                editor.save();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTermsEditor, { once: true });
    } else {
        initTermsEditor();
    }

    // ─── Section Collapse / Expand ────────────────────────────
    function toggleSection(headerEl) {
        const toggle = headerEl.querySelector('.section-toggle');
        const body   = headerEl.nextElementSibling;
        const isOpen = toggle.classList.contains('open');

        if (isOpen) {
            body.style.display = 'none';
            toggle.classList.remove('open');
        } else {
            body.style.display = 'block';
            toggle.classList.add('open');
        }
    }

    // ─── Nav Highlight ────────────────────────────────────────
    document.querySelectorAll('.settings-nav-item').forEach(link => {
        link.addEventListener('click', function(e) {
            document.querySelectorAll('.settings-nav-item').forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });

    // ─── Color Sync ───────────────────────────────────────────
    function syncColor(hex) {
        document.getElementById('colorPicker').value = hex;
        document.getElementById('colorHex').value    = hex;
        document.getElementById('colorSwatch').style.background = hex;
        document.querySelectorAll('.preset-color').forEach(p => {
            p.classList.toggle('selected', p.style.background === hex || p.getAttribute('style').includes(hex));
        });
        // Live update preview
        updatePreviewColor(hex);
    }

     function syncColor2(hex) {
        document.getElementById('colorPicker2').value = hex;
        document.getElementById('colorHex2').value    = hex;
        document.getElementById('colorSwatch2').style.background = hex;
        document.querySelectorAll('.preset-color2').forEach(p => {
            p.classList.toggle('selected', p.style.background === hex || p.getAttribute('style').includes(hex));
        });
        // Live update preview
        updatePreviewColor2(hex);
    }

    function syncColor3(hex) {
        document.getElementById('colorPicker3').value = hex;
        document.getElementById('colorHex3').value    = hex;
        document.getElementById('colorSwatch3').style.background = hex;
        updatePreviewHeaderTextColor(hex);
    }

    function syncColorFromHex(val) {
        if (/^#[0-9A-Fa-f]{6}$/.test(val)) syncColor(val);
    }

    function syncColorFromHex2(val) {
        if (/^#[0-9A-Fa-f]{6}$/.test(val)) syncColor2(val);
    }

    function syncColorFromHex3(val) {
        if (/^#[0-9A-Fa-f]{6}$/.test(val)) syncColor3(val);
    }

    // ─── Number Preview ───────────────────────────────────────
    function updateNumberPreview() {
        const prefix  = document.getElementById('prefixInput').value || 'QT-';
        const padding = parseInt(document.getElementById('paddingInput').value) || 6;
        const nextNum = parseInt(document.getElementById('nextNumberInput')?.value) || 1805;
        const num     = String(nextNum).padStart(padding, '0');
        document.getElementById('numberPreview').textContent = prefix + num;
    }

    // ─── File Preview (New Upload) ────────────────────────────
    function previewFile(input, previewId, zoneId) {
        const preview = document.getElementById(previewId);
        if (!input.files || !input.files[0]) return;

        const file   = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            const isLogo = zoneId === 'logoZone';
            preview.innerHTML = `
                <div class="file-preview" style="margin-top:12px;">
                    <img src="${e.target.result}" class="${isLogo ? 'preview-img' : 'preview-sig'}" alt="Preview">
                    <div>
                        <div style="font-size:13px;font-weight:600;">New File Selected</div>
                        <div style="font-size:12px;color:#9e9e9e;">${file.name} (${(file.size/1024).toFixed(1)} KB)</div>
                    </div>
                </div>`;

            // Update live quotation preview
            if (isLogo) updatePreviewLogo(e.target.result);
        };
        reader.readAsDataURL(file);
    }

    // ─── Drag & Drop ─────────────────────────────────────────
    function handleDragOver(e, zone) {
        e.preventDefault();
        zone.classList.add('drag-over');
    }
    function handleDragLeave(zone) {
        zone.classList.remove('drag-over');
    }
    function handleDrop(e, type) {
        e.preventDefault();
        const zone  = document.getElementById(type + 'Zone');
        zone.classList.remove('drag-over');
        const input = document.getElementById(type + 'Input');
        const dt    = new DataTransfer();
        dt.items.add(e.dataTransfer.files[0]);
        input.files = dt.files;
        previewFile(input, type + 'PreviewNew', type + 'Zone');
    }

    // ─── Delete File (AJAX) ───────────────────────────────────
    function deleteFile(type) {
        if (!confirm(`Remove the current ${type}?`)) return;

        fetch(`{{ url('settings/quotation/file') }}/${type}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const previewEl = document.getElementById(type === 'logo' ? 'logoPreview' : 'sigPreview');
                if (previewEl) previewEl.remove();
                if (type === 'logo') updatePreviewLogo('');
            }
        });
    }

    // ─── Form Save State ──────────────────────────────────────
    const settingsForm = document.getElementById('settingsForm');
    if (settingsForm) {
        settingsForm.addEventListener('submit', function() {
            syncTermsEditor();
            const btn    = document.getElementById('saveBtn');
            const status = document.getElementById('saveStatus');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving…';
            }
            if (status) status.textContent = 'Saving your settings…';
        });
    }

    // ─── Live Quotation Preview ───────────────────────────────
    const previewModal = document.getElementById('previewModal');
    if (previewModal) {
        previewModal.addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('show');
        });
    }

    // Build preview when modal opens
    const previewTrigger = document.querySelector('[onclick*="previewModal"]');
    if (previewTrigger) {
        previewTrigger.addEventListener('click', buildPreview);
    }

    function buildPreview() {
        const livePreview = document.getElementById('livePreview');
        if (!livePreview) return;

        const color           = document.getElementById('colorHex').value || '#fe5f04';
        const headerTextColor = document.getElementById('colorHex3').value || '#ffffff';
        const prefix          = document.getElementById('prefixInput').value || 'QT-';
        const padding         = parseInt(document.getElementById('paddingInput').value) || 6;
        const nextNum         = parseInt(document.getElementById('nextNumberInput')?.value) || 1805;
        const qNo             = prefix + String(nextNum).padStart(padding, '0');
        const logoEl          = document.getElementById('logoImg');
        const logoSrc         = logoEl ? logoEl.src : '';
        const sigEl           = document.getElementById('sigImg');
        const sigSrc          = sigEl ? sigEl.src : '';
        const company         = document.querySelector('[name="company_name"]')?.value || 'Your Company';
        const address         = document.querySelector('[name="company_address"]')?.value || '';

        livePreview.innerHTML = `
        <div style="background:${color};padding:20px;border-radius:16px;margin-bottom:20px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                <div>
                    ${logoSrc ? `<img src="${logoSrc}" style="height:48px;margin-bottom:10px;" alt="Logo">` : `<div style="font-size:20px;font-weight:800;color:${headerTextColor};">${company}</div>`}
                    <div style="font-size:12px;color:${headerTextColor};opacity:.9;white-space:pre-line;">${address}</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:28px;font-weight:800;color:${headerTextColor};">QUOTATION</div>
                    <div style="font-size:14px;color:${headerTextColor};opacity:.9;">${qNo}</div>
                    <div style="font-size:12px;color:${headerTextColor};opacity:.8;">Date: ${new Date().toLocaleDateString('en-IN')}</div>
                </div>
            </div>
        </div>

        <div style="height:4px;background:${color};border-radius:2px;margin-bottom:20px;"></div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
            <div>
                <div style="font-size:10px;font-weight:700;color:#9e9e9e;text-transform:uppercase;margin-bottom:4px;">Bill To</div>
                <div style="font-size:13px;font-weight:600;">Sample Client Pvt Ltd</div>
                <div style="font-size:12px;color:#7e7e7e;">123 Client Street, Chennai</div>
            </div>
            <div>
                <div style="font-size:10px;font-weight:700;color:#9e9e9e;text-transform:uppercase;margin-bottom:4px;">Valid Until</div>
                <div style="font-size:13px;">30 days from date</div>
            </div>
        </div>

        <table style="width:100%;border-collapse:collapse;margin-bottom:16px;">
            <thead>
                <tr style="background:${color}15;">
                    <th style="padding:10px 12px;font-size:11px;text-transform:uppercase;color:${color};text-align:left;">#</th>
                    <th style="padding:10px 12px;font-size:11px;text-transform:uppercase;color:${color};text-align:left;">Description</th>
                    <th style="padding:10px 12px;font-size:11px;text-transform:uppercase;color:${color};text-align:right;">Qty</th>
                    <th style="padding:10px 12px;font-size:11px;text-transform:uppercase;color:${color};text-align:right;">Unit Price</th>
                    <th style="padding:10px 12px;font-size:11px;text-transform:uppercase;color:${color};text-align:right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding:10px 12px;font-size:13px;border-bottom:1px solid #f5f5f5;">1</td>
                    <td style="padding:10px 12px;font-size:13px;border-bottom:1px solid #f5f5f5;">Website Design & Development</td>
                    <td style="padding:10px 12px;font-size:13px;border-bottom:1px solid #f5f5f5;text-align:right;">1</td>
                    <td style="padding:10px 12px;font-size:13px;border-bottom:1px solid #f5f5f5;text-align:right;">₹50,000</td>
                    <td style="padding:10px 12px;font-size:13px;border-bottom:1px solid #f5f5f5;text-align:right;">₹50,000</td>
                </tr>
                <tr>
                    <td style="padding:10px 12px;font-size:13px;">2</td>
                    <td style="padding:10px 12px;font-size:13px;">Monthly Maintenance (3 months)</td>
                    <td style="padding:10px 12px;font-size:13px;text-align:right;">3</td>
                    <td style="padding:10px 12px;font-size:13px;text-align:right;">₹5,000</td>
                    <td style="padding:10px 12px;font-size:13px;text-align:right;">₹15,000</td>
                </tr>
            </tbody>
        </table>

        <div style="display:flex;justify-content:flex-end;margin-bottom:20px;">
            <div style="width:220px;">
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:4px 0;">
                    <span style="color:#7e7e7e;">Subtotal</span><span>₹65,000</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:4px 0;">
                    <span style="color:#7e7e7e;">GST (18%)</span><span>₹11,700</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:700;padding:10px 0;border-top:2px solid ${color};margin-top:6px;color:${color};">
                    <span>TOTAL</span><span>₹76,700</span>
                </div>
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;padding-top:16px;border-top:1px solid #f0f0f0;">
            <div style="max-width:60%;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;margin-bottom:6px;color:${color};">Terms & Conditions</div>
                <div style="font-size:11px;color:#7e7e7e;">1. This quotation is valid for 30 days from the date of issue.</div>
                <div style="font-size:11px;color:#7e7e7e;">2. Payment: 50% advance, balance on delivery.</div>
            </div>
            <div style="text-align:right;">
                ${sigSrc ? `<img src="${sigSrc}" style="height:48px;margin-bottom:4px;" alt="Signature"><br>` : ''}
                <div style="font-size:11px;color:#9e9e9e;">Authorized Signatory</div>
                <div style="font-size:12px;font-weight:600;">${company}</div>
            </div>
        </div>`;
    }

    function refreshPreviewIfOpen() {
        if (previewModal && previewModal.classList.contains('show')) {
            buildPreview();
        }
    }

    function updatePreviewColor(hex) { refreshPreviewIfOpen(); }
    function updatePreviewColor2(hex) { refreshPreviewIfOpen(); }
    function updatePreviewHeaderTextColor(hex) { refreshPreviewIfOpen(); }
    function updatePreviewLogo(src)  {
        const spLogo = document.getElementById('spPrevLogoImg');
        if (spLogo) {
            if (src) {
                spLogo.src = src;
                spLogo.style.display = 'block';
            } else {
                spLogo.removeAttribute('src');
                spLogo.style.display = 'none';
            }
        }
        refreshPreviewIfOpen();
    }

    // ─── Live Spacing Preview ────────────────────────────────
    const SPACING_DEFAULTS = {
        page_margin_top: 14,
        page_margin_right: 16,
        page_margin_bottom: 14,
        page_margin_left: 16,
        header_padding_y: 14,
        header_padding_x: 18,
        meta_padding_y: 6,
        meta_padding_x: 14,
        meta_margin_y: 0,
        meta_row_padding_y: 3,
        party_head_padding_y: 0,
        party_head_padding_x: 0,
        party_body_padding_y: 0,
        party_body_padding_x: 0,
        party_margin_y: 0,
        table_cell_padding_y: 5,
        table_cell_padding_x: 8,
        bottom_padding_y: 12,
        bottom_padding_x: 14,
        notes_margin_top: 12,
        notes_padding_y: 0,
        notes_padding_x: 0,
        payment_terms_margin_top: 12,
        payment_terms_padding_y: 0,
        payment_terms_padding_x: 0,
        bank_details_margin_top: 12,
        bank_details_padding_y: 0,
        bank_details_padding_x: 0,
        font_family: 'DejaVu Sans',
        section_header_bg: '#f2f3f4',
        border_color: '#9ca3af',
        border_size: 1,
        signature_height: 55,
        signature_width: 150,
        signature_align: 'center',
        signature_align_v: 'bottom',
        header_align_h: 'left',
        header_align_v: 'middle',
        meta_align_h: 'left',
        meta_align_v: 'top',
        party_align_h: 'left',
        party_align_v: 'top',
        table_align_h: 'left',
        table_align_v: 'top',
        notes_align_h: 'left',
        notes_align_v: 'top',
        payment_terms_align_h: 'left',
        payment_terms_align_v: 'top',
        bank_details_align_h: 'left',
        bank_details_align_v: 'top',
    };

    function spStrVal(key) {
        const el = document.getElementById('sp_' + key);
        return el && el.value ? el.value : SPACING_DEFAULTS[key];
    }

    function mapFlexAlignH(v) {
        return v === 'center' ? 'center' : (v === 'right' ? 'flex-end' : 'flex-start');
    }

    function mapFlexAlignV(v) {
        return v === 'middle' ? 'center' : (v === 'bottom' ? 'flex-end' : 'flex-start');
    }

    function spVal(key) {
        const el = document.getElementById('sp_' + key);
        const n = el ? parseInt(el.value, 10) : NaN;
        return isNaN(n) || n < 0 ? SPACING_DEFAULTS[key] : n;
    }

    function updateSpacingPreview() {
        const mt = spVal('page_margin_top');
        const mr = spVal('page_margin_right');
        const mb = spVal('page_margin_bottom');
        const ml = spVal('page_margin_left');

        const hy = spVal('header_padding_y');
        const hx = spVal('header_padding_x');
        const my = spVal('meta_padding_y');
        const mx = spVal('meta_padding_x');
        const phy = spVal('party_head_padding_y');
        const phx = spVal('party_head_padding_x');
        const pby = spVal('party_body_padding_y');
        const pbx = spVal('party_body_padding_x');
        const pmy = spVal('party_margin_y');
        const cy = spVal('table_cell_padding_y');
        const cx = spVal('table_cell_padding_x');
        const by = spVal('bottom_padding_y');
        const bx = spVal('bottom_padding_x');

        const marginBox = document.getElementById('spacingPreviewMarginBox');
        if (marginBox) {
            // Scale mm slightly (~1.5px per mm) for compact preview
            marginBox.style.padding = `${mt * 1.5}px ${mr * 1.5}px ${mb * 1.5}px ${ml * 1.5}px`;
        }
        const readout = document.getElementById('spMarginReadout');
        if (readout) {
            readout.textContent = `Page Margin: ${mt}mm ${mr}mm ${mb}mm ${ml}mm`;
        }

        const hdr = document.getElementById('spPrevHeader');
        if (hdr) {
            hdr.style.padding = `${hy}px ${hx}px`;
            hdr.style.alignItems = mapFlexAlignV(spStrVal('header_align_v'));
        }
        const hdrInfo = document.getElementById('spPrevHeaderInfo');
        if (hdrInfo) {
            const hdrAlignH = spStrVal('header_align_h');
            hdrInfo.style.justifyContent = mapFlexAlignH(hdrAlignH);
            hdrInfo.style.textAlign = hdrAlignH;
        }

        const metaWrap = document.getElementById('spPrevMetaWrap');
        if (metaWrap) {
            const mmy = spVal('meta_margin_y');
            metaWrap.style.marginTop = `${mmy}px`;
            metaWrap.style.marginBottom = `${mmy}px`;
        }
        const metaAlignH = spStrVal('meta_align_h');
        const metaAlignV = mapFlexAlignV(spStrVal('meta_align_v'));
        ['spPrevMeta1', 'spPrevMeta2'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.style.padding = `${my}px ${mx}px`;
                el.style.textAlign = metaAlignH;
                el.style.justifyContent = metaAlignV;
            }
        });
        const mrpy = spVal('meta_row_padding_y');
        document.querySelectorAll('.sp-prev-meta-row').forEach(row => {
            row.style.padding = `${mrpy}px 0`;
        });

        const partiesWrap = document.getElementById('spPrevPartiesWrap');
        if (partiesWrap) {
            partiesWrap.style.marginTop = `${pmy}px`;
            partiesWrap.style.marginBottom = `${pmy}px`;
        }

        const partyAlignH = spStrVal('party_align_h');
        const partyAlignV = mapFlexAlignV(spStrVal('party_align_v'));
        ['spPrevPartyHead1', 'spPrevPartyHead2'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.style.padding = `${phy}px ${phx}px`;
                el.style.textAlign = partyAlignH;
            }
        });

        ['spPrevPartyBody1', 'spPrevPartyBody2'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.style.padding = `${pby}px ${pbx}px`;
                el.style.textAlign = partyAlignH;
                el.style.justifyContent = partyAlignV;
            }
        });

        const tableAlignH = spStrVal('table_align_h');
        const tableAlignV = spStrVal('table_align_v');
        document.querySelectorAll('.sp-prev-cell').forEach(cell => {
            cell.style.padding = `${cy}px ${cx}px`;
            cell.style.textAlign = tableAlignH;
            cell.style.verticalAlign = tableAlignV;
        });

        const bottomLeft = document.getElementById('spPrevBottomLeft');
        if (bottomLeft) bottomLeft.style.padding = `${by}px ${bx}px`;

        const notesEl = document.getElementById('spPrevNotes');
        if (notesEl) {
            notesEl.style.marginTop = `${spVal('notes_margin_top')}px`;
            notesEl.style.padding = `${spVal('notes_padding_y')}px ${spVal('notes_padding_x')}px`;
            notesEl.style.textAlign = spStrVal('notes_align_h');
            notesEl.style.display = 'flex';
            notesEl.style.flexDirection = 'column';
            notesEl.style.justifyContent = mapFlexAlignV(spStrVal('notes_align_v'));
        }

        const ptEl = document.getElementById('spPrevPaymentTerms');
        if (ptEl) {
            ptEl.style.marginTop = `${spVal('payment_terms_margin_top')}px`;
            ptEl.style.padding = `${spVal('payment_terms_padding_y')}px ${spVal('payment_terms_padding_x')}px`;
            ptEl.style.textAlign = spStrVal('payment_terms_align_h');
            ptEl.style.display = 'flex';
            ptEl.style.flexDirection = 'column';
            ptEl.style.justifyContent = mapFlexAlignV(spStrVal('payment_terms_align_v'));
        }

        const bankEl = document.getElementById('spPrevBankDetails');
        if (bankEl) {
            bankEl.style.marginTop = `${spVal('bank_details_margin_top')}px`;
            bankEl.style.padding = `${spVal('bank_details_padding_y')}px ${spVal('bank_details_padding_x')}px`;
            bankEl.style.textAlign = spStrVal('bank_details_align_h');
            bankEl.style.display = 'flex';
            bankEl.style.flexDirection = 'column';
            bankEl.style.justifyContent = mapFlexAlignV(spStrVal('bank_details_align_v'));
        }

        const fontEl = document.getElementById('sp_font_family');
        const fontFamily = fontEl ? fontEl.value : 'DejaVu Sans';
        const headerBgEl = document.getElementById('sp_section_header_bg');
        const headerBg = headerBgEl ? headerBgEl.value : '#f2f3f4';
        const borderColorEl = document.getElementById('sp_border_color');
        const borderColor = borderColorEl ? borderColorEl.value : '#9ca3af';
        const borderSize = spVal('border_size');

        const headerBgHex = document.getElementById('sp_section_header_bg_hex');
        if (headerBgHex) headerBgHex.textContent = headerBg;
        const borderHex = document.getElementById('sp_border_color_hex');
        if (borderHex) borderHex.textContent = borderColor;

        const sheet = document.getElementById('spacingPreviewSheet');
        if (sheet) {
            sheet.style.fontFamily = `'${fontFamily}', Verdana, sans-serif`;
            sheet.style.border = `${borderSize}px solid ${borderColor}`;
            sheet.querySelectorAll('[style*="border"]').forEach(el => {
                ['borderTop', 'borderRight', 'borderBottom', 'borderLeft'].forEach(prop => {
                    if (el.style[prop] && el.style[prop] !== 'none') {
                        el.style[prop] = `${borderSize}px solid ${borderColor}`;
                    }
                });
            });
        }

        const partyHdrRow = document.getElementById('spPrevPartyHeaderRow');
        if (partyHdrRow) partyHdrRow.style.background = headerBg;
        const tblHdrRow = document.getElementById('spPrevTableHeaderRow');
        if (tblHdrRow) tblHdrRow.style.background = headerBg;

        const sigH = spVal('signature_height');
        const sigW = spVal('signature_width');
        const sigAlignEl = document.getElementById('sp_signature_align');
        const sigAlign = sigAlignEl ? sigAlignEl.value : 'center';
        const sigWrap = document.getElementById('spPrevSigWrap');
        if (sigWrap) {
            sigWrap.style.textAlign = sigAlign;
            sigWrap.style.justifyContent = mapFlexAlignV(spStrVal('signature_align_v'));
        }
        const sigImg = document.getElementById('spPrevSigImg');
        if (sigImg) {
            // Scale slightly for compact preview (0.65x)
            sigImg.style.maxHeight = `${Math.round(sigH * 0.65)}px`;
            sigImg.style.maxWidth = `${Math.round(sigW * 0.65)}px`;
        }
    }

    function resetSpacingDefaults() {
        Object.keys(SPACING_DEFAULTS).forEach(key => {
            const el = document.getElementById('sp_' + key);
            if (el) el.value = SPACING_DEFAULTS[key];
        });
        updateSpacingPreview();
    }

    document.querySelectorAll('.spacing-input').forEach(input => {
        input.addEventListener('input', updateSpacingPreview);
        input.addEventListener('change', updateSpacingPreview);
    });
    updateSpacingPreview();

    // ─── Smooth scroll for nav items ─────────────────────────
    document.querySelectorAll('.settings-nav-item').forEach(link => {
        const href = link.getAttribute('href');
        if (!href || !href.startsWith('#')) return;
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
</script>
@endpush
