<?php

namespace App\Services\Admin;

use App\Enums\ImportProblem;
use App\Enums\SyncRunStatus;
use App\Models\SyncIssue;
use App\Models\SyncRun;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as Rows;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Every uploaded BottlePOS file, newest first, and the rows of one to check. */
class PosImportHistory
{
    public const PER_PAGE = 25;

    /** Rows to check on one page. */
    public const ISSUES_PER_PAGE = 50;

    public function __construct(private readonly OrderText $text) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(): LengthAwarePaginator
    {
        $page = SyncRun::query()->csv()->with('user')->orderByDesc('sync_run_id')->paginate(self::PER_PAGE);
        $reasons = $this->reasons($page->getCollection());

        return $page->setCollection($page->getCollection()->toBase()->map(fn (SyncRun $run) => $this->line($run, $reasons[$run->getKey()] ?? [])));
    }

    /** The import that waits or runs now, for the top of the page. @return array<string, mixed>|null */
    public function current(): ?array
    {
        $run = SyncRun::query()->csv()->active()->first();

        return $run === null ? null : $this->progress($run);
    }

    /** What the progress card shows, also as JSON while it runs. @return array<string, mixed> */
    public function progress(SyncRun $run): array
    {
        $status = $run->sync_run_status;
        $time = fn (?CarbonInterface $at) => $at === null ? '—' : $this->text->local($at)->format('M j, Y, g:i:s A');
        $quiet = $run->sync_run_updated_at->lt(now()->subSeconds(90));

        return [
            'id' => $run->getKey(),
            'name' => $run->sync_run_file_name,
            'active' => $status->isActive(),
            'status' => $status->progressLabel(),
            'pill' => $status->pill(),
            'total' => $run->rows(),
            'processed' => $run->sync_run_seen_count,
            'imported' => $run->imported(),
            'failed' => $run->sync_run_failed_count,
            'percent' => $run->percent(),
            'started' => $status === SyncRunStatus::Pending || ($run->sync_run_seen_count === 0 && $status === SyncRunStatus::Cancelled) ? '—' : $time($run->sync_run_started_at),
            'finished' => $time($run->sync_run_finished_at),
            'note' => match (true) {
                $status === SyncRunStatus::Pending && $quiet => 'The server has not started this import yet. Its scheduler or a queue worker is probably not running: see “Background work” in docs/bottlepos-import.md.',
                $status === SyncRunStatus::Pending => 'Waiting for the server to start it, usually within a minute. You can leave this page.',
                $status === SyncRunStatus::Running && $quiet => 'No progress for a while. It goes on by itself as soon as the server’s scheduler or queue worker runs again.',
                $status === SyncRunStatus::Running => 'It runs on the server. You can refresh or leave this page.',
                default => '',
            },
        ];
    }

    /** @return array<string, mixed> */
    public function row(SyncRun $run): array
    {
        return $this->line($run, $this->reasons($run->newCollection([$run]))[$run->getKey()] ?? []);
    }

    /**
     * The rows of an import that failed, or that were imported with a warning.
     *
     * @return array{total: int, rows: Rows<int, array<string, mixed>>, pages: LengthAwarePaginator|null}
     */
    public function issues(SyncRun $run, bool $failures): array
    {
        $pages = $run->issues()->where('sync_issue_is_failure', $failures)->orderBy('sync_issue_row')->orderBy('sync_issue_id')
            ->paginate(self::ISSUES_PER_PAGE, pageName: $failures ? 'failed' : 'warnings')->withQueryString()->fragment($failures ? 'failed-rows' : 'warnings');

        return ['total' => $pages->total(), 'pages' => $pages, 'rows' => $pages->getCollection()->toBase()->map(fn (SyncIssue $issue) => [
            'row' => $issue->sync_issue_row,
            'code' => $issue->sync_issue_bottlepos_id,
            'name' => $issue->sync_issue_details['name'] ?? '',
            'reason' => $issue->sync_issue_details['reason'] ?? '',
        ])];
    }

    /**
     * The same for a preview, which has no saved rows. A long list is cut: the import itself lists every row.
     *
     * @param  list<array<string, mixed>>  $problems
     * @return array{total: int, rows: Rows<int, array<string, mixed>>, pages: null}
     */
    public function planned(array $problems, bool $failures): array
    {
        $rows = collect($problems)->where('failure', $failures)->values();

        return ['total' => $rows->count(), 'rows' => $rows->take(500), 'pages' => null];
    }

    /** @param  list<string>  $reasons @return array<string, mixed> */
    private function line(SyncRun $run, array $reasons): array
    {
        $time = $this->text->local($run->sync_run_created_at);

        return [
            'url' => route('admin.pos-imports.show', $run),
            'download' => $run->sync_run_file_path !== null && Storage::disk('local')->exists($run->sync_run_file_path) ? route('admin.pos-imports.download', $run) : null,
            'name' => $run->sync_run_file_name,
            'date' => $time->format('M j, Y'),
            'time' => $time->format('g:i A'),
            'by' => $run->user?->fullName() ?? 'Deleted account',
            'chosen' => $run->isFull() ? 'All rows' : 'First '.number_format($run->sync_run_row_limit),
            'status' => $run->sync_run_status,
            'processed' => $run->sync_run_seen_count,
            'imported' => $run->imported(),
            'failed' => $run->sync_run_failed_count,
            'errors' => array_values(array_filter([$run->sync_run_error_message, ...$reasons])),
        ];
    }

    /**
     * How many rows failed for each reason, for several imports at once.
     *
     * @param  Collection<int, SyncRun>  $runs
     * @return array<int, list<string>>
     */
    private function reasons(Collection $runs): array
    {
        return SyncIssue::query()->toBase()->whereIn('sync_run_id', $runs->modelKeys())->where('sync_issue_is_failure', true)
            ->groupBy('sync_run_id', 'sync_issue_kind')->orderByRaw('COUNT(*) DESC')
            ->selectRaw('sync_run_id, sync_issue_kind, COUNT(*) as total')->get()
            ->groupBy('sync_run_id')
            ->map(fn (Rows $kinds) => $kinds->map(fn (object $kind) => number_format($kind->total).' '.Str::plural('row', (int) $kind->total).': '
                .(ImportProblem::tryFrom($kind->sync_issue_kind)?->label() ?? $kind->sync_issue_kind))->all())
            ->all();
    }
}
