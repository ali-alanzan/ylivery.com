<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ApiResponse::error(__('Unauthenticated.'), 401);
            }

            return redirect()->route('dashboard.login');
        }

        $flatRoles = [];
        foreach ($roles as $role) {
            foreach (array_map('trim', explode(',', $role)) as $part) {
                if ($part !== '') {
                    $flatRoles[] = $part;
                }
            }
        }

        if ($flatRoles !== [] && ! in_array($user->role, $flatRoles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ApiResponse::error(__('Forbidden.'), 403);
            }

            abort(403);
        }

        return $next($request);
    }
}
