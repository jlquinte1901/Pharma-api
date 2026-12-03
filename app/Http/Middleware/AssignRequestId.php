<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->requestId($request);

        $request->attributes->set('request_id', $requestId);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }

    private function requestId(Request $request): string
    {
        $provided = (string) $request->header('X-Request-Id', '');

        if (preg_match('/^[A-Za-z0-9._-]{1,64}$/', $provided) === 1) {
            return $provided;
        }

        return (string) Str::uuid();
    }
}
