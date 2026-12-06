<?php

namespace App\Http\Controllers;

use App\Models\StreamCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class StreamAuthController extends Controller
{
    /**
     * Called by Liquidsoap's dj-auth.sh bridge to validate DJ source credentials.
     * Deliberately minimal response — no user enumeration.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $ip = $request->ip() ?? 'unknown';
        $key = 'dj-auth:'.$ip;
        if (RateLimiter::tooManyAttempts($key, 30)) {
            return response()->json(['valid' => false], 429);
        }
        RateLimiter::hit($key, 60);

        $data = $request->validate([
            'username' => 'required|string|max:100',
            'password' => 'required|string|max:200',
        ]);

        $credential = StreamCredential::where('username', $data['username'])
            ->where('is_active', true)
            ->first();

        $valid = $credential && $credential->checkPassword($data['password']);

        return response()->json(['valid' => (bool) $valid]);
    }
}
