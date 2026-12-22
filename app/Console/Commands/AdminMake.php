<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** php artisan admin:make you@example.com — gives an EXISTING user access to /admin. */
class AdminMake extends Command
{
    protected $signature = 'admin:make {email : the email of an existing user}';

    protected $description = 'Make an existing user an admin';

    public function handle(): int
    {
        $user = User::where('email', strtolower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->error('No user with this email. Register in the app first, then run this command again.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => true])->save();
        $this->info("{$user->email} is now an admin. Open /admin after logging in.");

        return self::SUCCESS;
    }
}
