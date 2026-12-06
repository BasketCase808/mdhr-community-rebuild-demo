<?php

namespace App\Http\Controllers;

use App\Services\NowPlayingService;
use Illuminate\Http\JsonResponse;

class NowPlayingController extends Controller
{
    public function __invoke(NowPlayingService $nowPlaying): JsonResponse
    {
        return response()->json($nowPlaying->payload());
    }
}
