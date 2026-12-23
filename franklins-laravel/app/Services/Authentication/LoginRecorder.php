<?php

namespace App\Services\Authentication;

use App\Enums\LoginFailure;
use App\Enums\LoginMethod;
use App\Enums\LoginPortal;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Writes the login logs that admins see in the Admin Panel. It is given an email address and never a password, and a log
 * that can't be written is reported without stopping the sign-in.
 */
class LoginRecorder
{
    public function __construct(private readonly Request $request) {}

    public function succeeded(LoginPortal $portal, User $user, LoginMethod $method = LoginMethod::Password): void
    {
        $this->write($portal, $method, $user->email, fn () => $user);
    }

    /** $reason: when the caller knows it. Otherwise it follows from the account with this email. */
    public function failed(LoginPortal $portal, string $email, ?LoginFailure $reason = null): void
    {
        $this->write($portal, LoginMethod::Password, $email, fn () => User::where('email', $email)->first(), fn (?User $user) => $reason ?? match (true) {
            $user === null => LoginFailure::UnknownEmail,
            $portal === LoginPortal::Staff && ! $user->isStaff() => LoginFailure::NotStaff,
            default => LoginFailure::WrongPassword,
        });
    }

    /**
     * @param  callable(): ?User  $findUser
     * @param  (callable(?User): LoginFailure)|null  $failure
     */
    private function write(LoginPortal $portal, LoginMethod $method, string $email, callable $findUser, ?callable $failure = null): void
    {
        rescue(function () use ($portal, $method, $email, $findUser, $failure) {
            $user = $findUser();

            LoginLog::create([
                'user_id' => $user?->getKey(),
                'login_log_email' => $this->text($email, 255),
                'login_log_portal' => $portal,
                'login_log_method' => $method,
                'login_log_successful' => $failure === null,
                'login_log_failure' => $failure === null ? null : $failure($user),
                'login_log_ip' => $this->request->ip(),
                'login_log_user_agent' => $this->text((string) $this->request->userAgent(), 500) ?: null,
            ]);
        });
    }

    /** Cut to the column's length, without broken characters: a sender could use either to keep a row from being saved. */
    private function text(string $value, int $length): string
    {
        return mb_substr(mb_scrub($value, 'UTF-8'), 0, $length);
    }
}
