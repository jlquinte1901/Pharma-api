<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Membership;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if (! $this->requiresTwoFactor($request, $user)) {
            return $next($request);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return $next($request);
        }

        return response()->json([
            'message' => 'Two factor authentication is required for this account.',
            'code' => 'two_factor_required',
            'request_id' => $request->attributes->get('request_id'),
        ], 423);
    }

    private function requiresTwoFactor(Request $request, User $user): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        $membership = $request->attributes->get('membership');

        if ($membership instanceof Membership) {
            return $membership->role === TenantRole::Owner;
        }

        // Routes without an organization parameter (for example the organization
        // index) still require owners to complete 2FA before tenant access.
        return $user->memberships()
            ->withoutGlobalScope('organization')
            ->where('role', TenantRole::Owner->value)
            ->exists();
    }
}
