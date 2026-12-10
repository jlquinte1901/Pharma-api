<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Imports\Actions\ApproveInventoryImport;
use App\Domain\Imports\Actions\CancelInventoryImport;
use App\Domain\Imports\Actions\ConfirmImportRowMatch;
use App\Domain\Imports\Actions\PreviewInventoryImport;
use App\Domain\Imports\Actions\UploadInventoryImport;
use App\Domain\Imports\Enums\ImportMode;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Imports\Models\InventoryImportRow;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\ApproveInventoryImportRequest;
use App\Http\Requests\Tenant\ImportIndexRequest;
use App\Http\Requests\Tenant\ImportRowIndexRequest;
use App\Http\Requests\Tenant\MatchImportRowRequest;
use App\Http\Requests\Tenant\StoreInventoryImportRequest;
use App\Http\Requests\Tenant\UpdateImportMappingRequest;
use App\Http\Resources\ImportResource;
use App\Http\Resources\ImportRowResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class InventoryImportController extends Controller
{
    public function index(ImportIndexRequest $request, Organization $organization, Branch $branch): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = InventoryImport::query()
            ->where('organization_id', $organization->getKey())
            ->where('branch_id', $branch->getKey())
            ->with(['branch', 'uploader']);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->validated('status'));
        }

        if ($request->filled('mode')) {
            $query->where('mode', (string) $request->validated('mode'));
        }

        return ImportResource::collection(
            $query->latest('created_at')->paginate($perPage)->withQueryString(),
        );
    }

    public function store(
        StoreInventoryImportRequest $request,
        Organization $organization,
        Branch $branch,
        UploadInventoryImport $upload,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $import = $upload->handle(
            $organization,
            $branch,
            $request->file('file'),
            ImportMode::from((string) $request->validated('mode')),
            $user,
        );

        return (new ImportResource($import->load(['branch', 'uploader'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        Request $request,
        Organization $organization,
        Branch $branch,
        InventoryImport $import,
    ): ImportResource {
        $this->authorize('view', [$import, $branch]);
        $this->ensureBelongsToBranch($import, $organization, $branch);

        return new ImportResource($import->load(['branch', 'uploader']));
    }

    public function rows(
        ImportRowIndexRequest $request,
        Organization $organization,
        Branch $branch,
        InventoryImport $import,
    ): AnonymousResourceCollection {
        $this->ensureBelongsToBranch($import, $organization, $branch);
        $perPage = (int) ($request->validated('per_page') ?? (int) config('imports.preview_page_size', 50));

        $query = InventoryImportRow::query()
            ->where('import_id', $import->getKey())
            ->with(['medicine', 'product'])
            ->orderBy('row_number');

        if ($request->filled('action')) {
            $query->where('action', (string) $request->validated('action'));
        }

        if ($request->filled('match_status')) {
            $query->where('match_status', (string) $request->validated('match_status'));
        }

        return ImportRowResource::collection(
            $query->paginate($perPage)->withQueryString(),
        );
    }

    public function matchRow(
        MatchImportRowRequest $request,
        Organization $organization,
        Branch $branch,
        InventoryImport $import,
        InventoryImportRow $row,
        ConfirmImportRowMatch $confirm,
    ): ImportRowResource {
        $this->ensureBelongsToBranch($import, $organization, $branch);

        /** @var User $user */
        $user = $request->user();

        $row = $confirm->handle(
            $organization,
            $import,
            $row,
            (string) $request->validated('medicine_id'),
            $request->filled('product_id') ? (string) $request->validated('product_id') : null,
            $user,
        );

        return new ImportRowResource($row);
    }

    public function mapping(
        UpdateImportMappingRequest $request,
        Organization $organization,
        Branch $branch,
        InventoryImport $import,
        PreviewInventoryImport $preview,
    ): ImportResource {
        $this->ensureBelongsToBranch($import, $organization, $branch);

        $import = $preview->handle($import, (array) $request->validated('mapping'));

        return new ImportResource($import->load(['branch', 'uploader']));
    }

    public function approve(
        ApproveInventoryImportRequest $request,
        Organization $organization,
        Branch $branch,
        InventoryImport $import,
        ApproveInventoryImport $approve,
    ): ImportResource {
        $this->ensureBelongsToBranch($import, $organization, $branch);

        /** @var User $user */
        $user = $request->user();

        $import = $approve->handle(
            $organization,
            $import,
            $user,
            (bool) ($request->validated('force') ?? false),
        );

        return new ImportResource($import->load(['branch', 'uploader']));
    }

    public function cancel(
        Request $request,
        Organization $organization,
        Branch $branch,
        InventoryImport $import,
        CancelInventoryImport $cancel,
    ): Response {
        $this->authorize('cancel', [$import, $branch]);
        $this->ensureBelongsToBranch($import, $organization, $branch);

        /** @var User $user */
        $user = $request->user();
        $cancel->handle($organization, $import, $user);

        return response()->noContent();
    }

    private function ensureBelongsToBranch(
        InventoryImport $import,
        Organization $organization,
        Branch $branch,
    ): void {
        if ($import->organization_id !== $organization->getKey() || $import->branch_id !== $branch->getKey()) {
            abort(404);
        }
    }
}
