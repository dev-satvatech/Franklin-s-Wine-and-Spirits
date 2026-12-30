<?php

namespace App\Services\Admin\Catalog;

use App\Models\Category;
use App\Models\Department;
use App\Services\Admin\DateChoice;
use App\Services\Admin\OrderText;
use App\Services\Catalog\SearchTerms;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * What the lists of products, departments, categories, tags and reviews share: search, filters, order, pages and suggestions.
 *
 * @template TModel of Model
 */
abstract class CatalogListing
{
    public const PER_PAGE = 25;

    /** Characters before suggestions show; the search box has the same number. */
    public const SUGGEST_FROM = 3;

    protected const SUGGESTIONS = 6;

    /** The choices of the status filter for what is only on or off. */
    protected const ACTIVE = ['active' => 'Active', 'inactive' => 'Inactive'];

    /** @var array<string, CatalogFilter>|null */
    private ?array $filters = null;

    public function __construct(protected readonly OrderText $text) {}

    /** "product" */
    abstract public function noun(): string;

    /** What the search looks in, for the empty search box. */
    abstract public function placeholder(): string;

    /** The list's route: "admin.products.index". */
    abstract public function route(): string;

    /** @return array<string, string> the choices of the order; the first one, '', is the usual order */
    abstract public function sorts(): array;

    /** @return array<string, CatalogFilter> by the name in the address */
    abstract protected function defineFilters(): array;

    /** @return Builder<TModel> */
    abstract protected function query(): Builder;

    /** The list's own filters. @param  Builder<TModel>  $query */
    abstract protected function narrow(Builder $query, CatalogFilters $filters): void;

    /** @param  Builder<TModel>  $query */
    abstract protected function order(Builder $query, string $sort): void;

    /** Rows that match what was typed. @param  Builder<TModel>  $query */
    abstract protected function search(Builder $query, string $search): void;

    /** What the rows need besides the model itself, loaded once per page. @param  Builder<TModel>  $query */
    abstract protected function load(Builder $query): void;

    /** @param  TModel  $model @return array<string, mixed> */
    abstract protected function row(Model $model): array;

    /** @param  TModel  $model @return array{url: string, title: string, note: string, status: string, css: string} */
    abstract protected function suggestion(Model $model): array;

    /** @return list<string> what suggestion() reads besides the model itself */
    protected function suggestionRelations(): array
    {
        return [];
    }

    /** What the date filter is about: "Added". */
    public function dateLabel(): string
    {
        return 'Added';
    }

    /** @return array<string, string> the choices of the date filter; the first one, '', is every date */
    public function dateChoices(): array
    {
        return ['' => $this->dateLabel().' on any date'] + DateChoice::CHOICES;
    }

    /** @return array<string, CatalogFilter> */
    public function filters(): array
    {
        return $this->filters ??= $this->defineFilters();
    }

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(CatalogFilters $filters): LengthAwarePaginator
    {
        $query = $this->filtered($filters);
        $this->order($query, $filters->sort);
        $this->load($query);

        $page = (clone $query)->paginate(self::PER_PAGE);
        // A page past the end (its last review was just approved, say) shows the last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        return $page->setCollection($page->getCollection()->toBase()->map($this->row(...)))
            ->withPath(route($this->route()))->withQueryString(); // also when a button on the page draws the list
    }

    /** @return Collection<int, array<string, mixed>> the first rows the list would show, for under the search box */
    public function suggestions(CatalogFilters $filters): Collection
    {
        if (mb_strlen($filters->search) < self::SUGGEST_FROM) {
            return collect();
        }
        $query = $this->filtered($filters);
        $this->order($query, $filters->sort);

        return $query->with($this->suggestionRelations())->limit(self::SUGGESTIONS)->get()->toBase()->map($this->suggestion(...));
    }

    /** The date filter: when it was added. @param  Builder<TModel>  $query */
    protected function dated(Builder $query, CatalogFilters $filters): void
    {
        [$from, $until] = $filters->period();
        $model = $query->getModel();
        $created = $model->qualifyColumn($model->getCreatedAtColumn());

        $query->when($from, fn (Builder $q) => $q->where($created, '>=', $from))
            ->when($until, fn (Builder $q) => $q->where($created, '<', $until));
    }

    /** Every row that matches the filters, not only one page. @return list<int> */
    public function ids(CatalogFilters $filters): array
    {
        return $this->filtered($filters)->toBase()->pluck($this->query()->getModel()->getQualifiedKeyName())->all();
    }

    /** @return Builder<TModel> */
    protected function filtered(CatalogFilters $filters, bool $dated = true): Builder
    {
        $query = $this->query();
        $this->narrow($query, $filters);
        if ($dated) {
            $this->dated($query, $filters);
        }
        if ($filters->search !== '') {
            $query->where(fn (Builder $q) => $this->search($q, $filters->search));
        }

        return $query;
    }

    /** Every word must be in one of the columns. @param  list<string>  $columns */
    protected function words(Builder $query, string $search, array $columns): void
    {
        foreach (SearchTerms::words($search) as $word) {
            $query->where(function (Builder $any) use ($columns, $word) {
                foreach ($columns as $column) {
                    $any->orWhereRaw("{$column} LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'", [SearchTerms::contains($word)]);
                }
            });
        }
    }

    protected function date(?CarbonInterface $time): string
    {
        return $time ? $this->text->local($time)->format('M j, Y') : '—';
    }

    /** @return array{status: string, css: string} */
    protected function activeStatus(bool $active): array
    {
        return $active ? ['status' => 'Active', 'css' => 'ready'] : ['status' => 'Inactive', 'css' => 'completed'];
    }

    /** @return array<int, string> every department, in menu order */
    public function departments(): array
    {
        return Department::query()->orderBy('department_sort_order')->orderBy('department_name')->pluck('department_name', 'department_id')->all();
    }

    /**
     * Categories by department, subcategories under their parent.
     *
     * @param  array<int, string>  $departments
     * @return list<array{id: int, label: string, options: array<int, string>}>
     */
    public function categoryGroups(array $departments, bool $topOnly = false): array
    {
        $byParent = Category::query()->when($topOnly, fn (Builder $q) => $q->whereNull('parent_category_id'))
            ->orderBy('category_sort_order')->orderBy('category_name')
            ->get(['category_id', 'department_id', 'parent_category_id', 'category_name'])
            ->groupBy(fn (Category $category) => $category->parent_category_id ?? 'top-'.$category->department_id);

        $groups = [];
        foreach ($departments as $id => $name) {
            $options = [];
            foreach ($byParent['top-'.$id] ?? [] as $category) {
                $options[$category->category_id] = $category->category_name;
                foreach ($byParent[$category->category_id] ?? [] as $child) {
                    $options[$child->category_id] = '– '.$child->category_name;
                }
            }
            if ($options !== []) {
                $groups[] = ['id' => $id, 'label' => $name, 'options' => $options];
            }
        }

        return $groups;
    }
}
