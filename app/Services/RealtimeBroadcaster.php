<?php

namespace App\Services;

use App\Events\OrderRealtimeUpdated;
use App\Events\ReservationAvailabilityChanged;
use App\Events\ReservationRealtimeUpdated;
use App\Models\Order;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;

class RealtimeBroadcaster
{
    /** Dispatching after commit makes a WebSocket message a notification, never the source of truth. */
    public static function order(Order $order, string $action): void
    {
        self::afterCommit(fn () => event(new OrderRealtimeUpdated($order->fresh(), $action)));
    }

    public static function reservation(Reservation $reservation, string $action): void
    {
        self::afterCommit(function () use ($reservation, $action) {
            $current = $reservation->fresh();
            if ($current) {
                event(new ReservationRealtimeUpdated($current, $action));
            }
        });
        self::availability($action);
    }

    public static function availability(string $reason): void
    {
        self::afterCommit(fn () => event(new ReservationAvailabilityChanged($reason)));
    }

    private static function afterCommit(callable $callback): void
    {
        DB::afterCommit(function () use ($callback) {
            try {
                $callback();
            } catch (\Throwable $exception) {
                // A Reverb outage must not turn a committed order/reservation into a failed request.
                report($exception);
            }
        });
    }
}
