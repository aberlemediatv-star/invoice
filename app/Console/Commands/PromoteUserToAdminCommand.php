<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class PromoteUserToAdminCommand extends Command
{
    protected $signature = 'invoice:promote-admin {email : The user email address}';

    protected $description = 'Assign super-admin to a user (full app + /admin/* settings). Ensures default roles exist.';

    public function handle(): int
    {
        if (! Role::query()->exists()) {
            $this->info('Seeding default roles…');
            (new RolePermissionSeeder)->run();
        }

        $user = User::query()->where('email', $this->argument('email'))->first();
        if ($user === null) {
            $this->error('No user found with that email.');

            return self::FAILURE;
        }

        $user->syncRoles(['super-admin']);
        $this->info("User [{$user->email}] now has role: super-admin");

        return self::SUCCESS;
    }
}
