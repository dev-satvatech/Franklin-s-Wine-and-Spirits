<?php

namespace App\Services\Admin\Catalog;

/** One filter of a catalog list: a select, an amount of money, or the ID of something chosen with a search box. */
final readonly class CatalogFilter
{
    /**
     * @param  array<int|string, string>  $options  value => text; the first one is "all"
     * @param  list<array{id: int, label: string, options: array<int, string>}>  $groups  more options, per department
     */
    private function __construct(
        public string $type,
        public string $label,
        public array $options = [],
        public array $groups = [],
    ) {}

    /** @param  array<int|string, string>  $options  without "all" */
    public static function select(string $label, string $all, array $options, array $groups = []): self
    {
        return new self('select', $label, ['' => $all] + $options, $groups);
    }

    public static function money(string $label): self
    {
        return new self('money', $label);
    }

    public static function id(string $label): self
    {
        return new self('id', $label);
    }

    /** The value when it is one of the choices, else ''. */
    public function clean(string $value): string
    {
        $valid = match ($this->type) {
            'select' => isset($this->options[$value]) || array_any($this->groups, fn (array $group) => isset($group['options'][$value])),
            'money' => preg_match('/^\d{1,6}(\.\d{1,2})?$/', $value) === 1,
            'id' => preg_match('/^[1-9]\d{0,17}$/', $value) === 1,
        };

        return $valid ? $value : '';
    }
}
