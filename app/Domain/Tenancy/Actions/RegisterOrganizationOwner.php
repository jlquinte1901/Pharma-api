<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\DTOs\CreateOrganizationData;
use App\Domain\Tenancy\DTOs\RegisterOrganizationOwnerData;
use App\Domain\Tenancy\Enums\UserStatus;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RegisterOrganizationOwner
{
    public function __construct(private readonly CreateOrganization $createOrganization) {}

    public function handle(RegisterOrganizationOwnerData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data->name,
                'email' => Str::lower($data->email),
                'password' => $data->password,
                'status' => UserStatus::Active,
            ]);

            /** @var Organization $organization */
            $organization = $this->createOrganization->handle(new CreateOrganizationData(
                name: $data->organizationName,
                owner: $user,
            ));

            event(new Registered($user));

            AuditLog::record(
                $user,
                AuditAction::REGISTERED,
                $user,
                [],
                ['organization_id' => $organization->getKey()],
                $organization,
            );

            return $user;
        });
    }
}
