<?php

namespace App\Services;

use App\Mail\LeaveRequestSubmittedHrMail;
use App\Models\LeaveApproval;
use App\Models\LeaveRequest;
use App\Models\OdApproval;
use App\Models\OdRequest;
use App\Models\PermissionApproval;
use App\Models\PermissionRequest;
use App\Models\User;
use App\Notifications\HrmsApprovalFlowNotification;
use Illuminate\Support\Facades\Mail;

class HrmsApprovalNotificationService
{
    public function sendLeaveSubmitted(LeaveRequest $leaveRequest): void
    {
        $leaveRequest->loadMissing(['user', 'leaveType', 'approvals.approver', 'approvals.actionedBy']);
        $branchId = $leaveRequest->user?->branch_id;

        $currentApproval = $this->currentLeaveApproval($leaveRequest);

        if ($currentApproval?->approver) {
            $this->notifyUser($currentApproval->approver, [
                'title' => 'New Leave Request Awaiting Approval',
                'message' => "{$leaveRequest->user?->name} submitted a leave request that needs your approval.",
                'detail' => $this->leaveDetail($leaveRequest),
                'action_url' => route('leave-requests.show', $leaveRequest),
                'approve_url' => route('leave-requests.email-approve', [$leaveRequest, $currentApproval]),
                'reject_url' => route('leave-requests.email-reject', [$leaveRequest, $currentApproval]),
                'request_type' => 'leave',
                'branch_id' => $branchId,
                'event_type' => 'submitted',
                'request_id' => $leaveRequest->id,
                'actor_name' => $leaveRequest->user?->name,
                'requester_name' => $leaveRequest->user?->name,
                'status' => LeaveRequest::STATUS_PENDING,
            ]);
        }

        if ($leaveRequest->user) {
            $this->notifyUser($leaveRequest->user, [
                'title' => 'Leave Request Submitted',
                'message' => 'Your leave request was submitted successfully and moved into the approval flow.',
                'detail' => $this->leaveDetail($leaveRequest),
                'action_url' => route('leave-requests.show', $leaveRequest),
                'request_type' => 'leave',
                'branch_id' => $branchId,
                'event_type' => 'submitted_confirmation',
                'request_id' => $leaveRequest->id,
                'requester_name' => $leaveRequest->user?->name,
                'status' => LeaveRequest::STATUS_PENDING,
            ]);
        }

        $this->sendLeaveSubmittedToHr($leaveRequest);
    }

    public function sendLeaveApproved(LeaveRequest $leaveRequest, LeaveApproval $actedApproval, ?LeaveApproval $nextApproval): void
    {
        $branchId = $leaveRequest->user?->branch_id;
        $leaveRequest->loadMissing(['user', 'leaveType', 'approvals.approver', 'approvals.actionedBy']);
        $branchId = $leaveRequest->user?->branch_id;
        $actedApproval->loadMissing(['approver', 'actionedBy']);
        $previousApprovals = $this->leaveApprovalHistoryText($leaveRequest);

        if ($nextApproval?->approver) {
            $nextApproval->loadMissing('approver');

            $this->notifyUser($nextApproval->approver, [
                'title' => 'Leave Request Moved To Your Approval',
                'message' => "{$leaveRequest->user?->name}'s leave request is now waiting for your approval.",
                'detail' => $this->leaveDetail($leaveRequest),
                'action_url' => route('leave-requests.show', $leaveRequest),
                'approve_url' => route('leave-requests.email-approve', [$leaveRequest, $nextApproval]),
                'reject_url' => route('leave-requests.email-reject', [$leaveRequest, $nextApproval]),
                'request_type' => 'leave',
                'branch_id' => $branchId,
                'event_type' => 'next_approval',
                'request_id' => $leaveRequest->id,
                'actor_name' => $actedApproval->actionedBy?->name ?? $actedApproval->approver?->name,
                'requester_name' => $leaveRequest->user?->name,
                'status' => LeaveRequest::STATUS_PENDING,
                'previous_approvals' => $previousApprovals,
            ]);
        }

        if ($leaveRequest->user) {
            $isFinalApproval = $nextApproval === null;

            $this->notifyUser($leaveRequest->user, [
                'title' => $isFinalApproval ? 'Leave Request Approved' : 'Leave Request Partially Approved',
                'message' => $isFinalApproval
                    ? 'Your leave request has been fully approved.'
                    : (($actedApproval->actionedBy?->name ?? $actedApproval->approver?->name ?? 'An approver') . ' approved your leave request.'),
                'detail' => $this->leaveDetail($leaveRequest),
                'action_url' => route('leave-requests.show', $leaveRequest),
                'request_type' => 'leave',
                'branch_id' => $branchId,
                'event_type' => $isFinalApproval ? 'approved' : 'approval_progress',
                'request_id' => $leaveRequest->id,
                'actor_name' => $actedApproval->actionedBy?->name ?? $actedApproval->approver?->name,
                'requester_name' => $leaveRequest->user?->name,
                'status' => $isFinalApproval ? LeaveRequest::STATUS_APPROVED : LeaveRequest::STATUS_PENDING,
                'previous_approvals' => $previousApprovals,
            ]);
        }
    }

