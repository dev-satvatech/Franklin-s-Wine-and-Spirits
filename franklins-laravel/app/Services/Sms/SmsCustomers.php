<?php

namespace App\Services\Sms;

use App\Models\SmsSubscriber;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Which SMS subscribers are customers: a customer account with the same mobile number. Looked up when it is needed, so it
 * also follows accounts made, and numbers changed, after the sign-up. For the Admin Panel only: the public form must not
 * tell whether a number has an account.
 */
class SmsCustomers
{
    /** The last ten digits of a number saved as "+16155550100", to compare with TEN_DIGITS. */
    private const SUBSCRIBER_DIGITS = 'SUBSTR(sms_subscriber_phone, 3)';

    /** @param  Builder<SmsSubscriber>  $query */
    public function filter(Builder $query, bool $customers): void
    {
        [$digits, $accounts] = $this->accounts();

        // Only US numbers: ten digits of another country's number could look like one.
        $matches = fn (Builder $q) => $q->where('sms_subscriber_phone', 'like', '+1%')
            ->whereIn($q->raw(self::SUBSCRIBER_DIGITS), $accounts->selectRaw("SUBSTR({$digits}, -10)"));

        $customers ? $query->where($matches) : $query->whereNot($matches);
    }

    /**
     * @param  iterable<string>  $phones  "+16155550100"
     * @return Collection<string, Collection<int, User>> the accounts by phone number; usually one each
     */
    public function matching(iterable $phones): Collection
    {
        $wanted = collect($phones)->filter(fn (string $phone) => str_starts_with($phone, '+1'))->map(fn (string $phone) => substr($phone, 2))->unique()->values();
        if ($wanted->isEmpty()) {
            return collect();
        }
        [$digits, $accounts] = $this->accounts();

        return $accounts->select('users.*')->selectRaw("SUBSTR({$digits}, -10) as phone_digits")
            ->whereIn($accounts->raw("SUBSTR({$digits}, -10)"), $wanted)
            ->orderBy('id')->get()->toBase()
            ->groupBy(fn (User $user) => '+1'.$user->getAttribute('phone_digits'));
    }

    /**
     * Customer accounts with a US number. Customers type it in their own way, so only the digits count.
     *
     * @return array{0: string, 1: Builder<User>} the SQL for a number's digits, and the query
     */
    private function accounts(): array
    {
        $digits = array_reduce([' ', '(', ')', '-', '.', '+'], fn (string $sql, string $mark) => "REPLACE({$sql}, '{$mark}', '')", 'user_phone');

        return [$digits, User::query()->whereNotIn('user_role', User::STAFF_ROLES)->whereNotNull('user_phone')
            ->whereRaw("(LENGTH({$digits}) = 10 OR (LENGTH({$digits}) = 11 AND {$digits} LIKE '1%'))")];
    }
}
