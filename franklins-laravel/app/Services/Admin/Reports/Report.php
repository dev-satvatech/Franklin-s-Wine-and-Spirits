<?php

namespace App\Services\Admin\Reports;

/** What a report's page shows: figure cards, charts and tables. */
final class Report
{
    /**
     * @param  list<array{label: string, value: string, delta: string|null, good: bool|null, note: string}>  $cards  see ReportCards
     * @param  list<array<string, mixed>>  $charts  see ReportCharts
     * @param  list<ReportTable>  $tables  the main table first
     */
    public function __construct(
        public readonly array $cards,
        public readonly array $charts,
        public readonly array $tables,
    ) {}
}
