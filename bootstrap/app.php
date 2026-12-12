<?php

declare(strict_types=1);

use App\Domain\Discovery\Exceptions\GeocodingFailedException;
use App\Domain\Discovery\Exceptions\GeocodingUnavailableException;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Exceptions\InventoryNotMatchedException;
use App\Domain\Tenancy\Exceptions\BranchLocationMissingException;
use App\Domain\Tenancy\Exceptions\OrganizationActivationException;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureOrganizationMembership;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\HandleIdempotency;
use App\Http\Middleware\PublicCacheHeaders;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->append(AssignRequestId::class);
        $middleware->append(SecurityHeaders::class);

        $trustedProxies = env('TRUSTED_PROXIES');

        if (is_string($trustedProxies) && $trustedProxies !== '') {
            $middleware->trustProxies(at: array_map('trim', explode(',', $trustedProxies)));
        }
        $middleware->api(prepend: [ForceJsonResponse::class]);

        $middleware->alias([
            'tenant' => EnsureOrganizationMembership::class,
            'require-2fa' => RequireTwoFactor::class,
            'platform-admin' => EnsurePlatformAdmin::class,
            'idempotent' => HandleIdempotency::class,
            'public-cache' => PublicCacheHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => 'Unauthenticated.',
                'code' => 'unauthenticated',
                'request_id' => $request->attributes->get('request_id'),
            ], 401);
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => 'This action is unauthorized.',
                'code' => 'forbidden',
                'request_id' => $request->attributes->get('request_id'),
            ], 403);
        });

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'validation_failed',
                'errors' => $exception->errors(),
                'request_id' => $request->attributes->get('request_id'),
            ], 422);
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => 'Resource not found.',
                'code' => 'not_found',
                'request_id' => $request->attributes->get('request_id'),
            ], 404);
        });

        $exceptions->render(function (OrganizationActivationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'organization_not_activatable',
                'request_id' => $request->attributes->get('request_id'),
            ], 409);
        });

        $exceptions->render(function (BranchLocationMissingException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'branch_location_missing',
                'request_id' => $request->attributes->get('request_id'),
            ], 409);
        });

        $exceptions->render(function (GeocodingUnavailableException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => 'Geocoding is not configured.',
                'code' => 'geocoder_unavailable',
                'request_id' => $request->attributes->get('request_id'),
            ], 503);
        });

        $exceptions->render(function (GeocodingFailedException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => 'The geocoding provider is unavailable.',
                'code' => 'geocoder_failed',
                'request_id' => $request->attributes->get('request_id'),
            ], 502);
        });

        $exceptions->render(function (InsufficientStockException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'insufficient_stock',
                'request_id' => $request->attributes->get('request_id'),
            ], 422);
        });

        $exceptions->render(function (InventoryNotMatchedException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'inventory_not_matched',
                'request_id' => $request->attributes->get('request_id'),
            ], 422);
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => 'Too many requests.',
                'code' => 'rate_limited',
                'request_id' => $request->attributes->get('request_id'),
            ], 429, $exception->getHeaders());
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $exception->getStatusCode();
            $code = match ($status) {
                401 => 'unauthenticated',
                403 => 'forbidden',
                404 => 'not_found',
                409 => 'conflict',
                429 => 'rate_limited',
                default => 'http_error',
            };

            return response()->json([
                'message' => $exception->getMessage() !== '' ? $exception->getMessage() : (Response::$statusTexts[$status] ?? 'Request failed.'),
                'code' => $code,
                'request_id' => $request->attributes->get('request_id'),
            ], $status, $exception->getHeaders());
        });

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => config('app.debug') ? $exception->getMessage() : 'Server error.',
                'code' => 'server_error',
                'request_id' => $request->attributes->get('request_id'),
            ], 500);
        });
    })->create();
