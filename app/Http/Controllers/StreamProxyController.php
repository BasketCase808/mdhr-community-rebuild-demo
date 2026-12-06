<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamProxyController extends Controller
{
    /**
     * CORS-safe proxy for external radio streams so the browser's
     * Web Audio AnalyserNode is not tainted by cross-origin audio.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        $url = $request->query('url');

        // Only proxy URLs that are allow-listed: the configured external stream
        // or the legacy internet-radio.com mountpoint format.
        $allowed = collect([
            Setting::get('external_stream_url'),
            'https://listen.internetradio.com/',
            'http://listen.internetradio.com/',
        ])->filter();

        $ok = $url && $allowed->contains(fn ($a) => str_starts_with($url, $a));

        abort_unless($ok, 403, 'Stream URL not permitted.');

        $ctx = stream_context_create([
            'http' => [
                'timeout' => 15,
                'header' => "Icy-MetaData: 1\r\nUser-Agent: MDH-Radio/1.0\r\n",
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);

        $fp = @fopen($url, 'rb', false, $ctx);
        abort_unless($fp, 502, 'Upstream stream unavailable.');

        return response()->stream(function () use ($fp) {
            try {
                while (! feof($fp)) {
                    $chunk = fread($fp, 8192);
                    if ($chunk === false) {
                        break;
                    }
                    echo $chunk;
                    if (ob_get_level()) {
                        ob_flush();
                    }
                    flush();
                    // Allow the process to be killed cleanly on client disconnect.
                    if (connection_aborted()) {
                        break;
                    }
                }
            } finally {
                fclose($fp);
            }
        }, 200, [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, OPTIONS',
            'Access-Control-Allow-Headers' => '*',
            'Access-Control-Expose-Headers' => '*',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
