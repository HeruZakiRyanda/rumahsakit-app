<?php

namespace App\Providers;

use App\Models\ItemResep;
use App\Models\Pasien;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Resep;
use App\Observers\ActivityLogObserver;
use App\Policies\PasienPolicy;
use App\Policies\PendaftaranPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(Pendaftaran::class, PendaftaranPolicy::class);
        Gate::policy(Pasien::class, PasienPolicy::class);

        Pasien::observe(ActivityLogObserver::class);
        Pendaftaran::observe(ActivityLogObserver::class);
        Pemeriksaan::observe(ActivityLogObserver::class);
        Resep::observe(ActivityLogObserver::class);
        ItemResep::observe(ActivityLogObserver::class);

        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
