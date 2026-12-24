<?php

namespace App\Services\Admin;

use App\Models\SmsTemplate;
use App\Services\Catalog\SearchTerms;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The SMS templates card: its list (?q=&changed=&sort=&page=), and the choices in the Send SMS card. */
class SmsTemplateListing
{
    public const PER_PAGE = 10;

    public const SORTS = ['' => 'Last changed first', 'title' => 'Title A to Z'];

    public function __construct(private readonly OrderText $text) {}

    /** @return array<string, string> */
    public static function dates(): array
    {
        return ['' => 'Changed any time'] + array_diff_key(DateChoice::CHOICES, ['custom' => true]);
    }

    /**
     * @param  array<string, mixed>  $query  the query string; an unknown choice shows everything
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(array $query): LengthAwarePaginator
    {
        $text = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';
        $search = mb_substr($text('q'), 0, 100);
        $changed = array_key_exists($text('changed'), self::dates()) ? $text('changed') : '';
        [$from, $until] = DateChoice::period($changed, '', '');

        $templates = SmsTemplate::query()
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $either) use ($search) {
                foreach (['sms_template_title', 'sms_template_body'] as $column) {
                    $either->orWhereRaw("{$column} LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'", [SearchTerms::contains($search)]);
                }
            }))
            ->when($from, fn (Builder $q) => $q->where('sms_template_updated_at', '>=', $from))
            ->when($until, fn (Builder $q) => $q->where('sms_template_updated_at', '<', $until))
            ->when($text('sort') === 'title', fn (Builder $q) => $q->orderBy('sms_template_title'), fn (Builder $q) => $q->orderByDesc('sms_template_updated_at'))
            ->orderByDesc('sms_template_id');

        // Never read from the request: on the SMS notifications page, ?page= is the subscribers list's.
        $page = (clone $templates)->paginate(self::PER_PAGE, page: max(1, (int) $text('page')));
        // A page past the end (its last template was just deleted, say) shows the last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $templates->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        return $page->through($this->row(...))
            // The list is on the SMS notifications page, but its pages come from its own address.
            ->withPath(route('admin.sms.templates.index'))->appends(array_filter(array_diff_key($query, ['page' => true]), is_string(...)));
    }

    /** @return Collection<int, SmsTemplate> every template, for the Send SMS card */
    public function choices(): Collection
    {
        return SmsTemplate::query()->orderBy('sms_template_title')->get()->toBase();
    }

    /** @return array<string, mixed> */
    private function row(SmsTemplate $template): array
    {
        $changed = $this->text->local($template->sms_template_updated_at);

        return [
            'title' => $template->sms_template_title,
            'body' => $template->sms_template_body,
            'date' => $changed->format('M j, Y'),
            'time' => $changed->format('g:i A'),
            'url' => route('admin.sms.templates.update', $template),
        ];
    }
}
