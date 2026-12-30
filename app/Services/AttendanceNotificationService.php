<?php

namespace App\Services;

use App\Mail\EarlyCheckoutNotificationMail;
use App\Models\BranchShift;
use App\Models\DailyAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AttendanceNotificationService
{
    /**
     * Check if a saved attendance record is an early checkout and notify HR.
     */
    public function handleCheckoutSaved(DailyAttendance $attendance): void
    {
        // 1. Must have a valid logout_time
        if (empty($attendance->logout_time) || $attendance->logout_time === '00:00:00') {
            return;
        }

        // 2. Only trigger for today's attendance checkout
        if (! $this->isAttendanceForToday($attendance)) {
            return;
        }

        // 3. Format and compare logout_time with the branch's shift end time (fallback 18:30:00)
        $branchId = BranchShift::resolveBranchIdForAttendance($attendance);
        $standardTimeStr = BranchShift::resolveForBranch($branchId, $attendance->company_id)['shift_end_time'];
        $logoutTimeStr = $this->normalizeTime($attendance->logout_time);

        if ($logoutTimeStr >= $standardTimeStr) {
            return; // Normal or late checkout — no early checkout alert needed
        }

        // 4. Prevent duplicate notification for the same attendance record today
        $dateStr = Carbon::parse($attendance->attendance_date)->toDateString();
        $cacheKey = "early_checkout_mail_sent_{$attendance->id}_{$dateStr}";

        if (Cache::has($cacheKey)) {
            return;
        }

        // Mark as notified for the rest of today
        Cache::put($cacheKey, true, now()->endOfDay());

        // 5. Send early checkout alert to HR (Email + Push Notification)
        $hrEmail = config('hrms.hr_notification_email', 'hr@saitechnosolutions.net');

        $this->sendEarlyCheckoutPushToHr($attendance, $branchId, $logoutTimeStr, $standardTimeStr, $hrEmail);

        if (empty($hrEmail)) {
            return;
        }

        try {
            Mail::to($hrEmail)->send(new EarlyCheckoutNotificationMail($attendance));
        } catch (\Throwable $e) {
            Log::error("Failed to send early checkout alert to HR ({$hrEmail}): " . $e->getMessage(), [
                'attendance_id' => $attendance->id,
                'employee_name' => $attendance->employee_name,
                'logout_time'   => $attendance->logout_time,
                'error'         => $e->getMessage(),
            ]);
        }
    }

    private function isAttendanceForToday(DailyAttendance $attendance): bool
    {
        if (empty($attendance->attendance_date)) {
            return false;
        }

        try {
            return Carbon::parse($attendance->attendance_date)->isToday();
        } catch (\Throwable) {
            return false;
        }
    }

    private function normalizeTime(mixed $time): string
    {
        if ($time instanceof Carbon) {
            return $time->format('H:i:s');
        }

        $str = trim((string) $time);
        if (strlen($str) === 5) { // '18:30' -> '18:30:00'
            return $str . ':00';
        }

        return $str;
    }

    private function sendEarlyCheckoutPushToHr(
        DailyAttendance $attendance,
        ?int $branchId,
        string $logoutTimeStr,
        string $standardTimeStr,
        ?string $hrEmail
    ): void {
        try {
            $candidates = User::withoutGlobalScopes()
                ->where('is_active', true)
                ->when($attendance->company_id, fn ($q) => $q->where('company_id', $attendance->company_id))
                ->get()
                ->filter(function (User $u) use ($hrEmail) {
                    return ($hrEmail && strcasecmp((string) $u->email, (string) $hrEmail) === 0)
                        || $u->hasHrLikeRole()
                        || $u->belongsToHrDepartment();
                });

            $notificationService = app(NotificationService::class);
            $recipients = $notificationService->filterByBranchVisibility($candidates, $branchId);

            if ($recipients === []) {
                return;
            }

            $empName = trim((string) ($attendance->employee_name ?: $attendance->employee?->name ?: $attendance->intern?->name ?: 'An employee'));
            $logoutFormatted = Carbon::createFromFormat('H:i:s', substr($logoutTimeStr, 0, 8))->format('h:i A');
            $shiftFormatted = Carbon::createFromFormat('H:i:s', substr($standardTimeStr, 0, 8))->format('h:i A');

            $notificationService->notifyMany($recipients, 'hrms', 'early_checkout', [
                'title'      => 'Early Checkout Alert',
                'body'       => "{$empName} checked out early at {$logoutFormatted} (before {$shiftFormatted}).",
                'url'        => url('/attendance'),
                'request_id' => $attendance->id,
                'branch_id'  => $branchId,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to send early checkout push notification to HR.', [
                'attendance_id' => $attendance->id,
                'error'         => $e->getMessage(),
            ]);
        }
    }
}
