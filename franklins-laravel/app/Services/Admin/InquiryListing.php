<?php

namespace App\Services\Admin;

use App\Enums\InquiryNoteAuthor;
use App\Enums\InquiryStatus;
use App\Models\Contracts\Inquiry;
use App\Models\InquiryNote;
use App\Services\Catalog\SearchTerms;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** What the lists of event enquiries and delivery claims share: search, filters and pages, newest first. */
abstract class InquiryListing
{
    public const PER_PAGE = 25;

    public function __construct(protected readonly OrderText $text) {}

    /** @return list<InquiryStatus> */
    abstract public function statuses(): array;

    /** @return array<string, array{label: string, all: string, column: string, options: list<string>}> the list's own filters by name */
    abstract public function filters(): array;

    abstract protected function query(): Builder;

    /** "event_enquiry" or "delivery_claim": the start of its column names. */
    abstract protected function prefix(): string;

    /** @return list<string> columns the search looks in, besides the number */
    abstract protected function searchColumns(): array;

    /** @return array<string, mixed> */
    abstract protected function row(Inquiry $inquiry): array;

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(InquiryFilters $filters): LengthAwarePaginator
    {
        $key = $this->prefix().'_id';
        $notes = InquiryNote::query()->whereColumn('inquiry_notes.'.$key, $this->query()->getModel()->qualifyColumn($key));
        $query = $this->filtered($filters)->withCount('notes')
            ->addSelect(['last_note_author' => $notes->select('inquiry_note_author')->orderByDesc('inquiry_note_id')->limit(1)])
            ->orderByDesc($key);

        $page = (clone $query)->paginate(self::PER_PAGE);
        // A page past the end (its last row was just deleted, say) shows the last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        return $page->setCollection($page->getCollection()->toBase()->map(fn (Inquiry $inquiry) => $this->row($inquiry) + [
            'title' => $inquiry->title(),
            'id' => $inquiry->getKey(),
            'name' => $inquiry->customerName(),
            'email' => $inquiry->customerEmail(),
            'status' => $inquiry->status(),
            'sent' => $this->text->ago($inquiry->{$inquiry::CREATED_AT}),
            'notes' => $inquiry->notes_count,
            // Someone wrote after staff did: worth a look.
            'customerReplied' => $inquiry->last_note_author === InquiryNoteAuthor::Customer->value,
        ]))->withQueryString();
    }

    private function filtered(InquiryFilters $filters): Builder
    {
        [$from, $until] = $filters->period();
        $prefix = $this->prefix();
        $query = $this->query();

        foreach ($this->filters() as $name => $filter) {
            $query->when($filters->choices[$name] !== '', fn (Builder $q) => $q->where($filter['column'], $filters->choices[$name]));
        }

        return $query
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
