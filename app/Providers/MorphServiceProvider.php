<?php

namespace App\Providers;

use App\Models\Car;
use App\Models\Contact;
use App\Models\Contract;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class MorphServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        Relation::morphMap([
            'contracts' => Contract::class,
            'cars' => Car::class,
            'contacts' => Contact::class,
        ]);
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        //
    }
}
