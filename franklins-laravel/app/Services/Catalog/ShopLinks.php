<?php

namespace App\Services\Catalog;

use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/** Which department and category pages staff have switched off, so the menus don't link to a missing page. */
class ShopLinks
{
    /** @var array<string, true>|null "thc" or "spirits/rum" */
    private ?array $closed = null;

    /** True unless the department, or its category, is switched off. */
    public function open(string $department, ?string $category = null): bool
    {
        $this->closed ??= $this->closed();

        return ! isset($this->closed[$department]) && ($category === null || ! isset($this->closed[$department.'/'.$category]));
    }

    /** @return array<string, true> */
    private function closed(): array
    {
        return DB::table('departments as d')
            ->leftJoin('categories as c', fn (JoinClause $join) => $join->on('c.department_id', '=', 'd.department_id')
                ->whereNull('c.parent_category_id')
                ->where('c.category_is_active', false))
            ->where(fn ($q) => $q->where('d.department_is_active', false)->orWhereNotNull('c.category_id'))
            ->get(['d.department_slug', 'd.department_is_active', 'c.category_slug'])
            ->mapWithKeys(fn ($row) => [$row->department_slug.($row->department_is_active ? '/'.$row->category_slug : '') => true])
            ->all();
    }
}
