<?php

namespace App\Services\Admin\Reports;

use App\Models\Brand;
use App\Models\Department;
use App\Support\Money;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Gate;

/** What was sold, from the order lines. Department, category and brand are the ones the product was sold under. */
class ProductReport implements ReportSource
{
    public const PER_PAGE = 25;

    private const TOP = 10;

    private const NET = 'SUM(order_item_line_total - order_item_discount_amount)';

    private const SUMS = 'COUNT(DISTINCT orders.order_id) AS orders, SUM(order_item_quantity) AS units, SUM(order_item_line_total) AS gross, SUM(order_item_discount_amount) AS discount';

    /** Column => what to sort by. */
    private const SORTS = ['net' => self::NET, 'units' => 'SUM(order_item_quantity)', 'gross' => 'SUM(order_item_line_total)', 'discount' => 'SUM(order_item_discount_amount)', 'orders' => 'COUNT(DISTINCT orders.order_id)', 'name' => 'name'];

    public function __construct(private readonly OrderFigures $figures) {}

    public function report(ReportFilters $filters): Report
    {
        $now = $this->totals($filters);
        $before = $this->totals($filters, previous: true);
        $versus = $filters->period->versus;
        $top = array_map(fn ($row) => $this->row($row, $filters), $this->groups($filters)->orderByRaw(self::NET.' DESC')->orderBy('name')->limit(self::TOP)->get()->all());
        $what = ['' => 'products', 'department' => 'departments', 'category' => 'categories', 'brand' => 'brands'][$filters->group];

        return new Report(
            cards: [
                ReportCards::money('Net sales', $now['net'], $before['net'], $versus),
                ReportCards::count('Units sold', $now['units'], $before['units'], $versus),
                ReportCards::money('Gross sales', $now['gross'], $before['gross'], 'Before promo codes'),
                ReportCards::card('Discounts', Money::format($now['discount']), $now['discount'], $before['discount'], 'From promo codes', upIsGood: null),
            ],
            charts: [ReportCharts::bars('Top '.$what, 'By net sales', array_map(fn ($row) => ['label' => $row['name'].($row['size'] ?? '' ? ', '.$row['size'] : ''), 'value' => $row['net']], $top))],
            tables: [$this->table($filters, $this->sorted($filters)->paginate(self::PER_PAGE)
                ->through(fn ($row) => $this->row($row, $filters))->withPath(route('admin.reports.show', $filters->report))->appends($filters->query()), $now)],
        );
    }

    public function export(ReportFilters $filters): ReportTable
    {
        return $this->table($filters, $this->sorted($filters)->cursor()->map(fn ($row) => $this->row($row, $filters)), $this->totals($filters));
    }

    private function table(ReportFilters $filters, iterable $rows, array $totals): ReportTable
    {
        // An order with two products counts in both rows, so the rows don't add up to the number of orders.
        return new ReportTable(
            title: 'Sales '.lcfirst(ReportFilters::GROUPS[$filters->group]),
            columns: [
                'name' => ['label' => $filters->group === '' ? 'Product' : ucfirst($filters->group), 'type' => 'text', 'sort' => true],
                ...$filters->group === '' ? ['size' => ['label' => 'Size', 'type' => 'text']] : [],
                'orders' => ['label' => 'Orders', 'type' => 'count', 'sort' => true],
                'units' => ['label' => 'Units', 'type' => 'count', 'sort' => true],
                'gross' => ['label' => 'Gross sales', 'type' => 'money', 'sort' => true],
                'discount' => ['label' => 'Discounts', 'type' => 'money', 'sort' => true],
                'net' => ['label' => 'Net sales', 'type' => 'money', 'sort' => true],
            ],
            rows: $rows,
            totals: $totals,
            empty: 'Nothing was sold in this period with these filters.',
            sort: $this->sort($filters),
            ascending: $filters->ascending,
            note: 'Prices are before tax and delivery. Department, category and brand are the ones a product had when it was sold.',
        );
    }

    /** @return array{orders: int, units: int, gross: int, discount: int, net: int} */
    private function totals(ReportFilters $filters, bool $previous = false): array
    {
        return $this->inCents($this->lines($filters, $previous)->selectRaw(self::SUMS)->first());
    }

