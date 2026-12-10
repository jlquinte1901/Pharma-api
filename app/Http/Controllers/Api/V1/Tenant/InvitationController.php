<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Tenancy\Actions\InviteStaff;
use App\Domain\Tenancy\Actions\RevokeInvitation;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Invitation;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\InvitationIndexRequest;
use App\Http\Requests\Tenant\StoreInvitationRequest;
use App\Http\Resources\InvitationResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class InvitationController extends Controller
{
    public function index(
        InvitationIndexRequest $request,
        Organization $organization,
    ): AnonymousResourceCollection {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $invitations = Invitation::query()
            ->where('organization_id', $organization->getKey())
            ->with(['invitedBy', 'acceptedBy'])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return InvitationResource::collection($invitations);
    }

    public function store(
        StoreInvitationRequest $request,
        Organization $organization,
        InviteStaff $inviteStaff,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $invitation = $inviteStaff->handle(
            $organization,
            (string) $request->validated('email'),
            TenantRole::from((string) $request->validated('role')),
            (array) ($request->validated('branch_ids') ?? []),
            $user,
        );

        return (new InvitationResource($invitation))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(
        Request $request,
        Organization $organization,
        Invitation $invitation,
        RevokeInvitation $revokeInvitation,
    ): Response {
        $this->authorize('manageStaff', $organization);

        /** @var User $user */
        $user = $request->user();
        $revokeInvitation->handle($invitation, $organization, $user);

        return response()->noContent();
    }
}
