<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Enums;

enum PlatformRole: string
{
    /**
     * Spatie teams require a non-null team key on the pivot. Platform admins are
     * not attached to any pharmacy organization, so they use this reserved team.
     */
    public const string TeamId = '00000000-0000-0000-0000-000000000000';

    case Admin = 'platform_admin';
}
