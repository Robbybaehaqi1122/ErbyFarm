<?php

namespace App\Modules\Farm\Providers;

use App\Modules\Farm\Models\Farm;
use App\Modules\Farm\Models\House;
use App\Modules\Farm\Policies\FarmPolicy;
use App\Modules\Farm\Policies\HousePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class FarmServiceProvider extends ServiceProvider
{
    /**
     * Register module bindings.
     */
    public function register(): void
    {
        //
    }

    /**
     * Register policies for this module.
     */
    public function boot(): void
    {
        Gate::policy(Farm::class, FarmPolicy::class);
        Gate::policy(House::class, HousePolicy::class);
    }
}
