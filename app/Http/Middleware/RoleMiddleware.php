<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!$request->user()) {
            return redirect()->route('login');
        }

        foreach ($roles as $role) {
            if ($request->user()->hasRole($role)) {
                return $next($request);
            }
        }

        if ($request->is('api/*')) { abort(403, 'Akses tidak diizinkan.'); }

        if ($request->user()->isOwner()) {
            return redirect()->route('owner.dashboard');
        }

        if ($request->user()->isStaff()) {
            return redirect()->route('staff.dashboard');
        }

        abort(403, 'Akses tidak diizinkan.');
    }
}
