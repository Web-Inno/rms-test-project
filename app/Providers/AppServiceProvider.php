<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Reservation;
use App\Models\ReservationDepositRule;
use App\Models\Table;
use App\Services\RealtimeBroadcaster;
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
        Order::created(fn (Order $order) => RealtimeBroadcaster::order($order, 'created'));
        Order::updated(fn (Order $order) => RealtimeBroadcaster::order($order, 'updated'));

        Reservation::created(fn (Reservation $reservation) => RealtimeBroadcaster::reservation($reservation, 'held'));
        Reservation::updated(fn (Reservation $reservation) => RealtimeBroadcaster::reservation($reservation, 'updated'));

        Table::updated(fn () => RealtimeBroadcaster::availability('table_eligibility_changed'));
        ReservationDepositRule::saved(fn () => RealtimeBroadcaster::availability('deposit_rules_changed'));
    }
}
