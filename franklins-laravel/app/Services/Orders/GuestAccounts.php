<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\User;
use App\Notifications\FinishYourAccount;
use App\Services\Account\AddressBook;
use App\Services\Authentication\CustomerRegistrar;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

/**
 * The account behind a guest's order. Anyone can type anyone's email at checkout, so:
 *   - a new email gets an account with a password nobody knows; only the emailed link opens it
 *   - an account with a confirmed email gets the order, and nothing else about it changes
 *   - an account whose email isn't confirmed doesn't get the order until it is (claim())
 * The guest is never signed in, and the pages never say which of these happened: only the email does.
 */
class GuestAccounts
{
    public function __construct(
        private readonly CustomerRegistrar $registrar,
        private readonly AddressBook $addresses,
    ) {}

    /**
     * The account for this checkout email, created when there is none. Call it inside the order's transaction, so
     * an order that fails leaves no account behind.
     *
     * @param  array<string, mixed>  $data  CheckoutRequest::orderData()
     */
    public function findOrCreate(array $data): User
    {
        $user = User::where('email', $data['email'])->first();
        if ($user !== null) {
            return $user;
        }

        try {
            // Its own savepoint: two orders with the same new email at the same moment must not fail.
            $user = DB::transaction(fn () => $this->registrar->registerGuest($data));
        } catch (UniqueConstraintViolationException) {
            return User::where('email', $data['email'])->lockForUpdate()->firstOrFail();
        }

        if ($data['address'] !== null) {
            $this->addresses->saveFromCheckout($user, $data);
        }

        return $user;
    }

    /** Whether an order placed as a guest may go straight into this account. */
    public function mayHold(User $user): bool
    {
        return $user->wasRecentlyCreated || $user->hasVerifiedEmail();
    }

    /** Email the link that sets a password and confirms the email. Not more than once a minute per address. */
    public function sendFinishLink(User $user, Order $order): void
    {
        $broker = Password::broker();
        if ($user->hasVerifiedEmail() || $broker->getRepository()->recentlyCreatedToken($user)) {
            return;
        }

        $user->notify(new FinishYourAccount($broker->createToken($user), (int) $order->order_number));
    }

    /** Once an email is confirmed, orders placed as a guest with that email join the account. */
    public function claim(User $user): void
    {
        Order::whereNull('user_id')
            ->whereRaw('LOWER(order_email) = ?', [mb_strtolower($user->email)])
            ->update(['user_id' => $user->getKey()]);
    }
}