    public function sendLeaveRejected(LeaveRequest $leaveRequest, LeaveApproval $actedApproval): void
    {
        $branchId = $leaveRequest->user?->branch_id;
        $leaveRequest->loadMissing(['user', 'leaveType', 'approvals.approver', 'approvals.actionedBy']);
        $branchId = $leaveRequest->user?->branch_id;
        $actedApproval->loadMissing(['approver', 'actionedBy']);
        $previousApprovals = $this->leaveApprovalHistoryText($leaveRequest);

        if ($leaveRequest->user) {
            $this->notifyUser($leaveRequest->user, [
                'title' => 'Leave Request Rejected',
                'message' => (($actedApproval->actionedBy?->name ?? $actedApproval->approver?->name ?? 'An approver') . ' rejected your leave request.'),
                'detail' => $this->leaveDetail($leaveRequest),
                'action_url' => route('leave-requests.show', $leaveRequest),
                'request_type' => 'leave',
                'branch_id' => $branchId,
                'event_type' => 'rejected',
                'request_id' => $leaveRequest->id,
                'actor_name' => $actedApproval->actionedBy?->name ?? $actedApproval->approver?->name,
                'requester_name' => $leaveRequest->user?->name,
                'status' => LeaveRequest::STATUS_REJECTED,
                'previous_approvals' => $previousApprovals,
            ]);
        }
    }

    public function sendPermissionSubmitted(PermissionRequest $permissionRequest): void
    {
        $permissionRequest->loadMissing(['user', 'approvals.approver']);
        $branchId = $permissionRequest->user?->branch_id;

        $currentApproval = $this->currentPermissionApproval($permissionRequest);

        if ($currentApproval?->approver) {
            $this->notifyUser($currentApproval->approver, [
                'title' => 'New Permission Request Awaiting Approval',
                'message' => "{$permissionRequest->user?->name} submitted a permission request that needs your approval.",
                'detail' => $this->permissionDetail($permissionRequest),
                'action_url' => route('permission-requests.show', $permissionRequest),
                'approve_url' => route('permission-requests.email-approve', [$permissionRequest, $currentApproval]),
                'reject_url' => route('permission-requests.email-reject', [$permissionRequest, $currentApproval]),
                'request_type' => 'permission',
                'branch_id' => $branchId,
                'event_type' => 'submitted',
                'request_id' => $permissionRequest->id,
                'actor_name' => $permissionRequest->user?->name,
                'requester_name' => $permissionRequest->user?->name,
                'status' => PermissionRequest::STATUS_PENDING,
            ]);
        }

        if ($permissionRequest->user) {
            $this->notifyUser($permissionRequest->user, [
                'title' => 'Permission Request Submitted',
                'message' => 'Your permission request was submitted successfully and moved into the approval flow.',
                'detail' => $this->permissionDetail($permissionRequest),
                'action_url' => route('permission-requests.show', $permissionRequest),
                'request_type' => 'permission',
                'branch_id' => $branchId,
                'event_type' => 'submitted_confirmation',
                'request_id' => $permissionRequest->id,
                'requester_name' => $permissionRequest->user?->name,
                'status' => PermissionRequest::STATUS_PENDING,
            ]);
        }
    }

