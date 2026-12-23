<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The connection to MySQL now always uses UTC (config/database.php, owner request 2026-12-23). Laravel has written UTC
 * times all along, but MySQL took them for times in the server's own zone and converted them from that. This puts the
 * times that are already there right, so they read the same as before. Nothing changes on a server that runs in UTC.
 * A new database (no options yet) has nothing to convert.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->convert("'+00:00'", '@@global.time_zone');
    }

    public function down(): void
    {
        $this->convert('@@global.time_zone', "'+00:00'");
    }

    private function convert(string $from, string $to): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) || ! DB::table('options')->exists()) {
            return;
        }

        $columns = collect(DB::select("SELECT c.TABLE_NAME AS t, c.COLUMN_NAME AS c FROM information_schema.COLUMNS c
            JOIN information_schema.TABLES t ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME
            WHERE c.TABLE_SCHEMA = DATABASE() AND t.TABLE_TYPE = 'BASE TABLE' AND c.DATA_TYPE = 'timestamp'"));

        // One statement per table, all of them or none.
        DB::transaction(function () use ($columns, $from, $to) {
            foreach ($columns->groupBy('t') as $table => $rows) {
                DB::update("UPDATE `{$table}` SET ".$rows->map(fn ($row) => "`{$row->c}` = CONVERT_TZ(`{$row->c}`, {$from}, {$to})")->implode(', '));
            }
        });
    }
};
