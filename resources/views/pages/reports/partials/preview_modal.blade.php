{{-- Reusable Report Fullscreen Preview Modal --}}
@php
    $modalId    = $modalId ?? 'reportPreviewModal';
    $loaderId   = $loaderId ?? ($modalId . 'Loader');
    $frameId    = $frameId ?? ($modalId . 'Frame');
    $countId    = $countId ?? ($modalId . 'RecordCount');
    $excelBtnId = $excelBtnId ?? ($modalId . 'ExportExcelBtn');
    $pdfBtnId   = $pdfBtnId ?? ($modalId . 'ExportPDFBtn');
    $title      = $title ?? ($modalTitle ?? 'Report Preview');
    $scaleFunc  = $scaleFunc ?? 'setReportScale';
    $closeFunc  = $closeFunc ?? 'closeReportPreview';
    $scaleClass = $scaleClass ?? 'report-scale-btn';
    $hasExcel   = $hasExcel ?? true;
    $hasPdf     = $hasPdf ?? true;
@endphp

<div id="{{ $modalId }}" style="
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    z-index: 99999;
    background: #0f172a;
    flex-direction: column;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
">
    {{-- Toolbar --}}
    <div style="
        background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
        padding: 10px 20px;
        display: flex;
        align-items: center;
        gap: 12px;
        border-bottom: 1px solid #334155;
        flex-shrink: 0;
        flex-wrap: wrap;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
    ">
        <div style="color: #f8fafc; font-size: 13.5px; font-weight: 700; letter-spacing: 0.2px; margin-right: auto; display: flex; align-items: center; gap: 8px;">
            <span style="width: 28px; height: 28px; border-radius: 7px; background: rgba(254, 95, 4, 0.16); color: #fe5f04; display: inline-flex; align-items: center; justify-content: center;">
                <i class="bi bi-file-earmark-bar-graph"></i>
            </span>
            <span>{{ $title }}</span>
            <span id="{{ $countId }}" style="background: #334155; color: #e2e8f0; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px; border: 1px solid #475569;"></span>
        </div>

        <div style="display: inline-flex; align-items: center; gap: 3px; background: #1e293b; padding: 3px; border-radius: 8px; border: 1px solid #334155;">
            <span style="color: #94a3b8; font-size: 11px; font-weight: 600; padding: 0 6px;">Zoom</span>
            <button type="button" onclick="{{ $scaleFunc }}(90)" class="{{ $scaleClass }}" data-scale="90" style="background: transparent; color: #cbd5e1; border: none; padding: 4px 9px; border-radius: 6px; font-size: 11.5px; font-weight: 600; cursor: pointer;">90%</button>
            <button type="button" onclick="{{ $scaleFunc }}(100)" class="{{ $scaleClass }}" data-scale="100" style="background: #475569; color: #ffffff; border: none; padding: 4px 9px; border-radius: 6px; font-size: 11.5px; font-weight: 600; cursor: pointer;">100%</button>
            <button type="button" onclick="{{ $scaleFunc }}(110)" class="{{ $scaleClass }}" data-scale="110" style="background: transparent; color: #cbd5e1; border: none; padding: 4px 9px; border-radius: 6px; font-size: 11.5px; font-weight: 600; cursor: pointer;">110%</button>
        </div>

        @if($hasExcel)
        <button type="button" id="{{ $excelBtnId }}" class="rp-action-btn" style="background: #16a34a; color: #fff; border: 1px solid #15803d; padding: 6px 14px; border-radius: 7px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
            <i class="bi bi-file-earmark-excel"></i> Export Excel
        </button>
        @endif

        @if($hasPdf)
        <button type="button" id="{{ $pdfBtnId }}" class="rp-action-btn" style="background: #2563eb; color: #fff; border: 1px solid #1d4ed8; padding: 6px 14px; border-radius: 7px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
            <i class="bi bi-printer"></i> Print / Save as PDF
        </button>
        @endif

        <button type="button" class="report-preview-close-btn rp-action-btn" data-modal="{{ $modalId }}" onclick="(window['{{ $closeFunc }}'] ? window['{{ $closeFunc }}']() : null); document.getElementById('{{ $modalId }}').style.display='none';" style="background: #dc2626; color: #fff; border: 1px solid #b91c1c; padding: 6px 14px; border-radius: 7px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
            <i class="bi bi-x-lg"></i> Close
        </button>
    </div>

    {{-- Loading Spinner --}}
    <div id="{{ $loaderId }}" class="report-preview-loader" style="display: flex; flex: 1; align-items: center; justify-content: center; flex-direction: column; gap: 12px; background: #1e293b;">
        <div style="width: 40px; height: 40px; border: 4px solid #334155; border-top-color: #fe5f04; border-radius: 50%; animation: reportSpin 0.8s linear infinite;"></div>
        <span style="color: #cbd5e1; font-size: 13px; font-weight: 500;">Preparing report preview...</span>
    </div>

    {{-- iFrame --}}
    <iframe id="{{ $frameId }}" class="report-preview-frame" style="display: none; flex: 1; border: none; background: #e2e8f0;" srcdoc=""></iframe>
</div>

<style>
@keyframes reportSpin { to { transform: rotate(360deg); } }
.{{ $scaleClass }}:hover { background: #475569 !important; color: #fff !important; }
.rp-action-btn { transition: filter 0.15s ease, transform 0.15s ease; }
.rp-action-btn:hover { filter: brightness(1.08); }
</style>
