<?php

namespace App\Console\Commands;

use App\Models\LeadReminder;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendLeadReminderPushAlerts extends Command
{
    protected $signature = 'leads:send-reminder-push-alerts';

    protected $description = 'Send push notifications for upcoming lead reminders at 1 hour, 30 minutes, and 5 minutes before due time.';

    public function handle(NotificationService $notificationService): int
    {
        $tz = config('app.timezone', 'Asia/Kolkata') ?: 'Asia/Kolkata';
        $now = Carbon::now($tz);

        // Fetch pending reminders scheduled for today or tomorrow (covers midnight rollover for 1hr window)
        $reminders = LeadReminder::query()
            ->with(['lead', 'user'])
            ->where('is_completed', false)
            ->whereNotNull('remind_at')
            ->whereNotNull('user_id')
            ->whereDate('remind_at', '>=', $now->copy()->subDay()->toDateString())
            ->whereDate('remind_at', '<=', $now->copy()->addDay()->toDateString())
            ->get();

        $sentCount = 0;

        foreach ($reminders as $reminder) {
            if (! $reminder->user) {
                continue;
            }

            $scheduledAt = $this->resolveScheduledAt($reminder, $tz);
            if (! $scheduledAt) {
                continue;
            }

            $secondsRemaining = $now->diffInSeconds($scheduledAt, false);
            if ($secondsRemaining < 0 || $secondsRemaining > 3600) {
                continue;
            }

            $minutesRemaining = $secondsRemaining / 60;
            $stage = $this->resolveStage($minutesRemaining);
            if (! $stage) {
                continue;
            }

            $scheduledKey = $scheduledAt->format('YmdHi');
            $cacheKey = "lead_reminder_push_{$reminder->id}_{$stage['key']}_{$scheduledKey}";

            if (! Cache::add($cacheKey, true, now()->addDays(2))) {
                continue;
            }

            $leadName = trim((string) ($reminder->lead?->company_name ?: $reminder->lead?->contact_name ?: ('Lead #' . $reminder->lead_id)));
            $reminderTitle = trim((string) ($reminder->title ?: 'Follow-up Reminder'));
            $timeLabel = $scheduledAt->format('h:i A');

            try {
                $notificationService->notify($reminder->user, 'crm', 'lead_reminder_' . $stage['key'], [
                    'title'      => "Reminder in {$stage['label']}: {$leadName}",
                    'body'       => "{$reminderTitle} at {$timeLabel} ({$stage['label']} remaining).",
                    'url'        => $reminder->lead_id ? url('/leads/' . $reminder->lead_id) : url('/crm-tasks'),
                    'request_id' => $reminder->id,
                    'branch_id'  => $reminder->lead?->branch_id ?? $reminder->user?->branch_id,
                ]);
                $sentCount++;
            } catch (\Throwable $e) {
                Log::warning('Failed to send lead reminder push alert.', [
                    'reminder_id' => $reminder->id,
                    'stage'       => $stage['key'],
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        $this->info("Sent {$sentCount} lead reminder push alert(s).");

        return self::SUCCESS;
    }

    private function resolveScheduledAt(LeadReminder $reminder, string $tz): ?Carbon
    {
        try {
            $dateStr = Carbon::parse($reminder->remind_at)->format('Y-m-d');
            $timeStr = $reminder->remainder_time
                ? Carbon::parse($reminder->remainder_time)->format('H:i:s')
                : Carbon::parse($reminder->remind_at)->format('H:i:s');

            return Carbon::createFromFormat('Y-m-d H:i:s', "{$dateStr} {$timeStr}", $tz);
        } catch (\Throwable) {
            return null;
        }
    }

    private function resolveStage(float $minutesRemaining): ?array
    {
        if ($minutesRemaining <= 5) {
            return ['key' => '5m', 'label' => '5 mins'];
        }
        if ($minutesRemaining <= 30) {
            return ['key' => '30m', 'label' => '30 mins'];
        }
        if ($minutesRemaining <= 60) {
            return ['key' => '60m', 'label' => '1 hour'];
        }

        return null;
    }
}
