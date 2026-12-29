<?php

namespace App\Providers;

use App\Support\Localization;
use Illuminate\Foundation\AliasLoader;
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
        // In Blade: Taal::route('pricing'), Taal::current() …
        AliasLoader::getInstance()->alias('Taal', Localization::class);
    }
}
