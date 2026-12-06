<?php

namespace Database\Seeders;

use App\Models\ChatSchedule;
use App\Models\DjProfile;
use App\Models\LegacyRedirect;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Default settings ----
        $defaults = [
            'station_name' => 'Move Da House',
            'station_timezone' => 'Europe/London',
            'stream_mode' => 'external',
            'external_stream_url' => 'https://listen.internetradio.com/',
            'selfhosted_mount' => '/live',
            'kick_slug' => '',
            'kick_enabled' => true,
            'chat_enabled' => true,
            'chat_killswitch' => false,
            'default_visualizer' => 'spectrum',
        ];
        foreach ($defaults as $key => $value) {
            Setting::put($key, $value, str_starts_with($key, 'stream') || str_contains($key, 'kick') || str_contains($key, 'chat') ? 'stream' : (in_array($key, ['default_visualizer']) ? 'player' : 'general'));
        }

        // ---- Staff users ----
        $admin = User::firstOrCreate(['email' => 'admin@movedahouse.com'], [
            'name' => 'MDH Admin',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $user = User::firstOrCreate(['email' => 'user@movedahouse.com'], [
            'name' => 'MDH User',
            'password' => Hash::make('password'),
            'role' => 'user',
        ]);

        // ---- Sample DJs ----
        $djs = collect(['DJ Andy Foster', 'DJ Dream', 'Luke H', 'Justin F'])->map(function ($name) use ($admin) {
            return DjProfile::firstOrCreate(['slug' => \Illuminate\Support\Str::slug($name)], [
                'user_id' => null,
                'stage_name' => $name,
                'bio' => "{$name} — resident selector for Move Da House, digging deep house and techno.",
                'genres' => ['House', 'Techno'],
                'socials_json' => ['instagram' => 'https://instagram.com/'.\Illuminate\Support\Str::slug($name)],
                'is_featured' => false,
            ]);
        });

        // Link one DJ to a portal account
        $djUser = User::firstOrCreate(['email' => 'dj@movedahouse.com'], [
            'name' => 'DJ Andy Foster',
            'password' => Hash::make('password'),
            'role' => 'dj',
        ]);
        $djs[0]->update(['user_id' => $djUser->id, 'is_featured' => true]);

        // ---- Sample weekly schedule (Fri/Sat warehouse slots) ----
        $slots = [
            ['DJ Andy Foster', 'Warehouse Warmup', 5, '21:00', '23:00'],
            ['DJ Andy Foster', 'Peak Time Takeover', 6, '22:00', '02:00'],
            ['DJ Dream', 'Peak Time Takeover', 6, '02:00', '06:00'],
            ['Luke H', 'Sunday Service', 0, '18:00', '22:00'],
            ['Justin F', 'Slow Burner', 4, '23:00', '03:00'],
        ];
        foreach ($slots as [$djName, $title, $dow, $start, $end]) {
            $dj = $djs->firstWhere('stage_name', $djName);
            Schedule::firstOrCreate(
                ['show_title' => $title, 'day_of_week' => $dow, 'start_time' => $start.':00'],
                ['dj_profile_id' => $dj?->id, 'end_time' => $end.':00', 'is_autodj' => false]
            );
        }

        // AutoDJ overnight fallback
        Schedule::firstOrCreate(
            ['show_title' => 'AutoDJ — Overnight', 'day_of_week' => 1, 'start_time' => '06:00:00'],
            ['dj_profile_id' => null, 'end_time' => '18:00:00', 'is_autodj' => true]
        );

        // ---- Chat hours: open daily 16:00–06:00 ----
        ChatSchedule::firstOrCreate(
            ['day_of_week' => 7, 'open_time' => '16:00:00'],
            ['close_time' => '06:00:00', 'is_active' => true]
        );

        // ---- Legacy redirects ----
        $redirects = [
            ['/schedules.php', '/schedules'],
            ['/schedule.php', '/schedules'],
            ['/djs.php', '/djs'],
            ['/dj.php', '/djs'],
            ['/podcasts.php', '/recorded-shows'],
            ['/podcast.php', '/recorded-shows'],
            ['/recorded-shows.php', '/recorded-shows'],
            ['/chatroom.php', '/chat'],
            ['/chat.php', '/chat'],
            ['/index.html', '/'],
            ['/home.html', '/'],
        ];
        foreach ($redirects as [$old, $new]) {
            LegacyRedirect::firstOrCreate(['old_path' => $old], ['new_path' => $new, 'status_code' => 301]);
        }
    }
}
