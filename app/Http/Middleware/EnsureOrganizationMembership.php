<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureOrganizationMembership
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $organization = $request->route('organization');
        $user = $request->user();

        abort_unless($organization instanceof Organization, 404);
        abort_unless($user !== null, 401);

        $membership = $user->memberships()
            ->where('organization_id', $organization->getKey())
            ->first();

        // Do not reveal whether an organization the user cannot access exists.
        abort_unless($membership instanceof Membership, 404);

        $this->tenantContext->setOrganization($organization);
        $request->attributes->set('membership', $membership);

        try {
            return $next($request);
        } finally {
            $this->tenantContext->clear();
        }
    }
}
