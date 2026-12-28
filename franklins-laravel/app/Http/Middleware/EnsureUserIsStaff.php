<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs after auth:admin on every Admin Panel page. Checks the role again on each request, so someone whose staff
 * role is taken away, or who is blocked, is signed out of the Admin Panel at their next click.
 */
class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');

        if (! $guard->user()?->isStaff() || $guard->user()->isBlocked()) {
            $guard->logout();
            $request->session()->regenerate();

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
