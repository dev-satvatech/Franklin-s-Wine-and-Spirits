<?php

use App\Services\Settings\OptionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * store_tax_rate and departments.tax were fractions (0.0975) and are percentages now: 9.75 (owner request 2027-01-01). A fraction was never
 * above 0.25 and a percentage is never between 0 and 1, so a value that already is a percentage stays as it is. Order lines keep
 * the fraction they were charged with (order_item_tax_rate).
 */
return new class extends Migration
{
    private const HIGHEST_FRACTION = 0.25;

    public function up(): void
    {
        $options = app(OptionService::class); // clears the option's cache too
        $rate = $options->get('store_tax_rate');
        if (is_numeric($rate) && $rate > 0 && $rate <= self::HIGHEST_FRACTION) {
            $options->update('store_tax_rate', round($rate * 100, 2));
        }

        DB::table('departments')->where('tax', '>', 0)->where('tax', '<=', self::HIGHEST_FRACTION)->update(['tax' => DB::raw('ROUND(tax * 100, 2)')]);
        Schema::table('departments', fn (Blueprint $table) => $table->decimal('tax', 5, 2)->nullable()->change());
    }

    public function down(): void
    {
        $options = app(OptionService::class);
        $rate = $options->get('store_tax_rate');
        if (is_numeric($rate) && $rate >= 1) {
            $options->update('store_tax_rate', round($rate / 100, 4));
        }

        Schema::table('departments', fn (Blueprint $table) => $table->decimal('tax', 6, 4)->nullable()->change());
        DB::table('departments')->where('tax', '>=', 1)->update(['tax' => DB::raw('ROUND(tax / 100.0, 4)')]);
    }
};
