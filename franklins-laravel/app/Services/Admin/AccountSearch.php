<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\Catalog\SearchTerms;
use Illuminate\Database\Eloquent\Builder;

/** Finds accounts by email, phone in any format, or every word in the name. */
class AccountSearch
{
    /** @param  Builder<User>  $query */
    public static function apply(Builder $query, string $search): void
    {
        $like = fn (string $column) => "{$column} LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'";
        $digits = preg_match('/^[\d\s()+.-]+$/', $search) ? preg_replace('/\D/', '', $search) : '';
        // "1 615 555 0103" also finds a number saved without the country code.
        $digits = strlen($digits) === 11 && $digits[0] === '1' ? substr($digits, 1) : $digits;

        $query->where(function (Builder $q) use ($search, $digits, $like) {
            $q->whereRaw($like('email'), [SearchTerms::contains($search)]);

            if ($digits !== '') {
                // Customers type their number in their own way, so compare the digits only.
                $phone = array_reduce([' ', '(', ')', '-', '.'], fn (string $sql, string $mark) => "REPLACE({$sql}, '{$mark}', '')", 'user_phone');
                $q->orWhereRaw($like($phone), [SearchTerms::contains($digits)]);

                return;
            }

            $q->orWhere(function (Builder $name) use ($search, $like) {
                foreach (preg_split('/\s+/', $search) as $word) {
                    $name->where(fn (Builder $w) => $w
                        ->whereRaw($like('user_first_name'), [SearchTerms::contains($word)])
                        ->orWhereRaw($like('user_last_name'), [SearchTerms::contains($word)]));
                }
            });
        });
    }
}
