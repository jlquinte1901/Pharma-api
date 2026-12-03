<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Enums;

enum TenantRole: string
{
    case Owner = 'owner';
    case Staff = 'staff';

    /**
     * @return array<int, TenantPermission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => TenantPermission::cases(),
            self::Staff => [
                TenantPermission::InventoryView,
                TenantPermission::InventoryAdjust,
            ],
        };
    }
}
