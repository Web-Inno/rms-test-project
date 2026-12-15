<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerCoupon;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PromotionRedemption;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationMealVoucherTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function createTable(string $name = 'R1'): Table
    {
        return Table::create([
            'name' => $name,
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
            'is_reservable' => true,
        ]);
    }

    private function createConfirmedReservation(Table $table, string $phone = '09123456789'): Reservation
    {
        $reservation = Reservation::create([
            'booking_reference' => 'RES-' . strtoupper(uniqid()),
            'table_id' => $table->id,
            'customer_name' => 'Hla Hla',
            'customer_phone' => $phone,
            'party_size' => 2,
            'reservation_date' => now()->toDateString(),
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(2),
            'duration_minutes' => 60,
            'buffer_minutes' => 15,
            'status' => Reservation::STATUS_CONFIRMED,
            'deposit_amount' => 10000,
            'deposit_paid_amount' => 10000,
            'deposit_status' => Reservation::DEPOSIT_PAID,
        ]);

        $reservation->tables()->sync([$table->id]);

        return $reservation;
    }

    public function test_admin_can_issue_meal_voucher_without_discounting_reservation_deposit(): void
    {
        $admin = $this->createAdmin();
        $table = $this->createTable('R1');
        $reservation = $this->createConfirmedReservation($table, '09123456789');

        $this->actingAs($admin)
            ->post(route('admin.reservations.meal-voucher', $reservation), [
                'discount_type' => 'percentage',
                'discount_value' => 10,
                'minimum_order_amount' => 5000,
                'validity_days' => 7,
                'restrict_to_reservation' => '1',
            ])
            ->assertRedirect();

        $voucher = CustomerCoupon::firstOrFail();
        $this->assertSame($reservation->id, $voucher->reservation_id);
        $this->assertStringStartsWith('RESV-', $voucher->coupon_code);

        // Reservation deposit is untouched
        $reservation->refresh();
        $this->assertSame('10000.00', (string) $reservation->deposit_amount);
        $this->assertSame('10000.00', (string) $reservation->deposit_paid_amount);
    }

    public function test_reservation_restricted_voucher_rejects_pickup_or_other_session_and_applies_pre_tax_on_linked_session(): void
    {
        $admin = $this->createAdmin();
        $table = $this->createTable('R2');
        $otherTable = $this->createTable('R3');
        $reservation = $this->createConfirmedReservation($table, '09222333444');

        Setting::setValue(Setting::TAX_ENABLED_KEY, '1');
        Setting::setValue(Setting::TAX_RATE_KEY, '5.00');

        $menu = Menu::create([
            'name' => 'Steak',
            'description' => 'Grilled',
            'price' => 10000,
            'category' => 'Mains',
            'is_available' => true,
            'stock_quantity' => 20,
        ]);

        // Issue reservation-restricted 20% voucher
        $this->actingAs($admin)
            ->post(route('admin.reservations.meal-voucher', $reservation), [
                'discount_type' => 'percentage',
                'discount_value' => 20,
                'minimum_order_amount' => 0,
                'validity_days' => 7,
                'restrict_to_reservation' => '1',
            ])
            ->assertRedirect();

        $voucher = CustomerCoupon::firstOrFail();

        // 1) Pickup order with same phone (even with spoofed reservation_id) must be rejected
        $this->postJson(route('orders.store'), [
            'order_type' => 'pickup',
            'customer_name' => 'Hla Hla',
            'customer_phone' => '09222333444',
            'coupon_code' => $voucher->coupon_code,
            'reservation_id' => $reservation->id,
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('coupon_code');

        // 2) Different table's session must be rejected
        $otherSession = TableSession::create([
            'table_id' => $otherTable->id,
            'join_code' => '9999',
            'status' => 'active',
            'opened_at' => now(),
        ]);
        $otherSession->tables()->sync([$otherTable->id]);

        $this->postJson(route('orders.store'), [
            'table_token' => $otherTable->public_token,
            'session_join_code' => '9999',
            'customer_name' => 'Hla Hla',
            'customer_phone' => '09222333444',
            'payment_method' => 'cash',
            'coupon_code' => $voucher->coupon_code,
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('coupon_code');

        // 3) Check in reservation -> creates linked TableSession
        $this->actingAs($admin)
            ->post(route('admin.reservations.checkin', $reservation))
            ->assertRedirect();

        $reservation->refresh();
        $session = TableSession::findOrFail($reservation->table_session_id);

        // Validate endpoint works with valid table_token + session_join_code
        $this->postJson(route('coupons.validate'), [
            'coupon_code' => $voucher->coupon_code,
            'customer_phone' => '09222333444',
            'items_subtotal' => 10000,
            'table_token' => $table->public_token,
            'session_join_code' => $session->join_code,
        ])->assertOk()->assertJson(['valid' => true, 'discount_amount' => 2000]);

        // Place dine-in order on linked session: 10000 - 2000 = 8000, + 5% tax (400) = 8400
        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'session_join_code' => $session->join_code,
            'customer_name' => 'Hla Hla',
            'customer_phone' => '09222333444',
            'payment_method' => 'cash',
            'coupon_code' => $voucher->coupon_code,
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $order = Order::firstOrFail();
        $this->assertSame('10000.00', (string) $order->items_subtotal);
        $this->assertSame('2000.00', (string) $order->discount_amount);
        $this->assertSame('400.00', (string) $order->tax_amount);
        $this->assertSame('8400.00', (string) $order->subtotal);
        $this->assertNotNull($voucher->fresh()->used_at);
        $this->assertDatabaseHas('promotion_redemptions', [
            'customer_coupon_id' => $voucher->id,
            'order_id' => $order->id,
        ]);

        // 4) Reuse must be rejected
        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'session_join_code' => $session->join_code,
            'customer_name' => 'Hla Hla',
            'customer_phone' => '09222333444',
            'payment_method' => 'cash',
            'coupon_code' => $voucher->coupon_code,
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('coupon_code');

        $this->assertSame(1, PromotionRedemption::count());
    }
}
