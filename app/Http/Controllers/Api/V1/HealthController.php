<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use Dedoc\Scramble\Attributes\Response as ResponseAttribute;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final class HealthController
{
    #[ResponseAttribute(status: 200, type: 'array{status: string, checks: array<string, string>, app: string, environment: string, generated_at: string}')]
    #[ResponseAttribute(status: 503, type: 'array{status: string, checks: array<string, string>, app: string, environment: string, generated_at: string}')]
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->check(fn (): bool => DB::select('select 1') !== []),
            'cache' => $this->check(function (): bool {
                $key = 'health:'.Str::uuid();
                Cache::put($key, 'ok', 10);
                $ok = Cache::get($key) === 'ok';
                Cache::forget($key);

                return $ok;
            }),
            'storage' => $this->check(function (): bool {
                $disk = Storage::disk((string) config('imports.disk', 'local'));
                $path = '.health-'.Str::uuid();
                $disk->put($path, 'ok');
                $ok = $disk->exists($path);
                $disk->delete($path);

                return $ok;
            }),
        ];

        $healthy = ! in_array('failed', $checks, true);

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'checks' => $checks,
            'app' => (string) config('app.name'),
            'environment' => (string) config('app.env'),
            'generated_at' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }

    /**
     * @param  callable(): bool  $check
     */
    private function check(callable $check): string
    {
        try {
            return $check() ? 'ok' : 'failed';
        } catch (Throwable) {
            return 'failed';
        }
    }
}
