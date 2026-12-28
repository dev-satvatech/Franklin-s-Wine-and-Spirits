<?php

namespace App\Services\Admin;

use App\Enums\InquiryStatus;
use App\Models\Contracts\Inquiry;
use App\Services\Catalog\SearchTerms;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** What the lists of event enquiries and delivery claims share: search, filters, order, pages, suggestions and "select all". */
abstract class InquiryListing
{
    public const PER_PAGE = 25;

    /** At most this many at once in a bulk action, and in "select all". */
    public const MAX_SELECTED = 500;

    /** At most this many claims resolved or rejected at once: each customer gets an email, and staff wait for them. */
    public const MAX_EMAILED = 25;

    private const SUGGESTIONS = 6;

    private const SUGGEST_FROM = 3; // characters; the search box has the same number

    public function __construct(protected readonly OrderText $text) {}

    /** @return list<InquiryStatus> */
    abstract public function statuses(): array;

    /** @return array<string, array{label: string, all: string, column: string, options: list<string>}> the list's own filters by name */
    abstract public function filters(): array;

    abstract protected function query(): Builder;

    /** @return array<string, string> the choices of the event date filter; none for a list without events */
    public function eventDates(): array
    {
        return [];
    }

    /** @return array<string, string> the choices of the order, newest first being ''; none when it can't be changed */
    public function sorts(): array
    {
        return [];
    }

    protected function narrow(Builder $query, InquiryFilters $filters): Builder
    {
        return $query;
    }

    protected function order(Builder $query, InquiryFilters $filters): Builder
    {
        return $query->orderByDesc($this->prefix().'_id');
    }

    /** "event_enquiry" or "delivery_claim": the start of its column names. */
    abstract protected function prefix(): string;

    /** The list's own page. */
    abstract protected function indexRoute(): string;

    /** "event-inquiries" or "delivery-claims": the first part of its permissions. */
    abstract public function module(): string;

    /** "inquiry" or "claim" */
    abstract public function noun(): string;

    /** @return list<string> columns the search looks in, besides the number */
    abstract protected function searchColumns(): array;

    /** @return array<string, mixed> */
    abstract protected function row(Inquiry $inquiry): array;

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(InquiryFilters $filters): LengthAwarePaginator
    {
        $query = $this->order($this->filtered($filters), $filters)->withCount('notes');

        $page = (clone $query)->paginate(self::PER_PAGE);
        // A page past the end (its last row was just deleted, say) shows the last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        return $page->setCollection($page->getCollection()->toBase()->map(fn (Inquiry $inquiry) => $this->summary($inquiry) + [
            'id' => $inquiry->getKey(),
            'notes' => $inquiry->notes_count,
        ]))->withPath(route($this->indexRoute()))->withQueryString(); // also when a bulk action draws the list
    }

    /** @return Collection<int, array<string, mixed>> the first rows the list would show, for under the search box */
    public function suggestions(InquiryFilters $filters): Collection
    {
        return mb_strlen($filters->search) < self::SUGGEST_FROM ? collect() : $this->order($this->filtered($filters), $filters)
            ->limit(self::SUGGESTIONS)->get()->toBase()->map(fn (Inquiry $inquiry) => $this->summary($inquiry));
    }

    /** @return list<int> everything the search and filters find, on all pages, for "select all"; the first ones when there are too many */
    public function ids(InquiryFilters $filters): array
    {
        return $this->order($this->filtered($filters), $filters)->limit(self::MAX_SELECTED)->pluck($this->prefix().'_id')->all();
    }

    /** @return array<string, mixed> */
    private function summary(Inquiry $inquiry): array
    {
        return $this->row($inquiry) + [
            'title' => $inquiry->title(),
            'name' => $inquiry->customerName(),
            'email' => $inquiry->customerEmail(),
            'status' => $inquiry->status(),
            'sent' => $this->text->ago($inquiry->{$inquiry::CREATED_AT}),
        ];
    }

    private function filtered(InquiryFilters $filters): Builder
    {
        [$from, $until] = $filters->period();
        $prefix = $this->prefix();
        $query = $this->query();

        foreach ($this->filters() as $name => $filter) {
            $query->when($filters->choices[$name] !== '', fn (Builder $q) => $q->where($filter['column'], $filters->choices[$name]));
        }

        return $this->narrow($query, $filters)
            ->when($filters->status, fn (Builder $q, $status) => $q->where($prefix.'_status', $status))
            ->when($from, fn (Builder $q) => $q->where($prefix.'_created_at', '>=', $from))
            ->when($until, fn (Builder $q) => $q->where($prefix.'_created_at', '<', $until))
            ->when($filters->search !== '', fn (Builder $q) => $this->search($q, $filters->search));
    }

    /** Order numbers and the like, which "#100123" finds besides the inquiry with that number. */
    protected function numberColumn(): ?string
    {
        return null;
    }

    /**
     * "#12" is a number: nothing else than that inquiry, or the order. Otherwise every word must be in one of the columns
     * ("hill sam"), and "12" also finds inquiry 12.
     */
    private function search(Builder $query, string $search): void
    {
        $number = preg_match('/^#?(\d{1,18})$/', $search, $digits) ? $digits[1] : null;

        $query->where(function (Builder $q) use ($search, $number) {
            if ($number !== null) {
                $q->orWhere($this->prefix().'_id', (int) $number);
            }
            if ($number !== null && $search[0] === '#') {
                $q->when($this->numberColumn(), fn (Builder $w, $column) => $w->orWhereIn($column, [$number, '#'.$number]));

                return;
            }
            $q->orWhere(function (Builder $words) use ($search) {
                foreach (preg_split('/\s+/', $search) as $word) {
                    $words->where(function (Builder $w) use ($word) {
                        foreach ($this->searchColumns() as $column) {
                            $w->orWhereRaw("{$column} LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'", [SearchTerms::contains($word)]);
                        }
                    });
                }
            });
        });
    }
}
