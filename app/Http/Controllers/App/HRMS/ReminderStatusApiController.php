<?php

namespace App\Http\Controllers\App\HRMS;

use App\Http\Controllers\Controller;
use App\Models\DailyAttendance;
use App\Models\HolidayCalendar;
use App\Models\ProjectTimesheet;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReminderStatusApiController extends Controller
{
    /**
     * GET /api/mobile/hrms/reminders/status
     *
     * Returns dynamic reminder feature flags, trigger times, today's
     * check-in / check-out / timesheet completion status for the
     * authenticated user, and upcoming company holiday dates (YYYY-MM-DD).
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = Carbon::today('Asia/Kolkata');
        $todayDate = $today->toDateString();

        $employee = $user->employee;
        $intern = $user->internJoiningForm;

        $attendance = null;
        if ($employee || $intern) {
            $attendance = DailyAttendance::query()
                ->when($employee, fn ($q) => $q->where('employee_id', $employee->id))
                ->when(! $employee && $intern, fn ($q) => $q->where('intern_joining_form_id', $intern->id))
                ->whereDate('attendance_date', $todayDate)
                ->first();
        }

        $checkedIn = $attendance !== null;
        $checkedOut = $attendance !== null && ! empty($attendance->logout_time);

        $timesheetFilled = ProjectTimesheet::query()
            ->where('user_id', $user->id)
            ->whereDate('timesheet_date', $todayDate)
            ->exists();

        $windowEnd = $today->copy()->addDays(60)->toDateString();
        $holidays = HolidayCalendar::query()
            ->whereDate('holiday_date', '>=', $todayDate)
            ->whereDate('holiday_date', '<=', $windowEnd)
            ->orderBy('holiday_date')
            ->get()
            ->map(function (HolidayCalendar $holiday): string {
                $date = $holiday->holiday_date instanceof Carbon
                    ? $holiday->holiday_date
                    : Carbon::parse($holiday->holiday_date);

                return $date->format('Y-m-d');
            })
            ->unique()
            ->values()
            ->all();

        return response()->json([
            'status' => true,
            'data' => [
                'date' => $todayDate,
                'flags' => [
                    'checkin_reminder_enabled' => (bool) config('hrms.checkin_reminder_enabled', true),
                    'checkout_reminder_enabled' => (bool) config('hrms.checkout_reminder_enabled', true),
                    'timesheet_reminder_enabled' => (bool) config('hrms.timesheet_reminder_enabled', true),
                ],
                'times' => [
                    'checkin_time' => $this->normalizeTime((string) config('hrms.checkin_reminder_time', '09:30'), '09:30'),
                    'checkout_time' => $this->normalizeTime((string) config('hrms.checkout_reminder_time', '18:30'), '18:30'),
                    'timesheet_time' => $this->normalizeTime((string) config('hrms.timesheet_reminder_time', '18:00'), '18:00'),
                ],
                'today_status' => [
                    'checked_in' => $checkedIn,
                    'checked_out' => $checkedOut,
                    'timesheet_filled' => $timesheetFilled,
                ],
                'holidays' => $holidays,
            ],
        ]);
    }

    private function normalizeTime(string $raw, string $fallback): string
    {
        if (preg_match('/^(\d{1,2}):(\d{2})/', trim($raw), $matches)) {
            $hour = max(0, min(23, (int) $matches[1]));
            $minute = max(0, min(59, (int) $matches[2]));

            return sprintf('%02d:%02d', $hour, $minute);
        }

        return $fallback;
    }
}
