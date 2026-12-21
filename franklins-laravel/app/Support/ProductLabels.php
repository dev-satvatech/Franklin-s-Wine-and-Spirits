<?php

namespace App\Support;

use App\Models\ProductItem;

/**
 * Turns product item numbers into the labels shoppers see ("750ml", "1.5L", "6-pack", "13.5%", "5mg",
 * "12 years") and back again, so filter links and the database always agree.
 */
final class ProductLabels
{
    public static function number(float|int|string|null $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }

    /** One unit's volume, e.g. "750ml", "1.5L", "12oz". 1,000 ml and more is shown in litres, as on the shelf. */
    public static function volume(float|int|string|null $volume, ?string $unit): ?string
    {
        if ($volume === null || $unit === null || (float) $volume <= 0) {
            return null;
        }

        if ($unit === 'ml' && (float) $volume >= 1000) {
            return self::number((float) $volume / 1000).'L';
        }

        return self::number($volume).($unit === 'l' ? 'L' : $unit);
    }

    /**
     * Every stored form of a size label: "1.5L" is stored as 1.5 l or 1500 ml.
     *
     * @return list<array{0: float, 1: string}>
     */
    public static function volumeForms(string $label): array
    {
        $parsed = self::parseVolume($label);
        if ($parsed === null) {
            return [];
        }

        [$volume, $unit] = $parsed;

        return match ($unit) {
            'l' => [[$volume, 'l'], [round($volume * 1000, 2), 'ml']],
            'ml' => $volume >= 1000 ? [[$volume, 'ml'], [round($volume / 1000, 2), 'l']] : [[$volume, 'ml']],
            default => [[$volume, $unit]],
        };
    }

    /** "750ml" => [750.0, 'ml']; "1.5L" => [1.5, 'l']. */
    public static function parseVolume(string $label): ?array
    {
        return preg_match('/^(\d+(?:\.\d+)?)\s*(ml|l|oz)$/i', trim($label), $m) ? [(float) $m[1], strtolower($m[2])] : null;
    }

    public static function pack(int|string|null $count): string
    {
        return (int) $count <= 1 ? 'Single' : (int) $count.'-pack';
    }

    public static function parsePack(string $label): ?int
    {
        if (strcasecmp(trim($label), 'Single') === 0) {
            return 1;
        }

        return preg_match('/^(\d+)-pack$/i', trim($label), $m) ? (int) $m[1] : null;
    }

    public static function abv(float|int|string|null $abv): ?string
    {
        return $abv === null ? null : self::number($abv).'%';
    }

    public static function parseAbv(string $label): ?float
    {
        return preg_match('/^(\d+(?:\.\d+)?)\s*%$/', trim($label), $m) ? (float) $m[1] : null;
    }

    public static function strength(float|int|string|null $mg): ?string
    {
        return $mg === null ? null : self::number($mg).'mg';
    }

    public static function parseStrength(string $label): ?float
    {
        return preg_match('/^(\d+(?:\.\d+)?)\s*mg$/i', trim($label), $m) ? (float) $m[1] : null;
    }

    public static function age(int|string|null $years): ?string
    {
        if ($years === null) {
            return null;
        }

        return (int) $years === 1 ? '1 year' : (int) $years.' years';
    }

    public static function parseAge(string $label): ?int
    {
        return preg_match('/^(\d+)\s*years?$/i', trim($label), $m) ? (int) $m[1] : null;
    }

    /** What a shopper reads as an item's size: "750ml", "6-pack · 12oz", "10 lb bag". */
    public static function size(ProductItem $item): string
    {
        $unitVolume = $item->product_item_pack_count > 1 && $item->product_item_single_volume !== null
            ? self::volume($item->product_item_single_volume, $item->product_item_single_volume_unit)
            : self::volume($item->product_item_volume, $item->product_item_volume_unit);

        $parts = array_filter([
            $item->product_item_pack_count > 1 ? self::pack($item->product_item_pack_count) : null,
            $unitVolume,
        ]);

        return $parts !== [] ? implode(' · ', $parts) : (string) ($item->product_item_pack_note ?? '');
    }

    public static function money(float|int|string $amount): string
    {
        return '$'.number_format((float) $amount, 2);
    }
}
