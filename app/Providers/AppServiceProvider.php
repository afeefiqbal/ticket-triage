<?php

namespace App\Providers;

use App\Triage\GradientTriager;
use App\Triage\TicketTriager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TicketTriager::class, fn () => new GradientTriager(
            apiKey: config('services.gradient.key'),
            model: config('services.gradient.model'),
            baseUrl: config('services.gradient.base_url'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
