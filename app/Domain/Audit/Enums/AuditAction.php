<?php

declare(strict_types=1);

namespace App\Domain\Audit\Enums;

final class AuditAction
{
    public const string ORGANIZATION_CREATED = 'organization.created';

    public const string ORGANIZATION_UPDATED = 'organization.updated';

    public const string ORGANIZATION_STATUS_CHANGED = 'organization.status_changed';

    public const string MEMBERSHIP_CREATED = 'membership.created';

    public const string MEMBERSHIP_UPDATED = 'membership.updated';

    public const string MEMBERSHIP_REMOVED = 'membership.removed';

    public const string STAFF_INVITED = 'staff.invited';

    public const string STAFF_INVITATION_REVOKED = 'staff.invitation_revoked';

    public const string STAFF_INVITATION_ACCEPTED = 'staff.invitation_accepted';

    public const string BRANCH_CREATED = 'branch.created';

    public const string BRANCH_UPDATED = 'branch.updated';

    public const string BRANCH_STATUS_CHANGED = 'branch.status_changed';

    public const string BRANCH_LOCATION_VERIFIED = 'branch.location_verified';

    public const string BRANCH_ASSIGNMENT_CREATED = 'branch.assignment_created';

    public const string BRANCH_ASSIGNMENT_REMOVED = 'branch.assignment_removed';

    public const string MEDICINE_CREATED = 'catalog.medicine_created';

    public const string MEDICINE_UPDATED = 'catalog.medicine_updated';

    public const string CATALOG_SUGGESTION_SUBMITTED = 'catalog.suggestion_submitted';

    public const string PRODUCT_CREATED = 'catalog.product_created';

    public const string PRODUCT_UPDATED = 'catalog.product_updated';

    public const string CATALOG_SUGGESTION_RESOLVED = 'catalog.suggestion_resolved';

    public const string CATALOG_ALIAS_REVIEWED = 'catalog.alias_reviewed';

    public const string PLATFORM_SETTINGS_UPDATED = 'platform.settings_updated';

    public const string INVENTORY_CREATED = 'inventory.created';

    public const string INVENTORY_UPDATED = 'inventory.updated';

    public const string INVENTORY_ADJUSTED = 'inventory.adjusted';

    public const string INVENTORY_CONFIRMED = 'inventory.confirmed';

    public const string INVENTORY_MATCHED = 'inventory.matched';

    public const string INVENTORY_PUBLISHED = 'inventory.published';

    public const string INVENTORY_UNPUBLISHED = 'inventory.unpublished';

    public const string INVENTORY_ARCHIVED = 'inventory.archived';

    public const string IMPORT_UPLOADED = 'import.uploaded';

    public const string IMPORT_PREVIEWED = 'import.previewed';

    public const string IMPORT_ROW_MATCHED = 'import.row_matched';

    public const string IMPORT_COMPLETED = 'import.completed';

    public const string IMPORT_CANCELLED = 'import.cancelled';

    public const string IMPORT_FAILED = 'import.failed';

    public const string PUBLIC_AVAILABILITY_REPORTED = 'public.availability_reported';

    public const string STALE_STOCK_REMINDER = 'inventory.stale_stock_reminder';

    public const string REGISTERED = 'auth.registered';

    public const string LOGIN = 'auth.login';

    public const string LOGIN_FAILED = 'auth.login_failed';

    public const string LOGOUT = 'auth.logout';

    public const string TWO_FACTOR_CONFIRMED = 'auth.two_factor_confirmed';

    public const string TWO_FACTOR_DISABLED = 'auth.two_factor_disabled';

    public const string PASSWORD_RESET_REQUESTED = 'auth.password_reset_requested';

    public const string PASSWORD_RESET = 'auth.password_reset';

    public const string EMAIL_VERIFIED = 'auth.email_verified';

    private function __construct() {}
}
