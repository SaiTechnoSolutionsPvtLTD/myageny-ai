@php
    $qs = $quoteSetting ?? \App\Models\QuotationSetting::forQuotation($quotation);
    $pmTop    = (int) ($qs['page_margin_top'] ?? 14);
    $pmRight  = (int) ($qs['page_margin_right'] ?? 16);
    $pmBottom = (int) ($qs['page_margin_bottom'] ?? 14);
    $pmLeft   = (int) ($qs['page_margin_left'] ?? 16);
    $hdrPy    = (int) ($qs['header_padding_y'] ?? 14);
    $hdrPx    = (int) ($qs['header_padding_x'] ?? 18);
    $metaPy   = (int) ($qs['meta_padding_y'] ?? 6);
    $metaPx   = (int) ($qs['meta_padding_x'] ?? 14);
    $metaMy   = (int) ($qs['meta_margin_y'] ?? 0);
    $metaRowPy = (int) ($qs['meta_row_padding_y'] ?? 3);
    $phPy     = (int) ($qs['party_head_padding_y'] ?? 0);
    $phPx     = (int) ($qs['party_head_padding_x'] ?? 0);
    $pbPy     = (int) ($qs['party_body_padding_y'] ?? 0);
    $pbPx     = (int) ($qs['party_body_padding_x'] ?? 0);
    $partyMy  = (int) ($qs['party_margin_y'] ?? 0);
    $cellPy   = (int) ($qs['table_cell_padding_y'] ?? 5);
    $cellPx   = (int) ($qs['table_cell_padding_x'] ?? 8);
    $botPy    = (int) ($qs['bottom_padding_y'] ?? 12);
    $botPx    = (int) ($qs['bottom_padding_x'] ?? 14);
    $notesMt  = (int) ($qs['notes_margin_top'] ?? 12);
    $notesPy  = (int) ($qs['notes_padding_y'] ?? 0);
    $notesPx  = (int) ($qs['notes_padding_x'] ?? 0);
    $ptMt     = (int) ($qs['payment_terms_margin_top'] ?? 12);
    $ptPy     = (int) ($qs['payment_terms_padding_y'] ?? 0);
    $ptPx     = (int) ($qs['payment_terms_padding_x'] ?? 0);
    $bankMt   = (int) ($qs['bank_details_margin_top'] ?? 12);
    $bankPy   = (int) ($qs['bank_details_padding_y'] ?? 0);
    $bankPx   = (int) ($qs['bank_details_padding_x'] ?? 0);
    $fontFam  = $qs['font_family'] ?? 'DejaVu Sans';
    $cssFont  = in_array($fontFam, ['Georgia', 'Times New Roman'], true)
        ? "'DejaVu Serif', '{$fontFam}', serif"
        : "'{$fontFam}', 'DejaVu Sans', Helvetica, Arial, sans-serif";
    $hdrBg    = $qs['section_header_bg'] ?? '#f2f3f4';
    $bColor   = $qs['border_color'] ?? '#9ca3af';
    $bSize    = (int) ($qs['border_size'] ?? 1);
    $sigH     = (int) ($qs['signature_height'] ?? 55);
    $sigW     = (int) ($qs['signature_width'] ?? 150);
    $pickAlign = static function (string $key, array $allowed, string $default) use ($qs): string {
        $val = $qs[$key] ?? $default;
        return in_array($val, $allowed, true) ? $val : $default;
    };
    $sigAlign      = $pickAlign('signature_align', ['left', 'center', 'right'], 'center');
    $sigAlignV     = $pickAlign('signature_align_v', ['top', 'middle', 'bottom'], 'bottom');
    $hdrAlignH     = $pickAlign('header_align_h', ['left', 'center', 'right'], 'left');
    $hdrAlignV     = $pickAlign('header_align_v', ['top', 'middle', 'bottom'], 'middle');
    $metaAlignH    = $pickAlign('meta_align_h', ['left', 'center', 'right'], 'left');
    $metaAlignV    = $pickAlign('meta_align_v', ['top', 'middle', 'bottom'], 'top');
    $partyAlignH   = $pickAlign('party_align_h', ['left', 'center', 'right'], 'left');
    $partyAlignV   = $pickAlign('party_align_v', ['top', 'middle', 'bottom'], 'top');
    $tableAlignH   = $pickAlign('table_align_h', ['left', 'center', 'right'], 'left');
    $tableAlignV   = $pickAlign('table_align_v', ['top', 'middle', 'bottom'], 'top');
    $notesAlignH   = $pickAlign('notes_align_h', ['left', 'center', 'right'], 'left');
    $notesAlignV   = $pickAlign('notes_align_v', ['top', 'middle', 'bottom'], 'top');
    $ptAlignH      = $pickAlign('payment_terms_align_h', ['left', 'center', 'right'], 'left');
    $ptAlignV      = $pickAlign('payment_terms_align_v', ['top', 'middle', 'bottom'], 'top');
    $bankAlignH    = $pickAlign('bank_details_align_h', ['left', 'center', 'right'], 'left');
    $bankAlignV    = $pickAlign('bank_details_align_v', ['top', 'middle', 'bottom'], 'top');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Estimate #{{ $quotation->quotation_no }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: {{ $pmTop }}mm {{ $pmRight }}mm {{ $pmBottom }}mm {{ $pmLeft }}mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: {!! $cssFont !!};
            background: #ffffff;
            color: #000000;
            font-size: 10.5px;
            line-height: 1.35;
        }

        .invoice-sheet {
            width: 100%;
            border: {{ $bSize }}px solid {{ $bColor }};
            background: #ffffff;
            border-collapse: collapse;
        }

        /* Top Header Table */
        .header-tbl {
            width: 100%;
            border-collapse: collapse;
            border-bottom: {{ $bSize }}px solid {{ $bColor }};
        }
        .header-tbl td {
            vertical-align: {{ $hdrAlignV }};
            padding: {{ $hdrPy }}px {{ $hdrPx }}px;
        }
        .header-tbl td:first-child {
            text-align: {{ $hdrAlignH }};
        }
        .inv-logo {
            height: 68px;
            max-width: 135px;
        }
        .inv-comp-title {
            font-size: 14px;
            font-weight: bold;
            color: #000000;
            line-height: 1.25;
            margin-bottom: 3px;
        }
        .inv-comp-address {
            font-size: 10px;
            color: #000000;
            line-height: 1.35;
        }
        .inv-estimate-title {
            font-size: 24px;
            font-weight: normal;
            color: #000000;
            letter-spacing: 0;
            text-align: right;
            vertical-align: bottom;
            white-space: nowrap;
        }

        /* 2-Column Metadata Table (Exact 50% / 50% split) */
        .meta-tbl-wrap {
            width: 100%;
            border-collapse: collapse;
            border-bottom: {{ $bSize }}px solid {{ $bColor }};
            margin-top: {{ $metaMy }}px;
            margin-bottom: {{ $metaMy }}px;
        }
        .meta-col-cell {
            width: 50%;
            vertical-align: {{ $metaAlignV }};
            text-align: {{ $metaAlignH }};
            padding: {{ $metaPy }}px {{ $metaPx }}px;
        }
        .meta-col-cell.border-left {
            border-left: {{ $bSize }}px solid {{ $bColor }};
        }
        .meta-inner-tbl {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-inner-tbl td {
            padding: {{ $metaRowPy }}px 0;
            font-size: 10.5px;
            vertical-align: {{ $metaAlignV }};
            text-align: {{ $metaAlignH }};
        }
        .meta-label {
            width: 110px;
            color: #000000;
        }
        .meta-colon {
            width: 14px;
            color: #000000;
            text-align: left;
        }
        .meta-val {
            font-weight: bold;
            color: #000000;
        }

        /* Parties Table (Exact 50% / 50% split) */
        .parties-tbl-wrap {
            width: 100%;
            border-collapse: collapse;
            border-bottom: {{ $bSize }}px solid {{ $bColor }};
            margin-top: {{ $partyMy }}px;
            margin-bottom: {{ $partyMy }}px;
        }
        .party-head {
            background: {{ $hdrBg }};
            color: #000000;
            font-size: 10px;
            font-weight: bold;
            padding: {{ $phPy }}px {{ $phPx }}px;
            margin: 0;
            text-align: {{ $partyAlignH }};
            border-bottom: {{ $bSize }}px solid {{ $bColor }};
        }
        .col-border-left {
            border-left: {{ $bSize }}px solid {{ $bColor }};
        }
        .party-body {
            padding: {{ $pbPy }}px {{ $pbPx }}px;
            margin: 0;
            font-size: 10px;
            line-height: 1.38;
            color: #000000;
            text-align: {{ $partyAlignH }};
            vertical-align: {{ $partyAlignV }};
        }
        .party-name {
            font-weight: bold;
            color: #000000;
            margin: 0;
            padding: 0;
        }

        /* Line Items Table without table-layout:fixed so width attributes set the exact columns */
        .inv-items-tbl {
            width: 100%;
            border-collapse: collapse;
            border-bottom: {{ $bSize }}px solid {{ $bColor }};
        }
        .th-item {
            background: {{ $hdrBg }};
            color: #000000;
            font-weight: bold;
            font-size: 10px;
            border-bottom: {{ $bSize }}px solid {{ $bColor }};
            border-right: {{ $bSize }}px solid {{ $bColor }};
            padding: {{ $cellPy }}px {{ $cellPx }}px;
            text-align: {{ $tableAlignH }};
            vertical-align: {{ $tableAlignV }};
        }
        .th-item:last-child {
            border-right: none;
        }
        .td-item {
            padding: {{ $cellPy }}px {{ $cellPx }}px;
            text-align: {{ $tableAlignH }};
            vertical-align: {{ $tableAlignV }};
            border-right: {{ $bSize }}px solid {{ $bColor }};
            border-bottom: {{ $bSize }}px solid {{ $bColor }};
            color: #000000;
            font-size: 10px;
        }
        .td-item:last-child {
            border-right: none;
        }
        .inv-items-tbl tbody tr:last-child td {
            border-bottom: none;
        }

        /* Bottom Section Table */
        .inv-bottom-tbl {
            width: 100%;
            border-collapse: collapse;
        }
        .bottom-left-cell {
            border-right: {{ $bSize }}px solid {{ $bColor }};
            padding: {{ $botPy }}px {{ $botPx }}px;
            vertical-align: top;
        }
        .bottom-right-cell {
            padding: 0;
            vertical-align: top;
        }

        .sec-head {
            font-size: 10.5px;
            font-weight: normal;
            color: #000000;
        }
        .sec-body {
            font-size: 10px;
            color: #000000;
            line-height: 1.45;
            margin-top: 2px;
        }

        /* Totals Table */
        .totals-tbl {
            width: 100%;
            border-collapse: collapse;
            border-bottom: {{ $bSize }}px solid {{ $bColor }};
        }
        .totals-tbl td {
            padding: 4px 10px;
            vertical-align: middle;
            font-size: 10px;
        }
        .totals-tbl .t-label {
            text-align: right;
            color: #000000;
            width: 58%;
        }
        .totals-tbl .t-val {
            text-align: right;
            font-weight: 600;
            color: #000000;
            width: 42%;
        }
        .totals-tbl .total-row td {
            font-size: 11px;
            font-weight: bold;
            color: #000000;
            border-top: {{ $bSize }}px solid {{ $bColor }};
            padding-top: 5px;
            padding-bottom: 5px;
        }

        .sig-container {
            padding: 10px 10px 8px 10px;
            text-align: {{ $sigAlign }};
            vertical-align: {{ $sigAlignV }};
        }
        .sig-for {
            font-size: 9.5px;
            font-weight: bold;
            color: #000000;
            text-transform: uppercase;
        }
        .sig-image {
            max-height: {{ $sigH }}px;
            max-width: {{ $sigW }}px;
            margin: 4px 0;
            display: inline-block;
        }
        .sig-auth {
            font-size: 10px;
            font-weight: bold;
            color: #000000;
        }

        .terms-page-content p { margin: 0 0 8px 0; }
        .terms-page-content ol, .terms-page-content ul { margin: 0 0 10px 0; padding-left: 20px; }
        .terms-page-content li { margin-bottom: 6px; line-height: 1.55; }
        .terms-page-content h1, .terms-page-content h2, .terms-page-content h3, .terms-page-content h4 { margin: 10px 0 4px 0; color: #000000; }
        .terms-page-content table { width: 100%; border-collapse: collapse; margin: 8px 0; }
        .terms-page-content th, .terms-page-content td { border: {{ $bSize }}px solid {{ $bColor }}; padding: 4px 6px; }
    </style>
</head>
<body>
    <script type="text/php">
    if (isset($pdf)) {
        $font = $fontMetrics->get_font("DejaVu Sans", "normal");
        $size = 8.5;
        $color = array(0.39, 0.45, 0.55);
        $pdf->page_text($pdf->get_width() - 85, $pdf->get_height() - 25, "Page {PAGE_NUM} of {PAGE_COUNT}", $font, $size, $color);
    }
    </script>

@php
    // Quotation Settings (Company, Branding, Bank & Terms) strictly for this company
    $companyName = !empty($quoteSetting['company_name']) ? $quoteSetting['company_name'] : ($quotation->company?->company_name ?? 'Company');
    $companyAddress = !empty($quoteSetting['company_address']) ? $quoteSetting['company_address'] : ($quotation->company?->address ?? '');
    $companyPhone = !empty($quoteSetting['company_phone']) ? $quoteSetting['company_phone'] : ($quotation->company?->mobile_number ?? '');
    $companyEmail = !empty($quoteSetting['company_email']) ? $quoteSetting['company_email'] : ($quotation->company?->email ?? '');
    $companyGstin = !empty($quoteSetting['company_gstin']) ? $quoteSetting['company_gstin'] : '';

    // Logo Resolution strictly from Quotation Setting
    $logoBase64 = null;
    $logoFile = null;
    if (!empty($quoteSetting['logo']) && file_exists(public_path($quoteSetting['logo']))) {
        $logoFile = public_path($quoteSetting['logo']);
    }
    if ($logoFile) {
        $ext = pathinfo($logoFile, PATHINFO_EXTENSION);
        $logoBase64 = 'data:image/' . ($ext ?: 'png') . ';base64,' . base64_encode(file_get_contents($logoFile));
    }

    // Signature Resolution strictly from Quotation Setting
    $signatureBase64 = null;
    $sigFile = null;
    if (!empty($quoteSetting['signature']) && file_exists(public_path($quoteSetting['signature']))) {
        $sigFile = public_path($quoteSetting['signature']);
    }
    if ($sigFile) {
        $ext = pathinfo($sigFile, PATHINFO_EXTENSION);
        $signatureBase64 = 'data:image/' . ($ext ?: 'jpeg') . ';base64,' . base64_encode(file_get_contents($sigFile));
    }

    // Place of Supply with State Code
    $stateCodes = [
        'Jammu and Kashmir' => '01', 'Himachal Pradesh' => '02', 'Punjab' => '03', 'Chandigarh' => '04',
        'Uttarakhand' => '05', 'Haryana' => '06', 'Delhi' => '07', 'Rajasthan' => '08',
        'Uttar Pradesh' => '09', 'Bihar' => '10', 'Sikkim' => '11', 'Arunachal Pradesh' => '12',
        'Nagaland' => '13', 'Manipur' => '14', 'Mizoram' => '15', 'Tripura' => '16',
        'Meghalaya' => '17', 'Assam' => '18', 'West Bengal' => '19', 'Jharkhand' => '20',
        'Odisha' => '21', 'Chhattisgarh' => '22', 'Madhya Pradesh' => '23', 'Gujarat' => '24',
        'Dadra and Nagar Haveli and Daman and Diu' => '26', 'Maharashtra' => '27', 'Andhra Pradesh' => '37',
        'Karnataka' => '29', 'Goa' => '30', 'Lakshadweep' => '31', 'Kerala' => '32',
        'Tamil Nadu' => '33', 'Puducherry' => '34', 'Andaman and Nicobar Islands' => '35',
        'Telangana' => '36', 'Ladakh' => '38',
    ];

    $posRaw = $quotation->customer_state ?: ($quotation->seller_state ?: 'Tamil Nadu');
    $stateCode = null;
    if ($quotation->gst_number && strlen(trim($quotation->gst_number)) >= 2 && is_numeric(substr(trim($quotation->gst_number), 0, 2))) {
        $stateCode = substr(trim($quotation->gst_number), 0, 2);
    }
    if (!$stateCode) {
        foreach ($stateCodes as $stName => $code) {
            if (stripos($posRaw, $stName) !== false) {
                $stateCode = $code;
                $posRaw = $stName;
                break;
            }
        }
    }
    $formattedPos = $stateCode ? ($posRaw . ' (' . $stateCode . ')') : $posRaw;

    // Sales Person
    $salesPerson = $quotation->lead?->assignedTo?->name
        ?: ($quotation->createdBy?->name ?: ($quotation->lead?->createdBy?->name ?: '—'));

    // Customer Name
    $customerName = $quotation->lead?->company_name
        ?: ($quotation->lead?->contact_name ?: 'Customer');

    // Bank Details from Quotation Setting
    $bankName = !empty($quoteSetting['bank_name']) ? $quoteSetting['bank_name'] : '';
    $accountName = !empty($quoteSetting['account_name']) ? $quoteSetting['account_name'] : '';
    $accountNumber = !empty($quoteSetting['bank_account']) ? $quoteSetting['bank_account'] : '';
    $ifscCode = !empty($quoteSetting['bank_ifsc']) ? $quoteSetting['bank_ifsc'] : '';
    $branch = !empty($quoteSetting['bank_branch']) ? $quoteSetting['bank_branch'] : '';
    $upiId = !empty($quoteSetting['bank_upi']) ? $quoteSetting['bank_upi'] : '';

    // Amount in Words
    $amountInWords = \App\Models\Invoice::convertToIndianCurrencyWords((float) $quotation->total_amount);

    // Rounding & Totals Calculation
    $subtotal = (float) $quotation->subtotal;
    $cgstAmount = (float) $quotation->cgst_amount;
    $sgstAmount = (float) $quotation->sgst_amount;
    $igstAmount = (float) $quotation->igst_amount;
    $totalAmount = (float) $quotation->total_amount;

    $calcTotal = $subtotal + $cgstAmount + $sgstAmount + $igstAmount;
    $rounding = round($totalAmount - $calcTotal, 2);

    $cgstRate = (float) ($quotation->cgst_rate ?: 9);
    $sgstRate = (float) ($quotation->sgst_rate ?: 9);
    $igstRate = (float) ($quotation->igst_rate ?: 18);
    $isTNState = !empty($quotation->customer_state) ? (str_contains(strtolower($quotation->customer_state), 'tamil nadu') || str_contains($quotation->customer_state, '33')) : true;

    // Terms Content for Page 2: per-quotation if set, otherwise fallback to Quotation Setting
    $rawTerms = $quotation->terms_conditions !== null
        ? $quotation->terms_conditions
        : ($quoteSetting['terms'] ?? '');
    $termsBody = !empty(trim((string) $rawTerms)) ? $rawTerms : '';
    $isHtmlTerms = strip_tags($termsBody) !== $termsBody;
@endphp

@if(! $quotation->is_approved)
    <div style="position: fixed; top: 42%; left: 0; right: 0; text-align: center; font-size: 72px; font-weight: bold; color: rgba(220, 38, 38, 0.12); z-index: -1000; letter-spacing: 8px;">
        MYAGENCI
    </div>
@endif

<div class="invoice-sheet">

    {{-- 1. Top Header --}}
    <table class="header-tbl">
        <tr>
            <td style="width: 64%; padding: 12px 10px 10px 16px; vertical-align: middle;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        @if($logoBase64)
                            <td style="width: 110px; vertical-align: middle; padding-right: 14px;">
                                <img src="{{ $logoBase64 }}" alt="Logo" class="inv-logo">
                            </td>
                        @endif
                        <td style="vertical-align: middle;">
                            <div class="inv-comp-title">{{ $companyName }}</div>
                            <div class="inv-comp-address">
                                <div>{!! nl2br(e($companyAddress)) !!}</div>
                                <div>India</div>
                                @if(!empty($companyGstin))
                                    <div style="margin-top:2px;">
                                        <strong>GSTIN</strong> {{ $companyGstin }}
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 36%; text-align: right; padding: 12px 20px 10px 6px; vertical-align: bottom;">
                <div class="inv-estimate-title">Estimate</div>
            </td>
        </tr>
    </table>

    {{-- 2. Metadata Grid (Exact 50% / 50% split) --}}
    <table class="meta-tbl-wrap">
        <tr>
            <td class="meta-col-cell" style="width: 50%;">
                <table class="meta-inner-tbl">
                    <tr>
                        <td class="meta-label">Estimate Number</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-val">{{ $quotation->quotation_no }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Estimate Date</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-val">{{ \Carbon\Carbon::parse($quotation->quotation_date)->format('d/m/Y') }}</td>
                    </tr>
                </table>
            </td>
            <td class="meta-col-cell border-left" style="width: 50%;">
                <table class="meta-inner-tbl">
                    <tr>
                        <td class="meta-label">Place Of Supply</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-val">{{ $formattedPos }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Sales Person</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-val">{{ $salesPerson }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- 3. Bill To / Ship To Grid (Exact 50% / 50% split matching top meta) --}}
    <table class="parties-tbl-wrap">
        <tr>
            <th class="party-head" style="width: 50%;">Bill To</th>
            <th class="party-head col-border-left" style="width: 50%;">Ship To</th>
        </tr>
        <tr>
            <td class="party-body" style="width: 50%;">
                <div class="party-name">{{ $customerName }}</div>
                @if($quotation->lead?->company_name && $quotation->lead?->contact_name && $quotation->lead?->company_name !== $quotation->lead?->contact_name)
                    <div style="font-weight:bold; color:#334155; margin-bottom:2px;">{{ $quotation->lead->company_name }}</div>
                @endif
                @if($quotation->bill_to_address)
                    <div>{!! nl2br(e($quotation->bill_to_address)) !!}</div>
                @elseif($quotation->lead?->address)
                    <div>{!! nl2br(e($quotation->lead->address)) !!}</div>
                @endif
                <div>India</div>
                @if($quotation->gst_number)
                    <div style="margin-top:3px;"><strong>GSTIN</strong> {{ $quotation->gst_number }}</div>
                @endif
            </td>
            <td class="party-body col-border-left" style="width: 50%;">
                <div class="party-name">{{ $customerName }}</div>
                @if($quotation->ship_to_address)
                    <div>{!! nl2br(e($quotation->ship_to_address)) !!}</div>
                @elseif($quotation->bill_to_address)
                    <div>{!! nl2br(e($quotation->bill_to_address)) !!}</div>
                @elseif($quotation->lead?->address)
                    <div>{!! nl2br(e($quotation->lead->address)) !!}</div>
                @endif
                <div>India</div>
                @if($quotation->gst_number)
                    <div style="margin-top:3px;"><strong>GSTIN</strong> {{ $quotation->gst_number }}</div>
                @endif
            </td>
        </tr>
    </table>

    {{-- 4. Line Items Grid (Col 1 + Col 2 = 50%, Col 3 + Col 4 + Col 5 + Col 6 = 50% matching exactly) --}}
    <table class="inv-items-tbl">
        <thead>
            <tr>
                <th class="th-item" width="5%" style="text-align:center;">#</th>
                <th class="th-item" width="45%" style="text-align:left;">Item &amp; Description</th>
                <th class="th-item" width="10%" style="text-align:center;">HSN/SAC</th>
                <th class="th-item" width="8%" style="text-align:center;">Qty</th>
                <th class="th-item" width="16%" style="text-align:right;">Rate</th>
                <th class="th-item" width="16%" style="text-align:right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $index => $item)
            <tr>
                <td class="td-item" width="5%" style="text-align:center; font-weight:bold;">{{ $index + 1 }}</td>
                <td class="td-item" width="45%">
                    <div style="font-weight:bold; color:#000;">{{ $item->item_name ?: ($item->product?->product_name ?? '—') }}</div>
                    @if(!empty($item->description))
                        <div style="font-size:9.5px; color:#334155; margin-top:2px; line-height:1.35;">
                            {!! nl2br(e($item->description)) !!}
                        </div>
                    @endif
                </td>
                <td class="td-item" width="10%" style="text-align:center;">{{ $item->hsn_sac_code ?? ($item->product?->hsn_code ?: '9983') }}</td>
                <td class="td-item" width="8%" style="text-align:center;">{{ number_format((float) ($item->quantity ?: $item->qty), 2) }}</td>
                <td class="td-item" width="16%" style="text-align:right;">{{ number_format((float) $item->unit_price, 2) }}</td>
                <td class="td-item" width="16%" style="text-align:right;">{{ number_format((float) $item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- 5. Bottom Section: Notes & Bank (60%) + Totals & Signature (40%) --}}
    <table class="inv-bottom-tbl">
        <tr>
            <td class="bottom-left-cell" width="60%">
                <div>
                    <div class="sec-head">Total In Words</div>
                    <div style="font-size:10.5px; font-weight:bold; font-style:italic; color:#000; margin-top:2px;">
                        {{ $amountInWords }}
                    </div>
                </div>

                <div style="margin-top:{{ $notesMt }}px; padding:{{ $notesPy }}px {{ $notesPx }}px; text-align:{{ $notesAlignH }}; vertical-align:{{ $notesAlignV }};">
                    <div class="sec-head">Notes</div>
                    <div class="sec-body">
                        @php
                            $notesBody = trim((string) ($quotation->notes ?: 'Thanks for your business.'));
                            $isHtmlNotes = strip_tags($notesBody) !== $notesBody;
                        @endphp
                        {!! $isHtmlNotes ? $notesBody : nl2br(e($notesBody)) !!}
                    </div>
                </div>

                @php
                    $paymentTermsRaw = trim((string) ($quotation->payment_terms ?? ''));
                    $paymentTermsPlain = trim(strip_tags(str_replace('&nbsp;', ' ', $paymentTermsRaw)));
                    $isHtmlPaymentTerms = strip_tags($paymentTermsRaw) !== $paymentTermsRaw;
                @endphp
                @if($paymentTermsPlain !== '')
                <div style="margin-top:{{ $ptMt }}px; padding:{{ $ptPy }}px {{ $ptPx }}px; text-align:{{ $ptAlignH }}; vertical-align:{{ $ptAlignV }};">
                    <div class="sec-head">Payment Terms</div>
                    <div class="sec-body">
                        {!! $isHtmlPaymentTerms ? $paymentTermsRaw : nl2br(e($paymentTermsRaw)) !!}
                    </div>
                </div>
                @endif

                <div style="margin-top:{{ $bankMt }}px; padding:{{ $bankPy }}px {{ $bankPx }}px; text-align:{{ $bankAlignH }}; vertical-align:{{ $bankAlignV }};">
                    <div style="font-size:10px; line-height:1.55; color:#000;">
                        @if($bankName)
                            <div>Bank Name - {{ $bankName }}</div>
                        @endif
                        @if($accountName)
                            <div>Account Name - {{ $accountName }}</div>
                        @endif
                        @if($accountNumber)
                            <div>Account Number - {{ $accountNumber }}</div>
                        @endif
                        @if($ifscCode)
                            <div>IFSC Code - {{ $ifscCode }}</div>
                        @endif
                        @if($branch)
                            <div>Branch - {{ $branch }}</div>
                        @endif
                        @if($upiId)
                            <div>UPI ID - {{ $upiId }}</div>
                        @endif
                        @if(!empty($quoteSetting['swift_code']))
                            <div>Swift Code - {{ $quoteSetting['swift_code'] }}</div>
                        @endif
                    </div>
                </div>
            </td>

            <td class="bottom-right-cell" width="40%">
                <table class="totals-tbl">
                    <tr>
                        <td class="t-label">Sub Total</td>
                        <td class="t-val">{{ number_format($subtotal, 2) }}</td>
                    </tr>
                    @if($cgstAmount > 0 || $sgstAmount > 0 || ($isTNState && $igstAmount == 0))
                        <tr>
                            <td class="t-label">CGST{{ number_format($cgstRate, 0) }} ({{ number_format($cgstRate, 0) }}%)</td>
                            <td class="t-val">{{ number_format($cgstAmount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="t-label">SGST{{ number_format($sgstRate, 0) }} ({{ number_format($sgstRate, 0) }}%)</td>
                            <td class="t-val">{{ number_format($sgstAmount, 2) }}</td>
                        </tr>
                    @endif
                    @if($igstAmount > 0 || (!$isTNState && $cgstAmount == 0))
                        <tr>
                            <td class="t-label">IGST{{ number_format($igstRate, 0) }} ({{ number_format($igstRate, 0) }}%)</td>
                            <td class="t-val">{{ number_format($igstAmount, 2) }}</td>
                        </tr>
                    @endif
                    @if(abs($rounding) >= 0.01)
                        <tr>
                            <td class="t-label">Round Off</td>
                            <td class="t-val">{{ $rounding > 0 ? '(+) ' : '(-) ' }}{{ number_format(abs($rounding), 2) }}</td>
                        </tr>
                    @endif
                    <tr class="total-row">
                        <td class="t-label">Total</td>
                        <td class="t-val">&#8377;{{ number_format($totalAmount, 2) }}</td>
                    </tr>
                </table>

                <div class="sig-container">
                    <div class="sig-for" style="font-weight:normal;">For {{ $companyName }}</div>
                    @if($signatureBase64)
                        <img src="{{ $signatureBase64 }}" alt="Signature" class="sig-image">
                    @else
                        <div style="height:48px;"></div>
                    @endif
                    <div class="sig-auth">Authorized Signature</div>
                </div>
            </td>
        </tr>
    </table>

</div>

@if(!empty(trim($termsBody)))
{{-- DEDICATED PAGE 2: TERMS & CONDITIONS ONLY --}}
<div style="page-break-before: always;"></div>

<div class="invoice-sheet" style="margin-top: 0; padding: 24px 28px;">

    <div style="font-size: 16px; font-weight: bold; color: #000000; text-transform: uppercase; letter-spacing: 0.5px; padding-bottom: 10px; border-bottom: {{ $bSize }}px solid {{ $bColor }}; margin-bottom: 18px;">
        Terms &amp; Conditions
    </div>

    <div class="terms-page-content" style="font-size: 11px; line-height: 1.7; color: #000000;">
        @if($isHtmlTerms)
            {!! $termsBody !!}
        @else
            {!! nl2br(e($termsBody)) !!}
        @endif
    </div>

</div>
@endif

</body>
</html>
