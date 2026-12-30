<?php

use App\Http\Controllers\AdminDashboardProductController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\App\AuthController as MobileAuthController;
use App\Http\Controllers\App\DailyAttendanceController as MobileDailyAttendanceController;
use App\Http\Controllers\App\DashboardController as MobileDashboardController;
use App\Http\Controllers\App\LeadController as MobileLeadController;
use App\Http\Controllers\App\LeadMeetingApiController;
use App\Http\Controllers\App\LeadShowController as MobileLeadShowController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadFormFieldController;
use App\Http\Controllers\LeadProductController;
use App\Http\Controllers\LeadProductPriceRequestController;
use App\Http\Controllers\ProductOvpFormController;
use App\Http\Controllers\OutcomeCategoryController;
use App\Http\Controllers\App\AppApiController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\App\HRMS\DashboardApiController;
use App\Http\Controllers\App\HRMS\EmployeeApiController;
use App\Http\Controllers\App\HRMS\InternApiController;
use App\Http\Controllers\App\HRMS\AttendanceApiController;
use App\Http\Controllers\App\HRMS\AssetApiController;
use App\Http\Controllers\App\HRMS\HolidayApiController;
use App\Http\Controllers\App\HRMS\LeaveTypeApiController;
use App\Http\Controllers\App\HRMS\LeaveRequestApiController;
use App\Http\Controllers\App\HRMS\PermissionRequestApiController;
use App\Http\Controllers\App\HRMS\OdRequestApiController;
use App\Http\Controllers\App\HRMS\FacilityManagementApiController;
use App\Http\Controllers\App\HRMS\VisitorManagementApiController;
use App\Http\Controllers\App\HRMS\AttendanceLocationApiController;
use App\Http\Controllers\App\HRMS\OutsideOfficeApprovalApiController;
use App\Http\Controllers\App\HRMS\RecruitmentApiController;
use App\Http\Controllers\App\HRMS\PettyCashApiController;
use App\Http\Controllers\App\HRMS\FaceAttendanceApiController;
use App\Http\Controllers\App\HRMS\FaceRegistrationApiController;
use App\Http\Controllers\App\HRMS\TimesheetLopApiController;
use App\Http\Controllers\App\HRMS\AnnouncementApiController;
use App\Http\Controllers\App\HRMS\HouseKeepingApiController;
use App\Http\Controllers\App\HRMS\PayrollApiController;
use App\Http\Controllers\App\HRMS\ReminderStatusApiController;
use App\Http\Controllers\App\OvpModuleApiController;
use App\Http\Controllers\App\ProductionApprovalApiController;
use App\Http\Controllers\App\ProductionInitiationApiController;
use App\Http\Controllers\App\ProjectApiController;
use App\Http\Controllers\App\ProductionTaskApiController;
use App\Http\Controllers\App\CampaignApiController;
use App\Http\Controllers\App\SmmSheetApiController;
use App\Http\Controllers\App\ReportApiController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\App\AppMenuController;
use App\Http\Controllers\App\NotificationApiController as MobileNotificationApiController;
use App\Http\Controllers\App\CstAllocationApiController;
use App\Http\Controllers\App\CrmTaskApiController;
use App\Http\Controllers\App\CustomerSuccessDashboardApiController;
use App\Http\Controllers\App\PreSalesApiController;
use App\Http\Controllers\App\ExpenseRequestApiController;
use App\Http\Controllers\App\AccountsApiController;

/*
|--------------------------------------------------------------------------
| Home Page Dashboard Routes
|--------------------------------------------------------------------------
*/

Route::post('/ai/summarize', [AiController::class, 'summarize'])->name('ai.summarize');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard-data', [SuperAdminDashboardController::class, 'dashboardData']);
    Route::get('/dashboard/branch-hot-leads', [SuperAdminDashboardController::class, 'branchHotLeads']);
    Route::post('/dashboard/update-prospect-date', [SuperAdminDashboardController::class, 'updateProspectDate']);
    Route::post('/dashboard/update-lead-assignee', [SuperAdminDashboardController::class, 'updateLeadAssignee']);
    Route::get('/dashboard/lead-assignees-list', [SuperAdminDashboardController::class, 'getLeadAssigneesList']);
    Route::get('/product-dashboard-data', [AdminDashboardProductController::class, 'index']);
    Route::get('/product-dashboard-data/filters', [AdminDashboardProductController::class, 'filterOptions']);
    Route::get('/day-sales-tracker/data', [\App\Http\Controllers\DaySalesTrackerController::class, 'data']);
    Route::get('/day-sales-tracker/categories', [\App\Http\Controllers\DaySalesTrackerController::class, 'categories']);
    Route::post('/day-sales-tracker/categories', [\App\Http\Controllers\DaySalesTrackerController::class, 'addCategory']);
    Route::post('/day-sales-tracker/categories/{id}/update', [\App\Http\Controllers\DaySalesTrackerController::class, 'updateCategoryName']);
    Route::post('/day-sales-tracker/categories/{id}/delete', [\App\Http\Controllers\DaySalesTrackerController::class, 'deleteCategory']);
    Route::post('/day-sales-tracker/update-category', [\App\Http\Controllers\DaySalesTrackerController::class, 'updateCategory']);
    Route::post('/day-sales-tracker/update-sale-type', [\App\Http\Controllers\DaySalesTrackerController::class, 'updateSaleType']);
    Route::get('/day-sales-tracker/report', [\App\Http\Controllers\DaySalesTrackerController::class, 'report']);
    Route::get('/day-sales-tracker/trend-analysis', [\App\Http\Controllers\DaySalesTrackerController::class, 'trendAnalysis']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/getLeadQuotations/{leadid}', [QuotationController::class, 'getLeadQuotations']);
    Route::get('/getLeadInvoices/{lead}', [MobileLeadShowController::class, 'invoices']);
    Route::get('/getAllQuotations', [QuotationController::class, 'getAllQuotations']);
});

// Route::get('/products', [ProductController::class, 'getProducts']);



// ── Product catalogue ──────────────────────────────────────────
Route::get('products',        [LeadProductController::class, 'productList']);
Route::get('products/{id}',   [LeadProductController::class, 'productDetail']);
Route::get('products/{product}/ovp-form-fields', [ProductOvpFormController::class, 'index']);
Route::post('products/{product}/ovp-form-fields', [ProductOvpFormController::class, 'store']);
Route::post('products/{product}/ovp-form-fields/reorder', [ProductOvpFormController::class, 'reorder']);
Route::get('products/{product}/ovp-form-schema', [ProductOvpFormController::class, 'schema']);
Route::put('products/{product}/ovp-form-fields/{field}', [ProductOvpFormController::class, 'update']);
Route::patch('products/{product}/ovp-form-fields/{field}/toggle', [ProductOvpFormController::class, 'toggle']);
Route::delete('products/{product}/ovp-form-fields/{field}', [ProductOvpFormController::class, 'destroy']);

// ── Lead Products (Deals) ──────────────────────────────────────
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('lead-products/{lead_id}', [LeadProductController::class, 'index']);
    Route::post('lead-products',           [LeadProductController::class, 'store']);
    Route::get('lead-products/{id}/production', [LeadProductController::class, 'productionDetail']);
    Route::post('lead-products/{id}/production-initiations', [LeadProductController::class, 'storeProductionInitiation']);
    Route::post('lead-product-price-requests', [LeadProductPriceRequestController::class, 'store']);
    Route::put('lead-products/status',    [LeadProductController::class, 'updateStatus']);
    Route::put('lead-products/{id}',       [LeadProductController::class, 'update']);
    Route::delete('lead-products/{id}',    [LeadProductController::class, 'destroy']);

    // ── Payments ───────────────────────────────────────────────────
    Route::get('payments/{lead_product_id}', [LeadProductController::class, 'paymentHistory']);
    Route::post('payments',                   [LeadProductController::class, 'storePayment']);
    Route::delete('payments/{id}',              [LeadProductController::class, 'destroyPayment']);
});

