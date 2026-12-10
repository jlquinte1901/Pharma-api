<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Notifications\StaleStockReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

final class RemindStaleStock extends Command
{
    protected $signature = 'stock:remind-stale';

    protected $description = 'Notify organization owners about stale inventory confirmations';

    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('tenancy.stale_stock_days', 7));

        // System job: group stale items by tenant before re-establishing context.
        $staleByOrganization = DB::table('inventory_items')
            ->whereNull('deleted_at')
            ->where(function ($query) use ($cutoff): void {
                $query->whereNull('last_stock_confirmed_at')
                    ->orWhere('last_stock_confirmed_at', '<', $cutoff);
            })
            ->selectRaw('organization_id, count(*) as stale_count')
            ->groupBy('organization_id')
            ->get();

        $notified = 0;

        foreach ($staleByOrganization as $row) {
            $organization = Organization::query()
                ->whereKey($row->organization_id)
                ->first();

            if ($organization === null) {
                continue;
            }

            $owners = User::query()
                ->whereHas('memberships', function ($query) use ($organization): void {
                    $query->where('organization_id', $organization->getKey())
                        ->where('role', TenantRole::Owner->value);
                })
                ->get();

            if ($owners->isEmpty()) {
                continue;
            }

            Notification::send($owners, new StaleStockReminderNotification($organization, (int) $row->stale_count));

            AuditLog::record(
                null,
                AuditAction::STALE_STOCK_REMINDER,
                null,
                [],
                ['stale_items' => (int) $row->stale_count],
                $organization,
            );

            $notified++;
        }

        $this->info("Sent stale-stock reminders for {$notified} organizations.");

        return self::SUCCESS;
    }
}
