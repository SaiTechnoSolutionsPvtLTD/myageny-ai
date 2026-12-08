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

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->where('company_status', 'active')->count(),
            'inactive' => (clone $baseQuery)->where('company_status', 'inactive')->count(),
            'current_month_renewal' => (clone $baseQuery)
                ->whereBetween('expiry_date', [$monthStart, $monthEnd])
                ->count(),
            'trial' => (clone $baseQuery)->where('plan_type', 'trial')->count(),
        ];

        $companies = (clone $baseQuery)
            ->with(['creator', 'superAdminUser'])
            ->when($request->search, function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('company_name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('mobile_number', 'like', '%' . $search . '%');
                });
            })
            ->when($request->status, function ($query) use ($request) {
                $query->where('company_status', $request->status);
            })
            ->when($request->plan_type, function ($query) use ($request) {
                $query->where('plan_type', $request->plan_type);
            })
            ->when($request->renewal === 'current_month', function ($query) use ($monthStart, $monthEnd) {
                $query->whereBetween('expiry_date', [$monthStart, $monthEnd]);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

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
                'facebook_client_id' => $data['facebook_client_id'],
                'facebook_client_secret' => $data['facebook_client_secret'],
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

    public function edit(Company $company)
    {
        $this->ensureMainSuperAdmin();

        return view('pages.company.edit', compact('company'));
    }

    public function update(UpdateCompanyRequest $request, Company $company)
    {
        $this->ensureMainSuperAdmin();

        $data = $request->validated();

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

        $this->syncCompanyToGoDatabase($company, $company->creator?->name);

        return redirect()
            ->route('companies.show', $company)
            ->with('success', "Company <strong>{$company->company_name}</strong> updated successfully.");
    }

    public function destroy(Company $company)
    {
        $this->ensureMainSuperAdmin();

        $companyName = $company->company_name;
        $company->delete();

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
     * Mirror newly created company details and the creator's name into the go_myagenci database.
     */
    private function syncCompanyToGoDatabase(Company $company, ?string $creatorName): void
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

            $goDb->table('companies')->updateOrInsert(
                ['email' => $company->email],
                $payload
            );
        } catch (\Throwable $e) {
            Log::error('Failed to sync company to go_myagenci database', [
                'company_id' => $company->id,
                'error' => $e->getMessage(),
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
