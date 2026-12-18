<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>CRM Lead Outstanding Report Preview</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        @page {
            margin: 12mm;
            size: landscape;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            background: #ffffff;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .report-sheet {
            width: 100%;
            max-width: 100%;
            min-height: 100vh;
            margin: 0;
            background: #ffffff;
            border-radius: 0;
            box-shadow: none;
            border: none;
            padding: 18px 22px;
        }
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding-bottom: 14px;
            border-bottom: 2px solid #f1f5f9;
        }
        .company-block {
            border-left: 4px solid #fe5f04;
            padding-left: 12px;
        }
        .company-name {
            font-size: 19px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.3px;
        }
        .company-info {
            font-size: 11px;
            color: #475569;
            line-height: 1.5;
            margin-top: 3px;
        }
        .meta-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px 12px;
            text-align: right;
            font-size: 10.5px;
            color: #475569;
            line-height: 1.6;
        }
        .meta-box strong {
            color: #0f172a;
        }
        .report-title-banner {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            padding: 10px 16px;
            margin: 14px 0 16px 0;
            border-radius: 8px;
            border-left: 5px solid #fe5f04;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .period-pill {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 500;
            text-transform: none;
            letter-spacing: 0;
            color: #f8fafc;
        }
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 16px;
        }
        .summary-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 3px solid var(--card-accent, #2563eb);
            border-radius: 8px;
            padding: 10px 14px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }
        .summary-card .label {
            font-size: 10px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 700;
            letter-spacing: 0.4px;
        }
        .summary-card .value {
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 4px;
            font-variant-numeric: tabular-nums;
        }
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
            white-space: nowrap;
        }
        .data-table th, .data-table td {
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #eef2f6;
            padding: 7px 9px;
            text-align: left;
            font-variant-numeric: tabular-nums;
        }
        .data-table th:last-child, .data-table td:last-child {
            border-right: none;
        }
        .data-table th {
            background-color: #1e293b;
            color: #ffffff;
            font-weight: 700;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 2px solid #0f172a;
        }
        .data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .data-table tbody tr:hover {
            background-color: #fff7ed;
        }
        .data-table tfoot td {
            background-color: #f1f5f9;
            font-weight: 800;
            font-size: 11px;
            border-top: 2px solid #334155;
            border-bottom: none;
            color: #0f172a;
            padding: 9px;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .lead-id-chip {
            display: inline-block;
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 10px;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            font-size: 9.5px;
            font-weight: 700;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .badge-warning { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
        .badge-danger { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .footer-note {
            margin-top: 16px;
            padding-top: 10px;
            border-top: 1px dashed #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #64748b;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .report-sheet {
                box-shadow: none;
                border: none;
                border-radius: 0;
                padding: 0;
                max-width: 100%;
            }
            .table-responsive {
                overflow: visible;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
    @php
        $companyName = $company?->company_name ?: config('app.name', 'My Agency');
        $companyAddress = $company?->address ?: '';
        $companyEmail = $company?->email ?: '';
        $companyPhone = $company?->mobile_number ?: '';
        $statusLabel = match ($paymentStatus ?? 'outstanding') {
            'unpaid' => 'Unpaid Only',
            'partial' => 'Partially Paid',
            'paid' => 'Fully Cleared',
            'outstanding' => 'Outstanding Only (> 0)',
            default => 'All Records',
        };
    @endphp

    <div class="report-sheet">
        <!-- Header Section -->
        <div class="header-row">
            <div class="company-block">
                <div class="company-name">{{ strtoupper($companyName) }}</div>
                <div class="company-info">
                    @if($companyAddress){{ $companyAddress }}<br>@endif
                    @if($companyEmail || $companyPhone)
                        @if($companyEmail)<strong>Email:</strong> {{ $companyEmail }}@endif
                        @if($companyEmail && $companyPhone) &nbsp;|&nbsp; @endif
                        @if($companyPhone)<strong>Phone:</strong> {{ $companyPhone }}@endif
                    @endif
                </div>
            </div>
            <div class="meta-box">
                <div>Generated On: <strong>{{ now()->format('d M Y, h:i A') }}</strong></div>
                <div>Status Filter: <strong>{{ $statusLabel }}</strong></div>
            </div>
        </div>

        <!-- Title Banner -->
        <div class="report-title-banner" data-total-records="{{ count($rows) }}">
            <span>CRM Lead Outstanding Report</span>
            <span class="period-pill">
                @if(!empty($fromDate) && !empty($toDate))
                    Period: <strong>{{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }}</strong> — <strong>{{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}</strong>
                @else
                    Period: <strong>All Records</strong>
                @endif
            </span>
        </div>

        <!-- Summary Cards -->
        <div class="summary-cards">
            <div class="summary-card" style="--card-accent:#2563eb;">
                <div class="label">Total Leads</div>
                <div class="value">{{ number_format(count($rows)) }}</div>
            </div>
            <div class="summary-card" style="--card-accent:#0284c7;">
                <div class="label">Total Deal Value</div>
                <div class="value" style="color:#0369a1;">₹ {{ number_format((float) $totalDealValue, 2) }}</div>
            </div>
            <div class="summary-card" style="--card-accent:#16a34a;">
                <div class="label">Amount Received</div>
                <div class="value" style="color:#15803d;">₹ {{ number_format((float) $totalPaidValue, 2) }}</div>
            </div>
            <div class="summary-card" style="--card-accent:#dc2626;">
                <div class="label">Total Outstanding</div>
                <div class="value" style="color:#dc2626;">₹ {{ number_format((float) $totalOutstandingValue, 2) }}</div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width:36px;">#</th>
                        <th>Lead ID</th>
                        <th>Company / Customer</th>
                        <th>Phone</th>
                        <th>Branch</th>
                        <th>Assigned To</th>
                        <th>Products</th>
                        <th class="text-right">Deal Value</th>
                        <th class="text-right">Received</th>
                        <th class="text-right">Outstanding</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Lead Date</th>
                        <th class="text-center">Last Payment</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php
                            $dealValue = (float) ($row->total_deal_value ?? 0);
                            $paidValue = (float) ($row->total_paid_value ?? 0);
                            $outstanding = (float) ($row->outstanding_balance ?? max(0, $dealValue - $paidValue));

                            $badgeClass = 'badge-danger';
                            $statusText = 'Unpaid';
                            if ($dealValue > 0 && $paidValue >= $dealValue) {
                                $badgeClass = 'badge-success';
                                $statusText = 'Cleared';
                            } elseif ($paidValue > 0) {
                                $badgeClass = 'badge-warning';
                                $statusText = 'Partial';
                            }
                        @endphp
                        <tr>
                            <td class="text-center" style="color:#64748b; font-weight:600;">{{ $loop->iteration }}</td>
                            <td><span class="lead-id-chip">LD-{{ str_pad((string) $row->lead_id, 4, '0', STR_PAD_LEFT) }}</span></td>
                            <td>
                                <strong style="color:#0f172a;">{{ $row->company_name ?: '—' }}</strong>
                                @if($row->contact_name)
                                    <br><span style="color:#64748b; font-size:9.5px;">{{ $row->contact_name }}</span>
                                @endif
                            </td>
                            <td>{{ $row->mobile_number ?: '—' }}</td>
                            <td>{{ $row->branch_name ?: '—' }}</td>
                            <td>{{ $row->assigned_to_name ?: '—' }}</td>
                            <td style="white-space:normal; min-width:140px; max-width:230px; line-height:1.35;">{{ $row->product_names ?: '—' }}</td>
                            <td class="text-right" style="font-weight:600;">₹ {{ number_format($dealValue, 2) }}</td>
                            <td class="text-right" style="color:#15803d; font-weight:600;">₹ {{ number_format($paidValue, 2) }}</td>
                            <td class="text-right" style="color:#dc2626; font-weight:700;">₹ {{ number_format($outstanding, 2) }}</td>
                            <td class="text-center"><span class="badge {{ $badgeClass }}">{{ $statusText }}</span></td>
                            <td class="text-center" style="color:#475569;">{{ $row->lead_date ? \Carbon\Carbon::parse($row->lead_date)->format('d/m/Y') : ($row->lead_created_at ? \Carbon\Carbon::parse($row->lead_created_at)->format('d/m/Y') : '—') }}</td>
                            <td class="text-center" style="color:#475569;">{{ $row->last_payment_date ? \Carbon\Carbon::parse($row->last_payment_date)->format('d/m/Y') : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="text-center" style="padding: 28px; color: #64748b;">
                                No outstanding records found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($rows) > 0)
                <tfoot>
                    <tr>
                        <td colspan="7" class="text-right">GRAND TOTAL ({{ count($rows) }} Leads)</td>
                        <td class="text-right">₹ {{ number_format((float) $totalDealValue, 2) }}</td>
                        <td class="text-right" style="color:#15803d;">₹ {{ number_format((float) $totalPaidValue, 2) }}</td>
                        <td class="text-right" style="color:#dc2626;">₹ {{ number_format((float) $totalOutstandingValue, 2) }}</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <div class="footer-note">
            <span>{{ $companyName }} · CRM Outstanding Report</span>
            <span>System-generated preview</span>
        </div>
    </div>
</body>
</html>
