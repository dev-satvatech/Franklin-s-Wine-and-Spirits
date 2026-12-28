<?php

namespace App\Http\Requests\Backend\Auth;

use App\Enums\LoginFailure;
use App\Enums\LoginPortal;
use App\Http\Requests\Frontend\Auth\LoginRequest as CustomerLoginRequest;
use App\Models\User;
use App\Services\Authentication\LoginRecorder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Admin Panel sign-in: the customer sign-in's rules and pause after 5 wrong tries, for staff accounts only. */
class LoginRequest extends CustomerLoginRequest
{
    /**
     * Signs the staff member in, or throws a validation error. A customer's correct password gets the same message as a
     * wrong one, so the page never says which accounts exist or are staff. Blocked staff are told so only after the right password.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'email' => $this->loginEmail(),
            'password' => $this->string('password')->toString(),
            'staff' => fn (Builder $query) => $query->staff(),
        ];

        $blocked = false;
        $mayEnter = function (User $user) use (&$blocked) {
            $blocked = $user->isBlocked();

            return ! $blocked;
        };

        if (! Auth::guard('admin')->attemptWhen($credentials, $mayEnter, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 60);
            app(LoginRecorder::class)->failed($this->portal(), $this->loginEmail(), $blocked ? LoginFailure::Blocked : null);

            throw ValidationException::withMessages([
                'email' => $blocked ? 'This account is blocked. Please contact a Super Admin.' : 'The email or password is incorrect.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        app(LoginRecorder::class)->succeeded($this->portal(), Auth::guard('admin')->user());
    }

    protected function portal(): LoginPortal
    {
        return LoginPortal::Staff;
    }

    /** Counted apart from the customer sign-in. */
    public function throttleKey(): string
    {
        return 'admin|'.parent::throttleKey();
    }
}
