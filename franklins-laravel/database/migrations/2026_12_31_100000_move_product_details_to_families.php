<?php

use App\Enums\ProductStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Product details (ABV, country, ...), the locked fields and the extra information (meta) belong to the product family instead of
 * each product item, and an item has no website title any more (owner request 2026-12-31). See docs/product-content.md.
 *
 * A family gets the first value its items have: published items first, then in the order of the page. Everything the items had is
 * first copied to product_item_details_archive, with the fields where an item had another value than its family got. Nothing is
 * dropped before that copy is checked. down() puts the items' own values back.
 */
return new class extends Migration
{
    private const DETAILS = ['abv', 'ibu', 'thc_mg', 'country', 'state', 'region', 'varietal', 'style', 'origin', 'brewery', 'subtype', 'age_years'];

    private const FAMILIES_AT_ONCE = 200;

    public function up(): void
    {
        // MySQL can't undo table changes, so a run that stopped halfway starts again. The items lose their columns last but one.
        if (Schema::hasColumn('product_items', 'product_item_web_title')) {
            Schema::dropIfExists('product_family_meta');
            Schema::dropIfExists('product_item_details_archive');
            $this->dropColumns('product_families', array_map(fn (string $name) => 'product_family_'.$name, [...self::DETAILS, 'locked_fields']));

            $this->addToFamilies();
            $this->createArchive();
            $this->createMeta('product_family', 'product_families');
            $this->eachFamily(fn (int $family, Collection $items) => $this->moveUp($family, $items));
            $this->checkArchive();

            $this->dropColumns('product_items', array_map(fn (string $name) => 'product_item_'.$name, ['web_title', ...self::DETAILS, 'locked_fields']));
        }
        Schema::dropIfExists('product_item_meta');

        $families = DB::table('product_item_details_archive')->join('product_items', 'product_items.product_item_id', '=', 'product_item_details_archive.product_item_id')
            ->whereNotNull('product_item_details_archive_differs')->distinct()->pluck('product_items.product_family_id')->all();
        if ($families !== []) {
            Log::warning('Product items had other details than their product family got. The old values are in product_item_details_archive.', ['product_family_ids' => $families]);
        }
    }

    public function down(): void
    {
        Schema::table('product_items', function (Blueprint $table) {
            $table->string('product_item_web_title')->nullable()->after('product_item_gtin');
            $this->detailColumns($table, 'product_item_', 'product_item_container');
            $table->json('product_item_locked_fields')->nullable()->after('product_item_status');
        });
        $this->createMeta('product_item', 'product_items');
        $this->eachFamily(fn (int $family, Collection $items) => $this->moveDown($family, $items));

        Schema::drop('product_family_meta');
        Schema::drop('product_item_details_archive');
        $this->dropColumns('product_families', array_map(fn (string $name) => 'product_family_'.$name, [...self::DETAILS, 'locked_fields']));
    }

    private function addToFamilies(): void
    {
        Schema::table('product_families', function (Blueprint $table) {
            $this->detailColumns($table, 'product_family_', 'product_family_tasting_notes');
            $table->json('product_family_locked_fields')->nullable()->after('product_family_status')->comment('Fields staff changed, of the family and its items: enrichment leaves them alone');
        });
    }

    private function detailColumns(Blueprint $table, string $prefix, string $after): void
    {
        $table->decimal($prefix.'abv', 5, 2)->nullable()->after($after);
        $table->decimal($prefix.'ibu', 5, 1)->nullable()->after($prefix.'abv');
        $table->decimal($prefix.'thc_mg', 7, 2)->nullable()->after($prefix.'ibu');
        $after = $prefix.'thc_mg';
        foreach (['country', 'state', 'region', 'varietal', 'style', 'origin', 'brewery', 'subtype'] as $name) {
            $table->string($prefix.$name, 100)->nullable()->after($after);
            $after = $prefix.$name;
        }
        $table->unsignedSmallInteger($prefix.'age_years')->nullable()->after($after);
    }

    private function createArchive(): void
    {
        Schema::create('product_item_details_archive', function (Blueprint $table) {
            $table->id('product_item_details_archive_id');
            $table->foreignId('product_item_id')->unique()->constrained('product_items', 'product_item_id')->cascadeOnDelete();
            $table->json('product_item_details_archive_values')->comment('What the item had in the columns that moved or went, 2026-12-31');
            $table->json('product_item_details_archive_meta')->comment('Its rows of product_item_meta: [key, value] pairs');
            $table->json('product_item_details_archive_differs')->nullable()->comment('Fields where its family got another value');
        });
    }

    /** @param  string  $owner  product_family or product_item */
    private function createMeta(string $owner, string $table): void
    {
        Schema::create($owner.'_meta', function (Blueprint $meta) use ($owner, $table) {
            $meta->id($owner.'_meta_id');
            $meta->foreignId($owner.'_id')->constrained($table, $owner.'_id')->cascadeOnDelete();
            $meta->string($owner.'_meta_key', 100);
            $meta->json($owner.'_meta_value')->nullable();

            $meta->index([$owner.'_id', $owner.'_meta_key'], $owner === 'product_item' ? 'product_item_meta_item_key_index' : 'product_family_meta_family_key_index');
        });
    }

    /** @param  callable(int, Collection<int, object>): void  $move  gets the items with the one that counts first */
    private function eachFamily(callable $move): void
    {
        DB::table('product_families')->select('product_family_id')->chunkById(self::FAMILIES_AT_ONCE, function (Collection $families) use ($move) {
            DB::transaction(fn () => DB::table('product_items')->whereIn('product_family_id', $families->pluck('product_family_id'))->get()
                ->sortBy(fn (object $item) => [$item->product_item_status === ProductStatus::Published->value ? 0 : 1, $item->product_item_sort_order, $item->product_item_id])
                ->groupBy('product_family_id')
                ->each(fn (Collection $items, int $family) => $move($family, $items->values())));
        }, 'product_family_id');
    }

    private function moveUp(int $family, Collection $items): void
    {
        $meta = $this->metaOf('product_item', $items->pluck('product_item_id'));
        $chosen = $this->firstValues($items->map(fn (object $item) => $this->values($item, 'product_item_')));
        $locked = [];

        foreach ($items as $item) {
            $values = array_filter(['web_title' => $item->product_item_web_title, 'locked_fields' => json_decode($item->product_item_locked_fields ?? 'null', true)] + $this->values($item, 'product_item_'), fn ($value) => $value !== null);
            $rows = $meta[$item->product_item_id] ?? [];
            // Without a size, the website title told the items of a family apart. The pack note is what the website shows then.
            if ($items->count() > 1 && filled($item->product_item_web_title) && $this->hasNoLabel($item)) {
                DB::table('product_items')->where('product_item_id', $item->product_item_id)->update(['product_item_pack_note' => mb_substr($item->product_item_web_title, 0, 100)]);
                $values['pack_note_from_title'] = true;
            }
            if ($values !== [] || $rows !== []) {
                $differs = array_keys(array_filter($chosen, fn ($value, string $name) => isset($values[$name]) && (string) $values[$name] !== (string) $value, ARRAY_FILTER_USE_BOTH));
                DB::table('product_item_details_archive')->insert([
                    'product_item_id' => $item->product_item_id,
                    'product_item_details_archive_values' => json_encode((object) $values, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                    'product_item_details_archive_meta' => json_encode($rows, JSON_THROW_ON_ERROR),
                    'product_item_details_archive_differs' => $differs === [] ? null : json_encode($differs),
                ]);
            }
            foreach ($values['locked_fields'] ?? [] as $field) {
                $name = substr($field, strlen('product_item_'));
                if ($name !== 'web_title') {
                    $locked[] = in_array($name, self::DETAILS, true) ? 'product_family_'.$name : $field;
                }
            }
        }

        $new = $this->prefixed($chosen, 'product_family_') + ($locked === [] ? [] : ['product_family_locked_fields' => json_encode(array_values(array_unique($locked)))]);
        if ($new !== []) {
            DB::table('product_families')->where('product_family_id', $family)->update($new);
        }
        $this->insertMeta('product_family', $family, $this->mergedMeta($items->map(fn (object $item) => $meta[$item->product_item_id] ?? [])));
    }

    /** An item gets its own old values back, except where the family's value was changed since: then that one. */
    private function moveDown(int $family, Collection $items): void
    {
        $row = DB::table('product_families')->where('product_family_id', $family)->first();
        $now = $this->values($row, 'product_family_');
        $nowMeta = $this->metaOf('product_family', collect([$family]))[$family] ?? [];
        $locked = json_decode($row->product_family_locked_fields ?? 'null', true) ?? [];

        $archive = DB::table('product_item_details_archive')->whereIn('product_item_id', $items->pluck('product_item_id'))->get()->keyBy('product_item_id');
        $old = $items->map(fn (object $item) => json_decode($archive[$item->product_item_id]->product_item_details_archive_values ?? '{}', true));
        $oldMeta = $items->map(fn (object $item) => json_decode($archive[$item->product_item_id]->product_item_details_archive_meta ?? '[]', true));
        $chosen = $this->firstValues($old->map(fn (array $values) => array_intersect_key($values, array_flip(self::DETAILS))));
        $sameMeta = $this->sorted($this->mergedMeta($oldMeta)) === $this->sorted($nowMeta);

        foreach ($items as $i => $item) {
            $known = isset($archive[$item->product_item_id]);
            $new = [];
            foreach (self::DETAILS as $name) {
                $unchanged = (string) ($now[$name] ?? '') === (string) ($chosen[$name] ?? '');
                $new[$name] = $known && $unchanged ? ($old[$i][$name] ?? null) : ($now[$name] ?? null);
            }
            $title = $old[$i]['web_title'] ?? null;
            $fields = array_unique([...$old[$i]['locked_fields'] ?? [], ...array_values(array_filter(array_map(
                fn (string $field) => str_starts_with($field, 'product_item_') ? $field
                    : (in_array($name = substr($field, strlen('product_family_')), self::DETAILS, true) ? 'product_item_'.$name : null), $locked)))]);

            DB::table('product_items')->where('product_item_id', $item->product_item_id)->update($this->prefixed($new, 'product_item_') + [
                'product_item_web_title' => $title,
                'product_item_locked_fields' => $fields === [] ? null : json_encode(array_values($fields)),
            ] + (isset($old[$i]['pack_note_from_title']) && $item->product_item_pack_note === mb_substr($title, 0, 100) ? ['product_item_pack_note' => null] : []));
            $this->insertMeta('product_item', $item->product_item_id, $known && $sameMeta ? $oldMeta[$i] : $nowMeta);
        }
    }

    /** @return array<string, mixed> the details that have a value, by their name without prefix */
    private function values(object $row, string $prefix): array
    {
        $values = [];
        foreach (self::DETAILS as $name) {
            $values[$name] = $row->{$prefix.$name};
        }

        return array_filter($values, fn ($value) => $value !== null && $value !== '');
    }

    /** @param  Collection<int, array<string, mixed>>  $items  @return array<string, mixed> per detail the value of the first item that has one */
    private function firstValues(Collection $items): array
    {
        return $items->reduce(fn (array $all, array $values) => $all + $values, []);
    }

    /** @return array<string, mixed> */
    private function prefixed(array $values, string $prefix): array
    {
        return array_combine(array_map(fn (string $name) => $prefix.$name, array_keys($values)), $values);
    }

    /** @return array<int, list<array{string, string|null}>> by owner; the value is still JSON text, so it keeps its type */
    private function metaOf(string $owner, Collection $ids): array
    {
        $rows = [];
        foreach (DB::table($owner.'_meta')->whereIn($owner.'_id', $ids)->orderBy($owner.'_meta_id')->get() as $row) {
            $rows[$row->{$owner.'_id'}][] = [$row->{$owner.'_meta_key'}, $row->{$owner.'_meta_value'}];
        }

        return $rows;
    }

    /** All rows of the items; what a later item has the same as an earlier one is there once. @param  Collection<int, list<array{string, string|null}>>  $items */
    private function mergedMeta(Collection $items): array
    {
        $merged = [];
        foreach ($items as $rows) {
            array_push($merged, ...array_values(array_filter($rows, fn (array $row) => ! in_array($row, $merged, true))));
        }

        return $merged;
    }

    private function sorted(array $rows): array
    {
        sort($rows);

        return $rows;
    }

    /** @param  list<array{string, string|null}>  $rows */
    private function insertMeta(string $owner, int $id, array $rows): void
    {
        DB::table($owner.'_meta')->insert(array_map(fn (array $row) => [$owner.'_id' => $id, $owner.'_meta_key' => $row[0], $owner.'_meta_value' => $row[1]], $rows));
    }

    /** As App\Support\ProductLabels::size(), which may change later. */
    private function hasNoLabel(object $item): bool
    {
        return blank($item->product_item_pack_note) && $item->product_item_pack_count <= 1 && ((float) $item->product_item_volume <= 0 || $item->product_item_volume_unit === null);
    }

    /** Every item with something to lose must be in the archive before the columns go. */
    private function checkArchive(): void
    {
        $columns = array_map(fn (string $name) => 'product_item_'.$name, ['web_title', ...self::DETAILS, 'locked_fields']);
        $missing = DB::table('product_items as i')->whereNotExists(fn ($q) => $q->from('product_item_details_archive as a')->whereColumn('a.product_item_id', 'i.product_item_id'))
            ->where(function ($any) use ($columns) {
                foreach ($columns as $column) {
                    // An empty text or JSON null is nothing to keep.
                    $any->orWhere(fn ($q) => $q->whereNotNull('i.'.$column)->when(! in_array($column, ['product_item_abv', 'product_item_ibu', 'product_item_thc_mg', 'product_item_age_years', 'product_item_locked_fields'], true), fn ($text) => $text->where('i.'.$column, '!=', '')));
                }
                $any->orWhereExists(fn ($q) => $q->from('product_item_meta as m')->whereColumn('m.product_item_id', 'i.product_item_id'));
            })->count();
        if ($missing > 0) {
            throw new RuntimeException("{$missing} product items were not copied to product_item_details_archive. Nothing was deleted.");
        }
    }

    /** @param  list<string>  $columns */
    private function dropColumns(string $table, array $columns): void
    {
        $there = array_values(array_intersect($columns, Schema::getColumnListing($table)));
        if ($there !== []) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($there));
        }
    }
};
