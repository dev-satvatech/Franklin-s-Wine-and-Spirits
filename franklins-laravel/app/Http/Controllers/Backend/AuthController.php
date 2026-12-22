<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Auth\LoginRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('backend.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // New session ID after sign-in, so an old session ID can't be reused (session fixation).
        $request->session()->regenerate();

        Log::info('Admin Panel sign-in', ['user_id' => Auth::guard('admin')->id(), 'ip' => $request->ip()]);

        // Back to the Admin Panel page they asked for. The session may also remember a customer page; ignore that one.
        $intended = (string) $request->session()->pull('url.intended');

        return str_starts_with($intended, route('admin.home').'/')
            ? redirect()->to($intended)
            : redirect()->route('admin.dashboard');
    }

    /** Only the Admin Panel is signed out; a customer signed in on the same browser stays signed in. */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
