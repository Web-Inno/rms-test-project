<?php

namespace Tests\Feature;

use App\Events\OrderRealtimeUpdated;
use App\Events\ReservationAvailabilityChanged;
use App\Events\ReservationRealtimeUpdated;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RealtimeReservationBroadcastTest extends TestCase
{
    use RefreshDatabase;

    public function test_reservation_hold_broadcasts_after_commit_without_customer_details(): void
    {
        Event::fake([ReservationRealtimeUpdated::class, ReservationAvailabilityChanged::class]);
        $table = Table::create(['name' => '8', 'capacity' => 4, 'status' => 'available']);

        $reservation = Reservation::create([
            'table_id' => $table->id,
            'customer_name' => 'Private Customer',
            'customer_phone' => '0999999999',
            'party_size' => 2,
            'reservation_date' => now()->addDay()->toDateString(),
            'start_time' => now()->addDay(),
            'end_time' => now()->addDay()->addMinutes(90),
            'status' => Reservation::STATUS_PENDING_REVIEW,
        ]);

        Event::assertDispatched(ReservationRealtimeUpdated::class, function ($event) use ($reservation) {
            $payload = $event->broadcastWith();
            $channels = array_map(fn ($channel) => $channel->name, $event->broadcastOn());

            return $channels === ['private-admin.reservations', 'reservation.'.$reservation->access_token]
                && ! array_key_exists('customer_name', $payload)
                && ! array_key_exists('customer_phone', $payload);
        });
        Event::assertDispatched(ReservationAvailabilityChanged::class);
    }

    public function test_rolled_back_reservation_does_not_broadcast(): void
    {
        Event::fake([ReservationRealtimeUpdated::class, ReservationAvailabilityChanged::class]);
        $table = Table::create(['name' => '9', 'capacity' => 4, 'status' => 'available']);

        try {
            DB::transaction(function () use ($table) {
                Reservation::create([
                    'table_id' => $table->id, 'customer_name' => 'No Event', 'customer_phone' => '091',
                    'party_size' => 2, 'reservation_date' => now()->addDay()->toDateString(),
                    'start_time' => now()->addDay(), 'end_time' => now()->addDay()->addMinutes(90),
                    'status' => Reservation::STATUS_PENDING_REVIEW,
                ]);
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {
        }

        Event::assertNotDispatched(ReservationRealtimeUpdated::class);
        Event::assertNotDispatched(ReservationAvailabilityChanged::class);
    }

    public function test_only_staff_can_authorize_staff_realtime_channels(): void
    {
        config(['broadcasting.default' => 'reverb']);
        $customer = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['private-admin.reservations', 'private-kitchen.orders'] as $channel) {
            $this->actingAs($customer)->postJson('/broadcasting/auth', ['socket_id' => '1.1', 'channel_name' => $channel])->assertForbidden();
            $this->actingAs($admin)->postJson('/broadcasting/auth', ['socket_id' => '1.1', 'channel_name' => $channel])->assertOk();
        }
    }

    public function test_paid_order_transition_is_sent_to_kitchen_after_commit(): void
    {
        Event::fake([OrderRealtimeUpdated::class]);
        $order = Order::create([
            'order_number' => 'ORD-KITCHEN', 'order_type' => 'pickup', 'status' => 'pending',
            'subtotal' => 1000, 'payment_method' => 'mmqr', 'payment_status' => 'verified',
        ]);
        $order->update(['status' => 'in_progress']);

        Event::assertDispatched(OrderRealtimeUpdated::class, function ($event) use ($order) {
            return $event->order->id === $order->id
                && in_array('private-kitchen.orders', array_map(fn ($channel) => $channel->name, $event->broadcastOn()), true);
        });
    }
}
