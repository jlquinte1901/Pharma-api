<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Invitation;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Notifications\StaffInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class InviteStaff
{
    /**
     * @param  array<int, string>  $branchIds
     */
    public function handle(
        Organization $organization,
        string $email,
        TenantRole $role,
        array $branchIds,
        User $actor,
    ): Invitation {
        $email = Str::lower($email);
        $branchIds = array_values(array_unique($branchIds));

        $existingUser = User::query()->where('email', $email)->first();

        if ($existingUser !== null && $existingUser->memberships()
            ->where('organization_id', $organization->getKey())
            ->exists()) {
            throw ValidationException::withMessages([
                'email' => ['This user is already a member of the organization.'],
            ]);
        }

        $pending = Invitation::query()
            ->where('organization_id', $organization->getKey())
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages([
                'email' => ['A pending invitation already exists for this email.'],
            ]);
        }

        if ($role === TenantRole::Staff) {
            if ($branchIds === []) {
                throw ValidationException::withMessages([
                    'branch_ids' => ['Staff invitations require at least one branch.'],
                ]);
            }

            $branchCount = Branch::query()
                ->whereIn('id', $branchIds)
                ->where('organization_id', $organization->getKey())
                ->count();

            if ($branchCount !== count($branchIds)) {
                throw ValidationException::withMessages([
                    'branch_ids' => ['One or more branches do not belong to the organization.'],
                ]);
            }
        } else {
            $branchIds = [];
        }

        $token = Str::random(64);

        $invitation = DB::transaction(function () use ($organization, $email, $role, $branchIds, $actor, $token): Invitation {
            $invitation = Invitation::query()->create([
                'organization_id' => $organization->getKey(),
                'email' => $email,
                'role' => $role,
                'branch_ids' => $branchIds === [] ? null : $branchIds,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours((int) config('tenancy.invitation_ttl_hours', 72)),
                'invited_by' => $actor->getKey(),
            ]);

            AuditLog::record(
                $actor,
                AuditAction::STAFF_INVITED,
                $invitation,
                [],
                ['email' => $email, 'role' => $role->value, 'branch_ids' => $branchIds],
                $organization,
            );

            return $invitation->load('organization');
        });

        Notification::route('mail', $email)->notify(new StaffInvitationNotification($invitation, $token));

        return $invitation;
    }
}
