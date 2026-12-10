<?php

declare(strict_types=1);

namespace App\Domain\Imports\Jobs;

use App\Domain\Imports\Actions\LoadInventoryImport;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class LoadInventoryImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public readonly string $importId,
        public readonly string $actorId,
    ) {}

    public function handle(LoadInventoryImport $load): void
    {
        $actor = User::query()->find($this->actorId);

        if ($actor === null) {
            return;
        }

        $load->handle($this->importId, $actor);
    }
}
