<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** Names the first Super Admin, on the server. The person keeps the roles they have. */
class MakeSuperAdmin extends Command
{
    protected $signature = 'staff:super-admin {email : The email address of an existing account}';

    protected $description = 'Give an account the Super Admin role';

    public function handle(): int
    {
        $user = User::where('email', mb_strtolower(trim((string) $this->argument('email'))))->first();

        if ($user === null) {
            $this->components->error('No account has this email address. Create it on the website first.');

            return self::FAILURE;
        }
        if ($user->isSuperAdmin()) {
            $this->components->info("{$user->fullName()} is a Super Admin already.");

            return self::SUCCESS;
        }

        $user->assignRole(Role::SUPER_ADMIN);
        Log::info('Super Admin role given from the command line', ['user' => $user->getKey()]);
        $this->components->info("{$user->fullName()} is now a Super Admin and can sign in at ".route('admin.login').'.');

        return self::SUCCESS;
    }
}
