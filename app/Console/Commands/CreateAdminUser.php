<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:create-admin {name} {email} {password}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an admin user account';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $name = $this->argument('name');
        $email = $this->argument('email');
        $password = $this->argument('password');

        // Check if user already exists
        if (User::where('email', $email)->exists()) {
            $this->error("User with email '{$email}' already exists!");

            return 1;
        }

        // Ensure roles exist
        $roles = ['Admin', 'Moderator', 'Member'];
        foreach ($roles as $role) {
            Role::findOrCreate($role);
        }

        // Create the user
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        // Assign Admin role
        $user->assignRole('Admin');

        $this->info("Admin user '{$name}' created successfully!");
        $this->info("Email: {$email}");
        $this->info("Password: {$password}");
        $this->warn('Please change the password after first login!');

        return 0;
    }
}
