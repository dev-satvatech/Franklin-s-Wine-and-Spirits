<?php

use App\Models\Permission;
use App\Services\Access\AccessSync;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Importing inventory from a BottlePOS CSV file (P536): every stock code of an item, and sync_runs as the import log. */
return new class extends Migration
{
    private const REVERSED = 'Reverse of BottlePOS Do Not Show To Webstore: 0 there = 1 (active) here, 1 there = 0 (inactive) here';

    public function up(): void
    {
        // One BottlePOS item can have several stock codes. pos_items.pos_item_bottlepos_id is the first one that was seen.
        Schema::create('pos_item_codes', function (Blueprint $table) {
            $table->id('pos_item_code_id');
            $table->foreignId('pos_item_id')->constrained('pos_items', 'pos_item_id')->cascadeOnDelete();
            $table->string('pos_item_code', 64)->unique();
            $table->timestamp('pos_item_code_created_at')->nullable();
            $table->timestamp('pos_item_code_updated_at')->nullable();
        });

        $this->comment(self::REVERSED);

        Schema::table('sync_runs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('sync_run_id')->constrained('users', 'id')->nullOnDelete(); // who uploaded the file
            $table->string('sync_run_file_name')->nullable()->after('sync_run_status'); // as it was uploaded
            $table->string('sync_run_file_path')->nullable()->after('sync_run_file_name'); // on the private disk
            $table->unsignedInteger('sync_run_file_rows')->default(0)->after('sync_run_file_path');
            $table->unsignedInteger('sync_run_row_limit')->nullable()->after('sync_run_file_rows'); // only the first X rows; null is all rows
            $table->unsignedInteger('sync_run_failed_count')->default(0)->after('sync_run_seen_count');
            $table->unsignedInteger('sync_run_products_count')->default(0)->after('sync_run_deactivated_count'); // products created
            $table->unsignedInteger('sync_run_departments_count')->default(0)->after('sync_run_products_count'); // departments created
        });

        Schema::table('sync_issues', function (Blueprint $table) {
            $table->unsignedInteger('sync_issue_row')->nullable()->after('sync_issue_kind'); // row in the file, as a spreadsheet counts them
            $table->boolean('sync_issue_is_failure')->default(true)->after('sync_issue_row'); // false: imported, but worth a look
        });

        app(AccessSync::class)->run();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'products.import')->get()->each->delete();

        Schema::table('sync_issues', fn (Blueprint $table) => $table->dropColumn(['sync_issue_row', 'sync_issue_is_failure']));
        Schema::table('sync_runs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['sync_run_file_name', 'sync_run_file_path', 'sync_run_file_rows', 'sync_run_row_limit', 'sync_run_failed_count', 'sync_run_products_count', 'sync_run_departments_count']);
        });
        $this->comment('');
        Schema::dropIfExists('pos_item_codes');
    }

    /** SQLite, which the tests use, has no column comments. */
    private function comment(string $text): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::table('pos_items', fn (Blueprint $table) => $table->boolean('pos_item_is_active')->default(true)->comment($text)->change());
        }
    }
};
