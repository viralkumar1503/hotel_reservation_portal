<?php

namespace App\Providers;

use App\Support\HotelAccess;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        Schema::defaultStringLength(191);

        View::composer('partials.header', function ($view) {
            if (! auth()->check()) {
                return;
            }

            $view->with([
                'accessibleHotels' => HotelAccess::hotels(),
                'currentHotel' => HotelAccess::currentHotel(),
            ]);
        });
    }
}
