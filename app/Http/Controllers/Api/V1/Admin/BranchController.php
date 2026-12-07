<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Tenancy\Actions\UpdateBranchStatus;
use App\Domain\Tenancy\Actions\VerifyBranchLocation;
use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Http\Requests\Admin\UpdateBranchStatusRequest;
use App\Http\Resources\BranchResource;
use App\Models\User;
use Illuminate\Http\Request;

final class BranchController
{
    public function updateStatus(
        UpdateBranchStatusRequest $request,
        Branch $branch,
        UpdateBranchStatus $updateBranchStatus,
    ): BranchResource {
        /** @var User $actor */
        $actor = $request->user();

        $branch = $updateBranchStatus->handle(
            $branch,
            BranchStatus::from((string) $request->validated('status')),
            $actor,
        );

        return new BranchResource($branch->load('hours'));
    }

    public function verifyLocation(
        Request $request,
        Branch $branch,
        VerifyBranchLocation $verifyBranchLocation,
    ): BranchResource {
        /** @var User $actor */
        $actor = $request->user();

        $branch = $verifyBranchLocation->handle($branch, $actor);

        return new BranchResource($branch->load('hours'));
    }
}
