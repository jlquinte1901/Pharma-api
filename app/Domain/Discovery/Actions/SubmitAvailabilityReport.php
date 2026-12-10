<?php

declare(strict_types=1);

namespace App\Domain\Discovery\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Discovery\Enums\ReportReason;
use App\Domain\Discovery\Enums\ReportStatus;
use App\Domain\Discovery\Models\AvailabilityReport;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Support\Facades\DB;

final class SubmitAvailabilityReport
{
    public function handle(
        PublicListing $listing,
        ReportReason $reason,
        ?string $note,
        string $reporterTokenHash,
    ): AvailabilityReport {
        return DB::transaction(function () use ($listing, $reason, $note, $reporterTokenHash): AvailabilityReport {
            $organization = Organization::query()->findOrFail($listing->organization_id);

            $report = AvailabilityReport::query()->create([
                'organization_id' => $listing->organization_id,
                'branch_id' => $listing->branch_id,
                'public_listing_id' => $listing->getKey(),
                'reason' => $reason,
                'note' => $note,
                'status' => ReportStatus::Open,
                'reporter_token_hash' => $reporterTokenHash,
            ]);

            AuditLog::record(
                null,
                AuditAction::PUBLIC_AVAILABILITY_REPORTED,
                $report,
                [],
                ['reason' => $reason->value, 'public_listing_id' => $listing->getKey()],
                $organization,
            );

            return $report;
        });
    }
}
