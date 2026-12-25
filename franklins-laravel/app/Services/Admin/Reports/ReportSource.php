<?php

namespace App\Services\Admin\Reports;

/** One report. App\Enums\ReportType names them. */
interface ReportSource
{
    /** Everything on the page. */
    public function report(ReportFilters $filters): Report;

    /** The main table with every row, for the CSV file. */
    public function export(ReportFilters $filters): ReportTable;
}