/*
|--------------------------------------------------------------------------
| Mobile Auth Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'auth'])->prefix('lead-form-fields')->group(function () {

    // ── Meta / Utility ───────────────────────────────────────────────
    Route::get('field-types',  [LeadFormFieldController::class, 'fieldTypes']);   // GET  /api/lead-form-fields/field-types
    Route::get('schema',       [LeadFormFieldController::class, 'schema']);       // GET  /api/lead-form-fields/schema
    Route::post('reorder',     [LeadFormFieldController::class, 'reorder']);      // POST /api/lead-form-fields/reorder
    Route::post('calculate',   [LeadFormFieldController::class, 'calculate']);    // POST /api/lead-form-fields/calculate

    // ── CRUD ─────────────────────────────────────────────────────────
    Route::get('/',            [LeadFormFieldController::class, 'index']);        // GET  /api/lead-form-fields
    Route::post('/',           [LeadFormFieldController::class, 'store']);        // POST /api/lead-form-fields
    Route::get('/{leadFormField}',    [LeadFormFieldController::class, 'show']);  // GET  /api/lead-form-fields/{id}
    Route::put('/{leadFormField}',    [LeadFormFieldController::class, 'update']); // PUT  /api/lead-form-fields/{id}
    Route::patch('/{leadFormField}',  [LeadFormFieldController::class, 'update']); // PATCH /api/lead-form-fields/{id}
    Route::delete('/{leadFormField}', [LeadFormFieldController::class, 'destroy']); // DELETE /api/lead-form-fields/{id}
    Route::patch('/{leadFormField}/toggle', [LeadFormFieldController::class, 'toggle']); // PATCH /api/lead-form-fields/{id}/toggle
});

Route::prefix('mobile/auth')->group(function () {
    Route::post('login',    [MobileAuthController::class, 'login']);
    Route::post('register', [MobileAuthController::class, 'register']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [MobileAuthController::class, 'logout']);
        Route::get('me',      [MobileAuthController::class, 'me']);
    });
});



Route::get('/get-outcome-category', [OutcomeCategoryController::class, 'getOutcomeCategory']);
Route::get('/get-subcategories/{id}', [OutcomeCategoryController::class, 'getSubCategories']);
// Mobile app's "Change Status" picker relies on the authenticated user's
// company_id to scope statuses (see LeadController::leadStatus) — must run
// behind auth:sanctum so the Bearer token actually resolves to a user.
Route::get('/get-lead-status', [LeadController::class, 'leadStatus'])->middleware('auth:sanctum');
Route::get('/get-lead-source', [LeadController::class, 'leadSource']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/reminder-list', [\App\Http\Controllers\App\AppApiController::class, 'reminderList']);
    Route::get('/quotation/{quotation}', [QuotationController::class, 'apiShow']);
    Route::post('/create-quotation', [QuotationController::class, 'apiStore']);
    Route::put('/quotation/{quotation}', [QuotationController::class, 'apiUpdate']);
    Route::patch('/quotation/{quotation}', [QuotationController::class, 'apiUpdate']);
});

/*
|--------------------------------------------------------------------------
| Mobile Dashboard Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('mobile')->name('mobile.')->group(function () {
    Route::get('dashboard', [MobileDashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/branch-hot-leads', [MobileDashboardController::class, 'branchHotLeads'])->name('dashboard.branch-hot-leads');
    Route::post('dashboard/update-prospect-date', [SuperAdminDashboardController::class, 'updateProspectDate'])->name('dashboard.update-prospect-date');
    Route::post('dashboard/update-lead-assignee', [SuperAdminDashboardController::class, 'updateLeadAssignee'])->name('dashboard.update-lead-assignee');
    Route::get('dashboard/lead-assignees-list', [SuperAdminDashboardController::class, 'getLeadAssigneesList'])->name('dashboard.lead-assignees-list');
    Route::get('menu', [AppMenuController::class, 'index'])->name('menu');
    Route::get('modules', [AppMenuController::class, 'modules'])->name('modules');
    Route::get('hrms/pending-counts', [AppMenuController::class, 'hrmsPendingCounts'])->name('hrms.pending-counts');
    Route::prefix('hrms')->name('hrms.')->group(function () {
        Route::get('reminders/status',  [ReminderStatusApiController::class, 'status'])->name('reminders.status');
        Route::get('dashboard',         [DashboardApiController::class,  'index'])->name('dashboard');
        Route::get('employees/meta',    [EmployeeApiController::class,    'meta'])->name('employees.meta');
        Route::get('employees',         [EmployeeApiController::class,    'index'])->name('employees.index');
        Route::get('employees/{id}',    [EmployeeApiController::class,    'show'])->name('employees.show');
        Route::patch('employees/{id}/status', [EmployeeApiController::class, 'updateStatus'])->name('employees.status.update');

        Route::get('interns',      [InternApiController::class, 'index'])->name('interns.index');
        // Static segment before the {id} wildcard below — same rule as
        // employees/meta above.
        Route::get('interns/meta', [InternApiController::class, 'meta'])->name('interns.meta');
        Route::get('interns/{id}', [InternApiController::class, 'show'])->name('interns.show');
        Route::patch('interns/{id}/status', [InternApiController::class, 'updateStatus'])->name('interns.status.update');

        Route::get('attendance',            [AttendanceApiController::class, 'index'])->name('attendance.index');

        // ── Manual Check-In / Mark Leave / Checkout (HR/Admin only) ──────────
        // Static segments MUST come before the {id} wildcard below.
        Route::get('attendance/attendees',  [AttendanceApiController::class, 'attendees'])->name('attendance.attendees');
        Route::get('attendance/lookup',     [AttendanceApiController::class, 'lookup'])->name('attendance.lookup');
        Route::post('attendance',           [AttendanceApiController::class, 'store'])->name('attendance.store');
        Route::post('attendance/checkout',  [AttendanceApiController::class, 'storeCheckout'])->name('attendance.checkout.store');

        // ── Edit an existing manual attendance record (HR/Admin only) ────────
        // Distinct from store()/storeCheckout() above — these never create a
        // new record, only correct login_time/logout_time/remarks on one that
        // already exists. store()'s duplicate-prevention is untouched.
        Route::put('attendance/{id}/checkin',  [AttendanceApiController::class, 'updateCheckIn'])->name('attendance.checkin.update');
        Route::put('attendance/{id}/checkout', [AttendanceApiController::class, 'updateCheckOut'])->name('attendance.checkout.update');

        Route::get('attendance/{id}', [AttendanceApiController::class, 'show'])->name('attendance.show');

        Route::get('assets/meta',   [AssetApiController::class, 'meta'])->name('assets.meta');
        Route::get('assets',        [AssetApiController::class, 'index'])->name('assets.index');
        Route::get('assets/{id}',   [AssetApiController::class, 'show'])->name('assets.show');

        Route::get('holidays/meta', [HolidayApiController::class, 'meta'])->name('holidays.meta');
        Route::get('holidays',      [HolidayApiController::class, 'index'])->name('holidays.index');

        Route::get('leave-types',      [LeaveTypeApiController::class, 'index'])->name('leave-types.index');
        Route::get('leave-types/{leaveType}', [LeaveTypeApiController::class, 'show'])->name('leave-types.show');

        // Leave Requests — static routes BEFORE wildcard
        Route::get('leave-requests/meta',               [LeaveRequestApiController::class, 'meta'])->name('leave-requests.meta');
        Route::get('leave-requests/pending-approvals',  [LeaveRequestApiController::class, 'pendingApprovals'])->name('leave-requests.pending-approvals');
        Route::get('leave-requests/handled-approvals',  [LeaveRequestApiController::class, 'handledApprovals'])->name('leave-requests.handled-approvals');

        Route::get('leave-requests',                    [LeaveRequestApiController::class, 'index'])->name('leave-requests.index');
        Route::post('leave-requests',                   [LeaveRequestApiController::class, 'store'])->name('leave-requests.store');
        Route::get('leave-requests/{leaveRequest}',     [LeaveRequestApiController::class, 'show'])->name('leave-requests.show');

        // Approve / Reject
        Route::post('leave-requests/{leaveRequest}/approvals/{approval}/approve', [LeaveRequestApiController::class, 'approve'])->name('leave-requests.approve');
        Route::post('leave-requests/{leaveRequest}/approvals/{approval}/reject',  [LeaveRequestApiController::class, 'reject'])->name('leave-requests.reject');

        // Permission Requests — static routes BEFORE wildcard
        Route::get('permission-requests/meta',              [PermissionRequestApiController::class, 'meta'])->name('permission-requests.meta');
        Route::get('permission-requests/pending-approvals', [PermissionRequestApiController::class, 'pendingApprovals'])->name('permission-requests.pending-approvals');
        Route::get('permission-requests/handled-approvals', [PermissionRequestApiController::class, 'handledApprovals'])->name('permission-requests.handled-approvals');

        Route::get('permission-requests',                   [PermissionRequestApiController::class, 'index'])->name('permission-requests.index');
        Route::post('permission-requests',                  [PermissionRequestApiController::class, 'store'])->name('permission-requests.store');
        Route::get('permission-requests/{permissionRequest}', [PermissionRequestApiController::class, 'show'])->name('permission-requests.show');

        // Approve / Reject
        Route::post('permission-requests/{permissionRequest}/approvals/{approval}/approve', [PermissionRequestApiController::class, 'approve'])->name('permission-requests.approve');
        Route::post('permission-requests/{permissionRequest}/approvals/{approval}/reject',  [PermissionRequestApiController::class, 'reject'])->name('permission-requests.reject');

        // OD (On Duty) Requests — static routes BEFORE wildcard
        Route::get('od-requests/meta',               [OdRequestApiController::class, 'meta'])->name('od-requests.meta');
        Route::get('od-requests/active',             [OdRequestApiController::class, 'active'])->name('od-requests.active');
        Route::get('od-requests/pending-approvals',  [OdRequestApiController::class, 'pendingApprovals'])->name('od-requests.pending-approvals');
        Route::get('od-requests/handled-approvals',  [OdRequestApiController::class, 'handledApprovals'])->name('od-requests.handled-approvals');

        Route::get('od-requests',                    [OdRequestApiController::class, 'index'])->name('od-requests.index');
        Route::post('od-requests',                   [OdRequestApiController::class, 'store'])->name('od-requests.store');
        Route::get('od-requests/{odRequest}',         [OdRequestApiController::class, 'show'])->name('od-requests.show');

        // Gate Out / Gate In (End OD)
        Route::post('od-requests/{odRequest}/gate-out', [OdRequestApiController::class, 'recordGateOut'])->name('od-requests.gate-out');
        Route::post('od-requests/{odRequest}/gate-in',  [OdRequestApiController::class, 'recordGateIn'])->name('od-requests.gate-in');

        // Approve / Reject
        Route::post('od-requests/{odRequest}/approvals/{approval}/approve', [OdRequestApiController::class, 'approve'])->name('od-requests.approve');
        Route::post('od-requests/{odRequest}/approvals/{approval}/reject',  [OdRequestApiController::class, 'reject'])->name('od-requests.reject');

        // Recruitment — static routes BEFORE wildcard.
        Route::get('recruitment/meta', [RecruitmentApiController::class, 'meta'])->name('recruitment.meta');
        Route::get('recruitment/call-updates', [RecruitmentApiController::class, 'callUpdates'])->name('recruitment.call-updates.index');
        Route::get('recruitment/reminders', [RecruitmentApiController::class, 'reminders'])->name('recruitment.reminders.index');
        Route::patch('recruitment/reminders/{reminder}/complete', [RecruitmentApiController::class, 'completeReminder'])->name('recruitment.reminders.complete');
        Route::patch('recruitment/reminders/{reminder}/incomplete', [RecruitmentApiController::class, 'incompleteReminder'])->name('recruitment.reminders.incomplete');
        Route::delete('recruitment/reminders/{reminder}', [RecruitmentApiController::class, 'destroyReminder'])->name('recruitment.reminders.destroy');

        Route::get('recruitment',              [RecruitmentApiController::class, 'index'])->name('recruitment.index');
        Route::post('recruitment',             [RecruitmentApiController::class, 'store'])->name('recruitment.store');
        Route::get('recruitment/{recruitment}', [RecruitmentApiController::class, 'show'])->name('recruitment.show');

        Route::post('recruitment/{recruitment}/call-updates', [RecruitmentApiController::class, 'storeCallUpdate'])
            ->name('recruitment.call-updates.store');
        Route::post('recruitment/{recruitment}/reminders', [RecruitmentApiController::class, 'storeReminder'])
            ->name('recruitment.reminders.store');
        Route::post('recruitment/{recruitment}/interviews', [RecruitmentApiController::class, 'storeInterview'])
            ->name('recruitment.interviews.store');
        Route::put('recruitment/{recruitment}/interviews/{interview}', [RecruitmentApiController::class, 'updateInterview'])
            ->name('recruitment.interviews.update');
        Route::patch('recruitment/{recruitment}/status', [RecruitmentApiController::class, 'updateStatus'])
            ->name('recruitment.status.update');

        // Petty Cash — main DR/CR ledger (create + edit only, no delete/approval —
        // see PettyCashApiController's class doc-comment) plus the separate Rani
        // side-account (full CRUD). Static routes before wildcard.
        Route::get('petty-cash', [PettyCashApiController::class, 'report'])->name('petty-cash.report');
        Route::post('petty-cash', [PettyCashApiController::class, 'store'])->name('petty-cash.store');
        Route::put('petty-cash/{entry}', [PettyCashApiController::class, 'update'])->name('petty-cash.update');
        Route::delete('petty-cash/{entry}', [PettyCashApiController::class, 'destroy'])->name('petty-cash.destroy');

        Route::get('petty-cash/rani', [PettyCashApiController::class, 'raniIndex'])->name('petty-cash.rani.index');
        Route::post('petty-cash/rani', [PettyCashApiController::class, 'raniStore'])->name('petty-cash.rani.store');
        Route::put('petty-cash/rani/{raniEntry}', [PettyCashApiController::class, 'raniUpdate'])->name('petty-cash.rani.update');
        Route::delete('petty-cash/rani/{raniEntry}', [PettyCashApiController::class, 'raniDestroy'])->name('petty-cash.rani.destroy');

        Route::get('facility-titles', [FacilityManagementApiController::class, 'titles'])
            ->name('facility-titles.index');

        // ── Facility Management CRUD ──────────────────────────────────────────────
        Route::get('facility-management',             [FacilityManagementApiController::class, 'index'])
            ->name('facility-management.index');

        Route::post('facility-management',            [FacilityManagementApiController::class, 'store'])
            ->name('facility-management.store');

        Route::get('facility-management/{facilityManagement}',    [FacilityManagementApiController::class, 'show'])
            ->name('facility-management.show');

        Route::put('facility-management/{facilityManagement}',    [FacilityManagementApiController::class, 'update'])
            ->name('facility-management.update');

        Route::delete('facility-management/{facilityManagement}', [FacilityManagementApiController::class, 'destroy'])
            ->name('facility-management.destroy');

        Route::get('visitor-management',              [VisitorManagementApiController::class, 'index'])->name('visitor-management.index');
        Route::get('visitor-management/qr-code',      [VisitorManagementApiController::class, 'qrCode'])->name('visitor-management.qr-code');
        Route::post('visitor-management',             [VisitorManagementApiController::class, 'store'])->name('visitor-management.store');
        Route::get('visitor-management/{id}',         [VisitorManagementApiController::class, 'show'])->name('visitor-management.show');
        Route::put('visitor-management/{id}',         [VisitorManagementApiController::class, 'update'])->name('visitor-management.update');
        Route::delete('visitor-management/{id}',      [VisitorManagementApiController::class, 'destroy'])->name('visitor-management.destroy');

        // ── Outside Office Attendance Approval (HR/Admin) ─────────────────────
        // Submission itself happens via the self-service
        // mobile/attendance/check-in|check-out endpoints (below) — this is
        // only the review queue.
        Route::get('outside-office-requests', [OutsideOfficeApprovalApiController::class, 'index'])->name('outside-office-requests.index');
        Route::post('outside-office-requests/{outsideOfficeRequest}/approve', [OutsideOfficeApprovalApiController::class, 'approve'])->name('outside-office-requests.approve');
        Route::post('outside-office-requests/{outsideOfficeRequest}/reject',  [OutsideOfficeApprovalApiController::class, 'reject'])->name('outside-office-requests.reject');

        // ── Face Registration (HR/Admin only) ─────────────────────────────────
        // Deliberately namespaced under hrms/, not under the self-service
        // face-attendance/ group below — employees never hit these routes,
        // only HR/Admin, on an employee's behalf. See
        // FaceRegistrationApiController's class doc comment.
        Route::get('face-registration/employees', [FaceRegistrationApiController::class, 'index'])->name('face-registration.employees');
        Route::post('face-registration/register', [FaceRegistrationApiController::class, 'register'])->name('face-registration.register');

        // ── Self-service Face Registration & HR Face Update Approval ──────────
        Route::get('face-registration/self/status', [\App\Http\Controllers\App\HRMS\SelfFaceRegistrationApiController::class, 'selfStatus'])->name('face-registration.self.status');
        Route::post('face-registration/self/register', [\App\Http\Controllers\App\HRMS\SelfFaceRegistrationApiController::class, 'selfRegister'])->name('face-registration.self.register');
        Route::post('face-registration/self/verify', [\App\Http\Controllers\App\HRMS\SelfFaceRegistrationApiController::class, 'selfVerify'])->name('face-registration.self.verify');
        Route::get('face-update-requests/mine', [\App\Http\Controllers\App\HRMS\SelfFaceRegistrationApiController::class, 'myRequests'])->name('face-update-requests.mine');
        Route::post('face-update-requests', [\App\Http\Controllers\App\HRMS\SelfFaceRegistrationApiController::class, 'storeRequest'])->name('face-update-requests.store');
        Route::get('face-update-requests', [\App\Http\Controllers\App\HRMS\SelfFaceRegistrationApiController::class, 'hrIndex'])->name('face-update-requests.index');
        Route::post('face-update-requests/{faceUpdateRequest}/approve', [\App\Http\Controllers\App\HRMS\SelfFaceRegistrationApiController::class, 'approve'])->name('face-update-requests.approve');
        Route::post('face-update-requests/{faceUpdateRequest}/reject', [\App\Http\Controllers\App\HRMS\SelfFaceRegistrationApiController::class, 'reject'])->name('face-update-requests.reject');

        // ── Timesheet LOP (HR/Admin only) ─────────────────────────────────────
        Route::get('timesheet-lop/meta', [TimesheetLopApiController::class, 'meta'])->name('timesheet-lop.meta');
        Route::get('timesheet-lop', [TimesheetLopApiController::class, 'index'])->name('timesheet-lop.index');
        Route::get('timesheet-lop/details/{employeeId}', [TimesheetLopApiController::class, 'details'])->name('timesheet-lop.details');

        // ── Announcements (HRMS) ──────────────────────────────────────────────
        Route::get('announcements', [AnnouncementApiController::class, 'index'])->name('announcements.index');
        Route::post('announcements', [AnnouncementApiController::class, 'store'])->name('announcements.store');
        Route::get('announcements/{announcement}', [AnnouncementApiController::class, 'show'])->name('announcements.show');
        Route::put('announcements/{announcement}', [AnnouncementApiController::class, 'update'])->name('announcements.update');
        Route::delete('announcements/{announcement}', [AnnouncementApiController::class, 'destroy'])->name('announcements.destroy');
        Route::patch('announcements/{announcement}/toggle-status', [AnnouncementApiController::class, 'toggleStatus'])->name('announcements.toggle-status');

        // ── House Keeping (HRMS) ──────────────────────────────────────────────
        Route::prefix('house-keeping')->name('house-keeping.')->group(function () {
            // Cleaning Sheet
            Route::get('cleaning-sheet', [HouseKeepingApiController::class, 'cleaningSheet'])->name('cleaning-sheet');
            Route::post('cleaning-sheet/toggle', [HouseKeepingApiController::class, 'toggleCompletion'])->name('cleaning-sheet.toggle');

            // Employees
            Route::get('employees', [HouseKeepingApiController::class, 'employees'])->name('employees.index');
            Route::post('employees', [HouseKeepingApiController::class, 'storeEmployee'])->name('employees.store');
            Route::put('employees/{id}', [HouseKeepingApiController::class, 'updateEmployee'])->name('employees.update');
            Route::delete('employees/{id}', [HouseKeepingApiController::class, 'destroyEmployee'])->name('employees.destroy');

            // Attendance
            Route::get('attendances', [HouseKeepingApiController::class, 'attendances'])->name('attendances.index');
            Route::post('attendances', [HouseKeepingApiController::class, 'saveAttendances'])->name('attendances.store');
            Route::get('attendances/history', [HouseKeepingApiController::class, 'attendanceHistory'])->name('attendances.history');
            Route::delete('attendances/{id}', [HouseKeepingApiController::class, 'destroyAttendance'])->name('attendances.destroy');

            // Salaries
            Route::get('salaries', [HouseKeepingApiController::class, 'salaries'])->name('salaries.index');
            Route::post('salaries', [HouseKeepingApiController::class, 'saveSalary'])->name('salaries.store');
            Route::get('salaries/history', [HouseKeepingApiController::class, 'salaryHistory'])->name('salaries.history');
            Route::delete('salaries/{id}', [HouseKeepingApiController::class, 'destroySalary'])->name('salaries.destroy');

            // Categories (Masters)
            Route::get('categories', [HouseKeepingApiController::class, 'categories'])->name('categories.index');
            Route::post('categories', [HouseKeepingApiController::class, 'storeCategory'])->name('categories.store');
            Route::put('categories/{id}', [HouseKeepingApiController::class, 'updateCategory'])->name('categories.update');
            Route::delete('categories/{id}', [HouseKeepingApiController::class, 'destroyCategory'])->name('categories.destroy');

            // Works (Masters)
            Route::get('works', [HouseKeepingApiController::class, 'works'])->name('works.index');
            Route::post('works', [HouseKeepingApiController::class, 'storeWork'])->name('works.store');
            Route::put('works/{id}', [HouseKeepingApiController::class, 'updateWork'])->name('works.update');
            Route::delete('works/{id}', [HouseKeepingApiController::class, 'destroyWork'])->name('works.destroy');
        });

        // ── Payroll (HRMS) ────────────────────────────────────────────────────
        Route::prefix('payroll')->name('payroll.')->group(function () {
            Route::get('/', [PayrollApiController::class, 'index'])->name('index');
            Route::get('create-data', [PayrollApiController::class, 'createData'])->name('create-data');
            Route::get('preview-rows', [PayrollApiController::class, 'previewRows'])->name('preview-rows');
            Route::post('/', [PayrollApiController::class, 'store'])->name('store');
            Route::get('{payroll}', [PayrollApiController::class, 'show'])->name('show');
            Route::get('{payroll}/payslip/{item}', [PayrollApiController::class, 'payslip'])->name('payslip');
            Route::get('{payroll}/payslip/{item}/pdf', [PayrollApiController::class, 'payslipPdf'])->name('payslip-pdf');
        });
    });

    // ── Face Attendance (new self-service module, separate from the
    // existing HRMS check-in/out flow above) ──────────────────────────────
    // Parallel to, not nested inside, the "attendance" group below — this is
    // a distinct Modules-tab tile with its own 1:1 face-verification gate.
    // See FaceAttendanceApiController's class doc comment for why the
    // existing attendance/check-in|check-out routes are left untouched.
    Route::prefix('face-attendance')->name('face-attendance.')->group(function () {
        Route::get('status', [FaceAttendanceApiController::class, 'status'])->name('status');
        Route::post('recognize', [FaceAttendanceApiController::class, 'recognize'])->name('recognize');
        Route::post('mark', [FaceAttendanceApiController::class, 'markAttendance'])->name('mark');
        Route::post('check-in', [FaceAttendanceApiController::class, 'checkIn'])->name('check-in');
        Route::post('check-out', [FaceAttendanceApiController::class, 'checkOut'])->name('check-out');
    });

    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::post('check-in', [MobileDailyAttendanceController::class, 'attendanceCheckIn'])->name('check-in');
        Route::post('check-out', [MobileDailyAttendanceController::class, 'attendanceCheckOut'])->name('check-out');
        Route::get('checkout-eligibility', [MobileDailyAttendanceController::class, 'checkoutEligibility'])->name('checkout-eligibility');
        Route::get('daily-list', [MobileDailyAttendanceController::class, 'dailyAttendanceList'])->name('daily-list');
        Route::get('/branch-location', [AttendanceLocationApiController::class, 'myBranch']);
        // Self-service poll: "do I have an outside-office request pending/
        // approved/rejected today?" — lets the app show the right status
        // without attempting another check-in/out.
        Route::get('outside-office-status', [MobileDailyAttendanceController::class, 'outsideOfficeStatus'])->name('outside-office-status');
        // Self-service resubmission of a REJECTED outside-office request —
        // distinct from the HR-only outside-office-requests/{id}/approve|
        // reject pair above (that's the review side; this is the employee
        // acting on a decision). See DailyAttendanceController::resubmitOutsideOffice().
        Route::post('outside-office-requests/{outsideOfficeRequest}/resubmit', [MobileDailyAttendanceController::class, 'resubmitOutsideOffice'])->name('outside-office-requests.resubmit');
    });

    // ── CRM Tasks & Reminders ──────────────────────────────────────────────
    // Mobile JSON mirror of the web "Tasks & Reminders" page
    // (App\Http\Controllers\CrmTaskController) — see CrmTaskApiController's
    // class doc comment. Not nested under mobile/leads/{lead}/... like the
    // per-lead reminder CRUD above, since this is a cross-lead management
    // view, not scoped to a single lead.
    Route::prefix('crm-tasks')->name('crm-tasks.')->group(function () {
        Route::get('/',                     [CrmTaskApiController::class, 'index'])->name('index');
        Route::patch('/{reminder}/complete',   [CrmTaskApiController::class, 'complete'])->name('complete');
        Route::patch('/{reminder}/incomplete', [CrmTaskApiController::class, 'incomplete'])->name('incomplete');
    });

    // ── OVP Module ───────────────────────────────────────────────────────────────
    Route::prefix('ovp')->name('ovp.')->group(function () {
        Route::get('/filters',                               [OvpModuleApiController::class, 'filters'])->name('filters');
        Route::get('/',                                      [OvpModuleApiController::class, 'index'])->name('index');
        Route::get('/executives',                            [OvpModuleApiController::class, 'executives'])->name('executives');
        Route::post('/{productionInitiation}/allocate',      [OvpModuleApiController::class, 'allocate'])->name('allocate');
        Route::post('/{productionInitiation}/review',        [OvpModuleApiController::class, 'review'])->name('review');
    });

    // ── Production Approvals ─────────────────────────────────────────────────────
    Route::prefix('production-approvals')->name('production-approvals.')->group(function () {
        // Static routes MUST come before the {productionInitiation} wildcard.
        Route::get('/filters',                                   [ProductionApprovalApiController::class, 'filters'])->name('filters');
        Route::get('/',                                          [ProductionApprovalApiController::class, 'index'])->name('index');
        Route::post('/{productionInitiation}/review',            [ProductionApprovalApiController::class, 'review'])->name('review');
    });

    // ── Production Initiation ──────────────────────────────────────────────────────
    Route::prefix('production-initiation')->name('production-initiation.')->group(function () {
        Route::get('/{leadProduct}/schema', [ProductionInitiationApiController::class, 'schema'])->name('schema');
        Route::post('/{leadProduct}/store',  [ProductionInitiationApiController::class, 'store'])->name('store');
    });

    Route::prefix('projects')->name('projects.')->group(function () {

        // ── Static / literal segments FIRST ─────────────────────────────────
        Route::get('dashboard', [ProjectApiController::class, 'dashboard'])
            ->name('dashboard');
        Route::get('dashboard/section', [ProjectApiController::class, 'dashboardSection'])
            ->name('dashboard.section');
        Route::get('notifications/summary', [ProjectApiController::class, 'notificationsSummary'])
            ->name('notifications.summary');

        Route::get('timesheets',  [ProjectApiController::class, 'timesheets'])
            ->name('timesheets.index');
        Route::post('timesheets', [ProjectApiController::class, 'storeTimesheet'])
            ->name('timesheets.store');

        Route::patch('timesheets/{timesheet}/status', [ProjectApiController::class, 'updateTimesheetStatus'])
            ->name('timesheets.update-status');

        Route::get('/', [ProjectApiController::class, 'index'])
            ->name('index');

        Route::post('updates/quick', [ProjectApiController::class, 'storeQuickUpdate'])
            ->name('updates.quick-store');

        Route::post('bulk-allocate', [ProjectApiController::class, 'bulkAllocate'])
            ->name('bulk-allocate');

        Route::get('my-accounts', [ProjectApiController::class, 'myAccounts'])
            ->name('mobile.projects.my-accounts.index');

        Route::get('my-accounts/{lead}', [ProjectApiController::class, 'showMyAccount'])
            ->name('mobile.projects.my-accounts.show');

        Route::get('designing-dashboard', [ProjectApiController::class, 'designingDashboard'])
            ->name('mobile.projects.designing-dashboard');

        Route::post('designing-dashboard/update-task', [ProjectApiController::class, 'updatePlannedTask'])
            ->name('mobile.projects.designing-dashboard.update-task');

        Route::post('designing-dashboard/allocate', [ProjectApiController::class, 'allocateDailyTask'])
            ->name('mobile.projects.designing-dashboard.allocate');

        // ── Testing Department Dashboard ─────────────────────────────────────
        // Mobile mirror of ProjectController::dashboard()'s 'testing' branch +
        // testingDetails()/updateTestingStatus() — see ProjectApiController's
        // doc comments. Static 'testing-dashboard'/'bugs' segments must stay
        // ahead of the '/{productionInitiation}' wildcard below, same reason
        // 'designing-dashboard' does.
        Route::get('testing-dashboard', [ProjectApiController::class, 'testingDashboard'])
            ->name('mobile.projects.testing-dashboard');
        Route::get('testing-dashboard/{productionInitiation}', [ProjectApiController::class, 'testingProjectDetails'])
            ->name('mobile.projects.testing-dashboard.show');
        Route::get('testing-dashboard/{productionInitiation}/summary-report', [ProjectApiController::class, 'testingSummaryReport'])
            ->name('mobile.projects.testing-dashboard.summary-report');
        Route::get('testing-dashboard/{productionInitiation}/summary-report-pdf', [ProjectApiController::class, 'exportTestingSummaryReportPdf'])
            ->name('mobile.projects.testing-dashboard.summary-report-pdf');
        Route::post('testing-dashboard/{productionInitiation}/status', [ProjectApiController::class, 'updateTestingStatus'])
            ->name('mobile.projects.testing-dashboard.update-status');
        Route::patch('bugs/{bug}/status', [ProjectApiController::class, 'updateBugStatus'])
            ->name('mobile.projects.bugs.update-status');

        // ── Production Tasks — mirrors web's NEW ProductionTaskController
        //    flow (Projects > Tasks), with Timesheet auto-linkage on store().
        //    Static 'tasks' segments must stay ahead of the
        //    '/{productionInitiation}' wildcard below, same reason
        //    'testing-dashboard'/'bugs' do.
        Route::get('tasks/meta', [ProductionTaskApiController::class, 'meta'])
            ->name('mobile.projects.tasks.meta');
        Route::get('tasks', [ProductionTaskApiController::class, 'index'])
            ->name('mobile.projects.tasks.index');
        Route::get('tasks/kanban', [ProductionTaskApiController::class, 'kanban'])
            ->name('mobile.projects.tasks.kanban');
        Route::post('tasks', [ProductionTaskApiController::class, 'store'])
            ->name('mobile.projects.tasks.store');
        Route::post('tasks/support-task', [ProductionTaskApiController::class, 'storeSupportTask'])
            ->name('mobile.projects.tasks.support-task.store');
        Route::post('tasks/statuses', [ProductionTaskApiController::class, 'storeStatus'])
            ->name('mobile.projects.tasks.statuses.store');
        Route::post('tasks/statuses/reorder', [ProductionTaskApiController::class, 'reorderStatuses'])
            ->name('mobile.projects.tasks.statuses.reorder');
        Route::patch('tasks/statuses/{taskStatus}', [ProductionTaskApiController::class, 'updateKanbanStatus'])
            ->name('mobile.projects.tasks.statuses.update');
        Route::delete('tasks/statuses/{taskStatus}', [ProductionTaskApiController::class, 'destroyStatus'])
            ->name('mobile.projects.tasks.statuses.destroy');
        Route::patch('tasks/{task}/status', [ProductionTaskApiController::class, 'updateStatus'])
            ->name('mobile.projects.tasks.update-status');
        Route::delete('tasks/{task}', [ProductionTaskApiController::class, 'destroy'])
            ->name('mobile.projects.tasks.destroy');

        // ── Production Campaigns (mirrors web CustomerCampaignController) ──
        Route::get('campaigns/meta', [CampaignApiController::class, 'meta'])
            ->name('mobile.projects.campaigns.meta');
        Route::get('campaigns', [CampaignApiController::class, 'index'])
            ->name('mobile.projects.campaigns.index');
        Route::get('campaigns/{lead}', [CampaignApiController::class, 'show'])
            ->name('mobile.projects.campaigns.show');
        Route::post('campaigns/{lead}', [CampaignApiController::class, 'store'])
            ->name('mobile.projects.campaigns.store');
        Route::put('campaigns/{campaign}', [CampaignApiController::class, 'update'])
            ->name('mobile.projects.campaigns.update');
        Route::delete('campaigns/{campaign}', [CampaignApiController::class, 'destroy'])
            ->name('mobile.projects.campaigns.destroy');
        Route::post('campaigns/{campaign}/pause', [CampaignApiController::class, 'pause'])
            ->name('mobile.projects.campaigns.pause');
        Route::post('campaigns/{campaign}/resume', [CampaignApiController::class, 'resume'])
            ->name('mobile.projects.campaigns.resume');
        Route::post('campaigns/{campaign}/extend', [CampaignApiController::class, 'extend'])
            ->name('mobile.projects.campaigns.extend');
        Route::post('campaigns/{campaign}/stop', [CampaignApiController::class, 'stop'])
            ->name('mobile.projects.campaigns.stop');

        // ── Production SMM Sheet (mirrors web SmmSheetController) ──
        Route::get('smm-sheet', [SmmSheetApiController::class, 'index'])
            ->name('mobile.projects.smm-sheet.index');
        Route::post('smm-sheet/entry', [SmmSheetApiController::class, 'storeEntry'])
            ->name('mobile.projects.smm-sheet.entry');
        Route::get('smm-sheet/{id}/history', [SmmSheetApiController::class, 'history'])
            ->name('mobile.projects.smm-sheet.history');
        Route::get('smm-sheet/active-accounts', [SmmSheetApiController::class, 'activeAccounts'])
            ->name('mobile.projects.smm-sheet.active-accounts');

        // ── {productionInitiation} wildcard LAST ────────────────────────────
        Route::get('/{productionInitiation}', [ProjectApiController::class, 'show'])
            ->name('show');
        Route::post('/{productionInitiation}/prospect', [ProjectApiController::class, 'updateProspect'])
            ->name('mobile.projects.prospect.update');
        Route::post('/{productionInitiation}/allocate', [ProjectApiController::class, 'allocate'])
            ->name('allocate');
        Route::post('/{productionInitiation}/employee-allocate', [ProjectApiController::class, 'allocateEmployees'])
            ->name('employee-allocate');
        Route::post('/{productionInitiation}/schedule', [ProjectApiController::class, 'updateSchedule'])
            ->name('schedule.update');
        Route::post('/{productionInitiation}/updates', [ProjectApiController::class, 'storeUpdate'])
            ->name('updates.store');
        Route::post('/{productionInitiation}/move-to-testing', [ProjectApiController::class, 'moveToTesting'])
            ->name('mobile.projects.move-to-testing');
        Route::post('/{productionInitiation}/bugs', [ProjectApiController::class, 'storeBug'])
            ->name('mobile.projects.bugs.store');

        Route::patch('{productionInitiation}/content-calendar-sheet', [ProjectApiController::class, 'updateContentCalendarSheet'])
            ->name('mobile.projects.content-calendar-sheet.update');
        Route::patch('{productionInitiation}/content-calendar/approve', [ProjectApiController::class, 'approveContentCalendar'])
            ->name('mobile.projects.content-calendar.approve');
        Route::get('{productionInitiation}/content-calendar-data', [ProjectApiController::class, 'fetchContentCalendarData'])
            ->name('mobile.projects.content-calendar-data');
    });

    Route::get('/cst-allocation', [CstAllocationApiController::class, 'index']);
    Route::get('/cst-allocation/filters', [CstAllocationApiController::class, 'filters']);
    Route::get('/cst-allocation/leads-search', [CstAllocationApiController::class, 'leadsSearch']);
    Route::post('/cst-allocation/{lead}/allocate-tl', [CstAllocationApiController::class, 'allocateTl']);
    Route::post('/cst-allocation/{lead}/allocate-executive', [CstAllocationApiController::class, 'allocateExecutive']);

    // ── Pre-Sales Workspace — mirrors web's PreSalesController exactly ──────
    Route::get('/pre-sales', [PreSalesApiController::class, 'index']);
    Route::get('/pre-sales/filters', [PreSalesApiController::class, 'filters']);
    Route::post('/pre-sales/allocate', [PreSalesApiController::class, 'allocate']);

    Route::get('/customer-success/data', [CustomerSuccessDashboardApiController::class, 'data']);
    Route::get('/customer-success/filters', [CustomerSuccessDashboardApiController::class, 'filters']);
    Route::get('/customer-success/section', [CustomerSuccessDashboardApiController::class, 'section']);

    // ── Expense Reimbursements — mirrors web's ExpenseRequestController exactly ──
    Route::get('/expense-requests', [ExpenseRequestApiController::class, 'index']);
    Route::get('/expense-requests/filters', [ExpenseRequestApiController::class, 'filters']);
    Route::post('/expense-requests', [ExpenseRequestApiController::class, 'store']);
    Route::post('/expense-requests/{expenseRequest}/approve', [ExpenseRequestApiController::class, 'approve']);
    Route::post('/expense-requests/{expenseRequest}/reject', [ExpenseRequestApiController::class, 'reject']);

    Route::get('notifications', [MobileNotificationApiController::class, 'index']);
    Route::get('notifications/unread-count', [MobileNotificationApiController::class, 'unreadCount']);
    Route::post('notifications/{notificationId}/read', [MobileNotificationApiController::class, 'markAsRead']);
    Route::post('notifications/read-all', [MobileNotificationApiController::class, 'markAllAsRead']);
    Route::post('device-tokens', [MobileNotificationApiController::class, 'registerDeviceToken']);
    Route::delete('device-tokens', [MobileNotificationApiController::class, 'removeDeviceToken']);
});

/*
|--------------------------------------------------------------------------
| Mobile Leads Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::get('get-lead-status', [MobileLeadController::class, 'statuses']);
    Route::get('get-lead-source', [MobileLeadController::class, 'sources']);
});

Route::middleware('auth:sanctum')->prefix('mobile/leads')->name('mobile.leads.')->group(function () {

    // ── Static routes MUST come before {lead} wildcard ──────────────────────
    Route::get('today-count',      [MobileLeadController::class, 'todayNewLeadsCount'])->name('today-count');
    Route::get('meta',             [MobileLeadController::class, 'meta'])->name('meta');
    Route::get('sources',          [MobileLeadController::class, 'sources'])->name('sources');
    Route::get('statuses',         [MobileLeadController::class, 'statuses'])->name('statuses');
    Route::get('form-fields',      [MobileLeadController::class, 'customFields'])->name('form-fields'); // ← was 'lead-form-fields'

    // Lightweight, paginated employee lookup for "Assigned To" / employee
    // search-as-you-type pickers app-wide (Lead create/edit, Lead List
    // filter, Lead Products filter, Call Updates filter, CRM Tasks filter,
    // Price Requests filter, CST Allocation filter) — mirrors the
    // leads-search endpoint's shape (id/name, 20/page, meta.has_more).
    // Mobile-only; not used by web.
    Route::get('employees-search', [MobileLeadController::class, 'employeesSearch'])->name('employees-search');
    Route::get('search',           [MobileLeadController::class, 'leadsSearch'])->name('search');

    Route::get('/lead-products', [MobileLeadController::class, 'leadProductFunction']);
    Route::get('/call-updates',  [MobileLeadController::class, 'callUpdateFunction']);

    Route::get('price-requests',              [MobileLeadController::class, 'priceRequestIndex']);
    Route::post('price-requests/{req}/approve', [MobileLeadController::class, 'priceRequestApprove']);
    Route::post('price-requests/{req}/reject', [MobileLeadController::class, 'priceRequestReject']);

    // ── Reminder Verification & List ────────────────────────────────────────
    Route::get('reminders/sync',             [MobileLeadShowController::class, 'syncReminders'])->name('reminders.sync');
    Route::get('reminders/{id}/verify',      [MobileLeadShowController::class, 'verifyReminder'])->name('reminders.verify');
    Route::post('reminders/verify-batch',    [MobileLeadShowController::class, 'verifyRemindersBatch'])->name('reminders.verify-batch');
    Route::post('reminder-list',             [AppApiController::class, 'reminderList'])->name('reminders.list');

    // ── CRUD ────────────────────────────────────────────────────────────────
    Route::get('/',          [MobileLeadController::class, 'index'])->name('index');
    Route::post('/',         [MobileLeadController::class, 'store'])->name('store');
    Route::get('/{lead}',    [MobileLeadController::class, 'show'])->name('show');
    Route::put('/{lead}',    [MobileLeadController::class, 'update'])->name('update');
    Route::delete('/{lead}', [MobileLeadController::class, 'destroy'])->name('destroy');

    Route::patch('/{lead}/status',         [MobileLeadController::class, 'updateStatus'])->name('update-status');
    Route::post('/{lead}/custom-fields',   [MobileLeadController::class, 'syncCustomFields'])->name('custom-fields.sync'); // ← removed extra /leads/

    Route::get('/{lead}/meetings',              [LeadMeetingApiController::class, 'index']);
    Route::post('/{lead}/meetings',             [LeadMeetingApiController::class, 'store']);
    Route::put('/{lead}/meetings/{meeting}',    [LeadMeetingApiController::class, 'update']);
    Route::delete('/{lead}/meetings/{meeting}', [LeadMeetingApiController::class, 'destroy']);

    // ── Call Updates ────────────────────────────────────────────────────────
    Route::post('/{lead}/calls',          [MobileLeadShowController::class, 'storeCall'])->name('calls.store');
    Route::put('/{lead}/calls/{call}',    [MobileLeadShowController::class, 'updateCall'])->name('calls.update');
    Route::delete('/{lead}/calls/{call}', [MobileLeadShowController::class, 'destroyCall'])->name('calls.destroy');

    // ── Reminders ───────────────────────────────────────────────────────────
    Route::post('/{lead}/reminders',                      [MobileLeadShowController::class, 'storeReminder'])->name('reminders.store');
    Route::put('/{lead}/reminders/{reminder}',            [MobileLeadShowController::class, 'updateReminder'])->name('reminders.update');
    Route::patch('/{lead}/reminders/{reminder}/complete', [MobileLeadShowController::class, 'completeReminder'])->name('reminders.complete');
    Route::delete('/{lead}/reminders/{reminder}',         [MobileLeadShowController::class, 'destroyReminder'])->name('reminders.destroy');
    Route::post('/reminder-list',                         [AppApiController::class, 'reminderList']);

    // ── CST & Weekly Updates ────────────────────────────────────────────────
    Route::post('/{lead}/cst-updates', [MobileLeadShowController::class, 'storeCstUpdate'])
        ->middleware('can:add-cst-update,lead')
        ->name('cst-updates.store');

    // ── Lead Products ────────────────────────────────────────────────────────
    Route::post('/leadproducts-store',                   [LeadProductController::class, 'store'])->name('products.store');
    Route::put('/{lead}/products/{product}',          [MobileLeadShowController::class, 'updateProduct'])->name('products.update');
    Route::patch('/{lead}/products/{product}/status', [MobileLeadShowController::class, 'updateProductStatus'])->name('products.status');
    Route::delete('/{lead}/products/{product}',       [MobileLeadShowController::class, 'destroyProduct'])->name('products.destroy');

    Route::post('/price-requests', [MobileLeadShowController::class, 'priceRequest'])
        ->name('mobile.leads.price-requests.store');

    // ── Product Payments ─────────────────────────────────────────────────────
    Route::post('/{lead}/products/{product}/payments',             [MobileLeadShowController::class, 'storeProductPayment'])->name('products.payments.store');
    Route::get('/{lead}/products/{product}/payments',   [MobileLeadShowController::class, 'productPayments'])->name('products.payments.index');
    Route::delete('/{lead}/products/{product}/payments/{payment}', [MobileLeadShowController::class, 'destroyProductPayment'])->name('products.payments.destroy');

    // ── Quotations ───────────────────────────────────────────────────────────
    Route::post('/{lead}/quotations',                     [MobileLeadShowController::class, 'storeQuotation'])->name('quotations.store');
    Route::patch('/{lead}/quotations/{quotation}/status', [MobileLeadShowController::class, 'updateQuotationStatus'])->name('quotations.status');
    Route::delete('/{lead}/quotations/{quotation}',       [MobileLeadShowController::class, 'destroyQuotation'])->name('quotations.destroy');
    Route::put('/{lead}/quotations/{quotation}/approve', [MobileLeadShowController::class, 'approveQuotation'])
        ->name('quotations.approve');
    Route::post('/{lead}/quotations/{quotation}/send-email', [MobileLeadShowController::class, 'sendQuotationEmail'])
        ->name('quotations.send-email');

    // ── Invoices (Web Parity: Lead Quote & Inv Tab) ──────────────────────────
    Route::get('/{lead}/invoices', [MobileLeadShowController::class, 'invoices'])->name('invoices.index');
});


/*
|--------------------------------------------------------------------------
| Mobile Reports Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('mobile/reports/crm')->name('mobile.reports.crm.')->group(function () {

    Route::get('/leads-summary', [ReportApiController::class, 'leadsSummaryApi'])->name('index');
    Route::get('/payment-collection', [ReportApiController::class, 'paymentCollectionApi'])->name('payment-collection');
    Route::get('/product-wise', [ReportApiController::class, 'productWiseApi'])->name('product-wise');
    Route::get('/revenue-comparison', [ReportApiController::class, 'revenueComparisonApi'])->name('revenue-comparison');
    Route::get('/branch-comparison', [ReportApiController::class, 'branchComparisonApi'])->name('branch-comparison');
    Route::get('/smm', [ReportApiController::class, 'smmReportApi'])->name('smm');
    Route::get('/sales-comparison', [ReportApiController::class, 'salesComparisonApi'])->name('sales-comparison');
    Route::get('/outstanding', [ReportApiController::class, 'outstandingReportApi'])->name('outstanding');

    // Lightweight, paginated lead lookup for filter dropdowns — built
    // generically (search on company_name/contact_name/mobile_number,
    // 20/page) so any report's Lead filter can call it, not just SMM's.
    Route::get('/leads-search', [ReportApiController::class, 'leadsSearchApi'])->name('leads-search');
});

/*
|--------------------------------------------------------------------------
| Mobile Sales & CST Day Closing Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('mobile/day-closing')->name('mobile.day-closing.')->group(function () {
    Route::get('/', [\App\Http\Controllers\App\SalesDayClosingApiController::class, 'index'])->name('index');
    Route::get('/stats', [\App\Http\Controllers\App\SalesDayClosingApiController::class, 'getStats'])->name('stats');
    Route::get('/call-details', [\App\Http\Controllers\App\SalesDayClosingApiController::class, 'getCallDetails'])->name('call-details');
    Route::post('/', [\App\Http\Controllers\App\SalesDayClosingApiController::class, 'store'])->name('store');
    Route::put('/{closing}', [\App\Http\Controllers\App\SalesDayClosingApiController::class, 'update'])->name('update');
    Route::patch('/{closing}', [\App\Http\Controllers\App\SalesDayClosingApiController::class, 'update'])->name('update-put');
    Route::patch('/{closing}/status', [\App\Http\Controllers\App\SalesDayClosingApiController::class, 'updateStatus'])->name('update-status');
    Route::delete('/{closing}', [\App\Http\Controllers\App\SalesDayClosingApiController::class, 'destroy'])->name('destroy');
});

Route::middleware('auth:sanctum')->prefix('mobile/cst-day-closing')->name('mobile.cst-day-closing.')->group(function () {
    Route::get('/', [\App\Http\Controllers\App\CstDayClosingApiController::class, 'index'])->name('index');
    Route::get('/stats', [\App\Http\Controllers\App\CstDayClosingApiController::class, 'getStats'])->name('stats');
    Route::get('/metric-details', [\App\Http\Controllers\App\CstDayClosingApiController::class, 'getMetricDetails'])->name('metric-details');
    Route::post('/', [\App\Http\Controllers\App\CstDayClosingApiController::class, 'store'])->name('store');
    Route::put('/{closing}', [\App\Http\Controllers\App\CstDayClosingApiController::class, 'update'])->name('update');
    Route::patch('/{closing}', [\App\Http\Controllers\App\CstDayClosingApiController::class, 'update'])->name('update-put');
    Route::patch('/{closing}/status', [\App\Http\Controllers\App\CstDayClosingApiController::class, 'updateStatus'])->name('update-status');
    Route::delete('/{closing}', [\App\Http\Controllers\App\CstDayClosingApiController::class, 'destroy'])->name('destroy');
});

/*
|--------------------------------------------------------------------------
| Mobile Day Sales Tracker Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('mobile/day-sales-tracker')->name('mobile.day-sales-tracker.')->group(function () {
    Route::get('/data', [\App\Http\Controllers\App\DaySalesTrackerApiController::class, 'data'])->name('data');
    Route::get('/categories', [\App\Http\Controllers\App\DaySalesTrackerApiController::class, 'categories'])->name('categories');
    Route::post('/categories', [\App\Http\Controllers\App\DaySalesTrackerApiController::class, 'addCategory'])->name('add-category');
    Route::post('/categories/{id}/update', [\App\Http\Controllers\App\DaySalesTrackerApiController::class, 'updateCategoryName'])->name('update-category-name');
    Route::post('/categories/{id}/delete', [\App\Http\Controllers\App\DaySalesTrackerApiController::class, 'deleteCategory'])->name('delete-category');
    Route::post('/update-category', [\App\Http\Controllers\App\DaySalesTrackerApiController::class, 'updateCategory'])->name('update-category');
    Route::post('/update-sale-type', [\App\Http\Controllers\App\DaySalesTrackerApiController::class, 'updateSaleType'])->name('update-sale-type');
    Route::get('/report', [\App\Http\Controllers\App\DaySalesTrackerApiController::class, 'report'])->name('report');
    Route::get('/trend-analysis', [\App\Http\Controllers\App\DaySalesTrackerApiController::class, 'trendAnalysis'])->name('trend-analysis');
});

/*
|--------------------------------------------------------------------------
| Mobile Accounts Module Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('mobile/accounts')->name('mobile.accounts.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [AccountsApiController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/income-expense-chart', [AccountsApiController::class, 'dashboardIncomeExpenseChart'])->name('dashboard.income-expense-chart');
    Route::get('/dashboard/top-expenses-chart', [AccountsApiController::class, 'dashboardTopExpensesChart'])->name('dashboard.top-expenses-chart');

    // Ad Budget - Clients
    Route::get('/ad-budget/clients', [AccountsApiController::class, 'adBudgetClients'])->name('ad-budget.clients');
    Route::post('/ad-budget/clients/raise', [AccountsApiController::class, 'raiseClientBudget'])->name('ad-budget.clients.raise');
    Route::post('/ad-budget/{adBudgetRequest}/tl-approve', [AccountsApiController::class, 'tlApproveAdBudget'])->name('ad-budget.tl-approve');
    Route::post('/ad-budget/{adBudgetRequest}/accounts-approve', [AccountsApiController::class, 'accountsApproveAdBudget'])->name('ad-budget.accounts-approve');

    // Ad Budget - Partners
    Route::get('/ad-budget/partners', [AccountsApiController::class, 'adBudgetPartners'])->name('ad-budget.partners');
    Route::post('/ad-budget/partners/raise', [AccountsApiController::class, 'raisePartnerBudget'])->name('ad-budget.partners.raise');

    // Ad Budget - Ad Spent
    Route::get('/ad-budget/spend', [AccountsApiController::class, 'adSpends'])->name('ad-budget.spend');
    Route::post('/ad-budget/spend', [AccountsApiController::class, 'storeAdSpend'])->name('ad-budget.spend.store');
    Route::put('/ad-budget/spend/{adSpend}', [AccountsApiController::class, 'updateAdSpend'])->name('ad-budget.spend.update');
    Route::delete('/ad-budget/spend/{adSpend}', [AccountsApiController::class, 'destroyAdSpend'])->name('ad-budget.spend.destroy');

    // Ad Budget - Allocation Vs Spent
    Route::get('/ad-budget/allocation-vs-spent', [AccountsApiController::class, 'allocationVsSpent'])->name('ad-budget.allocation-vs-spent');

    // Ad Budget - Spending Meta & Meta Payments
    Route::get('/ad-budget/spending-meta', [\App\Http\Controllers\App\MetaAdApiController::class, 'spendingMeta'])->name('ad-budget.spending-meta');
    Route::get('/ad-budget/meta-payments', [\App\Http\Controllers\App\MetaAdApiController::class, 'metaPayments'])->name('ad-budget.meta-payments');
    Route::post('/ad-budget/meta-settings', [\App\Http\Controllers\App\MetaAdApiController::class, 'saveSettings'])->name('ad-budget.meta-settings.save');
    Route::delete('/ad-budget/meta-settings/{id}', [\App\Http\Controllers\App\MetaAdApiController::class, 'deleteAccount'])->name('ad-budget.meta-settings.delete');

    // Domains & Hosting
    Route::get('/domains', [AccountsApiController::class, 'domains'])->name('domains.index');
    Route::post('/domains', [AccountsApiController::class, 'storeDomain'])->name('domains.store');
    Route::get('/domains/{domain}', [AccountsApiController::class, 'showDomain'])->name('domains.show');
    Route::put('/domains/{domain}', [AccountsApiController::class, 'updateDomain'])->name('domains.update');
    Route::delete('/domains/{domain}', [AccountsApiController::class, 'destroyDomain'])->name('domains.destroy');
    Route::post('/domains/sync-godaddy', [AccountsApiController::class, 'syncGodaddy'])->name('domains.sync-godaddy');
    Route::post('/domains/{domain}/renewals', [AccountsApiController::class, 'storeDomainRenewal'])->name('domains.renewals.store');
    Route::delete('/domains/{domain}/renewals/{renewal}', [AccountsApiController::class, 'destroyDomainRenewal'])->name('domains.renewals.destroy');
    Route::post('/domains/{domain}/migrate-lead', [AccountsApiController::class, 'migrateDomainLead'])->name('domains.migrate-lead');
    Route::post('/domains/{domain}/unlink-lead', [AccountsApiController::class, 'unlinkDomainLead'])->name('domains.unlink-lead');
    Route::post('/domains/{domain}/map-hosting', [AccountsApiController::class, 'mapDomainHosting'])->name('domains.map-hosting');
    Route::post('/domains/{domain}/unlink-hosting', [AccountsApiController::class, 'unlinkDomainHosting'])->name('domains.unlink-hosting');

    Route::get('/hostings', [AccountsApiController::class, 'hostings'])->name('hostings.index');
    Route::post('/hostings', [AccountsApiController::class, 'storeHosting'])->name('hostings.store');
    Route::get('/hostings/{hosting}', [AccountsApiController::class, 'showHosting'])->name('hostings.show');
    Route::put('/hostings/{hosting}', [AccountsApiController::class, 'updateHosting'])->name('hostings.update');
    Route::delete('/hostings/{hosting}', [AccountsApiController::class, 'destroyHosting'])->name('hostings.destroy');
    Route::post('/hostings/{hosting}/renewals', [AccountsApiController::class, 'storeHostingRenewal'])->name('hostings.renewals.store');
    Route::delete('/hostings/{hosting}/renewals/{renewal}', [AccountsApiController::class, 'destroyHostingRenewal'])->name('hostings.renewals.destroy');
    Route::post('/hostings/{hosting}/migrate-lead', [AccountsApiController::class, 'migrateHostingLead'])->name('hostings.migrate-lead');
    Route::post('/hostings/{hosting}/unlink-lead', [AccountsApiController::class, 'unlinkHostingLead'])->name('hostings.unlink-lead');
    Route::post('/hostings/{hosting}/map-domains', [AccountsApiController::class, 'mapHostingDomains'])->name('hostings.map-domains');
    Route::post('/hostings/{hosting}/unlink-domain/{domain}', [AccountsApiController::class, 'unlinkHostingDomain'])->name('hostings.unlink-domain');
    Route::get('/hostings/{hosting}/available-domains', [AccountsApiController::class, 'availableDomainsForHosting'])->name('hostings.available-domains');

    Route::get('/domains-hosting/leads', [AccountsApiController::class, 'domainsHostingLeads'])->name('domains-hosting.leads');
    Route::get('/domains-hosting/servers', [AccountsApiController::class, 'domainsHostingServers'])->name('domains-hosting.servers');
    Route::get('/domains-hosting/all-hostings', [AccountsApiController::class, 'allHostingsForMapping'])->name('domains-hosting.all-hostings');

    // Ad Accounts Master
    Route::get('/ad-accounts-master', [AccountsApiController::class, 'adAccounts'])->name('ad-accounts-master.index');
    Route::post('/ad-accounts-master', [AccountsApiController::class, 'storeAdAccount'])->name('ad-accounts-master.store');
    Route::put('/ad-accounts-master/{adAccount}', [AccountsApiController::class, 'updateAdAccount'])->name('ad-accounts-master.update');
    Route::patch('/ad-accounts-master/{adAccount}/toggle-status', [AccountsApiController::class, 'toggleAdAccountStatus'])->name('ad-accounts-master.toggle-status');
    Route::delete('/ad-accounts-master/{adAccount}', [AccountsApiController::class, 'destroyAdAccount'])->name('ad-accounts-master.destroy');

    // Accounts Expenses
    Route::get('/expenses', [AccountsApiController::class, 'expenses'])->name('expenses.index');
    Route::get('/expenses/meta', [AccountsApiController::class, 'expenseMeta'])->name('expenses.meta');
    Route::get('/expenses/subcategories/{categoryId}', [AccountsApiController::class, 'expenseSubcategories'])->name('expenses.subcategories');
    Route::post('/expenses', [AccountsApiController::class, 'storeExpense'])->name('expenses.store');
    Route::post('/expenses/sync-recurring', [AccountsApiController::class, 'syncRecurringExpenses'])->name('expenses.sync-recurring');
    Route::get('/expenses/pivot', [AccountsApiController::class, 'expensePivot'])->name('expenses.pivot');
    Route::get('/expenses/{id}', [AccountsApiController::class, 'showExpense'])->name('expenses.show');
    Route::post('/expenses/{id}', [AccountsApiController::class, 'updateExpense'])->name('expenses.update');
    Route::delete('/expenses/{id}', [AccountsApiController::class, 'destroyExpense'])->name('expenses.destroy');
    Route::delete('/expenses/{id}/attachments/{index}', [AccountsApiController::class, 'deleteExpenseAttachment'])->name('expenses.attachments.destroy');

    // Accounts Sales (Invoices & Payments)
    Route::get('/sales/invoices', [AccountsApiController::class, 'salesInvoices'])->name('sales.invoices.index');
    Route::get('/sales/invoices/meta', [AccountsApiController::class, 'salesInvoiceMeta'])->name('sales.invoices.meta');
    Route::post('/sales/invoices', [AccountsApiController::class, 'storeSalesInvoice'])->name('sales.invoices.store');
    Route::get('/sales/invoices/{id}', [AccountsApiController::class, 'showSalesInvoice'])->name('sales.invoices.show');
    Route::get('/sales/invoices/{id}/pdf', [AccountsApiController::class, 'salesInvoicePdf'])->name('sales.invoices.pdf');
    Route::put('/sales/invoices/{id}', [AccountsApiController::class, 'updateSalesInvoice'])->name('sales.invoices.update');
    Route::patch('/sales/invoices/{id}/sales-person', [AccountsApiController::class, 'updateInvoiceSalesPerson'])->name('sales.invoices.sales-person');
    Route::patch('/sales/invoices/{id}/map-lead', [AccountsApiController::class, 'mapSalesInvoiceLead'])->name('sales.invoices.map-lead');
    Route::delete('/sales/invoices/{id}', [AccountsApiController::class, 'destroySalesInvoice'])->name('sales.invoices.destroy');

    // Accounts Sales Customers (Creation & Converted Leads)
    Route::post('/sales/customers', [AccountsApiController::class, 'storeSalesCustomer'])->name('sales.customers.store');
    Route::get('/sales/customers/converted-leads', [AccountsApiController::class, 'searchSalesConvertedLeads'])->name('sales.customers.converted-leads');
    Route::get('/sales/customers/converted-leads/{lead}', [AccountsApiController::class, 'getSalesConvertedLeadDetails'])->name('sales.customers.converted-lead-details');

    Route::post('/sales/invoices/{id}/payments', [AccountsApiController::class, 'storeInvoicePayment'])->name('sales.invoices.payments.store');
    Route::delete('/sales/invoices/{id}/payments/{paymentId}', [AccountsApiController::class, 'destroyInvoicePayment'])->name('sales.invoices.payments.destroy');

    Route::get('/sales/payments', [AccountsApiController::class, 'salesPayments'])->name('sales.payments.index');
    Route::delete('/sales/payments/{paymentId}', [AccountsApiController::class, 'destroySalesPaymentStandalone'])->name('sales.payments.destroy');

    // Accounts Sales (Credit Notes)
    Route::get('/sales/credit-notes', [AccountsApiController::class, 'salesCreditNotes'])->name('sales.credit-notes.index');
    Route::get('/sales/credit-notes/meta', [AccountsApiController::class, 'salesCreditNoteMeta'])->name('sales.credit-notes.meta');
    Route::post('/sales/credit-notes', [AccountsApiController::class, 'storeSalesCreditNote'])->name('sales.credit-notes.store');
    Route::get('/sales/credit-notes/{id}', [AccountsApiController::class, 'showSalesCreditNote'])->name('sales.credit-notes.show');
    Route::get('/sales/credit-notes/{id}/pdf', [AccountsApiController::class, 'salesCreditNotePdf'])->name('sales.credit-notes.pdf');
    Route::post('/sales/credit-notes/{id}/void', [AccountsApiController::class, 'toggleVoidSalesCreditNote'])->name('sales.credit-notes.void');
    Route::delete('/sales/credit-notes/{id}', [AccountsApiController::class, 'destroySalesCreditNote'])->name('sales.credit-notes.destroy');

    // Accounts Reports Group
    Route::get('/reports/hub', [AccountsApiController::class, 'reportsHub'])->name('reports.hub');
    Route::get('/reports/expense-category-wise', [AccountsApiController::class, 'reportExpenseCategoryWise'])->name('reports.expense-category-wise');
    Route::get('/reports/expense-subcategory-wise', [AccountsApiController::class, 'reportExpenseSubcategoryWise'])->name('reports.expense-subcategory-wise');
    Route::get('/reports/customer-balance-sheet', [AccountsApiController::class, 'reportCustomerBalanceSheet'])->name('reports.customer-balance-sheet');
    Route::get('/reports/customer-balance-sheet/pdf', [AccountsApiController::class, 'reportCustomerBalanceSheetPdf'])->name('reports.customer-balance-sheet.pdf');
    Route::get('/reports/profit-and-loss', [AccountsApiController::class, 'reportProfitAndLoss'])->name('reports.profit-and-loss');
    Route::get('/reports/profit-and-loss/pdf', [AccountsApiController::class, 'reportProfitAndLossPdf'])->name('reports.profit-and-loss.pdf');

    // Accounts Purchase Orders (PO Orders)
    Route::get('/purchase-orders', [AccountsApiController::class, 'purchaseOrders'])->name('purchase-orders.index');
    Route::get('/purchase-orders/meta', [AccountsApiController::class, 'purchaseOrderMeta'])->name('purchase-orders.meta');
    Route::post('/purchase-orders', [AccountsApiController::class, 'storePurchaseOrder'])->name('purchase-orders.store');
    Route::get('/purchase-orders/{id}', [AccountsApiController::class, 'showPurchaseOrder'])->name('purchase-orders.show');
    Route::put('/purchase-orders/{id}', [AccountsApiController::class, 'updatePurchaseOrder'])->name('purchase-orders.update');
    Route::patch('/purchase-orders/{id}/status', [AccountsApiController::class, 'updatePurchaseOrderStatus'])->name('purchase-orders.update-status');
    Route::delete('/purchase-orders/{id}', [AccountsApiController::class, 'destroyPurchaseOrder'])->name('purchase-orders.destroy');
    Route::get('/purchase-orders/{id}/pdf', [AccountsApiController::class, 'purchaseOrderPdf'])->name('purchase-orders.pdf');

    // Accounts Quotations
    Route::get('/quotations', [AccountsApiController::class, 'quotations'])->name('quotations.index');
    Route::get('/quotations/meta', [AccountsApiController::class, 'quotationMeta'])->name('quotations.meta');
    Route::post('/quotations', [AccountsApiController::class, 'storeQuotation'])->name('quotations.store');
    Route::get('/quotations/{id}', [AccountsApiController::class, 'showQuotation'])->name('quotations.show');
    Route::put('/quotations/{id}', [AccountsApiController::class, 'updateQuotation'])->name('quotations.update');
    Route::delete('/quotations/{id}', [AccountsApiController::class, 'destroyQuotation'])->name('quotations.destroy');
    Route::post('/quotations/{id}/approve', [AccountsApiController::class, 'approveQuotation'])->name('quotations.approve');
    Route::post('/quotations/{id}/send-email', [AccountsApiController::class, 'sendQuotationEmail'])->name('quotations.send-email');
    Route::patch('/quotations/{id}/map-lead', [AccountsApiController::class, 'mapQuotationLead'])->name('quotations.map-lead');
    Route::post('/quotations/{id}/convert-to-invoice', [AccountsApiController::class, 'convertQuotationToInvoice'])->name('quotations.convert-to-invoice');
    Route::get('/quotations/{id}/pdf', [AccountsApiController::class, 'quotationPdf'])->name('quotations.pdf');
});

/*
|--------------------------------------------------------------------------
| Mobile Support Ticket Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('mobile/support-tickets')->name('mobile.support-tickets.')->group(function () {
    Route::get('/', [\App\Http\Controllers\App\SupportTicketApiController::class, 'index'])->name('index');
    Route::get('/meta', [\App\Http\Controllers\App\SupportTicketApiController::class, 'meta'])->name('meta');
    Route::get('/{id}', [\App\Http\Controllers\App\SupportTicketApiController::class, 'show'])->name('show');
    Route::post('/', [\App\Http\Controllers\App\SupportTicketApiController::class, 'store'])->name('store');
    Route::post('/{id}/status', [\App\Http\Controllers\App\SupportTicketApiController::class, 'updateStatus'])->name('update-status');
});

// Alias for /mobile/support to ensure backwards compatibility with both endpoint conventions
Route::middleware('auth:sanctum')->prefix('mobile/support')->name('mobile.support.')->group(function () {
    Route::get('/', [\App\Http\Controllers\App\SupportTicketApiController::class, 'index']);
    Route::get('/meta', [\App\Http\Controllers\App\SupportTicketApiController::class, 'meta']);
    Route::get('/{id}', [\App\Http\Controllers\App\SupportTicketApiController::class, 'show']);
    Route::post('/', [\App\Http\Controllers\App\SupportTicketApiController::class, 'store']);
    Route::post('/{id}/status', [\App\Http\Controllers\App\SupportTicketApiController::class, 'updateStatus']);
});

