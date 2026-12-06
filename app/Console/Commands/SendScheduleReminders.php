<?php

namespace App\Console\Commands;

use App\Models\Schedule;
use App\Models\ScheduleReminder;
use App\Services\WebPushService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendScheduleReminders extends Command
{
    protected $signature = 'radio:send-schedule-reminders';

    protected $description = 'Send web push notifications for upcoming schedule reminders';

    public function handle(WebPushService $push): int
    {
        $now = Carbon::now(Schedule::stationTimezone());
        $tz = Schedule::stationTimezone();

        ScheduleReminder::with(['user.pushSubscriptions', 'schedule.djProfile'])->chunkById(100, function ($reminders) use ($now, $tz, $push) {
            foreach ($reminders as $reminder) {
                $schedule = $reminder->schedule;
                $user = $reminder->user;

                if (! $schedule || ! $user) {
                    continue;
                }

                $start = $this->nextOccurrenceStart($schedule, $now, $tz);
                if (! $start) {
                    continue;
                }

                $reminderAt = $start->copy()->subMinutes((int) $reminder->minutes_before);
                $key = $start->toDateTimeString();

                // Fire once, inside the window [start - minutes_before, start).
                if ($now->lt($reminderAt) || $now->gte($start) || $reminder->notified_for === $key) {
                    continue;
                }

                $minutesLeft = max(1, (int) ceil($now->diffInSeconds($start, false) / 60));
                $who = $schedule->djProfile?->stage_name;
                $title = $schedule->is_autodj ? 'AutoDJ' : $schedule->show_title;

                $push->sendToUser(
                    $user,
                    'Show starting soon',
                    "{$title}".($who ? " with {$who}" : '')." starts in {$minutesLeft} minute(s).",
                    '/schedules',
                );

                $reminder->forceFill(['notified_for' => $key])->save();
            }
        });

        return self::SUCCESS;
    }

    /**
     * Next occurrence start (station tz) for a schedule, or null if none upcoming.
     */
    private function nextOccurrenceStart(Schedule $schedule, Carbon $now, string $tz): ?Carbon
    {
        // Check today through the next 8 days (covers weekly + one-off + overnight edge).
        for ($i = 0; $i <= 8; $i++) {
            $date = $now->copy()->startOfDay()->addDays($i);
            if (! $schedule->appliesOn($date)) {
                continue;
            }
            [$start] = $schedule->windowFor($date);
            // Skip occurrences that already ended before the reminder window could matter.
            if ($start->copy()->addHours(12)->gte($now)) {
                return $start;
            }
        }

        return null;
    }
}
