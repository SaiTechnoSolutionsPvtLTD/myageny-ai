<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Models\Company;
use App\Models\Branch;
use App\Models\Permission;
use App\Models\RoleHierarchyMapping;
use App\Models\Role;
use App\Models\User;
use App\Services\DataVisibilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CompanyController extends Controller
{
    private const SALES_EXECUTIVE_MONTHLY_LIMIT = 20;

    public function index(Request $request)
    {
        $user = auth()->user();

        if (! $this->canSeeCompaniesTable($user)) {
            $company = Company::findOrFail($user->company_id);

            return redirect()->route('companies.show', $company);
        }

        $visibleCreatorIds = $this->visibleCompanyCreatorIds($user);

        $baseQuery = Company::query()
            ->when($visibleCreatorIds !== null, function ($query) use ($visibleCreatorIds) {
                $query->whereIn('created_by', $visibleCreatorIds ?: [0]);
            });

        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $monthEnd = $now->copy()->endOfMonth()->toDateString();

        $mainCompanies = (clone $baseQuery)
            ->with(['creator', 'superAdminUser'])
            ->get()
            ->each(fn (Company $company) => $company->setAttribute('is_go_only', false));

        $goCompanies = $this->fetchGoOnlyCompanies($mainCompanies, $visibleCreatorIds);

        $allCompanies = $mainCompanies
            ->concat($goCompanies)
            ->sortByDesc(fn (Company $company) => $company->created_at?->getTimestamp() ?? 0)
            ->values();

        $stats = [
            'total' => $allCompanies->count(),
            'active' => $allCompanies->where('company_status', 'active')->count(),
            'inactive' => $allCompanies->where('company_status', 'inactive')->count(),
            'current_month_renewal' => $allCompanies
                ->filter(fn (Company $company) => $company->expiry_date
                    && $company->expiry_date->toDateString() >= $monthStart
                    && $company->expiry_date->toDateString() <= $monthEnd)
                ->count(),
            'trial' => $allCompanies->filter(fn (Company $company) => $company->isTrial())->count(),
        ];

        $filteredCompanies = $allCompanies
            ->when($request->search, function (Collection $collection) use ($request) {
                $search = mb_strtolower(trim((string) $request->search));

                return $collection->filter(function (Company $company) use ($search) {
                    return str_contains(mb_strtolower((string) $company->company_name), $search)
                        || str_contains(mb_strtolower((string) $company->email), $search)
                        || str_contains(mb_strtolower((string) $company->mobile_number), $search);
                });
            })
            ->when($request->status, fn (Collection $collection) => $collection->where('company_status', $request->status))
            ->when($request->plan_type, fn (Collection $collection) => $collection->where('plan_type', $request->plan_type))
            ->when($request->renewal === 'current_month', function (Collection $collection) use ($monthStart, $monthEnd) {
                return $collection->filter(fn (Company $company) => $company->expiry_date
                    && $company->expiry_date->toDateString() >= $monthStart
                    && $company->expiry_date->toDateString() <= $monthEnd);
            })
            ->values();

        $perPage = 12;
        $currentPage = Paginator::resolveCurrentPage();
        $companies = new LengthAwarePaginator(
            $filteredCompanies->forPage($currentPage, $perPage)->values(),
            $filteredCompanies->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $monthlyQuota = $this->monthlyCreationQuotaFor($user);

        return view('pages.company.index', compact('companies', 'stats', 'monthlyQuota'));
    }

    public function create()
    {
        $this->ensureCanCreateCompany();

        $monthlyQuota = $this->monthlyCreationQuotaFor(auth()->user());
        if ($monthlyQuota['enforced'] && $monthlyQuota['remaining'] <= 0) {
            return redirect()
                ->route('companies.index')
                ->with('error', 'Monthly limit reached: Sales Executives can create a maximum of ' . self::SALES_EXECUTIVE_MONTHLY_LIMIT . ' companies per month.');
        }

        return view('pages.company.create');
    }

    public function store(StoreCompanyRequest $request)
    {
        $this->ensureCanCreateCompany();

        $monthlyQuota = $this->monthlyCreationQuotaFor(auth()->user());
        if ($monthlyQuota['enforced'] && $monthlyQuota['remaining'] <= 0) {
            return redirect()
                ->route('companies.index')
                ->with('error', 'Monthly limit reached: Sales Executives can create a maximum of ' . self::SALES_EXECUTIVE_MONTHLY_LIMIT . ' companies per month.');
        }

        $company = DB::transaction(function () use ($request) {
            $data = $request->validated();

            $planType = $data['plan_type'] ?? 'production';
            $expiryDate = $planType === 'trial'
                ? Carbon::today()->addDays(7)->toDateString()
                : $data['expiry_date'];

            $isExpired = ! empty($expiryDate) && Carbon::parse($expiryDate)->endOfDay()->isPast();
            $status = ($isExpired || ($data['company_status'] ?? '') === 'inactive') ? 'inactive' : 'active';
            $isActive = $status === 'active';

            $company = Company::create([
                'company_name' => $data['company_name'],
                'email' => $data['email'],
                'mobile_number' => $data['mobile_number'],
                'address' => $data['address'],
                'number_of_accounts' => $data['number_of_accounts'],
                'plan_type' => $planType,
                'expiry_date' => $expiryDate,
                'company_status' => $status,
                'facebook_client_id' => $data['facebook_client_id'] ?? '',
                'facebook_client_secret' => $data['facebook_client_secret'] ?? '',
                'created_by' => auth()->id(),
                'show_price_request' => $data['show_price_request'] ?? true,
                'show_production_update' => $data['show_production_update'] ?? true,
                'show_approval_history' => $data['show_approval_history'] ?? true,
                'show_cst_updates' => $data['show_cst_updates'] ?? true,
                'enabled_modules' => $data['enabled_modules'] ?? Company::defaultModules(),
            ]);

            $defaultRoles = $this->createDefaultCompanyRoles($company);
            $companyAdminRole = $defaultRoles['company_admin'];

            $superAdmin = User::create([
                'name' => $data['super_admin_name'],
                'email' => $data['super_admin_email'],
                'password' => Hash::make($data['super_admin_password']),
                'company_id' => $company->id,
                'is_active' => $isActive,
                'user_status' => $isActive ? 'active' : 'inactive',
            ]);

            $superAdmin->assignRole($companyAdminRole);

            $company->update([
                'super_admin_user_id' => $superAdmin->id,
                'super_admin_password_encrypted' => Crypt::encryptString($data['super_admin_password']),
            ]);

            Branch::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'name' => 'Default Branch',
                'code' => 'CMP' . $company->id . '-MAIN',
                'address' => $company->address,
                'email' => $company->email,
                'phone' => $company->mobile_number,
                'is_active' => $isActive,
                'is_default' => true,
            ]);

            return $company;
        });

        if ($company->isExpired() || $company->company_status === 'inactive') {
            $company->deactivateCompanyAndUsers();
        } else {
            $company->activateCompanyAndUsers();
        }

        $this->syncCompanyToGoDatabase($company, auth()->user()?->name);

        return redirect()
            ->route('companies.index')
            ->with('success', "Company <strong>{$company->company_name}</strong> created successfully.");
    }

    public function show(Company $company)
    {
        $this->ensureCompanyAccess($company);
        $company->load('creator');

        return view('pages.company.show', compact('company'));
    }

    public function showGo(int $goId)
    {
        $company = $this->findGoCompanyOrFail($goId);
        $this->ensureGoCompanyAccess($company);

        return view('pages.company.show', compact('company'));
    }

    public function edit(Company $company)
    {
        $this->ensureMainSuperAdmin();

        return view('pages.company.edit', compact('company'));
    }

    public function editGo(int $goId)
    {
        $this->ensureMainSuperAdmin();
        $company = $this->findGoCompanyOrFail($goId);

        return view('pages.company.edit', compact('company'));
    }

    public function update(UpdateCompanyRequest $request, Company $company)
    {
        $this->ensureMainSuperAdmin();

        $data = $request->validated();
        $previousEmail = $company->email;

        $wasExpired = $company->isExpired();
        $newExpiryDate = ! empty($data['expiry_date']) ? Carbon::parse($data['expiry_date']) : null;
        $isNowExpired = $newExpiryDate ? $newExpiryDate->endOfDay()->isPast() : false;

        // If the new expiry date has passed, force company_status to inactive
        if ($isNowExpired) {
            $data['company_status'] = 'inactive';
        } elseif ($wasExpired && ! $isNowExpired && $request->input('company_status') !== 'inactive') {
            // Expiry date extended to a future date from an expired company:
            // Auto-activate the company
            $data['company_status'] = 'active';
        }

        $company->update($data);

        // Sync all users, branches, and employees
        if ($company->isExpired() || $company->company_status === 'inactive') {
            $company->deactivateCompanyAndUsers();
        } else {
            $company->activateCompanyAndUsers();
        }

        $this->syncCompanyToGoDatabase($company, $company->creator?->name, $previousEmail);

        return redirect()
            ->route('companies.show', $company)
            ->with('success', "Company <strong>{$company->company_name}</strong> updated successfully.");
    }

    public function updateGo(UpdateCompanyRequest $request, int $goId)
    {
        $this->ensureMainSuperAdmin();

        $company = $this->findGoCompanyOrFail($goId);
        $data = $request->validated();

        $wasExpired = $company->isExpired();
        $newExpiryDate = ! empty($data['expiry_date']) ? Carbon::parse($data['expiry_date']) : null;
        $isNowExpired = $newExpiryDate ? $newExpiryDate->endOfDay()->isPast() : false;

        if ($isNowExpired) {
            $data['company_status'] = 'inactive';
        } elseif ($wasExpired && ! $isNowExpired && $request->input('company_status') !== 'inactive') {
            $data['company_status'] = 'active';
        }

        $goDb = DB::connection('go_myagenci');
        $payload = [
            'company_name' => $data['company_name'],
            'email' => $data['email'],
            'mobile_number' => $data['mobile_number'],
            'address' => $data['address'],
            'number_of_accounts' => $data['number_of_accounts'],
            'expiry_date' => $data['expiry_date'],
            'company_status' => $data['company_status'],
            'facebook_client_id' => $data['facebook_client_id'],
            'facebook_client_secret' => $data['facebook_client_secret'],
            'show_price_request' => (bool) ($data['show_price_request'] ?? false),
            'show_production_update' => (bool) ($data['show_production_update'] ?? false),
            'show_approval_history' => (bool) ($data['show_approval_history'] ?? false),
            'show_cst_updates' => (bool) ($data['show_cst_updates'] ?? false),
            'updated_at' => now(),
        ];

        if (Schema::connection('go_myagenci')->hasColumn('companies', 'plan_type')) {
            $payload['plan_type'] = $data['plan_type'];
        }

        $goDb->table('companies')->where('id', $goId)->update($payload);

        return redirect()
            ->route('companies.go.show', $goId)
            ->with('success', "Company <strong>{$data['company_name']}</strong> updated successfully.");
    }

    public function destroy(Company $company)
    {
        $this->ensureMainSuperAdmin();

        $companyName = $company->company_name;
        $companyEmail = $company->email;
        $company->delete();

        $this->softDeleteCompanyInGoDatabase($companyEmail);

        return redirect()
            ->route('companies.index')
            ->with('success', "Company <strong>{$companyName}</strong> deleted successfully.");
    }

    public function extendTrial(Company $company)
    {
        $this->ensureCanExtendTrial($company);

        $baseDate = ($company->expiry_date && ! $company->isExpired())
            ? $company->expiry_date->copy()
            : Carbon::today();

        $newExpiryDate = $baseDate->addDays(7);

        $company->update([
            'expiry_date' => $newExpiryDate->toDateString(),
            'company_status' => 'active',
        ]);

        $company->activateCompanyAndUsers();
        $company->loadMissing('creator');
        $this->syncCompanyToGoDatabase($company, $company->creator?->name);

        return redirect()
            ->back()
            ->with('success', "Company <strong>{$company->company_name}</strong> extended by 7 days (new expiry: {$newExpiryDate->format('d M Y')}).");
    }

    private function ensureCompanyAccess(Company $company): void
    {
        $user = auth()->user();

        if ($user->isSystemAdmin() || $user->isCompanyAdmin() || $user->isCompanyAdminRole()) {
            return;
        }

        if ((int) $user->company_id === (int) $company->id) {
            return;
        }

        $visibleCreatorIds = $this->visibleCompanyCreatorIds($user);

        if ($visibleCreatorIds !== null && in_array((int) $company->created_by, array_map('intval', $visibleCreatorIds), true)) {
            return;
        }

        abort(403);
    }

    private function canSeeCompaniesTable(User $user): bool
    {
        return $user->isSystemAdmin()
            || $user->isCompanyAdmin()
            || $user->isCompanyAdminRole()
            || $user->isBranchAdmin()
            || $user->isSalesTl()
            || $user->isSalesExecutive();
    }

    /**
     * Return user IDs whose created companies this user may view, or null for all companies.
     *
     * @return array<int, int>|null
     */
    private function visibleCompanyCreatorIds(User $user): ?array
    {
        if ($user->isSystemAdmin() || $user->isCompanyAdmin() || $user->isCompanyAdminRole()) {
            return null;
        }

        if ($user->isBranchAdmin()) {
            $ids = app(DataVisibilityService::class)->visibleUserIds($user);

            return $ids !== null ? array_values(array_unique(array_map('intval', $ids))) : [(int) $user->id];
        }

        if ($user->isSalesTl()) {
            $visibility = app(DataVisibilityService::class);

            return $visibility->descendantUserIds($user)
                ->push($user->id)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        return [(int) $user->id];
    }

    private function ensureCanCreateCompany(): void
    {
        $user = auth()->user();

        abort_unless(
            $user->isSystemAdmin()
                || $user->isCompanyAdmin()
                || $user->isCompanyAdminRole()
                || $user->isBranchAdmin()
                || $user->isSalesTl()
                || $user->isSalesExecutive()
                || $user->hasCrmPermission('companies.manage'),
            403
        );
    }

    private function ensureMainSuperAdmin(): void
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403);
    }

    /**
     * Monthly company creation quota for Sales Executives (max 20/month).
     *
     * @return array{enforced: bool, limit: int, used: int, remaining: int}
     */
    private function monthlyCreationQuotaFor(User $user): array
    {
        $enforced = $user->isSalesExecutive()
            && ! $user->isSystemAdmin()
            && ! $user->isCompanyAdmin()
            && ! $user->isCompanyAdminRole();

        if (! $enforced) {
            return [
                'enforced' => false,
                'limit' => self::SALES_EXECUTIVE_MONTHLY_LIMIT,
                'used' => 0,
                'remaining' => self::SALES_EXECUTIVE_MONTHLY_LIMIT,
            ];
        }

        $now = Carbon::now();
        $used = Company::query()
            ->where('created_by', $user->id)
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->count();

        return [
            'enforced' => true,
            'limit' => self::SALES_EXECUTIVE_MONTHLY_LIMIT,
            'used' => $used,
            'remaining' => max(0, self::SALES_EXECUTIVE_MONTHLY_LIMIT - $used),
        ];
    }

    private function ensureCanExtendTrial(Company $company): void
    {
        $user = auth()->user();

        if ($user->isSystemAdmin() || $user->isCompanyAdmin() || $user->isCompanyAdminRole() || $user->hasCrmPermission('companies.manage')) {
            return;
        }

        $visibleCreatorIds = $this->visibleCompanyCreatorIds($user);

        if ($visibleCreatorIds !== null && in_array((int) $company->created_by, array_map('intval', $visibleCreatorIds), true)) {
            return;
        }

        abort(403);
    }

    /**
     * Fetch companies that exist only in go_myagenci (not already in the main database).
     *
     * @param  array<int, int>|null  $visibleCreatorIds
     */
    private function fetchGoOnlyCompanies(Collection $mainCompanies, ?array $visibleCreatorIds): Collection
    {
        try {
            if (! Schema::connection('go_myagenci')->hasTable('companies')) {
                return collect();
            }

            $existingEmails = Company::withTrashed()
                ->whereNotNull('email')
                ->pluck('email')
                ->merge($mainCompanies->pluck('email'))
                ->filter()
                ->map(fn ($email) => mb_strtolower(trim((string) $email)))
                ->flip();

            $visibleCreatorNames = null;
            if ($visibleCreatorIds !== null) {
                $visibleCreatorNames = User::whereIn('id', $visibleCreatorIds ?: [0])
                    ->pluck('name')
                    ->filter()
                    ->map(fn ($name) => mb_strtolower(trim((string) $name)))
                    ->flip();
            }

            $goQuery = DB::connection('go_myagenci')->table('companies');
            if (Schema::connection('go_myagenci')->hasColumn('companies', 'deleted_at')) {
                $goQuery->whereNull('deleted_at');
            }
            $rows = $goQuery->get();

            return $rows
                ->filter(function ($row) use ($existingEmails, $visibleCreatorNames) {
                    $email = mb_strtolower(trim((string) ($row->email ?? '')));
                    if ($email !== '' && $existingEmails->has($email)) {
                        return false;
                    }

                    if ($visibleCreatorNames !== null) {
                        $creatorName = mb_strtolower(trim((string) ($row->created_by_name ?? '')));
                        if ($creatorName === '' || ! $visibleCreatorNames->has($creatorName)) {
                            return false;
                        }
                    }

                    return true;
                })
                ->map(fn ($row) => $this->hydrateGoCompany($row))
                ->values();
        } catch (\Throwable $e) {
            Log::warning('Failed to fetch companies from go_myagenci database', [
                'error' => $e->getMessage(),
            ]);

            return collect();
        }
    }

    /**
     * Hydrate an in-memory Company model from a go_myagenci.companies row.
     */
    private function hydrateGoCompany(object $row): Company
    {
        $enabledModules = null;
        if (isset($row->enabled_modules)) {
            if (is_string($row->enabled_modules)) {
                $decoded = json_decode($row->enabled_modules, true);
                $enabledModules = is_array($decoded) ? $decoded : null;
            } elseif (is_array($row->enabled_modules)) {
                $enabledModules = $row->enabled_modules;
            }
        }

        $company = new Company();
        $company->forceFill([
            'id' => $row->id ?? null,
            'company_name' => $row->company_name ?? '',
            'email' => $row->email ?? '',
            'mobile_number' => $row->mobile_number ?? null,
            'address' => $row->address ?? null,
            'number_of_accounts' => (int) ($row->number_of_accounts ?? 0),
            'expiry_date' => $row->expiry_date ?? null,
            'company_status' => $row->company_status ?? 'active',
            'plan_type' => $row->plan_type ?? 'production',
            'facebook_client_id' => $row->facebook_client_id ?? null,
            'facebook_client_secret' => $row->facebook_client_secret ?? null,
            'show_price_request' => $row->show_price_request ?? true,
            'show_production_update' => $row->show_production_update ?? true,
            'show_approval_history' => $row->show_approval_history ?? true,
            'show_cst_updates' => $row->show_cst_updates ?? true,
            'enabled_modules' => $enabledModules,
            'created_at' => $row->created_at ?? null,
            'updated_at' => $row->updated_at ?? null,
        ]);
        $company->setAttribute('is_go_only', true);
        $company->setAttribute('go_creator_name', $row->created_by_name ?? null);
        $company->setRelation('creator', null);
        $company->setRelation('superAdminUser', null);

        return $company;
    }

    private function findGoCompanyOrFail(int $goId): Company
    {
        $query = DB::connection('go_myagenci')
            ->table('companies')
            ->where('id', $goId);

        if (Schema::connection('go_myagenci')->hasColumn('companies', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        $row = $query->first();

        abort_if(! $row, 404);

        return $this->hydrateGoCompany($row);
    }

    /**
     * Soft-delete the mirrored company record in go_myagenci if the column exists.
     */
    private function softDeleteCompanyInGoDatabase(?string $email): void
    {
        $normalizedEmail = trim((string) $email);
        if ($normalizedEmail === '') {
            return;
        }

        try {
            if (! Schema::connection('go_myagenci')->hasTable('companies')
                || ! Schema::connection('go_myagenci')->hasColumn('companies', 'deleted_at')) {
                return;
            }

            DB::connection('go_myagenci')
                ->table('companies')
                ->where('email', $normalizedEmail)
                ->whereNull('deleted_at')
                ->update(['deleted_at' => now()]);
        } catch (\Throwable $e) {
            Log::warning('Failed to soft-delete company in go_myagenci database', [
                'email' => $normalizedEmail,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function ensureGoCompanyAccess(Company $company): void
    {
        $user = auth()->user();

        if ($user->isSystemAdmin() || $user->isCompanyAdmin() || $user->isCompanyAdminRole()) {
            return;
        }

        $visibleCreatorIds = $this->visibleCompanyCreatorIds($user);
        if ($visibleCreatorIds !== null) {
            $visibleCreatorNames = User::whereIn('id', $visibleCreatorIds ?: [0])
                ->pluck('name')
                ->filter()
                ->map(fn ($name) => mb_strtolower(trim((string) $name)))
                ->all();

            $creatorName = mb_strtolower(trim((string) ($company->go_creator_name ?? '')));
            if ($creatorName !== '' && in_array($creatorName, $visibleCreatorNames, true)) {
                return;
            }
        }

        abort(403);
    }

    /**
     * Mirror newly created or updated company details and the creator's name into the go_myagenci database.
     */
    private function syncCompanyToGoDatabase(Company $company, ?string $creatorName, ?string $previousEmail = null): void
    {
        try {
            $goDb = DB::connection('go_myagenci');

            if (! Schema::connection('go_myagenci')->hasColumn('companies', 'created_by_name')) {
                $goDb->statement('ALTER TABLE companies ADD COLUMN created_by_name VARCHAR(255) NULL AFTER super_admin_user_id');
            }

            if (! Schema::connection('go_myagenci')->hasColumn('companies', 'plan_type')) {
                $goDb->statement("ALTER TABLE companies ADD COLUMN plan_type VARCHAR(20) NOT NULL DEFAULT 'production' AFTER company_status");
            }

            $now = now();

            $payload = [
                'company_name' => $company->company_name,
                'mobile_number' => $company->mobile_number,
                'address' => $company->address,
                'number_of_accounts' => $company->number_of_accounts,
                'expiry_date' => $company->expiry_date?->format('Y-m-d'),
                'company_status' => $company->company_status,
                'plan_type' => $company->plan_type ?? 'production',
                'facebook_client_id' => $company->facebook_client_id,
                'facebook_client_secret' => $company->facebook_client_secret,
                'show_price_request' => (bool) $company->show_price_request,
                'show_production_update' => (bool) $company->show_production_update,
                'show_approval_history' => (bool) $company->show_approval_history,
                'show_cst_updates' => (bool) $company->show_cst_updates,
                'created_by_name' => $creatorName,
                'created_at' => $company->created_at ?? $now,
                'updated_at' => $company->updated_at ?? $now,
            ];

            if (Schema::connection('go_myagenci')->hasColumn('companies', 'enabled_modules')) {
                $payload['enabled_modules'] = json_encode($company->enabled_modules ?? Company::defaultModules());
            }

            $lookupEmail = $previousEmail ?: $company->email;
            $existingGo = $goDb->table('companies')->where('email', $lookupEmail)->first();

            if ($existingGo) {
                $goCompanyId = (int) $existingGo->id;
                $goDb->table('companies')
                    ->where('id', $goCompanyId)
                    ->update(array_merge($payload, ['email' => $company->email]));
            } else {
                $goDb->table('companies')->updateOrInsert(
                    ['email' => $company->email],
                    $payload
                );
                $goCompanyId = (int) $goDb->table('companies')
                    ->where('email', $company->email)
                    ->value('id');
            }

            if ($goCompanyId > 0) {
                $this->syncSuperAdminToGoDatabase($goDb, $company, $goCompanyId, $now);
            }
        } catch (\Throwable $e) {
            Log::error('Failed to sync company to go_myagenci database', [
                'company_id' => $company->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function syncSuperAdminToGoDatabase($goDb, Company $company, int $goCompanyId, Carbon $now): void
    {
        $superAdmin = $company->superAdminUser()->first();
        if (! $superAdmin || ! Schema::connection('go_myagenci')->hasTable('users')) {
            return;
        }

        $isActive = (bool) $superAdmin->is_active;
        $userPayload = [
            'company_id'  => $goCompanyId,
            'name'        => $superAdmin->name,
            'password'    => $superAdmin->password,
            'is_active'   => $isActive,
            'user_status' => $superAdmin->user_status ?: ($isActive ? 'active' : 'inactive'),
            'updated_at'  => $now,
        ];

        $existingGoUser = $goDb->table('users')->where('email', $superAdmin->email)->first();
        if ($existingGoUser) {
            $goUserId = (int) $existingGoUser->id;
            $goDb->table('users')->where('id', $goUserId)->update($userPayload);
        } else {
            $goUserId = (int) $goDb->table('users')->insertGetId(array_merge($userPayload, [
                'email'      => $superAdmin->email,
                'created_at' => $superAdmin->created_at ?? $now,
            ]));
        }

        $goDb->table('companies')
            ->where('id', $goCompanyId)
            ->update(['super_admin_user_id' => $goUserId]);

        if (Schema::connection('go_myagenci')->hasTable('branches')) {
            $hasBranch = $goDb->table('branches')->where('company_id', $goCompanyId)->exists();
            if (! $hasBranch) {
                $goDb->table('branches')->insert([
                    'company_id' => $goCompanyId,
                    'name'       => 'Default Branch',
                    'code'       => 'CMP' . $goCompanyId . '-MAIN',
                    'address'    => $company->address,
                    'email'      => $company->email,
                    'phone'      => $company->mobile_number,
                    'is_active'  => $isActive,
                    'is_default' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (! Schema::connection('go_myagenci')->hasTable('roles')
            || ! Schema::connection('go_myagenci')->hasTable('model_has_roles')) {
            return;
        }

        $mainRoles = Role::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->with(['permissions' => fn ($query) => $query->withoutGlobalScopes()])
            ->get();

        $companyAdminGoRoleId = null;
        $canSyncPermissions = Schema::connection('go_myagenci')->hasTable('permissions')
            && Schema::connection('go_myagenci')->hasTable('role_has_permissions');
        $goRoleIdByMainRoleId = [];

        if ($mainRoles->isEmpty()) {
            $roleName = 'company_' . $goCompanyId . '__company_admin';
            $goRole = $goDb->table('roles')
                ->where('company_id', $goCompanyId)
                ->where('name', $roleName)
                ->first();

            $companyAdminGoRoleId = $goRole
                ? (int) $goRole->id
                : (int) $goDb->table('roles')->insertGetId([
                    'company_id'   => $goCompanyId,
                    'name'         => $roleName,
                    'display_name' => 'Company Admin',
                    'description'  => 'Full access inside the company workspace.',
                    'guard_name'   => 'web',
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);

            if ($canSyncPermissions) {
                $fallbackPermissions = Permission::withoutGlobalScopes()->whereNull('company_id')->get();
                if ($fallbackPermissions->isEmpty()) {
                    $fallbackPermissions = Permission::ensureCrmPermissions($company->id);
                }
                $this->syncRolePermissionsToGoDatabase($goDb, $company->id, $companyAdminGoRoleId, $fallbackPermissions, $now);
            }
        } else {
            foreach ($mainRoles as $mainRole) {
                $goRoleName = str_replace(
                    'company_' . $company->id . '__',
                    'company_' . $goCompanyId . '__',
                    (string) $mainRole->name
                );
                $guardName = $mainRole->guard_name ?: 'web';

                $existingGoRole = $goDb->table('roles')
                    ->where('company_id', $goCompanyId)
                    ->where('name', $goRoleName)
                    ->first();

                if ($existingGoRole) {
                    $goRoleId = (int) $existingGoRole->id;
                    $goDb->table('roles')
                        ->where('id', $goRoleId)
                        ->update([
                            'display_name' => $mainRole->display_name,
                            'description'  => $mainRole->description,
                            'guard_name'   => $guardName,
                            'updated_at'   => $now,
                        ]);
                } else {
                    $goRoleId = (int) $goDb->table('roles')->insertGetId([
                        'company_id'   => $goCompanyId,
                        'name'         => $goRoleName,
                        'display_name' => $mainRole->display_name,
                        'description'  => $mainRole->description,
                        'guard_name'   => $guardName,
                        'created_at'   => $mainRole->created_at ?? $now,
                        'updated_at'   => $now,
                    ]);
                }

                $goRoleIdByMainRoleId[(int) $mainRole->id] = $goRoleId;

                if ($goRoleName === 'company_' . $goCompanyId . '__company_admin') {
                    $companyAdminGoRoleId = $goRoleId;
                }

                if ($canSyncPermissions) {
                    $this->syncRolePermissionsToGoDatabase($goDb, $company->id, $goRoleId, $mainRole->permissions, $now);
                }
            }

            if (Schema::connection('go_myagenci')->hasTable('role_hierarchy_mappings')) {
                $mappings = RoleHierarchyMapping::where('company_id', $company->id)->get();
                foreach ($mappings as $mapping) {
                    $childGoRoleId = $goRoleIdByMainRoleId[(int) $mapping->child_role_id] ?? null;
                    $parentGoRoleId = $goRoleIdByMainRoleId[(int) $mapping->parent_role_id] ?? null;

                    if ($childGoRoleId && $parentGoRoleId) {
                        $goDb->table('role_hierarchy_mappings')->updateOrInsert(
                            [
                                'company_id'    => $goCompanyId,
                                'child_role_id' => $childGoRoleId,
                            ],
                            [
                                'parent_role_id' => $parentGoRoleId,
                                'created_at'     => $now,
                                'updated_at'     => $now,
                            ]
                        );
                    }
                }
            }
        }

        if ($companyAdminGoRoleId) {
            $goDb->table('model_has_roles')->updateOrInsert([
                'role_id'    => $companyAdminGoRoleId,
                'model_type' => User::class,
                'model_id'   => $goUserId,
            ]);
        }
    }

    private function syncRolePermissionsToGoDatabase($goDb, int $mainCompanyId, int $goRoleId, Collection $permissions, Carbon $now): void
    {
        $goPermissionIds = collect();

        foreach ($permissions as $perm) {
            $permName = str_replace(
                'company_' . $mainCompanyId . '__',
                '',
                (string) $perm->name
            );
            $guardName = $perm->guard_name ?: 'web';

            $permId = $goDb->table('permissions')
                ->where('name', $permName)
                ->where('guard_name', $guardName)
                ->value('id');

            if (! $permId) {
                $permId = $goDb->table('permissions')->insertGetId([
                    'company_id'   => null,
                    'name'         => $permName,
                    'display_name' => $perm->display_name,
                    'module'       => $perm->module,
                    'description'  => $perm->description,
                    'guard_name'   => $guardName,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }

            $goPermissionIds->push((int) $permId);
        }

        foreach ($goPermissionIds->unique() as $permId) {
            $goDb->table('role_has_permissions')->updateOrInsert([
                'permission_id' => $permId,
                'role_id'       => $goRoleId,
            ]);
        }
    }

    /**
     * Build the default company sales structure with starter permissions.
     *
     * @return array<string, \App\Models\Role>
     */
    private function createDefaultCompanyRoles(Company $company): array
    {
        $companyPermissions = Permission::ensureCrmPermissions($company->id);

        $excludedModules = [
            'ovp_module',
            'production_approval_module',
            'facebook_integration',
            'payroll_settings',
            'design_settings',
            'cst_allocation',
            'expense_pipeline',
            'leave_hierarchy',
            'form_customization',
        ];

        $allPermissionNames = $companyPermissions->filter(function ($permission) use ($excludedModules) {
            return !in_array($permission->module, $excludedModules, true);
        })->pluck('name')->values()->all();

        $roleDefinitions = [
            'company_admin' => [
                'display_name' => 'Company Admin',
                'description' => 'Full access inside the company workspace.',
                'permissions' => $allPermissionNames,
                'parent' => null,
            ],
            'branch_admin' => [
                'display_name' => 'Branch Admin',
                'description' => 'Manages branch operations, team workflows, and HRMS records.',
                'permissions' => $allPermissionNames,
                'parent' => 'company_admin',
            ],
            'sales_manager' => [
                'display_name' => 'Sales Manager',
                'description' => 'Manages sales performance, approvals, and customer follow-up.',
                'permissions' => $this->tenantPermissionNames($company->id, [
                    'dashboard.menuview',
                    'dashboard.view',
                    'masters.menuview',
                    'masters.view',
                    'products.menuview',
                    'products.view',
                    'products.create',
                    'products.edit',
                    'products.delete',
                    'leads.menuview',
                    'leads.view',
                    'leads.create',
                    'leads.edit',
                    'leads.delete',
                    'leads.update',
                    'call_updates.menuview',
                    'call_updates.view',
                    'call_updates.create',
                    'call_updates.delete',
                    'quotations.menuview',
                    'quotations.view',
                    'quotations.create',
                    'quotations.delete',
                    'price_requests.menuview',
                    'price_requests.view',
                    'price_requests.create',
                    'price_requests.approve',
                    'price_requests.reject',
                    'projects.menuview',
                ]),
                'parent' => 'company_admin',
            ],
            'sales_tl' => [
                'display_name' => 'Sales TL',
                'description' => 'Leads a sales team and manages day-to-day CRM work.',
                'permissions' => $this->tenantPermissionNames($company->id, [
                    'dashboard.menuview',
                    'dashboard.view',
                    'masters.menuview',
                    'masters.view',
                    'products.menuview',
                    'products.view',
                    'leads.menuview',
                    'leads.view',
                    'leads.create',
                    'leads.edit',
                    'leads.update',
                    'call_updates.menuview',
                    'call_updates.view',
                    'call_updates.create',
                    'call_updates.delete',
                    'quotations.menuview',
                    'quotations.view',
                    'quotations.create',
                    'projects.menuview',
                ]),
                'parent' => 'sales_manager',
            ],
            'sales_executive' => [
                'display_name' => 'Sales Executive',
                'description' => 'Handles lead follow-up, calls, and quotation preparation.',
                'permissions' => $this->tenantPermissionNames($company->id, [
                    'dashboard.menuview',
                    'dashboard.view',
                    'products.menuview',
                    'products.view',
                    'leads.menuview',
                    'leads.view',
                    'leads.create',
                    'leads.edit',
                    'leads.update',
                    'call_updates.menuview',
                    'call_updates.view',
                    'call_updates.create',
                    'quotations.menuview',
                    'quotations.view',
                    'quotations.create',
                ]),
                'parent' => 'sales_tl',
            ],
            'sales_intern' => [
                'display_name' => 'Sales Intern',
                'description' => 'Supports lead capture and follow-up work with limited access.',
                'permissions' => $this->tenantPermissionNames($company->id, [
                    'dashboard.menuview',
                    'dashboard.view',
                    'products.menuview',
                    'products.view',
                    'leads.menuview',
                    'leads.view',
                    'leads.create',
                    'call_updates.menuview',
                    'call_updates.view',
                    'call_updates.create',
                ]),
                'parent' => 'sales_executive',
            ],
        ];

        $createdRoles = [];
        $roleLookup = [];

        foreach ($roleDefinitions as $roleKey => $definition) {
            $role = Role::withoutGlobalScopes()->firstOrCreate(
                [
                    'name' => Role::tenantRoleName($roleKey, $company->id),
                    'guard_name' => 'web',
                ],
                [
                    'display_name' => $definition['display_name'],
                    'description' => $definition['description'],
                    'company_id' => $company->id,
                ]
            );

            $role->syncPermissions($definition['permissions']);

            $createdRoles[$roleKey] = $role;
            $roleLookup[$roleKey] = $role;
        }

        foreach ($roleDefinitions as $roleKey => $definition) {
            if (! $definition['parent']) {
                continue;
            }

            RoleHierarchyMapping::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'child_role_id' => $createdRoles[$roleKey]->id,
                ],
                [
                    'parent_role_id' => $createdRoles[$definition['parent']]->id,
                ]
            );
        }

        return $roleLookup;
    }

    /**
     * Convert plain module.action keys into tenant-scoped permission names.
     *
     * @return array<int, string>
     */
    private function tenantPermissionNames(int $companyId, array $permissions): array
    {
        return collect($permissions)
            ->map(fn (string $permission) => Permission::tenantPermissionKey($permission, $companyId))
            ->values()
            ->all();
    }
}
