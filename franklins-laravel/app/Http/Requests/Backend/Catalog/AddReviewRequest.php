<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Models\User;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Adding a review a customer gave the store, for one or more products. "customer" is "account:12" for a customer with an
 * account, or "name:Mary Lopez" for a typed name.
 */
class AddReviewRequest extends SaveReviewRequest
{
    public const ACCOUNT = 'account:';

    private const NAME = 'name:';

    private const MAX_PRODUCTS = 20;

    private ?User $account = null;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_family_ids' => ['required', 'array', 'max:'.self::MAX_PRODUCTS],
            'product_family_ids.*' => ['bail', 'required', 'integer', 'distinct', Rule::exists('product_families', 'product_family_id')->where('product_family_status', ProductStatus::Published->value)],
            'customer' => ['bail', 'required', 'string', $this->checkCustomer(...)],
            ...$this->contentRules([ReviewStatus::Published, ReviewStatus::Hidden]),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'product_family_ids.required' => 'Choose at least one product.',
            'product_family_ids.max' => 'Choose at most '.self::MAX_PRODUCTS.' products.',
            'product_family_ids.*' => 'Choose products that are on the website, each once.',
            'customer.*' => 'Choose a customer or type a name.',
        ] + parent::messages();
    }

    /** The ID in "account:12", or null. */
    public static function accountId(string $customer): ?int
    {
        $id = Str::after($customer, self::ACCOUNT);

        return str_starts_with($customer, self::ACCOUNT) && ctype_digit($id) ? (int) $id : null;
    }

    public function account(): ?User
    {
        return $this->account;
    }

    /** The typed name, or null for a customer with an account. */
    public function customerName(): ?string
    {
        return $this->account ? null : $this->typedName($this->validated('customer'));
    }

    /** @return list<int> */
    public function productIds(): array
    {
        return array_values(array_map(intval(...), $this->validated('product_family_ids')));
    }

    private function checkCustomer(string $attribute, string $value, Closure $fail): void
    {
        if (str_starts_with($value, self::ACCOUNT)) {
            $this->account = User::query()->whereNotIn('user_role', User::STAFF_ROLES)->find(self::accountId($value));
            if ($this->account === null) {
                $fail('This customer’s account was not found.');
            }
        } elseif (! str_starts_with($value, self::NAME) || $this->typedName($value) === '') {
            $fail('Choose a customer or type a name.');
        } elseif (mb_strlen($this->typedName($value)) > self::MAX_NAME) {
            $fail('Keep the name under '.self::MAX_NAME.' characters.');
        }
    }

    private function typedName(string $value): string
    {
        return trim(substr($value, strlen(self::NAME)));
    }
}
