{{-- Sidebar - matches exact design from static HTML --}}
@php
    $isAccountsModule = request()->routeIs('accounts.*');
    $isProjectsModule = request()->routeIs('projects.*');
    $isHrmsModule = request()->routeIs('hrms.dashboard')
        || request()->routeIs('hrms.calendar.*')
        || request()->routeIs('hrms.petty-cash.*')
        || request()->routeIs('hrms.expense-requests.*')
        || request()->routeIs('hrms.masters.*')
        || request()->routeIs('employee-onboarding.*')
        || request()->routeIs('recruitment.*')
        || request()->routeIs('assets.*')
        || request()->routeIs('interns.*')
        || request()->routeIs('attendance.*')
        || request()->routeIs('hrms.outside-office-requests.*')
        || request()->routeIs('hrms.timesheet-lop.*')
        || request()->routeIs('house-keeping.*')
        || request()->routeIs('payroll.*')
        || request()->routeIs('hrms-announcements.*')
        || request()->routeIs('leave-requests.*')
        || request()->routeIs('permission-requests.*')
        || request()->routeIs('od-requests.*')
        || request()->routeIs('visitor-management.*')
        || request()->routeIs('dynamic-forms.*')
        || request()->routeIs('facility-management.*')
        || request()->routeIs('hrms.couriers.*')
        || request()->routeIs('settings.departments.*')
        || request()->routeIs('settings.leave-types.*')
        || request()->routeIs('settings.asset-categories.*')
        || request()->routeIs('settings.house-keeping-categories.*')
        || request()->routeIs('settings.house-keeping-works.*')
        || request()->routeIs('settings.payroll.*')
        || request()->routeIs('settings.facility-titles.*')
        || request()->routeIs('settings.holiday-calendars.*')
        || request()->routeIs('support.*');
    $hrmsSelfService = auth()->user()?->isHrmsAttendanceOnlyUser();
    $canAccessProjectsModule = auth()->user()?->canAccessProjectsModule();
    $isDesigningDashboardActive = auth()->user()?->belongsToDesigningDepartment()
        || ($isDesigningDashboard ?? false)
        || (auth()->user()?->canViewProjectsDashboardSwitcher() && session('selected_dashboard_type') === 'design');

    // OVP Module & Production Approvals Sidebar Counts
    $ovpNewCount = 0;
    $prodApprovalPendingCount = 0;

    if (auth()->check()) {
        $currentUser = auth()->user();

        if ($currentUser->can('ovp_module.menuview')) {
            $ovpTlRoleKeys = [
                'customer_support_team_tl',
                'senior_customer_success_team_executive',
                'senior_customer_success_executive',
                'senior_success_executive',
                'senior_customer_support_executive',
                'senior_support_executive',
                'senior_cst_executive',
            ];
            $ovpExecutiveRoleKeys = [
                'customer_support_team_executive',
                'customer_support_executive',
                'customer_success_executive',
                'senior_customer_success_team_executive',
                'cst_executive',
                'support_executive',
                'executive',
            ];

            $normalizeRole = function(string $value): string {
                $value = \Illuminate\Support\Str::contains($value, '__') ? \Illuminate\Support\Str::afterLast($value, '__') : $value;
                return \Illuminate\Support\Str::of($value)
                    ->lower()
                    ->replace('&', 'and')
                    ->replace(['-', ' '], '_')
                    ->replaceMatches('/[^a-z0-9_]+/', '')
                    ->replaceMatches('/_+/', '_')
                    ->trim('_')
                    ->value();
            };

            $hasRoleKey = function($u, array $keys) use ($normalizeRole): bool {
                $normalizedKeys = collect($keys)->map(fn (string $key) => $normalizeRole($key))->filter()->unique();
                return $u->resolvedRoles(withDepartment: true)->contains(function ($role) use ($normalizedKeys, $normalizeRole) {
                    return $normalizedKeys->contains($normalizeRole((string) $role->name))
                        || $normalizedKeys->contains($normalizeRole((string) ($role->display_name ?? '')));
                });
            };

            $isTlScoped = ! $currentUser->hasAdminLikeRole() && ($hasRoleKey($currentUser, $ovpTlRoleKeys) || $currentUser->hasTlLikeRole());
            $isExecutiveScoped = ! $currentUser->hasAdminLikeRole() && ! $isTlScoped && ($hasRoleKey($currentUser, $ovpExecutiveRoleKeys) || $currentUser->hasExecutiveLikeRole());

            $ovpQuery = \App\Models\ProductionInitiation::query()
                ->whereIn('status', ['ovp_pending', 'initiated']);

            if ($isExecutiveScoped) {
                $ovpQuery->where('ovp_allocated_to', $currentUser->id);
            }

            $threeDaysAgo = \Illuminate\Support\Carbon::now()->subDays(3);
            $ovpNewCount = $ovpQuery->where('created_at', '>=', $threeDaysAgo)->count();
        }

        if ($currentUser->can('production_approval_module.menuview')) {
            $prodApprovalPendingCount = \App\Models\ProductionInitiation::query()
                ->whereIn('status', ['approval', 'approved'])
                ->where('production_approval_status', 'pending')
                ->count();
        }
    }
@endphp

