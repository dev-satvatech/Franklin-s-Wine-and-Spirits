<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** A CSV file for a spreadsheet, sent row by row so a long one doesn't fill the memory. */
final class CsvFile
{
    /**
     * @param  list<string>  $headings
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public static function download(string $name, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            // Without this mark Excel shows "é" and "–" as strange letters.
            fwrite($out, "\u{FEFF}");
            fputcsv($out, $headings, escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::safe(...), $row), escape: '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A customer could type "=HYPERLINK(...)" as a name. With a ' in front a spreadsheet shows it instead of running it. */
    private static function safe(string|int|float|null $value): string|int|float|null
    {
        return is_string($value) && ! is_numeric($value) && preg_match('/^\s*[=+\-@]|^[\t\r]/', $value) ? "'".$value : $value;
    }
}
