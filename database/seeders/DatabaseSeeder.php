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

        // ---- DJs (from movedahouse.com/djs-and-schedule) ----
        // [stage_name, bio, genres, socials, featured]
        $djData = [
            ['DJ Andy Foster', 'Sound & Light Experience — Saturdays 8pm–10pm U.K. Resident selector digging deep house and techno.', ['House', 'Techno', 'Deep House'], ['mixcloud' => 'https://www.mixcloud.com/matthew-harris6/', 'site' => 'https://www.house-mixes.com/profile/dj%20andy%20foster']],
            ['DJ Dream', 'Deep, Dark & Moody Show — Saturdays 10pm–Late U.K.', ['Deep House', 'Tech House', 'Minimal'], ['site' => 'https://www.house-mixes.com/MoveDaHouse']],
            ['Luke H', 'Underground Evolution — Saturdays 10pm–12am U.K (alternating).', ['Underground House', 'Tech House'], ['mixcloud' => 'https://www.mixcloud.com/lukehamill311/']],
            ['Justin F', 'Deepology Deep Sessions — Fridays 8pm–10pm EDT / Saturdays 10pm–12am U.K (alternating).', ['Deep House', 'Deep Tech'], ['hearthis' => 'https://hearthis.at/deepology/']],
            ['DJ Booth', 'Aqua Lung House Show — Saturdays 4pm–6pm U.K.', ['House', 'Disco Edits'], ['mixcloud' => 'https://www.mixcloud.com/matthew-harris6/']],
            ['Dave EJ', 'Saturday Sessions — Saturdays 12pm–3pm U.K.', ['House', 'Garage'], ['mixcloud' => 'https://www.mixcloud.com/Latter/']],
            ['DJ TuneMan', 'Eat, Sleep, Beats, Repeat — Saturdays 6pm–8pm U.K.', ['House', 'Disco'], ['hearthis' => 'https://hearthis.at/tunemanofficial/']],
            ['Mark Allen', 'Crate Digger Radio Show — Wednesdays 10pm–12am U.K.', ['Techno', 'House'], ['soundcloud' => 'https://soundcloud.com/markallen-1/tracks']],
            ['Scott Waterman', 'Retuned Radio Show — currently paused.', ['House', 'Nu Disco'], ['mixcloud' => 'https://www.mixcloud.com/scottwaterman/']],
            ['DJ GrooveTek', 'Mind The Gap Radio Show — currently paused.', ['Tech House', 'Techno'], ['site' => 'https://www.house-mixes.com/DJ-GrooveTek']],
        ];

        $djs = collect($djData)->map(function (array $d) {
            [$name, $bio, $genres, $socials] = $d;
            $profile = DjProfile::firstOrCreate(['slug' => \Illuminate\Support\Str::slug($name)], [
                'user_id' => null,
                'stage_name' => $name,
                'bio' => $bio,
                'genres' => $genres,
                'socials_json' => $socials,
                'is_featured' => false,
            ]);
            // Refresh public info on reseed without touching account links.
            $profile->update([
                'bio' => $bio,
                'genres' => $genres,
                'socials_json' => $socials,
            ]);

            return $profile;
        });

        // Test DJ portal login
        $testDjUser = User::firstOrCreate(['email' => 'djtest@movedahouse.com'], [
            'name' => 'Test DJ Selector',
            'password' => Hash::make('password'),
            'role' => 'djuser',
        ]);
        $testProfile = DjProfile::firstOrCreate(['slug' => 'test-dj-selector'], [
            'user_id' => $testDjUser->id,
            'stage_name' => 'Test DJ Selector',
            'bio' => 'Demo DJ account for testing the DJ Dashboard (bookings, reminders, mixes).',
            'genres' => ['House', 'Techno'],
            'is_featured' => false,
        ]);
        $testProfile->update(['user_id' => $testDjUser->id]);
        $djs->push($testProfile);

        // Link the main DJ account to a portal profile
        $djUser = User::firstOrCreate(['email' => 'dj@movedahouse.com'], [
            'name' => 'DJ Andy Foster',
            'password' => Hash::make('password'),
            'role' => 'djuser',
        ]);
        $djs->firstWhere('slug', 'dj-andy-foster')?->update([
            'user_id' => $djUser->id,
            'is_featured' => true,
        ]);

        // ---- Weekly schedule (times as listed on movedahouse.com, station tz = Europe/London) ----
        // [profile slug, show_title, day_of_week (0=Sun), start, end]
        $slots = [
            ['dj-dream', 'Deep, Dark & Moody Show', 6, '22:00', '02:00'],
            ['justin-f', 'Deepology Deep Sessions', 5, '20:00', '22:00'],
            ['justin-f', 'Deepology Deep Sessions', 6, '22:00', '00:00'],
            ['luke-h', 'Underground Evolution', 6, '22:00', '00:00'],
            ['dj-booth', 'Aqua Lung House Show', 6, '16:00', '18:00'],
            ['dave-ej', 'Saturday Sessions', 6, '12:00', '15:00'],
            ['dj-tuneman', 'Eat, Sleep, Beats, Repeat', 6, '18:00', '20:00'],
            ['dj-andy-foster', 'Sound & Light Experience', 6, '20:00', '22:00'],
            ['mark-allen', 'Crate Digger Radio Show', 3, '22:00', '00:00'],
            ['test-dj-selector', 'Test Selector Session', 4, '21:00', '23:00'],
        ];
        foreach ($slots as [$slug, $title, $dow, $start, $end]) {
            $dj = $djs->firstWhere('slug', $slug);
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
