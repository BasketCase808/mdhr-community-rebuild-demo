<?php

namespace App\Services;

use App\Models\Setting;

class StreamManager
{
    public const MODE_EXTERNAL = 'external';
    public const MODE_SELFHOSTED = 'selfhosted';

    public function mode(): string
    {
        return Setting::get('stream_mode', self::MODE_EXTERNAL);
    }

    /**
     * The public-facing live stream URL listeners should play.
     * In self-hosted mode this is the Icecast mount on this domain.
     */
    public function liveUrl(): ?string
    {
        if ($this->mode() === self::MODE_SELFHOSTED) {
            $mount = Setting::get('selfhosted_mount', '/live');
            $base = rtrim((string) config('app.url'), '/');

            return $base.'/stream'.$mount;
        }

        return Setting::get('external_stream_url') ?: null;
    }

    /**
     * URL used by the browser player. External streams are routed through the
     * CORS-safe proxy so the Web Audio AnalyserNode isn't tainted.
     */
    public function playerUrl(): ?string
    {
        $url = $this->liveUrl();
        if (! $url) {
            return null;
        }

        if ($this->mode() === self::MODE_EXTERNAL && str_starts_with($url, 'http')) {
            return route('stream.proxy', ['url' => $url]);
        }

        return $url;
    }

    public function kickSlug(): ?string
    {
        return Setting::get('kick_slug') ?: null;
    }

    public function kickEnabled(): bool
    {
        return (bool) Setting::get('kick_enabled', true) && (bool) $this->kickSlug();
    }

    public function kickChannelUrl(): ?string
    {
        $slug = $this->kickSlug();

        return $slug ? "https://player.kick.com/{$slug}" : null;
    }

    public function chatEnabled(): bool
    {
        return (bool) Setting::get('chat_enabled', true)
            && ! (bool) Setting::get('chat_killswitch', false);
    }

    public function stationName(): string
    {
        return Setting::get('station_name', 'Move Da House');
    }

    public function defaultVisualizer(): string
    {
        return Setting::get('default_visualizer', 'spectrum');
    }

    public function timezone(): string
    {
        return Setting::get('station_timezone', 'America/New_York');
    }
}
