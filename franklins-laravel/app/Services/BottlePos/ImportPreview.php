<?php

namespace App\Services\BottlePos;

use App\Models\PosItem;
use App\Models\SyncRun;

/** What an import would do, counted without saving anything. */
class ImportPreview
{
    private const CHUNK = 500;

    public function __construct(private readonly ImportFiles $files, private readonly ImportDepartments $departments) {}

    /**
     * @return array{rows: int, imported: int, failed: int, created: int, updated: int, unchanged: int, products: int, linked: int,
     *     departments: list<string>, deactivated: int, problems: list<array<string, mixed>>}
     *
     * @throws ImportException
     */
    public function for(SyncRun $run): array
    {
        $file = $this->files->open($run);
        $matcher = new ImportMatcher;
        $counts = array_fill_keys(['rows', 'failed', 'created', 'updated', 'unchanged', 'products', 'linked'], 0);
        $departments = $seen = $problems = [];

        foreach (array_chunk(array_slice($file->rows, 0, $run->rows()), self::CHUNK) as $rows) {
            foreach ($matcher->decide($file, $rows) as $decision) {
                $counts['rows']++;
                $counts['failed'] += (int) $decision->failed();
                if ($decision->saves) {
                    $counts[match (true) {
                        $decision->posItem === null => 'created',
                        $decision->unchanged() => 'unchanged',
                        default => 'updated',
                    }]++;
                }
                $counts['products'] += (int) $decision->creates;
                $counts['linked'] += (int) ($decision->productItemId !== null && $decision->posItem?->product_item_id === null);
                if ($decision->creates && $this->departments->find($decision->row->department) === null) {
                    $departments[mb_strtolower($decision->row->department)] ??= $decision->row->department;
                }
                array_push($seen, ...$decision->seen);
                foreach ($decision->problems as [$problem, $reason]) {
                    $problems[] = [
                        'failure' => $problem->isFailure(), 'row' => $decision->row->number,
                        'code' => $decision->row->codes[0] ?? null, 'name' => $decision->row->name, 'reason' => $reason,
                    ];
                }
            }
        }

        return $counts + [
            'imported' => $counts['rows'] - $counts['failed'],
            'departments' => array_values($departments),
            'deactivated' => $run->isFull() ? $this->deactivated($seen) : 0,
            'problems' => $problems,
        ];
    }

    /** @param  list<int>  $seen */
    private function deactivated(array $seen): int
    {
        return PosItem::query()->where('pos_item_is_active', true)->where('pos_item_missed_syncs', '>=', config('bottlepos.import.missing_limit') - 1)
            ->pluck('pos_item_id')->diff($seen)->count();
    }
}
