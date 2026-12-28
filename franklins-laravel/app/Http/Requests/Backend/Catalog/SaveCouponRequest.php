<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\ProductItem;
use App\Rules\RichTextMax;
use App\Services\Coupons\CouponCalculator;
use App\Services\Settings\StoreSettings;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCouponRequest extends CatalogRequest
{
    /** Each list of the coupon is one comma-separated column of this many characters. */
    private const LIST_LENGTH = 1000;

    private const MONEY = ['numeric', 'decimal:0,2', 'min:0', 'max:999999.99'];

    private const COUNT = ['required', 'integer', 'min:0', 'max:1000000'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $coupon = $this->coupon();
        $status = $coupon->coupon_status ?? CouponStatus::Active;
        $expiry = $coupon->coupon_expiry_date?->toDateString();

        return [
            'coupon_code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/', $this->isNewCode(...)],
            'coupon_description' => ['bail', 'nullable', 'string', 'max:20000', new RichTextMax(500)],
            'coupon_status' => ['required', Rule::in([CouponStatus::Active->value, $status->whenOff()->value])],
            'coupon_discount_type' => ['required', Rule::enum(CouponDiscountType::class)],
            'coupon_amount' => ['required', ...self::MONEY],
            'coupon_allow_free_delivery' => ['required', 'boolean'],
            // A date that has passed can stay, so an old coupon can still be edited.
            'coupon_expiry_date' => ['nullable', 'date_format:Y-m-d', ...($expiry !== null && $this->input('coupon_expiry_date') === $expiry ? [] : ['after_or_equal:'.now(StoreSettings::timezone())->toDateString()])],
            'coupon_minimum_spend' => ['required', ...self::MONEY],
            'coupon_maximum_spend' => ['nullable', ...self::MONEY],
            'coupon_individual_use' => ['required', 'boolean'],
            'coupon_usage_limit' => self::COUNT,
            'coupon_usage_per_user' => self::COUNT,
            'coupon_usage_limit_product' => self::COUNT,
            'coupon_products' => ['present', 'array'],
            'coupon_products.*' => ['string', 'distinct'],
            'coupon_exclude_products' => ['present', 'array'],
            'coupon_exclude_products.*' => ['string', 'distinct'],
            'coupon_product_type' => ['present', 'array'],
            'coupon_product_type.*' => ['string', 'distinct'],
            'coupon_exclude_product_type' => ['present', 'array'],
            'coupon_exclude_product_type.*' => ['string', 'distinct'],
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $amount = (float) $this->input('coupon_amount');
            $minimum = (float) $this->input('coupon_minimum_spend');
            $total = (int) $this->input('coupon_usage_limit');
            $fail = fn (string $field, string $message) => $validator->errors()->add($field, $message);

            if ($amount > 100 && (int) $this->input('coupon_discount_type') === CouponDiscountType::Percentage->value) {
                $fail('coupon_amount', 'A percentage can be at most 100.');
            }
            if ($amount <= 0 && ! $this->boolean('coupon_allow_free_delivery')) {
                $fail('coupon_amount', 'Enter a discount above 0, or switch on free delivery.');
            }
            if ($this->filled('coupon_maximum_spend') && (float) $this->input('coupon_maximum_spend') < max($minimum, 0.01)) {
                $fail('coupon_maximum_spend', 'The maximum order must be at least the minimum order. Leave it empty for no maximum.');
            }
            if ($total > 0 && (int) $this->input('coupon_usage_per_user') > $total) {
                $fail('coupon_usage_per_user', 'This can’t be more than the total number of uses.');
            }
            $this->checkLists($fail);
        }];
    }

    /** The fields as the table stores them. @return array<string, mixed> */
    public function fields(): array
    {
        $fields = $this->validated();
        foreach (['coupon_products', 'coupon_exclude_products', 'coupon_product_type', 'coupon_exclude_product_type'] as $list) {
            $fields[$list] = implode(',', $fields[$list]) ?: null;
        }

        return $fields;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $changes = [];
        // A list with nothing chosen, and an empty number that means 0, are not in the form's answer.
        foreach (['coupon_products', 'coupon_exclude_products', 'coupon_product_type', 'coupon_exclude_product_type'] as $list) {
            $changes[$list] = $this->input($list) ?? [];
        }
        foreach (['coupon_amount', 'coupon_minimum_spend', 'coupon_usage_limit', 'coupon_usage_per_user', 'coupon_usage_limit_product'] as $number) {
            $changes[$number] = $this->input($number) ?? 0;
        }
        if (is_string($this->input('coupon_code'))) {
            $changes['coupon_code'] = CouponCalculator::normalize($this->input('coupon_code'));
        }
        $this->merge($changes);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'coupon_code.regex' => 'Use letters, numbers, hyphens and underscores, without spaces, such as SUMMER-10.',
            'coupon_expiry_date.after_or_equal' => 'Choose today or a later day.',
        ] + parent::messages();
    }

    private function coupon(): Coupon
    {
        return $this->route('coupon') ?? new Coupon;
    }

    /** The cart finds a code whatever its capitals, so "Save10" and "SAVE10" are the same code. */
    private function isNewCode(string $attribute, mixed $value, Closure $fail): void
    {
        if (Coupon::whereRaw('UPPER(coupon_code) = ?', [$value])->whereKeyNot($this->coupon()->getKey() ?? 0)->exists()) {
            $fail('Another coupon already has this code.');
        }
    }

    /** @param  Closure(string, string): mixed  $fail */
    private function checkLists(Closure $fail): void
    {
        $coupon = $this->coupon();
        $pairs = [
            ['coupon_products', 'coupon_exclude_products', [...$coupon->productList(), ...$coupon->excludedProductList()], 'product',
                fn (array $ids) => ProductItem::whereIn('product_item_id', array_filter($ids, ctype_digit(...)))->pluck('product_item_id')],
            ['coupon_product_type', 'coupon_exclude_product_type', [...$coupon->productTypeList(), ...$coupon->excludedProductTypeList()], 'department',
                fn (array $keys) => Department::whereIn('department_key', $keys)->pluck('department_key')],
        ];

        foreach ($pairs as [$only, $except, $had, $noun, $find]) {
            $lists = [$only => $this->input($only), $except => $this->input($except)];
            // One that was deleted since can stay on the coupon.
            $new = array_values(array_diff([...$lists[$only], ...$lists[$except]], $had));
            $known = $new === [] ? [] : $find($new)->map(strval(...))->all();
            foreach ($lists as $field => $values) {
                if (array_diff($values, $had, $known) !== []) {
                    $fail($field, "One of these {$noun}s doesn’t exist any more. Choose again.");
                } elseif (strlen(implode(',', $values)) > self::LIST_LENGTH) {
                    $fail($field, "That is too many {$noun}s for one coupon.".($noun === 'product' ? ' Choose their department instead.' : ''));
                }
            }
            if (array_intersect($lists[$only], $lists[$except]) !== []) {
                $fail($except, "A {$noun} can’t be in both lists.");
            }
        }
    }
}
