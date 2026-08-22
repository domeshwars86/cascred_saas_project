<?php

namespace App\Providers;

use App\Domains\Shared\Services\CurrentCompany;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CurrentCompany::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Domain models live under App\Domains\<Domain>\Models\<Name> rather than
        // the flat App\Models\<Name> Laravel assumes by default, so the built-in
        // factory-name guesser (which mirrors the model's namespace under
        // Database\Factories) can't find them. Factories stay flat in
        // database/factories/, so resolve purely by class basename instead -
        // this covers every current and future domain model in one place.
        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'Database\\Factories\\'.class_basename($modelName).'Factory'
        );

        // Laravel's pagination views default to Tailwind; set once here so
        // every current and future ->links() call renders Bootstrap 5,
        // matching the frontend stack decision - not something each view
        // should need to remember individually.
        Paginator::useBootstrapFive();
    }
}
