<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Public;

use App\Domain\Discovery\Actions\SubmitAvailabilityReport;
use App\Domain\Discovery\Enums\ReportReason;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Http\Requests\PublicApi\AvailabilityReportRequest;
use App\Http\Resources\PublicAvailabilityReportResource;
use Illuminate\Http\JsonResponse;

final class PublicAvailabilityReportController
{
    public function store(
        AvailabilityReportRequest $request,
        SubmitAvailabilityReport $submitAvailabilityReport,
    ): JsonResponse {
        /** @var PublicListing $listing */
        $listing = PublicListing::query()
            ->findOrFail((string) $request->validated('public_listing_id'));

        $branch = Branch::query()
            ->withTrashed()
            ->find($listing->branch_id);

        abort_if($branch === null || $branch->trashed(), 404);

        $organization = $branch->organization()->first();

        abort_if($organization === null, 404);
        abort_unless(
            $branch->status === BranchStatus::Active
            && $organization->status === OrganizationStatus::Active,
            404,
        );

        $reporterToken = $request->header('X-Reporter-Token');
        $token = is_string($reporterToken) && $reporterToken !== ''
            ? $reporterToken
            : (string) $request->ip();

        $report = $submitAvailabilityReport->handle(
            $listing,
            ReportReason::from((string) $request->validated('reason')),
            $request->validated('note') !== null ? (string) $request->validated('note') : null,
            hash('sha256', $token),
        );

        return (new PublicAvailabilityReportResource($report))
            ->response()
            ->setStatusCode(201);
    }
}
