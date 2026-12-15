<?php

namespace App\Providers;

use Illuminate\Foundation\DevCommands;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // `php artisan dev` runs no queue worker while jobs run inline, as in production.
        if (config('queue.default') === 'sync') {
            DevCommands::except('queue');
        }
    }
}
