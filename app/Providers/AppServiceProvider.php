<?php

namespace App\Providers;

use App\Exports\Support\FormulaSafeValueBinder;
use App\Helpers\RoleHelper;
use App\Http\Middleware\EnsureModuleAccess;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\ApprovalAssignment;
use App\Models\CapacityStation;
use App\Models\Division;
use App\Models\Document;
use App\Models\IctFinding;
use App\Models\JobCategory;
use App\Models\ManualDocument;
use App\Models\MasterEntry;
use App\Models\Position;
use App\Models\RoleTier;
use App\Models\SelfAudit;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Services\Acsc\AcscFleetService;
use App\Services\Acsc\AcscRotationStatusService;
use App\Services\Dja\DjaIngestor;
use App\Services\Roster\RosterManpowerService;
use App\Support\ScrollPaginator;
use App\Support\Security\LivewireSecurityGuard;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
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
        $this->app->scoped(AcscRotationStatusService::class);
        $this->app->scoped(AcscFleetService::class);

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
        foreach ([
            User::class,
            Airport::class,
            Aircraft::class,
            JobCategory::class,
            Division::class,
            Position::class,
            CapacityStation::class,
            MasterEntry::class,
            RoleTier::class,
            ApprovalAssignment::class,
            AcscInspection::class,
            SelfAudit::class,
            IctFinding::class,
            Document::class,
            ManualDocument::class,
        ] as $audited) {
            $audited::observe(AuditObserver::class);
        }

        RateLimiter::for('login', function (Request $request) {
            return [
                Limit::perMinute(5)->by(strtolower((string) $request->input('nik', '')).'|'.$request->ip()),
                Limit::perMinute(15)->by($request->ip()),
            ];
        });

        RateLimiter::for('exports', function (Request $request) {
            return Limit::perMinute(15)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('imports', function (Request $request) {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('downloads', function (Request $request) {
            return Limit::perMinute(30)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('webhooks', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        Password::defaults(function (): Password {
            return Password::min(8)->letters()->numbers();
        });

        Cell::setValueBinder(new FormulaSafeValueBinder);

        EloquentBuilder::macro('scrollPaginate', function (
            int $perPage = 25,
            array $columns = ['*'],
            string $pageName = 'page',
            int $maxRows = ScrollPaginator::MAX_ROWS
        ): LengthAwarePaginator {
            /** @var EloquentBuilder $this */
            return ScrollPaginator::fromBuilder($this, $perPage, $columns, $pageName, $maxRows);
        });

        QueryBuilder::macro('scrollPaginate', function (
            int $perPage = 25,
            array $columns = ['*'],
            string $pageName = 'page',
            int $maxRows = ScrollPaginator::MAX_ROWS
        ): LengthAwarePaginator {
            /** @var QueryBuilder $this */
            return ScrollPaginator::fromBuilder($this, $perPage, $columns, $pageName, $maxRows);
        });

        LivewireSecurityGuard::register();

        Livewire::addPersistentMiddleware([
            EnsurePasswordIsChanged::class,
            EnsureModuleAccess::class,
            RoleMiddleware::class,
            PermissionMiddleware::class,
            RoleOrPermissionMiddleware::class,
        ]);
    }
}
