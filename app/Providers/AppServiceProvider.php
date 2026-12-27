<?php

namespace App\Providers;

use App\Legacy\IbsSettings;
use App\Models\Activity;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(IbsSettings::class, fn () => new IbsSettings);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuditLog();

        Gate::before(function (User $user): ?bool {
            return $user->hasRole('admin') ? true : null;
        });
    }

    /**
     * Konteks request dan event autentikasi untuk log aktivitas pengguna.
     */
    protected function configureAuditLog(): void
    {
        Activity::creating(function (Activity $activity): void {
            app(AuditLogger::class)->enrich($activity);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
