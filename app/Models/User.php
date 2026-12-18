<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes, HasRoles, HasApiTokens, BelongsToCompany {
        hasRole as protected spatieHasRole;
        hasAnyRole as protected spatieHasAnyRole;
        hasAllRoles as protected spatieHasAllRoles;
        hasExactRoles as protected spatieHasExactRoles;
        getRoleNames as protected spatieGetRoleNames;
        hasPermissionTo as protected spatieHasPermissionTo;
        checkPermissionTo as protected spatieCheckPermissionTo;
        hasAnyPermission as protected spatieHasAnyPermission;
        hasAllPermissions as protected spatieHasAllPermissions;
        hasDirectPermission as protected spatieHasDirectPermission;
        getAllPermissions as protected spatieGetAllPermissions;
        getPermissionsViaRoles as protected spatieGetPermissionsViaRoles;
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'company_id',
        'branch_id',
        'phone',
        'avatar',
        'photo',
        'designation',
        'is_active',
        'user_status',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('branch', function (\Illuminate\Database\Eloquent\Builder $builder) {
            if (! auth()->hasUser()) {
                return;
            }

            $user = auth()->user();
            if ($user && $user->isBranchAdmin()) {
                $branchIds = $user->getMyBranchIds();
                if (!empty($branchIds)) {
                    $table = $builder->getModel()->getTable();
                    $builder->where(function ($q) use ($branchIds, $user, $table) {
                        $q->whereIn($table . '.branch_id', $branchIds)
                          ->orWhere($table . '.id', $user->id)
                          ->orWhereExists(function ($sub) use ($branchIds, $table) {
                              $sub->select(\DB::raw(1))
                                  ->from('branch_user')
                                  ->whereColumn('branch_user.user_id', $table . '.id')
                                  ->whereIn('branch_user.branch_id', $branchIds);
                          });
                    });
                }
            }
        });
    }

    public function setPhoneAttribute($value): void
    {
        $this->attributes['designation'] = $value;
    }

    public function getPhoneAttribute(): ?string
    {
        return $this->attributes['designation'] ?? null;
    }

    public function getMobileNumberAttribute(): ?string
    {
        return $this->employee?->official_mobile
            ?: ($this->employee?->mobile
            ?: ($this->internJoiningForm?->contact_no
            ?: null));
    }

    public function setAvatarAttribute($value): void
    {
        $this->attributes['photo'] = $value;
    }

    public function getAvatarAttribute(): ?string
    {
        return $this->attributes['photo'] ?? null;
    }

    public function setIsActiveAttribute($value): void
    {
        $isActive = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $isActive = $isActive ?? (bool) $value;

        $this->attributes['is_active'] = $isActive;
        $this->attributes['user_status'] = $isActive ? 'active' : 'inactive';
    }

    public function getIsActiveAttribute($value): bool
    {
        if ($value !== null) {
            return (bool) $value;
        }

        return ($this->attributes['user_status'] ?? null) === 'active';
    }

    public function setUserStatusAttribute($value): void
    {
        $status = $value === 'active' ? 'active' : 'inactive';

        $this->attributes['user_status'] = $status;
        $this->attributes['is_active'] = $status === 'active';
    }

    // ── Relationships ──────────────────────────────────────────

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function branches()
    {
        return $this->belongsToMany(Branch::class, 'branch_user');
    }

    protected ?array $memoizedBranchIds = null;

    public function getMyBranchIds(): array
    {
        if ($this->memoizedBranchIds === null) {
            $ids = [];
            try {
                $ids = \DB::table('branch_user')
                    ->where('user_id', $this->id)
                    ->pluck('branch_id')
                    ->map(fn($id) => (int) $id)
                    ->all();
            } catch (\Throwable $e) {
                // Fail-safe if table doesn't exist
            }

            if ($this->branch_id) {
                $ids[] = (int) $this->branch_id;
            }

            try {
                $managedBranchIds = \DB::table('branches')
                    ->where('manager_id', $this->id)
                    ->pluck('id')
                    ->map(fn($id) => (int) $id)
                    ->all();
                $ids = array_merge($ids, $managedBranchIds);
            } catch (\Throwable $e) {
                // Fail-safe if column doesn't exist
            }

            $this->memoizedBranchIds = array_values(array_unique(array_filter($ids)));
        }
        return $this->memoizedBranchIds;
    }

    public function scopeInBranches(\Illuminate\Database\Eloquent\Builder $query, array $branchIds): \Illuminate\Database\Eloquent\Builder
    {
        $branchIds = array_values(array_unique(array_filter(array_map('intval', $branchIds))));
        if (empty($branchIds)) {
            return $query->whereRaw('1 = 0');
        }

        $table = $query->getModel()->getTable();

        return $query->where(function ($q) use ($branchIds, $table) {
            $q->whereIn($table . '.branch_id', $branchIds)
              ->orWhereExists(function ($sub) use ($branchIds, $table) {
                  $sub->select(\DB::raw(1))
                      ->from('branch_user')
                      ->whereColumn('branch_user.user_id', $table . '.id')
                      ->whereIn('branch_user.branch_id', $branchIds);
              });
        });
    }

    public function belongsToBranch(int|string|null $branchId): bool
    {
        if (! $branchId) {
            return false;
        }

        return in_array((int) $branchId, $this->getMyBranchIds(), true);
    }

    public function sharesBranchWith(User $otherUser): bool
    {
        return !empty(array_intersect($this->getMyBranchIds(), $otherUser->getMyBranchIds()));
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function managedUserMappings(): HasMany
    {
        return $this->hasMany(UserMapping::class, 'manager_id');
    }

    public function managerMappings(): HasMany
    {
        return $this->hasMany(UserMapping::class, 'user_id');
    }

    public function managedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_mappings', 'manager_id', 'user_id')
            ->withTimestamps();
    }

    public function mappedManagers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_mappings', 'user_id', 'manager_id')
            ->withTimestamps();
    }

    // ── Convenience Helpers (wrap Spatie) ──────────────────────

    /**
     * Get the user's primary role name.
     */
    public function getRoleNameAttribute(): string
    {
        return $this->resolvedRoles()->first()?->name ?? 'No Role';
    }

    /**
     * Get the user's primary role display name.
     */
    public function getRoleDisplayNameAttribute(): string
    {
        $role = $this->resolvedRoles()->first();
        return $role ? ($role->display_name ?? ucfirst(str_replace('_', ' ', $role->name))) : 'No Role';
    }

    /**
     * Get the user's branch name.
     */
    public function getBranchNameAttribute(): string
    {
        return $this->branch?->name ?? 'No Branch';
    }

    /**
     * Check if user is super admin (bypasses permission checks).
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasSystemRole();
    }

    public function isSystemAdmin(): bool
    {
        if ($this->company_id !== null) {
            return false;
        }

        return $this->hasSystemRole();
    }

    public function isCompanyAdmin(): bool
    {
        if ($this->company_id === null) {
            return false;
        }

        return $this->hasExactRoleName(Role::tenantRoleName('company_admin', $this->company_id));
    }

    public function isCompanyAdminRole(): bool
    {
        if ($this->isCompanyAdmin()) {
            return true;
        }

        return collect($this->roleKeys()->all())->contains('company_admin');
    }

    public function isCbo(): bool
    {
        return collect($this->roleKeys()->all())->intersect([
            'cbo',
            'chief_business_officer',
            'cheif_business_officer',
        ])->isNotEmpty();
    }

    /**
     * Determine if user is HR Admin (to be excluded from quotation approval & quotation notifications).
     */
    public function isHrAdmin(): bool
    {
        if ($this->isSuperAdmin()) {
            return false;
        }

        $keys = collect($this->roleKeys()->all());
        if ($keys->contains('hr_admin')) {
            return true;
        }

        $email = strtolower(trim((string) $this->email));
        if ($email === 'admin@saitechnosolutions.net' || str_starts_with($email, 'hr_admin@') || str_starts_with($email, 'hradmin@')) {
            return true;
        }

        return false;
    }

    /**
     * Determine if user can approve quotations.
     * Allowed: Super Admin, Company Admin, System Admin, HR.
     * Prohibited: Branch Manager, Branch Admin, HR Admin, Sales Executive/Intern/TL/Manager, etc.
     */
    public function canApproveQuotation(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Branch Admin, Branch Manager, and HR Admin are explicitly prohibited from approving quotations
        if ($this->isBranchAdmin() || $this->isBranchManager() || $this->isHrAdmin()) {
            return false;
        }

        $keys = collect($this->roleKeys()->all());
        if ($keys->intersect(['branch_admin', 'branch_manager', 'bm', 'hr_admin'])->isNotEmpty()) {
            return false;
        }

        // Super Admin, System Admin, Company Admin
        if ($this->isSystemAdmin() || $this->isCompanyAdmin() || $this->isCompanyAdminRole()) {
            return true;
        }

        // HR roles or HR department (pure HR, excluding HR Admin)
        if ($this->hasHrLikeRole() || $this->belongsToHrDepartment()) {
            return true;
        }

        return false;
    }

    public function canAutoApproveQuotation(): bool
    {
        return $this->canApproveQuotation();
    }

    public function canViewCampaignDailyBudget(): bool
    {
        if ($this->isSuperAdmin() || $this->isSystemAdmin() || $this->isCompanyAdminRole() || $this->isCbo()) {
            return true;
        }

        $permissionKeys = [
            'campaigns.view_daily_budget',
            'projects.view_daily_budget',
            'campaign.view_daily_budget',
        ];

        foreach ($permissionKeys as $key) {
            try {
                if ($this->hasCrmPermission($key)) {
                    return true;
                }
            } catch (\Throwable) {
            }

            try {
                if ($this->can($key)) {
                    return true;
                }
            } catch (\Throwable) {
            }
        }

        return false;
    }

    public function isBranchAdmin(): bool
    {
        if ($this->company_id !== null && $this->hasExactRoleName(Role::tenantRoleName('branch_admin', $this->company_id))) {
            return true;
        }

        $keys = collect($this->roleKeys()->all());

        return $keys->intersect(['branch_admin', 'branch_manager', 'bm'])->isNotEmpty();
    }

    public function isBranchManager(): bool
    {
        $keys = collect($this->roleKeys()->all());

        return $keys->intersect(['branch_manager', 'bm'])->isNotEmpty()
            && $keys->intersect(['branch_admin'])->isEmpty();
    }

    private function hasExactRoleName(string $roleName): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->resolvedRoles()->contains('name', $roleName);
        }

        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', self::class)
            ->where('model_has_roles.model_id', $this->getKey())
            ->where('roles.name', $roleName)
            ->exists();
    }

    public function hasCrmPermission(string $permission): bool
    {
        return $this->getAllPermissions()->contains('name', $permission);
    }

    private function hasSystemRole(): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->resolvedRoles()->contains(fn($role) => $this->isSystemRoleName($role->name));
        }

        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', self::class)
            ->where('model_has_roles.model_id', $this->getKey())
            ->get(['roles.name'])
            ->contains(fn($role) => $this->isSystemRoleName($role->name));
    }

    private function isSystemRoleName(string $roleName): bool
    {
        return in_array(Str::of($roleName)->lower()->replace(' ', '_')->value(), ['super_admin', 'admin'], true);
    }

    public function dashboardRoute(): string
    {
        if ($this->isSuperAdmin() || $this->isCompanyAdmin() || $this->hasAdminLikeRole()) {
            return 'dashboard.admin';
        }

        if ($departmentRoute = $this->departmentDashboardRoute()) {
            return $departmentRoute;
        }

        if ($this->belongsToCustomerSupportDepartment() || $this->hasCustomerSupportLikeRole()) {
            return 'dashboard.customer-success';
        }

        if ($this->isHrmsAttendanceOnlyUser()) {
            return 'hrms.dashboard';
        }

        if ($this->belongsToHrDepartment() || $this->hasHrLikeRole()) {
            return 'hrms.dashboard';
        }

        if ($this->belongsToSalesDepartment() || $this->hasExecutiveLikeRole()) {
            return 'dashboard.admin';
        }

        return 'dashboard.admin';
    }

    public function departmentDashboardRoute(): ?string
    {
        $roles = $this->resolvedRoles(withDepartment: true);

        $route = $roles
            ->map(fn($role) => $role->department?->dashboard_route)
            ->filter()
            ->first();

        if (! $route || ! app('router')->has($route)) {
            return null;
        }

        return $route;
    }

    public function belongsToHrDepartment(): bool
    {
        return collect($this->departmentKeys()->all())->intersect([
            'hr',
            'human_resource',
            'human_resources',
            'hrms',
            'people_operations',
            'talent_acquisition',
            'recruitment',
        ])->isNotEmpty();
    }

    public function hasHrLikeRole(): bool
    {
        return collect($this->roleKeys()->all())->intersect([
            'hr',
            'human_resource',
            'human_resources',
            'hr_manager',
            'hr_executive',
            'hrms',
            'people_operations',
            'talent_acquisition',
            'recruitment',
            'hr_admin'
        ])->isNotEmpty();
    }

    public function canAccessTimesheetLop(): bool
    {
        return $this->isSystemAdmin()
            || $this->isCompanyAdmin()
            || $this->belongsToHrDepartment()
            || $this->hasHrLikeRole()
            || $this->can('timesheet_lop.menuview')
            || $this->can('timesheet_lop.view');
    }

    public function belongsToDesigningDepartment(): bool
    {
        return collect($this->departmentKeys()->all())->contains(function ($key) {
            return str_contains($key, 'design');
        });
    }

    public function belongsToDigitalMarketingDepartment(): bool
    {
        return collect($this->departmentKeys()->all())->contains(function ($key) {
            return str_contains($key, 'digital') || str_contains($key, 'marketing') || str_contains($key, 'dm');
        });
    }

    public function belongsToSalesDepartment(): bool
    {
        return collect($this->departmentKeys()->all())->intersect([
            'sales',
            'crm',
            'business_development',
            'marketing',
            'telecalling',
        ])->isNotEmpty();
    }

    public function hasSalesLikeRole(): bool
    {
        return collect($this->roleKeys()->all())->intersect([
            'sales_manager',
            'sales_executive',
            'sales_tl',
            'sales_intern',
            'bde',
            'business_development_executive',
            'telecaller',
        ])->isNotEmpty();
    }

    public function isSalesExecutive(): bool
    {
        return collect($this->roleKeys()->all())->contains('sales_executive');
    }

    public function isSalesTl(): bool
    {
        return collect($this->roleKeys()->all())
            ->intersect(['sales_tl', 'sales_team_leader', 'sales_team_lead'])
            ->isNotEmpty();
    }

    public function hasExecutiveLikeRole(): bool
    {
        return collect($this->roleKeys()->all())->intersect([
            'executive',
            'sales_executive',
            'hr_executive',
            'bde',
            'business_development_executive',
            'telecaller',
        ])->isNotEmpty();
    }

    public function belongsToCustomerSupportDepartment(): bool
    {
        return collect($this->departmentKeys()->all())->contains(function ($key) {
            return str_contains($key, 'support') || str_contains($key, 'success') || str_contains($key, 'cst');
        });
    }

    public function hasCustomerSupportLikeRole(): bool
    {
        return collect($this->roleKeys()->all())->contains(function ($key) {
            return str_contains($key, 'support') || str_contains($key, 'success') || str_contains($key, 'cst');
        });
    }

    public function hasPreSalesLikeRole(): bool
    {
        return collect($this->roleKeys()->all())->contains(function ($key) {
            return str_contains($key, 'pre_sale') || str_contains($key, 'presale');
        });
    }

    public function belongsToTestingDepartment(): bool
    {
        return collect($this->departmentKeys()->all())->contains(function ($key) {
            return str_contains($key, 'testing') || str_contains($key, 'qa');
        });
    }

    public function hasTestingLikeRole(): bool
    {
        return collect($this->roleKeys()->all())->contains(function ($key) {
            return str_contains($key, 'testing') || str_contains($key, 'qa');
        });
    }

    public function belongsToDevelopmentDepartment(): bool
    {
        return collect($this->departmentKeys()->all())->contains(function ($key) {
            return str_contains($key, 'development') || str_contains($key, 'dev') || str_contains($key, 'software') || str_contains($key, 'web') || str_contains($key, 'app');
        });
    }

    public function hasDevelopmentLikeRole(): bool
    {
        return collect($this->roleKeys()->all())->contains(function ($key) {
            return str_contains($key, 'developer') || str_contains($key, 'development') || str_contains($key, 'software') || str_contains($key, 'web') || str_contains($key, 'app');
        });
    }

    public function hasTlLikeRole(): bool
    {
        $keys = collect($this->roleKeys()->all());

        if ($keys->intersect([
            'tl',
            'team_lead',
            'team_leader',
            'teamlead',
            'project_manager',
            'web_team_leader',
            'mobile_app_team_leader',
            'design_team_lead',
            'team_lead_digital_marketing',
            'software_team_leader',
            'human_resource',
            'senior_customer_success_team_executive',
            'senior_customer_success_executive',
            'senior_success_executive',
            'senior_customer_support_executive',
            'senior_support_executive',
            'senior_cst_executive',
        ])->isNotEmpty()) {
            return true;
        }

        return $keys->contains(fn($key) => Str::contains($key, [
            'tl',
            'team_lead',
            'teamleader',
            'team_leader',
            'manager',
            'lead',
        ]));
    }

    public function canViewAllSmmData(): bool
    {
        if ($this->hasAdminLikeRole() || $this->hasTlLikeRole() || $this->canViewProjectsDashboardSwitcher()) {
            return true;
        }

        $keys = collect($this->roleKeys()->all());

        return $keys->contains(fn($key) => Str::contains($key, [
            'admin',
            'director',
            'coo',
            'cbo',
            'coordinator',
            'manager',
            'lead',
            'leader',
            'tl',
        ]));
    }

    public function hasAdminLikeRole(): bool
    {
        return collect($this->roleKeys()->all())->intersect([
            'super_admin',
            'admin',
            'company_admin',
            'branch_admin',
            'coo',
            'cbo',
            'cheif_operating_officer',
            'chief_operating_officer',
            'chief_business_officer',
            'development_project_coordinator'
        ])->isNotEmpty();
    }

    public function isDevelopmentProjectCoordinator(): bool
    {
        $keys = collect($this->roleKeys()->all());
        if ($keys->contains('development_project_coordinator')) {
            return true;
        }

        return $this->resolvedRoles(withDepartment: true)->contains(function ($role) {
            $roleNameKey = \Illuminate\Support\Str::slug((string) $role->name, '_');
            $displayNameKey = \Illuminate\Support\Str::slug((string) ($role->display_name ?? ''), '_');
            $deptKey = \Illuminate\Support\Str::slug((string) ($role->department?->name ?? ''), '_');

            if ($roleNameKey === 'development_project_coordinator' || $displayNameKey === 'development_project_coordinator') {
                return true;
            }

            $isPc = collect([$roleNameKey, $displayNameKey])->intersect(['project_coordinator', 'project_coordination', 'pc'])->isNotEmpty();
            return $isPc && \Illuminate\Support\Str::contains($deptKey, 'develop');
        });
    }

    public function isProjectCoordinator(): bool
    {
        if ($this->isDevelopmentProjectCoordinator()) {
            return true;
        }

        $keys = collect($this->roleKeys()->all());
        if ($keys->intersect(['project_coordinator', 'project_coordination', 'pc', 'development_project_coordinator'])->isNotEmpty()) {
            return true;
        }

        return $this->resolvedRoles(withDepartment: true)->contains(function ($role) {
            $roleNameKey = \Illuminate\Support\Str::slug((string) $role->name, '_');
            $displayNameKey = \Illuminate\Support\Str::slug((string) ($role->display_name ?? ''), '_');

            return collect([$roleNameKey, $displayNameKey])->intersect([
                'project_coordinator',
                'project_coordination',
                'pc',
                'development_project_coordinator',
            ])->isNotEmpty();
        });
    }

    public function canAccessProjectProspect(): bool
    {
        if ($this->isSuperAdmin() || $this->isCompanyAdmin()) {
            return true;
        }

        return $this->isCustomerSuccessUser()
            || $this->isCbo()
            || $this->isProjectCoordinator();
    }

    public function isDesigningTl(): bool
    {
        if ($this->hasAdminLikeRole()) {
            return false;
        }

        if ($this->belongsToDesigningDepartment() && $this->hasTlLikeRole()) {
            return true;
        }

        $keys = collect($this->roleKeys()->all());

        return $keys->contains(function ($key) {
            return (\Illuminate\Support\Str::contains($key, 'design') || \Illuminate\Support\Str::contains($key, 'graphic'))
                && (\Illuminate\Support\Str::contains($key, 'tl') || \Illuminate\Support\Str::contains($key, 'lead') || \Illuminate\Support\Str::contains($key, 'leader') || \Illuminate\Support\Str::contains($key, 'manager'));
        });
    }

    public function isDigitalMarketingTl(): bool
    {
        if ($this->hasAdminLikeRole()) {
            return false;
        }

        if ($this->belongsToDigitalMarketingDepartment() && $this->hasTlLikeRole()) {
            return true;
        }

        $keys = collect($this->roleKeys()->all());

        return $keys->contains(function ($key) {
            return (\Illuminate\Support\Str::contains($key, 'digital_marketing') || \Illuminate\Support\Str::contains($key, 'dm'))
                && (\Illuminate\Support\Str::contains($key, 'tl') || \Illuminate\Support\Str::contains($key, 'lead') || \Illuminate\Support\Str::contains($key, 'leader') || \Illuminate\Support\Str::contains($key, 'manager'));
        });
    }

    public function canViewBudgetApprovalDetails(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->isCompanyAdmin()) {
            return true;
        }

        $keys = collect($this->roleKeys()->all());

        if ($keys->intersect([
            'company_admin',
            'coo',
            'cbo',
            'cheif_operating_officer',
            'chief_operating_officer',
            'chief_business_officer'
        ])->isNotEmpty()) {
            return true;
        }

        if ($this->belongsToDigitalMarketingDepartment()) {
            return true;
        }

        if ($keys->contains(fn($k) => Str::contains($k, ['digital_marketing', 'digital-marketing']) || $k === 'dm' || Str::startsWith($k, 'dm_') || Str::endsWith($k, '_dm'))) {
            return true;
        }

        return false;
    }

    public function canAccessProjectsModule(): bool
    {
        return $this->can('modules_menu.projects')
            || $this->hasAdminLikeRole()
            || $this->hasTlLikeRole()
            || $this->hasExecutiveLikeRole();
    }

    public function canViewProjectsDashboardSwitcher(): bool
    {
        if ($this->isSuperAdmin() || $this->isCompanyAdmin()) {
            return true;
        }

        $keys = collect($this->roleKeys()->all());

        return $keys->intersect([
            'company_admin',
            'cto',
            'chief_technology_officer',
            'cheif_technology_officer',
            'coo',
            'chief_operating_officer',
            'cheif_operating_officer',
            'development_project_coordinator',
            'project_coordinator',
            'project_coordination',
            'pc',
        ])->isNotEmpty();
    }

    public function canAccessCstModule(): bool
    {
        return $this->isCompanyAdmin()
            || $this->hasAdminLikeRole()
            || $this->belongsToCustomerSupportDepartment()
            || $this->hasCustomerSupportLikeRole();
    }

    public function isCustomerSuccessUser(): bool
    {
        if ($this->isSuperAdmin() || $this->isCompanyAdmin()) {
            return true;
        }

        return $this->belongsToCustomerSupportDepartment() || $this->hasCustomerSupportLikeRole();
    }

    public function isCustomerSuccessOnlyUser(): bool
    {
        return ($this->belongsToCustomerSupportDepartment() || $this->hasCustomerSupportLikeRole())
            && ! $this->hasSalesLikeRole()
            && ! $this->belongsToSalesDepartment()
            && ! $this->hasAdminLikeRole()
            && ! $this->isCompanyAdmin()
            && ! $this->isSuperAdmin();
    }

    public function canAccessCrmModule(): bool
    {
        return $this->isSuperAdmin()
            || $this->isCompanyAdmin()
            || $this->hasAdminLikeRole()
            || $this->hasSalesLikeRole()
            || $this->belongsToSalesDepartment()
            || $this->belongsToDigitalMarketingDepartment()
            || $this->can('modules_menu.crm')
            || $this->can('dashboard.view')
            || $this->can('leads.menuview');
    }

    public function isExecutiveHrmsUser(): bool
    {
        return $this->hasExecutiveLikeRole()
            && ! $this->hasSalesLikeRole()
            && ! $this->belongsToSalesDepartment()
            && ! $this->belongsToHrDepartment()
            && ! $this->hasAdminLikeRole()
            && ! $this->isCompanyAdmin()
            && ! $this->isSuperAdmin();
    }

    public function isHrmsAttendanceOnlyUser(): bool
    {
        return $this->hasExecutiveLikeRole()
            && ! $this->hasSalesLikeRole()
            && ! $this->belongsToSalesDepartment()
            && ! $this->belongsToHrDepartment()
            && ! $this->hasAdminLikeRole()
            && ! $this->isCompanyAdmin()
            && ! $this->isSuperAdmin();
    }

    /**
     * Check if the user is HR or Admin.
     */
    public function isHrOrAdmin(): bool
    {
        return $this->isSuperAdmin()
            || $this->isCompanyAdmin()
            || $this->hasAdminLikeRole()
            || $this->hasHrLikeRole()
            || $this->belongsToHrDepartment();
    }

    public function roleKeys(): \Illuminate\Support\Collection
    {
        $roles = $this->resolvedRoles();

        return collect($roles
            ->flatMap(function ($role) {
                return array_filter([
                    $this->normalizeDashboardKey((string) $role->name),
                    $this->normalizeDashboardKey((string) ($role->display_name ?? '')),
                ]);
            })
            ->unique()
            ->values()
            ->all());
    }

    private function departmentKeys(): \Illuminate\Support\Collection
    {
        $roles = $this->resolvedRoles(withDepartment: true);

        return collect($roles
            ->map(fn($role) => $this->normalizeDashboardKey((string) ($role->department?->name ?? '')))
            ->filter()
            ->unique()
            ->values()
            ->all());
    }

    private function normalizeDashboardKey(string $value): string
    {
        $value = Str::contains($value, '__')
            ? Str::afterLast($value, '__')
            : $value;

        return Str::of($value)
            ->lower()
            ->replace('&', 'and')
            ->replace(['-', ' '], '_')
            ->replaceMatches('/[^a-z0-9_]+/', '')
            ->replaceMatches('/_+/', '_')
            ->trim('_')
            ->value();
    }

    public function resolvedRoles(bool $withDepartment = false): EloquentCollection
    {
        $this->ensureSpatieRelationsAreModels();

        if ($this->relationLoaded('roles')) {
            $roles = $this->getRelation('roles');

            if ($roles instanceof EloquentCollection && $roles->every(fn($role) => $role instanceof Role)) {
                return $withDepartment ? $roles->loadMissing('department') : $roles;
            }

            $this->unsetRelation('roles');
        }

        $query = $this->roles();

        if ($withDepartment) {
            $query->with('department');
        }

        $roles = $query->get();
        $this->setRelation('roles', $roles);

        return $roles;
    }

    public function resolvedPermissions(): EloquentCollection
    {
        $this->ensureSpatieRelationsAreModels();

        if ($this->relationLoaded('permissions')) {
            $permissions = $this->getRelation('permissions');

            if ($permissions instanceof EloquentCollection && $permissions->every(fn($permission) => $permission instanceof Permission)) {
                return $permissions;
            }

            $this->unsetRelation('permissions');
        }

        $permissions = $this->permissions()->get();
        $this->setRelation('permissions', $permissions);

        return $permissions;
    }

    public function hasRole($roles, ?string $guard = null): bool
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieHasRole($roles, $guard);
    }

    public function hasAnyRole(...$roles): bool
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieHasAnyRole(...$roles);
    }

    public function hasAllRoles($roles, ?string $guard = null): bool
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieHasAllRoles($roles, $guard);
    }

    public function hasExactRoles($roles, ?string $guard = null): bool
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieHasExactRoles($roles, $guard);
    }

    public function getRoleNames(): \Illuminate\Support\Collection
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieGetRoleNames();
    }

    public function hasPermissionTo($permission, $guardName = null): bool
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieHasPermissionTo($permission, $guardName);
    }

    public function checkPermissionTo($permission, $guardName = null): bool
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieCheckPermissionTo($permission, $guardName);
    }

    public function hasAnyPermission(...$permissions): bool
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieHasAnyPermission(...$permissions);
    }

    public function hasAllPermissions(...$permissions): bool
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieHasAllPermissions(...$permissions);
    }

    public function hasDirectPermission($permission): bool
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieHasDirectPermission($permission);
    }

    public function getAllPermissions(): \Illuminate\Support\Collection
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieGetAllPermissions();
    }

    public function getPermissionsViaRoles(): \Illuminate\Support\Collection
    {
        $this->ensureSpatieRelationsAreModels();

        return $this->spatieGetPermissionsViaRoles();
    }

    private function ensureSpatieRelationsAreModels(): void
    {
        if ($this->relationLoaded('roles')) {
            $roles = $this->getRelation('roles');

            if (! ($roles instanceof EloquentCollection) || ! $roles->every(fn($role) => $role instanceof Role)) {
                $this->unsetRelation('roles');
            }
        }

        if ($this->relationLoaded('permissions')) {
            $permissions = $this->getRelation('permissions');

            if (! ($permissions instanceof EloquentCollection) || ! $permissions->every(fn($permission) => $permission instanceof Permission)) {
                $this->unsetRelation('permissions');
            }
        }
    }

    public function employeeOnboarding(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\EmployeeOnboarding::class, 'portal_user_id');
    }

    public function employee(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->employeeOnboarding();
    }

    public function internJoiningForm(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\InternJoiningForm::class, 'portal_user_id');
    }

    // gokul

    public function isDevelopmentTeam(): bool
    {
        return ! $this->hasSalesLikeRole() && ! $this->hasCustomerSupportLikeRole();
    }

    public function canAccessMobileProjectsModule(): bool
    {
        return $this->can('modules_menu.projects')
            || $this->isSuperAdmin()
            || $this->isCompanyAdmin()
            || $this->isCompanyAdminRole();
    }

    public function canAccessMobileCrmModule(): bool
    {
        return $this->can('modules_menu.crm')
            || $this->isSuperAdmin()
            || $this->isCompanyAdmin()
            || $this->isCompanyAdminRole();
    }

    public function canAccessMobileCstModule(): bool
    {
        return $this->can('modules_menu.cst')
            || $this->isSuperAdmin()
            || $this->isCompanyAdmin();
    }

    public function canAccessHrmsModule(): bool
    {
        return $this->can('modules_menu.hrms')
            || $this->isCompanyAdmin()
            || $this->isSuperAdmin()
            || $this->belongsToHrDepartment()
            || $this->hasHrLikeRole()
            || $this->isHrOrAdmin();
    }

    public function canAccessAccountsModule(): bool
    {
        return $this->can('modules_menu.accounts')
            || $this->isSuperAdmin()
            || $this->isCompanyAdmin();
    }

    public function canAccessMobileAccountsModule(): bool
    {
        return $this->canAccessAccountsModule();
    }

    public function allowsPriceRequests(): bool
    {
        if ($this->isSystemAdmin()) {
            return true;
        }

        return $this->company?->allowsPriceRequests() ?? true;
    }

    public function allowsProductionUpdates(): bool
    {
        if ($this->isSystemAdmin()) {
            return true;
        }

        return $this->company?->allowsProductionUpdates() ?? true;
    }

    public function allowsApprovalHistory(): bool
    {
        if ($this->isSystemAdmin()) {
            return true;
        }

        return $this->company?->allowsApprovalHistory() ?? true;
    }

    public function allowsCstUpdates(): bool
    {
        if ($this->isSystemAdmin()) {
            return true;
        }

        return $this->company?->allowsCstUpdates() ?? true;
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }
}