    public function sendPermissionApproved(PermissionRequest $permissionRequest, PermissionApproval $actedApproval, ?PermissionApproval $nextApproval): void
    {
        $branchId = $permissionRequest->user?->branch_id;
        $permissionRequest->loadMissing('user');
        $actedApproval->loadMissing(['approver', 'actionedBy']);

        if ($nextApproval?->approver) {
            $nextApproval->loadMissing('approver');

            $this->notifyUser($nextApproval->approver, [
                'title' => 'Permission Request Moved To Your Approval',
                'message' => "{$permissionRequest->user?->name}'s permission request is now waiting for your approval.",
                'detail' => $this->permissionDetail($permissionRequest),
                'action_url' => route('permission-requests.show', $permissionRequest),
                'approve_url' => route('permission-requests.email-approve', [$permissionRequest, $nextApproval]),
                'reject_url' => route('permission-requests.email-reject', [$permissionRequest, $nextApproval]),
                'request_type' => 'permission',
                'branch_id' => $branchId,
                'event_type' => 'next_approval',
                'request_id' => $permissionRequest->id,
                'actor_name' => $actedApproval->actionedBy?->name ?? $actedApproval->approver?->name,
                'requester_name' => $permissionRequest->user?->name,
                'status' => PermissionRequest::STATUS_PENDING,
            ]);
        }

        if ($permissionRequest->user) {
            $isFinalApproval = $nextApproval === null;

            $this->notifyUser($permissionRequest->user, [
                'title' => $isFinalApproval ? 'Permission Request Approved' : 'Permission Request Partially Approved',
                'message' => $isFinalApproval
                    ? 'Your permission request has been fully approved.'
                    : (($actedApproval->actionedBy?->name ?? $actedApproval->approver?->name ?? 'An approver') . ' approved your permission request.'),
                'detail' => $this->permissionDetail($permissionRequest),
                'action_url' => route('permission-requests.show', $permissionRequest),
                'request_type' => 'permission',
                'branch_id' => $branchId,
                'event_type' => $isFinalApproval ? 'approved' : 'approval_progress',
                'request_id' => $permissionRequest->id,
                'actor_name' => $actedApproval->actionedBy?->name ?? $actedApproval->approver?->name,
                'requester_name' => $permissionRequest->user?->name,
                'status' => $isFinalApproval ? PermissionRequest::STATUS_APPROVED : PermissionRequest::STATUS_PENDING,
            ]);
        }
    }

    public function sendPermissionRejected(PermissionRequest $permissionRequest, PermissionApproval $actedApproval): void
    {
        $branchId = $permissionRequest->user?->branch_id;
        $permissionRequest->loadMissing('user');
        $actedApproval->loadMissing(['approver', 'actionedBy']);

        if ($permissionRequest->user) {
            $this->notifyUser($permissionRequest->user, [
                'title' => 'Permission Request Rejected',
                'message' => (($actedApproval->actionedBy?->name ?? $actedApproval->approver?->name ?? 'An approver') . ' rejected your permission request.'),
                'detail' => $this->permissionDetail($permissionRequest),
                'action_url' => route('permission-requests.show', $permissionRequest),
                'request_type' => 'permission',
                'branch_id' => $branchId,
                'event_type' => 'rejected',
                'request_id' => $permissionRequest->id,
                'actor_name' => $actedApproval->actionedBy?->name ?? $actedApproval->approver?->name,
                'requester_name' => $permissionRequest->user?->name,
                'status' => PermissionRequest::STATUS_REJECTED,
            ]);
        }
    }

