<?php

namespace App\Http\Controllers\Backend;

use App\Enums\ReportType;
use App\Http\Controllers\Controller;
use App\Services\Admin\Reports\ProductReport;
use App\Services\Admin\Reports\ReportFilters;
use App\Services\Admin\Reports\ReportSource;
use App\Support\CsvFile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The reports. Period, filters, sorting and pages are in the query string; the page's script asks the same address for JSON. */
class ReportController extends Controller
{
    public function show(Request $request, ReportType $report): View|JsonResponse
    {
        Gate::authorize($report->permission());
        $filters = ReportFilters::fromQuery($report, $request->query());
        $data = ['type' => $report, 'filters' => $filters, 'report' => $this->source($report)->report($filters)];

        return $request->wantsJson()
            ? response()->json([
                'list' => view('backend.reports.partials.result', $data)->render(),
                'tabs' => view('backend.reports.partials.tabs', $data)->render(),
            ])
            : view('backend.reports.show', $data + ['choices' => $report === ReportType::Products ? ProductReport::choices() : []]);
    }

    /** The main table as a CSV file, with the same period and filters. Needs reports.export too (the route's can: check). */
    public function export(Request $request, ReportType $report): StreamedResponse
    {
        Gate::authorize($report->permission());
        $filters = ReportFilters::fromQuery($report, $request->query());
        $table = $this->source($report)->export($filters);
        Log::info('Report exported', ['by_user_id' => $request->user()->getKey(), 'report' => $report->value, 'period' => $filters->period->fileLabel()]);

        return CsvFile::download("{$report->value}-{$filters->period->fileLabel()}.csv", $table->csvHeadings(), $table->csvRows());
    }

    private function source(ReportType $report): ReportSource
    {
        return app($report->source());
    }
}
