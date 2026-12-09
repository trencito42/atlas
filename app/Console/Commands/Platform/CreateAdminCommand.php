<?php

namespace App\Console\Commands\Platform;

use App\Models\Group;
use App\Models\User;
use App\Support\Username;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

/**
 * php artisan platform:create-admin
 *
 * Creates an administrator, or promotes an existing member with --promote.
 * The password is prompted for (or read from ATLAS_ADMIN_PASSWORD) and never echoed.
 */
class CreateAdminCommand extends Command
{
    protected $signature = 'platform:create-admin
        {--name= : Username}
        {--email= : E-mail address}
        {--promote : Give the Admin role to an existing account with this e-mail instead of creating one}';

    protected $aliases = ['user:create-admin'];

    protected $description = 'Create an administrator account (or promote an existing member)';

    public function handle(): int
    {
        Role::findOrCreate('Admin');
        $email = $this->option('email') ?: $this->ask('E-mail');

        if ($this->option('promote')) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                $this->components->error('No account uses that e-mail address.');

                return self::FAILURE;
            }
            $this->grantAdmin($user);
            $this->components->info("{$user->name} is now an administrator.");

            return self::SUCCESS;
        }

        $name = $this->option('name') ?: $this->ask('Username');
        $password = getenv('ATLAS_ADMIN_PASSWORD') ?: null;
        if (! $password) {
            if (! $this->input->isInteractive()) {
                $this->components->error('Set ATLAS_ADMIN_PASSWORD for unattended use; the password is never taken as an argument.');

                return self::FAILURE;
            }
            $password = $this->secret('Password (min. 10 characters)');
            if ($password !== $this->secret('Repeat the password')) {
                $this->components->error('The passwords do not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(compact('name', 'email', 'password'), [
            'name' => Username::rules(),
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(10)->letters()->numbers()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password) {
            $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $this->grantAdmin($user);

            return $user;
        });

        $this->components->info("Administrator {$user->name} ({$user->email}) created.");

        return self::SUCCESS;
    }

    private function grantAdmin(User $user): void
    {
        $user->assignRole('Admin');
        $group = Group::where('name', 'Administrator')->first();
        if ($group) {
            $user->groups()->syncWithoutDetaching([$group->id]);
        }
    }
}