    private function lines(ReportFilters $filters, bool $previous = false): Builder
    {
        return $this->figures->sold($filters->period, $filters->type, $previous)
            ->join('order_items', 'order_items.order_id', '=', 'orders.order_id')
            ->when($filters->department > 0, fn ($q) => $q->where('order_items.department_id', $filters->department))
            ->when($filters->brand > 0, fn ($q) => $q->where('order_items.brand_id', $filters->brand));
    }

    private function sort(ReportFilters $filters): string
    {
        return array_key_exists($filters->sort, self::SORTS) ? $filters->sort : 'net';
    }

    private function sorted(ReportFilters $filters): Builder
    {
        return $this->groups($filters)
            ->orderByRaw(self::SORTS[$this->sort($filters)].($filters->ascending ? ' ASC' : ' DESC'))
            ->orderBy('name')->orderBy('id');
    }

    /** One row per size, department, category or brand: id, name, size and the sums. */
    private function groups(ReportFilters $filters): Builder
    {
        $query = $this->lines($filters)->selectRaw(self::SUMS);

        return match ($filters->group) {
            'department' => $query->leftJoin('departments', 'departments.department_id', '=', 'order_items.department_id')
                ->selectRaw('order_items.department_id AS id, MAX(department_name) AS name')->groupBy('order_items.department_id'),
            'category' => $query->leftJoin('categories', 'categories.category_id', '=', 'order_items.category_id')
                ->leftJoin('categories AS parents', 'parents.category_id', '=', 'categories.parent_category_id')
                ->selectRaw('order_items.category_id AS id, MAX(categories.category_name) AS name, MAX(parents.category_name) AS parent')->groupBy('order_items.category_id'),
            'brand' => $query->leftJoin('brands', 'brands.brand_id', '=', 'order_items.brand_id')
                ->selectRaw('order_items.brand_id AS id, MAX(brand_name) AS name')->groupBy('order_items.brand_id'),
            // A size that was deleted since has no id any more: those go by the name and size on the order.
            default => $query->leftJoin('product_items', 'product_items.product_item_id', '=', 'order_items.product_item_id')
                ->selectRaw('order_items.product_item_id AS id, MAX(order_item_name) AS name, MAX(order_item_size_label) AS size, MAX(product_items.product_family_id) AS family')
                ->groupBy('order_items.product_item_id')
                ->groupByRaw('CASE WHEN order_items.product_item_id IS NULL THEN order_item_name END, CASE WHEN order_items.product_item_id IS NULL THEN order_item_size_label END'),
        };
    }

    /** @return array<string, mixed> */
    private function row(object $row, ReportFilters $filters): array
    {
        $url = match (true) {
            $row->id === null => null,
            $filters->group === '' => Gate::allows('products.view') ? route('admin.products.show', $row->family) : null,
            // A department or brand opens its products.
            $filters->group !== 'category' => route('admin.reports.show', ['report' => $filters->report] + $filters->query([$filters->group => $row->id, 'group' => '', 'sort' => '', 'dir' => ''])),
            default => null,
        };
        $name = $row->name ?? ['department' => 'No department', 'category' => 'No category', 'brand' => 'No brand'][$filters->group] ?? 'Unknown product';

        return [
            'name' => ($row->parent ?? null) ? $row->parent.' › '.$name : $name,
            'size' => $row->size ?? '',
            'urls' => $url ? ['name' => $url] : [],
        ] + $this->inCents($row);
    }

    /** @return array{orders: int, units: int, gross: int, discount: int, net: int} */
    private function inCents(object $row): array
    {
        $gross = Money::toCents($row->gross);
        $discount = Money::toCents($row->discount);

        return ['orders' => (int) $row->orders, 'units' => (int) $row->units, 'gross' => $gross, 'discount' => $discount, 'net' => $gross - $discount];
    }

    /** @return array{department: array<int|string, string>, brand: array<int|string, string>} the choices of the filters */
    public static function choices(): array
    {
        return [
            'department' => ['' => 'All departments'] + Department::query()->orderBy('department_name')->pluck('department_name', 'department_id')->all(),
            'brand' => ['' => 'All brands'] + Brand::query()->orderBy('brand_name')->pluck('brand_name', 'brand_id')->all(),
        ];
    }
}
