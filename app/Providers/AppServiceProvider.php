<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Imports\Policies\InventoryImportPolicy;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Policies\InventoryItemPolicy;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Domain\Tenancy\Policies\BranchPolicy;
use App\Domain\Tenancy\Policies\MembershipPolicy;
use App\Domain\Tenancy\Policies\OrganizationPolicy;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Monolog\LogRecord;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::policy(Organization::class, OrganizationPolicy::class);
        Gate::policy(Membership::class, MembershipPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(InventoryItem::class, InventoryItemPolicy::class);
        Gate::policy(InventoryImport::class, InventoryImportPolicy::class);

        Password::defaults(fn (): Password => $this->app->runningUnitTests()
            ? Password::min(12)
            : Password::min(12)->uncompromised());

        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            $query = http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);

            return rtrim((string) config('app.frontend_url'), '/').'/reset-password?'.$query;
        });

        Log::pushProcessor(function (LogRecord $record): LogRecord {
            $request = app()->bound('request') ? request() : null;
            $record->extra['request_id'] = $request?->attributes->get('request_id');

            return $record;
        });

        RateLimiter::for('tenant', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(120)->by((string) $key);
        });

        RateLimiter::for('tenant-imports', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(10)->by('imports|'.$key);
        });

        RateLimiter::for('admin', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(120)->by('admin|'.$key);
        });

        RateLimiter::for('public-geocode', function (Request $request): Limit {
            return Limit::perMinute(30)->by('geocode|'.$request->ip());
        });

        RateLimiter::for('public-suggest', function (Request $request): Limit {
            return Limit::perMinute(60)->by('suggest|'.$request->ip());
        });

        RateLimiter::for('public-config', function (Request $request): Limit {
            return Limit::perMinute(60)->by('public-config|'.$request->ip());
        });

        RateLimiter::for('public-search', function (Request $request): Limit {
            return Limit::perMinute(30)->by('public-search|'.$request->ip());
        });

        RateLimiter::for('public-nearby', function (Request $request): Limit {
            return Limit::perMinute(60)->by('public-nearby|'.$request->ip());
        });

        RateLimiter::for('public-branch', function (Request $request): Limit {
            return Limit::perMinute(120)->by('public-branch|'.$request->ip());
        });

        RateLimiter::for('public-reports', function (Request $request): array {
            $reporterToken = $request->header('X-Reporter-Token');
            $tokenKey = is_string($reporterToken) && $reporterToken !== ''
                ? hash('sha256', $reporterToken)
                : $request->ip();

            return [
                Limit::perMinute(5)->by('public-report|'.$tokenKey),
                Limit::perMinute(20)->by('public-report-ip|'.$request->ip()),
            ];
        });
    }
}
