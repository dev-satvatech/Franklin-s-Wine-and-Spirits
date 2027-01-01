<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The sales tax rate of a department's products, as store_tax_rate is written: 0.0700 is 7% (owner request 2027-01-01). Null: the
 * department has no rate of its own and the store tax rate counts. 0 is a rate: no tax. The owner named the column "tax", without the
 * table's prefix.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->decimal('tax', 6, 4)->nullable()->after('department_sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('tax');
        });
    }
};
