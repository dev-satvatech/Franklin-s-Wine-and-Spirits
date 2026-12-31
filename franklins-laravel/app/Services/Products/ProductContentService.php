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
 * - Staff edits win. Every field staff change, of a family or of its items, is added to the family's locked_fields.
 * - Enrichment (third-party catalogue data) only fills descriptive fields that are empty and not
 *   locked. It never overwrites approved content and never publishes or hides a product.
 */
class ProductContentService
{
    /** Family fields enrichment may fill when empty. */
    public const ENRICHABLE_FAMILY_FIELDS = [
        'product_family_description',
        'product_family_tasting_notes',
        'product_family_abv',
        'product_family_ibu',
        'product_family_thc_mg',
        'product_family_country',
        'product_family_state',
        'product_family_region',
        'product_family_varietal',
        'product_family_style',
        'product_family_origin',
        'product_family_brewery',
        'product_family_subtype',
        'product_family_age_years',
        'product_family_meta_title',
        'product_family_meta_description',
    ];

    /** Item fields enrichment may fill when empty and not locked. */
    public const ENRICHABLE_ITEM_FIELDS = [
        'product_item_volume',
        'product_item_volume_unit',
        'product_item_single_volume',
        'product_item_single_volume_unit',
        'product_item_container',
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
            family: $family,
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
            family: $item->family()->firstOrFail(),
        );
    }

    /**
     * Lets enrichment fill these fields again (staff decision). A lock on an item's field counts for all items of the family.
     *
     * @param  list<string>  $fields
     */
    public function unlock(ProductFamily $family, array $fields): void
    {
        $family->product_family_locked_fields = array_values(array_diff($family->product_family_locked_fields ?? [], $fields)) ?: null;
        $family->save();
    }

    /**
     * @param  array<string, mixed>  $changes
     * @param  array<string, mixed>  $rules
     * @param  list<string>  $enrichable
     * @param  ProductFamily  $family  the one that keeps the locked fields: $model itself, or the family of an item
     */
    private function apply(Model $model, array $changes, ContentSource $source, array $rules, array $enrichable, ProductFamily $family): ContentChangeResult
    {
        $protected = array_values(array_diff(array_keys($changes), array_keys($rules)));
        if ($protected !== []) {
            throw ProtectedFieldException::for($protected);
        }

        $locked = $family->product_family_locked_fields ?? [];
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

        $updated = DB::transaction(function () use ($model, $accepted, $source, $family) {
            $model->fill($accepted);
            $updated = array_keys($model->getDirty());
            $locks = $source === ContentSource::Staff ? $updated : [];
            if ($model === $family) {
                $this->lock($family, $locks);
            }
            $model->save();
            if ($model !== $family && $locks !== []) {
                $this->lock($family, $locks);
                $family->timestamps = false; // its own details did not change
                $family->save();
            }

            return $updated;
        });

        return new ContentChangeResult($updated, $skipped);
    }

    /** @param  list<string>  $fields */
    private function lock(ProductFamily $family, array $fields): void
    {
        if ($fields === []) {
            return;
        }
        // Read again: someone else may be saving another item of the family.
        $locked = ($family->exists ? ProductFamily::query()->lockForUpdate()->find($family->getKey())?->product_family_locked_fields : null) ?? [];
        $family->product_family_locked_fields = array_values(array_unique([...$locked, ...$fields]));
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
}
