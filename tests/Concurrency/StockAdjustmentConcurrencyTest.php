<?php

declare(strict_types=1);

use App\Domain\Inventory\Models\StockMovement;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

uses(TestCase::class, DatabaseMigrations::class);

/**
 * @return array<string, string>
 */
function inventoryProcessEnvironment(): array
{
    $database = config('database.connections.pgsql');

    return [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'pgsql',
        'DB_HOST' => (string) $database['host'],
        'DB_PORT' => (string) $database['port'],
        'DB_DATABASE' => (string) $database['database'],
        'DB_USERNAME' => (string) $database['username'],
        'DB_PASSWORD' => (string) $database['password'],
        'CACHE_STORE' => 'array',
        'MAIL_MAILER' => 'array',
        'QUEUE_CONNECTION' => 'sync',
    ];
}

/**
 * @return array{0: string, 1: string}
 */
function adjustStockCommand(string $itemId, int $delta, string $userId): array
{
    return [
        PHP_BINARY,
        base_path('artisan'),
        'inventory:adjust',
        $itemId,
        '--type=sale_adjustment',
        '--reason=Concurrency test',
        '--',
        (string) $delta,
        $userId,
    ];
}

it('never loses a movement or drives stock negative under concurrent adjustments', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $item = inventoryItemFor($branch, $owner, ['quantity' => 1]);

    $environment = inventoryProcessEnvironment();
    $command = adjustStockCommand($item->getKey(), -1, $owner->getKey());

    $first = Process::path(base_path())->env($environment)->start($command);
    $second = Process::path(base_path())->env($environment)->start($command);

    $firstResult = $first->wait();
    $secondResult = $second->wait();

    $exitCodes = [$firstResult->exitCode(), $secondResult->exitCode()];
    sort($exitCodes);

    $item->refresh();

    expect($item->quantity)->toBe(0)
        ->and(StockMovement::query()->where('inventory_item_id', $item->getKey())->where('type', 'sale_adjustment')->count())->toBe(1)
        ->and(StockMovement::query()->where('inventory_item_id', $item->getKey())->where('type', 'sale_adjustment')->where('quantity_after', '<', 0)->count())->toBe(0)
        ->and($exitCodes)->toBe([0, 1]);
});

it('applies both concurrent adjustments when enough stock exists', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $item = inventoryItemFor($branch, $owner, ['quantity' => 10]);

    $environment = inventoryProcessEnvironment();
    $command = adjustStockCommand($item->getKey(), -3, $owner->getKey());

    $first = Process::path(base_path())->env($environment)->start($command);
    $second = Process::path(base_path())->env($environment)->start($command);

    $firstResult = $first->wait();
    $secondResult = $second->wait();

    $item->refresh();

    expect($item->quantity)->toBe(4)
        ->and($firstResult->exitCode())->toBe(0)
        ->and($secondResult->exitCode())->toBe(0)
        ->and(StockMovement::query()->where('inventory_item_id', $item->getKey())->where('type', 'sale_adjustment')->count())->toBe(2)
        ->and(StockMovement::query()->where('inventory_item_id', $item->getKey())->where('quantity_after', '<', 0)->count())->toBe(0);
});
