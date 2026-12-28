<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\Authentication\CustomerSessions;
use App\Services\Authentication\PasswordUpdater;
use App\Services\Authentication\StaffResetLinks;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/**
 * What an admin can do to a customer's account. Who may do it is the "manage-customer" gate (AdminServiceProvider).
 * Every action writes a line to the Laravel log with who did it, never the password or the link.
 */
class CustomerAccounts
{
    public function __construct(
        private readonly CustomerSessions $sessions,
        private readonly PasswordUpdater $passwords,
        private readonly StaffResetLinks $links,
    ) {}

    /** Signs the customer out everywhere and cancels an open reset link. The email address is not confirmed by this. */
    public function setPassword(User $customer, string $password, User $staff): void
    {
        $this->passwords->update($customer, $password);

        $this->log('Customer password set', $customer, $staff);
    }

    public function resetLink(User $customer, User $staff): string
    {
        $link = $this->links->create($customer);
        $this->log('Customer password reset link copied', $customer, $staff);

        return $link;
    }

    /** @throws CustomerAccountException */
    public function emailResetLink(User $customer, User $staff): void
    {
        $status = $this->send($customer, fn () => Password::sendResetLink(['email' => $customer->email]), function () use ($customer) {
            // The link never arrived: let staff try again without waiting a minute.
            Password::broker()->deleteToken($customer);
        });

        if ($status !== Password::RESET_LINK_SENT) {
            throw new CustomerAccountException('A reset link was made less than a minute ago. Wait a minute and try again.');
        }
        $this->log('Customer password reset link emailed', $customer, $staff);
    }

    /** @throws CustomerAccountException */
    public function emailVerificationLink(User $customer, User $staff): void
    {
        if ($customer->hasVerifiedEmail()) {
            throw new CustomerAccountException('This email address is already verified.');
        }
        $this->send($customer, fn () => $customer->sendEmailVerificationNotification());
        $this->log('Customer verification link emailed', $customer, $staff);
    }

    /** A blocked account can't sign in, on the shop or in the Admin Panel, and is signed out everywhere. Its orders stay as they are. */
    public function block(User $customer, User $staff, ?string $note = null): void
    {
        if (! $customer->isBlocked()) {
            $customer->user_blocked_at = now();
            $customer->user_blocked_note = $note;
        }
        $customer->setRememberToken(Str::random(60)); // "Keep me signed in" stops working on every device
        $customer->save();
        $this->sessions->end($customer);
        $this->log('Customer blocked', $customer, $staff);
    }

    public function unblock(User $customer, User $staff): void
    {
        $customer->user_blocked_at = null;
        $customer->user_blocked_note = null;
        $customer->save();
        $this->log('Customer unblocked', $customer, $staff);
    }

    /** @throws CustomerAccountException when the mail server refuses the email or can't be reached */
    private function send(User $customer, Closure $send, ?Closure $failed = null): mixed
    {
        try {
            return $send();
        } catch (Throwable $e) {
            $failed && $failed();
            Log::error('Email to a customer failed', ['customer' => $customer->getKey(), 'error' => $e->getMessage()]);

            throw new CustomerAccountException('The email could not be sent. Check the email settings, or try again later.');
        }
    }

    private function log(string $what, User $customer, User $staff): void
    {
        Log::info($what, ['customer' => $customer->getKey(), 'staff' => $staff->getKey()]);
    }
}
