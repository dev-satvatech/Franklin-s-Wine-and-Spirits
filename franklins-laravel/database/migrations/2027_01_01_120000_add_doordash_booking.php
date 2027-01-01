<?php

use App\Models\Permission;
use App\Services\Access\AccessSync;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Booking DoorDash drivers (docs/doordash.md): rates, costs and who booked on `deliveries`, a key that keeps a repeated event out of
 * `delivery_events`, the DoorDash log, who recorded a payment, and what changed an order's status when it was not staff.
 */
return new class extends Migration
{
    private const PERMISSIONS = ['orders.payments', 'reports.doordash', 'doordash.view', 'doordash.book', 'doordash.logs'];

    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->string('delivery_environment', 20)->nullable()->after('delivery_partner_id')->comment('sandbox or production; null: not booked from here');
            $table->string('delivery_support_reference', 60)->nullable()->after('delivery_partner_status');
            $table->string('delivery_dasher_name', 100)->nullable()->after('delivery_support_reference');
            $table->decimal('delivery_tax', 10, 2)->nullable()->after('delivery_fee_charged');
            $table->decimal('delivery_return_fee', 10, 2)->nullable()->after('delivery_tax')->comment('estimated from the published rate');
            $table->timestamp('delivery_quote_expires_at')->nullable()->after('delivery_currency');
            $table->timestamp('delivery_booked_at')->nullable()->after('delivery_quote_expires_at');
            $table->foreignId('delivery_booked_by')->nullable()->after('delivery_booked_at')->constrained('users', 'id')->nullOnDelete();
            $table->timestamp('delivery_checked_at')->nullable()->after('delivery_booked_by')->comment('last news from the partner');
            $table->boolean('delivery_cancel_emails_customer')->nullable()->after('delivery_cancel_reason')->comment('what staff chose when they cancelled');

            $table->index(['delivery_environment', 'delivery_booked_at']);
        });

        Schema::table('delivery_events', function (Blueprint $table) {
            $table->string('delivery_event_key', 64)->nullable()->after('delivery_id');
            $table->unique(['delivery_id', 'delivery_event_key']);
        });

        Schema::table('order_status_changes', function (Blueprint $table) {
            $table->string('order_status_change_source', 30)->nullable()->after('user_id')->comment('what changed it, when it was not staff: doordash');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('payment_recorded_by')->nullable()->after('payment_paid_at')->comment('staff member who pressed Payment Received')->constrained('users', 'id')->nullOnDelete();
        });

        Schema::create('doordash_logs', function (Blueprint $table) {
            $table->id('doordash_log_id');
            $table->string('doordash_log_environment', 20);
            $table->string('doordash_log_action', 30);
            $table->string('doordash_log_status', 20);
            $table->unsignedBigInteger('doordash_log_order_number')->nullable();
            $table->string('doordash_log_delivery_id', 64)->nullable()->comment('the ID we gave DoorDash: deliveries.delivery_external_delivery_id');
            $table->foreignId('user_id')->nullable()->comment('staff member, when one pressed a button')->constrained('users', 'id')->nullOnDelete();
            $table->unsignedSmallInteger('doordash_log_http_status')->nullable();
            $table->unsignedInteger('doordash_log_duration_ms')->nullable();
            $table->string('doordash_log_message', 500)->nullable()->comment('what happened, in plain words');
            $table->string('doordash_log_error_code', 100)->nullable();
            $table->text('doordash_log_error')->nullable()->comment("DoorDash's own words");
            $table->json('doordash_log_request')->nullable()->comment('without credentials; phone numbers masked');
            $table->json('doordash_log_response')->nullable();
            $table->timestamp('doordash_log_created_at')->nullable();

            $table->index(['doordash_log_environment', 'doordash_log_created_at'], 'doordash_logs_environment_created_index');
            $table->index(['doordash_log_environment', 'doordash_log_action', 'doordash_log_status'], 'doordash_logs_action_status_index');
            $table->index('doordash_log_order_number');
            $table->index('doordash_log_delivery_id');
        });

        app(AccessSync::class)->run();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', self::PERMISSIONS)->get()->each->delete();
        DB::table('options')->where('option_key', 'like', 'doordash%')->delete();
        Schema::dropIfExists('doordash_logs');
        Schema::table('payments', fn (Blueprint $table) => $table->dropConstrainedForeignId('payment_recorded_by'));
        Schema::table('order_status_changes', fn (Blueprint $table) => $table->dropColumn('order_status_change_source'));
        Schema::table('delivery_events', function (Blueprint $table) {
            $table->index('delivery_id'); // MySQL wants one for the foreign key before the unique one goes
            $table->dropUnique(['delivery_id', 'delivery_event_key']);
            $table->dropColumn('delivery_event_key');
        });
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropIndex(['delivery_environment', 'delivery_booked_at']);
            $table->dropConstrainedForeignId('delivery_booked_by');
            $table->dropColumn([
                'delivery_environment', 'delivery_support_reference', 'delivery_dasher_name', 'delivery_tax', 'delivery_return_fee',
                'delivery_quote_expires_at', 'delivery_booked_at', 'delivery_checked_at', 'delivery_cancel_emails_customer',
            ]);
        });
    }
};
