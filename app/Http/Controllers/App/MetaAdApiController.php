<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AdAccountMaster;
use App\Models\MetaAdSetting;
use App\Services\MetaAdInsightsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MetaAdApiController extends Controller
{
    public function __construct(private readonly MetaAdInsightsService $insightsService)
    {
    }

    /**
     * GET /api/mobile/accounts/ad-budget/spending-meta
     */
    public function spendingMeta(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeView($user);

        $companyId = $user?->company_id;
        $savedAccounts = $this->loadSavedAccounts($companyId);
        $adAccountMasters = AdAccountMaster::active()->orderBy('account_name')->get();
        $fallbackToken = $this->resolveFallbackToken($savedAccounts);
        $connectedAccounts = $this->mergeConnectedAccounts($savedAccounts, $adAccountMasters, $fallbackToken);

        $selectedAccountFilter = $this->resolveSelectedAccountFilter(
            (string) $request->query('ad_account_id', ''),
            $connectedAccounts
        );

        $datePreset = (string) $request->query('date_preset', 'this_month');
        if (! array_key_exists($datePreset, MetaAdInsightsService::DATE_PRESETS)) {
            $datePreset = 'this_month';
        }
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $level = $request->query('level') === 'account' ? 'account' : 'campaign';
        $search = trim((string) $request->query('search', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));

        $targetAccounts = $this->resolveTargetAccounts($selectedAccountFilter, $connectedAccounts, $fallbackToken);
        $isConfigured = $targetAccounts->contains(fn (array $acc) => ! empty($acc['access_token']) && ! empty($acc['ad_account_id']));

        $accountSummaries = [];
        $accountErrors = [];
        $rows = [];
        $insightsErrors = [];

        if ($isConfigured) {
            foreach ($targetAccounts as $account) {
                $actId = $account['ad_account_id'];
                $token = (string) ($account['access_token'] ?? '');
                $version = (string) ($account['graph_version'] ?? 'v20.0');
                $label = $account['account_label'] ?: $actId;

                if ($token === '') {
                    $insightsErrors[] = "{$label} ({$actId}): Missing access token.";
                    continue;
                }

                $summaryResult = $this->insightsService->fetchAccountSummary($actId, $token, $version);
                $summaryData = null;
                if ($summaryResult['success'] && is_array($summaryResult['data'])) {
                    $summaryData = $summaryResult['data'];
                    $summaryData['label'] = $account['account_label'] ?: ($summaryData['name'] ?? $actId);
                    $accountSummaries[] = $summaryData;
                } elseif (! empty($summaryResult['error'])) {
                    $accountErrors[] = "{$label}: {$summaryResult['error']}";
                }

                $insightsResult = $this->insightsService->fetchInsights($actId, $token, [
                    'graph_version' => $version,
                    'level' => $level,
                    'date_preset' => $datePreset,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ]);

                if ($insightsResult['success']) {
                    $accountDisplayName = $summaryData['name'] ?? $label;
                    $accCurrencySymbol = $summaryData['currency_symbol'] ?? '₹';
                    $accPeriodSpend = 0.0;

                    foreach ($insightsResult['rows'] as $row) {
                        $row['ad_account_id'] = $actId;
                        $row['ad_account_name'] = $accountDisplayName;
                        $row['currency_symbol'] = $accCurrencySymbol;
                        $accPeriodSpend += (float) ($row['spend'] ?? 0);
                        $rows[] = $row;
                    }

                    if ($summaryData !== null && count($accountSummaries) > 0) {
                        $lastIdx = count($accountSummaries) - 1;
                        $accountSummaries[$lastIdx]['period_spend'] = $accPeriodSpend;
                    }
                } else {
                    $insightsErrors[] = "{$label} ({$actId}): {$insightsResult['error']}";
                }
            }

            if ($search !== '') {
                $needle = Str::lower($search);
                $rows = array_values(array_filter($rows, function (array $row) use ($needle) {
                    return Str::contains(Str::lower((string) ($row['name'] ?? '')), $needle)
                        || Str::contains(Str::lower((string) ($row['id'] ?? '')), $needle)
                        || Str::contains(Str::lower((string) ($row['ad_account_name'] ?? '')), $needle)
                        || Str::contains(Str::lower((string) ($row['ad_account_id'] ?? '')), $needle);
                }));
            }

            usort($rows, fn (array $a, array $b) => ($b['spend'] ?? 0) <=> ($a['spend'] ?? 0));
        }

        $totals = $this->insightsService->computeTotals($rows);
        $totalRows = count($rows);
        $lastPage = max(1, (int) ceil($totalRows / $perPage));
        $paginatedRows = array_slice($rows, ($page - 1) * $perPage, $perPage);

        $currencies = collect($accountSummaries)->pluck('currency')->filter()->unique()->values();
        $currency = $currencies->count() === 1 ? (string) $currencies->first() : 'INR';
        $currencySymbol = MetaAdInsightsService::currencySymbol($currency);

        return response()->json([
            'status' => true,
            'data' => [
                'is_configured' => $isConfigured,
                'can_edit' => (bool) $user?->can('accounts_ad_budget.edit'),
                'selected_account_filter' => $selectedAccountFilter,
                'date_preset' => $datePreset,
                'date_presets' => MetaAdInsightsService::DATE_PRESETS,
                'level' => $level,
                'currency' => $currency,
                'currency_symbol' => $currencySymbol,
                'totals' => $totals,
                'account_summaries' => $accountSummaries,
                'connected_accounts' => $this->sanitizeAccountsForClient($connectedAccounts),
                'saved_accounts' => $this->sanitizeAccountsForClient($savedAccounts),
                'has_any_token' => $fallbackToken !== '',
                'rows' => $paginatedRows,
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'per_page' => $perPage,
                    'total' => $totalRows,
                    'has_more' => $page < $lastPage,
                ],
                'account_error' => ! empty($accountErrors) ? implode(' | ', $accountErrors) : null,
                'insights_error' => ! empty($insightsErrors) && empty($rows) ? implode(' | ', $insightsErrors) : null,
                'warnings' => ! empty($insightsErrors) && ! empty($rows) ? $insightsErrors : [],
            ],
        ]);
    }

    /**
     * GET /api/mobile/accounts/ad-budget/meta-payments
     */
    public function metaPayments(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeView($user);

        $companyId = $user?->company_id;
        $savedAccounts = $this->loadSavedAccounts($companyId);
        $adAccountMasters = AdAccountMaster::active()->orderBy('account_name')->get();
        $fallbackToken = $this->resolveFallbackToken($savedAccounts);
        $connectedAccounts = $this->mergeConnectedAccounts($savedAccounts, $adAccountMasters, $fallbackToken);

        $selectedAccountFilter = $this->resolveSelectedAccountFilter(
            (string) $request->query('ad_account_id', ''),
            $connectedAccounts
        );

        $datePreset = (string) $request->query('date_preset', 'this_month');
        if (! array_key_exists($datePreset, MetaAdInsightsService::DATE_PRESETS)) {
            $datePreset = 'this_month';
        }
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', 'all'));
        $viewType = trim((string) $request->query('view_type', 'payments_only'));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));

        $targetAccounts = $this->resolveTargetAccounts($selectedAccountFilter, $connectedAccounts, $fallbackToken);
        $isConfigured = $targetAccounts->contains(fn (array $acc) => ! empty($acc['access_token']) && ! empty($acc['ad_account_id']));

        $accountSummaries = [];
        $rows = [];
        $paymentErrors = [];

        if ($isConfigured) {
            foreach ($targetAccounts as $account) {
                $actId = $account['ad_account_id'];
                $token = (string) ($account['access_token'] ?? '');
                $version = (string) ($account['graph_version'] ?? 'v20.0');
                $label = $account['account_label'] ?: $actId;

                if ($token === '') {
                    $paymentErrors[] = "{$label} ({$actId}): Missing access token.";
                    continue;
                }

                $paymentResult = $this->insightsService->fetchPaymentHistory($actId, $token, [
                    'graph_version' => $version,
                    'date_preset' => $datePreset,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ]);

                if ($paymentResult['success']) {
                    $summaryData = $paymentResult['account_summary'] ?? [];
                    if (! empty($summaryData)) {
                        $summaryData['label'] = $account['account_label'] ?: ($summaryData['name'] ?? $actId);
                        $accountSummaries[] = $summaryData;
                    }

                    $accountDisplayName = $summaryData['name'] ?? $label;
                    $accCurrency = $summaryData['currency'] ?? 'INR';
                    $accCurrencySymbol = $summaryData['currency_symbol'] ?? MetaAdInsightsService::currencySymbol($accCurrency);

                    foreach ($paymentResult['rows'] as $row) {
                        $row['ad_account_id'] = $actId;
                        $row['ad_account_name'] = $accountDisplayName;
                        $row['currency_symbol'] = $row['currency_symbol'] ?: $accCurrencySymbol;
                        $rows[] = $row;
                    }
                } else {
                    $paymentErrors[] = "{$label} ({$actId}): {$paymentResult['error']}";
                }
            }

            foreach ($accountSummaries as &$accSum) {
                $accId = $accSum['id'];
                $accRows = array_filter($rows, fn (array $r) => ($r['ad_account_id'] ?? '') === $accId);

                $accFunds = collect($accRows)->where('event_type', 'funding_event_successful');
                $accCharges = collect($accRows)->where('event_type', 'ad_account_billing_charge');

                $accSum['total_funds_added'] = (float) $accFunds->sum('amount');
                $accSum['total_charges'] = (float) $accCharges->sum('amount');
                $accSum['total_paid'] = $accSum['total_funds_added'] > 0 ? $accSum['total_funds_added'] : $accSum['total_charges'];
                $accSum['funds_count'] = $accFunds->count();
                $accSum['charges_count'] = $accCharges->count();
                $accSum['payments_count'] = $accSum['funds_count'] > 0 ? $accSum['funds_count'] : $accSum['charges_count'];

                $methodSource = $accSum['funds_count'] > 0 ? $accFunds : $accCharges;
                $accSum['payment_methods'] = $methodSource
                    ->groupBy('payment_method')
                    ->map(fn ($grp) => [
                        'method' => $grp->first()['payment_method'] ?: 'Payment Method',
                        'count' => $grp->count(),
                        'total' => (float) $grp->sum('amount'),
                    ])
                    ->values()
                    ->all();
            }
            unset($accSum);

            if ($viewType === 'payments_only') {
                $hasFundsAdded = collect($rows)->contains('event_type', 'funding_event_successful');
                if ($hasFundsAdded) {
                    $rows = array_values(array_filter($rows, fn (array $r) => $r['event_type'] === 'funding_event_successful'));
                }
            }

            if ($search !== '') {
                $needle = Str::lower($search);
                $rows = array_values(array_filter($rows, function (array $row) use ($needle) {
                    return Str::contains(Str::lower((string) ($row['status_label'] ?? '')), $needle)
                        || Str::contains(Str::lower((string) ($row['actor_name'] ?? '')), $needle)
                        || Str::contains(Str::lower((string) ($row['payment_method'] ?? '')), $needle)
                        || Str::contains(Str::lower((string) ($row['transaction_id'] ?? '')), $needle)
                        || Str::contains(Str::lower((string) ($row['ad_account_name'] ?? '')), $needle)
                        || Str::contains(Str::lower((string) ($row['ad_account_id'] ?? '')), $needle);
                }));
            }

            if ($statusFilter !== 'all' && $statusFilter !== '') {
                $rows = array_values(array_filter($rows, function (array $row) use ($statusFilter) {
                    return match ($statusFilter) {
                        'funds_added' => $row['event_type'] === 'funding_event_successful',
                        'billed' => $row['event_type'] === 'ad_account_billing_charge',
                        'charges' => in_array($row['event_type'], ['ad_account_billing_charge', 'funding_event_successful'], true),
                        'declines' => in_array($row['event_type'], ['ad_account_billing_decline', 'funding_event_failed'], true),
                        'refunds' => $row['event_type'] === 'ad_account_billing_refund',
                        default => true,
                    };
                }));
            }

            usort($rows, fn (array $a, array $b) => ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0));
        }

        $totals = $this->insightsService->computePaymentTotals($rows);
        $totalRows = count($rows);
        $lastPage = max(1, (int) ceil($totalRows / $perPage));
        $paginatedRows = array_slice($rows, ($page - 1) * $perPage, $perPage);

        $currencies = collect($accountSummaries)->pluck('currency')->filter()->unique()->values();
        $currency = $currencies->count() === 1 ? (string) $currencies->first() : 'INR';
        $currencySymbol = MetaAdInsightsService::currencySymbol($currency);

        return response()->json([
            'status' => true,
            'data' => [
                'is_configured' => $isConfigured,
                'can_edit' => (bool) $user?->can('accounts_ad_budget.edit'),
                'selected_account_filter' => $selectedAccountFilter,
                'date_preset' => $datePreset,
                'date_presets' => MetaAdInsightsService::DATE_PRESETS,
                'status_filter' => $statusFilter,
                'view_type' => $viewType,
                'currency' => $currency,
                'currency_symbol' => $currencySymbol,
                'totals' => $totals,
                'account_summaries' => $accountSummaries,
                'connected_accounts' => $this->sanitizeAccountsForClient($connectedAccounts),
                'saved_accounts' => $this->sanitizeAccountsForClient($savedAccounts),
                'has_any_token' => $fallbackToken !== '',
                'rows' => $paginatedRows,
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'per_page' => $perPage,
                    'total' => $totalRows,
                    'has_more' => $page < $lastPage,
                ],
                'errors' => $paymentErrors,
            ],
        ]);
    }

    /**
     * POST /api/mobile/accounts/ad-budget/meta-settings
     */
    public function saveSettings(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('accounts_ad_budget.edit'), 403, 'Unauthorized.');

        $companyId = $user->company_id;
        $savedAccounts = $this->loadSavedAccounts($companyId);
        $fallbackToken = $this->resolveFallbackToken($savedAccounts);

        $settingId = trim((string) $request->input('setting_id', ''));
        $existing = $settingId !== ''
            ? $savedAccounts->first(fn (array $acc) => (string) $acc['id'] === $settingId)
            : null;

        $tokenRequired = ! $existing && $fallbackToken === '';

        $validated = $request->validate([
            'setting_id' => ['nullable', 'string', 'max:64'],
            'ad_account_id' => ['required', 'string', 'max:100'],
            'account_label' => ['nullable', 'string', 'max:150'],
            'access_token' => [$tokenRequired ? 'required' : 'nullable', 'string', 'max:2000'],
            'graph_version' => ['nullable', 'string', 'max:20'],
        ]);

        $normalizedAccountId = MetaAdInsightsService::normalizeAdAccountId($validated['ad_account_id']);
        $token = trim((string) ($validated['access_token'] ?? ''));
        if ($token === '') {
            $token = $existing ? (string) $existing['access_token'] : $fallbackToken;
        }

        if ($token === '') {
            return response()->json([
                'status' => false,
                'message' => 'Meta Marketing Access Token is required for this account.',
            ], 422);
        }

        $graphVersion = trim((string) ($validated['graph_version'] ?? 'v20.0')) ?: 'v20.0';
        $accountLabel = trim((string) ($validated['account_label'] ?? '')) ?: null;

        if (Schema::hasTable('meta_ad_settings')) {
            if ($existing && $existing['source'] === 'db') {
                $dbModel = MetaAdSetting::find($existing['id']);
            } else {
                $dbModel = MetaAdSetting::query()
                    ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
                    ->where('ad_account_id', $normalizedAccountId)
                    ->first();
            }

            $payload = [
                'company_id' => $companyId,
                'ad_account_id' => $normalizedAccountId,
                'account_label' => $accountLabel,
                'access_token' => $token,
                'graph_version' => $graphVersion,
                'updated_by' => $user->id,
            ];

            if ($dbModel) {
                $dbModel->update($payload);
            } else {
                MetaAdSetting::create($payload);
            }
        } else {
            $records = $this->readLocalFallbackAccounts($companyId);
            $updated = false;

            foreach ($records as &$record) {
                $matchesId = $existing && (string) ($record['id'] ?? '') === $settingId;
                $matchesAccount = MetaAdInsightsService::normalizeAdAccountId($record['ad_account_id'] ?? '') === $normalizedAccountId;
                if ($matchesId || $matchesAccount) {
                    $record['ad_account_id'] = $normalizedAccountId;
                    $record['account_label'] = $accountLabel;
                    $record['access_token'] = Crypt::encryptString($token);
                    $record['graph_version'] = $graphVersion;
                    $record['is_active'] = true;
                    $record['updated_by'] = $user->id;
                    $updated = true;
                    break;
                }
            }
            unset($record);

            if (! $updated) {
                $records[] = [
                    'id' => 'local_' . Str::random(10),
                    'company_id' => $companyId,
                    'ad_account_id' => $normalizedAccountId,
                    'account_label' => $accountLabel,
                    'access_token' => Crypt::encryptString($token),
                    'graph_version' => $graphVersion,
                    'is_active' => true,
                    'updated_by' => $user->id,
                ];
            }

            $this->writeLocalFallbackAccounts($companyId, $records);
        }

        $actionWord = $existing ? 'updated' : 'added';

        return response()->json([
            'status' => true,
            'message' => "Meta Ad Account ({$normalizedAccountId}) {$actionWord} successfully.",
        ]);
    }

    /**
     * DELETE /api/mobile/accounts/ad-budget/meta-settings/{id}
     */
    public function deleteAccount(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('accounts_ad_budget.edit'), 403, 'Unauthorized.');

        $companyId = $user->company_id;

        if (Schema::hasTable('meta_ad_settings') && is_numeric($id)) {
            $deleted = MetaAdSetting::query()
                ->where('id', (int) $id)
                ->when($companyId, fn ($q) => $q->where(function ($sub) use ($companyId) {
                    $sub->where('company_id', $companyId)->orWhereNull('company_id');
                }))
                ->delete();

            if ($deleted > 0) {
                return response()->json([
                    'status' => true,
                    'message' => 'Meta Ad Account removed successfully.',
                ]);
            }
        }

        $records = $this->readLocalFallbackAccounts($companyId);
        $filtered = array_values(array_filter($records, fn (array $r) => (string) ($r['id'] ?? '') !== $id));
        $this->writeLocalFallbackAccounts($companyId, $filtered);

        return response()->json([
            'status' => true,
            'message' => 'Meta Ad Account removed successfully.',
        ]);
    }

    private function authorizeView($user): void
    {
        $allowed = $user && (
            $user->can('accounts_ad_budget.view')
            || $user->can('accounts_ad_budget.menuview')
            || $user->can('ad_budget.menuview')
        );
        abort_unless($allowed, 403, 'Unauthorized.');
    }

    private function resolveSelectedAccountFilter(string $requested, Collection $connectedAccounts): string
    {
        $trimmed = trim($requested);
        if ($trimmed === '') {
            return $connectedAccounts->count() > 1
                ? 'all'
                : (string) ($connectedAccounts->first()['ad_account_id'] ?? '');
        }
        if ($trimmed === 'all') {
            return 'all';
        }

        return MetaAdInsightsService::normalizeAdAccountId($trimmed);
    }

    private function resolveTargetAccounts(string $selectedAccountFilter, Collection $connectedAccounts, string $fallbackToken): Collection
    {
        if ($selectedAccountFilter === 'all') {
            return $connectedAccounts;
        }
        if ($selectedAccountFilter === '') {
            return collect();
        }

        $matched = $connectedAccounts->firstWhere('ad_account_id', $selectedAccountFilter);
        if ($matched) {
            return collect([$matched]);
        }

        if ($fallbackToken !== '') {
            return collect([[
                'id' => null,
                'ad_account_id' => $selectedAccountFilter,
                'account_label' => $selectedAccountFilter,
                'graph_version' => 'v20.0',
                'access_token' => $fallbackToken,
                'masked_token' => $this->maskToken($fallbackToken),
                'source' => 'adhoc',
            ]]);
        }

        return collect();
    }

    private function sanitizeAccountsForClient(Collection $accounts): array
    {
        return $accounts->map(fn (array $acc) => [
            'id' => $acc['id'],
            'ad_account_id' => $acc['ad_account_id'],
            'account_label' => $acc['account_label'],
            'graph_version' => $acc['graph_version'] ?? 'v20.0',
            'masked_token' => $acc['masked_token'] ?? '',
            'source' => $acc['source'] ?? 'db',
        ])->values()->all();
    }

    private function loadSavedAccounts(?int $companyId): Collection
    {
        $accounts = collect();

        if (Schema::hasTable('meta_ad_settings')) {
            $dbRows = MetaAdSetting::query()
                ->when($companyId, fn ($q) => $q->where(function ($sub) use ($companyId) {
                    $sub->where('company_id', $companyId)->orWhereNull('company_id');
                }))
                ->orderBy('id')
                ->get();

            foreach ($dbRows as $row) {
                $normId = MetaAdInsightsService::normalizeAdAccountId($row->ad_account_id);
                if ($normId === '' || empty($row->access_token)) {
                    continue;
                }
                $accounts->push([
                    'id' => (string) $row->id,
                    'ad_account_id' => $normId,
                    'account_label' => $row->account_label,
                    'graph_version' => $row->graph_version ?: 'v20.0',
                    'access_token' => (string) $row->access_token,
                    'masked_token' => $this->maskToken((string) $row->access_token),
                    'source' => 'db',
                ]);
            }
        }

        if ($accounts->isEmpty()) {
            foreach ($this->readLocalFallbackAccounts($companyId) as $row) {
                try {
                    $token = ! empty($row['access_token']) ? Crypt::decryptString($row['access_token']) : '';
                } catch (\Throwable) {
                    $token = '';
                }

                $normId = MetaAdInsightsService::normalizeAdAccountId($row['ad_account_id'] ?? '');
                if ($normId === '' || $token === '') {
                    continue;
                }

                $accounts->push([
                    'id' => (string) ($row['id'] ?? $normId),
                    'ad_account_id' => $normId,
                    'account_label' => $row['account_label'] ?? null,
                    'graph_version' => $row['graph_version'] ?? 'v20.0',
                    'access_token' => $token,
                    'masked_token' => $this->maskToken($token),
                    'source' => 'local',
                ]);
            }
        }

        return $accounts->unique('ad_account_id')->values();
    }

    private function mergeConnectedAccounts(Collection $savedAccounts, Collection $adAccountMasters, string $fallbackToken): Collection
    {
        $merged = $savedAccounts->keyBy('ad_account_id');

        foreach ($adAccountMasters as $master) {
            if (empty($master->account_id)) {
                continue;
            }
            $normId = MetaAdInsightsService::normalizeAdAccountId($master->account_id);
            if ($normId === '' || $merged->has($normId)) {
                continue;
            }

            $platform = Str::lower((string) ($master->platform ?? ''));
            $isMetaPlatform = $platform === '' || Str::contains($platform, ['meta', 'facebook', 'fb', 'instagram']);
            if (! $isMetaPlatform) {
                continue;
            }

            $merged->put($normId, [
                'id' => null,
                'ad_account_id' => $normId,
                'account_label' => $master->account_name,
                'graph_version' => 'v20.0',
                'access_token' => $fallbackToken,
                'masked_token' => $this->maskToken($fallbackToken),
                'source' => 'master',
            ]);
        }

        if ($merged->isEmpty()) {
            $envAccount = MetaAdInsightsService::normalizeAdAccountId((string) config('services.facebook.ad_account_id', ''));
            if ($envAccount !== '' && $fallbackToken !== '') {
                $merged->put($envAccount, [
                    'id' => null,
                    'ad_account_id' => $envAccount,
                    'account_label' => $envAccount,
                    'graph_version' => 'v20.0',
                    'access_token' => $fallbackToken,
                    'masked_token' => $this->maskToken($fallbackToken),
                    'source' => 'env',
                ]);
            }
        }

        return $merged->values();
    }

    private function resolveFallbackToken(Collection $savedAccounts): string
    {
        $first = $savedAccounts->first(fn (array $acc) => ! empty($acc['access_token']));
        if ($first) {
            return (string) $first['access_token'];
        }

        return trim((string) config('services.facebook.access_token', ''));
    }

    private function fallbackStoragePath(?int $companyId): string
    {
        return 'private/meta_ad_settings_' . ($companyId ?: 'default') . '.json';
    }

    private function readLocalFallbackAccounts(?int $companyId): array
    {
        $path = $this->fallbackStoragePath($companyId);
        if (! Storage::exists($path)) {
            return [];
        }
        $decoded = json_decode((string) Storage::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function writeLocalFallbackAccounts(?int $companyId, array $records): void
    {
        Storage::put($this->fallbackStoragePath($companyId), json_encode(array_values($records), JSON_PRETTY_PRINT));
    }

    private function maskToken(?string $token): string
    {
        $t = trim((string) $token);
        if ($t === '') {
            return '';
        }
        if (strlen($t) <= 10) {
            return str_repeat('•', strlen($t));
        }

        return substr($t, 0, 6) . str_repeat('•', 8) . substr($t, -4);
    }
}
