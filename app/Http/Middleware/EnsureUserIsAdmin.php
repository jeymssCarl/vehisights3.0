<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Viewer accounts have read-only access. Request administrator access to perform this action.',
                ], 403);
            }

            return to_route('dashboard')->withErrors([
                'authorization' => 'Viewer accounts have read-only access. Request administrator access to perform this action.',
            ]);
        }

        return $next($request);
    }
}
