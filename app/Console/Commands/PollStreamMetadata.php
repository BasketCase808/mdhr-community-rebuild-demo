<?php

namespace App\Console\Commands;

use App\Events\NowPlayingUpdated;
use App\Models\Setting;
use App\Services\NowPlayingService;
use App\Services\StreamManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PollStreamMetadata extends Command
{
    protected $signature = 'radio:poll-metadata';

    protected $description = 'Poll the live stream for ICY metadata and broadcast now-playing updates via Reverb';

    public function handle(NowPlayingService $nowPlaying, StreamManager $streams): int
    {
        $url = $streams->liveUrl();
        if (! $url) {
            return self::SUCCESS;
        }

        // In self-hosted mode we read metadata from the Icecast status endpoint.
        if ($streams->mode() === StreamManager::MODE_SELFHOSTED) {
            $this->pollIcecastStatus($nowPlaying, $streams);
        } else {
            $this->pollIcyStream($nowPlaying, $url);
        }

        // Always refresh the cached payload and broadcast so clients stay in sync.
        $payload = $nowPlaying->payload();
        Cache::put('now_playing_payload', $payload, 120);
        broadcast(new NowPlayingUpdated($payload));

        return self::SUCCESS;
    }

    private function pollIcecastStatus(NowPlayingService $nowPlaying, StreamManager $streams): void
    {
        $statusUrl = $this->icecastStatusUrl($streams);
        if (! $statusUrl) {
            return;
        }

        try {
            $xml = @file_get_contents($statusUrl, false, stream_context_create(['http' => ['timeout' => 5]]));
            if (! $xml) {
                return;
            }

            $prev = $nowPlaying->liveMetadata();
            $title = null;
            $artist = null;

            if (preg_match('/<title>(.*?)<\/title>/s', $xml, $m)) {
                $full = trim(html_entity_decode($m[1]));
                if (str_contains($full, ' - ')) {
                    [$artist, $title] = explode(' - ', $full, 2);
                } else {
                    $title = $full;
                }
            }
            if (preg_match('/<server_name>(.*?)<\/server_name>/s', $xml, $m)) {
                // station name only; ignore
            }

            if ($title || $artist) {
                Cache::put('now_playing_meta', [
                    'title' => $title ?: ($prev['title'] ?? 'Move Da House'),
                    'artist' => $artist ?: ($prev['artist'] ?? 'Live'),
                    'artwork' => null,
                ], 300);
            }
        } catch (\Throwable $e) {
            Log::debug('icecast status poll failed: '.$e->getMessage());
        }
    }

    private function pollIcyStream(NowPlayingService $nowPlaying, string $url): void
    {
        // Parse ICY StreamTitle metadata via the metaint interval.
        $ctx = stream_context_create(['http' => ['timeout' => 6, 'header' => "Icy-MetaData: 1\r\n"]]);
        $fp = @fopen($url, 'rb', false, $ctx);
        if (! $fp) {
            return;
        }

        try {
            // Read enough bytes to find 'icy-metaint'.
            $headers = '';
            while (! feof($fp) && strlen($headers) < 8192) {
                $chunk = fread($fp, 512);
                if ($chunk === false) {
                    break;
                }
                $headers .= $chunk;
                if (stripos($headers, 'icy-metaint') !== false) {
                    break;
                }
            }

            if (! preg_match('/icy-metaint:\s*(\d+)/i', $headers, $m)) {
                return;
            }
            $interval = (int) $m[1];

            // Skip audio until metadata block.
            $remaining = $interval;
            while ($remaining > 0 && ! feof($fp)) {
                $read = fread($fp, min(8192, $remaining));
                if ($read === false || $read === '') {
                    break;
                }
                $remaining -= strlen($read);
            }
            if ($remaining > 0) {
                return;
            }

            $lenByte = fread($fp, 1);
            if ($lenByte === false || $lenByte === '') {
                return;
            }
            $blockLen = ord($lenByte) * 16;
            if ($blockLen <= 0) {
                return;
            }
            $block = fread($fp, $blockLen);
            if (! $block) {
                return;
            }

            $block = rtrim($block, "\0");
            if (preg_match('/StreamTitle='(.+?)';?$/', $block, $tm)) {
                $full = trim($tm[1], " \t\"'");
                $prev = $nowPlaying->liveMetadata();
                if ($full !== '' && $full !== ($prev['title'] ?? null)) {
                    if (str_contains($full, ' - ')) {
                        [$artist, $title] = explode(' - ', $full, 2);
                    } else {
                        $artist = $prev['artist'] ?? 'Live';
                        $title = $full;
                    }
                    Cache::put('now_playing_meta', [
                        'title' => $title,
                        'artist' => $artist,
                        'artwork' => null,
                    ], 300);
                }
            }
        } finally {
            fclose($fp);
        }
    }

    private function icecastStatusUrl(StreamManager $streams): ?string
    {
        $mount = Setting::get('selfhosted_mount', '/live');
        $base = rtrim((string) config('app.url'), '/');

        // Icecast admin/status endpoint on the same host.
        return $base.'/status-json.xsl?mount='.urlencode('/stream'.$mount);
    }
}
