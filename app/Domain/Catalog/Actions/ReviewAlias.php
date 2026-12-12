<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Catalog\Enums\AliasStatus;
use App\Domain\Catalog\Models\MedicineAlias;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ReviewAlias
{
    public function handle(MedicineAlias $alias, AliasStatus $status, User $actor): MedicineAlias
    {
        return DB::transaction(function () use ($alias, $status, $actor): MedicineAlias {
            $before = ['status' => $alias->status->value];
            $alias->forceFill(['status' => $status])->save();

            AuditLog::record(
                $actor,
                AuditAction::CATALOG_ALIAS_REVIEWED,
                $alias,
                $before,
                ['status' => $status->value],
            );

            return $alias->refresh()->load(['medicine.products', 'product.medicine']);
        });
    }
}
