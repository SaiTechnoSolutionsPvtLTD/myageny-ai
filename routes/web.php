<?php

use App\Http\Controllers\AccessMappingController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AssetCategoryController;
use App\Http\Controllers\AssetEntryController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CrmReportController;
use App\Http\Controllers\CustomerCampaignController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignSettingController;
use App\Http\Controllers\DynamicFormController;
use App\Http\Controllers\EmployeeExitController;
use App\Http\Controllers\EmployeeOnboardingController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\FacebookIntegrationController;
use App\Http\Controllers\FacilityManagementController;
use App\Http\Controllers\FacilityTitleController;
use App\Http\Controllers\HolidayCalendarController;
use App\Http\Controllers\HouseKeepingAttendanceController;
use App\Http\Controllers\HouseKeepingCategoryController;
use App\Http\Controllers\HouseKeepingEmployeeController;
use App\Http\Controllers\HouseKeepingManagementController;
use App\Http\Controllers\HouseKeepingWorkController;
use App\Http\Controllers\HrmsAnnouncementController;
use App\Http\Controllers\LagManagementController;
use App\Http\Controllers\InternJoiningFormController;
use App\Http\Controllers\LeadCallUpdateController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadMeetingController;
use App\Http\Controllers\LeadProductPriceRequestController;
use App\Http\Controllers\LeadShowController;
use App\Http\Controllers\LeadSourceController;
use App\Http\Controllers\LeadStatusController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\MastersController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OutcomeCategoryController;
use App\Http\Controllers\OutcomeSubCategoryController;
use App\Http\Controllers\OdRequestController;
use App\Http\Controllers\OvpModuleController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PayrollSettingController;
use App\Http\Controllers\PermissionRequestController;
use App\Http\Controllers\ProductAttributeController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductionApprovalController;
use App\Http\Controllers\ProductionTaskController;
use App\Http\Controllers\ProductOvpFormController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\QuotationSettingsController;
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\RecruitmentReminderController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SalesTargetSettingController;
use App\Http\Controllers\SmmSheetController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitorManagementController;
use App\Models\EmployeeOnboarding;
use App\Models\InternJoiningForm;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::get('/quotations/{id}/pdf',  [QuotationController::class, 'downloadPdf'])->name('quotation.pdf');
Route::get('/quotations/{quotation}/response/{response}', [QuotationController::class, 'customerResponse'])
    ->middleware('signed')
    ->name('quotations.customer-response');
Route::post('/quotations/{quotation}/response/{response}', [QuotationController::class, 'submitCustomerResponse'])
    ->middleware('signed')
    ->name('quotations.customer-response.submit');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/visitor-entry', [VisitorManagementController::class, 'publicCreate'])->name('visitor-entry.create');
Route::post('/visitor-entry', [VisitorManagementController::class, 'publicStore'])->name('visitor-entry.store');
Route::get('/facility-entry', [FacilityManagementController::class, 'publicCreate'])->name('facility-entry.create');
Route::post('/facility-entry', [FacilityManagementController::class, 'publicStore'])->name('facility-entry.store');

// Forgot password placeholder
Route::get('/forgot-password', function () {
    return redirect()->route('login')->with('error', 'Password reset is coming soon. Please contact your administrator.');
})->name('password.request');


