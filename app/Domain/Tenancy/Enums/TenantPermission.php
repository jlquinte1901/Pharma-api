<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Enums;

enum TenantPermission: string
{
    case OrganizationManage = 'organization.manage';
    case StaffManage = 'staff.manage';
    case InventoryView = 'inventory.view';
    case InventoryAdjust = 'inventory.adjust';
    case InventoryImport = 'inventory.import';
    case InventoryPublish = 'inventory.publish';
    case ReportsView = 'reports.view';
    case AuditView = 'audit.view';
}
