<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** php artisan admin:remove you@example.com — takes admin access away. */
class AdminRemove extends Command
{
    protected $signature = 'admin:remove {email : the email of an existing user}';

    protected $description = 'Remove admin access from a user';

    public function handle(): int
    {
        $user = User::where('email', strtolower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->error('No user with this email.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => false])->save();
        $this->info("{$user->email} is no longer an admin.");

        return self::SUCCESS;
    }
}