<aside class="sidebar">
    <div class="sidebar-header">
        <div class="logo-container">
            {{--  <div class="logo-icon">
                <img src="{{ asset('images/my_agenci_logo.png') }}" alt="Logo" class="logo-img">
            </div>
            <span class="logo-text">myAgenci.ai</span>  --}}
            <img src="{{ asset('images/my_agenci_logo.png') }}" alt="Logo" class="logo-img">
            {{--  <img src="{{ asset('images/42_3060.svg') }}" alt="Collapse" class="collapse-icon">  --}}
        </div>

        <div class="sidebar-accent"></div>
    </div>

    <nav class="sidebar-nav">
        @if($isAccountsModule)
        <div class="nav-section">
            <div class="nav-title">ACCOUNTS MODULE</div>
            <div class="nav-items">
                @if(auth()->user()?->can('accounts_dashboard.menuview') || auth()->user()?->can('accounts_dashboard.view'))
                <a href="{{ route('accounts.dashboard') }}" class="nav-item {{ request()->routeIs('accounts.dashboard') ? 'active' : '' }}">
                    @if(request()->routeIs('accounts.dashboard'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>Dashboard</span>
                    </div>
                </a>
                @endif

                @if(auth()->user()?->can('accounts_ad_budget.menuview') || auth()->user()?->can('accounts_ad_budget.view'))
                <a href="javascript:void(0)"
                   class="nav-item has-dropdown {{ request()->routeIs('accounts.ad-budget.*') ? 'active open' : '' }}"
                   onclick="toggleDropdown(this)">
                    @if(request()->routeIs('accounts.ad-budget.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                        </svg>
                        <span>Ad Budget</span>
                        <img src="{{ asset('images/42_3081.svg') }}" alt="Expand" class="chevron">
                    </div>
                </a>

                <!-- Submenu -->
                <div class="submenu {{ request()->routeIs('accounts.ad-budget.*') ? 'show' : '' }}">
                    <a href="{{ route('accounts.ad-budget.clients') }}" class="submenu-item {{ request()->routeIs('accounts.ad-budget.clients') ? 'active' : '' }}">
                        For Clients
                    </a>
                    <a href="{{ route('accounts.ad-budget.partners') }}" class="submenu-item {{ request()->routeIs('accounts.ad-budget.partners') ? 'active' : '' }}">
                        For Partners
                    </a>
                    <a href="{{ route('accounts.ad-budget.spend') }}" class="submenu-item {{ request()->routeIs('accounts.ad-budget.spend') ? 'active' : '' }}">
                        Ad Spend
                    </a>
                    <a href="{{ route('accounts.ad-budget.allocation-vs-spent') }}" class="submenu-item {{ request()->routeIs('accounts.ad-budget.allocation-vs-spent') ? 'active' : '' }}">
                        Allocation Vs Spend
                    </a>
                    <a href="{{ route('accounts.ad-budget.spending-meta') }}" class="submenu-item {{ request()->routeIs('accounts.ad-budget.spending-meta*') ? 'active' : '' }}">
                        Spending Meta
                    </a>
                    <a href="{{ route('accounts.ad-budget.meta-payments') }}" class="submenu-item {{ request()->routeIs('accounts.ad-budget.meta-payments*') ? 'active' : '' }}">
                        Meta Payments
                    </a>
                </div>
                @endif

                @if(auth()->user()?->can('accounts_domains_hosting.menuview') || auth()->user()?->can('accounts_domains_hosting.view'))
                <a href="{{ route('accounts.domains-hosting.index') }}" class="nav-item {{ request()->routeIs('accounts.domains-hosting.*') ? 'active' : '' }}">
                    @if(request()->routeIs('accounts.domains-hosting.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="2" y1="12" x2="22" y2="12"></line>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10z"></path>
                        </svg>
                        <span>Domains & Hosting</span>
                    </div>
                </a>
                @endif

                <!-- Quotations -->
                @if(auth()->user()?->can('accounts_quotations.menuview') || auth()->user()?->can('accounts_quotations.view') || auth()->user()?->can('quotations.menuview') || auth()->user()?->can('quotations.view'))
                <a href="{{ route('accounts.quotations.index') }}" class="nav-item {{ request()->routeIs('accounts.quotations.*') ? 'active' : '' }}">
                    @if(request()->routeIs('accounts.quotations.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                            <path d="M14 3v6h6"></path>
                            <line x1="8" y1="13" x2="16" y2="13"></line>
                            <line x1="8" y1="17" x2="14" y2="17"></line>
                        </svg>
                        <span>Quotations</span>
                    </div>
                </a>
                @endif

                <!-- Sales Dropdown -->
                @php
                    $canSalesInvoices = auth()->user()?->can('accounts_invoices.menuview') || auth()->user()?->can('accounts_invoices.view') || auth()->user()?->can('accounts_sales.menuview') || auth()->user()?->can('accounts_sales.view');
                    $canSalesPayments = auth()->user()?->can('accounts_payments.menuview') || auth()->user()?->can('accounts_payments.view') || auth()->user()?->can('accounts_sales.menuview') || auth()->user()?->can('accounts_sales.view');
                    $canSalesCreditNotes = auth()->user()?->can('accounts_credit_notes.menuview') || auth()->user()?->can('accounts_credit_notes.view') || auth()->user()?->can('accounts_sales.menuview') || auth()->user()?->can('accounts_sales.view');
                    $canSalesCreateInvoice = auth()->user()?->can('accounts_invoices.create') || auth()->user()?->can('accounts_sales.create');
                    $canSalesGroup = $canSalesInvoices || $canSalesPayments || $canSalesCreditNotes || $canSalesCreateInvoice;
                @endphp
                @if($canSalesGroup)
                <a href="javascript:void(0)"
                   class="nav-item has-dropdown {{ request()->routeIs('accounts.sales.*') ? 'active open' : '' }}"
                   onclick="toggleDropdown(this)">
                    @if(request()->routeIs('accounts.sales.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Sales</span>
                        <img src="{{ asset('images/42_3081.svg') }}" alt="Expand" class="chevron">
                    </div>
                </a>

                <!-- Sales Submenu -->
                <div class="submenu {{ request()->routeIs('accounts.sales.*') ? 'show' : '' }}">
                    @if($canSalesInvoices)
                    <a href="{{ route('accounts.sales.invoices.index') }}" class="submenu-item {{ request()->routeIs('accounts.sales.invoices.*') && !request()->routeIs('accounts.sales.invoices.create') ? 'active' : '' }}">
                        Invoices
                    </a>
                    @endif
                    @if($canSalesPayments)
                    <a href="{{ route('accounts.sales.payments.index') }}" class="submenu-item {{ request()->routeIs('accounts.sales.payments.*') ? 'active' : '' }}">
                        Payments
                    </a>
                    @endif
                    @if($canSalesCreditNotes)
                    <a href="{{ route('accounts.sales.credit-notes.index') }}" class="submenu-item {{ request()->routeIs('accounts.sales.credit-notes.*') ? 'active' : '' }}">
                        Credit Notes
                    </a>
                    @endif
                    @if($canSalesCreateInvoice)
                    <a href="{{ route('accounts.sales.invoices.create') }}" class="submenu-item {{ request()->routeIs('accounts.sales.invoices.create') ? 'active' : '' }}">
                        New Invoice
                    </a>
                    @endif
                </div>
                @endif

                <!-- PO Orders Dropdown -->
                @php
                    $canPoView = auth()->user()?->can('accounts_purchase_orders.menuview') || auth()->user()?->can('accounts_purchase_orders.view');
                    $canPoCreate = auth()->user()?->can('accounts_purchase_orders.create');
                    $canPoGroup = $canPoView || $canPoCreate;
                @endphp
                @if($canPoGroup)
                <a href="javascript:void(0)"
                   class="nav-item has-dropdown {{ request()->routeIs('accounts.purchase-orders.*') ? 'active open' : '' }}"
                   onclick="toggleDropdown(this)">
                    @if(request()->routeIs('accounts.purchase-orders.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                        <span>PO Orders</span>
                        <img src="{{ asset('images/42_3081.svg') }}" alt="Expand" class="chevron">
                    </div>
                </a>

                <!-- PO Orders Submenu -->
                <div class="submenu {{ request()->routeIs('accounts.purchase-orders.*') ? 'show' : '' }}">
                    @if($canPoView)
                    <a href="{{ route('accounts.purchase-orders.index') }}" class="submenu-item {{ request()->routeIs('accounts.purchase-orders.index') ? 'active' : '' }}">
                        PO Orders List
                    </a>
                    @endif
                    @if($canPoCreate)
                    <a href="{{ route('accounts.purchase-orders.create') }}" class="submenu-item {{ request()->routeIs('accounts.purchase-orders.create') ? 'active' : '' }}">
                        Create PO
                    </a>
                    @endif
                </div>
                @endif

                <!-- Expense Dropdown -->
                @php
                    $canExpenseView = auth()->user()?->can('accounts_expenses.menuview') || auth()->user()?->can('accounts_expenses.view');
                    $canExpenseCreate = auth()->user()?->can('accounts_expenses.create');
                    $canExpenseGroup = $canExpenseView || $canExpenseCreate;
                @endphp
                @if($canExpenseGroup)
                <a href="javascript:void(0)"
                   class="nav-item has-dropdown {{ request()->routeIs('accounts.expenses.*') ? 'active open' : '' }}"
                   onclick="toggleDropdown(this)">
                    @if(request()->routeIs('accounts.expenses.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                            <path d="M7 15h0M2 9.5h20"></path>
                        </svg>
                        <span>Expense</span>
                        <img src="{{ asset('images/42_3081.svg') }}" alt="Expand" class="chevron">
                    </div>
                </a>

                <!-- Expense Submenu -->
                <div class="submenu {{ request()->routeIs('accounts.expenses.*') ? 'show' : '' }}">
                    @if($canExpenseView)
                    <a href="{{ route('accounts.expenses.index') }}" class="submenu-item {{ request()->routeIs('accounts.expenses.index') ? 'active' : '' }}">
                        Expense List
                    </a>
                    @endif
                    @if($canExpenseCreate)
                    <a href="{{ route('accounts.expenses.create') }}" class="submenu-item {{ request()->routeIs('accounts.expenses.create') ? 'active' : '' }}">
                        Add Expense
                    </a>
                    @endif
                    @if($canExpenseView)
                    <a href="{{ route('accounts.expenses.pivot') }}" class="submenu-item {{ request()->routeIs('accounts.expenses.pivot') ? 'active' : '' }}">
                        Expense Pivot
                    </a>
                    @endif
                </div>
                @endif

                <!-- Reports (Direct link to Cards Hub, identical to CRM module) -->
                @if(auth()->user()?->can('accounts_reports.menuview') || auth()->user()?->can('accounts_reports.view'))
                <a href="{{ route('accounts.reports.index') }}" class="nav-item {{ request()->routeIs('accounts.reports.*') ? 'active' : '' }}">
                    @if(request()->routeIs('accounts.reports.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="20" x2="18" y2="10"></line>
                            <line x1="12" y1="20" x2="12" y2="4"></line>
                            <line x1="6" y1="20" x2="6" y2="14"></line>
                        </svg>
                        <span>Reports</span>
                    </div>
                </a>
                @endif

                @if(auth()->user()?->can('accounts_master.menuview') || auth()->user()?->can('accounts_master.view'))
                <a href="{{ route('accounts.master.index') }}" class="nav-item {{ request()->routeIs('accounts.master.*', 'accounts.ad-accounts-master.*') ? 'active' : '' }}">
                    @if(request()->routeIs('accounts.master.*', 'accounts.ad-accounts-master.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                            <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                            <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                            <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                        </svg>
                        <span>Master</span>
                    </div>
                </a>
                @endif

                @if(auth()->user()?->can('accounts_zoho.menuview') || auth()->user()?->can('accounts_zoho.view'))
                <a href="{{ route('accounts.zoho.index') }}" class="nav-item {{ request()->routeIs('accounts.zoho.*') ? 'active' : '' }}">
                    @if(request()->routeIs('accounts.zoho.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                        </svg>
                        <span>Zoho Books Sync</span>
                    </div>
                </a>
                @endif
            </div>
        </div>
            </div>
        </div>
        @elseif($isProjectsModule)
        <div class="nav-section">
            <div class="nav-title">PROJECTS</div>
            <div class="nav-items">
                @if($canAccessProjectsModule)
                @php
                    $dashboardUrl = route('projects.dashboard');
                    if (auth()->user()?->canViewProjectsDashboardSwitcher()) {
                        $dashboardUrl .= $isDesigningDashboardActive ? '?dashboard_type=design' : '?dashboard_type=production';
                    }
                @endphp
                <a href="{{ $dashboardUrl }}" class="nav-item {{ request()->routeIs('projects.dashboard') ? 'active' : '' }}">
                    @if(request()->routeIs('projects.dashboard'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="8" height="8" rx="2"></rect>
                            <rect x="13" y="3" width="8" height="5" rx="2"></rect>
                            <rect x="13" y="10" width="8" height="11" rx="2"></rect>
                            <rect x="3" y="13" width="8" height="8" rx="2"></rect>
                        </svg>
                        <span>Dashboard</span>
                    </div>
                </a>

                @if($isDesigningDashboardActive || auth()->user()?->belongsToDigitalMarketingDepartment())
                <a href="{{ route('projects.my-accounts') }}" class="nav-item {{ request()->routeIs('projects.my-accounts') || request()->routeIs('projects.my-accounts.show') ? 'active' : '' }}">
                    @if(request()->routeIs('projects.my-accounts') || request()->routeIs('projects.my-accounts.show'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span>My Accounts</span>
                    </div>
                </a>
                @endif

                @if($isDesigningDashboardActive || auth()->user()?->belongsToDigitalMarketingDepartment() || auth()->user()?->hasAdminLikeRole())
                <a href="{{ route('projects.smm-sheet') }}" class="nav-item {{ request()->routeIs('projects.smm-sheet*') ? 'active' : '' }}">
                    @if(request()->routeIs('projects.smm-sheet*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Organic Campaigns</span>
                    </div>
                </a>
                @endif

                @if(auth()->user()?->belongsToDigitalMarketingDepartment() || auth()->user()?->hasAdminLikeRole())
                <a href="{{ route('projects.campaigns.index') }}" class="nav-item {{ request()->routeIs('projects.campaigns.*') ? 'active' : '' }}">
                    @if(request()->routeIs('projects.campaigns.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                            <line x1="4" y1="22" x2="4" y2="15"></line>
                        </svg>
                        <span>Paid Campaigns</span>
                    </div>
                </a>
                @endif

                @php
                    $canViewAllProjectsMenu = auth()->user()?->hasAdminLikeRole()
                        || auth()->user()?->belongsToDesigningDepartment()
                        || auth()->user()?->isDevelopmentProjectCoordinator()
                        || (auth()->user()?->belongsToDigitalMarketingDepartment() ? auth()->user()?->hasTlLikeRole() : (! $isDesigningDashboardActive || auth()->user()?->hasTlLikeRole()));
                @endphp
                @if($canViewAllProjectsMenu)
                <a href="{{ route('projects.index') }}" class="nav-item {{ request()->routeIs('projects.index') || request()->routeIs('projects.show') || request()->routeIs('projects.allocate') || request()->routeIs('projects.employee-allocate') ? 'active' : '' }}">
                    @if(request()->routeIs('projects.index') || request()->routeIs('projects.show') || request()->routeIs('projects.allocate') || request()->routeIs('projects.employee-allocate'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 7h18"></path>
                            <path d="M6 3h12l1 4H5l1-4z"></path>
                            <path d="M5 11h14v8a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-8z"></path>
                            <path d="M10 15h4"></path>
                        </svg>
                        <span>All Projects</span>
                    </div>
                </a>
                @endif

                @can('tasks.menuview')
                <a href="{{ route('projects.tasks.index') }}" class="nav-item {{ request()->routeIs('projects.tasks.*') ? 'active' : '' }}">
                    @if(request()->routeIs('projects.tasks.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 11l3 3L22 4"></path>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                        <span>Tasks</span>
                    </div>
                </a>
                @endcan

                @can('timesheets.menuview')
                <a href="{{ route('projects.timesheets') }}" class="nav-item {{ request()->routeIs('projects.timesheets') ? 'active' : '' }}">
                    @if(request()->routeIs('projects.timesheets'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M8 2v4"></path>
                            <path d="M16 2v4"></path>
                            <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                            <path d="M3 10h18"></path>
                            <path d="M8 14h.01"></path>
                            <path d="M12 14h.01"></path>
                            <path d="M16 14h.01"></path>
                        </svg>
                        <span>Timesheets</span>
                    </div>
                </a>
                @endcan
                @endif
            </div>
        </div>
        @elseif($isHrmsModule)
        <div class="nav-section">
            <div class="nav-title">HRMS</div>
            <div class="nav-items">
                @if(auth()->user()?->can('dashboard.view') || auth()->user()?->can('dashboard.menuview') || auth()->user()?->can('modules_menu.hrms') || auth()->user()?->isCompanyAdmin() || auth()->user()?->isSystemAdmin())
                <a href="{{ route('hrms.dashboard') }}" class="nav-item {{ request()->routeIs('hrms.dashboard') ? 'active' : '' }}">
                    @if(request()->routeIs('hrms.dashboard'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="8" height="8" rx="2"></rect>
                            <rect x="13" y="3" width="8" height="5" rx="2"></rect>
                            <rect x="13" y="10" width="8" height="11" rx="2"></rect>
                            <rect x="3" y="13" width="8" height="8" rx="2"></rect>
                        </svg>
                        <span>Dashboard</span>
                    </div>
                </a>
                @endif

                {{--  <a href="{{ route('hrms.calendar.index') }}" class="nav-item {{ request()->routeIs('hrms.calendar.*') ? 'active' : '' }}">
                    @if(request()->routeIs('hrms.calendar.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>Calendar</span>
                    </div>
                </a>  --}}

                @if(! $hrmsSelfService)
                @can('masters.menuview')
                 <a href="{{ route('hrms.masters.index') }}" class="nav-item {{ request()->routeIs('hrms.masters.*') || request()->routeIs('settings.departments.*') || request()->routeIs('settings.leave-types.*') || request()->routeIs('settings.asset-categories.*') || request()->routeIs('settings.payroll.*') || request()->routeIs('settings.facility-titles.*') ? 'active' : '' }}">
                    @if(request()->routeIs('hrms.masters.*') || request()->routeIs('settings.departments.*') || request()->routeIs('settings.leave-types.*') || request()->routeIs('settings.asset-categories.*') || request()->routeIs('settings.payroll.*') || request()->routeIs('settings.facility-titles.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"></path>
                            <path d="M12 12l8-4.5"></path>
                            <path d="M12 12v9"></path>
                            <path d="M12 12L4 7.5"></path>
                        </svg>
                        <span>Masters</span>
                    </div>
                </a>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @can('employees.menuview')
                <a href="{{ route('employee-onboarding.index') }}" class="nav-item {{ request()->routeIs('employee-onboarding.*') ? 'active' : '' }}">
                    @if(request()->routeIs('employee-onboarding.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="10" cy="7" r="4"></circle>
                            <path d="M20 8v6"></path>
                            <path d="M23 11h-6"></path>
                        </svg>
                        <span>Employees</span>
                    </div>
                </a>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @can('recruitment.menuview')
                <a href="javascript:void(0)"
                   class="nav-item has-dropdown {{ request()->routeIs('recruitment.*') ? 'active open' : '' }}"
                   onclick="toggleDropdown(this)">
                    @if(request()->routeIs('recruitment.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9.5" cy="7" r="3.5"></circle>
                            <path d="M17 8h4"></path>
                            <path d="M19 6v4"></path>
                            <path d="M17 16h4"></path>
                        </svg>
                        <span>Recruitment</span>
                        <img src="{{ asset('images/42_3081.svg') }}" alt="Expand" class="chevron">
                    </div>
                </a>
                <div class="submenu {{ request()->routeIs('recruitment.*') ? 'show' : '' }}">
                    <a href="{{ route('recruitment.index') }}" class="submenu-item {{ request()->routeIs('recruitment.index') || request()->routeIs('recruitment.create') || request()->routeIs('recruitment.show') || request()->routeIs('recruitment.edit') ? 'active' : '' }}">
                        Candidates
                    </a>
                    <a href="{{ route('recruitment.calls.index') }}" class="submenu-item {{ request()->routeIs('recruitment.calls.*') ? 'active' : '' }}">
                        Call Updates
                    </a>
                    <a href="{{ route('recruitment.reminders.index') }}" class="submenu-item {{ request()->routeIs('recruitment.reminders.*') ? 'active' : '' }}">
                        Reminders
                    </a>
                </div>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @can('interns.menuview')
                <a href="{{ route('interns.index') }}" class="nav-item {{ request()->routeIs('interns.*') ? 'active' : '' }}">
                    @if(request()->routeIs('interns.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 12l2 2 4-4"></path>
                            <path d="M21 12c0 4.97-4.03 9-9 9s-9-4.03-9-9 4.03-9 9-9 9 4.03 9 9z"></path>
                        </svg>
                        <span>Interns</span>
                    </div>
                </a>
                @endcan
                @endif

                @can('attendance.menuview')
                <a href="{{ route('attendance.index') }}" class="nav-item {{ request()->routeIs('attendance.*') ? 'active' : '' }}">
                    @if(request()->routeIs('attendance.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M8 2v4"></path>
                            <path d="M16 2v4"></path>
                            <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                            <path d="M3 10h18"></path>
                            <path d="M8 14h.01"></path>
                            <path d="M12 14h.01"></path>
                            <path d="M16 14h.01"></path>
                            <path d="M8 18h.01"></path>
                            <path d="M12 18h.01"></path>
                        </svg>
                        <span>Attendance</span>
                    </div>
                </a>
                @endcan

                @can('outside-office-requests.menuview')
                <a href="{{ route('hrms.outside-office-requests.index') }}" class="nav-item {{ request()->routeIs('hrms.outside-office-requests.*') ? 'active' : '' }}">
                    @if(request()->routeIs('hrms.outside-office-requests.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <span>Outside Office Requests</span>
                        @php
                            $ooPendingCount = \App\Models\OutsideOfficeAttendanceRequest::where('status', 'pending')->count();
                        @endphp
                        @if($ooPendingCount > 0)
                            <span class="badge" style="margin-left: auto; background: #fe5f04; color: #fff; font-size: 11px; font-weight: 800; padding: 2px 7px; border-radius: 999px;">{{ $ooPendingCount }}</span>
                        @endif
                    </div>
                </a>
                @endcan

                @if(! $hrmsSelfService)
                @can('timesheet_lop.menuview')
                <a href="{{ route('hrms.timesheet-lop.index') }}" class="nav-item {{ request()->routeIs('hrms.timesheet-lop.*') ? 'active' : '' }}">
                    @if(request()->routeIs('hrms.timesheet-lop.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <span>Timesheet LOP</span>
                    </div>
                </a>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @can('house_keeping.menuview')
                <a href="javascript:void(0)"
                   class="nav-item has-dropdown {{ (request()->routeIs('house-keeping.*') || request()->routeIs('settings.house-keeping-categories.*') || request()->routeIs('settings.house-keeping-works.*')) ? 'active open' : '' }}"
                   onclick="toggleDropdown(this)">

                    @if(request()->routeIs('house-keeping.*') || request()->routeIs('settings.house-keeping-categories.*') || request()->routeIs('settings.house-keeping-works.*'))
                        <div class="active-indicator"></div>
                    @endif

                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 6h18"></path>
                            <path d="M7 6v14"></path>
                            <path d="M17 6v14"></path>
                            <path d="M3 12h18"></path>
                            <path d="M10 16h4"></path>
                        </svg>
                        <span>House Keeping</span>
                        <img src="{{ asset('images/42_3081.svg') }}" alt="Expand" class="chevron">
                    </div>
                </a>

                <div class="submenu {{ (request()->routeIs('house-keeping.*') || request()->routeIs('settings.house-keeping-categories.*') || request()->routeIs('settings.house-keeping-works.*')) ? 'show' : '' }}">
                    <a href="{{ route('house-keeping.index') }}" class="submenu-item {{ request()->routeIs('house-keeping.index') ? 'active' : '' }}">
                        Cleaning Sheet
                    </a>
                    <a href="{{ route('house-keeping.employees.index') }}" class="submenu-item {{ request()->routeIs('house-keeping.employees.*') ? 'active' : '' }}">
                        Employee Entry
                    </a>
                    <a href="{{ route('house-keeping.attendances.index') }}" class="submenu-item {{ request()->routeIs('house-keeping.attendances.*') ? 'active' : '' }}">
                        Attendance
                    </a>
                    <a href="{{ route('house-keeping.salaries.index') }}" class="submenu-item {{ request()->routeIs('house-keeping.salaries.*') ? 'active' : '' }}">
                        Salary / Payouts
                    </a>
                </div>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @can('payroll.menuview')
                <a href="{{ route('payroll.index') }}" class="nav-item {{ request()->routeIs('payroll.*') ? 'active' : '' }}">
                    @if(request()->routeIs('payroll.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="6" width="18" height="12" rx="2"></rect>
                            <path d="M7 10h10"></path>
                            <path d="M7 14h6"></path>
                        </svg>
                        <span>Payroll</span>
                    </div>
                </a>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @can('petty_cash.menuview')
                <a href="{{ route('hrms.petty-cash.index') }}" class="nav-item {{ request()->routeIs('hrms.petty-cash.*') ? 'active' : '' }}">
                    @if(request()->routeIs('hrms.petty-cash.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                            <line x1="2" y1="10" x2="22" y2="10"></line>
                            <circle cx="12" cy="15" r="2"></circle>
                        </svg>
                        <span>Petty Cash</span>
                    </div>
                </a>
                @endcan
                @endif

                @can('expense_request.menuview')
                <a href="{{ route('hrms.expense-requests.index') }}" class="nav-item {{ request()->routeIs('hrms.expense-requests.*') ? 'active' : '' }}">
                    @if(request()->routeIs('hrms.expense-requests.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                        </svg>
                        <span>Expense Request</span>
                    </div>
                </a>
                @endcan

                <a href="{{ route('hrms-announcements.index') }}" class="nav-item {{ request()->routeIs('hrms-announcements.*') ? 'active' : '' }}">
                    @if(request()->routeIs('hrms-announcements.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span>Announcements</span>
                    </div>
                </a>

                @if(! $hrmsSelfService)
                @can('leave_requests.menuview')
                <a href="{{ route('leave-requests.index') }}" class="nav-item {{ request()->routeIs('leave-requests.*') ? 'active' : '' }}">
                    @if(request()->routeIs('leave-requests.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M8 2v4"></path>
                            <path d="M16 2v4"></path>
                            <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                            <path d="M3 10h18"></path>
                            <path d="m9 16 2 2 4-5"></path>
                        </svg>
                        <span>Leave Requests</span>
                    </div>
                </a>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @can('permission_requests.menuview')
                <a href="{{ route('permission-requests.index') }}" class="nav-item {{ request()->routeIs('permission-requests.*') ? 'active' : '' }}">
                    @if(request()->routeIs('permission-requests.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 7v5l3 2"></path>
                        </svg>
                        <span>Permission Requests</span>
                    </div>
                </a>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                <a href="{{ route('od-requests.index') }}" class="nav-item {{ request()->routeIs('od-requests.*') ? 'active' : '' }}">
                    @if(request()->routeIs('od-requests.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                        </svg>
                        <span>OD Requests</span>
                    </div>
                </a>
                @endif

                @if(! $hrmsSelfService)
                @can('visitor_management.menuview')
                <a href="{{ route('visitor-management.index') }}" class="nav-item {{ request()->routeIs('visitor-management.*') ? 'active' : '' }}">
                    @if(request()->routeIs('visitor-management.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9.5" cy="7" r="3"></circle>
                            <path d="M17 11h4"></path>
                            <path d="M19 9v4"></path>
                        </svg>
                        <span>Visitor Management</span>
                    </div>
                </a>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @can('dynamic_forms.menuview')
                <a href="{{ route('dynamic-forms.index') }}" class="nav-item {{ request()->routeIs('dynamic-forms.*') ? 'active' : '' }}">
                    @if(request()->routeIs('dynamic-forms.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M8 6h13"></path>
                            <path d="M8 12h13"></path>
                            <path d="M8 18h13"></path>
                            <path d="M3 6h.01"></path>
                            <path d="M3 12h.01"></path>
                            <path d="M3 18h.01"></path>
                        </svg>
                        <span>Form Builder</span>
                    </div>
                </a>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @can('facility_management.menuview')
                <a href="{{ route('facility-management.index') }}" class="nav-item {{ request()->routeIs('facility-management.*') ? 'active' : '' }}">
                    @if(request()->routeIs('facility-management.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9.5" cy="7" r="3"></circle>
                            <path d="M17 11h4"></path>
                            <path d="M19 9v4"></path>
                        </svg>
                        <span>Facility Management</span>
                    </div>
                </a>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @can('assets.menuview')
                <a href="{{ route('assets.index') }}" class="nav-item {{ request()->routeIs('assets.*') ? 'active' : '' }}">
                    @if(request()->routeIs('assets.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <path d="m3.3 7 8.7 5 8.7-5"></path>
                            <path d="M12 22V12"></path>
                        </svg>
                        <span>Assets</span>
                    </div>
                </a>
                @endcan
                @endif

                @if(! $hrmsSelfService)
                @if(auth()->user()?->can('courier.menuview') || auth()->user()?->can('courier.view'))
                <a href="{{ route('hrms.couriers.index') }}" class="nav-item {{ request()->routeIs('hrms.couriers.*') ? 'active' : '' }}">
                    @if(request()->routeIs('hrms.couriers.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="1" y="3" width="15" height="13" rx="2"></rect>
                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                            <circle cx="5.5" cy="18.5" r="2.5"></circle>
                            <circle cx="18.5" cy="18.5" r="2.5"></circle>
                        </svg>
                        <span>Courier</span>
                    </div>
                </a>
                @endif
                @endif

                <a href="{{ route('settings.holiday-calendars.index') }}" class="nav-item {{ request()->routeIs('settings.holiday-calendars.*') ? 'active' : '' }}">
                    @if(request()->routeIs('settings.holiday-calendars.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>Holiday Calendar</span>
                    </div>
                </a>

            </div>
        </div>
        @else
        {{-- CRM --}}
        <div class="nav-section">
            <div class="nav-title">CRM</div>
            <div class="nav-items">
                <a href="{{ route('dashboard.admin') }}" class="nav-item {{ request()->routeIs('dashboard.admin') || request()->is('dashboard') || request()->is('/') ? 'active' : '' }}">
                    @if(request()->routeIs('dashboard.admin') || request()->is('dashboard') || request()->is('/'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="8" height="8" rx="2"></rect>
                            <rect x="13" y="3" width="8" height="5" rx="2"></rect>
                            <rect x="13" y="10" width="8" height="11" rx="2"></rect>
                            <rect x="3" y="13" width="8" height="8" rx="2"></rect>
                        </svg>
                        <span>Dashboard</span>
                    </div>
                </a>

                @if($hrmsSelfService)
                <a href="{{ route('attendance.index') }}" class="nav-item {{ request()->routeIs('attendance.*') ? 'active' : '' }}">
                    @if(request()->routeIs('attendance.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="8" height="8" rx="2"></rect>
                            <rect x="13" y="3" width="8" height="5" rx="2"></rect>
                            <rect x="13" y="10" width="8" height="11" rx="2"></rect>
                            <rect x="3" y="13" width="8" height="8" rx="2"></rect>
                        </svg>
                        <span>Attendance</span>
                    </div>
                </a>
                @endif

                @can('masters.menuview')
                 <a href="{{ route('masters.index') }}" class="nav-item {{ request()->is('masters') || request()->is('masters/*') ? 'active' : '' }}">
                    @if(request()->is('masters') || request()->is('masters/*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"></path>
                            <path d="M12 12l8-4.5"></path>
                            <path d="M12 12v9"></path>
                            <path d="M12 12L4 7.5"></path>
                        </svg>
                        <span>Masters</span>
                    </div>
                </a>
                @endcan

                @can('leads.menuview')
    <a href="javascript:void(0)"
   class="nav-item has-dropdown {{ request()->is('lead*') ? 'active open' : '' }}"
   onclick="toggleDropdown(this)">

    @if(request()->is('lead*'))
        <div class="active-indicator"></div>
    @endif

    <div class="nav-content">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="10" cy="7" r="4"></circle>
            <path d="M20 8v6"></path>
            <path d="M23 11h-6"></path>
        </svg>
        <span>Leads</span>
        <img src="{{ asset('images/42_3081.svg') }}" alt="Expand" class="chevron">
    </div>
</a>
@endcan

<!-- Dropdown Menu -->
<div class="submenu {{ request()->is('lead*') ? 'show' : 'show' }}">
     @can('leads.menuview')
    <a href="{{ url('/leads') }}" class="submenu-item {{ request()->is('leads') ? 'active' : '' }}">
        All Leads
    </a>
    @endcan

    @can('lead_products.menuview')
    <a href="{{ route('leads.products.index') }}" class="submenu-item {{ request()->is('leads/products') ? 'active' : '' }}">
        Lead Products
    </a>
    @endcan

    @can('duplicate_leads.menuview')
    <a href="{{ route('leads.duplicates') }}" class="submenu-item {{ request()->is('leads/duplicates*') ? 'active' : '' }}">
        Duplicate Leads
    </a>
    @endcan

     @can('leads.create')
    <a href="{{ url('/leads/create') }}" class="submenu-item {{ request()->is('leads/create') ? 'active' : '' }}">
        Add Lead
    </a>
    @endcan

    @can('pre_sales.menuview')
    <a href="{{ route('pre-sales.index') }}" class="submenu-item {{ request()->is('pre-sales*') ? 'active' : '' }}">
        Pre Sales
    </a>
    @endcan
</div>

                @can('leads.menuview')
                <a href="javascript:void(0)"
                   class="nav-item has-dropdown {{ request()->is('crm/tasks*') || request()->is('leads/call-updates*') ? 'active open' : '' }}"
                   onclick="toggleDropdown(this)">
                    @if(request()->is('crm/tasks*') || request()->is('leads/call-updates*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 11l3 3L22 4"></path>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                        <span>Tasks</span>
                        <img src="{{ asset('images/42_3081.svg') }}" alt="Expand" class="chevron">
                    </div>
                </a>
                <div class="submenu {{ request()->is('crm/tasks*') || request()->is('leads/call-updates*') ? 'show' : '' }}">
                    @can('leads.view')
                    <a href="{{ route('tasks.index') }}" class="submenu-item {{ request()->is('crm/tasks*') ? 'active' : '' }}">
                        Reminders & Tasks
                    </a>
                    @endcan

                    @can('call_updates.menuview')
                    <a href="{{ route('leads.calls.index') }}" class="submenu-item {{ request()->is('leads/call-updates') ? 'active' : '' }}">
                        Call Updates
                    </a>
                    @endcan
                </div>
                @endcan
                @can('quotations.menuview')
                <a href="{{ url('/quotations') }}" class="nav-item {{ request()->is('quotations') || request()->is('/') ? 'active' : '' }}">
                    @if(request()->is('quotations') || request()->is('/'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                            <path d="M14 3v6h6"></path>
                            <line x1="8" y1="13" x2="16" y2="13"></line>
                            <line x1="8" y1="17" x2="14" y2="17"></line>
                        </svg>
                        <span>Quotations</span>
                    </div>
                </a>
                @endcan

                @php
                    $isCstOnlyUser = auth()->user()?->isCustomerSuccessUser() && !auth()->user()?->hasSalesLikeRole() && !auth()->user()?->belongsToSalesDepartment() && !auth()->user()?->hasAdminLikeRole();
                @endphp
                @if(! $isCstOnlyUser && (auth()->user()?->can('leads.menuview') || auth()->user()?->can('leads.view') || auth()->user()?->can('call_updates.menuview')))
                <a href="{{ route('crm.day-closing.index') }}" class="nav-item {{ request()->routeIs('crm.day-closing.*') ? 'active' : '' }}">
                    @if(request()->routeIs('crm.day-closing.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                            <polyline points="9 16 12 19 16 14"></polyline>
                        </svg>
                        <span>Day Closing</span>
                    </div>
                </a>
                @endif

                @can('reports.menuview')
                <a href="{{ route('reports.crm.index') }}" class="nav-item {{ request()->routeIs('reports.crm.*') ? 'active' : '' }}">
                    @if(request()->routeIs('reports.crm.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 19h16"></path>
                            <path d="M7 16V10"></path>
                            <path d="M12 16V5"></path>
                            <path d="M17 16v-8"></path>
                        </svg>
                        <span>Reports</span>
                    </div>
                </a>
                @endcan

                <a href="{{ route('lag-management.index') }}" class="nav-item {{ request()->routeIs('lag-management.*') ? 'active' : '' }}">
                    @if(request()->routeIs('lag-management.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <span>Lag Management</span>
                    </div>
                </a>

                @if(auth()->user()?->allowsPriceRequests())
                @can('price_requests.menuview')

                <a href="{{ route('lead-price-requests.index') }}" class="nav-item {{ request()->routeIs('lead-price-requests.*') ? 'active' : '' }}">
                    @if(request()->routeIs('lead-price-requests.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 3v12"></path>
                            <path d="m8 11 4 4 4-4"></path>
                            <path d="M5 21h14"></path>
                        </svg>
                        <span>Price Requests</span>
                    </div>
                </a>

                @endcan
                @endif

                @can('cst_allocation.menuview')
                <a href="{{ route('cst-allocation.index') }}" class="nav-item {{ request()->routeIs('cst-allocation.*') ? 'active' : '' }}">
                    @if(request()->routeIs('cst-allocation.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span>CST Allocation</span>
                    </div>
                </a>
                @endcan

                @if(auth()->user()?->canAccessCstModule() || auth()->user()?->isCustomerSuccessUser() || auth()->user()?->can('cst_allocation.menuview'))
                <a href="{{ route('cst.day-closing.index') }}" class="nav-item {{ request()->routeIs('cst.day-closing.*') ? 'active' : '' }}">
                    @if(request()->routeIs('cst.day-closing.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                            <polyline points="9 16 12 19 16 14"></polyline>
                        </svg>
                        <span>CST Day Closing</span>
                    </div>
                </a>
                @endif

                {{--  @if($canAccessProjectsModule)
                <a href="{{ route('projects.dashboard') }}" class="nav-item {{ request()->routeIs('projects.*') ? 'active' : '' }}">
                    @if(request()->routeIs('projects.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 7h18"></path>
                            <path d="M6 3h12l1 4H5l1-4z"></path>
                            <path d="M5 11h14v8a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-8z"></path>
                            <path d="M10 15h4"></path>
                        </svg>
                        <span>Projects Dashboard</span>
                    </div>
                </a>
                @endif  --}}

                @can('ovp_module.menuview')
                <a href="{{ route('ovp-module.index') }}" class="nav-item {{ request()->routeIs('ovp-module.*') ? 'active' : '' }}">
                    @if(request()->routeIs('ovp-module.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 7h16"></path>
                            <path d="M4 12h10"></path>
                            <path d="M4 17h7"></path>
                            <path d="M17 10l3 3-3 3"></path>
                            <path d="M14 13h6"></path>
                        </svg>
                        <span>OVP Module</span>
                        @if(isset($ovpNewCount) && $ovpNewCount > 0)
                            <span class="nav-badge" style="margin-left: auto; background-color: #fe5f04; color: #fff; font-size: 10px; font-weight: 800; padding: 2px 6px; border-radius: 10px; line-height: 1;">{{ $ovpNewCount }}</span>
                        @endif
                    </div>
                </a>
                @endcan

                @can('production_approval_module.menuview')
                <a href="{{ route('production-approvals.index') }}" class="nav-item {{ request()->routeIs('production-approvals.*') ? 'active' : '' }}">
                    @if(request()->routeIs('production-approvals.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 7h16"></path>
                            <path d="M4 12h10"></path>
                            <path d="M4 17h7"></path>
                            <path d="M17 10l3 3-3 3"></path>
                            <path d="M14 13h6"></path>
                        </svg>
                        <span>Production Approvals</span>
                        @if(isset($prodApprovalPendingCount) && $prodApprovalPendingCount > 0)
                            <span class="nav-badge" style="margin-left: auto; background-color: #fe5f04; color: #fff; font-size: 10px; font-weight: 800; padding: 2px 6px; border-radius: 10px; line-height: 1;">{{ $prodApprovalPendingCount }}</span>
                        @endif
                    </div>
                </a>
                @endcan

                @can('companies.view')
                <a href="{{ route('companies.index') }}" class="nav-item {{ request()->routeIs('companies.*') ? 'active' : '' }}">
                    @if(request()->routeIs('companies.*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 21h18"></path>
                            <path d="M5 21V7l8-4v18"></path>
                            <path d="M19 21V11l-6-4"></path>
                            <path d="M9 9v.01"></path>
                            <path d="M9 12v.01"></path>
                            <path d="M9 15v.01"></path>
                            <path d="M9 18v.01"></path>
                        </svg>
                        <span>Companies</span>
                    </div>
                </a>
                @endcan

                @can('settings.menuview')
                <a href="{{ url('/settings') }}" class="nav-item {{ request()->is('settings') || request()->is('settings/*') ? 'active' : '' }}">
                    @if(request()->is('settings') || request()->is('settings/*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                        </svg>
                        <span>Settings</span>
                    </div>
                </a>
                @endcan

                @can('authentication.menuview')
                <a href="{{ route('auth.index') }}" class="nav-item {{ request()->is('authentications') || request()->is('authentications/*') ? 'active' : '' }}">
                    @if(request()->is('authentications') || request()->is('authentications/*'))
                        <div class="active-indicator"></div>
                    @endif
                    <div class="nav-content">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 2l7 4v6c0 5-3.5 9.74-7 10-3.5-.26-7-5-7-10V6l7-4z"></path>
                            <path d="M9 12l2 2 4-4"></path>
                        </svg>
                        <span>Authentications</span>
                    </div>
                </a>
                @endcan

            </div>
        </div>
        @endif

    </nav>

    <div class="sidebar-footer">
        {{-- Support Option --}}
        @can('support.menuview')
        <a href="{{ route('support.index') }}" class="support-card {{ request()->routeIs('support.*') ? 'active' : '' }}">
            <div class="support-icon-wrapper">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
            </div>
            <span>Support Portal</span>
        </a>
        @endcan

        {{-- User Profile Card --}}
        <div class="user-profile-card">
            <div class="user-profile-details">
                <div class="user-avatar-v">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    <span class="user-status-dot"></span>
                </div>
                <div class="user-info">
                    <span class="user-name" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}</span>
                    <span class="user-role-badge" title="{{ ucwords(str_replace('_', ' ', Auth::user()->role_name)) }}">{{ ucwords(str_replace('_', ' ', Auth::user()->role_name)) }}</span>
                </div>
            </div>
            <div class="user-profile-actions">
                <!-- Sign Out Action -->
                <button type="button" class="profile-action-btn logout-btn" onclick="confirmLogout()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span>Sign Out</span>
                </button>
            </div>
        </div>
    </div>

    @include('layouts.logout_btn')
</aside>
