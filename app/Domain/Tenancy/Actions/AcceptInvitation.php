<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\DTOs\AcceptInvitationData;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Enums\UserStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Invitation;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcceptInvitation
{
    public function __construct(
        private readonly AddOrganizationMember $addOrganizationMember,
        private readonly AssignStaffToBranch $assignStaffToBranch,
    ) {}

    public function handle(AcceptInvitationData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $invitation = Invitation::query()
                ->where('token_hash', hash('sha256', $data->token))
                ->first();

            if ($invitation === null || ! $invitation->isPending()) {
                throw ValidationException::withMessages([
                    'token' => ['This invitation is invalid or has expired.'],
                ]);
            }

            $organization = Organization::query()->findOrFail($invitation->organization_id);
            $user = User::query()->where('email', $invitation->email)->first();

            if ($user === null) {
                $user = User::query()->create([
                    'name' => $data->name,
                    'email' => $invitation->email,
                    'password' => $data->password,
                    'email_verified_at' => now(),
                    'status' => UserStatus::Active,
                ]);
            } else {
                if ($user->status === UserStatus::Suspended) {
                    throw ValidationException::withMessages([
                        'token' => ['This account is suspended.'],
                    ]);
                }

                if ($user->email_verified_at === null) {
                    $user->markEmailAsVerified();
                }
            }

            $alreadyMember = Membership::query()
                ->withoutGlobalScope('organization')
                ->where('organization_id', $organization->getKey())
                ->where('user_id', $user->getKey())
                ->exists();

            if ($alreadyMember) {
                throw ValidationException::withMessages([
                    'token' => ['This user is already a member of the organization.'],
                ]);
            }

            $this->addOrganizationMember->handle($organization, $user, $invitation->role, $user);

            if ($invitation->role === TenantRole::Staff) {
                $branchIds = $invitation->branch_ids ?? [];

                if ($branchIds === []) {
                    throw ValidationException::withMessages([
                        'branch_ids' => ['Staff invitations require at least one branch.'],
                    ]);
                }

                $branches = Branch::query()
                    ->whereIn('id', $branchIds)
                    ->where('organization_id', $organization->getKey())
                    ->get();

                if ($branches->count() !== count($branchIds)) {
                    throw ValidationException::withMessages([
                        'branch_ids' => ['One or more branches no longer exist.'],
                    ]);
                }

                foreach ($branches as $branch) {
                    $this->assignStaffToBranch->handle($branch, $organization, $user, $user);
                }
            }

            $invitation->forceFill([
                'accepted_at' => now(),
                'accepted_by' => $user->getKey(),
            ])->save();

            AuditLog::record(
                $user,
                AuditAction::STAFF_INVITATION_ACCEPTED,
                $invitation,
                [],
                ['role' => $invitation->role->value],
                $organization,
            );

            return $user->refresh();
        });
    }
}
