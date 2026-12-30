@extends('layouts.app')

@section('title', 'Create Quotation')

@push('styles')
{{-- Select2 CSS --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
/* ── Layout ─────────────────────────────────────────────── */
.page-wrapper   { padding: 28px 32px; max-width: 100%; }
.page-header    { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
.page-title     { font-size:22px; font-weight:700; color:#121212; }
.back-link      { color:#9e9e9e; font-size:13px; text-decoration:none; }
.back-link:hover{ color:#fe5f04; }

/* ── Card ────────────────────────────────────────────────── */
.form-card {
    background:#fff; border:1px solid #e1dee3;
    border-radius:14px; padding:28px; margin-bottom:20px;
}
.form-card-title{
    font-size:15px; font-weight:600; color:#121212;
    margin-bottom:20px; padding-bottom:10px;
    border-bottom:1px solid #f0f0f0;
    display:flex; align-items:center; gap:8px;
}
.form-card-title i{ color:#fe5f04; }

/* ── Grid ────────────────────────────────────────────────── */
.grid-2{ display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.grid-3{ display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px; }
.grid-4{ display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:16px; }
.address-grid{ display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:16px; align-items:stretch; }
.address-grid.same-address-mode{ grid-template-columns:minmax(0,1fr); }

/* ── Inputs ──────────────────────────────────────────────── */
.form-group       { display:flex; flex-direction:column; gap:6px; }
.form-label       { font-size:12px; font-weight:600; color:#6e6e6e; }
.form-control {
    border:1px solid #e1dee3; border-radius:10px;
    padding:9px 14px; font-size:13px; color:#121212;
    font-family:inherit; background:#fcfcfc;
    transition:border-color .2s;
    width:100%;
}
.form-control:focus{ outline:none; border-color:#fe5f04; background:#fff; }
textarea.form-control{ resize:vertical; min-height:80px; }
.input-readonly{ background:#f4f4f4; color:#888; cursor:not-allowed; }
.address-card{ padding:24px; margin-bottom:0; }
.address-card .form-card-title{ margin-bottom:16px; }
.address-card textarea.form-control{ min-height:132px; background:#fff; }
.address-meta{ margin-top:-4px; margin-bottom:10px; font-size:12px; color:#8a8a8a; line-height:1.5; }
.address-toggle-card{
    display:flex; flex-direction:column; gap:10px; margin-top:14px; padding:12px 14px;
    border:1px dashed #ffd0b3; border-radius:14px; background:linear-gradient(180deg,#fff9f5 0%,#fff 100%);
}
.address-toggle-title{
    font-size:11px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:#a46a47;
}
.address-toggle-row{
    display:flex; align-items:center; justify-content:space-between; gap:12px;
}
.address-toggle-copy{
    font-size:12px; line-height:1.5; color:#7b6a5e;
}
.address-switch{
    position:relative; width:42px; height:24px; flex-shrink:0;
}
.address-switch input{ position:absolute; inset:0; opacity:0; cursor:pointer; }
.address-slider{
    position:absolute; inset:0; border-radius:999px; background:#fed7aa; transition:background .2s ease;
}
.address-slider::after{
    content:''; position:absolute; top:3px; left:3px; width:18px; height:18px; border-radius:50%;
    background:#fff; box-shadow:0 4px 12px rgba(15,23,42,.16); transition:transform .2s ease;
}
.address-switch input:checked + .address-slider{ background:#fb923c; }
.address-switch input:checked + .address-slider::after{ transform:translateX(18px); }
.ship-address-section.is-hidden{ display:none; }

/* ── Products Table ──────────────────────────────────────── */
.products-table-wrapper{ overflow-x:auto; }
table.products-table{ width:100%; border-collapse:collapse; }
table.products-table th{
    padding:10px 12px; font-size:11px; font-weight:600;
    color:#7c7c7c; background:#f8f8f8;
    border-bottom:1px solid #e1dee3; text-align:left;
}
table.products-table td{
    padding:8px 8px; vertical-align:middle;
    border-bottom:1px solid #f4f4f4;
}
table.products-table tbody tr:last-child td{ border-bottom:none; }
.td-product  { min-width:220px; }
.td-desc     { min-width:180px; }
.td-qty      { width:90px; }
.td-price    { width:120px; }
.td-disc     { width:110px; }
.td-total    { width:120px; text-align:right; }
.td-del      { width:44px; text-align:center; }

.row-total-val{ font-weight:600; color:#121212; font-size:13px; }

/* ── Totals ──────────────────────────────────────────────── */
.totals-row{ display:flex; justify-content:flex-end; margin-top:18px; }
.totals-box{
    border:1px solid #e1dee3; border-radius:12px;
    padding:16px 24px; min-width:280px;
    display:flex; flex-direction:column; gap:10px;
}
.totals-line{ display:flex; justify-content:space-between; font-size:13px; color:#444; }
.totals-line.grand{
    font-size:16px; font-weight:700; color:#121212;
    padding-top:10px; border-top:1px solid #e1dee3;
}

/* ── Buttons ─────────────────────────────────────────────── */
.btn-add-row{
    display:inline-flex; align-items:center; gap:6px;
    background:#fff8f4; color:#fe5f04;
    border:1px dashed #ffc19e; border-radius:10px;
    padding:7px 16px; font-size:13px; font-weight:600;
    cursor:pointer; margin-top:14px;
}
.btn-add-row:hover{ background:#ffe8d6; }
.btn-del-row{
    background:none; border:none; color:#ccc;
    cursor:pointer; font-size:18px; line-height:1;
    padding:4px;
}
.btn-del-row:hover{ color:#e53935; }
.btn-submit{
    display:inline-flex; align-items:center; gap:8px;
    background:#fe5f04; color:#fff; border:none;
    padding:10px 28px; border-radius:20px;
    font-size:14px; font-weight:600; cursor:pointer;
    font-family:inherit;
}
.btn-submit:hover{ background:#e05400; }
.form-footer{
    display:flex; justify-content:flex-end;
    gap:12px; margin-top:24px;
}
.btn-cancel{
    display:inline-flex; align-items:center; gap:8px;
    background:#f4f4f4; color:#555; border:none;
    padding:10px 24px; border-radius:20px;
    font-size:14px; font-weight:500; cursor:pointer;
    text-decoration:none; font-family:inherit;
}

/* ── Select2 overrides ───────────────────────────────────── */
.select2-container--default .select2-selection--single{
    border:1px solid #e1dee3; border-radius:10px;
    height:38px; background:#fcfcfc;
    display:flex; align-items:center;
}
.select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:36px; padding-left:14px; color:#121212; font-size:13px;
}
.select2-container--default .select2-selection--single .select2-selection__arrow{ height:36px; }
.select2-dropdown{ border:1px solid #e1dee3; border-radius:10px; box-shadow:0 4px 16px rgba(0,0,0,.08); }
.select2-container--default .select2-results__option--highlighted[aria-selected]{
    background-color:#fe5f04;
}

/* ── Validation errors ───────────────────────────────────── */
.is-invalid{ border-color:#e53935 !important; }
.error-text{ color:#e53935; font-size:11px; margin-top:2px; }
@media (max-width: 992px){
    .address-grid{ grid-template-columns:1fr; }
}
</style>
@endpush

@section('content')
<div class="page-wrapper">

    {{-- Header --}}
    <div class="page-header">
        <div>
            <a href="{{ route('quotations.index') }}" class="back-link">
                <i class="bi bi-arrow-left"></i> Back to Quotations
            </a>
            <div class="page-title" style="margin-top:4px">Create Quotation - {{ $lead?->contact_name }} {{ $lead?->company_name }}</div>
        </div>
    </div>

    {{-- Validation errors --}}
    @if($errors->any())
    <div style="background:#fff5f5;border:1px solid #ffc4c4;border-radius:10px;padding:14px 18px;margin-bottom:20px;color:#c00;font-size:13px;">
        <strong>Please fix the following errors:</strong>
        <ul style="margin:8px 0 0 16px; padding:0">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('quotations.store') }}" id="quotationForm">
        @csrf

        {{-- ── Section 1: Quotation Info ── --}}
        <div class="form-card">
            <div class="form-card-title">
                <i class="bi bi-file-earmark-text-fill"></i> Quotation Details
            </div>

            <div class="grid-4" style="margin-bottom:16px">
                {{-- Quotation No --}}
                <div class="form-group">
                    <label class="form-label">Quotation Number</label>
                    <input type="text" class="form-control input-readonly"
                           value="{{ $defaults['quotation_no'] }}" readonly>
                </div>

                {{-- Date --}}
                <div class="form-group">
                    <label class="form-label">Quotation Date <span style="color:#e53935">*</span></label>
                    <input type="date" name="quotation_date" class="form-control @error('quotation_date') is-invalid @enderror"
                           value="{{ old('quotation_date', $defaults['quotation_date']) }}" required>
                    @error('quotation_date')<div class="error-text">{{ $message }}</div>@enderror
                </div>

                {{-- Valid Until --}}
                <div class="form-group">
                    <label class="form-label">Valid Until <span style="color:#e53935">*</span></label>
                    <input type="date" name="valid_until" class="form-control @error('valid_until') is-invalid @enderror"
                           value="{{ old('valid_until', $defaults['valid_until']) }}" required>
                    @error('valid_until')<div class="error-text">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Client GST Number</label>
                    <input type="text" name="gst_number" id="gstNumberInput" class="form-control @error('gst_number') is-invalid @enderror"
                           value="{{ old('gst_number', $defaults['gst_number'] ?? '') }}" placeholder="33ABCDE1234F1Z5" maxlength="20">
                    <div id="gstStatusMsg" style="display:none; font-size:11px; margin-top:4px; font-weight:600;"></div>
                    @error('gst_number')<div class="error-text">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Customer State <span style="color:#e53935">*</span></label>
                    <select name="customer_state" id="customerStateInput" class="form-control @error('customer_state') is-invalid @enderror" required>
                        @foreach(\App\Models\Quotation::INDIAN_STATES as $state)
                            <option value="{{ $state }}" {{ old('customer_state', $defaults['customer_state']) === $state ? 'selected' : '' }}>{{ $state }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" id="sellerStateInput" value="{{ $defaults['seller_state'] }}">
                    @error('customer_state')<div class="error-text">{{ $message }}</div>@enderror
                </div>

            </div>

             <div class="address-grid same-address-mode" id="addressGrid" style="margin-bottom:16px">
             <div class="form-card address-card">
            <div class="form-card-title">
                <i class="bi bi-sticky-fill"></i> Bill To Address
            </div>
            <div class="form-group">
                <div class="address-meta">Enter the billing address exactly as it should appear on the quotation.</div>
                <textarea name="bill_to_address" id="billToAddress" class="form-control" placeholder="Address">{{ old('bill_to_address', $defaults['bill_to_address'] ?? '') }}</textarea>
            </div>
            <div class="address-toggle-card">
                <div class="address-toggle-title">Shipping Preference</div>
                <div class="address-toggle-row">
                    <div class="address-toggle-copy">Same as billing address</div>
                    <label class="address-switch" for="sameAsBillingToggle">
                        <input type="checkbox" id="sameAsBillingToggle" name="same_as_billing" value="1" {{ old('same_as_billing', '1') ? 'checked' : '' }}>
                        <span class="address-slider"></span>
                    </label>
                </div>
            </div>
        </div>

         <div class="form-card address-card ship-address-section is-hidden" id="shipAddressSection">
            <div class="form-card-title">
                <i class="bi bi-sticky-fill"></i> Ship To Address
            </div>
            <div class="form-group">
                <div class="address-meta">Use a separate shipping destination only when delivery differs from billing.</div>
                <textarea name="ship_to_address" id="shipToAddress" class="form-control" placeholder="Address">{{ old('ship_to_address', $defaults['ship_to_address'] ?? '') }}</textarea>
            </div>
        </div>
        </div>

        </div>

        {{-- ── Section 2: Products ── --}}
        <div class="form-card">
            <div class="form-card-title">
                <i class="bi bi-box-seam-fill"></i> Products / Services
            </div>

            {{-- Embed products as JS data --}}
            <script id="productsData" type="application/json">
                {!! json_encode($products->map(fn($p) => [
                    'id'          => $p->id,
                    'text'        => $p->product_name,
                    'description' => $p->description ?? '',
                    'price'       => $p->base_price,
                    'discount_type'  => $p->discount_type ?? 'fixed',
                    'discount_value' => (float) ($p->discount_value ?? 0),
                ])) !!}
            </script>

            {{-- Embed initial items as JS data --}}
            <script id="initialItemsData" type="application/json">
                {!! json_encode($initialItems ?? []) !!}
            </script>

            <div class="products-table-wrapper">
                <table class="products-table" id="productsTable">
                    <thead>
                        <tr>
                            <th class="td-product">Product</th>
                            <th class="td-desc">Description <span style="color:#ef4444;">*</span></th>
                            <th class="td-qty">Qty</th>
                            <th class="td-price">Unit Price (₹)</th>
                            <th class="td-disc">Discount (₹)</th>
                            <th class="td-total">Total (₹)</th>
                            <th class="td-del"></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        {{-- rows injected by JS --}}
                    </tbody>
                </table>
            </div>

            <button type="button" class="btn-add-row" id="addRowBtn">
                <i class="bi bi-plus-circle"></i> Add Product
            </button>

            {{-- Totals --}}
            <div class="totals-row">
                <div class="totals-box">
                    <div class="totals-line">
                        <span>Subtotal</span>
                        <span id="displaySubtotal">₹0.00</span>
                    </div>
                    <div class="totals-line" id="cgstLine">
                        <span>CGST (<span id="displayTaxPctCgst">0</span>%)</span>
                        <span id="displayTaxAmtCgst">₹0.00</span>
                    </div>
                    <div class="totals-line" id="sgstLine">
                        <span>SGST (<span id="displayTaxPctSgst">0</span>%)</span>
                        <span id="displayTaxAmtSgst">₹0.00</span>
                    </div>

                    {{--  <div class="totals-line">
                        <span>Tax (<span id="displayTaxPct">0</span>%)</span>
                        <span id="displayTaxAmt">₹0.00</span>
                    </div>  --}}
                    <div class="totals-line" id="igstLine" style="display:none;">
                        <span>IGST (<span id="displayTaxPctIgst">0</span>%)</span>
                        <span id="displayTaxAmtIgst">₹0.00</span>
                    </div>
                    <div class="totals-line grand">
                        <span>Grand Total</span>
                        <span id="displayTotal">₹0.00</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Section 3: Notes ── --}}

        <div class="grid-2" style="margin-bottom:16px">
             <div class="form-card">
            <div class="form-card-title">
                <i class="bi bi-sticky-fill"></i> Payment Terms
            </div>
            <div class="form-group">
                <textarea id="paymentTermsEditor" name="payment_terms" class="form-control" placeholder="Payment Terms…">{{ old('payment_terms', $defaults['payment_terms'] ?? '') }}</textarea>
            </div>
        </div>

         <div class="form-card">
            <div class="form-card-title">
                <i class="bi bi-sticky-fill"></i> Notes
            </div>
            <div class="form-group">
                <textarea id="notesEditor" name="notes" class="form-control" placeholder="Optional internal notes…">{{ old('notes') }}</textarea>
                <input type="hidden" name="lead_id" value="{{ $leadId ?? null }}">
            </div>
        </div>
        </div>

        {{-- ── Section 4: Terms & Conditions ── --}}
        <div class="form-card" style="margin-bottom:16px">
            <div class="form-card-title">
                <i class="bi bi-file-earmark-text-fill"></i> Terms &amp; Conditions
            </div>
            <div class="form-group">
                <textarea id="termsConditionsEditor" name="terms_conditions" class="form-control" rows="6" placeholder="Terms &amp; Conditions…">{{ old('terms_conditions', $defaults['terms_conditions'] ?? '') }}</textarea>
                <small style="display:block; margin-top:6px; color:#64748b; font-size:12px;">
                    Pre-filled from Quotation Settings. You can customize it for this quotation if needed.
                </small>
            </div>
        </div>


        {{-- Footer --}}
        <div class="form-footer">
            <a href="{{ route('quotations.index') }}" class="btn-cancel">Cancel</a>
            <button type="submit" class="btn-submit" id="submitBtn">
                <i class="bi bi-save2-fill"></i> Save Quotation
            </button>
        </div>

    </form>
</div>
@endsection

@push('scripts')
{{-- jQuery (if not already in layout) --}}
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
{{-- Select2 --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
{{-- TinyMCE --}}
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js" referrerpolicy="origin"></script>

<script>
if (window.tinymce) {
    const initRichEditor = function (selector, minHeight) {
        tinymce.init({
            selector: selector,
            base_url: 'https://cdn.jsdelivr.net/npm/tinymce@6.8.5',
            suffix: '.min',
            plugins: 'lists link table code autoresize',
            toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | alignleft aligncenter alignright | link table | removeformat code',
            menubar: false,
            branding: false,
            promotion: false,
            min_height: minHeight,
            content_style: "body { font-family: Inter, Arial, sans-serif; font-size: 13px; color: #121212; }",
            setup: function (editor) {
                editor.on('change keyup input undo redo SetContent', function () {
                    editor.save();
                });
            },
            init_instance_callback: function (editor) {
                editor.save();
            }
        });
    };

    if (document.getElementById('paymentTermsEditor') || document.getElementById('notesEditor')) {
        initRichEditor('#paymentTermsEditor, #notesEditor', 180);
    }
    if (document.getElementById('termsConditionsEditor')) {
        initRichEditor('#termsConditionsEditor', 220);
    }
}



$(function () {



    /* ── Product data from Blade ─────────────────────────────────────────── */
    const PRODUCTS = JSON.parse(document.getElementById('productsData').textContent);
    const GST_RATE = 18;
    const sellerState = ($('#sellerStateInput').val() || 'Tamil Nadu').trim().toLowerCase();
    const productMap = {};
    PRODUCTS.forEach(p => { productMap[p.id] = p; });

    let rowIndex = 1;

    /* ── Helpers ─────────────────────────────────────────────────────────── */
    const fmt  = n => '₹' + parseFloat(n || 0).toFixed(2);
    const fnum = n => parseFloat(n || 0);

    function getRow(rowOrElement) {
        return $(rowOrElement).closest('tr');
    }

    function getDiscountAmount(row) {
        const qty = fnum(row.find('.item-qty').val());
        const price = fnum(row.find('.item-price').val());
        const enteredDiscount = fnum(row.find('.item-disc').val());
        const discountMode = row.data('discount-mode');
        const discountType = row.data('product-discount-type');
        const discountValue = fnum(row.data('product-discount-value'));

        if (discountMode === 'product') {
            if (discountType === 'percentage') {
                return (qty * price) * (discountValue / 100);
            }

            return discountValue;
        }

        return enteredDiscount;
    }

    function syncDiscountInput(row) {
        if (row.data('discount-mode') !== 'product') {
            return;
        }

        row.find('.item-disc').val(getDiscountAmount(row).toFixed(2));
    }


    let isAddingRow = false;

    /* ── Add a new product row ───────────────────────────────────────────── */
    function addRow(data = {}) {

         if (isAddingRow) return; // 🔥 prevent double call
    isAddingRow = true;

        const idx = Date.now();

        const row = $(`
            <tr id="item-row-${idx}">
                <td class="td-product">
                    <select name="items[${idx}][product_id]"
                            class="product-select"
                            data-row="${idx}" required>
                        <option value="">— Select —</option>
                        ${PRODUCTS.map(p => `<option value="${p.id}"
                            ${data.product_id == p.id ? 'selected' : ''}
                            data-desc="${p.description || ''}"
                            data-price="${p.price}">${p.text}</option>`).join('')}
                    </select>
                    <input type="hidden" name="items[${idx}][item_name]"
                           class="item-name"
                           value="${data.item_name || ''}">
                </td>
                <td class="td-desc">
                    <textarea name="items[${idx}][description]"
                              class="form-control item-desc" rows="2" style="min-width:180px; resize:vertical; font-size:12px;"
                              placeholder="Description" required>${data.description || ''}</textarea>
                </td>
                <td class="td-qty">
                    <input type="number" name="items[${idx}][qty]"
                           class="form-control item-qty" min="0.01" step="any"
                           value="${data.qty || 1}" required>
                </td>
                <td class="td-price">
                    <input type="number" name="items[${idx}][unit_price]"
                           class="form-control item-price" min="0" step="any"
                           value="${data.unit_price !== undefined ? data.unit_price : ''}" placeholder="0.00" required>
                </td>
                <td class="td-disc">
                    <input type="number" name="items[${idx}][discount]"
                           class="form-control item-disc" min="0" step="any"
                           value="${data.discount !== undefined ? data.discount : 0}">
                </td>
                <td class="td-total" style="text-align:right">
                    <span class="row-total-val" id="row-total-${idx}">₹0.00</span>
                </td>
                <td class="td-del">
                    <button type="button" class="btn-del-row" data-row="${idx}"
                            title="Remove row">
                        <i class="bi bi-x-circle-fill"></i>
                    </button>
                </td>
            </tr>
        `);

        $('#itemsBody').append(row);
        row.data('discount-mode', data.discount_mode || 'manual');
        row.data('product-discount-type', data.product_discount_type || 'fixed');
        row.data('product-discount-value', fnum(data.product_discount_value || 0));

        /* Init Select2 on the new row's select */
        setTimeout(() => {
    row.find('.product-select').select2({
        placeholder: '— Select product —',
        allowClear: true,
        width: '100%',
    });

     isAddingRow = false;
}, 0);

        /* If editing with pre-filled product, recalculate */
        if (data.product_id) recalcRow(row);

        return idx;
    }



    /* ── Recalculate one row total ───────────────────────────────────────── */
    function recalcRow(el) {

    const row = getRow(el); // current row

    const qty   = fnum(row.find('.item-qty').val());
    const price = fnum(row.find('.item-price').val());
    const disc  = getDiscountAmount(row);

    syncDiscountInput(row);

    const total = Math.max((qty * price) - disc, 0);

    row.find('.row-total-val').text(fmt(total));

    recalcTotals();
}

    function isTamilNaduState(stateStr) {
        if (!stateStr) return false;
        const clean = stateStr.toString().trim().toLowerCase().replace(/[\s\-_]/g, '');
        return clean === 'tamilnadu' || clean === 'tn';
    }

    /* ── Recalculate grand totals ────────────────────────────────────────── */
    function recalcTotals(el = null) {

        // 🔥 If element passed → find its table
        let container = el
            ? $(el).closest('.products-table-wrapper')
            : $('.products-table-wrapper');

        let subtotal = 0;

        container.find('.row-total-val').each(function () {
            const val = parseFloat($(this).text().replace(/[^0-9.]/g, '') || 0);
            if (!isNaN(val)) subtotal += val;
        });

        const customerState = ($('#customerStateInput').val() || '').trim();
        const isTamilNaduSale = isTamilNaduState(customerState);
        const cgstRate = isTamilNaduSale ? (GST_RATE / 2) : 0;
        const sgstRate = isTamilNaduSale ? (GST_RATE / 2) : 0;
        const igstRate = isTamilNaduSale ? 0 : GST_RATE;
        const cgstAmount = subtotal * (cgstRate / 100);
        const sgstAmount = subtotal * (sgstRate / 100);
        const igstAmount = subtotal * (igstRate / 100);
        const grand = subtotal + cgstAmount + sgstAmount + igstAmount;

        $('#displaySubtotal').text(fmt(subtotal));
        $('#displayTaxPctCgst').text(cgstRate.toFixed(2));
        $('#displayTaxPctSgst').text(sgstRate.toFixed(2));
        $('#displayTaxPctIgst').text(igstRate.toFixed(2));
        $('#displayTaxAmtCgst').text(fmt(cgstAmount));
        $('#displayTaxAmtSgst').text(fmt(sgstAmount));
        $('#displayTaxAmtIgst').text(fmt(igstAmount));
        $('#cgstLine').toggle(isTamilNaduSale);
        $('#sgstLine').toggle(isTamilNaduSale);
        $('#igstLine').toggle(!isTamilNaduSale);
        $('#displayTotal').text(fmt(grand));
    }

    /* ── Event: product select changes ──────────────────────────────────── */
    $(document).on('change', '.product-select', function () {

    const row = $(this).closest('tr');   // 🔥 get current row
    const idx = $(this).data('row');     // keep for recalc

    const pid  = $(this).val();
    const prod = productMap[pid];

    if (prod) {
        row.find('.item-name').val(prod.text);
        row.find('.item-desc').val(prod.description);
        row.find('.item-price').val(parseFloat(prod.price).toFixed(2));
        row.data('discount-mode', 'product');
        row.data('product-discount-type', prod.discount_type || 'fixed');
        row.data('product-discount-value', fnum(prod.discount_value || 0));
        syncDiscountInput(row);
    } else {
        row.find('.item-name').val('');
        row.find('.item-desc').val('');
        row.find('.item-price').val('');
        row.find('.item-disc').val('0.00');
        row.data('discount-mode', 'manual');
        row.data('product-discount-type', 'fixed');
        row.data('product-discount-value', 0);
    }

    row.find('.item-price').trigger('change');

    recalcRow(row);
});

    /* ── Event: qty / price / discount change ────────────────────────────── */
    $(document).on('input change', '.item-qty, .item-price, .item-disc', function () {

    const row = $(this).closest('tr');

    if ($(this).hasClass('item-disc')) {
        row.data('discount-mode', 'manual');
    }

    recalcRow(this);
});

    /* ── Event: tax changes & GST autofill ───────────────────────────────── */
    let lastFetchedGst = '';
    let gstRetryTimer = null;

    function fetchGstBillingAddress(gstVal, retryCount = 0) {
        const gst = (gstVal || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
        const $status = $('#gstStatusMsg');

        if (gstRetryTimer) {
            clearTimeout(gstRetryTimer);
            gstRetryTimer = null;
        }

        if (gst === '') {
            lastFetchedGst = '';
            $status.hide().text('');
            return;
        }

        if (!/^[0-9A-Z]{15}$/.test(gst)) {
            if (gst.length === 15) {
                $status.show().css('color', '#b91c1c').text('❌ Invalid GST format');
            } else {
                $status.hide().text('');
            }
            return;
        }

        if (retryCount === 0 && gst === lastFetchedGst) {
            return;
        }
        lastFetchedGst = gst;

        $status.show().css('color', '#d97706').text(retryCount > 0 ? '⏳ Retrying GST lookup...' : '⏳ Fetching billing address...');

        $.ajax({
            url: '{{ url('/validate-gst') }}/' + gst,
            method: 'GET',
            success: function (response, _textStatus, jqXHR) {
                if (response && response.success && response.data) {
                    const address = response.data.principalPlaceOfBusiness || response.data.adr || '';
                    const compName = response.data.tradeName || response.data.legalName || response.data.lgnm || '';
                    const stateName = response.data.state || '';

                    if (stateName) {
                        const matchedOpt = $('#customerStateInput option').filter(function () {
                            return $(this).val().toLowerCase() === stateName.toLowerCase();
                        }).first();
                        if (matchedOpt.length) {
                            $('#customerStateInput').val(matchedOpt.val());
                            recalcTotals();
                        }
                    }

                    if (address) {
                        $('#billToAddress').val(address);
                        if (($('#shipToAddress').val() || '').trim() === '' || ($('#sameAsBillingToggle').length && $('#sameAsBillingToggle').is(':checked'))) {
                            $('#shipToAddress').val(address);
                        }
                        $status.show().css('color', '#047857').text('✅ Billing address autofilled' + (compName ? ' (' + compName + ')' : ''));
                    } else {
                        $status.show().css('color', '#b91c1c').text('⚠ GST verified, but no address returned');
                    }
                } else if (jqXHR && jqXHR.status === 202) {
                    if (retryCount < 1) {
                        $status.show().css('color', '#d97706').text('⏳ GST portal is fetching details, retrying in 10s...');
                        gstRetryTimer = setTimeout(function () {
                            const currentGst = ($('#gstNumberInput').val() || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
                            if (currentGst === gst) {
                                fetchGstBillingAddress(gst, retryCount + 1);
                            }
                        }, 10000);
                    } else {
                        $status.show().css('color', '#d97706').text('⚠ GST autofill unavailable right now (portal busy). You can continue manually.');
                    }
                } else {
                    lastFetchedGst = '';
                    const msg = (response && response.message) ? response.message : 'Invalid GST Number';
                    $status.show().css('color', '#b91c1c').text('❌ ' + msg);
                }
            },
            error: function (xhr) {
                lastFetchedGst = '';
                const errMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to fetch GST details';
                $status.show().css('color', '#b91c1c').text('❌ ' + errMsg);
            }
        });
    }

    $('#customerStateInput').on('change', recalcTotals);
    $('#gstNumberInput').on('input change blur', function () {
        const gstin = ($(this).val() || '').replace(/[^0-9A-Za-z]/g, '').toUpperCase();
        if ($(this).val() !== gstin) {
            $(this).val(gstin);
        }

        const stateMap = {
            '01': 'Jammu and Kashmir', '02': 'Himachal Pradesh', '03': 'Punjab', '04': 'Chandigarh',
            '05': 'Uttarakhand', '06': 'Haryana', '07': 'Delhi', '08': 'Rajasthan',
            '09': 'Uttar Pradesh', '10': 'Bihar', '11': 'Sikkim', '12': 'Arunachal Pradesh',
            '13': 'Nagaland', '14': 'Manipur', '15': 'Mizoram', '16': 'Tripura',
            '17': 'Meghalaya', '18': 'Assam', '19': 'West Bengal', '20': 'Jharkhand',
            '21': 'Odisha', '22': 'Chhattisgarh', '23': 'Madhya Pradesh', '24': 'Gujarat',
            '26': 'Dadra and Nagar Haveli and Daman and Diu', '27': 'Maharashtra', '29': 'Karnataka',
            '30': 'Goa', '31': 'Lakshadweep', '32': 'Kerala', '33': 'Tamil Nadu',
            '34': 'Puducherry', '36': 'Telangana', '37': 'Andhra Pradesh', '38': 'Ladakh'
        };

        if (gstin.length >= 2 && stateMap[gstin.slice(0, 2)]) {
            $('#customerStateInput').val(stateMap[gstin.slice(0, 2)]);
            recalcTotals();
        }

        fetchGstBillingAddress(gstin);
    });

    if (($('#gstNumberInput').val() || '').trim() !== '' && ($('#billToAddress').val() || '').trim() === '') {
        fetchGstBillingAddress($('#gstNumberInput').val());
    }

    /* ── Event: add row ──────────────────────────────────────────────────── */
    $(document).off('click', '#addRowBtn').on('click', '#addRowBtn', function () {
    console.log('clicked');
    addRow();
});

    /* ── Event: remove row ───────────────────────────────────────────────── */
    $(document).on('click', '.btn-del-row', function () {
        const idx = $(this).data('row');
        $(`#item-row-${idx}`).remove();
        recalcTotals();
    });

    /* ── Init Select2 on lead dropdown ──────────────────────────────────── */
    $('#leadSelect').select2({ placeholder: '— Select Lead —', width: '100%' });

    /* ── Start with one empty row ────────────────────────────────────────── */
    const sameAsBillingToggle = document.getElementById('sameAsBillingToggle');
    const addressGrid = document.getElementById('addressGrid');
    const shipAddressSection = document.getElementById('shipAddressSection');
    const billToAddress = document.getElementById('billToAddress');
    const shipToAddress = document.getElementById('shipToAddress');

    function syncAddressVisibility() {
        const sameAddress = sameAsBillingToggle ? sameAsBillingToggle.checked : true;

        if (addressGrid) {
            addressGrid.classList.toggle('same-address-mode', sameAddress);
        }

        if (shipAddressSection) {
            shipAddressSection.classList.toggle('is-hidden', sameAddress);
        }

        if (sameAddress && billToAddress && shipToAddress) {
            shipToAddress.value = billToAddress.value;
        }
    }

    if (sameAsBillingToggle && billToAddress && shipToAddress) {
        sameAsBillingToggle.addEventListener('change', syncAddressVisibility);
        billToAddress.addEventListener('input', function () {
            if (sameAsBillingToggle.checked) {
                shipToAddress.value = billToAddress.value;
            }
        });

        syncAddressVisibility();
    }

    const INITIAL_ITEMS = JSON.parse(document.getElementById('initialItemsData')?.textContent || '[]');

    if (INITIAL_ITEMS && INITIAL_ITEMS.length > 0) {
        INITIAL_ITEMS.forEach(item => {
            isAddingRow = false;
            addRow(item);
        });
    } else if ($('#itemsBody tr').length === 0) {
        addRow();
    }
    recalcTotals();

    /* ── Form submit guard ───────────────────────────────────────────────── */
    $('#quotationForm').on('submit', function () {
        if (window.tinymce) {
            tinymce.triggerSave();
        }
        if ($('#itemsBody tr').length === 0) {
            alert('Please add at least one product.');
            return false;
        }
        if (sameAsBillingToggle && sameAsBillingToggle.checked && billToAddress && shipToAddress) {
            shipToAddress.value = billToAddress.value;
        }
        $('#submitBtn').prop('disabled', true).html(
            '<i class="bi bi-hourglass-split"></i> Saving…'
        );
    });

});
</script>
@endpush
