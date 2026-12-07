<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Tenancy\Actions\GrantPlatformAdmin;
use App\Domain\Tenancy\Enums\UserStatus;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class CreatePlatformAdmin extends Command
{
    protected $signature = 'platform:create-admin
                            {email : The admin account email}
                            {--name=Platform Admin : Display name}
                            {--password= : Optional initial password}';

    protected $description = 'Create a platform admin account (admin accounts are never created by public registration)';

    public function handle(GrantPlatformAdmin $grantPlatformAdmin): int
    {
        $email = Str::lower((string) $this->argument('email'));
        $user = User::query()->firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $password = $this->option('password');

            $user->forceFill([
                'name' => (string) $this->option('name'),
                'email' => $email,
                'password' => is_string($password) && $password !== ''
                    ? $password
                    : Hash::make(Str::random(32)),
                'email_verified_at' => now(),
                'status' => UserStatus::Active,
            ])->save();
        } elseif ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $grantPlatformAdmin->handle($user);

        $this->info("Platform admin ready: {$email}");

        return self::SUCCESS;
    }
}