Route::get('/lead/form-customization', fn() => redirect()->route('settings.form-customization.index'))->middleware('auth');
Route::middleware(['auth'])->group(function () {

  // Dashboard
    Route::get('/', fn() => redirect()->route('dashboard'));
    // Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

     // Super Admin Dashboard (API-integrated blade)
    Route::get('/dashboard/admin', [DashboardController::class, 'index'])
        ->name('dashboard.admin');
    Route::get('/dashboard/branch-hot-leads', [SuperAdminDashboardController::class, 'branchHotLeads'])
        ->name('dashboard.branch-hot-leads');
    Route::post('/dashboard/update-prospect-date', [SuperAdminDashboardController::class, 'updateProspectDate'])
        ->name('dashboard.update-prospect-date');
    Route::post('/dashboard/update-lead-assignee', [SuperAdminDashboardController::class, 'updateLeadAssignee'])
        ->name('dashboard.update-lead-assignee');
    Route::get('/dashboard/lead-assignees-list', [SuperAdminDashboardController::class, 'getLeadAssigneesList'])
        ->name('dashboard.lead-assignees-list');

    Route::get('/product-dashboard/admin', [SuperAdminDashboardController::class, 'adminProductindex'])
        ->middleware('can:dashboard.view');

    // Customer Success Dashboard
    Route::get('/dashboard/customer-success', [\App\Http\Controllers\CustomerSuccessDashboardController::class, 'index'])
        ->name('dashboard.customer-success');
    Route::get('/api/customer-success/data', [\App\Http\Controllers\CustomerSuccessDashboardController::class, 'data'])
        ->name('api.customer-success.data');
    Route::get('/api/customer-success/filters', [\App\Http\Controllers\CustomerSuccessDashboardController::class, 'filters'])
        ->name('api.customer-success.filters');

    // CST Allocation Module
    Route::get('/cst-allocation', [\App\Http\Controllers\CstAllocationController::class, 'index'])
        ->name('cst-allocation.index');
    Route::post('/cst-allocation/{lead}/allocate-tl', [\App\Http\Controllers\CstAllocationController::class, 'allocateTl'])
        ->name('cst-allocation.allocate-tl');
    Route::post('/cst-allocation/{lead}/allocate-executive', [\App\Http\Controllers\CstAllocationController::class, 'allocateExecutive'])
        ->name('cst-allocation.allocate-executive');

    // Day Sales Tracker
    Route::get('/api/day-sales-tracker/data', [\App\Http\Controllers\DaySalesTrackerController::class, 'data'])
        ->name('day-sales-tracker.data');
    Route::get('/api/day-sales-tracker/categories', [\App\Http\Controllers\DaySalesTrackerController::class, 'categories'])
        ->name('day-sales-tracker.categories');
    Route::post('/api/day-sales-tracker/categories', [\App\Http\Controllers\DaySalesTrackerController::class, 'addCategory'])
        ->name('day-sales-tracker.add-category');
    Route::post('/api/day-sales-tracker/categories/{id}/update', [\App\Http\Controllers\DaySalesTrackerController::class, 'updateCategoryName'])
        ->name('day-sales-tracker.categories.update');
    Route::post('/api/day-sales-tracker/categories/{id}/delete', [\App\Http\Controllers\DaySalesTrackerController::class, 'deleteCategory'])
        ->name('day-sales-tracker.categories.delete');
    Route::post('/api/day-sales-tracker/update-category', [\App\Http\Controllers\DaySalesTrackerController::class, 'updateCategory'])
        ->name('day-sales-tracker.update-category');
    Route::post('/api/day-sales-tracker/update-sale-type', [\App\Http\Controllers\DaySalesTrackerController::class, 'updateSaleType'])
        ->name('day-sales-tracker.update-sale-type');
    Route::get('/api/day-sales-tracker/report', [\App\Http\Controllers\DaySalesTrackerController::class, 'report'])
        ->name('day-sales-tracker.report');
    Route::get('/api/day-sales-tracker/trend-analysis', [\App\Http\Controllers\DaySalesTrackerController::class, 'trendAnalysis'])
        ->name('day-sales-tracker.trend-analysis');

    // Default redirect by role
    Route::get('/dashboard', function () {
        $user = auth()->user();

        abort_unless($user, 403);

        $user->resolvedRoles(withDepartment: true);

        return redirect()->route($user->dashboardRoute());
    })->name('dashboard');

    // Masters
    Route::get('/masters', [MastersController::class, 'index'])
        ->middleware('can:masters.view')
        ->name('masters.index');
    Route::get('/hrms/masters', [MastersController::class, 'hrmsIndex'])
        ->middleware('can:masters.view')
        ->name('hrms.masters.index');

    Route::prefix('masters')->name('masters.')->group(function () {
        Route::resource('lead-statuses', LeadStatusController::class)
            ->middleware('can:lead_status.view')
            ->except(['create', 'show']);

        Route::resource('lead-sources', LeadSourceController::class)
            ->middleware('can:lead_source.view')
            ->except(['create', 'show']);

        Route::resource('outcome-categories', OutcomeCategoryController::class)
            ->middleware('can:outcome_category.view')
            ->except(['create', 'show']);

        Route::resource('outcome-sub-categories', OutcomeSubCategoryController::class)
            ->middleware('can:outcome_sub_category.view')
            ->except(['create', 'show']);

        Route::resource('product-category', ProductCategoryController::class)
            ->middleware('can:product_category.view')
            ->except(['create', 'show']);

        Route::resource('product-attribute', ProductAttributeController::class)
            ->middleware('can:product_attributes.view')
            ->except(['create', 'show']);
    });

    Route::prefix('hrms/masters')->name('hrms.masters.')->group(function () {
        Route::resource('departments', DepartmentController::class)
            ->middleware('can:departments.menuview');

        Route::resource('leave-types', LeaveTypeController::class)
            ->middleware('can:settings.manage');

        Route::resource('facility-titles', FacilityTitleController::class)
            ->middleware('can:settings.manage')
            ->except(['show']);

        Route::get('asset-categories/fields', [AssetCategoryController::class, 'getFields'])
            ->name('asset-categories.fields');

        Route::resource('asset-categories', AssetCategoryController::class)
            ->middleware('can:settings.manage')
            ->except(['show']);

        Route::resource('expense-categories', ExpenseCategoryController::class)
            ->except(['create', 'show', 'edit']);
        Route::patch('expense-categories/{expenseCategory}/toggle', [ExpenseCategoryController::class, 'toggleStatus'])
            ->name('expense-categories.toggle-status');

        Route::get('payroll', [PayrollSettingController::class, 'index'])
            ->middleware('can:payroll_settings.menuview')
            ->name('payroll.index');
        Route::post('payroll', [PayrollSettingController::class, 'update'])
            ->middleware('can:payroll_settings.manage')
            ->name('payroll.update');

        Route::get('shifts', [\App\Http\Controllers\HRMS\BranchShiftController::class, 'index'])
            ->middleware('can:settings.manage')
            ->name('shifts.index');
        Route::post('shifts', [\App\Http\Controllers\HRMS\BranchShiftController::class, 'store'])
            ->middleware('can:settings.manage')
            ->name('shifts.store');
        Route::delete('shifts/{branchShift}', [\App\Http\Controllers\HRMS\BranchShiftController::class, 'destroy'])
            ->middleware('can:settings.manage')
            ->name('shifts.destroy');
    });

    Route::get('/authentications', [UserController::class, 'authIndex'])
        ->middleware('can:authentication.menuview')
        ->name('auth.index');

    Route::get('/ovp-module', [OvpModuleController::class, 'index'])
        ->middleware('can:ovp_module.menuview')
        ->name('ovp-module.index');
    Route::get('/reports/crm', [CrmReportController::class, 'index'])
        ->name('reports.crm.index');
    Route::get('/reports/crm/leads-summary', [CrmReportController::class, 'leadsSummary'])
        ->name('reports.crm.leads-summary');
    Route::get('/reports/crm/leads-summary/export', [CrmReportController::class, 'exportLeadsSummary'])
        ->name('reports.crm.leads-summary.export');
    Route::get('/reports/crm/product-wise', [CrmReportController::class, 'productWise'])
        ->name('reports.crm.product-wise');
    Route::get('/reports/crm/product-wise/export', [CrmReportController::class, 'exportProductWise'])
        ->name('reports.crm.product-wise.export');
    Route::get('/reports/crm/revenue-comparison', [CrmReportController::class, 'revenueComparison'])
        ->name('reports.crm.revenue-comparison');
    Route::get('/reports/crm/revenue-comparison/export', [CrmReportController::class, 'exportRevenueComparison'])
        ->name('reports.crm.revenue-comparison.export');
    // Accounts Module
    Route::get('/accounts', [App\Http\Controllers\AccountsDashboardController::class, 'index'])->middleware('can:accounts_dashboard.view');
    Route::prefix('accounts')->name('accounts.')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\AccountsDashboardController::class, 'index'])->middleware('can:accounts_dashboard.view')->name('dashboard');

        // Ad Budget routes
        Route::prefix('ad-budget')->name('ad-budget.')->group(function () {
            Route::get('/clients', [App\Http\Controllers\AdBudgetController::class, 'clients'])->middleware('can:accounts_ad_budget.view')->name('clients');
            Route::post('/clients/raise-request', [App\Http\Controllers\AdBudgetController::class, 'storeClientRequest'])->middleware('can:accounts_ad_budget.create')->name('clients.raise-request');
            Route::get('/partners', [App\Http\Controllers\AdBudgetController::class, 'partners'])->middleware('can:accounts_ad_budget.view')->name('partners');
            Route::post('/partners/raise-request', [App\Http\Controllers\AdBudgetController::class, 'storePartnerRequest'])->middleware('can:accounts_ad_budget.create')->name('partners.raise-request');
            Route::post('/{adBudgetRequest}/tl-approve', [App\Http\Controllers\AdBudgetController::class, 'tlApprove'])->middleware('can:accounts_ad_budget.edit')->name('tl-approve');
            Route::post('/{adBudgetRequest}/accounts-approve', [App\Http\Controllers\AdBudgetController::class, 'accountsApprove'])->middleware('can:accounts_ad_budget.edit')->name('accounts-approve');

            // Ad Spend routes
            Route::get('/spend', [App\Http\Controllers\AdSpendController::class, 'index'])->middleware('can:accounts_ad_budget.view')->name('spend');
            Route::post('/spend', [App\Http\Controllers\AdSpendController::class, 'store'])->middleware('can:accounts_ad_budget.create')->name('spend.store');
            Route::put('/spend/{adSpend}', [App\Http\Controllers\AdSpendController::class, 'update'])->middleware('can:accounts_ad_budget.edit')->name('spend.update');
            Route::delete('/spend/{adSpend}', [App\Http\Controllers\AdSpendController::class, 'destroy'])->middleware('can:accounts_ad_budget.delete')->name('spend.destroy');

            // Ad Budget Allocation Vs Spent Report route
            Route::get('/allocation-vs-spent', [App\Http\Controllers\AdSpendController::class, 'allocationVsSpent'])->middleware('can:accounts_ad_budget.view')->name('allocation-vs-spent');
            Route::get('/allocation-vs-spent/pdf', [App\Http\Controllers\AdSpendController::class, 'exportPdf'])->middleware('can:accounts_ad_budget.view')->name('allocation-vs-spent.pdf');

            // Spending Meta (Live Meta Graph API Spend Insights)
            Route::get('/spending-meta', [App\Http\Controllers\MetaAdSpendController::class, 'index'])->middleware('can:accounts_ad_budget.view')->name('spending-meta');
            Route::post('/spending-meta/settings', [App\Http\Controllers\MetaAdSpendController::class, 'saveSettings'])->middleware('can:accounts_ad_budget.edit')->name('spending-meta.settings');
            Route::delete('/spending-meta/settings/{id}', [App\Http\Controllers\MetaAdSpendController::class, 'deleteAccount'])->middleware('can:accounts_ad_budget.edit')->name('spending-meta.delete');

            // Meta Payments (Live Meta Graph API Payment History & Billing Activities)
            Route::get('/meta-payments', [App\Http\Controllers\MetaPaymentController::class, 'index'])->middleware('can:accounts_ad_budget.view')->name('meta-payments');
            Route::post('/meta-payments/settings', [App\Http\Controllers\MetaPaymentController::class, 'saveSettings'])->middleware('can:accounts_ad_budget.edit')->name('meta-payments.settings');
            Route::delete('/meta-payments/settings/{id}', [App\Http\Controllers\MetaPaymentController::class, 'deleteAccount'])->middleware('can:accounts_ad_budget.edit')->name('meta-payments.delete');
        });

        // Domains & Hosting routes
        Route::prefix('domains-hosting')->name('domains-hosting.')->group(function () {
            Route::get('/', [App\Http\Controllers\DomainsHostingController::class, 'index'])->middleware('can:accounts_domains_hosting.view')->name('index');
            Route::post('/domains', [App\Http\Controllers\DomainsHostingController::class, 'storeDomain'])->middleware('can:accounts_domains_hosting.create')->name('domains.store');
            Route::get('/domains/{domain}', [App\Http\Controllers\DomainsHostingController::class, 'showDomain'])->middleware('can:accounts_domains_hosting.view')->name('domains.show');
            Route::put('/domains/{domain}', [App\Http\Controllers\DomainsHostingController::class, 'updateDomain'])->middleware('can:accounts_domains_hosting.edit')->name('domains.update');
            Route::delete('/domains/{domain}', [App\Http\Controllers\DomainsHostingController::class, 'destroyDomain'])->middleware('can:accounts_domains_hosting.delete')->name('domains.destroy');
            Route::post('/domains/sync-godaddy', [App\Http\Controllers\DomainsHostingController::class, 'syncGodaddy'])->middleware('can:accounts_domains_hosting.edit')->name('domains.sync-godaddy');

            // Domain Lead Migration & Renewals
            Route::post('/domains/{domain}/migrate-lead', [App\Http\Controllers\DomainsHostingController::class, 'migrateLead'])->middleware('can:accounts_domains_hosting.edit')->name('domains.migrate-lead');
            Route::post('/domains/{domain}/unlink-lead', [App\Http\Controllers\DomainsHostingController::class, 'unlinkLead'])->middleware('can:accounts_domains_hosting.edit')->name('domains.unlink-lead');
            Route::post('/domains/{domain}/renewals', [App\Http\Controllers\DomainsHostingController::class, 'storeRenewal'])->middleware('can:accounts_domains_hosting.create')->name('domains.renewals.store');
            Route::delete('/domains/{domain}/renewals/{renewal}', [App\Http\Controllers\DomainsHostingController::class, 'destroyRenewal'])->middleware('can:accounts_domains_hosting.delete')->name('domains.renewals.destroy');
            Route::get('/leads/search', [App\Http\Controllers\DomainsHostingController::class, 'searchLeads'])->middleware('can:accounts_domains_hosting.view')->name('leads.search');

            // Domain Hosting Mapping & Bulk Actions
            Route::post('/domains/{domain}/map-hosting', [App\Http\Controllers\DomainsHostingController::class, 'mapDomainHosting'])->middleware('can:accounts_domains_hosting.edit')->name('domains.map-hosting');
            Route::post('/domains/{domain}/unlink-hosting', [App\Http\Controllers\DomainsHostingController::class, 'unlinkDomainHosting'])->middleware('can:accounts_domains_hosting.edit')->name('domains.unlink-hosting');
            Route::post('/domains/bulk-map-hosting', [App\Http\Controllers\DomainsHostingController::class, 'bulkMapHosting'])->middleware('can:accounts_domains_hosting.edit')->name('domains.bulk-map-hosting');

            Route::post('/hostings', [App\Http\Controllers\DomainsHostingController::class, 'storeHosting'])->middleware('can:accounts_domains_hosting.create')->name('hostings.store');
            Route::get('/hostings/{hosting}', [App\Http\Controllers\DomainsHostingController::class, 'showHosting'])->middleware('can:accounts_domains_hosting.view')->name('hostings.show');
            Route::put('/hostings/{hosting}', [App\Http\Controllers\DomainsHostingController::class, 'updateHosting'])->middleware('can:accounts_domains_hosting.edit')->name('hostings.update');
            Route::delete('/hostings/{hosting}', [App\Http\Controllers\DomainsHostingController::class, 'destroyHosting'])->middleware('can:accounts_domains_hosting.delete')->name('hostings.destroy');

            // Hosting Lead Migration & Renewals & Domain Mapping
            Route::post('/hostings/{hosting}/migrate-lead', [App\Http\Controllers\DomainsHostingController::class, 'migrateHostingLead'])->middleware('can:accounts_domains_hosting.edit')->name('hostings.migrate-lead');
            Route::post('/hostings/{hosting}/unlink-lead', [App\Http\Controllers\DomainsHostingController::class, 'unlinkHostingLead'])->middleware('can:accounts_domains_hosting.edit')->name('hostings.unlink-lead');
            Route::post('/hostings/{hosting}/renewals', [App\Http\Controllers\DomainsHostingController::class, 'storeHostingRenewal'])->middleware('can:accounts_domains_hosting.create')->name('hostings.renewals.store');
            Route::delete('/hostings/{hosting}/renewals/{renewal}', [App\Http\Controllers\DomainsHostingController::class, 'destroyHostingRenewal'])->middleware('can:accounts_domains_hosting.delete')->name('hostings.renewals.destroy');
            Route::post('/hostings/{hosting}/map-domains', [App\Http\Controllers\DomainsHostingController::class, 'mapHostingDomains'])->middleware('can:accounts_domains_hosting.edit')->name('hostings.map-domains');
            Route::post('/hostings/{hosting}/unlink-domain/{domain}', [App\Http\Controllers\DomainsHostingController::class, 'unlinkHostingDomain'])->middleware('can:accounts_domains_hosting.edit')->name('hostings.unlink-domain');
        });

        // Ad Accounts Master CRUD
        Route::prefix('ad-accounts-master')->name('ad-accounts-master.')->group(function () {
            Route::get('/', [App\Http\Controllers\AdAccountMasterController::class, 'index'])->middleware('can:accounts_master.view')->name('index');
            Route::post('/', [App\Http\Controllers\AdAccountMasterController::class, 'store'])->middleware('can:accounts_master.create')->name('store');
            Route::put('/{adAccount}', [App\Http\Controllers\AdAccountMasterController::class, 'update'])->middleware('can:accounts_master.edit')->name('update');
            Route::patch('/{adAccount}/toggle-status', [App\Http\Controllers\AdAccountMasterController::class, 'toggleStatus'])->middleware('can:accounts_master.edit')->name('toggle-status');
            Route::delete('/{adAccount}', [App\Http\Controllers\AdAccountMasterController::class, 'destroy'])->middleware('can:accounts_master.delete')->name('destroy');
        });

        // Accounts Master CRUD (Expense Categories & Subcategories)
        Route::prefix('master')->name('master.')->group(function () {
            Route::get('/', [App\Http\Controllers\AccountExpenseMasterController::class, 'index'])->middleware('can:accounts_master.view')->name('index');

            // Expense Categories
            Route::get('/expense-categories', [App\Http\Controllers\AccountExpenseMasterController::class, 'categories'])->middleware('can:accounts_master.view')->name('expense-categories.index');
            Route::post('/expense-categories', [App\Http\Controllers\AccountExpenseMasterController::class, 'storeCategory'])->middleware('can:accounts_master.create')->name('expense-categories.store');
            Route::put('/expense-categories/{category}', [App\Http\Controllers\AccountExpenseMasterController::class, 'updateCategory'])->middleware('can:accounts_master.edit')->name('expense-categories.update');
            Route::patch('/expense-categories/{category}/toggle-status', [App\Http\Controllers\AccountExpenseMasterController::class, 'toggleCategoryStatus'])->middleware('can:accounts_master.edit')->name('expense-categories.toggle-status');
            Route::delete('/expense-categories/{category}', [App\Http\Controllers\AccountExpenseMasterController::class, 'destroyCategory'])->middleware('can:accounts_master.delete')->name('expense-categories.destroy');

            // Expense Subcategories
            Route::get('/expense-subcategories', [App\Http\Controllers\AccountExpenseMasterController::class, 'subcategories'])->middleware('can:accounts_master.view')->name('expense-subcategories.index');
            Route::post('/expense-subcategories', [App\Http\Controllers\AccountExpenseMasterController::class, 'storeSubcategory'])->middleware('can:accounts_master.create')->name('expense-subcategories.store');
            Route::put('/expense-subcategories/{subcategory}', [App\Http\Controllers\AccountExpenseMasterController::class, 'updateSubcategory'])->middleware('can:accounts_master.edit')->name('expense-subcategories.update');
            Route::patch('/expense-subcategories/{subcategory}/toggle-status', [App\Http\Controllers\AccountExpenseMasterController::class, 'toggleSubcategoryStatus'])->middleware('can:accounts_master.edit')->name('expense-subcategories.toggle-status');
            Route::delete('/expense-subcategories/{subcategory}', [App\Http\Controllers\AccountExpenseMasterController::class, 'destroySubcategory'])->middleware('can:accounts_master.delete')->name('expense-subcategories.destroy');
            Route::get('/expense-categories/{category}/subcategories', [App\Http\Controllers\AccountExpenseMasterController::class, 'getSubcategoriesByCategory'])->middleware('can:accounts_master.view')->name('expense-categories.subcategories');

            // Support Categories CRUD
            Route::get('/support-categories', [App\Http\Controllers\AccountSupportMasterController::class, 'categories'])->middleware('can:accounts_master.view')->name('support-categories.index');
            Route::post('/support-categories', [App\Http\Controllers\AccountSupportMasterController::class, 'storeCategory'])->middleware('can:accounts_master.create')->name('support-categories.store');
            Route::put('/support-categories/{category}', [App\Http\Controllers\AccountSupportMasterController::class, 'updateCategory'])->middleware('can:accounts_master.edit')->name('support-categories.update');
            Route::patch('/support-categories/{category}/toggle-status', [App\Http\Controllers\AccountSupportMasterController::class, 'toggleCategoryStatus'])->middleware('can:accounts_master.edit')->name('support-categories.toggle-status');
            Route::delete('/support-categories/{category}', [App\Http\Controllers\AccountSupportMasterController::class, 'destroyCategory'])->middleware('can:accounts_master.delete')->name('support-categories.destroy');

            // Support Subcategories CRUD (with User-wise Multiple Hierarchy)
            Route::get('/support-subcategories', [App\Http\Controllers\AccountSupportMasterController::class, 'subcategories'])->middleware('can:accounts_master.view')->name('support-subcategories.index');
            Route::post('/support-subcategories', [App\Http\Controllers\AccountSupportMasterController::class, 'storeSubcategory'])->middleware('can:accounts_master.create')->name('support-subcategories.store');
            Route::put('/support-subcategories/{subcategory}', [App\Http\Controllers\AccountSupportMasterController::class, 'updateSubcategory'])->middleware('can:accounts_master.edit')->name('support-subcategories.update');
            Route::patch('/support-subcategories/{subcategory}/toggle-status', [App\Http\Controllers\AccountSupportMasterController::class, 'toggleSubcategoryStatus'])->middleware('can:accounts_master.edit')->name('support-subcategories.toggle-status');
            Route::delete('/support-subcategories/{subcategory}', [App\Http\Controllers\AccountSupportMasterController::class, 'destroySubcategory'])->middleware('can:accounts_master.delete')->name('support-subcategories.destroy');
            Route::get('/support-categories/{category}/subcategories', [App\Http\Controllers\AccountSupportMasterController::class, 'getSubcategoriesByCategory'])->middleware('can:accounts_master.view')->name('support-categories.subcategories');

            // Ad Accounts Master alias
            Route::get('/ad-accounts', fn () => redirect()->route('accounts.ad-accounts-master.index'))->middleware('can:accounts_master.view')->name('ad-accounts.index');

            // Vendor Master CRUD
            Route::prefix('vendors')->name('vendors.')->group(function () {
                Route::get('/', [App\Http\Controllers\VendorMasterController::class, 'index'])->middleware('can:accounts_master.view')->name('index');
                Route::post('/', [App\Http\Controllers\VendorMasterController::class, 'store'])->middleware('can:accounts_master.create')->name('store');
                Route::put('/{vendor}', [App\Http\Controllers\VendorMasterController::class, 'update'])->middleware('can:accounts_master.edit')->name('update');
                Route::patch('/{vendor}/toggle-status', [App\Http\Controllers\VendorMasterController::class, 'toggleStatus'])->middleware('can:accounts_master.edit')->name('toggle-status');
                Route::delete('/{vendor}', [App\Http\Controllers\VendorMasterController::class, 'destroy'])->middleware('can:accounts_master.delete')->name('destroy');
            });

            // Items Master CRUD
            Route::prefix('items')->name('items.')->group(function () {
                Route::get('/', [App\Http\Controllers\ItemMasterController::class, 'index'])->middleware('can:accounts_master.view')->name('index');
                Route::post('/', [App\Http\Controllers\ItemMasterController::class, 'store'])->middleware('can:accounts_master.create')->name('store');
                Route::put('/{item}', [App\Http\Controllers\ItemMasterController::class, 'update'])->middleware('can:accounts_master.edit')->name('update');
                Route::patch('/{item}/toggle-status', [App\Http\Controllers\ItemMasterController::class, 'toggleStatus'])->middleware('can:accounts_master.edit')->name('toggle-status');
                Route::delete('/{item}', [App\Http\Controllers\ItemMasterController::class, 'destroy'])->middleware('can:accounts_master.delete')->name('destroy');
            });

            // Customers Master CRUD
            Route::prefix('customers')->name('customers.')->group(function () {
                Route::get('/', [App\Http\Controllers\CustomerMasterController::class, 'index'])->middleware('can:accounts_master.view')->name('index');
                Route::get('/search-converted-leads', [App\Http\Controllers\CustomerMasterController::class, 'searchConvertedLeads'])->middleware('can:accounts_master.view')->name('search-converted-leads');
                Route::get('/lead-details/{lead}', [App\Http\Controllers\CustomerMasterController::class, 'getLeadDetails'])->middleware('can:accounts_master.view')->name('lead-details');
                Route::post('/', [App\Http\Controllers\CustomerMasterController::class, 'store'])->middleware('can:accounts_master.create')->name('store');
                Route::get('/{customer}', [App\Http\Controllers\CustomerMasterController::class, 'show'])->middleware('can:accounts_master.view')->name('show');
                Route::put('/{customer}', [App\Http\Controllers\CustomerMasterController::class, 'update'])->middleware('can:accounts_master.edit')->name('update');
                Route::patch('/{customer}/toggle-status', [App\Http\Controllers\CustomerMasterController::class, 'toggleStatus'])->middleware('can:accounts_master.edit')->name('toggle-status');
                Route::delete('/{customer}', [App\Http\Controllers\CustomerMasterController::class, 'destroy'])->middleware('can:accounts_master.delete')->name('destroy');
            });

            // Bank Master CRUD
            Route::prefix('banks')->name('banks.')->group(function () {
                Route::get('/', [App\Http\Controllers\BankMasterController::class, 'index'])->middleware('can:accounts_master.view')->name('index');
                Route::post('/', [App\Http\Controllers\BankMasterController::class, 'store'])->middleware('can:accounts_master.create')->name('store');
                Route::put('/{bank}', [App\Http\Controllers\BankMasterController::class, 'update'])->middleware('can:accounts_master.edit')->name('update');
                Route::patch('/{bank}/set-primary', [App\Http\Controllers\BankMasterController::class, 'setPrimary'])->middleware('can:accounts_master.edit')->name('set-primary');
                Route::patch('/{bank}/toggle-status', [App\Http\Controllers\BankMasterController::class, 'toggleStatus'])->middleware('can:accounts_master.edit')->name('toggle-status');
                Route::delete('/{bank}', [App\Http\Controllers\BankMasterController::class, 'destroy'])->middleware('can:accounts_master.delete')->name('destroy');
            });

            // Server Master CRUD
            Route::prefix('servers')->name('servers.')->group(function () {
                Route::get('/', [App\Http\Controllers\ServerMasterController::class, 'index'])->middleware('can:accounts_master.view')->name('index');
                Route::post('/', [App\Http\Controllers\ServerMasterController::class, 'store'])->middleware('can:accounts_master.create')->name('store');
                Route::get('/{server}', [App\Http\Controllers\ServerMasterController::class, 'show'])->middleware('can:accounts_master.view')->name('show');
                Route::put('/{server}', [App\Http\Controllers\ServerMasterController::class, 'update'])->middleware('can:accounts_master.edit')->name('update');
                Route::patch('/{server}/toggle-status', [App\Http\Controllers\ServerMasterController::class, 'toggleStatus'])->middleware('can:accounts_master.edit')->name('toggle-status');
                Route::delete('/{server}', [App\Http\Controllers\ServerMasterController::class, 'destroy'])->middleware('can:accounts_master.delete')->name('destroy');
            });

            // Supplier Master CRUD
            Route::prefix('suppliers')->name('suppliers.')->group(function () {
                Route::get('/', [App\Http\Controllers\SupplierMasterController::class, 'index'])->middleware('can:accounts_master.view')->name('index');
                Route::post('/', [App\Http\Controllers\SupplierMasterController::class, 'store'])->middleware('can:accounts_master.create')->name('store');
                Route::put('/{supplier}', [App\Http\Controllers\SupplierMasterController::class, 'update'])->middleware('can:accounts_master.edit')->name('update');
                Route::patch('/{supplier}/toggle-status', [App\Http\Controllers\SupplierMasterController::class, 'toggleStatus'])->middleware('can:accounts_master.edit')->name('toggle-status');
                Route::delete('/{supplier}', [App\Http\Controllers\SupplierMasterController::class, 'destroy'])->middleware('can:accounts_master.delete')->name('destroy');
            });

            // Invoice Settings
            Route::prefix('invoice-settings')->name('invoice-settings.')->group(function () {
                Route::get('/', [App\Http\Controllers\InvoiceSettingController::class, 'index'])->middleware('can:accounts_master.view')->name('index');
                Route::post('/', [App\Http\Controllers\InvoiceSettingController::class, 'update'])->middleware('can:accounts_master.edit')->name('update');
                Route::delete('/remove-file/{type}', [App\Http\Controllers\InvoiceSettingController::class, 'removeFile'])->middleware('can:accounts_master.delete')->name('remove-file');
            });
        });

        // Quotations in Accounts Module
        Route::prefix('quotations')->name('quotations.')->group(function () {
            Route::get('/', [App\Http\Controllers\QuotationController::class, 'index'])->middleware('can:quotations.view')->name('index');
            Route::get('/{quotation}', [App\Http\Controllers\QuotationController::class, 'show'])->middleware('can:quotations.view')->name('show');
            Route::patch('/{quotation}/map-lead', [App\Http\Controllers\QuotationController::class, 'mapLead'])->middleware('can:quotations.create')->name('map-lead');
            Route::post('/{quotation}/convert-to-invoice', [App\Http\Controllers\QuotationController::class, 'convertToInvoice'])->middleware('can:accounts_invoices.create')->name('convert-to-invoice');
            Route::post('/{quotation}/post-to-zoho', [App\Http\Controllers\QuotationController::class, 'postToZoho'])->middleware('can:quotations.create')->name('post-to-zoho');
        });

        // Accounts Sales Group (Invoices)
        Route::prefix('sales')->name('sales.')->group(function () {
            Route::prefix('invoices')->name('invoices.')->group(function () {
                Route::get('/', [App\Http\Controllers\InvoiceController::class, 'index'])->middleware('can:accounts_invoices.view')->name('index');
                Route::get('/create', [App\Http\Controllers\InvoiceController::class, 'create'])->middleware('can:accounts_invoices.create')->name('create');
                Route::post('/', [App\Http\Controllers\InvoiceController::class, 'store'])->middleware('can:accounts_invoices.create')->name('store');
                Route::get('/customer-details/{customer}', [App\Http\Controllers\InvoiceController::class, 'getCustomerDetails'])->middleware('can:accounts_invoices.view')->name('customer-details');
                Route::get('/item-details/{item}', [App\Http\Controllers\InvoiceController::class, 'getItemDetails'])->middleware('can:accounts_invoices.view')->name('item-details');
                Route::get('/{invoice}', [App\Http\Controllers\InvoiceController::class, 'show'])->middleware('can:accounts_invoices.view')->name('show');
                Route::get('/{invoice}/edit', [App\Http\Controllers\InvoiceController::class, 'edit'])->middleware('can:accounts_invoices.edit')->name('edit');
                Route::put('/{invoice}', [App\Http\Controllers\InvoiceController::class, 'update'])->middleware('can:accounts_invoices.edit')->name('update');
                Route::patch('/{invoice}/update-sales-person', [App\Http\Controllers\InvoiceController::class, 'updateSalesPerson'])->middleware('can:accounts_invoices.edit')->name('update-sales-person');
                Route::patch('/{invoice}/map-lead', [App\Http\Controllers\InvoiceController::class, 'mapLead'])->middleware('can:accounts_invoices.edit')->name('map-lead');
                Route::delete('/{invoice}', [App\Http\Controllers\InvoiceController::class, 'destroy'])->middleware('can:accounts_invoices.delete')->name('destroy');
                Route::get('/{invoice}/print', [App\Http\Controllers\InvoiceController::class, 'print'])->middleware('can:accounts_invoices.view')->name('print');
                Route::get('/{invoice}/pdf', [App\Http\Controllers\InvoiceController::class, 'downloadPdf'])->middleware('can:accounts_invoices.view')->name('pdf');
                Route::post('/{invoice}/send-email', [App\Http\Controllers\InvoiceController::class, 'sendEmail'])->middleware('can:accounts_invoices.view')->name('send-email');
                Route::post('/{invoice}/payments', [App\Http\Controllers\InvoicePaymentController::class, 'store'])->middleware('can:accounts_payments.create')->name('payments.store');
                Route::delete('/{invoice}/payments/{payment}', [App\Http\Controllers\InvoicePaymentController::class, 'destroy'])->middleware('can:accounts_payments.delete')->name('payments.destroy');
                Route::post('/{invoice}/credit-notes', [App\Http\Controllers\CreditNoteController::class, 'storeForInvoice'])->middleware('can:accounts_credit_notes.create')->name('credit-notes.store');
                Route::post('/{invoice}/post-to-zoho', [App\Http\Controllers\InvoiceController::class, 'postToZoho'])->middleware('can:accounts_invoices.edit')->name('post-to-zoho');
            });

            // Sales Payments Received against Invoices
            Route::prefix('payments')->name('payments.')->group(function () {
                Route::get('/', [App\Http\Controllers\InvoicePaymentController::class, 'index'])->middleware('can:accounts_payments.view')->name('index');
                Route::delete('/{payment}', [App\Http\Controllers\InvoicePaymentController::class, 'destroyStandalone'])->middleware('can:accounts_payments.delete')->name('destroy');
            });

            // Sales Credit Notes (CN)
            Route::prefix('credit-notes')->name('credit-notes.')->group(function () {
                Route::get('/', [App\Http\Controllers\CreditNoteController::class, 'index'])->middleware('can:accounts_credit_notes.view')->name('index');
                Route::get('/create', [App\Http\Controllers\CreditNoteController::class, 'create'])->middleware('can:accounts_credit_notes.create')->name('create');
                Route::post('/', [App\Http\Controllers\CreditNoteController::class, 'storeStandalone'])->middleware('can:accounts_credit_notes.create')->name('store');
                Route::get('/{creditNote}', [App\Http\Controllers\CreditNoteController::class, 'show'])->middleware('can:accounts_credit_notes.view')->name('show');
                Route::get('/{creditNote}/print', [App\Http\Controllers\CreditNoteController::class, 'print'])->middleware('can:accounts_credit_notes.view')->name('print');
                Route::post('/{creditNote}/void', [App\Http\Controllers\CreditNoteController::class, 'toggleVoid'])->middleware('can:accounts_credit_notes.edit')->name('void');
                Route::delete('/{creditNote}', [App\Http\Controllers\CreditNoteController::class, 'destroy'])->middleware('can:accounts_credit_notes.delete')->name('destroy');
            });
        });

        // Purchase Orders (PO Orders)
        Route::prefix('purchase-orders')->name('purchase-orders.')->group(function () {
            Route::get('/', [App\Http\Controllers\PurchaseOrderController::class, 'index'])->middleware('can:accounts_purchase_orders.view')->name('index');
            Route::get('/create', [App\Http\Controllers\PurchaseOrderController::class, 'create'])->middleware('can:accounts_purchase_orders.create')->name('create');
            Route::post('/', [App\Http\Controllers\PurchaseOrderController::class, 'store'])->middleware('can:accounts_purchase_orders.create')->name('store');
            Route::get('/{purchaseOrder}', [App\Http\Controllers\PurchaseOrderController::class, 'show'])->middleware('can:accounts_purchase_orders.view')->name('show');
            Route::get('/{purchaseOrder}/edit', [App\Http\Controllers\PurchaseOrderController::class, 'edit'])->middleware('can:accounts_purchase_orders.edit')->name('edit');
            Route::put('/{purchaseOrder}', [App\Http\Controllers\PurchaseOrderController::class, 'update'])->middleware('can:accounts_purchase_orders.edit')->name('update');
            Route::delete('/{purchaseOrder}', [App\Http\Controllers\PurchaseOrderController::class, 'destroy'])->middleware('can:accounts_purchase_orders.delete')->name('destroy');
            Route::get('/{purchaseOrder}/print', [App\Http\Controllers\PurchaseOrderController::class, 'print'])->middleware('can:accounts_purchase_orders.view')->name('print');
            Route::patch('/{purchaseOrder}/update-status', [App\Http\Controllers\PurchaseOrderController::class, 'updateStatus'])->middleware('can:accounts_purchase_orders.edit')->name('update-status');
        });

        // Accounts Expenses CRUD
        Route::prefix('expenses')->name('expenses.')->group(function () {
            Route::get('/', [App\Http\Controllers\AccountExpenseController::class, 'index'])->middleware('can:accounts_expenses.view')->name('index');
            Route::get('/create', [App\Http\Controllers\AccountExpenseController::class, 'create'])->middleware('can:accounts_expenses.create')->name('create');
            Route::post('/', [App\Http\Controllers\AccountExpenseController::class, 'store'])->middleware('can:accounts_expenses.create')->name('store');
            Route::post('/sync-recurring', [App\Http\Controllers\AccountExpenseController::class, 'syncRecurring'])->middleware('can:accounts_expenses.create')->name('sync-recurring');
            Route::get('/pivot', [App\Http\Controllers\AccountExpenseController::class, 'pivot'])->middleware('can:accounts_expenses.view')->name('pivot');
            Route::get('/{expense}', [App\Http\Controllers\AccountExpenseController::class, 'show'])->middleware('can:accounts_expenses.view')->name('show');
            Route::get('/{expense}/edit', [App\Http\Controllers\AccountExpenseController::class, 'edit'])->middleware('can:accounts_expenses.edit')->name('edit');
            Route::put('/{expense}', [App\Http\Controllers\AccountExpenseController::class, 'update'])->middleware('can:accounts_expenses.edit')->name('update');
            Route::delete('/{expense}', [App\Http\Controllers\AccountExpenseController::class, 'destroy'])->middleware('can:accounts_expenses.delete')->name('destroy');
            Route::delete('/{expense}/attachments/{index}', [App\Http\Controllers\AccountExpenseController::class, 'deleteAttachment'])->middleware('can:accounts_expenses.delete')->name('attachments.destroy');
        });

        // Accounts Reports Group
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [App\Http\Controllers\AccountExpenseReportController::class, 'index'])->middleware('can:accounts_reports.view')->name('index');
            Route::get('/customer-balance-sheet', [App\Http\Controllers\CustomerBalanceSheetController::class, 'index'])->middleware('can:accounts_reports.view')->name('customer-balance-sheet');
            Route::get('/customer-balance-sheet/export-pdf', [App\Http\Controllers\CustomerBalanceSheetController::class, 'exportPdf'])->middleware('can:accounts_reports.view')->name('customer-balance-sheet.export-pdf');
            Route::get('/customer-balance-sheet/print', [App\Http\Controllers\CustomerBalanceSheetController::class, 'print'])->middleware('can:accounts_reports.view')->name('customer-balance-sheet.print');

            // Expense Category Wise Report
            Route::get('/expense-category-wise', [App\Http\Controllers\AccountExpenseReportController::class, 'categoryWise'])->middleware('can:accounts_reports.view')->name('expense-category-wise');
            Route::get('/expense-category-wise/export-excel', [App\Http\Controllers\AccountExpenseReportController::class, 'exportCategoryWiseExcel'])->middleware('can:accounts_reports.view')->name('expense-category-wise.export-excel');
            Route::get('/expense-category-wise/export-pdf', [App\Http\Controllers\AccountExpenseReportController::class, 'exportCategoryWisePdf'])->middleware('can:accounts_reports.view')->name('expense-category-wise.export-pdf');

            // Expense Subcategory Wise Report
            Route::get('/expense-subcategory-wise', [App\Http\Controllers\AccountExpenseReportController::class, 'subcategoryWise'])->middleware('can:accounts_reports.view')->name('expense-subcategory-wise');
            Route::get('/expense-subcategory-wise/export-excel', [App\Http\Controllers\AccountExpenseReportController::class, 'exportSubcategoryWiseExcel'])->middleware('can:accounts_reports.view')->name('expense-subcategory-wise.export-excel');
            Route::get('/expense-subcategory-wise/export-pdf', [App\Http\Controllers\AccountExpenseReportController::class, 'exportSubcategoryWisePdf'])->middleware('can:accounts_reports.view')->name('expense-subcategory-wise.export-pdf');

            // Profit & Loss (P & L) Report
            Route::get('/profit-and-loss', [App\Http\Controllers\AccountExpenseReportController::class, 'profitAndLoss'])->middleware('can:accounts_reports.view')->name('profit-and-loss');
            Route::get('/profit-and-loss/export-excel', [App\Http\Controllers\AccountExpenseReportController::class, 'exportProfitAndLossExcel'])->middleware('can:accounts_reports.view')->name('profit-and-loss.export-excel');
            Route::get('/profit-and-loss/export-pdf', [App\Http\Controllers\AccountExpenseReportController::class, 'exportProfitAndLossPdf'])->middleware('can:accounts_reports.view')->name('profit-and-loss.export-pdf');
        });

        // Zoho Books Migration / Integration Group
        Route::prefix('zoho')->name('zoho.')->group(function () {
            Route::get('/', [App\Http\Controllers\ZohoBooksController::class, 'index'])->middleware('can:accounts_zoho.view')->name('index');
            Route::get('/settings', [App\Http\Controllers\ZohoBooksController::class, 'settings'])->middleware('can:accounts_zoho.view')->name('settings');
            Route::post('/settings', [App\Http\Controllers\ZohoBooksController::class, 'updateSettings'])->middleware('can:accounts_zoho.edit')->name('settings.update');
            Route::get('/oauth/redirect', [App\Http\Controllers\ZohoBooksController::class, 'oauthRedirect'])->middleware('can:accounts_zoho.edit')->name('oauth.redirect');
            Route::get('/callback', [App\Http\Controllers\ZohoBooksController::class, 'oauthCallback'])->middleware('can:accounts_zoho.edit')->name('oauth.callback');
            Route::post('/manual-token', [App\Http\Controllers\ZohoBooksController::class, 'manualToken'])->middleware('can:accounts_zoho.edit')->name('manual-token');
            Route::post('/select-organization', [App\Http\Controllers\ZohoBooksController::class, 'selectOrganization'])->middleware('can:accounts_zoho.edit')->name('select-organization');
            Route::post('/fetch-organizations', [App\Http\Controllers\ZohoBooksController::class, 'fetchOrganizations'])->middleware('can:accounts_zoho.edit')->name('fetch-organizations');
            Route::get('/test-connection', [App\Http\Controllers\ZohoBooksController::class, 'testConnection'])->middleware('can:accounts_zoho.view')->name('test-connection');
            Route::post('/disconnect', [App\Http\Controllers\ZohoBooksController::class, 'disconnect'])->middleware('can:accounts_zoho.delete')->name('disconnect');

            // Invoices
            Route::get('/invoices', [App\Http\Controllers\ZohoBooksController::class, 'invoices'])->middleware('can:accounts_zoho.view')->name('invoices');
            Route::get('/invoices/{id}', [App\Http\Controllers\ZohoBooksController::class, 'showInvoice'])->middleware('can:accounts_zoho.view')->name('show-invoice');
            Route::post('/invoices/sync', [App\Http\Controllers\ZohoBooksController::class, 'syncInvoices'])->middleware('can:accounts_zoho.create')->name('invoices.sync');
            Route::post('/invoices/{id}/migrate', [App\Http\Controllers\ZohoBooksController::class, 'migrateInvoice'])->middleware('can:accounts_zoho.edit')->name('invoices.migrate');
            Route::post('/invoices/bulk-migrate', [App\Http\Controllers\ZohoBooksController::class, 'bulkMigrateInvoices'])->middleware('can:accounts_zoho.edit')->name('invoices.bulk-migrate');
            Route::post('/invoices/migrate-batch', [App\Http\Controllers\ZohoBooksController::class, 'batchMigrateInvoices'])->middleware('can:accounts_zoho.edit')->name('invoices.migrate-batch');

            // Expenses
            Route::get('/expenses', [App\Http\Controllers\ZohoBooksController::class, 'expenses'])->middleware('can:accounts_zoho.view')->name('expenses');
            Route::post('/expenses/sync', [App\Http\Controllers\ZohoBooksController::class, 'syncExpenses'])->middleware('can:accounts_zoho.create')->name('expenses.sync');
            Route::post('/expenses/{id}/migrate', [App\Http\Controllers\ZohoBooksController::class, 'migrateExpense'])->middleware('can:accounts_zoho.edit')->name('expenses.migrate');
            Route::post('/expenses/bulk-migrate', [App\Http\Controllers\ZohoBooksController::class, 'bulkMigrateExpenses'])->middleware('can:accounts_zoho.edit')->name('expenses.bulk-migrate');
            Route::post('/expenses/migrate-batch', [App\Http\Controllers\ZohoBooksController::class, 'batchMigrateExpenses'])->middleware('can:accounts_zoho.edit')->name('expenses.migrate-batch');

            // Payment Collections (Customer Payments)
            Route::prefix('payments')->group(function () {
                Route::get('/', [App\Http\Controllers\ZohoBooksController::class, 'payments'])->middleware('can:accounts_zoho.view')->name('payments');
                Route::post('/sync', [App\Http\Controllers\ZohoBooksController::class, 'syncPayments'])->middleware('can:accounts_zoho.create')->name('payments.sync');
                Route::post('/{id}/migrate', [App\Http\Controllers\ZohoBooksController::class, 'migratePayment'])->middleware('can:accounts_zoho.edit')->name('payments.migrate');
                Route::post('/bulk-migrate', [App\Http\Controllers\ZohoBooksController::class, 'bulkMigratePayments'])->middleware('can:accounts_zoho.edit')->name('payments.bulk-migrate');
                Route::post('/migrate-batch', [App\Http\Controllers\ZohoBooksController::class, 'batchMigratePayments'])->middleware('can:accounts_zoho.edit')->name('payments.migrate-batch');
            });

            // Quotations / Estimates
            Route::prefix('quotations')->group(function () {
                Route::get('/', [App\Http\Controllers\ZohoBooksController::class, 'quotations'])->middleware('can:accounts_zoho.view')->name('quotations');
                Route::get('/{id}', [App\Http\Controllers\ZohoBooksController::class, 'showQuotation'])->middleware('can:accounts_zoho.view')->name('show-quotation');
                Route::post('/sync', [App\Http\Controllers\ZohoBooksController::class, 'syncQuotations'])->middleware('can:accounts_zoho.create')->name('quotations.sync');
                Route::post('/{id}/migrate', [App\Http\Controllers\ZohoBooksController::class, 'migrateQuotation'])->middleware('can:accounts_zoho.edit')->name('quotations.migrate');
                Route::post('/bulk-migrate', [App\Http\Controllers\ZohoBooksController::class, 'bulkMigrateQuotations'])->middleware('can:accounts_zoho.edit')->name('quotations.bulk-migrate');
                Route::post('/migrate-batch', [App\Http\Controllers\ZohoBooksController::class, 'batchMigrateQuotations'])->middleware('can:accounts_zoho.edit')->name('quotations.migrate-batch');
            });

            // Global Auto-Map all unmapped invoices & quotations to CRM Leads
            Route::post('/auto-map-leads', [App\Http\Controllers\ZohoBooksController::class, 'autoMapLeads'])->middleware('can:accounts_zoho.edit')->name('auto-map-leads');
        });
    });

    // Friendly redirects for Expense Reports without /accounts prefix
    Route::redirect('/reports/expense-category-wise', '/accounts/reports/expense-category-wise');
    Route::redirect('/reports/expense-subcategory-wise', '/accounts/reports/expense-subcategory-wise');

    Route::get('/reports/crm/payment-collection', [CrmReportController::class, 'paymentCollection'])
        ->name('reports.crm.payment-collection');
    Route::post('/reports/crm/payment-collection/{payment}/update', [CrmReportController::class, 'updatePaymentCollection'])
        ->name('reports.crm.payment-collection.update');
    Route::delete('/reports/crm/payment-collection/{payment}/delete', [CrmReportController::class, 'destroyPaymentCollection'])
        ->name('reports.crm.payment-collection.delete');
    Route::get('/reports/crm/payment-collection/preview', [CrmReportController::class, 'previewPaymentCollection'])
        ->name('reports.crm.payment-collection.preview');
    Route::get('/reports/crm/payment-collection/export', [CrmReportController::class, 'exportPaymentCollection'])
        ->name('reports.crm.payment-collection.export');
    Route::get('/reports/crm/branch-comparison', [CrmReportController::class, 'branchComparison'])
        ->name('reports.crm.branch-comparison');
    Route::get('/reports/crm/branch-comparison/export', [CrmReportController::class, 'exportBranchComparison'])
        ->name('reports.crm.branch-comparison.export');
    Route::get('/reports/crm/smm', [CrmReportController::class, 'smmReport'])
        ->name('reports.crm.smm');
    Route::get('/reports/crm/smm/export', [CrmReportController::class, 'exportSmmReport'])
        ->name('reports.crm.smm.export');
    Route::get('/reports/crm/sales-comparison', [CrmReportController::class, 'salesComparison'])
        ->name('reports.crm.sales-comparison');
    Route::get('/reports/crm/sales-comparison/export', [CrmReportController::class, 'exportSalesComparison'])
        ->name('reports.crm.sales-comparison.export');
    Route::get('/reports/crm/outstanding', [CrmReportController::class, 'outstandingReport'])
        ->name('reports.crm.outstanding');
    Route::get('/reports/crm/outstanding/preview', [CrmReportController::class, 'previewOutstandingReport'])
        ->name('reports.crm.outstanding.preview');
    Route::get('/reports/crm/outstanding/export', [CrmReportController::class, 'exportOutstandingReport'])
        ->name('reports.crm.outstanding.export');
    Route::get('/lag-management', [LagManagementController::class, 'index'])
        ->name('lag-management.index');
    Route::post('/lag-management/quick-resolve', [LagManagementController::class, 'quickResolve'])
        ->name('lag-management.quick-resolve');
    Route::post('/ovp-module/{productionInitiation}/allocate', [OvpModuleController::class, 'allocate'])
        ->middleware('can:ovp_module.menuview')
        ->name('ovp-module.allocate');
    Route::post('/ovp-module/{productionInitiation}/review', [OvpModuleController::class, 'review'])
        ->middleware('can:ovp_module.menuview')
        ->name('ovp-module.review');

    Route::get('/production-approvals', [ProductionApprovalController::class, 'index'])
        ->middleware('can:production_approval_module.menuview')
        ->name('production-approvals.index');
    Route::post('/production-approvals/{productionInitiation}/review', [ProductionApprovalController::class, 'review'])
        ->middleware('can:production_approval_module.menuview')
        ->name('production-approvals.review');
    Route::group(['middleware' => function ($request, $next) {
        abort_unless(auth()->user()?->canAccessProjectsModule(), 403);

        return $next($request);
    }], function () {
        Route::get('/projects/dashboard', [ProjectController::class, 'dashboard'])
            ->name('projects.dashboard');
        Route::get('/projects/my-accounts', [ProjectController::class, 'myAccounts'])
            ->name('projects.my-accounts');
        Route::get('/projects/my-accounts/{lead}', [ProjectController::class, 'showMyAccount'])
            ->name('projects.my-accounts.show');
        Route::get('/projects/smm-sheet', [SmmSheetController::class, 'index'])
            ->name('projects.smm-sheet');
        Route::get('/projects/smm-sheet/export', [SmmSheetController::class, 'export'])
            ->name('projects.smm-sheet.export');
        Route::post('/projects/smm-sheet/entry', [SmmSheetController::class, 'storeEntry'])
            ->name('projects.smm-sheet.entry');
        Route::get('/projects/smm-sheet/{smmSheet}/history', [SmmSheetController::class, 'history'])
            ->name('projects.smm-sheet.history');
        Route::get('/projects/smm-sheet/active-accounts', [SmmSheetController::class, 'activeAccounts'])
            ->name('projects.smm-sheet.active-accounts');
        Route::get('/projects/campaigns', [CustomerCampaignController::class, 'index'])
            ->name('projects.campaigns.index');
        Route::get('/projects/campaigns/{lead}', [CustomerCampaignController::class, 'show'])
            ->name('projects.campaigns.show');
        Route::get('/projects/technicalseo', [ProjectController::class, 'indexTechnicalSeo'])
            ->name('projects.technicalseo.index');
        Route::get('/projects/technicalseo/{lead}', [ProjectController::class, 'showTechnicalSeo'])
            ->name('projects.technicalseo.show');
        Route::post('/projects/campaigns/{lead}', [CustomerCampaignController::class, 'store'])
            ->name('projects.campaigns.store');
        Route::put('/projects/campaigns/{campaign}', [CustomerCampaignController::class, 'update'])
            ->name('projects.campaigns.update');
        Route::delete('/projects/campaigns/{campaign}', [CustomerCampaignController::class, 'destroy'])
            ->name('projects.campaigns.destroy');
        Route::post('/projects/campaigns/{campaign}/toggle-status', [CustomerCampaignController::class, 'toggleStatus'])
            ->name('projects.campaigns.toggle-status');
        Route::post('/projects/campaigns/{campaign}/pause', [CustomerCampaignController::class, 'pause'])
            ->name('projects.campaigns.pause');
        Route::post('/projects/campaigns/{campaign}/resume', [CustomerCampaignController::class, 'resume'])
            ->name('projects.campaigns.resume');
        Route::post('/projects/campaigns/{campaign}/extend', [CustomerCampaignController::class, 'extend'])
            ->name('projects.campaigns.extend');
        Route::post('/projects/campaigns/{campaign}/stop', [CustomerCampaignController::class, 'stop'])
            ->name('projects.campaigns.stop');
        Route::post('/projects/dashboard/update-planned-task', [ProjectController::class, 'updatePlannedTask'])
            ->name('projects.dashboard.update-planned-task');
        Route::post('/projects/dashboard/allocate-task', [ProjectController::class, 'allocateDailyTask'])
            ->name('projects.dashboard.allocate-task');

        Route::get('/projects/tasks', [ProductionTaskController::class, 'index'])
            ->middleware('can:tasks.view')
            ->name('projects.tasks.index');
        Route::get('/projects/tasks/create', [ProductionTaskController::class, 'create'])
            ->middleware('can:tasks.create')
            ->name('projects.tasks.create');
        Route::post('/projects/tasks', [ProductionTaskController::class, 'store'])
            ->middleware('can:tasks.create')
            ->name('projects.tasks.store');
        Route::post('/projects/tasks/support-task', [ProductionTaskController::class, 'storeSupportTask'])
            ->middleware('can:tasks.create')
            ->name('projects.tasks.support-task.store');
        Route::patch('/projects/tasks/{task}/status', [ProductionTaskController::class, 'updateStatus'])
            ->middleware('can:tasks.edit')
            ->name('projects.tasks.update-status');
        Route::post('/projects/tasks/statuses', [ProductionTaskController::class, 'storeStatus'])
            ->middleware('can:tasks.edit')
            ->name('projects.tasks.statuses.store');
        Route::post('/projects/tasks/statuses/reorder', [ProductionTaskController::class, 'reorderStatuses'])
            ->middleware('can:tasks.edit')
            ->name('projects.tasks.statuses.reorder');
        Route::patch('/projects/tasks/statuses/{taskStatus}', [ProductionTaskController::class, 'updateKanbanStatus'])
            ->middleware('can:tasks.edit')
            ->name('projects.tasks.statuses.update');
        Route::delete('/projects/tasks/statuses/{taskStatus}', [ProductionTaskController::class, 'destroyStatus'])
            ->middleware('can:tasks.edit')
            ->name('projects.tasks.statuses.destroy');
        Route::delete('/projects/tasks/{task}', [ProductionTaskController::class, 'destroy'])
            ->middleware('can:tasks.delete')
            ->name('projects.tasks.destroy');

        Route::get('/projects/timesheets', [ProjectController::class, 'timesheets'])
            ->middleware('can:timesheets.view')
            ->name('projects.timesheets');
        Route::post('/projects/timesheets', [ProjectController::class, 'storeTimesheet'])
            ->middleware('can:timesheets.create')
            ->name('projects.timesheets.store');
        Route::patch('/projects/timesheets/{timesheet}/status', [ProjectController::class, 'updateTimesheetStatus'])
            ->middleware('can:timesheets.edit')
            ->name('projects.timesheets.update-status');
        Route::post('/projects/timesheets/{timesheet}/review-poster', [ProjectController::class, 'reviewPosterTimesheet'])
            ->name('projects.timesheets.review-poster');
        Route::post('/projects/timesheets/{timesheet}/dm-post-proof', [ProjectController::class, 'uploadDmPostProof'])
            ->name('projects.timesheets.dm-post-proof');
        Route::get('/projects-details', [ProjectController::class, 'index'])
            ->name('projects.index');
        Route::post('/projects-details/bulk-allocate', [ProjectController::class, 'bulkAllocate'])
            ->name('projects.bulk-allocate');
        Route::get('/projects-details/{productionInitiation}', [ProjectController::class, 'show'])
            ->name('projects.show');
        Route::post('/projects-details/{productionInitiation}/allocate', [ProjectController::class, 'allocate'])
            ->name('projects.allocate');
        Route::post('/projects-details/{productionInitiation}/employee-allocate', [ProjectController::class, 'allocateEmployees'])
            ->name('projects.employee-allocate');
        Route::post('/projects-details/{productionInitiation}/schedule', [ProjectController::class, 'updateSchedule'])
            ->name('projects.schedule.update');
        Route::post('/projects-details/{productionInitiation}/updates', [ProjectController::class, 'storeUpdate'])
            ->name('projects.updates.store');
        Route::post('/projects-details/{productionInitiation}/move-to-testing', [ProjectController::class, 'moveToTesting'])
            ->name('projects.move-to-testing');
        Route::post('/projects-details/{productionInitiation}/bugs', [ProjectController::class, 'storeBug'])
            ->name('projects.bugs.store');
        Route::post('/projects-details/{productionInitiation}/documents', [ProjectController::class, 'storeDocument'])
            ->name('projects.documents.store');
        Route::delete('/projects-details/{productionInitiation}/documents/{document}', [ProjectController::class, 'destroyDocument'])
            ->name('projects.documents.destroy');
        Route::get('/testing-details/{productionInitiation}', [ProjectController::class, 'testingDetails'])
            ->name('projects.testing-details');
        Route::get('/testing-details/{productionInitiation}/summary-report', [ProjectController::class, 'testingSummaryReport'])
            ->name('projects.testing-summary-report');
        Route::get('/testing-details/{productionInitiation}/summary-report/export-pdf', [ProjectController::class, 'exportTestingSummaryReportPdf'])
            ->name('projects.testing-summary-report.export-pdf');
        Route::post('/testing-details/{productionInitiation}/status', [ProjectController::class, 'updateTestingStatus'])
            ->name('projects.testing-details.update-status');
        Route::patch('/testing-details/bugs/{bug}/status', [ProjectController::class, 'updateBugStatus'])
            ->name('projects.bugs.update-status');
        Route::post('/projects-details/updates/quick', [ProjectController::class, 'storeQuickUpdate'])
            ->name('projects.updates.quick-store');
        Route::patch('/projects-details/{productionInitiation}/content-calendar-sheet', [ProjectController::class, 'updateContentCalendarSheet'])
            ->name('projects.content-calendar-sheet.update');
        Route::patch('/projects-details/{productionInitiation}/content-calendar-approve', [ProjectController::class, 'approveContentCalendar'])
            ->name('projects.content-calendar.approve');
        Route::get('/projects-details/{productionInitiation}/content-calendar-data', [ProjectController::class, 'fetchContentCalendarData'])
            ->name('projects.content-calendar-data');
        Route::post('/projects-details/{productionInitiation}/prospect', [ProjectController::class, 'updateProspect'])
            ->name('projects.prospect.update');
    });

    Route::prefix('authentications')->name('auth.')->group(function () {
        Route::get('/roles', [RolePermissionController::class, 'rolesIndex'])->middleware('can:roles.view')->name('roles.index');
        Route::get('/roles/create', [RolePermissionController::class, 'rolesCreate'])->middleware('can:roles.manage')->name('roles.create');
        Route::post('/roles', [RolePermissionController::class, 'rolesStore'])->middleware('can:roles.manage')->name('roles.store');
        Route::get('/roles/{role}/edit', [RolePermissionController::class, 'rolesEdit'])->middleware('can:roles.manage')->name('roles.edit');
        Route::put('/roles/{role}', [RolePermissionController::class, 'rolesUpdate'])->middleware('can:roles.manage')->name('roles.update');
        Route::get('/roles/{role}/permissions', [RolePermissionController::class, 'rolesPermissionsEdit'])->middleware('can:roles.manage')->name('roles.permissions.edit');
        Route::put('/roles/{role}/permissions', [RolePermissionController::class, 'rolesPermissionsUpdate'])->middleware('can:roles.manage')->name('roles.permissions.update');
        Route::delete('/roles/{role}', [RolePermissionController::class, 'rolesDestroy'])->middleware('can:roles.manage')->name('roles.destroy');

        Route::get('/permissions', [RolePermissionController::class, 'permissionsIndex'])->middleware('can:permissions.view')->name('permissions.index');
        Route::get('/permissions/create', [RolePermissionController::class, 'permissionsCreate'])->middleware('can:permissions.manage')->name('permissions.create');
        Route::post('/permissions', [RolePermissionController::class, 'permissionsStore'])->middleware('can:permissions.manage')->name('permissions.store');
        Route::get('/permissions/{permission}/edit', [RolePermissionController::class, 'permissionsEdit'])->middleware('can:permissions.manage')->name('permissions.edit');
        Route::put('/permissions/{permission}', [RolePermissionController::class, 'permissionsUpdate'])->middleware('can:permissions.manage')->name('permissions.update');
        Route::delete('/permissions/{permission}', [RolePermissionController::class, 'permissionsDestroy'])->middleware('can:permissions.manage')->name('permissions.destroy');

        Route::get('/role-mappings', [AccessMappingController::class, 'roleIndex'])->middleware('can:roles.view')->name('role-mappings.index');
        Route::put('/role-mappings', [AccessMappingController::class, 'roleUpdate'])->middleware('can:roles.manage')->name('role-mappings.update');
        Route::get('/user-mappings', [AccessMappingController::class, 'userIndex'])->middleware('can:users.view')->name('user-mappings.index');
        Route::get('/production-mappings', [AccessMappingController::class, 'productionIndex'])->middleware('can:users.view')->name('production-mappings.index');
        Route::get('/production-mappings/{department}', [AccessMappingController::class, 'productionShow'])->middleware('can:users.view')->name('production-mappings.show');
        Route::put('/production-mappings/{department}', [AccessMappingController::class, 'productionUpdate'])->middleware('can:users.manage')->name('production-mappings.update');
        Route::post('/user-mappings', [AccessMappingController::class, 'userUpdate'])->middleware('can:users.manage')->name('user-mappings.update');
        Route::delete('/user-mappings/{mapping}', [AccessMappingController::class, 'userDestroy'])->middleware('can:users.manage')->name('user-mappings.destroy');

        Route::post('/users/{user}/assign-role', [RolePermissionController::class, 'assignUserRole'])->middleware('can:users.manage')->name('users.assign-role');
    });

    Route::prefix('users')->name('users.')->middleware(['auth'])->group(function () {

    // List, Create, Store, Show, Edit, Update, Delete
    Route::get('/',              [UserController::class, 'index'])->middleware('can:users.view')->name('index');
    Route::get('/create',        [UserController::class, 'create'])->middleware('can:users.manage')->name('create');
    Route::post('/',             [UserController::class, 'store'])->middleware('can:users.manage')->name('store');
    Route::get('/{user}',        [UserController::class, 'show'])->middleware('can:users.view')->name('show');
    Route::get('/{user}/edit',   [UserController::class, 'edit'])->middleware('can:users.manage')->name('edit');
    Route::put('/{user}',        [UserController::class, 'update'])->middleware('can:users.manage')->name('update');
    Route::delete('/{user}',     [UserController::class, 'destroy'])->middleware('can:users.manage')->name('destroy');

    // Extra actions
    Route::get('/{user}/deactivation-check', [UserController::class, 'deactivationCheck'])->middleware('can:users.manage')->name('deactivation-check');
    Route::patch('/{user}/toggle-status',  [UserController::class, 'toggleStatus'])->middleware('can:users.manage')->name('toggle-status');
    Route::post('/{user}/reset-password',  [UserController::class, 'resetPassword'])->middleware('can:users.manage')->name('reset-password');
});

    Route::get('/companies', [CompanyController::class, 'index'])->middleware('can:companies.view')->name('companies.index');
    Route::get('/companies/create', [CompanyController::class, 'create'])->middleware('can:companies.create')->name('companies.create');
    Route::post('/companies', [CompanyController::class, 'store'])->middleware('can:companies.create')->name('companies.store');
    Route::get('/companies/go/{goId}', [CompanyController::class, 'showGo'])->middleware('can:companies.view')->name('companies.go.show');
    Route::get('/companies/go/{goId}/edit', [CompanyController::class, 'editGo'])->middleware('can:companies.manage')->name('companies.go.edit');
    Route::put('/companies/go/{goId}', [CompanyController::class, 'updateGo'])->middleware('can:companies.manage')->name('companies.go.update');
    Route::get('/companies/{company}', [CompanyController::class, 'show'])->middleware('can:companies.view')->name('companies.show');
    Route::get('/companies/{company}/edit', [CompanyController::class, 'edit'])->middleware('can:companies.manage')->name('companies.edit');
    Route::put('/companies/{company}', [CompanyController::class, 'update'])->middleware('can:companies.manage')->name('companies.update');
    Route::post('/companies/{company}/extend-trial', [CompanyController::class, 'extendTrial'])->middleware('can:companies.view')->name('companies.extend-trial');
    Route::delete('/companies/{company}', [CompanyController::class, 'destroy'])->middleware('can:companies.manage')->name('companies.destroy');
    Route::get('/hrms/dashboard', [App\Http\Controllers\HRMS\DashboardController::class, 'index'])->name('hrms.dashboard');
    Route::get('/hrms/calendar', [\App\Http\Controllers\HRMS\HrmsCalendarController::class, 'index'])->name('hrms.calendar.index');
    Route::post('/hrms/tasks', [App\Http\Controllers\HRMS\DashboardController::class, 'storeTask'])->name('hrms.tasks.store');
    Route::patch('/hrms/tasks/{task}/complete', [App\Http\Controllers\HRMS\DashboardController::class, 'completeTask'])->name('hrms.tasks.complete');
    Route::delete('/hrms/tasks/{task}', [App\Http\Controllers\HRMS\DashboardController::class, 'destroyTask'])->name('hrms.tasks.destroy');

    // Expense Requests
    Route::prefix('hrms/expense-requests')->name('hrms.expense-requests.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ExpenseRequestController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\ExpenseRequestController::class, 'store'])->name('store');
        Route::get('/{expenseRequest}/email-approve', [\App\Http\Controllers\ExpenseRequestController::class, 'emailApprove'])->name('email-approve');
        Route::get('/{expenseRequest}/email-reject', [\App\Http\Controllers\ExpenseRequestController::class, 'emailRejectPage'])->name('email-reject');
        Route::post('/{expenseRequest}/approve', [\App\Http\Controllers\ExpenseRequestController::class, 'approve'])->name('approve');
        Route::post('/{expenseRequest}/reject', [\App\Http\Controllers\ExpenseRequestController::class, 'reject'])->name('reject');
    });
    
    // Petty Cash Report & Transactions
    Route::get('/hrms/petty-cash', [\App\Http\Controllers\HRMS\PettyCashController::class, 'report'])->name('hrms.petty-cash.index');
    Route::post('/hrms/petty-cash', [\App\Http\Controllers\HRMS\PettyCashController::class, 'store'])->name('hrms.petty-cash.store');
    Route::put('/hrms/petty-cash/{entry}', [\App\Http\Controllers\HRMS\PettyCashController::class, 'update'])->name('hrms.petty-cash.update');
    Route::delete('/hrms/petty-cash/{entry}', [\App\Http\Controllers\HRMS\PettyCashController::class, 'destroy'])->name('hrms.petty-cash.destroy');
    Route::get('/hrms/petty-cash/export-excel', [\App\Http\Controllers\HRMS\PettyCashController::class, 'exportExcel'])->name('hrms.petty-cash.export-excel');
    Route::get('/hrms/petty-cash/export-pdf', [\App\Http\Controllers\HRMS\PettyCashController::class, 'exportPdf'])->name('hrms.petty-cash.export-pdf');

    // Rani Petty Cash Entries
    Route::post('/hrms/petty-cash/rani', [\App\Http\Controllers\HRMS\PettyCashController::class, 'storeRani'])->name('hrms.petty-cash.rani.store');
    Route::put('/hrms/petty-cash/rani/{raniEntry}', [\App\Http\Controllers\HRMS\PettyCashController::class, 'updateRani'])->name('hrms.petty-cash.rani.update');
    Route::delete('/hrms/petty-cash/rani/{raniEntry}', [\App\Http\Controllers\HRMS\PettyCashController::class, 'destroyRani'])->name('hrms.petty-cash.rani.destroy');
    Route::get('/hrms-announcements', [HrmsAnnouncementController::class, 'index'])->name('hrms-announcements.index');
    Route::get('/hrms-announcements/create', [HrmsAnnouncementController::class, 'create'])->name('hrms-announcements.create');
    Route::post('/hrms-announcements', [HrmsAnnouncementController::class, 'store'])->name('hrms-announcements.store');
    Route::get('/hrms-announcements/{announcement}/edit', [HrmsAnnouncementController::class, 'edit'])->name('hrms-announcements.edit');
    Route::put('/hrms-announcements/{announcement}', [HrmsAnnouncementController::class, 'update'])->name('hrms-announcements.update');
    Route::delete('/hrms-announcements/{announcement}', [HrmsAnnouncementController::class, 'destroy'])->name('hrms-announcements.destroy');
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/create', [AttendanceController::class, 'create'])->name('attendance.create');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::get('/attendance/checkout', [AttendanceController::class, 'createCheckout'])->name('attendance.checkout.create');
    Route::post('/attendance/checkout', [AttendanceController::class, 'storeCheckout'])->name('attendance.checkout.store');
    Route::get('/attendance/lookup', [AttendanceController::class, 'lookupAttendance'])->name('attendance.lookup');
    Route::get('/attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');

    // Outside Office Attendance Requests
    Route::prefix('hrms/outside-office-requests')->name('hrms.outside-office-requests.')->group(function () {
        Route::get('/', [\App\Http\Controllers\HRMS\OutsideOfficeAttendanceRequestController::class, 'index'])->name('index');
        Route::post('/{outsideOfficeRequest}/approve', [\App\Http\Controllers\HRMS\OutsideOfficeAttendanceRequestController::class, 'approve'])->name('approve');
        Route::post('/{outsideOfficeRequest}/reject', [\App\Http\Controllers\HRMS\OutsideOfficeAttendanceRequestController::class, 'reject'])->name('reject');
    });

    // Timesheet LOP Management
    Route::get('/hrms/timesheet-lop', [\App\Http\Controllers\HRMS\TimesheetLopController::class, 'index'])
        ->middleware('can:timesheet_lop.menuview')
        ->name('hrms.timesheet-lop.index');
    Route::get('/hrms/timesheet-lop/details/{employee}', [\App\Http\Controllers\HRMS\TimesheetLopController::class, 'details'])
        ->middleware('can:timesheet_lop.menuview')
        ->name('hrms.timesheet-lop.details');
    Route::get('/hrms/timesheet-lop/export', [\App\Http\Controllers\HRMS\TimesheetLopController::class, 'export'])
        ->middleware('can:timesheet_lop.menuview')
        ->name('hrms.timesheet-lop.export');

    Route::get('/house-keeping-management', [HouseKeepingManagementController::class, 'index'])
        ->middleware('can:house_keeping.menuview')
        ->name('house-keeping.index');
    Route::post('/house-keeping-management/completions', [HouseKeepingManagementController::class, 'updateCompletion'])
        ->middleware('can:house_keeping.menuview')
        ->name('house-keeping.completions.update');
    Route::resource('house-keeping-employees', HouseKeepingEmployeeController::class)
        ->middleware('can:house_keeping.menuview')
        ->names('house-keeping.employees');
    Route::get('/house-keeping-attendances', [HouseKeepingAttendanceController::class, 'index'])
        ->middleware('can:house_keeping.menuview')
        ->name('house-keeping.attendances.index');
    Route::post('/house-keeping-attendances', [HouseKeepingAttendanceController::class, 'storeOrUpdate'])
        ->middleware('can:house_keeping.menuview')
        ->name('house-keeping.attendances.store');
    Route::delete('/house-keeping-attendances/{attendance}', [HouseKeepingAttendanceController::class, 'destroy'])
        ->middleware('can:house_keeping.menuview')
        ->name('house-keeping.attendances.destroy');
    Route::get('/house-keeping-salaries', [\App\Http\Controllers\HouseKeepingSalaryController::class, 'index'])
        ->middleware('can:house_keeping.menuview')
        ->name('house-keeping.salaries.index');
    Route::post('/house-keeping-salaries', [\App\Http\Controllers\HouseKeepingSalaryController::class, 'storeOrUpdate'])
        ->middleware('can:house_keeping.menuview')
        ->name('house-keeping.salaries.store');
    Route::delete('/house-keeping-salaries/{salary}', [\App\Http\Controllers\HouseKeepingSalaryController::class, 'destroy'])
        ->middleware('can:house_keeping.menuview')
        ->name('house-keeping.salaries.destroy');
    Route::resource('leave-requests', LeaveRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/leave-requests/{leaveRequest}/approvals/{approval}/email-approve', [LeaveRequestController::class, 'emailApprove'])
        ->name('leave-requests.email-approve');
    Route::get('/leave-requests/{leaveRequest}/approvals/{approval}/email-reject', [LeaveRequestController::class, 'emailRejectPage'])
        ->name('leave-requests.email-reject');
    Route::patch('/leave-requests/{leaveRequest}/approvals/{approval}/approve', [LeaveRequestController::class, 'approve'])
        ->name('leave-requests.approve');
    Route::patch('/leave-requests/{leaveRequest}/approvals/{approval}/reject', [LeaveRequestController::class, 'reject'])
        ->name('leave-requests.reject');
    Route::resource('permission-requests', PermissionRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/permission-requests/{permissionRequest}/approvals/{approval}/email-approve', [PermissionRequestController::class, 'emailApprove'])
        ->name('permission-requests.email-approve');
    Route::get('/permission-requests/{permissionRequest}/approvals/{approval}/email-reject', [PermissionRequestController::class, 'emailRejectPage'])
        ->name('permission-requests.email-reject');
    Route::patch('/permission-requests/{permissionRequest}/approvals/{approval}/approve', [PermissionRequestController::class, 'approve'])
        ->name('permission-requests.approve');
    Route::patch('/permission-requests/{permissionRequest}/approvals/{approval}/reject', [PermissionRequestController::class, 'reject'])
        ->name('permission-requests.reject');
    Route::resource('od-requests', OdRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/od-requests/{odRequest}/approvals/{approval}/email-approve', [OdRequestController::class, 'emailApprove'])
        ->name('od-requests.email-approve');
    Route::get('/od-requests/{odRequest}/approvals/{approval}/email-reject', [OdRequestController::class, 'emailRejectPage'])
        ->name('od-requests.email-reject');
    Route::patch('/od-requests/{odRequest}/approvals/{approval}/approve', [OdRequestController::class, 'approve'])
        ->name('od-requests.approve');
    Route::patch('/od-requests/{odRequest}/approvals/{approval}/reject', [OdRequestController::class, 'reject'])
        ->name('od-requests.reject');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.mark-all-read');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');
    Route::get('/push/vapid-public-key', [NotificationController::class, 'vapidPublicKey'])
        ->name('push.vapid-public-key');
    Route::post('/push/subscribe', [NotificationController::class, 'subscribe'])
        ->name('push.subscribe');
    Route::post('/push/unsubscribe', [NotificationController::class, 'unsubscribe'])
        ->name('push.unsubscribe');
    Route::post('/push/test', [NotificationController::class, 'sendTestPush'])
        ->name('push.test');
    Route::get('/recruitment/call-updates', [RecruitmentController::class, 'callUpdates'])
        ->name('recruitment.calls.index');
    Route::get('/recruitment/reminders', [RecruitmentReminderController::class, 'index'])
        ->name('recruitment.reminders.index');
    Route::post('/recruitment/{recruitment}/reminders', [RecruitmentReminderController::class, 'store'])
        ->name('recruitment.reminders.store');
    Route::patch('/recruitment/reminders/{reminder}/complete', [RecruitmentReminderController::class, 'complete'])
        ->name('recruitment.reminders.complete');
    Route::patch('/recruitment/reminders/{reminder}/incomplete', [RecruitmentReminderController::class, 'incomplete'])
        ->name('recruitment.reminders.incomplete');
    Route::delete('/recruitment/reminders/{reminder}', [RecruitmentReminderController::class, 'destroy'])
        ->name('recruitment.reminders.destroy');
    Route::resource('recruitment', RecruitmentController::class);
    Route::post('/recruitment/{recruitment}/call-updates', [RecruitmentController::class, 'storeCallUpdate'])
        ->name('recruitment.call-updates.store');
    Route::post('/recruitment/{recruitment}/interviews', [RecruitmentController::class, 'storeInterview'])
        ->name('recruitment.interviews.store');
    Route::put('/recruitment/{recruitment}/interviews/{interview}', [RecruitmentController::class, 'updateInterview'])
        ->name('recruitment.interviews.update');
    Route::patch('/recruitment/{recruitment}/status', [RecruitmentController::class, 'updateStatus'])
        ->name('recruitment.status.update');
    Route::get('/recruitment/{recruitment}/resume/download', [RecruitmentController::class, 'downloadResume'])
        ->name('recruitment.resume.download');
    Route::get('/recruitment/{recruitment}/resume/view', [RecruitmentController::class, 'viewResume'])
        ->name('recruitment.resume.view');
    Route::resource('assets', AssetEntryController::class);
    Route::get('employee-onboarding/generate-id', [EmployeeOnboardingController::class, 'getGeneratedId'])->name('employee-onboarding.generate-id');
    Route::post('employee-onboarding/{employee_onboarding}/update-photo', [EmployeeOnboardingController::class, 'updatePhoto'])->name('employee-onboarding.update-photo');
    Route::post('employee-onboarding/{employee_onboarding}/update-document', [EmployeeOnboardingController::class, 'updateDocument'])->name('employee-onboarding.update-document');
    Route::get('employee-onboarding/{employee_onboarding}/deactivation-check', [EmployeeOnboardingController::class, 'deactivationCheck'])->name('employee-onboarding.deactivation-check');
    Route::patch('employee-onboarding/{employee_onboarding}/update-status', [EmployeeOnboardingController::class, 'updateStatus'])->name('employee-onboarding.update-status');
    Route::resource('employee-onboarding', EmployeeOnboardingController::class);
    Route::post('/employee-exit-requests', [EmployeeExitController::class, 'store'])->name('employee-exit-requests.store');
    Route::post('/employee-exit-requests/{employeeExitRequest}/revoke', [EmployeeExitController::class, 'requestRevoke'])->name('employee-exit-requests.revoke');
    Route::patch('/employee-exit-requests/{employeeExitRequest}/approve', [EmployeeExitController::class, 'approveExit'])->name('employee-exit-requests.approve');
    Route::patch('/employee-exit-requests/{employeeExitRequest}/reject', [EmployeeExitController::class, 'rejectExit'])->name('employee-exit-requests.reject');
    Route::patch('/employee-exit-requests/{employeeExitRequest}/approve-revoke', [EmployeeExitController::class, 'approveRevoke'])->name('employee-exit-requests.approve-revoke');
    Route::patch('/employee-exit-requests/{employeeExitRequest}/reject-revoke', [EmployeeExitController::class, 'rejectRevoke'])->name('employee-exit-requests.reject-revoke');
    Route::get('/dynamic-forms/{dynamicForm}/responses', [DynamicFormController::class, 'responses'])->name('dynamic-forms.responses');
    Route::get('/dynamic-forms/{dynamicForm}/export', [DynamicFormController::class, 'export'])->name('dynamic-forms.export');
    Route::resource('dynamic-forms', DynamicFormController::class);
    Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
    Route::get('/payroll/create', [PayrollController::class, 'create'])->name('payroll.create');
    Route::get('/payroll/load-rows', [PayrollController::class, 'loadRows'])->name('payroll.loadRows');
    Route::post('/payroll', [PayrollController::class, 'store'])->name('payroll.store');
    Route::get('/payroll/{payroll}', [PayrollController::class, 'show'])->name('payroll.show');
    Route::get('/payroll/{payroll}/payslip/{item}', [PayrollController::class, 'payslip'])->name('payroll.payslip');
    Route::get('/interns/{intern}/convert-to-employee', [InternJoiningFormController::class, 'showConvertToEmployeeForm'])->name('interns.convert-to-employee');
    Route::post('/interns/{intern}/convert-to-employee', [InternJoiningFormController::class, 'convertToEmployee'])->name('interns.convert-to-employee.store');
    Route::patch('/interns/{intern}/update-status', [InternJoiningFormController::class, 'updateStatus'])->name('interns.update-status');
    Route::post('/interns/{intern}/update-status', [InternJoiningFormController::class, 'updateStatus'])->name('interns.update-status.post');
    Route::resource('interns', InternJoiningFormController::class);
    Route::get('/visitor-management/qr-code', [VisitorManagementController::class, 'qrCode'])->name('visitor-management.qr-code');
    Route::get('/visitor-management', [VisitorManagementController::class, 'index'])->name('visitor-management.index');
    Route::get('/visitor-management/create', [VisitorManagementController::class, 'create'])->name('visitor-management.create');
    Route::post('/visitor-management', [VisitorManagementController::class, 'store'])->name('visitor-management.store');
    Route::get('/visitor-management/{visitorEntry}', [VisitorManagementController::class, 'show'])->name('visitor-management.show');
    Route::get('/visitor-management/{visitorEntry}/edit', [VisitorManagementController::class, 'edit'])->name('visitor-management.edit');
    Route::put('/visitor-management/{visitorEntry}', [VisitorManagementController::class, 'update'])->name('visitor-management.update');
    Route::delete('/visitor-management/{visitorEntry}', [VisitorManagementController::class, 'destroy'])->name('visitor-management.destroy');
    Route::get('/facility-management/qr-code', [FacilityManagementController::class, 'qrCode'])->name('facility-management.qr-code');

    // Courier Module (HRMS)
    Route::prefix('hrms/couriers')->name('hrms.couriers.')->group(function () {
        Route::prefix('forms')->name('forms.')->group(function () {
            Route::get('/', [\App\Http\Controllers\HRMS\CourierFormController::class, 'index'])
                ->middleware('can:courier.view')
                ->name('index');
            Route::get('/create', [\App\Http\Controllers\HRMS\CourierFormController::class, 'create'])
                ->middleware('can:courier.create')
                ->name('create');
            Route::post('/', [\App\Http\Controllers\HRMS\CourierFormController::class, 'store'])
                ->middleware('can:courier.create')
                ->name('store');
            Route::get('/{courierForm}', [\App\Http\Controllers\HRMS\CourierFormController::class, 'show'])
                ->middleware('can:courier.view')
                ->name('show');
            Route::get('/{courierForm}/edit', [\App\Http\Controllers\HRMS\CourierFormController::class, 'edit'])
                ->middleware('can:courier.edit')
                ->name('edit');
            Route::put('/{courierForm}', [\App\Http\Controllers\HRMS\CourierFormController::class, 'update'])
                ->middleware('can:courier.edit')
                ->name('update');
            Route::delete('/{courierForm}', [\App\Http\Controllers\HRMS\CourierFormController::class, 'destroy'])
                ->middleware('can:courier.delete')
                ->name('destroy');
            Route::get('/{courierForm}/fields', [\App\Http\Controllers\HRMS\CourierFormController::class, 'fields'])
                ->middleware('can:courier.view')
                ->name('fields');
        });

        Route::get('/', [\App\Http\Controllers\HRMS\CourierController::class, 'index'])
            ->middleware('can:courier.view')
            ->name('index');
        Route::get('/create', [\App\Http\Controllers\HRMS\CourierController::class, 'create'])
            ->middleware('can:courier.create')
            ->name('create');
        Route::post('/', [\App\Http\Controllers\HRMS\CourierController::class, 'store'])
            ->middleware('can:courier.create')
            ->name('store');
        Route::get('/{courier}', [\App\Http\Controllers\HRMS\CourierController::class, 'show'])
            ->middleware('can:courier.view')
            ->name('show');
        Route::get('/{courier}/edit', [\App\Http\Controllers\HRMS\CourierController::class, 'edit'])
            ->middleware('can:courier.edit')
            ->name('edit');
        Route::put('/{courier}', [\App\Http\Controllers\HRMS\CourierController::class, 'update'])
            ->middleware('can:courier.edit')
            ->name('update');
        Route::delete('/{courier}', [\App\Http\Controllers\HRMS\CourierController::class, 'destroy'])
            ->middleware('can:courier.delete')
            ->name('destroy');
        Route::get('/{courier}/values/{value}/download', [\App\Http\Controllers\HRMS\CourierController::class, 'downloadFile'])
            ->middleware('can:courier.view')
            ->name('values.download');
    });
    Route::get('/lead-price-requests', [LeadProductPriceRequestController::class, 'index'])
        ->middleware('can:price_requests.view')
        ->name('lead-price-requests.index');
    Route::patch('/lead-price-requests/{priceRequest}/approve', [LeadProductPriceRequestController::class, 'approve'])
        ->middleware('can:price_requests.approve')
        ->name('lead-price-requests.approve');
    Route::patch('/lead-price-requests/{priceRequest}/reject', [LeadProductPriceRequestController::class, 'reject'])
        ->middleware('can:price_requests.reject')
        ->name('lead-price-requests.reject');

    // ── CRM Tasks & Reminders ────────────────────────────────────
    Route::get('/crm/tasks', [\App\Http\Controllers\CrmTaskController::class, 'index'])->middleware('can:leads.view')->name('tasks.index');
    Route::patch('/crm/tasks/{reminder}/complete', [\App\Http\Controllers\CrmTaskController::class, 'complete'])->middleware('can:leads.edit')->name('tasks.complete');
    Route::patch('/crm/tasks/{reminder}/incomplete', [\App\Http\Controllers\CrmTaskController::class, 'incomplete'])->middleware('can:leads.edit')->name('tasks.incomplete');

    // ── Sales Department Day Closing ─────────────────────────
    Route::prefix('crm/day-closing')->name('crm.day-closing.')->middleware('can:leads.view')->group(function () {
        Route::get('/', [\App\Http\Controllers\SalesDailyClosingController::class, 'index'])->name('index');
        Route::get('/stats', [\App\Http\Controllers\SalesDailyClosingController::class, 'getCallStats'])->name('stats');
        Route::get('/call-details', [\App\Http\Controllers\SalesDailyClosingController::class, 'getCallDetails'])->name('call-details');
        Route::post('/', [\App\Http\Controllers\SalesDailyClosingController::class, 'store'])->name('store');
        Route::patch('/{closing}', [\App\Http\Controllers\SalesDailyClosingController::class, 'update'])->name('update');
        Route::patch('/{closing}/status', [\App\Http\Controllers\SalesDailyClosingController::class, 'updateStatus'])->name('update-status');
        Route::delete('/{closing}', [\App\Http\Controllers\SalesDailyClosingController::class, 'destroy'])->name('destroy');
    });

    // ── Customer Success Department Day Closing ─────────────────
    Route::prefix('cst/day-closing')->name('cst.day-closing.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CstDailyClosingController::class, 'index'])->name('index');
        Route::get('/stats', [\App\Http\Controllers\CstDailyClosingController::class, 'getStats'])->name('stats');
        Route::get('/metric-details', [\App\Http\Controllers\CstDailyClosingController::class, 'getMetricDetails'])->name('metric-details');
        Route::post('/', [\App\Http\Controllers\CstDailyClosingController::class, 'store'])->name('store');
        Route::patch('/{closing}', [\App\Http\Controllers\CstDailyClosingController::class, 'update'])->name('update');
        Route::post('/{closing}/review', [\App\Http\Controllers\CstDailyClosingController::class, 'review'])->name('review');
        Route::delete('/{closing}', [\App\Http\Controllers\CstDailyClosingController::class, 'destroy'])->name('destroy');
        Route::delete('/{closing}/attachments', [\App\Http\Controllers\CstDailyClosingController::class, 'deleteAttachment'])->name('attachments.delete');
    });

    // ── Pre Sales Management ─────────────────────────────────────
    Route::get('/pre-sales', [\App\Http\Controllers\PreSalesController::class, 'index'])->name('pre-sales.index');
    Route::post('/pre-sales/allocate', [\App\Http\Controllers\PreSalesController::class, 'allocate'])->name('pre-sales.allocate');

    // ── Main Lead CRUD ─────────────────────────────────────────
   Route::prefix('leads')->name('leads.')->group(function () {

        // ── Core CRUD ─────────────────────────────────────────
        Route::get('/',            [LeadController::class, 'index'])->middleware('can:leads.view')->name('index');
        Route::get('/untouched',   [LeadController::class, 'untouchedIndex'])->middleware('can:leads.view')->name('untouched');
        Route::get('/duplicates',  [LeadController::class, 'duplicatesIndex'])->middleware('can:leads.view')->name('duplicates');
        Route::get('/products',    [LeadController::class, 'productsIndex'])->middleware('can:leads.view')->name('products.index');
        Route::get('/create',      [LeadController::class, 'create'])->middleware('can:leads.create')->name('create');
        Route::get('/call-updates',[LeadCallUpdateController::class, 'index'])->middleware('can:call_updates.view')->name('calls.index');
        Route::post('/',           [LeadController::class, 'store'])->middleware('can:leads.create')->name('store');
        Route::get('/check-duplicate', [LeadController::class, 'checkDuplicateApi'])->name('check-duplicate');
        Route::get('/{lead}',      [LeadController::class, 'show'])->middleware('can:leads.view')->name('show');
        Route::get('/{lead}/edit', [LeadController::class, 'edit'])->middleware('can:leads.edit')->name('edit');
        Route::put('/{lead}',      [LeadController::class, 'update'])->middleware('can:leads.edit')->name('update');
        Route::delete('/{lead}',   [LeadController::class, 'destroy'])->middleware('can:leads.delete')->name('destroy');
        Route::patch('/{lead}/status', [LeadController::class, 'updateStatus'])->middleware('can:leads.update')->name('update-status');
        Route::post('/{lead}/reassign', [LeadController::class, 'reassign'])->name('reassign');

        // ── Call Updates ──────────────────────────────────────
        Route::post('/{lead}/calls',             [LeadShowController::class, 'storeCall'])->middleware('can:call_updates.create')->name('calls.store');
        Route::put('/{lead}/calls/{call}',      [LeadShowController::class, 'updateCall'])->middleware('can:call_updates.create')->name('calls.update');
        Route::delete('/{lead}/calls/{call}',    [LeadShowController::class, 'destroyCall'])->middleware('can:call_updates.delete')->name('calls.destroy');

        // ── CST Updates ───────────────────────────────────────
        Route::post('/{lead}/cst-updates',       [LeadController::class, 'storeCstUpdate'])->name('cst-updates.store');

        // ── Google Meet OAuth ─────────────────────────────────
        Route::get('/google/auth/redirect',    [GoogleAuthController::class, 'redirect'])->name('google.auth.redirect');
        Route::get('/google/auth/callback',    [GoogleAuthController::class, 'callback'])->name('google.auth.callback');
        Route::post('/google/auth/disconnect', [GoogleAuthController::class, 'disconnect'])->name('google.auth.disconnect');

        // ── Jitsi Meetings ────────────────────────────────────
        Route::post('/{lead}/meetings',                  [LeadMeetingController::class, 'store'])->middleware('can:leads.view')->name('meetings.store');
        Route::put('/{lead}/meetings/{meeting}',         [LeadMeetingController::class, 'update'])->middleware('can:leads.view')->name('meetings.update');
        Route::delete('/{lead}/meetings/{meeting}',      [LeadMeetingController::class, 'destroy'])->middleware('can:leads.view')->name('meetings.destroy');

        // ── Reminders ─────────────────────────────────────────
        Route::post('/{lead}/reminders',                  [LeadShowController::class, 'storeReminder'])->middleware('can:leads.edit')->name('reminders.store');
        Route::patch('/{lead}/reminders/{reminder}/done', [LeadShowController::class, 'completeReminder'])->middleware('can:leads.edit')->name('reminders.complete');
        Route::delete('/{lead}/reminders/{reminder}',     [LeadShowController::class, 'destroyReminder'])->middleware('can:leads.edit')->name('reminders.destroy');

        // ── Products ───────────────────────────────────────────
        Route::post('/{lead}/products',
            [LeadShowController::class, 'storeProduct'])->middleware('can:leads.edit')->name('products.store');

        Route::put('/{lead}/products/{product}',
            [LeadShowController::class, 'updateProduct'])->middleware('can:leads.edit')->name('products.update');

        Route::patch('/{lead}/products/{product}/status',
            [LeadShowController::class, 'updateProductStatus'])->middleware('can:leads.edit')->name('products.update-status');

        Route::delete('/{lead}/products/{product}',
            [LeadShowController::class, 'destroyProduct'])->middleware('can:leads.edit')->name('products.destroy');

        // ── Product Payments (per-product payment history) ─────
        Route::post('/{lead}/products/{product}/payments',
            [LeadShowController::class, 'storeProductPayment'])->middleware('can:leads.edit')->name('products.payments.store');

        Route::delete('/{lead}/products/{product}/payments/{payment}',
            [LeadShowController::class, 'destroyProductPayment'])->middleware('can:leads.edit')->name('products.payments.destroy');

        // ── Quotations ─────────────────────────────────────────
        Route::post('/{lead}/quotations',
            [LeadShowController::class, 'storeQuotation'])->middleware('can:quotations.create')->name('quotations.store');
        Route::patch('/{lead}/quotations/{quotation}/status',
            [LeadShowController::class, 'updateQuotationStatus'])->middleware('can:quotations.approve')->name('quotations.update-status');
        Route::delete('/{lead}/quotations/{quotation}',
            [LeadShowController::class, 'destroyQuotation'])->middleware('can:quotations.delete')->name('quotations.destroy');
    });

    Route::prefix('products')->name('products.')->group(function () {

    // AJAX helpers (must be before {product} wildcard)
    Route::get('attributes-by-category/{category}', [ProductController::class, 'attributesByCategory'])
         ->middleware('can:products.view')
         ->name('attributes-by-category');

    Route::post('preview-price', [ProductController::class, 'previewPrice'])
         ->middleware('can:products.view')
         ->name('preview-price');

    // Standard resource routes
    Route::get('/',               [ProductController::class, 'index'])->middleware('can:products.view')->name('index');
    Route::get('/create',         [ProductController::class, 'create'])->middleware('can:products.create')->name('create');
    Route::post('/',              [ProductController::class, 'store'])->middleware('can:products.create')->name('store');
    Route::get('/{product}',      [ProductController::class, 'show'])->middleware('can:products.view')->name('show');
    Route::get('/{product}/edit', [ProductController::class, 'edit'])->middleware('can:products.edit')->name('edit');
    Route::get('/{product}/ovp-form', [ProductOvpFormController::class, 'builder'])->middleware('can:products.edit')->name('ovp-form.builder');
    Route::put('/{product}',      [ProductController::class, 'update'])->middleware('can:products.edit')->name('update');
    Route::delete('/{product}',   [ProductController::class, 'destroy'])->middleware('can:products.delete')->name('destroy');


});



Route::resource('facility-management', FacilityManagementController::class)
         ->except(['show']);

Route::prefix('settings')->name('settings.')->group(function () {
    Route::post('holiday-calendars/import', [HolidayCalendarController::class, 'import'])
         ->name('holiday-calendars.import');
    Route::resource('holiday-calendars', HolidayCalendarController::class)
         ->except(['show']);
});

Route::prefix('settings')->name('settings.')->middleware('can:settings.view')->group(function () {

    // Main settings dashboard
    Route::get('/', fn() => view('pages.settings.index'))->name('index');

    // Activity Logs (User-wise & Lead-wise Audit)
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    Route::get('/activity-logs/export', [ActivityLogController::class, 'export'])->name('activity-logs.export');
    Route::get('/activity-logs/{activityLog}', [ActivityLogController::class, 'show'])->name('activity-logs.show');

    // Backward compatibility redirects to Masters & HRMS Masters
    Route::get('lead-statuses', fn() => redirect()->route('masters.lead-statuses.index'))->name('lead-statuses.index');
    Route::get('product-category', fn() => redirect()->route('masters.product-category.index'))->name('product-category.index');

    Route::get('departments', fn() => redirect()->route('hrms.masters.departments.index'))->name('departments.index');
    Route::get('departments/create', fn() => redirect()->route('hrms.masters.departments.create'))->name('departments.create');
    Route::post('departments', [DepartmentController::class, 'store'])->middleware('can:departments.create')->name('departments.store');
    Route::get('departments/{department}/edit', fn(\App\Models\Department $department) => redirect()->route('hrms.masters.departments.edit', $department))->name('departments.edit');
    Route::put('departments/{department}', [DepartmentController::class, 'update'])->middleware('can:departments.edit')->name('departments.update');
    Route::delete('departments/{department}', [DepartmentController::class, 'destroy'])->middleware('can:departments.delete')->name('departments.destroy');

    Route::resource('branches', BranchController::class)
         ->middleware('can:branches.manage')
         ->except(['show']);

    Route::get('leave-types', fn() => redirect()->route('hrms.masters.leave-types.index'))->name('leave-types.index');
    Route::get('leave-types/create', fn() => redirect()->route('hrms.masters.leave-types.create'))->name('leave-types.create');
    Route::post('leave-types', [LeaveTypeController::class, 'store'])->middleware('can:settings.manage')->name('leave-types.store');
    Route::get('leave-types/{leaveType}/edit', fn(\App\Models\LeaveType $leaveType) => redirect()->route('hrms.masters.leave-types.edit', $leaveType))->name('leave-types.edit');
    Route::put('leave-types/{leaveType}', [LeaveTypeController::class, 'update'])->middleware('can:settings.manage')->name('leave-types.update');
    Route::delete('leave-types/{leaveType}', [LeaveTypeController::class, 'destroy'])->middleware('can:settings.manage')->name('leave-types.destroy');

    Route::get('asset-categories', fn() => redirect()->route('hrms.masters.asset-categories.index'))->name('asset-categories.index');
    Route::get('asset-categories/create', fn() => redirect()->route('hrms.masters.asset-categories.create'))->name('asset-categories.create');
    Route::post('asset-categories', [AssetCategoryController::class, 'store'])->middleware('can:settings.manage')->name('asset-categories.store');
    Route::get('asset-categories/{assetCategory}/edit', fn(\App\Models\AssetCategory $assetCategory) => redirect()->route('hrms.masters.asset-categories.edit', $assetCategory))->name('asset-categories.edit');
    Route::put('asset-categories/{assetCategory}', [AssetCategoryController::class, 'update'])->middleware('can:settings.manage')->name('asset-categories.update');
    Route::delete('asset-categories/{assetCategory}', [AssetCategoryController::class, 'destroy'])->middleware('can:settings.manage')->name('asset-categories.destroy');

    Route::resource('house-keeping-categories', HouseKeepingCategoryController::class)
         ->middleware('can:settings.manage')
         ->except(['show']);

    Route::resource('house-keeping-works', HouseKeepingWorkController::class)
         ->middleware('can:settings.manage')
         ->except(['show']);

    Route::get('facility-titles', fn() => redirect()->route('hrms.masters.facility-titles.index'))->name('facility-titles.index');
    Route::get('facility-titles/create', fn() => redirect()->route('hrms.masters.facility-titles.create'))->name('facility-titles.create');
    Route::post('facility-titles', [FacilityTitleController::class, 'store'])->middleware('can:settings.manage')->name('facility-titles.store');
    Route::get('facility-titles/{facilityTitle}/edit', fn(\App\Models\FacilityTitle $facilityTitle) => redirect()->route('hrms.masters.facility-titles.edit', $facilityTitle))->name('facility-titles.edit');
    Route::put('facility-titles/{facilityTitle}', [FacilityTitleController::class, 'update'])->middleware('can:settings.manage')->name('facility-titles.update');
    Route::delete('facility-titles/{facilityTitle}', [FacilityTitleController::class, 'destroy'])->middleware('can:settings.manage')->name('facility-titles.destroy');

    Route::get('product-attribute', fn() => redirect()->route('masters.product-attribute.index'))->name('product-attribute.index');

    Route::get('/facebook-integration',       [FacebookIntegrationController::class, 'index'])->middleware('can:facebook_integration.menuview')->name('facebook-integration');

    Route::get('/auth/redirect', function () {
    return Socialite::driver('facebook')->redirect();
});

Route::get('/api_integrations',[FacebookIntegrationController::class,'index']);
Route::get('/facebook_integration',[FacebookIntegrationController::class,'facebookIndex'])->name('facebook_integration'); // FACEBOOK INTEGRATION INDEX PAGE
Route::post('/connectfb',[FacebookIntegrationController::class,'connectfb'])->middleware('can:facebook_integration.manage');
Route::post('/mapfields',[FacebookIntegrationController::class,'mapfields'])->middleware('can:facebook_integration.manage');
Route::post('/fbassignleads',[FacebookIntegrationController::class,'fbassignleads'])->middleware('can:facebook_integration.manage');

    Route::get('/authenticate/redirect/{social}',[FacebookIntegrationController::class,'socialiteRedirect'])->name('socialite-redirect');
Route::get('/authenticate/callback/{social}',[FacebookIntegrationController::class,'socialiteCallback'])->name('socialite-callback');

Route::get('/auth/facebook',[FacebookIntegrationController::class,'socialiteRedirect']);
Route::get('/auth/facebook/callback',[FacebookIntegrationController::class,'socialiteCallback'])->name('facebook_callback');

Route::post('/multiple_campaigns',[FacebookIntegrationController::class,'multipleCampaigns'])->middleware('can:facebook_integration.manage')->name('multiple_campaigns');
Route::post('/choose_camps',[FacebookIntegrationController::class,'chooseCampaigns'])->middleware('can:facebook_integration.manage');

Route::get('/viewassigned', [FacebookIntegrationController::class, 'viewAssigned']);
Route::post('/assignUsers', [FacebookIntegrationController::class, 'assignUsers'])->middleware('can:facebook_integration.manage');

Route::get('/fb_multiple_campaigns/{adid}', [FacebookIntegrationController::class, 'fbMultipleCampaigns'])->name('fb_multiple_campaigns');
Route::get('/fb_multiple_accounts/{adid}', [FacebookIntegrationController::class, 'fbMultipleAdAccs'])->name('fb_multiple_accounts');
Route::get('/fb_ac_error', [FacebookIntegrationController::class, 'fberrorLogin'])->name('fb_ac_error');

Route::post('/choose_ad_accouts',[FacebookIntegrationController::class,'chooseadaccs'])->middleware('can:facebook_integration.manage');
Route::post('/fbassignleads',[FacebookIntegrationController::class,'fbassignleads'])->middleware('can:facebook_integration.manage')->name('fbassignleads');

Route::post('/deleteintegration',[FacebookIntegrationController::class,'deleteintegration'])->middleware('can:facebook_integration.manage')->name('deleteintegration');
Route::post('/editfieldmaps',[FacebookIntegrationController::class,'editfieldmaps'])->middleware('can:facebook_integration.manage')->name('editfieldmaps');
Route::post('/facebook-integration/{campaignMaster}/sync', [FacebookIntegrationController::class, 'syncCampaign'])
    ->middleware('can:facebook_integration.manage')
    ->name('facebook-integration.sync');
Route::post('/facebook-integration/sync-all', [FacebookIntegrationController::class, 'syncAllCampaigns'])
    ->middleware('can:facebook_integration.manage')
    ->name('facebook-integration.sync-all');
Route::post('/facebook-integration/update-token', [FacebookIntegrationController::class, 'updateToken'])
    ->middleware('can:facebook_integration.manage')
    ->name('facebook-integration.update-token');


    Route::get('/quotation-setting',       [QuotationSettingsController::class, 'index'])->middleware('can:quotation_settings.menuview')->name('quotation');
    Route::get('/payroll', fn() => redirect()->route('hrms.masters.payroll.index'))->name('payroll.index');
    Route::post('/payroll', [PayrollSettingController::class, 'update'])->middleware('can:payroll_settings.manage')->name('payroll.update');

    Route::get('/design-settings', [DesignSettingController::class, 'index'])->middleware('can:design_settings.menuview')->name('design-settings.index');
    Route::post('/design-settings', [DesignSettingController::class, 'store'])->middleware('can:design_settings.manage')->name('design-settings.store');

    Route::get('/sales-targets', [SalesTargetSettingController::class, 'index'])->middleware('can:settings.manage')->name('sales-targets.index');
    Route::post('/sales-targets', [SalesTargetSettingController::class, 'store'])->middleware('can:settings.manage')->name('sales-targets.store');

    Route::post('/quotation', [QuotationSettingsController::class, 'update'])->middleware('can:quotation_settings.manage')->name('quotation.update');
    Route::delete('/quotation/file/{type}', [QuotationSettingsController::class, 'deleteFile'])->middleware('can:quotation_settings.manage')->name('quotation.file.delete');

    // Lead Reallocation
    Route::prefix('lead-reallocation')->name('lead-reallocation.')->middleware('can:settings.manage')->group(function () {
        Route::get('/', [\App\Http\Controllers\LeadReallocationController::class, 'index'])->name('index');
        Route::post('/reallocate', [\App\Http\Controllers\LeadReallocationController::class, 'reallocate'])->name('reallocate');
    });

    // Lead Import Settings
    Route::prefix('lead-import')->name('lead-import.')->middleware('can:settings.manage')->group(function () {
        Route::get('/', [\App\Http\Controllers\LeadImportController::class, 'index'])->name('index');
        Route::post('/parse', [\App\Http\Controllers\LeadImportController::class, 'parseFile'])->name('parse');
        Route::post('/process', [\App\Http\Controllers\LeadImportController::class, 'processImport'])->name('process');
        Route::get('/sample', [\App\Http\Controllers\LeadImportController::class, 'downloadSample'])->name('sample');
    });

    // Expense Pipeline Settings
    Route::prefix('expense-pipeline')->name('expense-pipeline.')->middleware('can:expense_pipeline.menuview')->group(function () {
        Route::get('/', [\App\Http\Controllers\ExpensePipelineController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\ExpensePipelineController::class, 'store'])->name('store');
        Route::put('/{expensePipeline}', [\App\Http\Controllers\ExpensePipelineController::class, 'update'])->name('update');
        Route::delete('/{expensePipeline}', [\App\Http\Controllers\ExpensePipelineController::class, 'destroy'])->name('destroy');
        Route::patch('/{expensePipeline}/toggle', [\App\Http\Controllers\ExpensePipelineController::class, 'toggleStatus'])->name('toggle-status');
    });

    // Leave Hierarchy Settings
    Route::prefix('leave-hierarchy')->name('leave-hierarchy.')->middleware('can:leave_hierarchy.menuview')->group(function () {
        Route::get('/', [\App\Http\Controllers\LeaveHierarchyController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\LeaveHierarchyController::class, 'store'])->name('store');
        Route::put('/{leaveHierarchy}', [\App\Http\Controllers\LeaveHierarchyController::class, 'update'])->name('update');
        Route::delete('/{leaveHierarchy}', [\App\Http\Controllers\LeaveHierarchyController::class, 'destroy'])->name('destroy');
        Route::patch('/{leaveHierarchy}/toggle', [\App\Http\Controllers\LeaveHierarchyController::class, 'toggleStatus'])->name('toggle-status');
    });

    // Expense Category Master
    Route::get('expense-categories', fn() => redirect()->route('hrms.masters.expense-categories.index'))->name('expense-categories.index');
    Route::post('expense-categories', [ExpenseCategoryController::class, 'store'])->name('expense-categories.store');
    Route::put('expense-categories/{expenseCategory}', [ExpenseCategoryController::class, 'update'])->name('expense-categories.update');
    Route::delete('expense-categories/{expenseCategory}', [ExpenseCategoryController::class, 'destroy'])->name('expense-categories.destroy');
    Route::patch('expense-categories/{expenseCategory}/toggle', [\App\Http\Controllers\ExpenseCategoryController::class, 'toggleStatus'])->name('expense-categories.toggle-status');

    Route::get('lead-sources', fn() => redirect()->route('masters.lead-sources.index'))->name('lead-sources.index');
    Route::get('outcome-categories', fn() => redirect()->route('masters.outcome-categories.index'))->name('outcome-categories.index');
    Route::get('outcome-sub-categories', fn() => redirect()->route('masters.outcome-sub-categories.index'))->name('outcome-sub-categories.index');

    Route::get('form-customization', function () {
        $companies = \App\Models\Company::orderBy('company_name')->get(['id', 'company_name']);
        return view('pages.field_customization.index', compact('companies'));
    })->middleware('can:form_customization.menuview')->name('form-customization.index');
});
    Route::get('/get-subcategories/{id}', [OutcomeCategoryController::class, 'getSubCategories'])->middleware('can:leads.view');

     Route::get('/quotations', [QuotationController::class, 'index'])->middleware('can:quotations.view')->name('quotations.index');
    Route::get('/quotations/create/{leadId?}', [QuotationController::class, 'create'])->middleware('can:quotations.create')->name('quotations.create');
    Route::post('/quotations', [QuotationController::class, 'store'])->middleware('can:quotations.create')->name('quotations.store');
    Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->middleware('can:quotations.view')->name('quotations.show');
    Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])->middleware('can:quotations.view')->name('quotation.print');
    Route::get('/quotations/{quotation}/edit', [QuotationController::class, 'edit'])->middleware('can:quotations.create')->name('quotations.edit');
    Route::put('/quotations/{quotation}', [QuotationController::class, 'update'])->middleware('can:quotations.create')->name('quotations.update');
    Route::patch('/quotations/{quotation}/approve', [QuotationController::class, 'approve'])->middleware('can:quotations.approve')->name('quotations.approve');
    Route::patch('/quotations/{quotation}/reject', [QuotationController::class, 'reject'])->middleware('can:quotations.approve')->name('quotations.reject');
    Route::post('/quotations/{quotation}/send-email', [QuotationController::class, 'sendEmail'])->middleware('can:quotations.view')->name('quotations.send-email');
    Route::post('/quotations/{quotation}/convert-to-invoice', [QuotationController::class, 'convertToInvoice'])->name('quotations.convert-to-invoice');
    Route::patch('/quotations/{quotation}/map-lead', [QuotationController::class, 'mapLead'])->middleware('can:quotations.create')->name('quotations.map-lead');
    Route::post('/quotations/{quotation}/post-to-zoho', [QuotationController::class, 'postToZoho'])->middleware('can:quotations.create')->name('quotations.post-to-zoho');
    Route::delete('/quotations/{quotation}', [QuotationController::class, 'destroy'])->middleware('can:quotations.delete')->name('quotations.destroy');


    // Helper: product search for Select2 AJAX (optional)
    Route::get('/api/products-search', [QuotationController::class, 'productsApi'])->middleware('can:quotations.create')->name('api.products.search');
    Route::get('/api/leads-search', [\App\Http\Controllers\LeadController::class, 'searchApi'])->name('api.leads.search');
    Route::get('/validate-gst/{gst}', [QuotationController::class, 'validateGst'])->name('gst.validate');

    Route::post('/ai/summarize', [AiController::class, 'summarize'])->name('ai.summarize');

    // Support Ticket Routes
    Route::get('/support', [\App\Http\Controllers\SupportController::class, 'index'])->middleware('can:support.menuview')->name('support.index');
    Route::get('/support/create', [\App\Http\Controllers\SupportController::class, 'create'])->middleware('can:support.create')->name('support.create');
    Route::post('/support', [\App\Http\Controllers\SupportController::class, 'store'])->middleware('can:support.create')->name('support.store');
    Route::post('/support/{ticket}/update-status', [\App\Http\Controllers\SupportController::class, 'updateStatus'])->middleware('can:support.update')->name('support.update-status');


//     Route::prefix('products')->name('products.')->middleware(['auth'])->group(function () {
//     Route::get('/',                  [ProductController::class, 'index'])->name('index');
//     Route::get('/create',            [ProductController::class, 'create'])->name('create');
//     Route::post('/',                 [ProductController::class, 'store'])->name('store');
//     Route::get('/{product}',         [ProductController::class, 'show'])->name('show');
//     Route::get('/{product}/edit',    [ProductController::class, 'edit'])->name('edit');
//     Route::put('/{product}',         [ProductController::class, 'update'])->name('update');
//     Route::delete('/{product}',      [ProductController::class, 'destroy'])->name('destroy');
//     Route::patch('/{product}/toggle',[ProductController::class, 'toggleStatus'])->name('toggle');
// });

});

Route::get('/forms/{token}', [DynamicFormController::class, 'publicShow'])->name('dynamic-forms.public.show');
Route::post('/forms/{token}', [DynamicFormController::class, 'publicSubmit'])->name('dynamic-forms.public.submit');