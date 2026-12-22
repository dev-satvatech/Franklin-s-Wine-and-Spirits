<?php

namespace App\Services\Products;

use App\Enums\ContentSource;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * The one way to change website product content, so the ownership rules (CLAUDE.md §9 and §10) hold
 * everywhere: the future admin, importers and third-party enrichment.
 *
 * - Only PIM-owned fields can be changed. Anything else (price, stock, barcodes, POS fields, keys)
 *   throws ProtectedFieldException.
 * - Staff edits win. On product items, every field staff change is added to locked_fields.
 * - Enrichment (third-party catalogue data) only fills descriptive fields that are empty and not
 *   locked. It never overwrites approved content and never publishes or hides a product.
 */
class ProductContentService
{
    /** Family fields enrichment may fill when empty. */
    public const ENRICHABLE_FAMILY_FIELDS = [
        'product_family_description',
        'product_family_tasting_notes',
        'product_family_meta_title',
        'product_family_meta_description',
    ];

    /** Item fields enrichment may fill when empty and not locked. */
    public const ENRICHABLE_ITEM_FIELDS = [
        'product_item_web_title',
        'product_item_volume',
        'product_item_volume_unit',
        'product_item_single_volume',
        'product_item_single_volume_unit',
        'product_item_container',
        'product_item_abv',
        'product_item_ibu',
        'product_item_thc_mg',
        'product_item_country',
        'product_item_state',
        'product_item_region',
        'product_item_varietal',
        'product_item_style',
        'product_item_origin',
        'product_item_brewery',
        'product_item_subtype',
        'product_item_age_years',
    ];

    /** @param  array<string, mixed>  $changes */
    public function updateFamily(ProductFamily $family, array $changes, ContentSource $source): ContentChangeResult
    {
        return $this->apply(
            $family,
            $changes,
            $source,
            ProductContentRules::family($family),
            self::ENRICHABLE_FAMILY_FIELDS,
            locked: [],
        );
    }

    /** @param  array<string, mixed>  $changes */
    public function updateItem(ProductItem $item, array $changes, ContentSource $source): ContentChangeResult
    {
        return $this->apply(
            $item,
            $changes,
            $source,
            ProductContentRules::item(),
            self::ENRICHABLE_ITEM_FIELDS,
            locked: $item->product_item_locked_fields ?? [],
        );
    }

    /**
     * Lets enrichment fill these item fields again (staff decision).
     *
     * @param  list<string>  $fields
     */
    public function unlock(ProductItem $item, array $fields): void
    {
        $item->product_item_locked_fields = array_values(array_diff($item->product_item_locked_fields ?? [], $fields)) ?: null;
        $item->save();
    }

    /**
     * @param  array<string, mixed>  $changes
     * @param  array<string, mixed>  $rules
     * @param  list<string>  $enrichable
     * @param  list<string>  $locked
     */
    private function apply(Model $model, array $changes, ContentSource $source, array $rules, array $enrichable, array $locked): ContentChangeResult
    {
        $protected = array_values(array_diff(array_keys($changes), array_keys($rules)));
        if ($protected !== []) {
            throw ProtectedFieldException::for($protected);
        }

        $accepted = [];
        $skipped = [];
        foreach ($changes as $field => $value) {
            $reason = $source === ContentSource::Staff ? null : match (true) {
                ! in_array($field, $enrichable, true) => 'only staff can change this field',
                in_array($field, $locked, true) => 'locked by staff',
                ! $this->isEmpty($model->getAttribute($field)) => 'already has a value',
                $this->isEmpty($value) => 'no value supplied',
                default => null,
            };

            if ($reason === null) {
                $accepted[$field] = $value;
            } else {
                $skipped[$field] = $reason;
            }
        }

        // Validate the record as it would look after the change, so required fields stay filled.
        $current = array_map(fn ($v) => $v instanceof BackedEnum ? $v->value : $v, $model->only(array_keys($rules)));
        Validator::make(array_merge($current, $accepted), $rules)->validate();

        $updated = DB::transaction(function () use ($model, $accepted, $source) {
            $model->fill($accepted);
            $updated = array_keys($model->getDirty());

            if ($source === ContentSource::Staff && $model instanceof ProductItem && $updated !== []) {
                $model->product_item_locked_fields = array_values(array_unique(array_merge($model->product_item_locked_fields ?? [], $updated)));
            }

            $model->save();

            return $updated;
        });

        return new ContentChangeResult($updated, $skipped);
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
}
