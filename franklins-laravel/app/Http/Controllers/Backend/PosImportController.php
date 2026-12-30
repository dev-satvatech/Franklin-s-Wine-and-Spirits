<?php

namespace App\Http\Controllers\Backend;

use App\Enums\SyncRunStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\PosImports\ChooseRowsRequest;
use App\Http\Requests\Backend\PosImports\UploadPosFileRequest;
use App\Models\SyncRun;
use App\Services\Admin\PosImportHistory;
use App\Services\BottlePos\ImportException;
use App\Services\BottlePos\ImportFiles;
use App\Services\BottlePos\ImportPreview;
use App\Services\BottlePos\ImportRunner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Inventory from a BottlePOS CSV file (products.import): upload, preview, import and history. admin-pos-imports.js sends the batches. */
class PosImportController extends Controller
{
    public function index(PosImportHistory $history): View
    {
        return view('backend.pos-imports.index', ['runs' => $history->paginate()]);
    }

    public function store(UploadPosFileRequest $request, ImportFiles $files): RedirectResponse
    {
        return redirect()->route('admin.pos-imports.show', $files->store($request->file('file'), $request->limit(), $request->user()));
    }

    /** Before the import: what it would do. During and after: how far it got, and every row to check. */
    public function show(SyncRun $run, PosImportHistory $history, ImportPreview $preview, ImportRunner $runner): View
    {
        $this->onlyCsv($run);
        $planned = $problem = null;
        if ($run->sync_run_status === SyncRunStatus::Uploaded) {
            try {
                $planned = $preview->for($run);
            } catch (ImportException $e) {
                $problem = $e->getMessage();
            }
        }

        return view('backend.pos-imports.show', [
            'run' => $run,
            'row' => $history->row($run),
            'preview' => $planned,
            'problem' => $problem,
            'last' => $planned ? $runner->shortOf($run) : null,
            'failures' => $planned ? $history->planned($planned['problems'], true) : $history->issues($run, true),
            'warnings' => $planned ? $history->planned($planned['problems'], false) : $history->issues($run, false),
        ]);
    }

    public function rows(ChooseRowsRequest $request, SyncRun $run, ImportFiles $files): RedirectResponse
    {
        $this->onlyCsv($run);
        abort_if($run->sync_run_status === SyncRunStatus::Running || $run->sync_run_file_rows === 0, 409);

        return redirect()->route('admin.pos-imports.show', $files->choose($run, $request->limit(), $request->user()));
    }

    /** The next rows. The page's script asks again until "running" is false; without it, staff press Continue. */
    public function import(Request $request, SyncRun $run, ImportRunner $runner): JsonResponse|RedirectResponse
    {
        $this->onlyCsv($run);
        try {
            $run = $runner->advance($run, $request->boolean('complete'));
        } catch (ImportException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : redirect()->route('admin.pos-imports.show', $run)->withErrors(['import' => $e->getMessage()]);
        }

        return $request->expectsJson() ? response()->json([
            'running' => $run->sync_run_status === SyncRunStatus::Running,
            'progress' => ['total' => $run->rows(), 'processed' => $run->sync_run_seen_count, 'imported' => $run->imported(), 'failed' => $run->sync_run_failed_count],
        ]) : redirect()->route('admin.pos-imports.show', $run);
    }

    public function stop(Request $request, SyncRun $run, ImportRunner $runner): RedirectResponse
    {
        $this->onlyCsv($run);
        if ($run->sync_run_status === SyncRunStatus::Running) {
            $runner->stop($run, $request->user());
        }

        return redirect()->route('admin.pos-imports.show', $run);
    }

    public function download(SyncRun $run, ImportFiles $files): StreamedResponse
    {
        $this->onlyCsv($run);

        return $files->download($run);
    }

    /** The table also has room for a later sync with BottlePOS itself, which has no file. */
    private function onlyCsv(SyncRun $run): void
    {
        abort_unless($run->sync_run_type === SyncRun::CSV, 404);
    }
}
