<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class HandleIdempotency
{
    private const int TTL_HOURS = 24;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || $key === '') {
            return $next($request);
        }

        if (! Str::isUuid($key)) {
            return response()->json([
                'message' => 'The Idempotency-Key header must be a UUID.',
                'code' => 'validation_failed',
                'errors' => ['idempotency_key' => ['The Idempotency-Key header must be a UUID.']],
                'request_id' => $request->attributes->get('request_id'),
            ], 422);
        }

        $cacheKey = $this->cacheKey($request, $key);
        $bodyHash = hash('sha256', $request->getContent());
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            if (($cached['body_hash'] ?? null) !== $bodyHash) {
                return response()->json([
                    'message' => 'This Idempotency-Key was already used with a different request body.',
                    'code' => 'idempotency_key_reused',
                    'request_id' => $request->attributes->get('request_id'),
                ], 409);
            }

            return response(
                $cached['content'] ?? '',
                (int) ($cached['status'] ?? 200),
                [
                    'Content-Type' => $cached['content_type'] ?? 'application/json',
                    'X-Idempotency-Replayed' => 'true',
                ],
            );
        }

        $response = $next($request);

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            Cache::put($cacheKey, [
                'body_hash' => $bodyHash,
                'status' => $response->getStatusCode(),
                'content' => $response->getContent(),
                'content_type' => $response->headers->get('Content-Type', 'application/json'),
            ], now()->addHours(self::TTL_HOURS));
        }

        return $response;
    }

    private function cacheKey(Request $request, string $key): string
    {
        return 'idempotency:'.sha1(implode('|', [
            (string) $request->user()?->getAuthIdentifier(),
            $request->method(),
            $request->path(),
            $key,
        ]));
    }
}
