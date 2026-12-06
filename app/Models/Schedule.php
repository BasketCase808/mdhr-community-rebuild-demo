<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Schedule extends Model
{
    protected $fillable = [
        'dj_profile_id', 'show_title', 'day_of_week', 'start_time',
        'end_time', 'specific_date', 'is_autodj',
    ];

    protected function casts(): array
    {
        return [
            'specific_date' => 'date',
            'is_autodj' => 'boolean',
        ];
    }

    public function djProfile(): BelongsTo
    {
        return $this->belongsTo(DjProfile::class);
    }

    /**
     * The station timezone used for schedule comparisons.
     */
    public static function stationTimezone(): string
    {
        return Setting::get('station_timezone', 'America/New_York');
    }

    /**
     * Does this schedule row apply on the given station-time Carbon date?
     */
    public function appliesOn(Carbon $stationDate): bool
    {
        if ($this->specific_date) {
            return $this->specific_date->isSameDay($stationDate);
        }

        return (int) $this->day_of_week === (int) $stationDate->dayOfWeek;
    }

    /**
     * Start/end as Carbon datetimes in the station timezone for a given date.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function windowFor(Carbon $stationDate): array
    {
        $tz = static::stationTimezone();
        $start = Carbon::parse($stationDate->toDateString().' '.$this->start_time, $tz);
        $end = Carbon::parse($stationDate->toDateString().' '.$this->end_time, $tz);

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return [$start, $end];
    }

    /**
     * Is the station "now" inside this schedule's window?
     */
    public function isLiveNow(?Carbon $now = null): bool
    {
        $now ??= Carbon::now(static::stationTimezone());
        $stationDate = $now->copy()->setTimezone(static::stationTimezone());

        // Check today and yesterday (for overnight shows).
        foreach ([0, -1] as $offset) {
            $date = $stationDate->copy()->addDays($offset);
            if (! $this->appliesOn($date)) {
                continue;
            }
            [$start, $end] = $this->windowFor($date);
            if ($now->betweenIncluded($start, $end)) {
                return true;
            }
        }

        return false;
    }

    public function progress(?Carbon $now = null): ?float
    {
        if (! $this->isLiveNow($now)) {
            return null;
        }
        $now ??= Carbon::now(static::stationTimezone());
        $stationDate = $now->copy()->setTimezone(static::stationTimezone());

        foreach ([0, -1] as $offset) {
            $date = $stationDate->copy()->addDays($offset);
            if (! $this->appliesOn($date)) {
                continue;
            }
            [$start, $end] = $this->windowFor($date);
            if ($now->betweenIncluded($start, $end)) {
                return $start->diffInSeconds($now) / max(1, $start->diffInSeconds($end));
            }
        }

        return null;
    }
}
