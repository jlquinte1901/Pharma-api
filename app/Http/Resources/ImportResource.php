<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Imports\Models\InventoryImport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InventoryImport
 */
final class ImportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'mode' => $this->mode->value,
            'status' => $this->status->value,
            'branch' => (new BranchSummaryResource($this->branch))->resolve($request),
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'file_hash' => $this->file_hash,
            'header_row' => $this->header_row,
            'column_mapping' => $this->column_mapping,
            'total_rows' => $this->total_rows,
            'counts' => [
                'create' => $this->create_count,
                'update' => $this->update_count,
                'skip' => $this->skip_count,
                'reject' => $this->reject_count,
            ],
            'error_summary' => $this->error_summary,
            'failure_message' => $this->failure_message,
            'uploaded_by' => $this->uploader !== null
                ? (new UserSummaryResource($this->uploader))->resolve($request)
                : null,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
