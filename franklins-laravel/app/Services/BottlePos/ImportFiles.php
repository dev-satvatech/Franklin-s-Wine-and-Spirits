<?php

namespace App\Services\BottlePos;

use App\Enums\SyncRunStatus;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\Catalog\GtinNormalizer;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The uploaded CSV files. Each one is kept, with a line in the import history, also when it is refused. They hold cost prices, so
 * they are on the private disk, which has no web address.
 */
class ImportFiles
{
    private const FOLDER = 'bottlepos-imports';

    public function __construct(private readonly GtinNormalizer $gtin) {}

    /** @param  int|null  $limit  only the first X rows; null for all */
    public function store(UploadedFile $upload, ?int $limit, User $staff): SyncRun
    {
        $path = $this->disk()->putFileAs(self::FOLDER, $upload, now()->format('Y-m-d').'-'.Str::lower(Str::ulid()).'.csv');
        if ($path === false) {
            throw new RuntimeException('The CSV file could not be stored.');
        }

        $run = $this->create([
            'sync_run_file_name' => self::name($upload->getClientOriginalName()),
            'sync_run_file_path' => $path,
            'sync_run_row_limit' => $limit,
        ], $staff);
        try {
            $run->update(['sync_run_file_rows' => count($this->open($run)->rows)]);
        } catch (ImportException $e) {
            $run->update(['sync_run_status' => SyncRunStatus::Failed, 'sync_run_error_message' => $e->getMessage(), 'sync_run_finished_at' => now()]);
        }

        return $run;
    }

    /** Another number of rows of a stored file. A file that was imported already gets a new line in the history. */
    public function choose(SyncRun $run, ?int $limit, User $staff): SyncRun
    {
        if ($run->sync_run_status === SyncRunStatus::Uploaded) {
            $run->update(['sync_run_row_limit' => $limit]);

            return $run;
        }

        return $this->create($run->only(['sync_run_file_name', 'sync_run_file_path', 'sync_run_file_rows']) + ['sync_run_row_limit' => $limit], $staff);
    }

    /** @throws ImportException */
    public function open(SyncRun $run): ImportFile
    {
        return ImportFile::read($this->disk()->path($run->sync_run_file_path), $this->gtin);
    }

    /** The file as it was uploaded. */
    public function download(SyncRun $run): StreamedResponse
    {
        abort_unless($run->sync_run_file_path !== null && $this->disk()->exists($run->sync_run_file_path), 404);

        return $this->disk()->download($run->sync_run_file_path, $run->sync_run_file_name, [
            'Content-Type' => 'text/csv', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store, private',
        ]);
    }

    /** @param  array<string, mixed>  $values */
    private function create(array $values, User $staff): SyncRun
    {
        return SyncRun::create($values + [
            'user_id' => $staff->getKey(),
            'sync_run_type' => SyncRun::CSV,
            'sync_run_status' => SyncRunStatus::Uploaded,
            'sync_run_started_at' => now(),
        ]);
    }

    /** Without a folder or characters a file name can't have. */
    private static function name(string $name): string
    {
        $name = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\%]+/', ' ', mb_scrub($name, 'UTF-8')));

        return mb_substr($name, -200) ?: 'import.csv';
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
