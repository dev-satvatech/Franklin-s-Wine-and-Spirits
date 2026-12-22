<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** ?to=checkout (the checkout's sign-in link without JavaScript) comes back to checkout afterwards. */
    public function create(Request $request): View
    {
        if ($request->query('to') === 'checkout') {
            $request->session()->put('url.intended', route('checkout'));
        }

        return view('frontend.auth.login');
    }

    /** JSON for the sign-in box on the checkout page (order.js), a redirect for the sign-in page. */
    public function store(LoginRequest $request): JsonResponse|RedirectResponse
    {
        $request->authenticate();

        // New session ID after sign-in, so an old session ID can't be reused (session fixation).
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'You are signed in.']);
        }

        return redirect()->intended(route('account'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
