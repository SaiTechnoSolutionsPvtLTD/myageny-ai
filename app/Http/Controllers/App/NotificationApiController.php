<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));

        $targetBranchId = $this->resolveTargetBranchId($request, $user);

        $query = $user->notifications();
        $this->applyBranchFilter($query, $user, $targetBranchId);
        $this->applyRoleModuleFilter($query, $user);

        $module = trim((string) $request->query('module', ''));
        if ($module !== '') {
            $query->where('data->module', $module);
        }

        $readFilter = trim((string) $request->query('status', '')); // unread|read
        if ($readFilter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($readFilter === 'read') {
            $query->whereNotNull('read_at');
        }

        $notifications = $query->latest()->paginate($perPage);

        // Branch-filtered and role-filtered unread count
        $unreadQuery = $user->unreadNotifications();
        $this->applyBranchFilter($unreadQuery, $user, $targetBranchId);
        $this->applyRoleModuleFilter($unreadQuery, $user);

        return response()->json([
            'success' => true,
            'data' => [
                'notifications' => collect($notifications->items())->map(fn ($n) => $this->format($n))->values(),
                'pagination' => [
                    'current_page' => $notifications->currentPage(),
                    'last_page' => $notifications->lastPage(),
                    'total' => $notifications->total(),
                ],
                'unread_count' => $unreadQuery->count(),
                'branch_id' => $targetBranchId,
            ],
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();
        $targetBranchId = $this->resolveTargetBranchId($request, $user);

        $unreadQuery = $user->unreadNotifications();
        $this->applyBranchFilter($unreadQuery, $user, $targetBranchId);
        $this->applyRoleModuleFilter($unreadQuery, $user);

        return response()->json([
            'success' => true,
            'data' => [
                'unread_count' => $unreadQuery->count(),
                'branch_id' => $targetBranchId,
            ],
        ]);
    }

    public function markAsRead(Request $request, string $notificationId): JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $notificationId)->first();

        if (! $notification) {
            return response()->json(['success' => false, 'message' => 'Notification not found.'], 404);
        }

        if (! $notification->read_at) {
            $notification->markAsRead();
        }

        return response()->json(['success' => true, 'message' => 'Notification marked as read.']);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $targetBranchId = $this->resolveTargetBranchId($request, $user);

        $unreadQuery = $user->unreadNotifications();
        $this->applyBranchFilter($unreadQuery, $user, $targetBranchId);
        $this->applyRoleModuleFilter($unreadQuery, $user);

        $unreadQuery->update(['read_at' => now()]);

        return response()->json(['success' => true, 'message' => 'All notifications marked as read.']);
    }

    public function registerDeviceToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:4096'],
            'platform' => ['nullable', 'string', 'in:android,ios,web'],
            'device_id' => ['nullable', 'string', 'max:191'],
            'device_name' => ['nullable', 'string', 'max:191'],
        ]);

        $user = $request->user();
        $token = trim($validated['token']);
        $tokenHash = hash('sha256', $token);

        if (! empty($validated['device_id'])) {
            DeviceToken::where('user_id', $user->id)
                ->where('device_id', $validated['device_id'])
                ->where('token_hash', '!=', $tokenHash)
                ->update(['is_active' => false]);
        }

        $deviceToken = DeviceToken::updateOrCreate(
            ['token_hash' => $tokenHash],
            [
                'user_id' => $user->id,
                'token' => $token,
                'platform' => $validated['platform'] ?? 'android',
                'device_id' => $validated['device_id'] ?? null,
                'device_name' => $validated['device_name'] ?? null,
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Device token registered.',
            'data' => [
                'id' => $deviceToken->id,
                'platform' => $deviceToken->platform,
                'device_id' => $deviceToken->device_id,
                'is_active' => $deviceToken->is_active,
            ],
        ]);
    }

    public function removeDeviceToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['nullable', 'string', 'max:4096', 'required_without:device_id'],
            'device_id' => ['nullable', 'string', 'max:191', 'required_without:token'],
        ]);

        $query = DeviceToken::where('user_id', $request->user()->id);

        if (! empty($validated['token'])) {
            $query->where('token_hash', hash('sha256', trim($validated['token'])));
        } else {
            $query->where('device_id', $validated['device_id']);
        }

        $deleted = $query->delete();

        return response()->json([
            'success' => true,
            'message' => 'Device token removed.',
            'data' => ['removed_count' => $deleted],
        ]);
    }

    private function applyRoleModuleFilter($query, $user): void
    {
        if ($user->isCompanyAdmin() || $user->isCompanyAdminRole() || $user->isSuperAdmin() || $user->isSystemAdmin() || $user->isCbo() || $user->hasAdminLikeRole()) {
            return;
        }

        $unauthorizedModules = [];

        // Check projects / production module access
        $hasProjectsAccess = $user->canAccessMobileProjectsModule()
            || $user->belongsToDevelopmentDepartment()
            || $user->hasDevelopmentLikeRole()
            || $user->belongsToDesigningDepartment()
            || $user->belongsToDigitalMarketingDepartment();
        if (! $hasProjectsAccess) {
            $unauthorizedModules[] = 'projects';
            $unauthorizedModules[] = 'production';
        }

        // Check CRM / leads module access
        $hasCrmAccess = $user->canAccessMobileCrmModule()
            || $user->belongsToSalesDepartment()
            || $user->hasSalesLikeRole()
            || $user->hasExecutiveLikeRole()
            || $user->can('modules_menu.crm')
            || $user->can('leads.view')
            || $user->can('leads.menuview');
        if (! $hasCrmAccess) {
            $unauthorizedModules[] = 'crm';
            $unauthorizedModules[] = 'leads';
        }

        // Check CST module access
        $hasCstAccess = $user->canAccessMobileCstModule()
            || $user->belongsToCustomerSupportDepartment()
            || $user->hasCustomerSupportLikeRole();
        if (! $hasCstAccess) {
            $unauthorizedModules[] = 'cst';
        }

        // Check Accounts module access
        $hasAccountsAccess = $user->canAccessMobileAccountsModule()
            || $user->canAccessAccountsModule();
        if (! $hasAccountsAccess) {
            $unauthorizedModules[] = 'accounts';
        }

        if (! empty($unauthorizedModules)) {
            $query->where(function ($q) use ($unauthorizedModules) {
                $q->whereNotIn('data->module', $unauthorizedModules)
                  ->orWhereNull('data->module');
            });
        }
    }

    private function resolveTargetBranchId(Request $request, $user): ?int
    {
        if ($request->filled('branch_id')) {
            return (int) $request->query('branch_id');
        }

        if ($request->header('X-Branch-Id')) {
            return (int) $request->header('X-Branch-Id');
        }

        if ($user->branch_id) {
            return (int) $user->branch_id;
        }

        return null;
    }

    private function applyBranchFilter($query, $user, ?int $targetBranchId): void
    {
        if ($targetBranchId !== null) {
            $query->where(function ($q) use ($targetBranchId) {
                $q->where('data->branch_id', $targetBranchId)
                  ->orWhere('data->branch_id', (string) $targetBranchId);
            });
        } elseif (! $user->isSystemAdmin()) {
            $allowedBranchIds = array_filter($user->getMyBranchIds());
            if (!empty($allowedBranchIds)) {
                $query->where(function ($q) use ($allowedBranchIds) {
                    foreach ($allowedBranchIds as $bId) {
                        $q->orWhere('data->branch_id', $bId)
                          ->orWhere('data->branch_id', (string) $bId);
                    }
                });
            }
        }
    }

    private function format($notification): array
    {
        $data = is_array($notification->data) ? $notification->data : (json_decode($notification->data, true) ?: []);

        return [
            'id' => $notification->id,
            'module' => $data['module'] ?? $this->legacyModuleFallback($data),
            'notification_type' => $data['notification_type'] ?? ($data['event_type'] ?? null),
            'priority' => $data['priority'] ?? 'medium',
            'title' => $data['title'] ?? 'Notification',
            'message' => $data['message'] ?? '',
            'detail' => $data['detail'] ?? null,
            'action_url' => $data['action_url'] ?? null,
            'action_label' => $data['action_label'] ?? 'View Details',
            'request_type' => $data['request_type'] ?? null,
            'request_id' => $data['request_id'] ?? null,
            'actor_name' => $data['actor_name'] ?? null,
            'requester_name' => $data['requester_name'] ?? null,
            'status' => $data['status'] ?? null,
            'branch_id' => isset($data['branch_id']) ? (int) $data['branch_id'] : NotificationService::resolveNotificationBranchId($notification),
            'is_read' => (bool) $notification->read_at,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }

    /**
     * Rows created by the pre-existing HrmsApprovalFlowNotification never set
     * 'module' (it predates this feature). Infer it from request_type so old
     * and new rows render consistently in the unified Flutter feed.
     */
    private function legacyModuleFallback(array $data): ?string
    {
        return match ($data['request_type'] ?? null) {
            'leave', 'permission', 'od', 'outside_office' => 'hrms',
            default => null,
        };
    }
}
