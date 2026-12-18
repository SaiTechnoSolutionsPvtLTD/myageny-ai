<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchShift extends Model
{
    use HasFactory, BelongsToCompany;

    protected $fillable = [
        'company_id',
        'branch_id',
        'shift_name',
        'shift_start_time',
        'shift_end_time',
        'tag_time',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'branch_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Request-level cache for resolved branch shift timings.
     *
     * @var array<string, array{shift_name: ?string, shift_start_time: string, shift_end_time: string, tag_time: string, early_login_before: string, source: string}>
     */
    private static array $resolvedCache = [];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id')->withoutGlobalScopes();
    }

    public static function clearCache(): void
    {
        self::$resolvedCache = [];
    }

    /**
     * Resolve shift timing and tag (grace) time for a given branch, falling back
     * to company payroll settings / HRMS config when no active branch shift exists.
     *
     * @return array{shift_name: ?string, shift_start_time: string, shift_end_time: string, tag_time: string, early_login_before: string, source: string}
     */
    public static function resolveForBranch(?int $branchId, ?int $companyId = null): array
    {
        $resolvedCompanyId = $companyId ?? auth()->user()?->company_id;
        $cacheKey = ($resolvedCompanyId ?? 'none') . ':' . ($branchId ?? 'none');

        if (isset(self::$resolvedCache[$cacheKey])) {
            return self::$resolvedCache[$cacheKey];
        }

        if ($branchId) {
            $query = static::withoutGlobalScopes()
                ->where('branch_id', $branchId)
                ->where('is_active', true);

            if ($resolvedCompanyId) {
                $query->where('company_id', $resolvedCompanyId);
            }

            $shift = $query->first();

            if ($shift) {
                $startTime = self::normalizeTime($shift->shift_start_time ?: '09:30:00');
                $endTime = self::normalizeTime($shift->shift_end_time ?: '18:30:00');
                $tagTime = self::normalizeTime($shift->tag_time ?: $startTime);

                return self::$resolvedCache[$cacheKey] = [
                    'shift_name' => $shift->shift_name,
                    'shift_start_time' => $startTime,
                    'shift_end_time' => $endTime,
                    'tag_time' => $tagTime,
                    'early_login_before' => self::computeEarlyLoginBefore($startTime),
                    'source' => 'branch_shift',
                ];
            }
        }

        $payrollSetting = PayrollSetting::forCompany($resolvedCompanyId);
        $fallbackTagTime = self::normalizeTime($payrollSetting->grace_login_time ?: '09:30:00');
        $fallbackEndTime = self::normalizeTime(config('hrms.standard_checkout_time', '18:30:00'));

        return self::$resolvedCache[$cacheKey] = [
            'shift_name' => null,
            'shift_start_time' => '09:30:00',
            'shift_end_time' => $fallbackEndTime,
            'tag_time' => $fallbackTagTime,
            'early_login_before' => '09:00:00',
            'source' => 'payroll_setting',
        ];
    }

    /**
     * Resolve the branch ID for a DailyAttendance record.
     */
    public static function resolveBranchIdForAttendance(DailyAttendance $attendance): ?int
    {
        if (! empty($attendance->branch_id)) {
            return (int) $attendance->branch_id;
        }

        return match ($attendance->attendee_type) {
            'intern' => self::resolveBranchIdFromIntern($attendance->intern),
            'user' => $attendance->user?->branch_id ? (int) $attendance->user->branch_id : null,
            default => self::resolveBranchIdFromEmployee($attendance->employee),
        };
    }

    public static function resolveBranchIdFromEmployee(?EmployeeOnboarding $employee): ?int
    {
        if (! $employee) {
            return null;
        }

        $branchId = $employee->branch?->id ?? $employee->portalUser?->branch_id;

        return $branchId ? (int) $branchId : null;
    }

    public static function resolveBranchIdFromIntern(?InternJoiningForm $intern): ?int
    {
        if (! $intern) {
            return null;
        }

        $branchId = $intern->branch?->id ?? $intern->portalUser?->branch_id;

        return $branchId ? (int) $branchId : null;
    }

    /**
     * Classify a login_time ('early', 'on-time', 'late', or null) using branch shift & tag time.
     */
    public static function resolveLoginTiming(?string $loginTime, ?int $branchId = null, ?int $companyId = null): ?string
    {
        if (! $loginTime) {
            return null;
        }

        $timing = self::resolveForBranch($branchId, $companyId);
        $normalized = self::normalizeTime($loginTime);

        if ($normalized <= $timing['early_login_before']) {
            return 'early';
        }

        if ($normalized > $timing['tag_time']) {
            return 'late';
        }

        return 'on-time';
    }

    public static function normalizeTime(mixed $time): string
    {
        if ($time instanceof Carbon) {
            return $time->format('H:i:s');
        }

        $str = trim((string) $time);
        if (strlen($str) === 5) {
            return $str . ':00';
        }

        return $str !== '' ? $str : '09:30:00';
    }

    private static function computeEarlyLoginBefore(string $startTime): string
    {
        try {
            $start = Carbon::createFromFormat('H:i:s', $startTime);
            $early = $start->copy()->subMinutes(30);

            if ($early->format('Y-m-d') !== $start->format('Y-m-d')) {
                return '00:00:00';
            }

            return $early->format('H:i:s');
        } catch (\Throwable) {
            return '09:00:00';
        }
    }
}
