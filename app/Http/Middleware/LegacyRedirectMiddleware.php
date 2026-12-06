<?php

namespace App\Http\Middleware;

use App\Models\LegacyRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LegacyRedirectMiddleware
{
    /**
     * Catch legacy .php/.html/unknown paths and 301 them via legacy_redirects.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            $path = '/'.ltrim($request->path(), '/');
            if ($path === '/') {
                return $next($request);
            }

            // Strip .php/.html suffix variants when matching.
            $candidates = array_unique([
                $path,
                preg_replace('/\.(php|html?)$/i', '', $path) ?: $path,
                rtrim($path, '/'),
            ]);

            $redirect = LegacyRedirect::query()
                ->whereIn('old_path', $candidates)
                ->first();

            if ($redirect) {
                $query = $request->getQueryString();
                $target = $redirect->new_path.($query ? '?'.$query : '');

                return redirect($target, $redirect->status_code ?: 301);
            }
        }

        return $next($request);
    }
}
