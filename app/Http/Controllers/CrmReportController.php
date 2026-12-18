<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Lead;
use App\Models\LeadProduct;
use App\Models\LeadProductPayment;
use App\Models\LeadSource;
use App\Models\LeadStatus;
use App\Models\Product;
use App\Models\ProductionCountReport;
use App\Models\ProductionInitiation;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DataVisibilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CrmReportController extends Controller
{
    public function __construct(private readonly DataVisibilityService $visibility) {}

    public function index(): View
    {
        $reports = [
            [
                'title' => 'Leads Summary',
                'description' => 'Track monthly lead volume, ownership, and follow-up activity from one report workspace.',
                'theme' => 'lead',
                'status' => 'Ready for setup',
                'route' => route('reports.crm.leads-summary'),
            ],
            [
                'title' => 'Product Wise Report',
                'description' => 'Review product-wise enquiries, deal movement, and current opportunity distribution.',
                'theme' => 'product',
                'status' => 'Ready for setup',
                'route' => route('reports.crm.product-wise'),
            ],
            [
                'title' => 'Revenue Comparision Report',
                'description' => 'Compare current and previous period revenue movement with value, count, and growth insights.',
                'theme' => 'pipeline',
                'status' => 'Ready for setup',
                'route' => route('reports.crm.revenue-comparison'),
            ],
            [
                'title' => 'Payment Collection Report',
                'description' => 'Review date-wise collections, customer receipts, payment modes, outstanding balances, and collector performance.',
                'theme' => 'payment',
                'status' => 'Ready for setup',
                'route' => route('reports.crm.payment-collection'),
            ],
            [
                'title' => 'Branch Wise Comparison Report',
                'description' => 'Compare lead volume, revenue collection, sources, and status stages across multiple branches.',
                'theme' => 'branch',
                'status' => 'Ready for setup',
                'route' => route('reports.crm.branch-comparison'),
            ],
            [
                'title' => 'Sales Comparison Report',
                'description' => 'Compare actual sales collections against allocated targets branch-wise or user-wise for any selected period.',
                'theme' => 'sales-comparison',
                'status' => 'Ready for setup',
                'route' => route('reports.crm.sales-comparison'),
            ],
            [
                'title' => 'Outstanding Report',
                'description' => 'Track lead-wise pending dues, collections, product values, and outstanding balances across branches and employees.',
                'theme' => 'outstanding',
                'status' => 'Ready for setup',
                'route' => route('reports.crm.outstanding'),
            ],
        ];

        return view('pages.reports.crm.index', compact('reports'));
    }

    public function leadsSummary(Request $request): View
    {
        $query = $this->buildLeadsSummaryQuery($request);

        // 1. Calculate Summary aggregates directly in SQL using toBase() for zero Eloquent overhead
        $summaryQuery = (clone $query)->toBase();
        $summaryQuery->orders = null;
        $summaryQuery->columns = null;
        $summaryStats = $summaryQuery->first([
            DB::raw('COUNT(*) as total_rows'),
            DB::raw('COUNT(DISTINCT leads.id) as total_leads'),
            DB::raw('SUM(COALESCE(lead_products.total_price, 0)) as total_cost'),
            DB::raw('SUM(COALESCE(payment_totals.total_received, lead_products.amount_paid, 0)) as total_paid'),
            DB::raw('SUM(GREATEST(0, COALESCE(lead_products.total_price, 0) - COALESCE(payment_totals.total_received, lead_products.amount_paid, 0))) as total_pending'),
        ]);

        $totalCost = (float) ($summaryStats->total_cost ?? 0);
        $totalPaid = (float) ($summaryStats->total_paid ?? 0);
        $totalPending = (float) ($summaryStats->total_pending ?? 0);

        $summary = [
            'rows'          => (int) ($summaryStats->total_rows ?? 0),
            'total_leads'   => (int) ($summaryStats->total_leads ?? 0),
            'total_cost'    => $totalCost,
            'received_cost' => $totalPaid,
            'pending_cost'  => $totalPending,
        ];

        // 2. Fetch lightweight stdClass rows for analytics using toBase() to bypass Eloquent Model memory overhead
        $analyticsQuery = (clone $query)->toBase();
        $analyticsQuery->orders = null;
        $analyticsRows = $analyticsQuery->get([
            'leads.lead_date',
            'leads.created_at as lead_created_at',
            'lead_products.total_price',
            DB::raw('COALESCE(payment_totals.total_received, lead_products.amount_paid, 0) as amount_paid'),
            DB::raw('COALESCE(lead_source_table.name, leads.lead_source) as lead_source'),
            DB::raw('COALESCE(lead_status_table.name, leads.lead_status) as base_lead_status'),
            'product_lead_statuses.name as product_lead_status',
            'assigned_users.name as allocated_to_name',
            'lead_products.product_name',
        ]);

        $analytics = $this->buildLeadsSummaryAnalytics($analyticsRows);

        // 3. Paginate for table display (20 records per page for fast page loading)
        $perPage = (int) $request->input('per_page', 20);
        $reportRows = (clone $query)->paginate($perPage)->withQueryString();

        $sourceOptions = LeadSource::query()
            ->orderBy('name')
            ->pluck('name', 'id');

        $statusOptions = LeadStatus::query()
            ->orderBy('name')
            ->pluck('name', 'id');

        $users = $this->visibility->visibleAssignableUsers();

        $productOptions = Product::query()
            ->orderBy('package_name');
        $this->visibility->applyProductVisibility($productOptions);
        $products = $productOptions->get(['id', 'package_name', 'product_name']);

        $branches = \App\Models\Branch::query()->orderBy('name')->get(['id', 'name']);

        $filterPanelOpen =
            $request->filled('lead_source')
            || $request->filled('lead_status')
            || $request->filled('assigned_to')
            || $request->filled('product_id')
            || $request->filled('branch_id')
            || $request->filled('date_from')
            || $request->filled('date_to');

        return view('pages.reports.crm.leads-summary', compact(
            'reportRows',
            'summary',
            'analytics',
            'sourceOptions',
            'statusOptions',
            'users',
            'products',
            'branches',
            'filterPanelOpen'
        ));
    }

    public function exportLeadsSummary(Request $request): Response
    {
        $allRows = $this->buildLeadsSummaryQuery($request)->get();

        $rows = $allRows->map(function ($row) {
            $entryDate = !empty($row->lead_date) ? $row->lead_date : optional($row->lead_created_at)?->toDateString();
            $entryCarbon = $entryDate ? \Illuminate\Support\Carbon::parse($entryDate)->startOfDay() : null;
            $convertedCarbon = $row->converted_at ? \Illuminate\Support\Carbon::parse($row->converted_at) : null;
            $leadStatus = trim((string) ($row->product_lead_status ?: $row->base_lead_status));
            if ($leadStatus === '' || $leadStatus === '-') {
                $leadStatus = 'New';
            }
            $receivedAmount = (float) ($row->amount_paid ?? 0);
            $pendingCost = max(0, (float) ($row->total_price ?? 0) - $receivedAmount);

            if ($entryCarbon) {
                $days = $entryCarbon->isFuture() ? 0 : (int) $entryCarbon->diffInDays(now()->startOfDay());
                $leadAge = $days === 1 ? '1 Day' : "{$days} Days";
            } else {
                $leadAge = '-';
            }

            return [
                'Lead ID' => 'LD-' . str_pad((string) $row->lead_id, 4, '0', STR_PAD_LEFT),
                'Branch' => $row->branch_name ?: '-',
                'Name' => $row->contact_name ?: '-',
                'Email' => $row->email ?: '-',
                'Mobile Number' => $row->mobile_number ?: '-',
                'Lead Source' => $row->lead_source ?: '-',
                'Lead Status' => $leadStatus,
                'Product Name' => $row->product_name ?: '-',
                'Entry Date' => $entryCarbon?->format('d-m-Y') ?: '-',
                'Converted Date' => $convertedCarbon?->format('d-m-Y') ?: '-',
                'Total Cost' => number_format((float) ($row->total_price ?? 0), 2, '.', ''),
                'Received Cost' => number_format($receivedAmount, 2, '.', ''),
                'Pending Cost' => number_format($pendingCost, 2, '.', ''),
                'Allocated To' => $row->allocated_to_name ?: '-',
                'Lead Age' => $leadAge,
            ];
        });

        $html = view('pages.reports.crm.leads-summary-export', [
            'rows' => $rows,
            'selectedFromDate' => $request->input('date_from', $defaultFromDate),
            'selectedToDate' => $request->input('date_to', $defaultToDate),
        ])->render();

        $fileName = 'crm_leads_summary_' . now()->format('Y_m_d_His') . '.xls';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }


    public function productWise(Request $request): View
    {
        $query = $this->buildProductWiseQuery($request);
        
        // Clone query BEFORE running paginate to avoid builder mutation limits/offsets
        $analyticsQuery = clone $query;
        $analyticsRows = $analyticsQuery->get();
        
        $reportRows = $query->paginate(20)->withQueryString();

        $summary = [
            'rows' => $analyticsRows->count(),
            'quantity_sold' => (int) $analyticsRows->sum('quantity_sold'),
            'sales_amount' => (float) $analyticsRows->sum('sales_amount'),
            'net_revenue' => (float) $analyticsRows->sum('net_revenue'),
        ];

        $analytics = $this->buildProductWiseAnalytics($analyticsRows);

        $productOptions = Product::query()->orderBy('package_name');
        $this->visibility->applyProductVisibility($productOptions);
        $products = $productOptions->get(['id', 'package_name', 'product_name', 'sku']);

        $branches = \App\Models\Branch::query()->orderBy('name')->get(['id', 'name']);

        $filterPanelOpen =
            $request->filled('product_id')
            || $request->filled('branch_id')
            || $request->filled('date_from')
            || $request->filled('date_to');

        return view('pages.reports.crm.product-wise', compact(
            'reportRows',
            'summary',
            'analytics',
            'products',
            'branches',
            'filterPanelOpen'
        ));
    }

    public function exportProductWise(Request $request): Response
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate = now()->endOfMonth()->toDateString();

        $request->merge([
            'date_from' => $request->input('date_from', $defaultFromDate),
            'date_to'   => $request->input('date_to', $defaultToDate),
        ]);

        $rows = $this->buildProductWiseQuery($request)->get()->map(function ($row) {
            return [
                'Product Code' => $row->product_code ?: '-',
                'Product Name' => $row->product_name ?: '-',
                'Category' => $row->category_name ?: '-',
                'Quantity Sold' => (int) ($row->quantity_sold ?? 0),
                'Sales Amount' => number_format((float) ($row->sales_amount ?? 0), 2, '.', ''),
                'Discount Amount' => number_format((float) ($row->discount_amount ?? 0), 2, '.', ''),
                'Tax Amount' => number_format((float) ($row->tax_amount ?? 0), 2, '.', ''),
                'Net Revenue' => number_format((float) ($row->net_revenue ?? 0), 2, '.', ''),
            ];
        });

        $html = view('pages.reports.crm.product-wise-export', [
            'rows' => $rows,
            'selectedFromDate' => $request->input('date_from', $defaultFromDate),
            'selectedToDate' => $request->input('date_to', $defaultToDate),
        ])->render();

        $fileName = 'crm_product_wise_' . now()->format('Y_m_d_His') . '.xls';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }


    public function revenueComparison(Request $request): View
    {
        $filterOptions = $this->revenueComparisonFilterOptions();
        $selectedFilters = $this->normalizeRevenueComparisonFilters($request);
        $comparison = $this->buildRevenueComparisonData($selectedFilters);

        return view('pages.reports.crm.revenue-comparison', compact(
            'filterOptions',
            'selectedFilters',
            'comparison'
        ));
    }

    public function exportRevenueComparison(Request $request): Response
    {
        $selectedFilters = $this->normalizeRevenueComparisonFilters($request);
        $comparison = $this->buildRevenueComparisonData($selectedFilters);

        $rows = collect([
            [
                'Period' => $comparison['table']['period_label'],
                'Current Period Value' => number_format($comparison['table']['current_period_value'], 2, '.', ''),
                'Current Period Count' => $comparison['table']['current_period_count'],
                'Previous Period Value' => number_format($comparison['table']['previous_period_value'], 2, '.', ''),
                'Previous Period Count' => $comparison['table']['previous_period_count'],
                'Difference Amount' => number_format($comparison['table']['difference_amount'], 2, '.', ''),
                'Difference %' => number_format($comparison['table']['difference_percent'], 2, '.', '') . '%',
                'Growth %' => number_format($comparison['table']['growth_percent'], 2, '.', '') . '%',
            ],
        ]);

        $html = view('pages.reports.crm.revenue-comparison-export', [
            'rows' => $rows,
            'selectedFilters' => $selectedFilters,
        ])->render();

        $fileName = 'crm_revenue_comparison_' . now()->format('Y_m_d_His') . '.xls';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }


    public function paymentCollection(Request $request): View
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate = now()->endOfMonth()->toDateString();

        $this->resolveQuickDate($request, $defaultFromDate, $defaultToDate);

        $query = $this->buildPaymentCollectionQuery($request);
        
        // Clone query BEFORE running paginate to avoid builder mutation limits/offsets
        $analyticsQuery = clone $query;
        $analyticsRows = $analyticsQuery->get();
        
        $totalCount = $analyticsRows->count();
        $perPage = (int) $request->input('per_page', 20);
        if ($perPage < 1 || $perPage > 200) {
            $perPage = 20;
        }
        $reportRows = (clone $query)->paginate($perPage)->withQueryString();

        $newRenewalsRows = $analyticsRows->whereIn('collection_type', ['new_sales', 'renewals']);
        $balanceRows = $analyticsRows->where('collection_type', 'balance_payment');

        $totalCollectedPayment = (float) $analyticsRows->sum('received_amount');
        $dealValue = (float) $newRenewalsRows->sum('total_amount');
        $newRenewalsReceived = (float) $newRenewalsRows->sum('received_amount');
        $balanceReceived = (float) $balanceRows->sum('received_amount');
        $newRenewalsPending = (float) $newRenewalsRows->sum('outstanding_amount');
        $overallPending = (float) $analyticsRows->sum('outstanding_amount');
        $tdsDeductionAmount = (float) $analyticsRows->sum('tds_amount');

        $collectionType = $request->input('collection_type');
        if ($collectionType === 'balance_payment') {
            $outstandingAmount = (float) $balanceRows->sum('outstanding_amount');
        } elseif (in_array($collectionType, ['new_sales', 'new_sale', 'renewals', 'renewal'])) {
            $outstandingAmount = (float) $analyticsRows->sum('outstanding_amount');
        } else {
            $outstandingAmount = $newRenewalsPending;
        }

        $summary = [
            'rows'                     => $totalCount,
            'total_collected_payment'  => $totalCollectedPayment,
            'deal_value'               => $dealValue,
            'new_renewals_received'    => $newRenewalsReceived,
            'balance_received'         => $balanceReceived,
            'new_renewals_pending'     => $newRenewalsPending,
            'total_amount'             => $dealValue,
            'received_amount'          => $totalCollectedPayment,
            'outstanding_amount'       => $outstandingAmount,
            'tds_deduction_amount'     => $tdsDeductionAmount,
        ];

        $analytics = $this->buildPaymentCollectionAnalytics($analyticsRows);
        $paymentModes = LeadProduct::PAYMENT_MODES;
        $customers = $this->paymentCollectionCustomerOptions();
        $branches = \App\Models\Branch::query()->orderBy('name')->get(['id', 'name']);
        $companyQuery = Lead::query()
            ->whereNotNull('company_name')
            ->where('company_name', '!=', '')
            ->where('company_name', '!=', '-')
            ->where('company_name', 'NOT LIKE', '-%')
            ->where('company_name', 'NOT LIKE', '\_%');
        $companyId = $this->visibility->companyIdFor();
        $visibleUserIds = $this->visibility->visibleUserIds();
        if ($companyId) {
            $companyQuery->where('company_id', $companyId);
        }
        if ($visibleUserIds !== null) {
            $companyQuery->whereIn('assigned_to', $visibleUserIds);
        }
        $companyOptions = $companyQuery->distinct()
            ->orderBy('company_name')
            ->pluck('company_name')
            ->filter(function ($name) {
                if (!is_string($name)) {
                    return false;
                }
                $name = trim($name);
                if (mb_strlen($name) < 2) {
                    return false;
                }

                // Must start with standard alphanumeric character (letter or number)
                if (!preg_match('/^[a-zA-Z0-9]/', $name)) {
                    return false;
                }

                // Must not start or end with underscore or hyphen
                if (str_starts_with($name, '_') || str_ends_with($name, '_') || str_ends_with($name, '-')) {
                    return false;
                }

                // Blacklist common dummy/placeholder values
                $lower = strtolower($name);
                if (in_array($lower, ['n/a', 'na', 'null', 'none', 'test', 'testing', 'unknown', 'dummy', 'undefined', 'nil', '-', '--', '---'])) {
                    return false;
                }

                // Must not contain decorative unicode symbols, emojis, or enclosed/circled alphanumerics
                if (preg_match('/[\x{25A0}-\x{25FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{2460}-\x{24FF}\x{1F100}-\x{1F1FF}\x{1F300}-\x{1F9FF}]/u', $name)) {
                    return false;
                }

                // Must contain at least one letter
                if (!preg_match('/[a-zA-Z]/', $name)) {
                    return false;
                }

                return true;
            })
            ->values();
        $salesExecutives = $this->paymentCollectionSalesExecutives();
        $cstExecutives = $this->paymentCollectionCstExecutives();

        $filterPanelOpen =
            $request->filled('customer_id')
            || $request->filled('company_name')
            || $request->filled('sales_executive_id')
            || $request->filled('cst_executive_id')
            || $request->filled('user_id')
            || $request->filled('payment_mode')
            || $request->filled('branch_id')
            || $request->filled('collection_type')
            || ($request->filled('quick_date') && $request->quick_date !== 'month')
            || ($request->filled('date_from') && $request->date_from !== $defaultFromDate)
            || ($request->filled('date_to') && $request->date_to !== $defaultToDate);

        return view('pages.reports.crm.payment-collection', compact(
            'reportRows',
            'summary',
            'analytics',
            'paymentModes',
            'customers',
            'branches',
            'companyOptions',
            'salesExecutives',
            'cstExecutives',
            'filterPanelOpen',
            'defaultFromDate',
            'defaultToDate'
        ));
    }

    public function updatePaymentCollection(Request $request, $payment): JsonResponse
    {
        $user = auth()->user();
        $canEdit = $user && (
            $user->isSuperAdmin() ||
            $user->hasRole('super_admin') ||
            $user->isCompanyAdmin() ||
            $user->isCompanyAdminRole() ||
            $user->hasRole('company_admin')
        );

        if (! $canEdit) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only Super Admin and Company Admin can edit payment details.',
            ], 403);
        }

        if (! ($payment instanceof LeadProductPayment)) {
            $payment = LeadProductPayment::findOrFail($payment);
        }

        if ($user && ! $user->isSuperAdmin() && ! $user->hasRole('super_admin')) {
            $paymentLead = $payment->lead;
            if ($user->company_id && $paymentLead && (int) $paymentLead->company_id !== (int) $user->company_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. You can only edit payments for your company.',
                ], 403);
            }
        }

        $validated = $request->validate([
            'payment_type'     => ['required', 'string', 'in:new_sale,balance_payment,renewals,ad_budget_partner'],
            'payment_date'     => ['required', 'date'],
            'amount'           => ['required', 'numeric', 'min:0.01'],
            'payment_mode'     => ['nullable', 'string', 'in:cash,bank_transfer,cheque,upi,card'],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes'            => ['nullable', 'string', 'max:1000'],
            'is_tds_deducted'  => ['nullable'],
            'tds_percentage'   => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tds_amount'       => ['nullable', 'numeric', 'min:0'],
        ]);

        $oldValues = [
            'payment_type'     => $payment->payment_type,
            'payment_date'     => $payment->payment_date?->format('Y-m-d'),
            'amount'           => (float) $payment->amount,
            'payment_mode'     => $payment->payment_mode,
            'reference_number' => $payment->reference_number,
            'notes'            => $payment->notes,
            'is_tds_deducted'  => (bool) $payment->is_tds_deducted,
            'tds_percentage'   => (float) ($payment->tds_percentage ?? 0),
            'tds_amount'       => (float) ($payment->tds_amount ?? 0),
        ];

        DB::transaction(function () use ($payment, $validated, $user, $oldValues) {
            $newAmount = (float) $validated['amount'];
            $isTds = !empty($validated['is_tds_deducted']) && (string)$validated['is_tds_deducted'] !== '0';
            $tdsPercent = $isTds && isset($validated['tds_percentage']) ? (float) $validated['tds_percentage'] : null;
            $tdsAmount = $isTds && isset($validated['tds_amount']) ? (float) $validated['tds_amount'] : null;

            $payment->payment_type     = $validated['payment_type'];
            $payment->payment_date     = $validated['payment_date'];
            $payment->amount           = $newAmount;
            if (isset($validated['payment_mode'])) {
                $payment->payment_mode = $validated['payment_mode'];
            }
            $payment->reference_number = $validated['reference_number'] ?? null;
            $payment->notes            = $validated['notes'] ?? null;
            $payment->is_tds_deducted  = $isTds;
            $payment->tds_percentage   = $tdsPercent;
            $payment->tds_amount       = $tdsAmount;
            $payment->after_tds_amount = $isTds ? $newAmount : null;

            $payment->save();

            // Keep parent lead product amount_paid and payment_status in sync
            if ($payment->lead_product_id) {
                $leadProduct = $payment->leadProduct()->first();
                $leadProduct?->syncPaymentStatus();
            }

            $payment->load('leadProduct');
            ActivityLogger::logPayment('update', $payment, $payment->lead_id, $user, [
                'product_name' => $payment->leadProduct?->product_name,
                'old_values'   => $oldValues,
                'new_values'   => [
                    'payment_type'     => $payment->payment_type,
                    'payment_date'     => $validated['payment_date'],
                    'amount'           => $newAmount,
                    'payment_mode'     => $payment->payment_mode,
                    'reference_number' => $payment->reference_number,
                    'is_tds_deducted'  => $isTds,
                    'tds_percentage'   => $tdsPercent,
                    'tds_amount'       => $tdsAmount,
                ],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Payment details updated successfully.',
            'payment' => [
                'id'                 => $payment->id,
                'payment_type'       => $payment->payment_type,
                'payment_date'       => $payment->payment_date?->format('Y-m-d'),
                'amount'             => (float) $payment->amount,
                'payment_mode'       => $payment->payment_mode,
                'reference_number'   => $payment->reference_number,
                'notes'              => $payment->notes,
                'is_tds_deducted'    => (bool) $payment->is_tds_deducted,
                'tds_percentage'     => (float) ($payment->tds_percentage ?? 0),
                'tds_amount'         => (float) ($payment->tds_amount ?? 0),
            ],
        ]);
    }

    public function destroyPaymentCollection(Request $request, $payment): JsonResponse
    {
        $user = auth()->user();
        $canDelete = $user && (
            $user->isSuperAdmin() ||
            $user->hasRole('super_admin') ||
            $user->isCompanyAdmin() ||
            $user->isCompanyAdminRole() ||
            $user->hasRole('company_admin')
        );

        if (! $canDelete) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only Company Admin can delete payment records.',
            ], 403);
        }

        if (! ($payment instanceof LeadProductPayment)) {
            $payment = LeadProductPayment::findOrFail($payment);
        }

        if ($user && ! $user->isSuperAdmin() && ! $user->hasRole('super_admin')) {
            $paymentLead = $payment->lead;
            if ($user->company_id && $paymentLead && (int) $paymentLead->company_id !== (int) $user->company_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. You can only delete payments for your company.',
                ], 403);
            }
        }

        $payment->load('leadProduct');
        ActivityLogger::logPayment('delete', $payment, $payment->lead_id, $user, [
            'product_name' => $payment->leadProduct?->product_name,
        ]);

        // Soft delete payment record (sets deleted_at)
        $payment->delete();

        // Sync parent lead product payment status & amount_paid
        $payment->leadProduct?->syncPaymentStatus();

        return response()->json([
            'success' => true,
            'message' => 'Payment record deleted successfully.',
        ]);
    }

    public function exportPaymentCollection(Request $request): Response
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate = now()->endOfMonth()->toDateString();

        $this->resolveQuickDate($request, $defaultFromDate, $defaultToDate);

        $rows = $this->buildPaymentCollectionQuery($request)->get()->map(function ($row) {
            $receivedAmount = (float) ($row->received_amount ?? 0);
            $outstandingAmount = (float) ($row->outstanding_amount ?? 0);
            $totalAmount = (float) ($row->total_amount ?? 0);
            $tdsAmount = (float) ($row->tds_amount ?? 0);
            $tdsPercent = (float) ($row->tds_percentage ?? 0);
            $rowType = strtolower(str_replace([' ', '-'], '_', (string)($row->payment_type ?: $row->collection_type)));
            $typeLabel = match($rowType) {
                'newsales', 'newsale' => 'New Sales',
                'balancepayment', 'balance_payment' => 'Balance Payment',
                'renewals', 'renewal' => 'Renewals',
                default => $row->payment_type ?: ($row->collection_type ?: '-'),
            };
            $totalAmountFormatted = ($rowType === 'balance_payment') ? '' : number_format($totalAmount, 2, '.', '');
            $tdsFormatted = '';
            if ($tdsAmount > 0) {
                $cleanPercent = rtrim(rtrim(number_format($tdsPercent, 2), '0'), '.');
                $tdsFormatted = number_format($tdsAmount, 2, '.', '') . ($cleanPercent !== '' && $cleanPercent !== '0' ? " ({$cleanPercent}%)" : '');
            }

            return [
                'Payment ID' => 'PMT-' . str_pad((string) $row->payment_id, 4, '0', STR_PAD_LEFT),
                'Payment Date' => $row->payment_date ? Carbon::parse($row->payment_date)->format('d-m-Y') : '-',
                'Receipt No' => 'RCT-' . str_pad((string) $row->payment_id, 4, '0', STR_PAD_LEFT),
                'Customer ID' => 'LD-' . str_pad((string) $row->customer_id, 4, '0', STR_PAD_LEFT),
                'Branch' => $row->branch_name ?: '-',
                'Company Name' => $row->company_name ?: '-',
                'Customer Name' => $row->customer_name ?: '-',
                'Payment Type' => $typeLabel,
                'Total Amount' => $totalAmountFormatted,
                'Received Amount' => number_format($receivedAmount, 2, '.', ''),
                'TDS Amount (%)' => $tdsFormatted ?: '0.00',
                'Outstanding Amount' => number_format($outstandingAmount, 2, '.', ''),
                'Payment Mode' => LeadProduct::PAYMENT_MODES[$row->payment_mode] ?? ucwords(str_replace('_', ' ', (string) $row->payment_mode)),
                'Transaction Reference' => $row->transaction_reference ?: '-',
                'Received By' => $row->received_by ? ($row->received_by . ($row->received_by_department ? " ({$row->received_by_department})" : '')) : '-',
            ];
        });

        $html = view('pages.reports.crm.payment-collection-export', [
            'rows' => $rows,
            'selectedFromDate' => $request->input('date_from', $defaultFromDate),
            'selectedToDate' => $request->input('date_to', $defaultToDate),
        ])->render();

        $fileName = 'crm_payment_collection_' . now()->format('Y_m_d_His') . '.xls';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    public function previewPaymentCollection(Request $request): Response
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate = now()->endOfMonth()->toDateString();

        $this->resolveQuickDate($request, $defaultFromDate, $defaultToDate);

        $rows = $this->buildPaymentCollectionQuery($request)->get();

        $totalReceived = (float) $rows->sum('received_amount');
        $totalTds = (float) $rows->sum('tds_amount');
        $totalOutstanding = (float) $rows->unique('lead_product_id')->sum('outstanding_amount');

        $html = view('pages.reports.crm.payment-collection-preview', [
            'rows'             => $rows,
            'totalReceived'    => $totalReceived,
            'totalTds'         => $totalTds,
            'totalOutstanding' => $totalOutstanding,
            'fromDate'         => $request->input('date_from'),
            'toDate'           => $request->input('date_to'),
            'company'          => auth()->user()?->company,
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    private function applyDefaultDateRange(Request $request, string $defaultFromDate, string $defaultToDate): ?RedirectResponse
    {
        if (! $request->filled('date_from') && ! $request->filled('date_to')) {
            return redirect()->to(
                $request->fullUrlWithQuery([
                    'date_from' => $defaultFromDate,
                    'date_to'   => $defaultToDate,
                ])
            );
        }

        return null;
    }

    private function buildLeadsSummaryQuery(Request $request)
    {
        $convertedSubquery = ProductionInitiation::query()
            ->selectRaw('lead_product_id, MIN(created_at) as converted_at')
            ->groupBy('lead_product_id');

        $paymentsSubquery = DB::table('lead_product_payments')
            ->whereNull('deleted_at')
            ->selectRaw('lead_product_id, SUM(amount) as total_received')
            ->groupBy('lead_product_id');

        $query = Lead::query()
            ->leftJoin('lead_products', function ($join) {
                $join->on('lead_products.lead_id', '=', 'leads.id')
                    ->whereNull('lead_products.deleted_at');
            })
            ->leftJoin('lead_sources as lead_source_table', 'lead_source_table.id', '=', 'leads.lead_source_id')
            ->leftJoin('lead_statuses as lead_status_table', 'lead_status_table.id', '=', 'leads.lead_status_id')
            ->leftJoin('lead_statuses as product_lead_statuses', 'product_lead_statuses.id', '=', 'lead_products.lead_status_id')
            ->leftJoin('users as assigned_users', 'assigned_users.id', '=', 'leads.assigned_to')
            ->leftJoin('branches', 'branches.id', '=', 'leads.branch_id')
            ->leftJoinSub($convertedSubquery, 'converted_products', function ($join) {
                $join->on('converted_products.lead_product_id', '=', 'lead_products.id');
            })
            ->leftJoinSub($paymentsSubquery, 'payment_totals', function ($join) {
                $join->on('payment_totals.lead_product_id', '=', 'lead_products.id');
            })
            ->select([
                'leads.id as lead_id',
                'leads.contact_name',
                'leads.email',
                'leads.mobile_number',
                // Prefer FK-resolved name, fall back to legacy string column
                DB::raw('COALESCE(lead_source_table.name, leads.lead_source) as lead_source'),
                DB::raw('COALESCE(lead_status_table.name, leads.lead_status) as base_lead_status'),
                'branches.name as branch_name',
                'leads.lead_date',
                'leads.created_at as lead_created_at',
                'lead_products.id as lead_product_id',
                'lead_products.product_id',
                'lead_products.product_name',
                'lead_products.total_price',
                DB::raw('COALESCE(payment_totals.total_received, lead_products.amount_paid, 0) as amount_paid'),
                'lead_products.created_at as lead_product_created_at',
                'product_lead_statuses.name as product_lead_status',
                'assigned_users.name as allocated_to_name',
                DB::raw('COALESCE(converted_products.converted_at, CASE WHEN lead_products.product_status = "converted" THEN lead_products.updated_at END) as converted_at'),
            ])
            ->orderByDesc('leads.lead_date')
            ->orderByDesc('leads.id')
            ->orderByDesc('lead_products.id');

        $companyId = $this->visibility->companyIdFor();
        $visibleUserIds = $this->visibility->visibleUserIds();

        if ($companyId) {
            $query->where('leads.company_id', $companyId);
        }

        if ($visibleUserIds !== null) {
            $query->whereIn('leads.assigned_to', $visibleUserIds);
        }

        if ($request->filled('lead_source')) {
            // Filter accepts either an ID (new) or a name string (legacy)
            $val = $request->lead_source;
            if (is_numeric($val)) {
                $query->where('leads.lead_source_id', (int) $val);
            } else {
                $query->whereRaw('COALESCE(lead_source_table.name, leads.lead_source) = ?', [$val]);
            }
        }

        if ($request->filled('lead_status')) {
            $val = $request->lead_status;
            if (is_numeric($val)) {
                $query->where(function ($statusQuery) use ($val) {
                    $statusQuery
                        ->where('leads.lead_status_id', (int) $val)
                        ->orWhere('lead_products.lead_status_id', (int) $val);
                });
            } else {
                $query->where(function ($statusQuery) use ($val) {
                    $statusQuery
                        ->where('product_lead_statuses.name', $val)
                        ->orWhere('lead_status_table.name', $val)
                        ->orWhere('leads.lead_status', $val);
                });
            }
        }

        if ($request->filled('assigned_to')) {
            $query->where('leads.assigned_to', $request->assigned_to);
        }

        if ($request->filled('product_id')) {
            $query->where('lead_products.product_id', $request->product_id);
        }

        if ($request->filled('branch_id')) {
            $query->where('leads.branch_id', $request->branch_id);
        }

        if ($request->filled('date_from')) {
            $query->whereRaw('DATE(COALESCE(leads.lead_date, leads.created_at)) >= ?', [$request->date_from]);
        }

        if ($request->filled('date_to')) {
            $query->whereRaw('DATE(COALESCE(leads.lead_date, leads.created_at)) <= ?', [$request->date_to]);
        }

        return $query;
    }

    private function buildProductWiseQuery(Request $request)
    {
        $query = LeadProduct::query()
            ->join('leads', 'leads.id', '=', 'lead_products.lead_id')
            ->join('products', 'products.id', '=', 'lead_products.product_id')
            ->leftJoin('product_categories', 'product_categories.id', '=', 'products.product_category_id')
            ->select([
                'products.id as product_id',
                'products.sku as product_code',
                DB::raw('COALESCE(products.package_name, products.product_name, lead_products.product_name) as product_name'),
                'product_categories.name as category_name',
                DB::raw('SUM(COALESCE(lead_products.quantity, 0)) as quantity_sold'),
                DB::raw('ROUND(SUM(COALESCE(lead_products.unit_price, 0) * COALESCE(lead_products.quantity, 0)), 2) as sales_amount'),
                DB::raw('ROUND(SUM((COALESCE(lead_products.unit_price, 0) * COALESCE(lead_products.quantity, 0)) * (COALESCE(lead_products.discount_percent, 0) / 100)), 2) as discount_amount'),
                DB::raw('ROUND(SUM(CASE
                    WHEN products.tax_type = "percentage"
                        THEN ((COALESCE(lead_products.unit_price, 0) * COALESCE(lead_products.quantity, 0)) - ((COALESCE(lead_products.unit_price, 0) * COALESCE(lead_products.quantity, 0)) * (COALESCE(lead_products.discount_percent, 0) / 100))) * (COALESCE(products.tax_value, 0) / 100)
                    ELSE COALESCE(products.tax_value, 0) * COALESCE(lead_products.quantity, 0)
                END), 2) as tax_amount'),
                DB::raw('ROUND(SUM(COALESCE(lead_products.total_price, 0)), 2) as net_revenue'),
                DB::raw('MIN(lead_products.created_at) as first_sold_at'),
            ])
            ->groupBy(
                'products.id',
                'products.sku',
                'products.package_name',
                'products.product_name',
                'product_categories.name'
            )
            ->orderByDesc('quantity_sold')
            ->orderBy('product_name');

        $this->visibility->applyLeadRelationVisibility($query);

        if ($request->filled('product_id')) {
            $query->where('products.id', $request->product_id);
        }

        if ($request->filled('branch_id')) {
            $query->where('leads.branch_id', $request->branch_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('lead_products.created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('lead_products.created_at', '<=', $request->date_to);
        }

        return $query;
    }

    private function getCollectionTypeSql(): string
    {
        return "
        CASE
            WHEN LOWER(REPLACE(REPLACE(COALESCE(lead_product_payments.payment_type, ''), ' ', ''), '_', '')) IN ('newsale', 'newsales') THEN 'new_sales'
            WHEN LOWER(REPLACE(REPLACE(COALESCE(lead_product_payments.payment_type, ''), ' ', ''), '_', '')) = 'balancepayment' THEN 'balance_payment'
            WHEN LOWER(REPLACE(REPLACE(COALESCE(lead_product_payments.payment_type, ''), ' ', ''), '_', '')) IN ('renewal', 'renewals') THEN 'renewals'
            ELSE 'new_sales'
        END";
    }

    private function buildPaymentCollectionQuery(Request $request)
    {
        $collectionTypeSql = $this->getCollectionTypeSql();

        $query = LeadProductPayment::query()
            ->join('leads', 'leads.id', '=', 'lead_product_payments.lead_id')
            ->join('lead_products', 'lead_products.id', '=', 'lead_product_payments.lead_product_id')
            ->leftJoin('products', 'products.id', '=', 'lead_products.product_id')
            ->leftJoin('branches', 'branches.id', '=', 'leads.branch_id')
            ->leftJoin('users as collectors', 'collectors.id', '=', 'lead_product_payments.recorded_by')
            ->select([
                'lead_product_payments.id as payment_id',
                'lead_product_payments.lead_id',
                'lead_product_payments.lead_product_id',
                'lead_product_payments.payment_date',
                'lead_product_payments.payment_mode',
                'lead_product_payments.reference_number as transaction_reference',
                'lead_product_payments.amount as received_amount',
                'lead_product_payments.tds_amount',
                'lead_product_payments.tds_percentage',
                'lead_product_payments.is_tds_deducted',
                'lead_product_payments.payment_type',
                'lead_product_payments.notes',
                'leads.id as customer_id',
                'leads.company_name',
                'lead_products.product_name',
                'lead_products.total_price',
                'branches.name as branch_name',
                DB::raw('COALESCE(NULLIF(leads.contact_name, ""), NULLIF(leads.company_name, ""), CONCAT("Lead #", leads.id)) as customer_name'),
                DB::raw('CASE WHEN lead_product_payments.payment_type = "balance_payment" THEN 0 ELSE (COALESCE(lead_product_payments.amount, 0) + COALESCE(lead_product_payments.tds_amount, 0) + GREATEST(COALESCE(lead_products.total_price, 0) - (SELECT COALESCE(SUM(p2.amount + COALESCE(p2.tds_amount, 0)), 0) FROM lead_product_payments p2 WHERE p2.lead_product_id = lead_product_payments.lead_product_id AND (p2.payment_date < lead_product_payments.payment_date OR (p2.payment_date = lead_product_payments.payment_date AND p2.id <= lead_product_payments.id))), 0)) END as total_amount'),
                DB::raw('GREATEST(COALESCE(lead_products.total_price, 0) - (SELECT COALESCE(SUM(p2.amount + COALESCE(p2.tds_amount, 0)), 0) FROM lead_product_payments p2 WHERE p2.lead_product_id = lead_product_payments.lead_product_id AND (p2.payment_date < lead_product_payments.payment_date OR (p2.payment_date = lead_product_payments.payment_date AND p2.id <= lead_product_payments.id))), 0) as outstanding_amount'),
                'collectors.name as received_by',
                DB::raw('(
                    SELECT COALESCE(
                        (SELECT d.name FROM departments d JOIN employee_onboardings eo ON eo.department_id = d.id WHERE eo.portal_user_id = collectors.id LIMIT 1),
                        (SELECT d.name FROM departments d JOIN intern_joining_forms ijf ON ijf.department_id = d.id WHERE ijf.portal_user_id = collectors.id LIMIT 1),
                        (SELECT d.name FROM departments d JOIN roles r ON r.department_id = d.id JOIN model_has_roles mhr ON mhr.role_id = r.id WHERE mhr.model_id = collectors.id AND mhr.model_type = "App\\\\Models\\\\User" LIMIT 1)
                    )
                ) as received_by_department'),
                DB::raw("({$collectionTypeSql}) as collection_type"),
            ])
            ->orderByDesc('lead_product_payments.payment_date')
            ->orderByDesc('lead_product_payments.id');

        $companyId = $this->visibility->companyIdFor();
        $visibleUserIds = $this->visibility->visibleUserIds();

        if ($companyId) {
            $query->where('leads.company_id', $companyId);
        }

        if ($visibleUserIds !== null) {
            $query->whereIn('leads.assigned_to', $visibleUserIds);
        }

        if ($request->filled('customer_id')) {
            $query->where('leads.id', $request->customer_id);
        }

        if ($request->filled('company_name')) {
            $query->where('leads.company_name', 'like', '%' . trim($request->company_name) . '%');
        }

        if ($request->filled('sales_executive_id') || $request->filled('user_id')) {
            $salesExecId = $request->input('sales_executive_id') ?: $request->input('user_id');
            $query->where('leads.assigned_to', $salesExecId);
        }

        if ($request->filled('cst_executive_id')) {
            $cstExecId = (int) $request->input('cst_executive_id');
            $query->where(function ($q) use ($cstExecId) {
                $q->where('leads.customer_support_executive_id', $cstExecId)
                  ->orWhere('leads.customer_support_tl_id', $cstExecId)
                  ->orWhere('lead_product_payments.recorded_by', $cstExecId);
            });
        }

        if ($request->filled('payment_mode')) {
            $query->where('lead_product_payments.payment_mode', $request->payment_mode);
        }

        if ($request->filled('branch_id')) {
            $query->where('leads.branch_id', $request->branch_id);
        }

        if ($request->filled('collection_type')) {
            $cType = $request->collection_type;
            if (in_array($cType, ['new_sales', 'new_sale'])) {
                $query->whereIn('lead_product_payments.payment_type', ['new_sale', 'new_sales']);
            } elseif (in_array($cType, ['balance_payment'])) {
                $query->where('lead_product_payments.payment_type', 'balance_payment');
            } elseif (in_array($cType, ['renewals', 'renewal'])) {
                $query->whereIn('lead_product_payments.payment_type', ['renewals', 'renewal']);
            } else {
                $query->where('lead_product_payments.payment_type', $cType);
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('lead_product_payments.payment_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('lead_product_payments.payment_date', '<=', $request->date_to);
        }

        return $query;
    }

    private function buildLeadsSummaryAnalytics($rows): array
    {
        $normalizedRows = collect($rows)->map(function ($row) {
            $entryDate = !empty($row->lead_date) ? $row->lead_date : optional($row->lead_created_at)?->toDateString();
            $leadStatus = trim((string) ($row->product_lead_status ?: $row->base_lead_status));
            if ($leadStatus === '' || $leadStatus === '-') {
                $leadStatus = 'New';
            }
            $totalCost = (float) ($row->total_price ?? 0);
            $receivedCost = (float) ($row->amount_paid ?? 0);

            return [
                'source' => $row->lead_source ?: 'Unknown',
                'status' => $leadStatus,
                'allocated_to' => $row->allocated_to_name ?: 'Unassigned',
                'product' => $row->product_name ?: 'No Product',
                'entry_month' => $entryDate ? \Illuminate\Support\Carbon::parse($entryDate)->format('M Y') : 'Unknown',
                'entry_month_sort' => $entryDate ? \Illuminate\Support\Carbon::parse($entryDate)->format('Y-m') : '9999-99',
                'total_cost' => $totalCost,
                'received_cost' => $receivedCost,
                'pending_cost' => max(0, $totalCost - $receivedCost),
            ];
        });

        return [
            'sources' => $this->summarizeByKey($normalizedRows, 'source', 6),
            'statuses' => $this->summarizeByKey($normalizedRows, 'status', 6),
            'owners' => $this->summarizeByKey($normalizedRows, 'allocated_to', 6),
            'products' => $this->summarizeByKey($normalizedRows, 'product', 6),
            'monthly_trend' => $normalizedRows
                ->groupBy('entry_month_sort')
                ->map(function ($items) {
                    return [
                        'label' => $items->first()['entry_month'],
                        'sort' => $items->first()['entry_month_sort'],
                        'count' => $items->count(),
                        'total_cost' => round($items->sum('total_cost'), 2),
                        'received_cost' => round($items->sum('received_cost'), 2),
                    ];
                })
                ->sortBy('sort')
                ->values()
                ->map(fn ($item) => [
                    'label' => $item['label'],
                    'count' => $item['count'],
                    'total_cost' => $item['total_cost'],
                    'received_cost' => $item['received_cost'],
                ])
                ->values()
                ->all(),
        ];
    }

    private function summarizeByKey($rows, string $key, int $limit = 6): array
    {
        return $rows
            ->groupBy($key)
            ->map(function ($items, $label) {
                return [
                    'label' => $label,
                    'count' => $items->count(),
                    'total_cost' => round($items->sum('total_cost'), 2),
                    'received_cost' => round($items->sum('received_cost'), 2),
                    'pending_cost' => round($items->sum('pending_cost'), 2),
                ];
            })
            ->sortByDesc('count')
            ->take($limit)
            ->values()
            ->all();
    }

    private function buildProductWiseAnalytics($rows): array
    {
        $normalizedRows = collect($rows)->map(function ($row) {
            $month = $row->first_sold_at
                ? \Illuminate\Support\Carbon::parse($row->first_sold_at)
                : null;

            return [
                'product_name' => $row->product_name ?: 'Unknown Product',
                'category_name' => $row->category_name ?: 'Uncategorized',
                'quantity_sold' => (int) ($row->quantity_sold ?? 0),
                'sales_amount' => (float) ($row->sales_amount ?? 0),
                'discount_amount' => (float) ($row->discount_amount ?? 0),
                'tax_amount' => (float) ($row->tax_amount ?? 0),
                'net_revenue' => (float) ($row->net_revenue ?? 0),
                'month_label' => $month?->format('M Y') ?: 'Unknown',
                'month_sort' => $month?->format('Y-m') ?: '9999-99',
            ];
        });

        return [
            'products' => $normalizedRows
                ->sortByDesc('quantity_sold')
                ->take(6)
                ->values()
                ->all(),
            'categories' => $normalizedRows
                ->groupBy('category_name')
                ->map(fn ($items, $label) => [
                    'label' => $label,
                    'quantity_sold' => (int) $items->sum('quantity_sold'),
                    'sales_amount' => round($items->sum('sales_amount'), 2),
                    'net_revenue' => round($items->sum('net_revenue'), 2),
                ])
                ->sortByDesc('quantity_sold')
                ->take(6)
                ->values()
                ->all(),
            'monthly_trend' => $normalizedRows
                ->groupBy('month_sort')
                ->map(fn ($items) => [
                    'label' => $items->first()['month_label'],
                    'sort' => $items->first()['month_sort'],
                    'quantity_sold' => (int) $items->sum('quantity_sold'),
                    'sales_amount' => round($items->sum('sales_amount'), 2),
                    'net_revenue' => round($items->sum('net_revenue'), 2),
                ])
                ->sortBy('sort')
                ->values()
                ->map(fn ($item) => [
                    'label' => $item['label'],
                    'quantity_sold' => $item['quantity_sold'],
                    'sales_amount' => $item['sales_amount'],
                    'net_revenue' => $item['net_revenue'],
                ])
                ->all(),
        ];
    }

    private function buildPaymentCollectionAnalytics($rows): array
    {
        $normalizedRows = collect($rows)->map(function ($row) {
            $date = $row->payment_date ? Carbon::parse($row->payment_date) : null;

            return [
                'lead_product_id' => $row->lead_product_id,
                'payment_mode' => LeadProduct::PAYMENT_MODES[$row->payment_mode] ?? ucwords(str_replace('_', ' ', (string) $row->payment_mode)),
                'customer_name' => $row->customer_name ?: 'Unknown Customer',
                'received_by' => $row->received_by ?: 'Unknown User',
                'month_label' => $date?->format('M Y') ?: 'Unknown',
                'month_sort' => $date?->format('Y-m') ?: '9999-99',
                'total_amount' => (float) ($row->total_amount ?? 0),
                'received_amount' => (float) ($row->received_amount ?? 0),
                'outstanding_amount' => (float) ($row->outstanding_amount ?? 0),
            ];
        });

        return [
            'monthly_trend' => $normalizedRows
                ->groupBy('month_sort')
                ->map(fn ($items) => [
                    'label' => $items->first()['month_label'],
                    'sort' => $items->first()['month_sort'],
                    'received_amount' => round($items->sum('received_amount'), 2),
                    'outstanding_amount' => round($items->unique('lead_product_id')->sum('outstanding_amount'), 2),
                    'count' => $items->count(),
                ])
                ->sortBy('sort')
                ->values()
                ->map(fn ($item) => [
                    'label' => $item['label'],
                    'received_amount' => $item['received_amount'],
                    'outstanding_amount' => $item['outstanding_amount'],
                    'count' => $item['count'],
                ])
                ->all(),
            'payment_modes' => $normalizedRows
                ->groupBy('payment_mode')
                ->map(fn ($items, $label) => [
                    'label' => $label,
                    'received_amount' => round($items->sum('received_amount'), 2),
                    'count' => $items->count(),
                ])
                ->sortByDesc('received_amount')
                ->values()
                ->all(),
            'customers' => $normalizedRows
                ->groupBy('customer_name')
                ->map(fn ($items, $label) => [
                    'label' => $label,
                    'received_amount' => round($items->sum('received_amount'), 2),
                    'outstanding_amount' => round($items->unique('lead_product_id')->sum('outstanding_amount'), 2),
                    'count' => $items->count(),
                ])
                ->sortByDesc('received_amount')
                ->take(6)
                ->values()
                ->all(),
            'collectors' => $normalizedRows
                ->groupBy('received_by')
                ->map(fn ($items, $label) => [
                    'label' => $label,
                    'received_amount' => round($items->sum('received_amount'), 2),
                    'count' => $items->count(),
                ])
                ->sortByDesc('received_amount')
                ->take(6)
                ->values()
                ->all(),
        ];
    }

    private function paymentCollectionCustomerOptions()
    {
        $query = Lead::query()
            ->join('lead_product_payments', 'lead_product_payments.lead_id', '=', 'leads.id')
            ->select([
                'leads.id',
                DB::raw('COALESCE(NULLIF(leads.contact_name, ""), NULLIF(leads.company_name, ""), CONCAT("Lead #", leads.id)) as customer_name'),
            ])
            ->distinct()
            ->orderBy('customer_name');

        $companyId = $this->visibility->companyIdFor();
        $visibleUserIds = $this->visibility->visibleUserIds();

        if ($companyId) {
            $query->where('leads.company_id', $companyId);
        }

        if ($visibleUserIds !== null) {
            $query->whereIn('leads.assigned_to', $visibleUserIds);
        }

        return $query->get();
    }

    private function paymentCollectionSalesExecutives()
    {
        $companyId = $this->visibility->companyIdFor();
        $visibleUserIds = $this->visibility->visibleUserIds();

        $query = User::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereHas('roles.department', function ($dq) {
                    $dq->whereIn(DB::raw('LOWER(name)'), [
                        'sales',
                        'crm',
                        'business development',
                        'marketing',
                        'telecalling',
                    ])
                    ->orWhereIn(DB::raw('LOWER(REPLACE(name, " ", "_"))'), [
                        'sales',
                        'crm',
                        'business_development',
                        'marketing',
                        'telecalling',
                    ]);
                })
                ->orWhereHas('roles', function ($rq) {
                    $rq->whereIn(DB::raw('LOWER(name)'), [
                        'sales_manager',
                        'sales_executive',
                        'sales_tl',
                        'sales_intern',
                        'bde',
                        'business_development_executive',
                        'telecaller',
                    ])
                    ->orWhereIn(DB::raw('LOWER(REPLACE(name, " ", "_"))'), [
                        'sales_manager',
                        'sales_executive',
                        'sales_tl',
                        'sales_intern',
                        'bde',
                        'business_development_executive',
                        'telecaller',
                    ]);
                });
            })
            ->whereDoesntHave('roles.department', function ($q) {
                $q->where('name', 'like', '%customer support%')
                  ->orWhere('name', 'like', '%customer success%')
                  ->orWhere('name', 'like', '%cst%');
            });

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        if ($visibleUserIds !== null) {
            $query->whereIn('id', $visibleUserIds);
        }

        return $query->orderBy('name')->get(['id', 'name']);
    }

    private function paymentCollectionCstExecutives()
    {
        $companyId = $this->visibility->companyIdFor();
        $visibleUserIds = $this->visibility->visibleUserIds();

        $query = User::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereHas('roles.department', function ($dq) {
                    $dq->whereIn(DB::raw('LOWER(name)'), [
                        'customer support',
                        'customer support team',
                        'customer success',
                        'customer success team',
                        'cst',
                        'support',
                    ])
                    ->orWhereIn(DB::raw('LOWER(REPLACE(name, " ", "_"))'), [
                        'customer_support',
                        'customer_support_team',
                        'customer_success',
                        'customer_success_team',
                        'cst',
                        'support',
                    ])
                    ->orWhere('id', 5);
                })
                ->orWhereHas('employeeOnboarding', function ($q) {
                    $q->where('department_id', 5);
                })
                ->orWhereHas('roles', function ($rq) {
                    $rq->whereIn(DB::raw('LOWER(name)'), [
                        'customer_support_team_tl',
                        'customer_support_team_executive',
                        'senior_customer_success_team_executive',
                        'senior_customer_success_executive',
                        'senior_success_executive',
                        'senior_customer_support_executive',
                        'senior_support_executive',
                        'senior_cst_executive',
                        'customer_success_executive',
                        'cst_executive',
                        'cst_tl',
                    ])
                    ->orWhereIn(DB::raw('LOWER(REPLACE(name, " ", "_"))'), [
                        'customer_support_team_tl',
                        'customer_support_team_executive',
                        'senior_customer_success_team_executive',
                        'senior_customer_success_executive',
                        'senior_success_executive',
                        'senior_customer_support_executive',
                        'senior_support_executive',
                        'senior_cst_executive',
                        'customer_success_executive',
                        'cst_executive',
                        'cst_tl',
                    ]);
                });
            });

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        if ($visibleUserIds !== null) {
            $query->whereIn('id', $visibleUserIds);
        }

        return $query->orderBy('name')->get(['id', 'name']);
    }

    private function resolveQuickDate(Request $request, string $defaultFromDate, string $defaultToDate): void
    {
        if ($request->has('reset')) {
            $request->merge([
                'date_from'  => null,
                'date_to'    => null,
                'quick_date' => null,
            ]);
            return;
        }

        $quickDate = $request->input('quick_date') ?? $request->input('quick_select');

        if ($quickDate === 'all') {
            $request->merge([
                'date_from'  => null,
                'date_to'    => null,
                'quick_date' => 'all',
            ]);
            return;
        }

        if ($quickDate === 'custom') {
            $parsedFrom = $this->parseDateInput($request->input('date_from'));
            $parsedTo   = $this->parseDateInput($request->input('date_to'));
            $request->merge([
                'date_from'  => $parsedFrom,
                'date_to'    => $parsedTo,
                'quick_date' => 'custom',
            ]);
            return;
        }

        if ($quickDate) {
            $dates = match ($quickDate) {
                'today'               => [now()->toDateString(), now()->toDateString()],
                'week', 'this_week'   => [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()],
                'month', 'this_month' => [$defaultFromDate, $defaultToDate],
                'quarter'             => [now()->startOfQuarter()->toDateString(), now()->endOfQuarter()->toDateString()],
                'year', 'this_year'   => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
                default               => null,
            };

            if ($dates) {
                $request->merge([
                    'date_from'  => $dates[0],
                    'date_to'    => $dates[1],
                    'quick_date' => $quickDate,
                ]);
                return;
            }
        }

        $hasFrom = $request->filled('date_from');
        $hasTo   = $request->filled('date_to');
        if ($hasFrom || $hasTo) {
            $parsedFrom = $this->parseDateInput($request->input('date_from'));
            $parsedTo   = $this->parseDateInput($request->input('date_to'));
            $request->merge([
                'date_from'  => $parsedFrom,
                'date_to'    => $parsedTo,
                'quick_date' => 'custom',
            ]);
            return;
        }

        $request->merge([
            'date_from'  => $defaultFromDate,
            'date_to'    => $defaultToDate,
            'quick_date' => 'month',
        ]);
    }

    private function parseDateInput(?string $dateStr): ?string
    {
        if (empty($dateStr)) {
            return null;
        }

        $dateStr = trim($dateStr);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return $dateStr;
        }

        try {
            if (preg_match('/^(\d{1,2})[\/\.-](\d{1,2})[\/\.-](\d{4})$/', $dateStr, $matches)) {
                return Carbon::createFromDate((int)$matches[3], (int)$matches[2], (int)$matches[1])->toDateString();
            }

            return Carbon::parse($dateStr)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function revenueComparisonFilterOptions(): array
    {
        $currentYear = now()->year;
        $productOptions = Product::query()->orderBy('package_name');
        $this->visibility->applyProductVisibility($productOptions);
        $branches = \App\Models\Branch::query()->orderBy('name')->get(['id', 'name']);

        return [
            'period_types' => [
                'month' => 'Month',
                'quarter' => 'Quarter',
                'year' => 'Year',
            ],
            'years' => collect(range($currentYear - 5, $currentYear + 1))->sortDesc()->values()->all(),
            'months' => collect(range(1, 12))->mapWithKeys(fn ($month) => [
                $month => Carbon::create()->month($month)->format('F'),
            ])->all(),
            'quarters' => [
                1 => 'Quarter 1',
                2 => 'Quarter 2',
                3 => 'Quarter 3',
                4 => 'Quarter 4',
            ],
            'products' => $productOptions->get(['id', 'package_name', 'product_name', 'sku']),
            'branches' => $branches,
        ];
    }

    private function normalizeRevenueComparisonFilters(Request $request): array
    {
        $now = now();
        $periodType = (string) $request->input('period_type', 'month');

        return [
            'period_type' => in_array($periodType, ['month', 'quarter', 'year'], true) ? $periodType : 'month',
            'year' => (int) $request->input('year', $now->year),
            'month' => max(1, min(12, (int) $request->input('month', $now->month))),
            'quarter' => max(1, min(4, (int) $request->input('quarter', (int) ceil($now->month / 3)))),
            'product_id' => $request->filled('product_id') ? (int) $request->input('product_id') : null,
            'branch_id' => $request->filled('branch_id') ? (int) $request->input('branch_id') : null,
        ];
    }

    private function buildRevenueComparisonData(array $filters): array
    {
        [$currentStart, $currentEnd, $currentLabel] = $this->resolveRevenueComparisonRange($filters, false);
        [$previousStart, $previousEnd, $previousLabel] = $this->resolveRevenueComparisonRange($filters, true);

        $currentMetrics = $this->revenueMetricsForRange($currentStart, $currentEnd, $filters['product_id'], $filters['branch_id']);
        $previousMetrics = $this->revenueMetricsForRange($previousStart, $previousEnd, $filters['product_id'], $filters['branch_id']);

        $differenceAmount = round($currentMetrics['value'] - $previousMetrics['value'], 2);
        $differencePercent = $previousMetrics['value'] > 0
            ? round(($differenceAmount / $previousMetrics['value']) * 100, 2)
            : ($currentMetrics['value'] > 0 ? 100.00 : 0.00);
        $growthPercent = $previousMetrics['count'] > 0
            ? round((($currentMetrics['count'] - $previousMetrics['count']) / $previousMetrics['count']) * 100, 2)
            : ($currentMetrics['count'] > 0 ? 100.00 : 0.00);

        return [
            'cards' => [
                'current_value' => $currentMetrics['value'],
                'current_count' => $currentMetrics['count'],
                'difference_amount' => $differenceAmount,
                'growth_percent' => $growthPercent,
            ],
            'table' => [
                'period_label' => $currentLabel,
                'current_period_label' => $currentLabel,
                'previous_period_label' => $previousLabel,
                'current_period_value' => $currentMetrics['value'],
                'current_period_count' => $currentMetrics['count'],
                'previous_period_value' => $previousMetrics['value'],
                'previous_period_count' => $previousMetrics['count'],
                'difference_amount' => $differenceAmount,
                'difference_percent' => $differencePercent,
                'growth_percent' => $growthPercent,
            ],
            'analytics' => [
                'comparison_chart' => [
                    ['label' => $previousLabel, 'value' => $previousMetrics['value'], 'count' => $previousMetrics['count']],
                    ['label' => $currentLabel, 'value' => $currentMetrics['value'], 'count' => $currentMetrics['count']],
                ],
                'trend_chart' => $this->revenueTrendAnalytics($filters),
            ],
        ];
    }

    private function resolveRevenueComparisonRange(array $filters, bool $previous = false): array
    {
        return match ($filters['period_type']) {
            'year' => $this->resolveRevenueYearRange($filters['year'], $previous),
            'quarter' => $this->resolveRevenueQuarterRange($filters['year'], $filters['quarter'], $previous),
            default => $this->resolveRevenueMonthRange($filters['year'], $filters['month'], $previous),
        };
    }

    private function resolveRevenueMonthRange(int $year, int $month, bool $previous = false): array
    {
        $date = Carbon::create($year, $month, 1);

        if ($previous) {
            $date->subMonth();
        }

        return [
            $date->copy()->startOfMonth(),
            $date->copy()->endOfMonth(),
            $date->format('F Y'),
        ];
    }

    private function resolveRevenueQuarterRange(int $year, int $quarter, bool $previous = false): array
    {
        $startMonth = (($quarter - 1) * 3) + 1;
        $date = Carbon::create($year, $startMonth, 1);

        if ($previous) {
            $date->subQuarter();
        }

        return [
            $date->copy()->startOfQuarter(),
            $date->copy()->endOfQuarter(),
            'Q' . (int) ceil($date->month / 3) . ' ' . $date->year,
        ];
    }

    private function resolveRevenueYearRange(int $year, bool $previous = false): array
    {
        $date = Carbon::create($year, 1, 1);

        if ($previous) {
            $date->subYear();
        }

        return [
            $date->copy()->startOfYear(),
            $date->copy()->endOfYear(),
            (string) $date->year,
        ];
    }

    private function revenueMetricsForRange(Carbon $start, Carbon $end, ?int $productId = null, ?int $branchId = null): array
    {
        $query = LeadProduct::query()
            ->join('leads', 'leads.id', '=', 'lead_products.lead_id')
            ->selectRaw('COUNT(lead_products.id) as total_count, COALESCE(SUM(lead_products.total_price), 0) as total_value')
            ->whereBetween('lead_products.created_at', [$start->toDateTimeString(), $end->toDateTimeString()]);

        $this->visibility->applyLeadRelationVisibility($query);

        if ($productId) {
            $query->where('lead_products.product_id', $productId);
        }

        if ($branchId) {
            $query->where('leads.branch_id', $branchId);
        }

        $row = $query->first();

        return [
            'count' => (int) ($row->total_count ?? 0),
            'value' => round((float) ($row->total_value ?? 0), 2),
        ];
    }

    private function revenueTrendAnalytics(array $filters): array
    {
        return collect(range(5, 0))->reverse()->map(function ($index) use ($filters) {
            $shiftedFilters = $filters;

            if ($filters['period_type'] === 'year') {
                $shiftedFilters['year'] = $filters['year'] - $index;
            } elseif ($filters['period_type'] === 'quarter') {
                $baseDate = Carbon::create($filters['year'], (($filters['quarter'] - 1) * 3) + 1, 1)->subQuarters($index);
                $shiftedFilters['year'] = $baseDate->year;
                $shiftedFilters['quarter'] = (int) ceil($baseDate->month / 3);
            } else {
                $baseDate = Carbon::create($filters['year'], $filters['month'], 1)->subMonths($index);
                $shiftedFilters['year'] = $baseDate->year;
                $shiftedFilters['month'] = $baseDate->month;
            }

            [$start, $end, $label] = $this->resolveRevenueComparisonRange($shiftedFilters, false);
            $metrics = $this->revenueMetricsForRange($start, $end, $filters['product_id'], $filters['branch_id']);

            return [
                'label' => $label,
                'value' => $metrics['value'],
                'count' => $metrics['count'],
            ];
        })->values()->all();
    }

    public function branchComparison(Request $request): View
    {
        [$dateFrom, $dateTo, $periodLabel, $periodType] = $this->resolvePeriodRange($request);

        $filterOptions = [
            'period_types' => [
                'custom' => 'Custom Date Range',
                'month' => 'Monthly',
                'quarter' => 'Quarterly',
                'year' => 'Yearly',
            ],
            'years' => collect(range(now()->year - 5, now()->year + 1))->sortDesc()->values()->all(),
            'months' => collect(range(1, 12))->mapWithKeys(fn ($month) => [
                $month => Carbon::create()->month($month)->format('F'),
            ])->all(),
            'quarters' => [
                1 => 'Quarter 1',
                2 => 'Quarter 2',
                3 => 'Quarter 3',
                4 => 'Quarter 4',
            ],
        ];

        $selectedFilters = [
            'period_type' => $periodType,
            'year' => (int) $request->input('year', now()->year),
            'month' => (int) $request->input('month', now()->month),
            'quarter' => (int) $request->input('quarter', ceil(now()->month / 3)),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        $comparisonData = $this->buildBranchComparisonData($dateFrom, $dateTo);

        return view('pages.reports.crm.branch-comparison', compact(
            'filterOptions',
            'selectedFilters',
            'comparisonData',
            'periodLabel',
            'dateFrom',
            'dateTo'
        ));
    }

    public function exportBranchComparison(Request $request): Response
    {
        [$dateFrom, $dateTo, $periodLabel, $periodType] = $this->resolvePeriodRange($request);
        $comparisonData = $this->buildBranchComparisonData($dateFrom, $dateTo);

        $html = view('pages.reports.crm.branch-comparison-export', [
            'rows' => $comparisonData['rows'],
            'allSources' => $comparisonData['all_sources'],
            'allStatuses' => $comparisonData['all_statuses'],
            'periodLabel' => $periodLabel,
        ])->render();

        $fileName = 'branch_wise_comparison_' . now()->format('Y_m_d_His') . '.xls';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }


    private function resolvePeriodRange(Request $request): array
    {
        $now = now();
        $periodType = (string) $request->input('period_type', 'month');

        if ($periodType === 'custom') {
            $rawFrom = $request->input('date_from');
            $rawTo = $request->input('date_to');

            $defaultFrom = $now->copy()->startOfMonth()->toDateString();
            $defaultTo = $now->copy()->endOfMonth()->toDateString();

            $dateFrom = (is_string($rawFrom) && trim($rawFrom) !== '') ? trim($rawFrom) : $defaultFrom;
            $dateTo = (is_string($rawTo) && trim($rawTo) !== '') ? trim($rawTo) : $defaultTo;

            try {
                $carbonFrom = Carbon::parse($dateFrom)->startOfDay();
                $carbonTo = Carbon::parse($dateTo)->endOfDay();
                if ($carbonFrom->gt($carbonTo)) {
                    $temp = $carbonFrom;
                    $carbonFrom = $carbonTo->copy()->startOfDay();
                    $carbonTo = $temp->copy()->endOfDay();
                }
                $dateFrom = $carbonFrom->toDateString();
                $dateTo = $carbonTo->toDateString();
                $label = $carbonFrom->format('d M Y') . ' to ' . $carbonTo->format('d M Y');
            } catch (\Throwable $e) {
                $dateFrom = $defaultFrom;
                $dateTo = $defaultTo;
                $label = Carbon::parse($dateFrom)->format('d M Y') . ' to ' . Carbon::parse($dateTo)->format('d M Y');
            }
        } elseif ($periodType === 'quarter') {
            $year = (int) $request->input('year', $now->year);
            $quarter = max(1, min(4, (int) $request->input('quarter', (int) ceil($now->month / 3))));
            $startMonth = (($quarter - 1) * 3) + 1;
            $start = Carbon::create($year, $startMonth, 1)->startOfQuarter();
            $end = $start->copy()->endOfQuarter();
            $dateFrom = $start->toDateString();
            $dateTo = $end->toDateString();
            $label = 'Q' . $quarter . ' ' . $year;
        } elseif ($periodType === 'year') {
            $year = (int) $request->input('year', $now->year);
            $start = Carbon::create($year, 1, 1)->startOfYear();
            $end = $start->copy()->endOfYear();
            $dateFrom = $start->toDateString();
            $dateTo = $end->toDateString();
            $label = (string) $year;
        } else {
            $periodType = 'month';
            $year = (int) $request->input('year', $now->year);
            $month = max(1, min(12, (int) $request->input('month', $now->month)));
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $dateFrom = $start->toDateString();
            $dateTo = $end->toDateString();
            $label = $start->format('F Y');
        }

        return [$dateFrom, $dateTo, $label, $periodType];
    }

    private function buildBranchComparisonData(string $dateFrom, string $dateTo): array
    {
        $companyId = $this->visibility->companyIdFor();
        $branchesQuery = \App\Models\Branch::query()->orderBy('name');
        if ($companyId) {
            $branchesQuery->where('company_id', $companyId);
        }
        $branches = $branchesQuery->get(['id', 'name']);

        $startDateTime = $dateFrom . ' 00:00:00';
        $endDateTime = $dateTo . ' 23:59:59';

        // 1. Total Leads count per branch
        $leadCounts = DB::table('leads')
            ->select('leads.branch_id', DB::raw('COUNT(*) as total_leads'))
            ->where(function ($q) use ($dateFrom, $dateTo, $startDateTime, $endDateTime) {
                $q->whereBetween('leads.lead_date', [$dateFrom, $dateTo])
                  ->orWhere(function ($sq) use ($startDateTime, $endDateTime) {
                      $sq->whereNull('leads.lead_date')
                         ->whereBetween('leads.created_at', [$startDateTime, $endDateTime]);
                  });
            })
            ->when($companyId, fn($q) => $q->where('leads.company_id', $companyId))
            ->groupBy('leads.branch_id')
            ->pluck('total_leads', 'branch_id')
            ->toArray();

        // 2. Converted Leads count per branch
        $convertedCounts = DB::table('lead_products')
            ->join('leads', 'leads.id', '=', 'lead_products.lead_id')
            ->leftJoin('lead_statuses', 'lead_statuses.id', '=', 'lead_products.lead_status_id')
            ->select('leads.branch_id', DB::raw('COUNT(DISTINCT leads.id) as converted_leads'))
            ->where(function ($q) {
                $q->where('lead_products.product_status', 'converted')
                  ->orWhere(DB::raw('LOWER(lead_statuses.name)'), '=', 'converted');
            })
            ->where(function ($q) use ($startDateTime, $endDateTime) {
                $q->whereBetween('lead_products.converted_at', [$startDateTime, $endDateTime])
                  ->orWhere(function ($sq) use ($startDateTime, $endDateTime) {
                      $sq->whereNull('lead_products.converted_at')
                         ->whereBetween('lead_products.updated_at', [$startDateTime, $endDateTime]);
                  });
            })
            ->when($companyId, fn($q) => $q->where('leads.company_id', $companyId))
            ->groupBy('leads.branch_id')
            ->pluck('converted_leads', 'branch_id')
            ->toArray();

        // 3. Total Revenue (Sales contract value) per branch
        $revenueAmounts = DB::table('lead_products')
            ->join('leads', 'leads.id', '=', 'lead_products.lead_id')
            ->select('leads.branch_id', DB::raw('SUM(COALESCE(lead_products.total_price, 0)) as revenue'))
            ->whereBetween('lead_products.created_at', [$startDateTime, $endDateTime])
            ->when($companyId, fn($q) => $q->where('leads.company_id', $companyId))
            ->groupBy('leads.branch_id')
            ->pluck('revenue', 'branch_id')
            ->toArray();

        // 4. Received revenue (Payments collected) per branch
        $receivedAmounts = DB::table('lead_product_payments')
            ->join('leads', 'leads.id', '=', 'lead_product_payments.lead_id')
            ->select('leads.branch_id', DB::raw('SUM(COALESCE(lead_product_payments.amount, 0)) as received'))
            ->whereBetween('lead_product_payments.payment_date', [$dateFrom, $dateTo])
            ->when($companyId, fn($q) => $q->where('leads.company_id', $companyId))
            ->groupBy('leads.branch_id')
            ->pluck('received', 'branch_id')
            ->toArray();

        // 5. Lead Source distribution per branch
        $sourceStats = DB::table('leads')
            ->leftJoin('lead_sources as lead_source_table', 'lead_source_table.id', '=', 'leads.lead_source_id')
            ->select('leads.branch_id', DB::raw('COALESCE(lead_source_table.name, NULLIF(leads.lead_source, ""), "Unknown") as source_name'), DB::raw('COUNT(*) as count'))
            ->where(function ($q) use ($dateFrom, $dateTo, $startDateTime, $endDateTime) {
                $q->whereBetween('leads.lead_date', [$dateFrom, $dateTo])
                  ->orWhere(function ($sq) use ($startDateTime, $endDateTime) {
                      $sq->whereNull('leads.lead_date')
                         ->whereBetween('leads.created_at', [$startDateTime, $endDateTime]);
                  });
            })
            ->when($companyId, fn($q) => $q->where('leads.company_id', $companyId))
            ->groupBy('leads.branch_id', DB::raw('COALESCE(lead_source_table.name, NULLIF(leads.lead_source, ""), "Unknown")'))
            ->get();

        // 6. Lead Status distribution per branch
        $statusStats = DB::table('leads')
            ->leftJoin('lead_statuses as lead_status_table', 'lead_status_table.id', '=', 'leads.lead_status_id')
            ->select('leads.branch_id', DB::raw('COALESCE(lead_status_table.name, NULLIF(leads.lead_status, ""), "Unknown") as status_name'), DB::raw('COUNT(*) as count'))
            ->where(function ($q) use ($dateFrom, $dateTo, $startDateTime, $endDateTime) {
                $q->whereBetween('leads.lead_date', [$dateFrom, $dateTo])
                  ->orWhere(function ($sq) use ($startDateTime, $endDateTime) {
                      $sq->whereNull('leads.lead_date')
                         ->whereBetween('leads.created_at', [$startDateTime, $endDateTime]);
                  });
            })
            ->when($companyId, fn($q) => $q->where('leads.company_id', $companyId))
            ->groupBy('leads.branch_id', DB::raw('COALESCE(lead_status_table.name, NULLIF(leads.lead_status, ""), "Unknown")'))
            ->get();

        $rows = [];
        $allSources = [];
        $allStatuses = [];

        foreach ($branches as $branch) {
            $branchId = $branch->id;
            $rows[$branchId] = [
                'branch_id' => $branchId,
                'branch_name' => $branch->name,
                'total_leads' => (int) ($leadCounts[$branchId] ?? 0),
                'converted_leads' => (int) ($convertedCounts[$branchId] ?? 0),
                'revenue' => (float) ($revenueAmounts[$branchId] ?? 0.0),
                'received' => (float) ($receivedAmounts[$branchId] ?? 0.0),
                'sources' => [],
                'statuses' => [],
            ];
        }

        foreach ($sourceStats as $stat) {
            $branchId = $stat->branch_id;
            if (isset($rows[$branchId])) {
                $sourceName = $stat->source_name ?: 'Unknown';
                $rows[$branchId]['sources'][$sourceName] = (int) $stat->count;
                $allSources[$sourceName] = true;
            }
        }

        foreach ($statusStats as $stat) {
            $branchId = $stat->branch_id;
            if (isset($rows[$branchId])) {
                $statusName = $stat->status_name ?: 'Unknown';
                $rows[$branchId]['statuses'][$statusName] = (int) $stat->count;
                $allStatuses[$statusName] = true;
            }
        }

        $allSources = array_keys($allSources);
        $allStatuses = array_keys($allStatuses);

        return [
            'rows' => array_values($rows),
            'all_sources' => $allSources,
            'all_statuses' => $allStatuses,
        ];
    }

    // ─── SMM Report ──────────────────────────────────────────────────────────────

    public function smmReport(Request $request): View
    {
        $companyId = $this->visibility->companyIdFor();

        // Filter options
        $leads = Lead::query()
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->orderBy('company_name')
            ->get(['id', 'company_name', 'contact_name']);

        $products = Product::query()
            ->countWise()
            ->when($companyId, fn($q) => $q->where('products.company_id', $companyId))
            ->orderBy('package_name')
            ->get(['id', 'package_name']);

        $departments = Department::query()
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $rows = $this->buildSmmReportData($request, $companyId);

        $filters = [
            'date_from'   => is_array($request->input('date_from')) ? '' : (string) $request->input('date_from', ''),
            'date_to'     => is_array($request->input('date_to')) ? '' : (string) $request->input('date_to', ''),
            'lead_id'     => is_array($request->input('lead_id')) ? (reset($request->input('lead_id')) ?: '') : (string) ($request->input('lead_id') ?? ''),
            'product_id'  => is_array($request->input('product_id')) ? (reset($request->input('product_id')) ?: '') : (string) ($request->input('product_id') ?? ''),
            'status'      => is_array($request->input('status')) ? (reset($request->input('status')) ?: '') : (string) ($request->input('status') ?? ''),
        ];

        return view('pages.reports.crm.smm-report', compact(
            'rows', 'filters', 'leads', 'products', 'departments'
        ));
    }

    public function exportSmmReport(Request $request): Response
    {
        $companyId = $this->visibility->companyIdFor();
        $rows = $this->buildSmmReportData($request, $companyId);

        $filters = [
            'date_from' => $request->input('date_from', now()->startOfMonth()->toDateString()),
            'date_to'   => $request->input('date_to', now()->endOfMonth()->toDateString()),
        ];

        $html = view('pages.reports.crm.smm-report-export', compact('rows', 'filters'))->render();
        $fileName = 'smm_report_' . now()->format('Y_m_d_His') . '.xls';

        return response($html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    private function buildSmmReportData(Request $request, ?int $companyId): \Illuminate\Support\Collection
    {
        $dateFrom  = $request->input('date_from', '');
        $dateTo    = $request->input('date_to', '');
        $leadId    = $request->input('lead_id');
        $productId = $request->input('product_id');
        $status    = $request->input('status');

        // Fetch all users with their departments to map allocations
        $usersWithDept = DB::table('users as u')
            ->leftJoin('employee_onboardings as eo', function ($join) {
                $join->on('eo.portal_user_id', '=', 'u.id')
                     ->whereNull('eo.deleted_at');
            })
            ->leftJoin('departments as dep', 'dep.id', '=', 'eo.department_id')
            ->select([
                'u.id',
                'u.name',
                'dep.name as dept_name',
            ])
            ->get()
            ->keyBy('id');

        // Base query: one row per production_initiation (= one product order per lead)
        $query = DB::table('production_initiations as pi')
            ->join('leads as l', 'l.id', '=', 'pi.lead_id')
            ->join('lead_products as lp', 'lp.id', '=', 'pi.lead_product_id')
            ->join('products as p', 'p.id', '=', 'pi.product_id')
            ->leftJoin('departments as d', 'd.id', '=', 'pi.department_id')
            ->select([
                'pi.id as pi_id',
                'pi.lead_id',
                'pi.lead_product_id',
                'pi.product_id',
                'pi.department_id',
                'pi.project_delivery_date',
                'pi.project_execution_status',
                'pi.custom_form_data',
                'pi.created_at as initiated_at',
                'pi.tl_employee_allocations',
                'pi.project_allocated_employee_user_ids',
                'pi.project_allocated_tl_user_ids',
                'l.company_name',
                'l.contact_name',
                'p.package_name as product_name',
                'd.name as department_name',
            ])
            ->when($companyId, fn($q) => $q->where('pi.company_id', $companyId))
            ->where('p.count_wise_report', true)
            ->when($leadId, fn($q) => $q->where('pi.lead_id', $leadId))
            ->when($productId, fn($q) => $q->where('pi.product_id', $productId))
            ->orderBy('l.company_name')
            ->orderBy('pi.id');

        // Date filter against project delivery date
        if ($dateFrom) {
            $query->where(function ($q) use ($dateFrom, $dateTo) {
                $q->whereNull('pi.project_delivery_date')
                  ->orWhereBetween('pi.project_delivery_date', [$dateFrom, $dateTo]);
            });
        }

        $initiations = $query->get();

        // Gather all production count report rows for these initiations (per department)
        $piIds = $initiations->pluck('pi_id')->unique()->values()->all();

        $countReports = DB::table('production_count_reports as pcr')
            ->join('departments as dep', 'dep.id', '=', 'pcr.department_id')
            ->whereIn('pcr.production_initiation_id', $piIds)
            ->select([
                'pcr.production_initiation_id',
                'pcr.department_id',
                'dep.name as dept_name',
                'pcr.poster_count',
                'pcr.video_count',
                'pcr.allocated_user_ids',
                'pcr.status',
            ])
            ->get()
            ->groupBy('production_initiation_id');

        // Gather timesheet-completed poster/video counts per initiation + department
        $timesheetSums = DB::table('project_timesheets as pt')
            ->join('users as u', 'u.id', '=', 'pt.user_id')
            ->leftJoin('employee_onboardings as eo', function ($join) {
                $join->on('eo.portal_user_id', '=', 'pt.user_id')
                     ->whereNull('eo.deleted_at');
            })
            ->leftJoin('departments as dep_eo', 'dep_eo.id', '=', 'eo.department_id')
            ->leftJoin('model_has_roles as mhr', function ($join) {
                $join->on('mhr.model_id', '=', 'pt.user_id')
                     ->where('mhr.model_type', '=', 'App\Models\User');
            })
            ->leftJoin('roles as r', 'r.id', '=', 'mhr.role_id')
            ->leftJoin('departments as dep_role', 'dep_role.id', '=', 'r.department_id')
            ->whereIn('pt.production_initiation_id', $piIds)
            ->select([
                'pt.production_initiation_id',
                DB::raw('COALESCE(dep_eo.name, dep_role.name) as dept_name'),
                DB::raw('SUM(COALESCE(pt.poster_count, 0)) as completed_posters'),
                DB::raw('SUM(COALESCE(pt.video_count, 0)) as completed_videos'),
                DB::raw('GROUP_CONCAT(DISTINCT u.name ORDER BY u.name SEPARATOR ", ") as persons'),
            ])
            ->groupBy('pt.production_initiation_id', DB::raw('COALESCE(dep_eo.name, dep_role.name)'))
            ->get()
            ->groupBy('production_initiation_id');

        $today = now()->toDateString();

        $rows = $initiations->map(function ($pi) use ($countReports, $timesheetSums, $today, $status, $usersWithDept) {
            $piId = $pi->pi_id;

            // Parse custom_form_data for start/end date and committed counts
            $formData = is_array($pi->custom_form_data)
                ? $pi->custom_form_data
                : (json_decode($pi->custom_form_data ?? '[]', true) ?? []);

            if (!is_array($formData)) {
                $formData = [];
            }

            $startDate = null;
            $endDate   = null;
            $committedPostersFromForm = 0;
            $committedVideosFromForm  = 0;

            foreach ($formData as $field) {
                if (!is_array($field)) {
                    continue;
                }

                $fieldKey   = $field['field_name'] ?? '';
                $fieldLabel = $field['label'] ?? ($field['key'] ?? '');
                $fieldVal   = $field['value'] ?? '';

                $key   = strtolower(is_array($fieldKey) ? implode(' ', array_filter(array_map('strval', $fieldKey))) : trim((string) $fieldKey));
                $label = strtolower(is_array($fieldLabel) ? implode(' ', array_filter(array_map('strval', $fieldLabel))) : trim((string) $fieldLabel));

                if (is_array($fieldVal)) {
                    $value = implode(', ', array_filter(array_map(fn($v) => is_array($v) ? json_encode($v) : (string)$v, $fieldVal)));
                } else {
                    $value = trim((string) $fieldVal);
                }

                if (in_array($key, ['start_date', 'startdate', 'start date', 'smm_start_date', 'Start Date', 'ovp_start_date'])) {
                    $startDate = $value ?: null;
                }
                if (in_array($key, ['end_date', 'enddate', 'end date', 'smm_end_date', 'End Date', 'ovp_end_date'])) {
                    $endDate = $value ?: null;
                }
                if ($label === 'number of posters' || $label === 'number of poster' || str_contains($key, 'number_of_posters') || str_contains($key, 'poster_count')) {
                    $committedPostersFromForm = (int) $value;
                }
                if ($label === 'number of videos' || $label === 'number of video' || str_contains($key, 'number_of_videos') || str_contains($key, 'video_count')) {
                    $committedVideosFromForm = (int) $value;
                }
            }

            // Tenure in months
            $tenure = null;
            if ($startDate && $endDate) {
                try {
                    $tenure = Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate), true);
                    // $tenure = round($tenure, 1);
                } catch (\Exception $e) {}
            }

            // Month label from start date or delivery date
            $monthLabel = null;
            $dateForMonth = $startDate ?? $pi->project_delivery_date;
            if ($dateForMonth) {
                try {
                    $monthLabel = Carbon::parse($dateForMonth)->format('M Y');
                } catch (\Exception $e) {}
            }

            // Production count reports: split by "design" and "dm" in name
            $pcrs = $countReports->get($piId, collect());
            $designPcr = $pcrs->first(fn($r) => str_contains(strtolower($r->dept_name ?? ''), 'design'));
            $dmPcr     = $pcrs->first(fn($r) => str_contains(strtolower($r->dept_name ?? ''), 'digital') || str_contains(strtolower($r->dept_name ?? ''), 'dm') || str_contains(strtolower($r->dept_name ?? ''), 'marketing'));

            $designCommittedPosters = $designPcr ? (int) $designPcr->poster_count : 0;
            $designCommittedVideos  = $designPcr ? (int) $designPcr->video_count  : 0;
            $dmCommittedPosters     = $dmPcr     ? (int) $dmPcr->poster_count     : 0;
            $dmCommittedVideos      = $dmPcr     ? (int) $dmPcr->video_count      : 0;

            // Resolve main committed counts (fallback to custom form data if count report is 0)
            $mainCommittedPosters = $designCommittedPosters ?: ($dmCommittedPosters ?: $committedPostersFromForm);
            $mainCommittedVideos  = $designCommittedVideos  ?: ($dmCommittedVideos  ?: $committedVideosFromForm);

            // Both Design and DM teams get the same committed deliverables count for the project
            $designCommittedPosters = $mainCommittedPosters;
            $designCommittedVideos  = $mainCommittedVideos;
            $dmCommittedPosters     = $mainCommittedPosters;
            $dmCommittedVideos      = $mainCommittedVideos;

            $committedPosters = $mainCommittedPosters;
            $committedVideos  = $mainCommittedVideos;

            // Timesheet completions: split by design vs dm
            $tsSets = $timesheetSums->get($piId, collect());

            $designCompletedPosters = 0;
            $designCompletedVideos  = 0;
            $designPersonsList      = [];

            $dmCompletedPosters = 0;
            $dmCompletedVideos  = 0;
            $dmPersonsList      = [];

            foreach ($tsSets as $ts) {
                $tsDeptLower = strtolower($ts->dept_name ?? '');
                $tsPersons = array_filter(array_map('trim', explode(',', $ts->persons ?? '')));

                if (str_contains($tsDeptLower, 'design')) {
                    $designCompletedPosters += (int) $ts->completed_posters;
                    $designCompletedVideos  += (int) $ts->completed_videos;
                    $designPersonsList = array_merge($designPersonsList, $tsPersons);
                } elseif (str_contains($tsDeptLower, 'digital') || str_contains($tsDeptLower, 'dm') || str_contains($tsDeptLower, 'marketing')) {
                    $dmCompletedPosters += (int) $ts->completed_posters;
                    $dmCompletedVideos  += (int) $ts->completed_videos;
                    $dmPersonsList = array_merge($dmPersonsList, $tsPersons);
                } else {
                    // Fallback to project's department
                    $projDeptLower = strtolower($pi->department_name ?? '');
                    if (str_contains($projDeptLower, 'design')) {
                        $designCompletedPosters += (int) $ts->completed_posters;
                        $designCompletedVideos  += (int) $ts->completed_videos;
                        $designPersonsList = array_merge($designPersonsList, $tsPersons);
                    } elseif (str_contains($projDeptLower, 'digital') || str_contains($projDeptLower, 'dm') || str_contains($projDeptLower, 'marketing')) {
                        $dmCompletedPosters += (int) $ts->completed_posters;
                        $dmCompletedVideos  += (int) $ts->completed_videos;
                        $dmPersonsList = array_merge($dmPersonsList, $tsPersons);
                    } else {
                        // Default to Design
                        $designCompletedPosters += (int) $ts->completed_posters;
                        $designCompletedVideos  += (int) $ts->completed_videos;
                        $designPersonsList = array_merge($designPersonsList, $tsPersons);
                    }
                }
            }

            $designPersons = !empty($designPersonsList) ? implode(', ', array_unique($designPersonsList)) : '-';
            $dmPersons     = !empty($dmPersonsList)     ? implode(', ', array_unique($dmPersonsList))     : '-';

            // Pending = Committed − Done (from timesheets), clamped to 0
            $designPendingPosters = max(0, $designCommittedPosters - $designCompletedPosters);
            $designPendingVideos  = max(0, $designCommittedVideos  - $designCompletedVideos);
            $dmPendingPosters     = max(0, $dmCommittedPosters     - $dmCompletedPosters);
            $dmPendingVideos      = max(0, $dmCommittedVideos      - $dmCompletedVideos);

            // Allocated persons fallback using project_allocated_employee_user_ids and project_allocated_tl_user_ids
            $designAllocatedNames = [];
            $dmAllocatedNames     = [];

            $allocatedEmployeeIds = is_array($pi->project_allocated_employee_user_ids)
                ? $pi->project_allocated_employee_user_ids
                : (json_decode($pi->project_allocated_employee_user_ids ?? '[]', true) ?? []);
            $allocatedTlIds       = is_array($pi->project_allocated_tl_user_ids)
                ? $pi->project_allocated_tl_user_ids
                : (json_decode($pi->project_allocated_tl_user_ids ?? '[]', true) ?? []);

            if (!is_array($allocatedEmployeeIds)) {
                $allocatedEmployeeIds = [];
            }
            if (!is_array($allocatedTlIds)) {
                $allocatedTlIds = [];
            }

            $allocatedUserIds = array_unique(array_filter(array_merge($allocatedEmployeeIds, $allocatedTlIds), fn($u) => is_numeric($u)));

            foreach ($allocatedUserIds as $uId) {
                $userDept = $usersWithDept->get($uId);
                if ($userDept) {
                    $uName = $userDept->name;
                    $uDeptLower = strtolower($userDept->dept_name ?? '');

                    if (str_contains($uDeptLower, 'design')) {
                        $designAllocatedNames[] = $uName;
                    } elseif (str_contains($uDeptLower, 'digital') || str_contains($uDeptLower, 'dm') || str_contains($uDeptLower, 'marketing')) {
                        $dmAllocatedNames[] = $uName;
                    } else {
                        // Fallback to project's department if user's department doesn't match Design/DM
                        $projDeptLower = strtolower($pi->department_name ?? '');
                        if (str_contains($projDeptLower, 'design')) {
                            $designAllocatedNames[] = $uName;
                        } elseif (str_contains($projDeptLower, 'digital') || str_contains($projDeptLower, 'dm') || str_contains($projDeptLower, 'marketing')) {
                            $dmAllocatedNames[] = $uName;
                        } else {
                            $designAllocatedNames[] = $uName;
                        }
                    }
                }
            }

            if ($designPersons === '-') {
                $designPersons = !empty($designAllocatedNames) ? implode(', ', array_unique($designAllocatedNames)) : '-';
            }
            if ($dmPersons === '-') {
                $dmPersons = !empty($dmAllocatedNames) ? implode(', ', array_unique($dmAllocatedNames)) : '-';
            }

            // Fallback to tl_employee_allocations if still '-'
            if ($designPersons === '-' && !empty($pi->tl_employee_allocations)) {
                try {
                    $allocs = is_array($pi->tl_employee_allocations)
                        ? $pi->tl_employee_allocations
                        : (json_decode($pi->tl_employee_allocations, true) ?? []);
                    if (is_array($allocs)) {
                        $names = collect($allocs)->map(function ($item) {
                            if (is_array($item)) {
                                $n = $item['name'] ?? null;
                                if (is_array($n)) {
                                    return implode(', ', array_filter(array_map('strval', $n)));
                                }
                                return is_scalar($n) ? (string) $n : null;
                            }
                            return is_scalar($item) ? (string) $item : null;
                        })->filter()->values()->implode(', ');
                        if ($names) {
                            $designPersons = $names;
                        }
                    }
                } catch (\Exception $e) {}
            }

            $completedPosters = $designCompletedPosters + $dmCompletedPosters;
            $completedVideos  = $designCompletedVideos + $dmCompletedVideos;
            $pendingPosters   = max(0, $committedPosters - $completedPosters);
            $pendingVideos    = max(0, $committedVideos - $completedVideos);

            // Status calculation
            $totalCommitted  = $committedPosters + $committedVideos;
            $totalCompleted  = $completedPosters + $completedVideos;
            $deliveryDate    = $pi->project_delivery_date ?? $endDate;

            $computedStatus = 'pending';
            if ($totalCommitted > 0 && $totalCompleted >= $totalCommitted) {
                $computedStatus = 'completed';
            } elseif ($deliveryDate && $deliveryDate < $today) {
                $computedStatus = 'overdue';
            }

            // Apply status filter
            if ($status && $computedStatus !== $status) {
                return null;
            }

            $accountName = trim(($pi->company_name ?? '') ?: (trim(($pi->contact_name ?? '') . ' ' . ($pi->last_name ?? ''))));

            return [
                'pi_id'                    => $piId,
                'lead_id'                  => $pi->lead_id,
                'month'                    => $monthLabel ?? '-',
                'account_name'             => $accountName ?: 'N/A',
                'product_name'             => $pi->product_name ?? '-',
                'start_date'               => $startDate,
                'end_date'                 => $endDate,
                'delivery_date'            => $pi->project_delivery_date,
                'tenure'                   => $tenure,
                'committed_posters'        => $committedPosters,
                'committed_videos'         => $committedVideos,
                'completed_posters'        => $completedPosters,
                'pending_posters'          => $pendingPosters,
                'completed_videos'         => $completedVideos,
                'pending_videos'           => $pendingVideos,
                'design_completed_posters' => $designCompletedPosters,
                'design_pending_posters'   => $designPendingPosters,
                'design_completed_videos'  => $designCompletedVideos,
                'design_pending_videos'    => $designPendingVideos,
                'design_persons'           => $designPersons,
                'dm_completed_posters'     => $dmCompletedPosters,
                'dm_pending_posters'       => $dmPendingPosters,
                'dm_completed_videos'      => $dmCompletedVideos,
                'dm_pending_videos'        => $dmPendingVideos,
                'dm_persons'               => $dmPersons,
                'status'                   => $computedStatus,
                'department_name'          => $pi->department_name ?? '-',
            ];
        })->filter()->values();

        return $rows;
    }

    public function salesComparison(Request $request): View
    {
        $companyId = $this->visibility->companyIdFor() ?: 1;

        $periodType = $request->query('period_type', 'month');
        $scope = $request->query('scope', 'all_branches');

        $branches = Branch::where('company_id', $companyId)->orderBy('name')->get();

        $selectedBranchId = $request->query('branch_id');
        if (!$selectedBranchId) {
            $selectedBranchId = auth()->user()->branch_id ?: ($branches->first()?->id ?? null);
        }

        $selectedMonth = $request->query('month', date('Y-m'));
        $currentQuarter = date('Y') . '-Q' . ceil(date('m') / 3);
        $selectedQuarter = $request->query('quarter', $currentQuarter);
        $selectedYear = $request->query('year', date('Y'));

        $periodVal = $selectedMonth;
        if ($periodType === 'quarter') {
            $periodVal = $selectedQuarter;
        } elseif ($periodType === 'year') {
            $periodVal = $selectedYear;
        }

        $periodDetails = $this->resolvePeriodDetails($periodType, $periodVal);
        $start = $periodDetails['start'];
        $end = $periodDetails['end'];
        $targetMonths = $periodDetails['months'];

        $comparisonData = [];

        $salesDeptIds = Department::where('company_id', $companyId)
            ->whereRaw('LOWER(name) LIKE ?', ['%Sales%'])
            ->pluck('id');

        $targetRoleBaseNames = [
            'branch_admin',
            'branch_manager',
            'cheif_operating_officer',
            'chief_business_officer'
        ];

        if ($scope === 'all_branches') {
            foreach ($branches as $branch) {
                $target = (float) \App\Models\SalesTarget::where('branch_id', $branch->id)
                    ->whereIn('target_month', $targetMonths)
                    ->sum('target_amount');

                $actual = (float) \App\Models\LeadProductPayment::join('leads', 'leads.id', '=', 'lead_product_payments.lead_id')
                    ->where('leads.branch_id', $branch->id)
                    ->whereBetween('lead_product_payments.payment_date', [$start, $end])
                    ->sum('lead_product_payments.amount');

                $comparisonData[] = [
                    'label' => $branch->name,
                    'target' => $target,
                    'actual' => $actual,
                    'difference' => $actual - $target,
                ];
            }
        } elseif ($scope === 'particular_branch') {
            $users = User::where('company_id', $companyId)
                ->where('is_active', true)
                ->where(function($q) use ($selectedBranchId) {
                    $q->where('branch_id', $selectedBranchId)
                      ->orWhereHas('branches', fn($bq) => $bq->where('branches.id', $selectedBranchId));
                })
                ->where(function($query) use ($salesDeptIds, $companyId, $targetRoleBaseNames) {
                    $query->whereHas('roles', fn($q) => $q->whereIn('department_id', $salesDeptIds));
                    foreach ($targetRoleBaseNames as $baseRole) {
                        $tenantRole = \App\Models\Role::tenantRoleName($baseRole, $companyId);
                        $query->orWhereHas('roles', fn($q) => $q->where('name', $baseRole)->orWhere('name', $tenantRole));
                    }
                })
                ->get();

            foreach ($users as $user) {
                $target = (float) \App\Models\SalesTarget::where('user_id', $user->id)
                    ->where('branch_id', $selectedBranchId)
                    ->whereIn('target_month', $targetMonths)
                    ->sum('target_amount');

                $actual = (float) \App\Models\LeadProductPayment::join('leads', 'leads.id', '=', 'lead_product_payments.lead_id')
                    ->where('leads.assigned_to', $user->id)
                    ->where('leads.branch_id', $selectedBranchId)
                    ->whereBetween('lead_product_payments.payment_date', [$start, $end])
                    ->sum('lead_product_payments.amount');

                $comparisonData[] = [
                    'label' => $user->name,
                    'target' => $target,
                    'actual' => $actual,
                    'difference' => $actual - $target,
                ];
            }
        } else {
            $users = User::where('company_id', $companyId)
                ->where('is_active', true)
                ->where(function($query) use ($salesDeptIds, $companyId, $targetRoleBaseNames) {
                    $query->whereHas('roles', fn($q) => $q->whereIn('department_id', $salesDeptIds));
                    foreach ($targetRoleBaseNames as $baseRole) {
                        $tenantRole = \App\Models\Role::tenantRoleName($baseRole, $companyId);
                        $query->orWhereHas('roles', fn($q) => $q->where('name', $baseRole)->orWhere('name', $tenantRole));
                    }
                })
                ->get();

            foreach ($users as $user) {
                $target = (float) \App\Models\SalesTarget::where('user_id', $user->id)
                    ->whereIn('target_month', $targetMonths)
                    ->sum('target_amount');

                $actual = (float) \App\Models\LeadProductPayment::join('leads', 'leads.id', '=', 'lead_product_payments.lead_id')
                    ->where('leads.assigned_to', $user->id)
                    ->whereBetween('lead_product_payments.payment_date', [$start, $end])
                    ->sum('lead_product_payments.amount');

                $comparisonData[] = [
                    'label' => $user->name,
                    'target' => $target,
                    'actual' => $actual,
                    'difference' => $actual - $target,
                ];
            }
        }

        usort($comparisonData, fn($a, $b) => $b['difference'] <=> $a['difference']);

        return view('pages.reports.crm.sales-comparison', compact(
            'periodType',
            'scope',
            'branches',
            'selectedBranchId',
            'selectedMonth',
            'selectedQuarter',
            'selectedYear',
            'comparisonData'
        ));
    }

    public function exportSalesComparison(Request $request): Response
    {
        $companyId = $this->visibility->companyIdFor() ?: 1;

        $periodType = $request->query('period_type', 'month');
        $scope = $request->query('scope', 'all_branches');

        $branches = Branch::where('company_id', $companyId)->orderBy('name')->get();

        $selectedBranchId = $request->query('branch_id');
        if (!$selectedBranchId) {
            $selectedBranchId = auth()->user()->branch_id ?: ($branches->first()?->id ?? null);
        }

        $selectedMonth = $request->query('month', date('Y-m'));
        $currentQuarter = date('Y') . '-Q' . ceil(date('m') / 3);
        $selectedQuarter = $request->query('quarter', $currentQuarter);
        $selectedYear = $request->query('year', date('Y'));

        $periodVal = $selectedMonth;
        if ($periodType === 'quarter') {
            $periodVal = $selectedQuarter;
        } elseif ($periodType === 'year') {
            $periodVal = $selectedYear;
        }

        $periodDetails = $this->resolvePeriodDetails($periodType, $periodVal);
        $start = $periodDetails['start'];
        $end = $periodDetails['end'];
        $targetMonths = $periodDetails['months'];

        $comparisonData = [];

        $salesDeptIds = Department::where('company_id', $companyId)
            ->whereRaw('LOWER(name) LIKE ?', ['%Sales%'])
            ->pluck('id');

        $targetRoleBaseNames = [
            'branch_admin',
            'branch_manager',
            'cheif_operating_officer',
            'chief_business_officer'
        ];

        if ($scope === 'all_branches') {
            foreach ($branches as $branch) {
                $target = (float) \App\Models\SalesTarget::where('branch_id', $branch->id)
                    ->whereIn('target_month', $targetMonths)
                    ->sum('target_amount');

                $actual = (float) \App\Models\LeadProductPayment::join('leads', 'leads.id', '=', 'lead_product_payments.lead_id')
                    ->where('leads.branch_id', $branch->id)
                    ->whereBetween('lead_product_payments.payment_date', [$start, $end])
                    ->sum('lead_product_payments.amount');

                $comparisonData[] = [
                    'Label' => $branch->name,
                    'Target' => $target,
                    'Actual' => $actual,
                    'Difference' => $actual - $target,
                ];
            }
        } elseif ($scope === 'particular_branch') {
            $users = User::where('company_id', $companyId)
                ->where('is_active', true)
                ->where(function($q) use ($selectedBranchId) {
                    $q->where('branch_id', $selectedBranchId)
                      ->orWhereHas('branches', fn($bq) => $bq->where('branches.id', $selectedBranchId));
                })
                ->where(function($query) use ($salesDeptIds, $companyId, $targetRoleBaseNames) {
                    $query->whereHas('roles', fn($q) => $q->whereIn('department_id', $salesDeptIds));
                    foreach ($targetRoleBaseNames as $baseRole) {
                        $tenantRole = \App\Models\Role::tenantRoleName($baseRole, $companyId);
                        $query->orWhereHas('roles', fn($q) => $q->where('name', $baseRole)->orWhere('name', $tenantRole));
                    }
                })
                ->get();

            foreach ($users as $user) {
                $target = (float) \App\Models\SalesTarget::where('user_id', $user->id)
                    ->where('branch_id', $selectedBranchId)
                    ->whereIn('target_month', $targetMonths)
                    ->sum('target_amount');

                $actual = (float) \App\Models\LeadProductPayment::join('leads', 'leads.id', '=', 'lead_product_payments.lead_id')
                    ->where('leads.assigned_to', $user->id)
                    ->where('leads.branch_id', $selectedBranchId)
                    ->whereBetween('lead_product_payments.payment_date', [$start, $end])
                    ->sum('lead_product_payments.amount');

                $comparisonData[] = [
                    'Label' => $user->name,
                    'Target' => $target,
                    'Actual' => $actual,
                    'Difference' => $actual - $target,
                ];
            }
        } else {
            $users = User::where('company_id', $companyId)
                ->where('is_active', true)
                ->where(function($query) use ($salesDeptIds, $companyId, $targetRoleBaseNames) {
                    $query->whereHas('roles', fn($q) => $q->whereIn('department_id', $salesDeptIds));
                    foreach ($targetRoleBaseNames as $baseRole) {
                        $tenantRole = \App\Models\Role::tenantRoleName($baseRole, $companyId);
                        $query->orWhereHas('roles', fn($q) => $q->where('name', $baseRole)->orWhere('name', $tenantRole));
                    }
                })
                ->get();

            foreach ($users as $user) {
                $target = (float) \App\Models\SalesTarget::where('user_id', $user->id)
                    ->whereIn('target_month', $targetMonths)
                    ->sum('target_amount');

                $actual = (float) \App\Models\LeadProductPayment::join('leads', 'leads.id', '=', 'lead_product_payments.lead_id')
                    ->where('leads.assigned_to', $user->id)
                    ->whereBetween('lead_product_payments.payment_date', [$start, $end])
                    ->sum('lead_product_payments.amount');

                $comparisonData[] = [
                    'Label' => $user->name,
                    'Target' => $target,
                    'Actual' => $actual,
                    'Difference' => $actual - $target,
                ];
            }
        }

        usort($comparisonData, fn($a, $b) => $b['Difference'] <=> $a['Difference']);

        $html = view('pages.reports.crm.sales-comparison-export', [
            'rows' => $comparisonData,
            'periodType' => $periodType,
            'periodValue' => $periodVal,
            'scope' => $scope,
        ])->render();

        $fileName = 'crm_sales_comparison_' . now()->format('Y_m_d_His') . '.xls';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }


    private function resolvePeriodDetails(string $periodType, string $periodValue): array
    {
        $start = null;
        $end = null;
        $months = [];

        if ($periodType === 'month') {
            $carbon = Carbon::parse($periodValue . '-01');
            $start = $carbon->copy()->startOfMonth();
            $end = $carbon->copy()->endOfMonth();
            $months[] = $periodValue;
        } elseif ($periodType === 'quarter') {
            [$year, $q] = explode('-Q', $periodValue);
            $q = (int) $q;
            $monthStart = ($q - 1) * 3 + 1;
            
            $start = Carbon::create($year, $monthStart, 1)->startOfDay();
            $end = $start->copy()->addMonths(2)->endOfMonth();
            
            for ($i = 0; $i < 3; $i++) {
                $months[] = $start->copy()->addMonths($i)->format('Y-m');
            }
        } elseif ($periodType === 'year') {
            $start = Carbon::create((int) $periodValue, 1, 1)->startOfDay();
            $end = Carbon::create((int) $periodValue, 12, 31)->endOfDay();
            
            for ($i = 1; $i <= 12; $i++) {
                $months[] = sprintf('%04d-%02d', (int) $periodValue, $i);
            }
        }

        return [
            'start' => $start,
            'end' => $end,
            'months' => $months
        ];
    }

    public function outstandingReport(Request $request): View
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate = now()->endOfMonth()->toDateString();

        $this->resolveQuickDate($request, $defaultFromDate, $defaultToDate);

        $query = $this->buildOutstandingQuery($request);

        $analyticsQuery = clone $query;
        $analyticsRows = $analyticsQuery->get();

        $totalLeads = $analyticsRows->count();
        $totalDealValue = (float) $analyticsRows->sum('total_deal_value');
        $totalReceivedValue = (float) $analyticsRows->sum('total_paid_value');
        $totalOutstandingValue = (float) $analyticsRows->sum('outstanding_balance');

        $summary = [
            'total_leads'             => $totalLeads,
            'total_deal_value'        => $totalDealValue,
            'total_received_value'    => $totalReceivedValue,
            'total_outstanding_value' => $totalOutstandingValue,
        ];

        $analytics = $this->buildOutstandingAnalytics($analyticsRows);

        $perPage = (int) $request->input('per_page', 20);
        if ($perPage < 1 || $perPage > 200) {
            $perPage = 20;
        }
        $reportRows = (clone $query)->paginate($perPage)->withQueryString();

        $companyId = $this->visibility->companyIdFor();
        $branchesQuery = Branch::query()->orderBy('name');
        if ($companyId) {
            $branchesQuery->where('company_id', $companyId);
        }
        $branches = $branchesQuery->get(['id', 'name']);

        $users = $this->visibility->visibleAssignableUsers();

        $productOptions = Product::query()->orderBy('package_name');
        $this->visibility->applyProductVisibility($productOptions);
        $products = $productOptions->get(['id', 'package_name', 'product_name']);

        $filterPanelOpen =
            $request->filled('branch_id')
            || $request->filled('assigned_to')
            || $request->filled('payment_status')
            || $request->filled('product_id')
            || $request->filled('search')
            || ($request->filled('quick_date') && $request->quick_date !== 'month')
            || ($request->filled('date_from') && $request->date_from !== $defaultFromDate)
            || ($request->filled('date_to') && $request->date_to !== $defaultToDate);

        return view('pages.reports.crm.outstanding', compact(
            'reportRows',
            'summary',
            'analytics',
            'branches',
            'users',
            'products',
            'filterPanelOpen',
            'defaultFromDate',
            'defaultToDate'
        ));
    }

    public function exportOutstandingReport(Request $request): Response
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate = now()->endOfMonth()->toDateString();

        $this->resolveQuickDate($request, $defaultFromDate, $defaultToDate);

        $rows = $this->buildOutstandingQuery($request)->get()->map(function ($row) {
            $dealValue = (float) ($row->total_deal_value ?? 0);
            $paidValue = (float) ($row->total_paid_value ?? 0);
            $outstanding = (float) ($row->outstanding_balance ?? max(0, $dealValue - $paidValue));

            $statusText = 'Unpaid';
            if ($dealValue > 0 && $paidValue >= $dealValue) {
                $statusText = 'Cleared';
            } elseif ($paidValue > 0) {
                $statusText = 'Partially Paid';
            }

            return [
                'Lead ID'             => 'LD-' . str_pad((string) $row->lead_id, 4, '0', STR_PAD_LEFT),
                'Company Name'        => $row->company_name ?: '-',
                'Customer / Contact'  => $row->contact_name ?: '-',
                'Mobile Number'       => $row->mobile_number ?: '-',
                'Email'               => $row->email ?: '-',
                'Branch'              => $row->branch_name ?: '-',
                'Assigned Employee'   => $row->assigned_to_name ?: '-',
                'Products'            => $row->product_names ?: '-',
                'Total Products'      => (int) ($row->total_products_count ?? 0),
                'Total Deal Value'    => number_format($dealValue, 2, '.', ''),
                'Amount Received'     => number_format($paidValue, 2, '.', ''),
                'Outstanding Balance' => number_format($outstanding, 2, '.', ''),
                'Payment Status'      => $statusText,
                'Lead Date'           => $row->lead_date ? Carbon::parse($row->lead_date)->format('d-m-Y') : ($row->lead_created_at ? Carbon::parse($row->lead_created_at)->format('d-m-Y') : '-'),
                'Last Payment Date'   => $row->last_payment_date ? Carbon::parse($row->last_payment_date)->format('d-m-Y') : '-',
            ];
        });

        $html = view('pages.reports.crm.outstanding-export', [
            'rows'             => $rows,
            'selectedFromDate' => $request->input('date_from', $defaultFromDate),
            'selectedToDate'   => $request->input('date_to', $defaultToDate),
        ])->render();

        $fileName = 'crm_lead_outstanding_report_' . now()->format('Y_m_d_His') . '.xls';

        return response($html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    public function previewOutstandingReport(Request $request): Response
    {
        $defaultFromDate = now()->startOfMonth()->toDateString();
        $defaultToDate = now()->endOfMonth()->toDateString();

        $this->resolveQuickDate($request, $defaultFromDate, $defaultToDate);

        $rows = $this->buildOutstandingQuery($request)->get();
        $totalDealValue = (float) $rows->sum('total_deal_value');
        $totalPaidValue = (float) $rows->sum('total_paid_value');
        $totalOutstandingValue = (float) $rows->sum('outstanding_balance');

        $html = view('pages.reports.crm.outstanding-preview', [
            'rows'                  => $rows,
            'totalDealValue'        => $totalDealValue,
            'totalPaidValue'        => $totalPaidValue,
            'totalOutstandingValue' => $totalOutstandingValue,
            'fromDate'              => $request->input('date_from'),
            'toDate'                => $request->input('date_to'),
            'paymentStatus'         => $request->input('payment_status', 'outstanding'),
            'company'               => auth()->user()?->company,
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    private function buildOutstandingQuery(Request $request)
    {
        $convertedStatusIds = LeadProduct::convertedStatusIds();
        $applyConvertedFilter = static function ($q) use ($convertedStatusIds): void {
            $q->where(function ($sub) use ($convertedStatusIds) {
                $sub->whereIn(DB::raw("LOWER(TRIM(COALESCE(lead_products.product_status, '')))"), ['converted', 'won']);
                if (!empty($convertedStatusIds)) {
                    $sub->orWhereIn('lead_products.lead_status_id', $convertedStatusIds);
                }
            });
        };

        $productTotalsSubquery = DB::table('lead_products')
            ->leftJoin('products', 'products.id', '=', 'lead_products.product_id')
            ->whereNull('lead_products.deleted_at')
            ->tap($applyConvertedFilter)
            ->select([
                'lead_products.lead_id',
                DB::raw('COUNT(lead_products.id) as total_products_count'),
                DB::raw('GROUP_CONCAT(DISTINCT COALESCE(lead_products.product_name, products.package_name, products.product_name) SEPARATOR ", ") as product_names'),
                DB::raw('SUM(COALESCE(lead_products.total_price, 0)) as total_deal_value'),
                DB::raw('SUM(COALESCE((
                    SELECT SUM(p.amount) FROM lead_product_payments p WHERE p.lead_product_id = lead_products.id
                ), lead_products.amount_paid, 0)) as total_paid_value'),
            ])
            ->groupBy('lead_products.lead_id');

        $lastPaymentSubquery = DB::table('lead_product_payments')
            ->select([
                'lead_id',
                DB::raw('MAX(payment_date) as last_payment_date'),
                DB::raw('COUNT(id) as payment_count')
            ])
            ->groupBy('lead_id');

        $query = Lead::query()
            ->joinSub($productTotalsSubquery, 'product_totals', function ($join) {
                $join->on('product_totals.lead_id', '=', 'leads.id');
            })
            ->leftJoinSub($lastPaymentSubquery, 'payment_info', function ($join) {
                $join->on('payment_info.lead_id', '=', 'leads.id');
            })
            ->leftJoin('branches', 'branches.id', '=', 'leads.branch_id')
            ->leftJoin('users as assigned_users', 'assigned_users.id', '=', 'leads.assigned_to')
            ->select([
                'leads.id as lead_id',
                'leads.company_name',
                'leads.contact_name',
                'leads.mobile_number',
                'leads.email',
                'leads.lead_date',
                'leads.created_at as lead_created_at',
                'branches.id as branch_id',
                'branches.name as branch_name',
                'assigned_users.id as assigned_to_id',
                'assigned_users.name as assigned_to_name',
                'product_totals.total_products_count',
                'product_totals.product_names',
                'product_totals.total_deal_value',
                'product_totals.total_paid_value',
                DB::raw('GREATEST(0, COALESCE(product_totals.total_deal_value, 0) - COALESCE(product_totals.total_paid_value, 0)) as outstanding_balance'),
                'payment_info.last_payment_date',
                'payment_info.payment_count',
            ])
            ->orderByDesc(DB::raw('GREATEST(0, COALESCE(product_totals.total_deal_value, 0) - COALESCE(product_totals.total_paid_value, 0))'))
            ->orderByDesc('leads.id');

        $companyId = $this->visibility->companyIdFor();
        $visibleUserIds = $this->visibility->visibleUserIds();

        if ($companyId) {
            $query->where('leads.company_id', $companyId);
        }

        if ($visibleUserIds !== null) {
            $query->whereIn('leads.assigned_to', $visibleUserIds);
        }

        if ($request->filled('branch_id')) {
            $query->where('leads.branch_id', $request->branch_id);
        }

        if ($request->filled('assigned_to')) {
            $query->where('leads.assigned_to', $request->assigned_to);
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('leads.company_name', 'like', "%{$s}%")
                    ->orWhere('leads.contact_name', 'like', "%{$s}%")
                    ->orWhere('leads.mobile_number', 'like', "%{$s}%")
                    ->orWhere('leads.email', 'like', "%{$s}%")
                    ->orWhere('product_totals.product_names', 'like', "%{$s}%");
                if (is_numeric($s)) {
                    $q->orWhere('leads.id', (int) $s);
                }
            });
        }

        $status = $request->has('payment_status')
            ? $request->input('payment_status')
            : 'outstanding';

        if (!empty($status)) {
            if ($status === 'outstanding') {
                $query->whereRaw('GREATEST(0, COALESCE(product_totals.total_deal_value, 0) - COALESCE(product_totals.total_paid_value, 0)) > 0');
            } elseif ($status === 'unpaid') {
                $query->whereRaw('COALESCE(product_totals.total_paid_value, 0) = 0 AND COALESCE(product_totals.total_deal_value, 0) > 0');
            } elseif ($status === 'partial') {
                $query->whereRaw('COALESCE(product_totals.total_paid_value, 0) > 0 AND COALESCE(product_totals.total_paid_value, 0) < COALESCE(product_totals.total_deal_value, 0)');
            } elseif ($status === 'paid') {
                $query->whereRaw('COALESCE(product_totals.total_paid_value, 0) >= COALESCE(product_totals.total_deal_value, 0) AND COALESCE(product_totals.total_deal_value, 0) > 0');
            }
        }

        if ($request->filled('product_id')) {
            $productId = (int) $request->product_id;
            $query->whereExists(function ($sub) use ($productId, $applyConvertedFilter) {
                $sub->select(DB::raw(1))
                    ->from('lead_products')
                    ->whereColumn('lead_products.lead_id', 'leads.id')
                    ->where('lead_products.product_id', $productId)
                    ->whereNull('lead_products.deleted_at')
                    ->tap($applyConvertedFilter);
            });
        }

        if ($request->filled('date_from')) {
            $query->where(function ($q) use ($request) {
                $q->whereDate('leads.lead_date', '>=', $request->date_from)
                    ->orWhere(function ($sq) use ($request) {
                        $sq->whereNull('leads.lead_date')
                            ->whereDate('leads.created_at', '>=', $request->date_from);
                    });
            });
        }

        if ($request->filled('date_to')) {
            $query->where(function ($q) use ($request) {
                $q->whereDate('leads.lead_date', '<=', $request->date_to)
                    ->orWhere(function ($sq) use ($request) {
                        $sq->whereNull('leads.lead_date')
                            ->whereDate('leads.created_at', '<=', $request->date_to);
                    });
            });
        }

        return $query;
    }

    private function buildOutstandingAnalytics($rows): array
    {
        $collection = collect($rows);

        $branchBreakdown = $collection
            ->groupBy(fn($row) => $row->branch_name ?: 'Unassigned Branch')
            ->map(function ($items, $branchName) {
                return [
                    'label'               => $branchName,
                    'total_leads'         => $items->count(),
                    'total_deal_value'    => round((float) $items->sum('total_deal_value'), 2),
                    'total_paid_value'    => round((float) $items->sum('total_paid_value'), 2),
                    'outstanding_balance' => round((float) $items->sum('outstanding_balance'), 2),
                ];
            })
            ->sortByDesc('outstanding_balance')
            ->take(8)
            ->values()
            ->all();

        $employeeBreakdown = $collection
            ->groupBy(fn($row) => $row->assigned_to_name ?: 'Unassigned')
            ->map(function ($items, $userName) {
                return [
                    'label'               => $userName,
                    'total_leads'         => $items->count(),
                    'total_deal_value'    => round((float) $items->sum('total_deal_value'), 2),
                    'total_paid_value'    => round((float) $items->sum('total_paid_value'), 2),
                    'outstanding_balance' => round((float) $items->sum('outstanding_balance'), 2),
                ];
            })
            ->sortByDesc('outstanding_balance')
            ->take(8)
            ->values()
            ->all();

        $unpaidCount = $collection->filter(fn($r) => (float)$r->total_paid_value == 0 && (float)$r->total_deal_value > 0)->count();
        $unpaidAmount = round((float) $collection->filter(fn($r) => (float)$r->total_paid_value == 0 && (float)$r->total_deal_value > 0)->sum('outstanding_balance'), 2);

        $partialCount = $collection->filter(fn($r) => (float)$r->total_paid_value > 0 && (float)$r->total_paid_value < (float)$r->total_deal_value)->count();
        $partialAmount = round((float) $collection->filter(fn($r) => (float)$r->total_paid_value > 0 && (float)$r->total_paid_value < (float)$r->total_deal_value)->sum('outstanding_balance'), 2);

        $clearedCount = $collection->filter(fn($r) => (float)$r->total_paid_value >= (float)$r->total_deal_value && (float)$r->total_deal_value > 0)->count();
        $clearedAmount = round((float) $collection->filter(fn($r) => (float)$r->total_paid_value >= (float)$r->total_deal_value && (float)$r->total_deal_value > 0)->sum('total_deal_value'), 2);

        $statusBreakdown = [
            [
                'label'  => 'Unpaid (0% Received)',
                'count'  => $unpaidCount,
                'amount' => $unpaidAmount,
                'color'  => '#ef4444',
            ],
            [
                'label'  => 'Partially Paid',
                'count'  => $partialCount,
                'amount' => $partialAmount,
                'color'  => '#f59e0b',
            ],
            [
                'label'  => 'Fully Cleared',
                'count'  => $clearedCount,
                'amount' => $clearedAmount,
                'color'  => '#10b981',
            ],
        ];

        return [
            'branches'  => $branchBreakdown,
            'employees' => $employeeBreakdown,
            'statuses'  => $statusBreakdown,
        ];
    }
}
