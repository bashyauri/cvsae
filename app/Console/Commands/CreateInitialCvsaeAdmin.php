<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Signature('cvsae:make-admin')]
#[Description('Create the first CVSAE super administrator interactively.')]
class CreateInitialCvsaeAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (User::role('super_admin')->exists()) {
            $this->error('A CVSAE super administrator already exists.');

            return self::FAILURE;
        }

        $name = $this->components->ask('Administrator name');
        $email = $this->components->ask('Administrator email');
        $password = $this->secret('Administrator password (minimum 12 characters)');

        if (! is_string($name) || trim($name) === '' || ! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! is_string($password) || strlen($password) < 12) {
            $this->error('Enter a name, valid email, and a password of at least 12 characters.');

            return self::FAILURE;
        }

        $role = Role::findOrCreate('super_admin', 'web');
        $panelPermission = Permission::findOrCreate('access_admin_panel', 'web');
        $role->givePermissionTo($panelPermission);
        $role->givePermissionTo(Permission::query()->where('guard_name', 'web')->get());

        $user = User::query()->create([
            'name' => trim($name),
            'email' => strtolower(trim($email)),
            'password' => $password,
        ]);
        $user->assignRole($role);

        $this->components->info('Initial CVSAE super administrator created.');

        return self::SUCCESS;
    }
}
