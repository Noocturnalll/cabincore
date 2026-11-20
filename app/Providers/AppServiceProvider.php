<?php

namespace App\Providers;

use App\Helpers\RoleHelper;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\CapacityStation;
use App\Models\Division;
use App\Models\JobCategory;
use App\Models\MasterEntry;
use App\Models\Position;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Services\Dja\DjaIngestor;
use App\Services\Roster\RosterManpowerService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        @ini_set('memory_limit', '512M');

        // One ingestor per request/command so the Excel import and the caller share the same counters
        $this->app->singleton(DjaIngestor::class);
        $this->app->scoped(RosterManpowerService::class);

        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Super Admin is allowed everything, so a permission added later never locks the owner out
        Gate::before(fn ($user) => $user->hasRole(RoleHelper::SUPER_ADMIN) ? true : null);

        // Who changed accounts and the masters the numbers are measured against
        foreach ([User::class, Airport::class, Aircraft::class, JobCategory::class,
            Division::class, Position::class, CapacityStation::class, MasterEntry::class] as $audited) {
            $audited::observe(AuditObserver::class);
        }

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinutes(3, 5)->by($request->ip());
        });

        Livewire::addPersistentMiddleware([
            EnsurePasswordIsChanged::class,
            RoleMiddleware::class,
            PermissionMiddleware::class,
            RoleOrPermissionMiddleware::class,
        ]);
    }
}
