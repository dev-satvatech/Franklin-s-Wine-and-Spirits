<?php

use App\Services\Access\AccessSync;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the built-in roles and permissions and gives every account its role from users.user_role. Everyone is also a
 * customer. Nobody becomes a Super Admin here: php artisan staff:super-admin names one. The column is not used any more, but
 * stays for now, so that going back is possible.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(AccessSync::class)->run();

        foreach (['customer' => null, 'admin' => 'admin', 'shop_manager' => 'shop_manager'] as $role => $was) {
            $roleId = DB::table('roles')->where('name', $role)->value('id');
            DB::table('model_has_roles')->insertUsing(
                ['role_id', 'model_type', 'model_id'],
                DB::table('users')->when($was, fn ($q) => $q->where('user_role', $was))->selectRaw('?, ?, id', [$roleId, 'user']),
            );
        }
    }

    /** Puts today's roles back in the column. People with only a role it never had, like Staff, become customers. */
    public function down(): void
    {
        DB::table('users')->update(['user_role' => 'customer']);
        foreach (['shop_manager' => ['shop_manager'], 'admin' => ['admin', 'super_admin']] as $was => $roles) {
            DB::table('users')->whereIn('id', DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('model_type', 'user')->whereIn('roles.name', $roles)->select('model_id'))
                ->update(['user_role' => $was]);
        }
        DB::table('model_has_roles')->delete();
        DB::table('role_has_permissions')->delete();
        DB::table('roles')->delete();
        DB::table('permissions')->delete();
    }
};
