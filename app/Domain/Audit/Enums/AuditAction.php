<?php

declare(strict_types=1);

namespace App\Domain\Audit\Enums;

final class AuditAction
{
    public const string ORGANIZATION_CREATED = 'organization.created';

    public const string ORGANIZATION_UPDATED = 'organization.updated';

    public const string ORGANIZATION_STATUS_CHANGED = 'organization.status_changed';

    public const string MEMBERSHIP_CREATED = 'membership.created';

    public const string BRANCH_CREATED = 'branch.created';

    public const string BRANCH_UPDATED = 'branch.updated';

    public const string BRANCH_STATUS_CHANGED = 'branch.status_changed';

    public const string BRANCH_LOCATION_VERIFIED = 'branch.location_verified';

    public const string BRANCH_ASSIGNMENT_CREATED = 'branch.assignment_created';

    public const string BRANCH_ASSIGNMENT_REMOVED = 'branch.assignment_removed';

    public const string MEDICINE_CREATED = 'catalog.medicine_created';

    public const string MEDICINE_UPDATED = 'catalog.medicine_updated';

    public const string CATALOG_SUGGESTION_SUBMITTED = 'catalog.suggestion_submitted';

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
