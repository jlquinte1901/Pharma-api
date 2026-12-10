<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Discovery\Models\SearchEvent;
use App\Domain\Tenancy\Models\Invitation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PruneData extends Command
{
    protected $signature = 'data:prune';

    protected $description = 'Expire old invitations, anonymized search events, and audit logs';

    public function handle(): int
    {
        $invitations = Invitation::query()
            ->withoutGlobalScope('organization')
            ->where('expires_at', '<', now()->subDays((int) config('tenancy.invitation_retention_days', 30)))
            ->delete();

        $searchEvents = SearchEvent::query()
            ->where('created_at', '<', now()->subDays((int) config('tenancy.search_events_retention_days', 30)))
            ->delete();

        // Retention pruning is a system operation; audit rows remain append-only at the application layer.
        $auditLogs = DB::table('audit_logs')
            ->where('created_at', '<', now()->subDays((int) config('tenancy.audit_log_retention_days', 365)))
            ->delete();

        $this->info("Pruned {$invitations} invitations, {$searchEvents} search events, {$auditLogs} audit logs.");

        return self::SUCCESS;
    }
}
