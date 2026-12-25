<?php

namespace App\Services\Media;

use App\Services\Settings\StoreDetails;

/**
 * How uploaded images are handled: the "Media Management" card on the Admin Panel's Storeback Setting page. Read together with the
 * store details, so in the same single query per request. A value that is missing or can't be used counts as its default.
 */
class MediaSettings
{
    public const OPTIMIZE = 'media_optimize';

    public const WEBP = 'media_webp';

    public const KEEP_ORIGINAL = 'media_keep_original';

    public const QUALITY = 'media_quality';

    public const MAX_UPLOAD = 'media_max_upload_mb';

    /** Label, hint, default and limits of each field. Without limits it is a switch. */
    public const FIELDS = [
        self::OPTIMIZE => ['label' => 'Optimize images', 'hint' => 'Makes smaller copies of every upload, one for each place it shows. Off: the website loads the uploaded file.', 'default' => true],
        self::WEBP => ['label' => 'Convert to WebP', 'hint' => 'The copies are saved as WebP, which loads faster. Off: they keep the format of the upload.', 'default' => true],
        self::KEEP_ORIGINAL => ['label' => 'Keep the original', 'hint' => 'Keeps the uploaded file as it is. Off: new uploads are scaled down to the banner width first, which saves space.', 'default' => true],
        self::QUALITY => ['label' => 'Image quality (%)', 'hint' => '80 looks the same as the original to most people. Lower is smaller.', 'default' => 80, 'min' => 40, 'max' => 100],
        self::MAX_UPLOAD => ['label' => 'Largest upload (MB)', 'hint' => 'For one image. Home page banners keep their own limit of 1 MB.', 'default' => 5, 'min' => 1, 'max' => 10],
        'media_width_thumb' => ['label' => 'Thumbnail size (px)', 'hint' => 'Carts, orders and lists.', 'default' => 200, 'min' => 100, 'max' => 400],
        'media_width_card' => ['label' => 'Card size (px)', 'hint' => 'Product cards in the shop.', 'default' => 400, 'min' => 200, 'max' => 800],
        'media_width_large' => ['label' => 'Detail size (px)', 'hint' => 'Product pages and notifications.', 'default' => 800, 'min' => 400, 'max' => 1600],
        'media_width_banner' => ['label' => 'Banner width (px)', 'hint' => 'Home page slider, department and category banners.', 'default' => 1920, 'min' => 1200, 'max' => 2560],
        'media_width_phone' => ['label' => 'Phone banner width (px)', 'hint' => 'The slider on phones.', 'default' => 800, 'min' => 480, 'max' => 1200],
    ];

    public const KEYS = [
        self::OPTIMIZE, self::WEBP, self::KEEP_ORIGINAL, self::QUALITY, self::MAX_UPLOAD,
        'media_width_thumb', 'media_width_card', 'media_width_large', 'media_width_banner', 'media_width_phone',
    ];

    public function __construct(private readonly StoreDetails $details) {}

    /** @return array<string, bool|int> for the seeder and the migration */
    public static function defaults(): array
    {
        return array_map(fn (array $field) => $field['default'], self::FIELDS);
    }

    public function optimize(): bool
    {
        return (bool) $this->value(self::OPTIMIZE);
    }

    public function webp(): bool
    {
        return (bool) $this->value(self::WEBP);
    }

    public function keepOriginal(): bool
    {
        return (bool) $this->value(self::KEEP_ORIGINAL);
    }

    public function quality(): int
    {
        return (int) $this->value(self::QUALITY);
    }

    /** $size: thumb, card, large, banner or phone. */
    public function width(string $size): int
    {
        return (int) $this->value('media_width_'.$size);
    }

    /** In kilobytes, as validation rules count. Never more than PHP itself accepts. */
    public function maxUploadKb(): int
    {
        $server = array_filter([ini_parse_quantity((string) ini_get('upload_max_filesize')), ini_parse_quantity((string) ini_get('post_max_size'))], fn (int $bytes) => $bytes > 0);

        return intdiv(min((int) $this->value(self::MAX_UPLOAD) * 1024 * 1024, ...$server), 1024);
    }

    /** "5 MB" */
    public function maxUploadLabel(): string
    {
        return rtrim(rtrim(number_format($this->maxUploadKb() / 1024, 1), '0'), '.').' MB';
    }

    private function value(string $key): bool|int
    {
        $field = self::FIELDS[$key];
        $value = $this->details->raw()[$key] ?? null;
        $fits = isset($field['min'])
            ? is_numeric($value) && $value >= $field['min'] && $value <= $field['max']
            : is_bool($value);

        return $fits ? (isset($field['min']) ? (int) $value : $value) : $field['default'];
    }
}
