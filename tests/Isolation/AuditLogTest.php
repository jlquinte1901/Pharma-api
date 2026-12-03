<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Models\User;

it('keeps audit logs append-only', function (): void {
    $user = User::factory()->create();
    $log = AuditLog::record($user, 'test.action', $user);

    expect(fn () => $log->update(['action' => 'tampered']))
        ->toThrow(LogicException::class)
        ->and(fn () => $log->delete())
        ->toThrow(LogicException::class);
});
