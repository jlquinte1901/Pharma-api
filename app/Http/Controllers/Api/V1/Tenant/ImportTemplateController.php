<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Imports\Models\ImportTemplate;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreImportTemplateRequest;
use App\Http\Resources\ImportTemplateResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class ImportTemplateController extends Controller
{
    public function index(Request $request, Organization $organization, Branch $branch): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [InventoryImport::class, $branch]);

        $templates = ImportTemplate::query()
            ->where('organization_id', $organization->getKey())
            ->where('branch_id', $branch->getKey())
            ->latest('created_at')
            ->get();

        return ImportTemplateResource::collection($templates);
    }

    public function store(
        StoreImportTemplateRequest $request,
        Organization $organization,
        Branch $branch,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $template = ImportTemplate::query()->create([
            'organization_id' => $organization->getKey(),
            'branch_id' => $branch->getKey(),
            'name' => (string) $request->validated('name'),
            'column_mapping' => (array) $request->validated('mapping'),
            'created_by' => $user->getKey(),
        ]);

        return (new ImportTemplateResource($template))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(
        Request $request,
        Organization $organization,
        Branch $branch,
        ImportTemplate $template,
    ): Response {
        $this->authorize('create', [InventoryImport::class, $branch]);

        if (
            $template->organization_id !== $organization->getKey()
            || $template->branch_id !== $branch->getKey()
        ) {
            abort(404);
        }

        $template->delete();

        return response()->noContent();
    }
}
