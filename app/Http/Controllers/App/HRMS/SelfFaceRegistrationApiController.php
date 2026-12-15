<?php

namespace App\Http\Controllers\App\HRMS;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\EmployeeFaceProfile;
use App\Models\EmployeeOnboarding;
use App\Models\FaceUpdateRequest;
use App\Models\User;
use App\Services\FaceRecognitionService;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SelfFaceRegistrationApiController extends Controller
{
    public function __construct(
        private readonly FaceRecognitionService $faceService,
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * GET /api/mobile/hrms/face-registration/self/status
     */
    public function selfStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $this->resolveOwnEmployee($user);

        if (! $employee) {
            return response()->json([
                'status'  => true,
                'message' => 'No employee profile linked to this account.',
                'data'    => [
                    'has_employee_profile' => false,
                    'employee_id'          => null,
                    'employee_name'        => $user?->name,
                    'face_registered'      => false,
                    'registered_at'        => null,
                    'latest_request'       => null,
                    'can_self_register'    => false,
                    'can_request_update'   => false,
                    'can_self_update'      => false,
                ],
            ]);
        }

        $profile = EmployeeFaceProfile::query()
            ->where('employee_id', $employee->id)
            ->first();

        $latestRequest = FaceUpdateRequest::query()
            ->with('reviewer:id,name')
            ->where('employee_id', $employee->id)
            ->latest('id')
            ->first();

        $faceRegistered = $profile !== null;
        $hasPending = $latestRequest && $latestRequest->isPending();
        $hasUnconsumedApproval = $latestRequest && $latestRequest->isApproved() && ! $latestRequest->isConsumed();

        return response()->json([
            'status'  => true,
            'message' => 'Face registration status fetched.',
            'data'    => [
                'has_employee_profile' => true,
                'employee_id'          => $employee->id,
                'employee_name'        => $employee->name,
                'face_registered'      => $faceRegistered,
                'registered_at'        => $profile?->registered_at?->toIso8601String(),
                'latest_request'       => $latestRequest ? $this->formatUpdateRequest($latestRequest) : null,
                'can_self_register'    => ! $faceRegistered,
                'can_request_update'   => $faceRegistered && ! $hasPending && ! $hasUnconsumedApproval,
                'can_self_update'      => $faceRegistered && $hasUnconsumedApproval,
            ],
        ]);
    }

    /**
     * POST /api/mobile/hrms/face-registration/self/register
     *
     * Registers the logged-in employee's own face if not yet registered,
     * OR updates it if and only if an unconsumed HR-approved FaceUpdateRequest exists.
     */
    public function selfRegister(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $this->resolveOwnEmployee($user);

        if (! $employee) {
            return response()->json([
                'status'  => false,
                'message' => 'No active employee profile found for your account.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $alreadyRegistered = EmployeeFaceProfile::query()
            ->where('employee_id', $employee->id)
            ->exists();

        $approvedRequest = null;
        $force = false;

        if ($alreadyRegistered) {
            $approvedRequest = FaceUpdateRequest::query()
                ->where('employee_id', $employee->id)
                ->where('status', FaceUpdateRequest::STATUS_APPROVED)
                ->whereNull('consumed_at')
                ->latest('id')
                ->first();

            if (! $approvedRequest) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Face update requires an approved request from HR.',
                ], 403);
            }

            $force = true;
        }

        $result = $this->faceService->register(
            $request->file('photo'),
            (string) $employee->id,
            (string) $employee->name,
            $force,
        );

        if (! ($result['ok'] ?? false)) {
            return response()->json([
                'status'  => false,
                'message' => $result['message'] ?? 'Face registration failed. Please try again.',
            ], 422);
        }

        if (($result['status'] ?? null) === 'pending') {
            return response()->json([
                'status'  => true,
                'pending' => true,
                'message' => $result['message'] ?? 'Sample collected.',
                'data'    => [
                    'captured_count' => $result['capturedCount'] ?? null,
                    'required_count' => $result['requiredCount'] ?? null,
                ],
            ], 202);
        }

        $now = now();
        EmployeeFaceProfile::updateOrCreate(
            ['employee_id' => $employee->id],
            ['registered_by' => $user->id, 'registered_at' => $now],
        );

        if ($approvedRequest) {
            $approvedRequest->update(['consumed_at' => $now]);
        }

        return response()->json([
            'status'  => true,
            'pending' => false,
            'message' => $force ? 'Face updated successfully.' : 'Face registered successfully.',
            'data'    => [
                'employee_id'   => $employee->id,
                'registered_at' => $now->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * POST /api/mobile/hrms/face-registration/self/verify
     *
     * 1:1 face verification for attendance marking when the employee has a registered face.
     */
    public function selfVerify(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $this->resolveOwnEmployee($user);

        if (! $employee) {
            return response()->json([
                'status'  => false,
                'message' => 'No active employee profile found for your account.',
            ], 404);
        }

        $hasFace = EmployeeFaceProfile::query()
            ->where('employee_id', $employee->id)
            ->exists();

        if (! $hasFace) {
            return response()->json([
                'status'  => false,
                'message' => 'Your face is not registered yet.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $photo = $request->file('photo');
        $result = $this->faceService->verify($photo, (string) $employee->id);

        if (! ($result['matched'] ?? false) && ! empty($employee->employee_id) && (string) $employee->employee_id !== (string) $employee->id) {
            $fallback = $this->faceService->verify($photo, (string) $employee->employee_id);
            if ($fallback['ok'] ?? false) {
                $result = $fallback;
            }
        }

        if (! ($result['ok'] ?? false)) {
            return response()->json([
                'status'  => false,
                'message' => $result['message'] ?? 'Face verification failed. Please try again.',
            ], 422);
        }

        if (! ($result['matched'] ?? false)) {
            return response()->json([
                'status'  => false,
                'message' => 'Face did not match your registered profile. Please try again.',
            ], 422);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Face verified successfully.',
            'data'    => [
                'matched'  => true,
                'distance' => $result['distance'] ?? null,
            ],
        ]);
    }

    /**
     * GET /api/mobile/hrms/face-update-requests/mine
     */
    public function myRequests(Request $request): JsonResponse
    {
        $employee = $this->resolveOwnEmployee($request->user());
        if (! $employee) {
            return response()->json([
                'status'  => true,
                'message' => 'No employee profile found.',
                'data'    => [],
            ]);
        }

        $items = FaceUpdateRequest::query()
            ->with(['employee:id,name,employee_id', 'reviewer:id,name'])
            ->where('employee_id', $employee->id)
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (FaceUpdateRequest $r) => $this->formatUpdateRequest($r));

        return response()->json([
            'status'  => true,
            'message' => 'Face update requests fetched.',
            'data'    => $items->values(),
        ]);
    }

    /**
     * POST /api/mobile/hrms/face-update-requests
     */
    public function storeRequest(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $this->resolveOwnEmployee($user);

        if (! $employee) {
            return response()->json([
                'status'  => false,
                'message' => 'No active employee profile found for your account.',
            ], 404);
        }

        $hasFace = EmployeeFaceProfile::query()
            ->where('employee_id', $employee->id)
            ->exists();

        if (! $hasFace) {
            return response()->json([
                'status'  => false,
                'message' => 'Please register your face before requesting an update.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $existingPending = FaceUpdateRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', FaceUpdateRequest::STATUS_PENDING)
            ->exists();

        if ($existingPending) {
            return response()->json([
                'status'  => false,
                'message' => 'You already have a pending face update request.',
            ], 422);
        }

        $existingApproved = FaceUpdateRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', FaceUpdateRequest::STATUS_APPROVED)
            ->whereNull('consumed_at')
            ->exists();

        if ($existingApproved) {
            return response()->json([
                'status'  => false,
                'message' => 'Your previous face update request is already approved. Please update your face from your Profile.',
            ], 422);
        }

        $faceReq = FaceUpdateRequest::create([
            'employee_id'  => $employee->id,
            'user_id'      => $user->id,
            'company_id'   => $user->company_id,
            'reason'       => trim((string) $request->input('reason', '')) ?: null,
            'status'       => FaceUpdateRequest::STATUS_PENDING,
            'requested_at' => now(),
        ]);

        $faceReq->load(['employee:id,name,employee_id,portal_user_id', 'reviewer:id,name']);
        $this->notifyHrOfRequest($faceReq);

        return response()->json([
            'status'  => true,
            'message' => 'Face update request submitted for HR approval.',
            'data'    => $this->formatUpdateRequest($faceReq),
        ], 201);
    }

    /**
     * GET /api/mobile/hrms/face-update-requests (HR/Admin)
     */
    public function hrIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->isHrOrAdmin($user)) {
            return $this->forbidden();
        }

        $statusFilter = trim((string) $request->query('status', 'pending'));
        $baseQuery = FaceUpdateRequest::query()
            ->with(['employee:id,name,employee_id,portal_user_id', 'reviewer:id,name']);

        $this->applyHrVisibility($baseQuery, $user);

        $pendingCount = (clone $baseQuery)
            ->where('status', FaceUpdateRequest::STATUS_PENDING)
            ->count();

        if (in_array($statusFilter, [FaceUpdateRequest::STATUS_PENDING, FaceUpdateRequest::STATUS_APPROVED, FaceUpdateRequest::STATUS_REJECTED], true)) {
            $baseQuery->where('status', $statusFilter);
        }

        $items = $baseQuery->latest('id')->limit(100)->get()
            ->map(fn (FaceUpdateRequest $r) => $this->formatUpdateRequest($r));

        return response()->json([
            'status'  => true,
            'message' => 'Face update requests fetched.',
            'data'    => [
                'pending_count' => $pendingCount,
                'items'         => $items->values(),
            ],
        ]);
    }

    /**
     * POST /api/mobile/hrms/face-update-requests/{faceUpdateRequest}/approve
     */
    public function approve(Request $request, FaceUpdateRequest $faceUpdateRequest): JsonResponse
    {
        $user = $request->user();
        if (! $this->isHrOrAdmin($user) || ! $this->canAccessRequest($user, $faceUpdateRequest)) {
            return $this->forbidden();
        }

        if (! $faceUpdateRequest->isPending()) {
            return response()->json([
                'status'  => false,
                'message' => 'Only pending requests can be approved.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $faceUpdateRequest->update([
            'status'      => FaceUpdateRequest::STATUS_APPROVED,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'remarks'     => trim((string) $request->input('remarks', '')) ?: null,
        ]);

        $faceUpdateRequest->load(['employee:id,name,employee_id,portal_user_id', 'employee.portalUser:id,name', 'reviewer:id,name']);
        $this->notifyEmployeeOfDecision($faceUpdateRequest);

        return response()->json([
            'status'  => true,
            'message' => 'Face update request approved.',
            'data'    => $this->formatUpdateRequest($faceUpdateRequest),
        ]);
    }

    /**
     * POST /api/mobile/hrms/face-update-requests/{faceUpdateRequest}/reject
     */
    public function reject(Request $request, FaceUpdateRequest $faceUpdateRequest): JsonResponse
    {
        $user = $request->user();
        if (! $this->isHrOrAdmin($user) || ! $this->canAccessRequest($user, $faceUpdateRequest)) {
            return $this->forbidden();
        }

        if (! $faceUpdateRequest->isPending()) {
            return response()->json([
                'status'  => false,
                'message' => 'Only pending requests can be rejected.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $faceUpdateRequest->update([
            'status'      => FaceUpdateRequest::STATUS_REJECTED,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'remarks'     => trim((string) $request->input('remarks', '')) ?: null,
        ]);

        $faceUpdateRequest->load(['employee:id,name,employee_id,portal_user_id', 'employee.portalUser:id,name', 'reviewer:id,name']);
        $this->notifyEmployeeOfDecision($faceUpdateRequest);

        return response()->json([
            'status'  => true,
            'message' => 'Face update request rejected.',
            'data'    => $this->formatUpdateRequest($faceUpdateRequest),
        ]);
    }

    private function resolveOwnEmployee(?User $user): ?EmployeeOnboarding
    {
        if (! $user || $this->isAdminRole($user)) {
            return null;
        }

        return EmployeeOnboarding::query()
            ->where('portal_user_id', $user->id)
            ->active()
            ->first();
    }

    private function isAdminRole(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->isSystemAdmin()
            || $user->isCompanyAdmin()
            || $user->isBranchAdmin()
            || $user->hasAdminLikeRole();
    }

    private function isCompanyAdmin(?User $user): bool
    {
        return (bool) ($user && (
            $user->isSuperAdmin()
            || $user->isSystemAdmin()
            || $user->isCompanyAdmin()
            || $user->isCbo()
            || $user->belongsToHrDepartment()
            || $user->hasHrLikeRole()
            || $user->isHrOrAdmin()
        ));
    }

    private function isHrOrAdmin(?User $user): bool
    {
        return (bool) ($user && (
            $user->isSuperAdmin()
            || $user->isSystemAdmin()
            || $user->belongsToHrDepartment()
            || $user->hasHrLikeRole()
            || $user->isCompanyAdmin()
            || $user->isBranchAdmin()
            || $user->isHrOrAdmin()
        ));
    }

    private function applyHrVisibility(Builder $query, User $user): void
    {
        if ($user->company_id) {
            $query->where(function ($q) use ($user) {
                $q->where('company_id', $user->company_id)
                    ->orWhereNull('company_id');
            });
        }

        if (! $this->isCompanyAdmin($user) && $user->branch_id) {
            $branchId = (int) $user->branch_id;
            $query->whereHas('employee.portalUser', fn (Builder $pu) => $pu->where('branch_id', $branchId));
        }
    }

    private function canAccessRequest(User $user, FaceUpdateRequest $req): bool
    {
        if ($user->company_id && $req->company_id && (int) $req->company_id !== (int) $user->company_id) {
            return false;
        }
        if ($this->isCompanyAdmin($user)) {
            return true;
        }
        $empBranchId = $req->employee?->portalUser?->branch_id;

        return $user->branch_id && $empBranchId && (int) $empBranchId === (int) $user->branch_id;
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'status'  => false,
            'message' => 'You do not have permission to perform this action.',
        ], 403);
    }

    private function formatUpdateRequest(FaceUpdateRequest $r): array
    {
        return [
            'id'            => $r->id,
            'employee_id'   => $r->employee_id,
            'employee_name' => $r->employee?->name ?? 'Employee',
            'employee_code' => $r->employee?->employee_id,
            'reason'        => $r->reason,
            'status'        => $r->status,
            'requested_at'  => $r->requested_at?->toIso8601String(),
            'reviewed_by'   => $r->reviewed_by,
            'reviewer_name' => $r->reviewer?->name,
            'reviewed_at'   => $r->reviewed_at?->toIso8601String(),
            'remarks'       => $r->remarks,
            'is_consumed'   => $r->isConsumed(),
            'consumed_at'   => $r->consumed_at?->toIso8601String(),
        ];
    }

    private function notifyHrOfRequest(FaceUpdateRequest $req): void
    {
        $companyId = $req->company_id;
        $empName = $req->employee?->name ?? 'An employee';
        $empBranchId = $req->employee?->portalUser?->branch_id;

        $recipients = User::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->get()
            ->filter(fn (User $u) => $this->isHrOrAdmin($u) && (int) $u->id !== (int) $req->user_id);

        if ($empBranchId) {
            $recipients = $this->notifications->filterByBranchVisibility($recipients, (int) $empBranchId);
        }

        if (empty($recipients)) {
            return;
        }

        $this->notifications->notifyMany($recipients, 'hrms', 'face_update_requested', [
            'title'          => 'Face Update Request',
            'message'        => "{$empName} requested to update their registered face.",
            'detail'         => $req->reason,
            'priority'       => 'medium',
            'request_type'   => 'face_update',
            'request_id'     => $req->id,
            'actor_name'     => $empName,
            'requester_name' => $empName,
            'status'         => 'pending',
            'branch_id'      => $empBranchId ? (int) $empBranchId : null,
        ]);
    }

    private function notifyEmployeeOfDecision(FaceUpdateRequest $req): void
    {
        $targetUser = $req->employee?->portalUser ?? ($req->user_id ? User::find($req->user_id) : null);
        if (! $targetUser) {
            return;
        }

        $approved = $req->isApproved();
        $reviewerName = $req->reviewer?->name ?? 'HR';

        $this->notifications->notify($targetUser, 'hrms', $approved ? 'face_update_approved' : 'face_update_rejected', [
            'title'        => $approved ? 'Face Update Approved' : 'Face Update Rejected',
            'message'      => $approved
                ? "Your face update request was approved by {$reviewerName}. You can now update your face from your Profile."
                : "Your face update request was rejected by {$reviewerName}.",
            'detail'       => $req->remarks,
            'priority'     => 'medium',
            'request_type' => 'face_update',
            'request_id'   => $req->id,
            'actor_name'   => $reviewerName,
            'status'       => $req->status,
        ]);
    }
}