    public function sendOdSubmitted(OdRequest $odRequest): void
    {
        try {
            $odRequest->loadMissing(['user', 'approvals.approver', 'approvals.actionedBy']);
            $branchId = $odRequest->user?->branch_id;

            $currentApproval = $this->currentOdApproval($odRequest);

            $actionUrl = \Illuminate\Support\Facades\Route::has('od-requests.show')
                ? route('od-requests.show', $odRequest)
                : url('/od-requests/' . $odRequest->id);

            $alreadyNotifiedIds = [];

            if ($currentApproval?->approver) {
                $alreadyNotifiedIds[] = (int) $currentApproval->approver->id;

                $this->notifyUser($currentApproval->approver, [
                    'title' => 'New OD Request Awaiting Approval',
                    'message' => "{$odRequest->user?->name} submitted an OD (On Duty) request that needs your approval.",
                    'detail' => $this->odDetail($odRequest),
                    'action_url' => $actionUrl,
                    'request_type' => 'od',
                    'branch_id' => $branchId,
                    'event_type' => 'submitted',
                    'request_id' => $odRequest->id,
                    'actor_name' => $odRequest->user?->name,
                    'requester_name' => $odRequest->user?->name,
                    'status' => OdRequest::STATUS_PENDING,
                ]);
            }

            // Default HR notification on first OD submission (skip if HR is already the step-1 approver)
            $hrEmail = config('hrms.hr_notification_email', 'hr@saitechnosolutions.net');
            $hrCandidates = User::withoutGlobalScopes()
                ->where('is_active', true)
                ->when($odRequest->company_id, fn ($q) => $q->where('company_id', $odRequest->company_id))
                ->get()
                ->filter(function (User $u) use ($hrEmail, $alreadyNotifiedIds) {
                    if (in_array((int) $u->id, $alreadyNotifiedIds, true)) {
                        return false;
                    }

                    return ($hrEmail && strcasecmp((string) $u->email, (string) $hrEmail) === 0)
                        || $u->hasHrLikeRole()
                        || $u->belongsToHrDepartment();
                });

            $hrRecipients = app(NotificationService::class)->filterByBranchVisibility($hrCandidates, $branchId);
            foreach ($hrRecipients as $hrUser) {
                $this->notifyUser($hrUser, [
                    'title' => 'New OD Request Submitted',
                    'message' => "{$odRequest->user?->name} submitted a new OD (On Duty) request.",
                    'detail' => $this->odDetail($odRequest),
                    'action_url' => $actionUrl,
                    'request_type' => 'od',
                    'branch_id' => $branchId,
                    'event_type' => 'submitted_hr_alert',
                    'request_id' => $odRequest->id,
                    'actor_name' => $odRequest->user?->name,
                    'requester_name' => $odRequest->user?->name,
                    'status' => OdRequest::STATUS_PENDING,
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('HrmsApprovalNotificationService::sendOdSubmitted failed: ' . $e->getMessage(), [
                'od_request_id' => $odRequest->id,
            ]);
        }
    }

    public function sendOdApproved(OdRequest $odRequest, OdApproval $actedApproval, ?OdApproval $nextApproval): void
    {
        try {
            $branchId = $odRequest->user?->branch_id;
            $odRequest->loadMissing('user');
            $actedApproval->loadMissing(['approver', 'actionedBy']);

            $actionUrl = \Illuminate\Support\Facades\Route::has('od-requests.show')
                ? route('od-requests.show', $odRequest)
                : url('/od-requests/' . $odRequest->id);

            if ($nextApproval?->approver) {
                $this->notifyUser($nextApproval->approver, [
                    'title' => 'OD Request Moved to Your Approval Stage',
                    'message' => "{$odRequest->user?->name}'s OD request is now waiting for your approval.",
                    'detail' => $this->odDetail($odRequest),
                    'action_url' => $actionUrl,
                    'request_type' => 'od',
                    'branch_id' => $branchId,
                    'event_type' => 'next_stage',
                    'request_id' => $odRequest->id,
                    'actor_name' => $actedApproval->actionedBy?->name ?? $actedApproval->approver?->name,
                    'requester_name' => $odRequest->user?->name,
                    'status' => OdRequest::STATUS_PENDING,
                ]);
            }

            if ($odRequest->user) {
                $isFinalApproval = ! $nextApproval;
                $title = $isFinalApproval
                    ? 'OD Request Approved'
                    : "OD Request Approved by {$actedApproval->step_name}";
                $message = $isFinalApproval
                    ? 'Your OD request has received final approval and attendance is marked as OD.'
                    : (($actedApproval->actionedBy?->name ?? $actedApproval->approver?->name ?? 'An approver') . ' approved your OD request.');

                $this->notifyUser($odRequest->user, [
                    'title' => $title,
                    'message' => $message,
                    'detail' => $this->odDetail($odRequest),
                    'action_url' => $actionUrl,
                    'request_type' => 'od',
                    'branch_id' => $branchId,
                    'event_type' => $isFinalApproval ? 'approved' : 'approval_progress',
                    'request_id' => $odRequest->id,
                    'actor_name' => $actedApproval->actionedBy?->name ?? $actedApproval->approver?->name,
                    'requester_name' => $odRequest->user?->name,
                    'status' => $isFinalApproval ? OdRequest::STATUS_APPROVED : OdRequest::STATUS_PENDING,
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('HrmsApprovalNotificationService::sendOdApproved failed: ' . $e->getMessage(), [
                'od_request_id' => $odRequest->id,
            ]);
        }
    }

    public function sendOdRejected(OdRequest $odRequest, OdApproval $actedApproval): void
    {
        try {
            $branchId = $odRequest->user?->branch_id;
            $odRequest->loadMissing('user');
            $actedApproval->loadMissing(['approver', 'actionedBy']);

            if ($odRequest->user) {
                $actionUrl = \Illuminate\Support\Facades\Route::has('od-requests.show')
                    ? route('od-requests.show', $odRequest)
                    : url('/od-requests/' . $odRequest->id);

                $this->notifyUser($odRequest->user, [
                    'title' => 'OD Request Rejected',
                    'message' => (($actedApproval->actionedBy?->name ?? $actedApproval->approver?->name ?? 'An approver') . ' rejected your OD request.'),
                    'detail' => $this->odDetail($odRequest),
                    'action_url' => $actionUrl,
                    'request_type' => 'od',
                    'branch_id' => $branchId,
                    'event_type' => 'rejected',
                    'request_id' => $odRequest->id,
                    'actor_name' => $actedApproval->actionedBy?->name ?? $actedApproval->approver?->name,
                    'requester_name' => $odRequest->user?->name,
                    'status' => OdRequest::STATUS_REJECTED,
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('HrmsApprovalNotificationService::sendOdRejected failed: ' . $e->getMessage(), [
                'od_request_id' => $odRequest->id,
            ]);
        }
    }

    private function currentOdApproval(OdRequest $odRequest): ?OdApproval
    {
        return $odRequest->approvals
            ->firstWhere('step_key', $odRequest->current_step);
    }

    private function odDetail(OdRequest $odRequest): string
    {
        $fromDate = $odRequest->from_date?->format('d M Y') ?? '-';
        $toDate = $odRequest->to_date?->format('d M Y') ?? '-';
        $days = $odRequest->total_days ?? 1;
        $gateOut = $odRequest->gate_out_time ? substr((string) $odRequest->gate_out_time, 0, 5) : null;
        $gateIn = $odRequest->gate_in_time ? substr((string) $odRequest->gate_in_time, 0, 5) : null;
        $timeStr = ($gateOut && $gateIn) ? " (Gateout: {$gateOut}, Gatein: {$gateIn})" : '';

        return "OD from {$fromDate} to {$toDate} ({$days} day(s)){$timeStr}.";
    }

    private function currentLeaveApproval(LeaveRequest $leaveRequest): ?LeaveApproval
    {
        return $leaveRequest->approvals
            ->firstWhere('step_key', $leaveRequest->current_step);
    }

    private function currentPermissionApproval(PermissionRequest $permissionRequest): ?PermissionApproval
    {
        return $permissionRequest->approvals
            ->firstWhere('step_key', $permissionRequest->current_step);
    }

    private function leaveDetail(LeaveRequest $leaveRequest): string
    {
        $type = $leaveRequest->leaveType?->name ? ($leaveRequest->leaveType->name . ' leave') : 'Leave';
        $startDate = $leaveRequest->start_date?->format('d M Y') ?? '-';
        $endDate = $leaveRequest->end_date?->format('d M Y') ?? '-';

        return "{$type} from {$startDate} to {$endDate}.";
    }

    private function leaveApprovalHistoryText(LeaveRequest $leaveRequest): ?string
    {
        $approvedBy = $leaveRequest->approvals
            ->where('status', LeaveApproval::STATUS_APPROVED)
            ->map(fn (LeaveApproval $approval) => $approval->actionedBy?->name ?? $approval->approver?->name)
            ->filter()
            ->unique()
            ->values();

        if ($approvedBy->isEmpty()) {
            return null;
        }

        return 'Previous approvals: ' . $approvedBy->join(', ') . '.';
    }

    private function permissionDetail(PermissionRequest $permissionRequest): string
    {
        $date = $permissionRequest->permission_date?->format('d M Y') ?? '-';
        $fromTime = $permissionRequest->from_time ? substr((string) $permissionRequest->from_time, 0, 5) : '-';
        $toTime = $permissionRequest->to_time ? substr((string) $permissionRequest->to_time, 0, 5) : '-';

        return "Permission on {$date} from {$fromTime} to {$toTime}.";
    }

    private function notifyUser(?User $user, array $payload): void
    {
        if (! $user) {
            return;
        }

        try {
            $user->notify(new HrmsApprovalFlowNotification($payload));
        } catch (\Throwable $e) {
            \Log::warning('HrmsApprovalFlowNotification delivery failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'payload' => $payload,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    private function sendLeaveSubmittedToHr(LeaveRequest $leaveRequest): void
    {
        $hrEmail = config('hrms.hr_notification_email', 'hr@saitechnosolutions.net');
        if (empty($hrEmail)) {
            return;
        }

        try {
            Mail::to($hrEmail)->send(new LeaveRequestSubmittedHrMail($leaveRequest));
        } catch (\Throwable $e) {
            \Log::error("Failed to send leave request notification to HR ({$hrEmail}): " . $e->getMessage(), [
                'leave_request_id' => $leaveRequest->id,
                'error'            => $e->getMessage(),
            ]);
        }
    }
}
