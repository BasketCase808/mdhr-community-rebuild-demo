<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ChatSchedule extends Model
{
    protected $fillable = ['day_of_week', 'open_time', 'close_time', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * Is chat currently open per schedule rules?
     * day_of_week 7 acts as "every day".
     */
    public static function isOpenNow(?Carbon $now = null): bool
    {
        $now ??= Carbon::now(Schedule::stationTimezone());
        $dow = (int) $now->dayOfWeek;

        $rules = static::query()->where('is_active', true)->get();
        $matching = $rules->filter(fn ($r) => (int) $r->day_of_week === $dow || (int) $r->day_of_week === 7);

        if ($matching->isEmpty()) {
            return true; // no rules = always open
        }

        $hm = $now->format('H:i:s');
        foreach ($matching as $rule) {
            $open = substr((string) $rule->open_time, 0, 8);
            $close = substr((string) $rule->close_time, 0, 8);
            if ($close > $open) {
                if ($hm >= $open && $hm <= $close) {
                    return true;
                }
            } elseif ($hm >= $open || $hm <= $close) {
                // overnight window
                return true;
            }
        }

        return false;
    }
}
