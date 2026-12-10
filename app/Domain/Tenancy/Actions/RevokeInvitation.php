<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Models\Invitation;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RevokeInvitation
{
    public function handle(Invitation $invitation, Organization $organization, User $actor): Invitation
    {
        if ($invitation->organization_id !== $organization->getKey()) {
            throw ValidationException::withMessages([
                'invitation' => ['The invitation does not belong to this organization.'],
            ]);
        }

        return DB::transaction(function () use ($invitation, $organization, $actor): Invitation {
            if ($invitation->accepted_at !== null) {
                return $invitation;
            }

            $invitation->forceFill(['revoked_at' => now()])->save();

            AuditLog::record(
                $actor,
                AuditAction::STAFF_INVITATION_REVOKED,
                $invitation,
                ['revoked_at' => null],
                ['revoked_at' => $invitation->revoked_at?->toIso8601String()],
                $organization,
            );

            return $invitation->refresh();
        });
    }
}
