<?php

namespace App\Console\Commands;

use App\Models\BranchShift;
use App\Models\DailyAttendance;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendShiftEndReminders extends Command
{
    protected $signature = 'hrms:send-shift-end-reminders';

    protected $description = 'Send a push notification to all active users 10 minutes before their shift ends to verify tasks and log out.';

    public function handle(NotificationService $notificationService): int
    {
        $tz = config('app.timezone', 'Asia/Kolkata') ?: 'Asia/Kolkata';
        $now = Carbon::now($tz);
        $todayStr = $now->toDateString();

        $users = User::withoutGlobalScopes()
            ->where('is_active', true)
            ->get();

        $sentCount = 0;

        foreach ($users as $user) {
            $cacheKey = "shift_end_reminder_{$user->id}_{$todayStr}";
            if (Cache::has($cacheKey)) {
                continue;
            }

            $shift = BranchShift::resolveForBranch($user->branch_id, $user->company_id);
            $shiftEndTime = trim((string) ($shift['shift_end_time'] ?? '18:30:00'));
            if (strlen($shiftEndTime) === 5) {
                $shiftEndTime .= ':00';
            }

            try {
                $shiftEndAt = Carbon::createFromFormat('Y-m-d H:i:s', "{$todayStr} " . substr($shiftEndTime, 0, 8), $tz);
            } catch (\Throwable) {
                continue;
            }

            $secondsRemaining = $now->diffInSeconds($shiftEndAt, false);
            if ($secondsRemaining < 0 || $secondsRemaining > 600) {
                continue;
            }

            if (! Cache::add($cacheKey, true, $now->copy()->endOfDay())) {
                continue;
            }

            try {
                $notificationService->notify($user, 'hrms', 'shift_end_reminder', [
                    'title'      => 'Shift Ending Soon – Daily Wrap-Up Reminder',
                    'body'       => 'Your shift ends in 10 minutes. Please make sure all your tasks are completed and remember to check out / log out before leaving.',
                    'url'        => url('/attendance'),
                    'request_id' => $user->id,
                    'branch_id'  => $user->branch_id,
                ]);
                $sentCount++;
            } catch (\Throwable $e) {
                Log::warning('Failed to send shift end push reminder.', [
                    'user_id' => $user->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        $missedCount = $this->sendMissedCheckoutReminders($notificationService, $now, $todayStr, $tz);

        $this->info("Sent {$sentCount} shift-end and {$missedCount} missed-checkout reminder notification(s).");

        return self::SUCCESS;
    }

    private function sendMissedCheckoutReminders(
        NotificationService $notificationService,
        Carbon $now,
        string $todayStr,
        string $tz
    ): int {
        $openAttendances = DailyAttendance::withoutGlobalScopes()
            ->with(['employee.portalUser', 'intern.portalUser', 'user'])
            ->whereDate('attendance_date', $todayStr)
            ->where('attendance_status', 'present')
            ->whereNotNull('login_time')
            ->where(function ($q) {
                $q->whereNull('logout_time')
                  ->orWhere('logout_time', '')
                  ->orWhere('logout_time', '00:00:00');
            })
            ->get();

        $sentCount = 0;

        foreach ($openAttendances as $attendance) {
            $portalUser = $attendance->employee?->portalUser
                ?? $attendance->intern?->portalUser
                ?? $attendance->user;

            if (! $portalUser || ! $portalUser->is_active) {
                continue;
            }

            $branchId = $attendance->branch_id ?: BranchShift::resolveBranchIdForAttendance($attendance);
            $shift = BranchShift::resolveForBranch($branchId, $attendance->company_id ?? $portalUser->company_id);
            $shiftEndTime = trim((string) ($shift['shift_end_time'] ?? '18:30:00'));
            if (strlen($shiftEndTime) === 5) {
                $shiftEndTime .= ':00';
            }

            try {
                $shiftEndAt = Carbon::createFromFormat('Y-m-d H:i:s', "{$todayStr} " . substr($shiftEndTime, 0, 8), $tz);
            } catch (\Throwable) {
                continue;
            }

            if ($now->lte($shiftEndAt)) {
                continue;
            }

            $minutesPastShift = (int) $shiftEndAt->diffInMinutes($now);
            $bucket = (int) floor($minutesPastShift / 15);
            if ($bucket < 1) {
                continue;
            }

            $cacheKey = "missed_checkout_reminder_{$attendance->id}_{$todayStr}_{$bucket}";
            if (! Cache::add($cacheKey, true, $now->copy()->endOfDay())) {
                continue;
            }

            try {
                $notificationService->notify($portalUser, 'hrms', 'missed_checkout_reminder', [
                    'title'      => 'Pending Checkout Reminder',
                    'body'       => 'Your shift has ended, and you have not checked out yet. Please complete your wrap-up and check out / log out now.',
                    'url'        => url('/attendance'),
                    'request_id' => $attendance->id,
                    'branch_id'  => $branchId,
                ]);
                $sentCount++;
            } catch (\Throwable $e) {
                Log::warning('Failed to send missed checkout push reminder.', [
                    'attendance_id' => $attendance->id,
                    'user_id'       => $portalUser->id,
                    'error'         => $e->getMessage(),
                ]);
            }
        }

        return $sentCount;
    }
}
