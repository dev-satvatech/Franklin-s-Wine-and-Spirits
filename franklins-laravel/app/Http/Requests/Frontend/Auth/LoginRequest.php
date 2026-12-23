<?php

namespace App\Http\Requests\Frontend\Auth;

use App\Enums\LoginFailure;
use App\Enums\LoginPortal;
use App\Models\User;
use App\Services\Authentication\LoginRecorder;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Failed sign-ins allowed per email and IP address before a pause. */
    public const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Signs the customer in, or throws a validation error. The message never says whether the
     * email has an account, and repeated failures are paused for a minute. A blocked customer (D061) is
     * told so only after the right password.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = ['email' => $this->loginEmail(), 'password' => $this->string('password')->toString()];

        $blocked = false;
        $mayEnter = function (User $user) use (&$blocked) {
            $blocked = $user->isBlocked();

            return ! $blocked;
        };

        if (! Auth::attemptWhen($credentials, $mayEnter, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 60);
            app(LoginRecorder::class)->failed($this->portal(), $this->loginEmail(), $blocked ? LoginFailure::Blocked : null);

            throw ValidationException::withMessages([
                'email' => $blocked
                    ? 'This account is blocked. Please contact the store.'
                    : 'The email or password is not right. Check them and try again.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        app(LoginRecorder::class)->succeeded($this->portal(), Auth::user());
    }

    /** The address as accounts store it. */
    protected function loginEmail(): string
    {
        return mb_strtolower(trim($this->string('email')));
    }

    /** Which sign-in page this is, for the login logs. */
    protected function portal(): LoginPortal
    {
        return LoginPortal::Website;
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));
        // Once a minute per email and IP address, so hammering a paused sign-in doesn't fill the login logs.
        RateLimiter::attempt('logged|'.$this->throttleKey(), 1, fn () => app(LoginRecorder::class)
            ->failed($this->portal(), $this->loginEmail(), LoginFailure::Paused), 60);

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Too many sign-in attempts. Try again in {$seconds} seconds.",
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
