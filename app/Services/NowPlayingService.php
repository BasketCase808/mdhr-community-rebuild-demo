<?php

namespace App\Services;

use App\Models\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class NowPlayingService
{
    /**
     * Build Previous / On Air / Up Next schedule context in the station timezone.
     *
     * @return array{previous: ?array, now: ?array, next: ?array}
     */
    public function scheduleContext(?Carbon $now = null): array
    {
        return Cache::remember('schedule_context', 60, function () use ($now) {
            $now ??= Carbon::now(Schedule::stationTimezone());
            $tz = Schedule::stationTimezone();
            $nowLocal = $now->copy()->setTimezone($tz);

            // Gather candidate windows: today, tomorrow, and yesterday's overnight tail.
            $windows = [];
            foreach ([0, 1, -1] as $offset) {
                $date = $nowLocal->copy()->startOfDay()->addDays($offset);
                $dow = (int) $date->dayOfWeek;

                $query = Schedule::query()->with('djProfile')
                    ->where(function ($q) use ($dow, $date) {
                        $q->where('day_of_week', $dow)->whereNull('specific_date')
                            ->orWhereDate('specific_date', $date->toDateString());
                    });

                foreach ($query->get() as $schedule) {
                    [$start, $end] = $schedule->windowFor($date);
                    // windowFor uses $date's day; for specific_date rows day_of_week may differ,
                    // so rebuild start/end anchored to the specific date when present.
                    if ($schedule->specific_date) {
                        $start = Carbon::parse($schedule->specific_date->toDateString().' '.$schedule->start_time, $tz);
                        $end = Carbon::parse($schedule->specific_date->toDateString().' '.$schedule->end_time, $tz);
                        if ($end->lessThanOrEqualTo($start)) {
                            $end->addDay();
                        }
                    }
                    $windows[] = ['schedule' => $schedule, 'start' => $start, 'end' => $end];
                }
            }

            usort($windows, fn ($a, $b) => $a['start'] <=> $b['start']);

            $nowItem = $previous = $next = null;
            foreach ($windows as $w) {
                if ($nowLocal->betweenIncluded($w['start'], $w['end'])) {
                    $nowItem = $w;
                } elseif ($w['end']->lessThan($nowLocal) && (! $previous || $w['end'] > $previous['end'])) {
                    $previous = $w;
                } elseif ($w['start']->greaterThan($nowLocal) && (! $next || $w['start'] < $next['start'])) {
                    $next = $w;
                }
            }

            return [
                'previous' => $previous ? $this->present($previous, $nowLocal) : $this->autodjFallback('previous', $nowLocal),
                'now' => $nowItem ? $this->present($nowItem, $nowLocal, true) : $this->autodjFallback('now', $nowLocal),
                'next' => $next ? $this->present($next, $nowLocal) : $this->autodjFallback('next', $nowLocal),
            ];
        });
    }

    private function present(array $w, Carbon $nowLocal, bool $live = false): array
    {
        $s = $w['schedule'];

        return [
            'id' => $s->id,
            'title' => $s->show_title,
            'dj' => $s->djProfile?->stage_name,
            'dj_slug' => $s->djProfile?->slug,
            'is_autodj' => (bool) $s->is_autodj,
            'start' => $w['start']->toIso8601String(),
            'end' => $w['end']->toIso8601String(),
            'progress' => $live ? max(0, min(1, $w['start']->diffInSeconds($nowLocal) / max(1, $w['start']->diffInSeconds($w['end'])))) : null,
            'seconds_until' => $live ? null : max(0, (int) $nowLocal->diffInSeconds($w['start'], false)),
        ];
    }

    private function autodjFallback(string $slot, Carbon $nowLocal): ?array
    {
        // If no scheduled content, fall back to the AutoDJ block so previews are never empty.
        $auto = Schedule::query()->with('djProfile')
            ->where('is_autodj', true)
            ->where(function ($q) use ($nowLocal) {
                $q->where('day_of_week', (int) $nowLocal->dayOfWeek)->whereNull('specific_date')
                    ->orWhereDate('specific_date', $nowLocal->toDateString());
            })->first();

        if (! $auto) {
            return null;
        }

        [$start, $end] = $auto->windowFor($nowLocal);

        return [
            'id' => $auto->id,
            'title' => $auto->show_title ?: 'AutoDJ',
            'dj' => 'AutoDJ',
            'dj_slug' => null,
            'is_autodj' => true,
            'start' => $start->toIso8601String(),
            'end' => $end->toIso8601String(),
            'progress' => null,
            'seconds_until' => 0,
        ];
    }

    /**
     * Current live metadata (title/artist) parsed from the stream's ICY metadata,
     * cached by the polling command.
     */
    public function liveMetadata(): array
    {
        return Cache::get('now_playing_meta', [
            'title' => 'Move Da House',
            'artist' => 'Live',
            'artwork' => null,
        ]);
    }

    /**
     * Approximate concurrent listeners from the ping index (5 min window).
     */
    private function listenerCount(): int
    {
        $index = Cache::get('listeners:index', []);
        $cutoff = now()->subMinutes(5)->timestamp;

        return count(array_filter($index, fn ($ts) => $ts > $cutoff));
    }

    public function payload(): array
    {
        $streams = app(StreamManager::class);

        return [
            'meta' => $this->liveMetadata(),
            'schedule' => $this->scheduleContext(),
            'live_url' => $streams->playerUrl(),
            'mode' => $streams->mode(),
            'kick' => $streams->kickEnabled() ? $streams->kickChannelUrl() : null,
            'chat_enabled' => $streams->chatEnabled(),
            'listeners' => $this->listenerCount(),
            'server_time' => now()->toIso8601String(),
            'timezone' => Schedule::stationTimezone(),
        ];
    }
}
