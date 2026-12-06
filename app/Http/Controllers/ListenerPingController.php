<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ListenerPingController extends Controller
{
    /**
     * Lightweight listener-presence ping. Stores session IDs in cache (5 min TTL)
     * and returns the approximate concurrent listener count.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $key = 'listeners:'.session()->getId();
        Cache::put($key, true, now()->addMinutes(5));

        $count = 0;
        // Count via cache tags isn't portable on all stores; iterate known keys is
        // impractical, so keep a counter-ish sorted set emulation via a JSON index.
        $indexKey = 'listeners:index';
        $index = Cache::get($indexKey, []);
        $index[session()->getId()] = now()->timestamp;
        // prune stale (>5min)
        $index = array_filter($index, fn ($ts) => $ts > now()->subMinutes(5)->timestamp);
        Cache::put($indexKey, $index, now()->addMinutes(10));

        return response()->json(['listeners' => count($index)]);
    }
}
