<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\Account\CustomerProfile;
use App\Services\Authentication\PasswordUpdater;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

/** Changes staff make to the details and password of someone else's account. Who may change whose is mayEdit(), the "edit-user" gate. */
class UserEditor
{
    public function __construct(
        private readonly CustomerProfile $profile,
        private readonly CustomerAccounts $accounts,
        private readonly PasswordUpdater $passwords,
    ) {}

    /**
     * Nobody changes the account of someone who may do more than they may: with a new password, or another email address
     * and a reset link, they could sign in as that person. Their own details are on My Profile.
     */
    public static function mayEdit(User $staff, User $person): bool
    {
        return $staff->can('users.edit') && ! $staff->is($person) && self::refusal($staff, $person) === null;
    }

    /** Only a Super Admin blocks and unblocks from the Users pages, staff included, and never their own account: so one always stays. */
    public static function mayBlock(User $staff, User $person): bool
    {
        return $staff->isSuperAdmin() && ! $staff->is($person);
    }

    /** Why someone who may edit users can't change this account, or null. */
    public static function refusal(User $staff, User $person): ?string
    {
        return match (true) {
            $staff->isSuperAdmin() => null,
            $person->isSuperAdmin() => 'Only a Super Admin can change the details of a Super Admin.',
            ! $person->getAllPermissions()->every(fn ($permission) => $staff->can($permission->name)) => 'This person may do more than you may, so you can’t change their details.',
            default => null,
        };
    }

    /**
     * A new email address has to be confirmed again, with the link that is sent to it. A password reset link sent to the old
     * one stops working.
     *
     * @param  array{first_name: string, last_name: string, phone: string|null, dob: Carbon|null, email: string}  $data
     * @return string what to tell the person who saved it
     */
    public function update(User $person, array $data, User $staff): string
    {
        $newEmail = mb_strtolower($person->email) !== $data['email'];

        DB::transaction(function () use ($person, $data, $newEmail) {
            if ($newEmail) {
                Password::broker()->deleteToken($person);
                $person->email = $data['email'];
                $person->email_verified_at = null;
            }
            $this->profile->update($person, $data);
        });

        // Which fields, not what is in them.
        $fields = array_values(array_diff(array_keys($person->getChanges()), ['updated_at']));
        if ($fields !== []) {
            Log::info('User details changed', ['user' => $person->getKey(), 'fields' => $fields, 'by_user_id' => $staff->getKey()]);
        }
        if (! $newEmail) {
            return 'The details are saved';
        }

        try {
            $this->accounts->emailVerificationLink($person, $staff);
        } catch (CustomerAccountException) {
            return 'The details are saved, but the confirmation email could not be sent. Check the email settings.';
        }

        return "The details are saved. A confirmation link was sent to {$person->email}";
    }

    /** Signs the person out everywhere and cancels an open reset link. */
    public function setPassword(User $person, string $password, User $staff): void
    {
        $this->passwords->update($person, $password);
        Log::info('User password reset', ['user' => $person->getKey(), 'by_user_id' => $staff->getKey()]);
    }
}
