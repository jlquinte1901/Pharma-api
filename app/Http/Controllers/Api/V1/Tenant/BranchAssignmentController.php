<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Tenancy\Actions\AssignStaffToBranch;
use App\Domain\Tenancy\Actions\RemoveBranchAssignment;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\BranchAssignment;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreBranchAssignmentRequest;
use App\Http\Resources\BranchAssignmentResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class BranchAssignmentController extends Controller
{
    public function index(Request $request, Organization $organization, Branch $branch): AnonymousResourceCollection
    {
        $this->authorize('manageAssignments', $branch);

        $assignments = $branch->assignments()
            ->with(['branch', 'user'])
            ->orderBy('created_at')
            ->get();

        return BranchAssignmentResource::collection($assignments);
    }

    public function store(
        StoreBranchAssignmentRequest $request,
        Organization $organization,
        Branch $branch,
        AssignStaffToBranch $assignStaffToBranch,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $staff = User::query()->findOrFail((string) $request->validated('user_id'));

        $assignment = $assignStaffToBranch->handle($branch, $organization, $staff, $actor);

        return (new BranchAssignmentResource($assignment))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(
        Request $request,
        Organization $organization,
        Branch $branch,
        BranchAssignment $assignment,
        RemoveBranchAssignment $removeBranchAssignment,
    ): Response {
        $this->authorize('manageAssignments', $branch);

        /** @var User $actor */
        $actor = $request->user();

        $removeBranchAssignment->handle($assignment, $organization, $actor);

        return response()->noContent();
    }
}
