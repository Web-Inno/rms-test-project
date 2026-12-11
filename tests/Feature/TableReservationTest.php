<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\ReservationDepositRule;
use App\Models\Setting;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_availability_filters_by_capacity_overlap_and_cleaning_buffer(): void
    {
        Setting::setValue(Setting::RESERVATION_DURATION_MINUTES_KEY, '90');
        Setting::setValue(Setting::RESERVATION_BUFFER_MINUTES_KEY, '15');

        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $smallTable = Table::create(['name' => '1', 'capacity' => 2, 'status' => 'available']);
        $bigTable = Table::create(['name' => '2', 'capacity' => 6, 'status' => 'available']);
        $freeBigTable = Table::create(['name' => '3', 'capacity' => 4, 'status' => 'available']);

        $date = now()->addDays(2)->toDateString();
        $slotStart = now()->addDays(2)->setTime(18, 0);

        Reservation::create([
            'table_id' => $bigTable->id,
            'customer_name' => 'Existing Guest',
            'customer_phone' => '09111222333',
            'party_size' => 4,
            'reservation_date' => $date,
            'start_time' => $slotStart,
            'end_time' => $slotStart->copy()->addMinutes(90),
            'duration_minutes' => 90,
            'buffer_minutes' => 15,
            'status' => Reservation::STATUS_CONFIRMED,
            'deposit_amount' => 10000,
            'deposit_status' => Reservation::DEPOSIT_PAID,
        ]);

        // Future reservation must NOT mark table occupied
        $this->assertSame('available', $bigTable->fresh()->status);

        // Party of 4 at 18:00 -> smallTable (cap 2) excluded, bigTable (booked) excluded, freeBigTable included
        $response = $this->getJson(route('reservations.availability', [
            'party_size' => 4,
            'date' => $date,
            'time_slot' => '18:00',
        ]))->assertOk();

        $tableIds = collect($response->json('tables'))->pluck('id')->all();
        $this->assertNotContains($smallTable->id, $tableIds);
        $this->assertNotContains($bigTable->id, $tableIds);
        $this->assertContains($freeBigTable->id, $tableIds);

        // Buffer check: 19:30 is within 15-min cleaning buffer (18:00 + 90 + 15 = 19:45), so bigTable is still excluded
        $bufferResponse = $this->getJson(route('reservations.availability', [
            'party_size' => 4,
            'date' => $date,
            'time_slot' => '19:30',
        ]))->assertOk();

        $bufferTableIds = collect($bufferResponse->json('tables'))->pluck('id')->all();
        $this->assertNotContains($bigTable->id, $bufferTableIds);
        $this->assertContains($freeBigTable->id, $bufferTableIds);
    }

    public function test_customer_booking_holds_table_blocks_double_booking_and_expires_stale_hold(): void
    {
        Setting::setValue(Setting::RESERVATION_DEPOSIT_AMOUNT_KEY, '10000');
        Setting::setValue(Setting::RESERVATION_HOLD_EXPIRY_MINUTES_KEY, '30');

        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $table = Table::create(['name' => '1', 'capacity' => 4, 'status' => 'available']);
        $date = now()->addDays(2)->toDateString();

        $response = $this->post(route('reservations.store'), [
            'party_size' => 4,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $table->id,
            'customer_name' => 'Aung Aung',
            'customer_phone' => '09-123456789',
        ]);

        $reservation = Reservation::firstOrFail();
        $response->assertRedirect(route('reservations.show', $reservation->access_token));
        $this->assertSame(Reservation::STATUS_PENDING_REVIEW, $reservation->status);
        $this->assertSame(Reservation::DEPOSIT_PENDING_REVIEW, $reservation->deposit_status);

        // Simultaneous/overlapping booking on same table is rejected
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '18:30',
            'table_id' => $table->id,
            'customer_name' => 'Su Su',
            'customer_phone' => '09-987654321',
        ])->assertSessionHasErrors('table_id');

        // Lookup by booking_reference + phone works
        $this->post(route('reservations.lookup.submit'), [
            'booking_reference' => $reservation->booking_reference,
            'customer_phone' => '09123456789',
        ])->assertRedirect(route('reservations.show', $reservation->access_token));

        // Expire hold -> table becomes available again & deposit_status is NOT falsely refunded
        $reservation->update(['hold_expires_at' => now()->subMinute()]);
        $this->get(route('reservations.show', $reservation->access_token))->assertOk();
        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_EXPIRED, $reservation->status);
        $this->assertNotSame(Reservation::DEPOSIT_REFUNDED, $reservation->deposit_status);

        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '18:30',
            'table_id' => $table->id,
            'customer_name' => 'Su Su',
            'customer_phone' => '09-987654321',
        ])->assertRedirect();
    }

    public function test_admin_review_qr_checkin_and_invalidation_lifecycle(): void
    {
        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'user']);
        $table = Table::create(['name' => '5', 'capacity' => 4, 'status' => 'available']);
        $date = now()->addDays(1)->toDateString();

        $this->post(route('reservations.store'), [
            'party_size' => 3,
            'reservation_date' => $date,
            'time_slot' => '19:00',
            'table_id' => $table->id,
            'customer_name' => 'Mya Mya',
            'customer_phone' => '09555666777',
            'payment_reference' => '123456',
        ]);

        $reservation = Reservation::firstOrFail();

        // Authorization checks
        $this->get(route('admin.reservations.index'))->assertRedirect('/login');
        $this->actingAs($staff)->get(route('admin.reservations.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.reservations.accept', $reservation))->assertForbidden();

        // Admin accepts booking -> generates revocable QR token distinct from permanent table token
        $this->actingAs($admin)
            ->post(route('admin.reservations.accept', $reservation))
            ->assertRedirect(route('admin.reservations.show', $reservation));

        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_CONFIRMED, $reservation->status);
        $this->assertSame(Reservation::DEPOSIT_PAID, $reservation->deposit_status);
        $this->assertNotNull($reservation->qr_token);
        $this->assertNotSame($table->public_token, $reservation->qr_token);

        // Customer status page shows QR
        $this->get(route('reservations.show', $reservation->access_token))
            ->assertOk()
            ->assertSee('Check-In Confirmation QR');

        // Admin scans QR and checks guest in -> opens TableSession and marks table occupied
        $this->actingAs($admin)
            ->get(route('admin.reservations.checkin.scan', $reservation->qr_token))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.reservations.checkin', $reservation))
            ->assertRedirect(route('admin.reservations.show', $reservation));

        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_SEATED, $reservation->status);
        $this->assertNotNull($reservation->table_session_id);
        $this->assertSame('occupied', $table->fresh()->status);

        // Closing table session completes reservation & invalidates QR token
        $this->actingAs($admin)
            ->post(route('admin.tables.close-session', $table->id), ['next_status' => 'available'])
            ->assertRedirect();

        $oldQrToken = $reservation->qr_token;
        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_COMPLETED, $reservation->status);
        $this->assertNull($reservation->qr_token);
        $this->assertSame('available', $table->fresh()->status);
        $this->assertSame('closed', TableSession::findOrFail($reservation->table_session_id)->status);

        $this->actingAs($admin)
            ->get(route('admin.reservations.checkin.scan', $oldQrToken))
            ->assertNotFound();
    }

    public function test_rejection_requires_reason_releases_slot_and_tracks_refund_separately(): void
    {
        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $table = Table::create(['name' => '8', 'capacity' => 4, 'status' => 'available']);
        $date = now()->addDays(1)->toDateString();

        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '17:00',
            'table_id' => $table->id,
            'customer_name' => 'Kyaw Kyaw',
            'customer_phone' => '09123123123',
            'payment_reference' => '654321',
        ]);

        $reservation = Reservation::firstOrFail();

        // Rejection requires reason
        $this->actingAs($admin)
            ->post(route('admin.reservations.reject', $reservation), [])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($admin)
            ->post(route('admin.reservations.reject', $reservation), [
                'rejection_reason' => 'Deposit transfer not received.',
            ])
            ->assertRedirect(route('admin.reservations.show', $reservation));

        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_REJECTED, $reservation->status);
        $this->assertSame(Reservation::DEPOSIT_REFUND_PENDING, $reservation->deposit_status);
        $this->assertNull($reservation->qr_token);

        // Admin explicitly marks refund completed
        $this->actingAs($admin)
            ->post(route('admin.reservations.refund', $reservation))
            ->assertRedirect(route('admin.reservations.show', $reservation));

        $this->assertSame(Reservation::DEPOSIT_REFUNDED, $reservation->fresh()->deposit_status);
    }

    public function test_non_reservable_inactive_and_blocked_tables_are_excluded_and_confirmed_bookings_are_protected(): void
    {
        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $eligibleLiveOccupied = Table::create(['name' => '10', 'capacity' => 4, 'status' => 'occupied', 'is_active' => true, 'is_reservable' => true]);
        $notReservable = Table::create(['name' => '11', 'capacity' => 4, 'status' => 'available', 'is_active' => true, 'is_reservable' => false]);
        $inactive = Table::create(['name' => '12', 'capacity' => 4, 'status' => 'available', 'is_active' => false, 'is_reservable' => true]);
        $blocked = Table::create(['name' => '13', 'capacity' => 4, 'status' => 'available', 'is_active' => true, 'is_reservable' => true]);

        $date = now()->addDays(2)->toDateString();
        $blockStart = now()->addDays(2)->setTime(17, 30);
        $blockEnd = now()->addDays(2)->setTime(20, 0);

        $this->actingAs($admin)->post(route('admin.tables.blocks.store', $blocked->id), [
            'starts_at' => $blockStart->format('Y-m-d\TH:i'),
            'ends_at' => $blockEnd->format('Y-m-d\TH:i'),
            'reason' => 'VIP Private Event',
        ])->assertRedirect(route('admin.tables.edit', $blocked->id));

        $avail = $this->getJson(route('reservations.availability', [
            'party_size' => 4,
            'date' => $date,
            'time_slot' => '18:00',
        ]))->assertOk();

        $ids = collect($avail->json('tables'))->pluck('id')->all();
        $this->assertContains($eligibleLiveOccupied->id, $ids);
        $this->assertNotContains($notReservable->id, $ids);
        $this->assertNotContains($inactive->id, $ids);
        $this->assertNotContains($blocked->id, $ids);

        // Server rejects booking a non-reservable or blocked table directly
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $notReservable->id,
            'customer_name' => 'Guest',
            'customer_phone' => '091111111',
        ])->assertSessionHasErrors('table_id');

        // Confirmed reservation on eligibleLiveOccupied warns before disabling or blocking, and stays valid
        $slotStart = now()->addDays(2)->setTime(18, 0);
        $confirmed = Reservation::create([
            'table_id' => $eligibleLiveOccupied->id,
            'customer_name' => 'Confirmed VIP',
            'customer_phone' => '09222333444',
            'party_size' => 4,
            'reservation_date' => $date,
            'start_time' => $slotStart,
            'end_time' => $slotStart->copy()->addMinutes(90),
            'duration_minutes' => 90,
            'buffer_minutes' => 15,
            'status' => Reservation::STATUS_CONFIRMED,
            'deposit_amount' => 10000,
            'deposit_status' => Reservation::DEPOSIT_PAID,
        ]);

        // Admin table list shows reservation eligibility and upcoming booking
        $this->actingAs($admin)
            ->get(route('admin.tables'))
            ->assertOk()
            ->assertSee('Reservable')
            ->assertSee($confirmed->booking_reference);

        // Toggle reservable off without force_confirm -> warns and keeps is_reservable = true
        $this->actingAs($admin)
            ->patch(route('admin.tables.reservable', $eligibleLiveOccupied->id))
            ->assertSessionHasErrors('is_reservable');
        $this->assertTrue($eligibleLiveOccupied->fresh()->is_reservable);

        // Toggle with force_confirm -> disables new bookings, existing confirmed reservation stays valid
        $this->actingAs($admin)
            ->patch(route('admin.tables.reservable', $eligibleLiveOccupied->id), ['force_confirm' => '1'])
            ->assertRedirect(route('admin.tables'));
        $this->assertFalse($eligibleLiveOccupied->fresh()->is_reservable);
        $this->assertSame(Reservation::STATUS_CONFIRMED, $confirmed->fresh()->status);

        // Overlapping block without force_confirm -> warns; with force_confirm -> creates block, reservation stays valid
        $this->actingAs($admin)->post(route('admin.tables.blocks.store', $eligibleLiveOccupied->id), [
            'starts_at' => $slotStart->copy()->subMinutes(15)->format('Y-m-d\TH:i'),
            'ends_at' => $slotStart->copy()->addMinutes(60)->format('Y-m-d\TH:i'),
            'reason' => 'Maintenance',
        ])->assertSessionHasErrors('starts_at');

        $this->actingAs($admin)->post(route('admin.tables.blocks.store', $eligibleLiveOccupied->id), [
            'starts_at' => $slotStart->copy()->subMinutes(15)->format('Y-m-d\TH:i'),
            'ends_at' => $slotStart->copy()->addMinutes(60)->format('Y-m-d\TH:i'),
            'reason' => 'Maintenance',
            'force_confirm' => '1',
        ])->assertRedirect(route('admin.tables.edit', $eligibleLiveOccupied->id));

        $this->assertSame(Reservation::STATUS_CONFIRMED, $confirmed->fresh()->status);
    }

    public function test_deposit_rule_validation_matching_missing_ambiguous_and_snapshot_preservation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $largeTable = Table::create(['name' => '20', 'capacity' => 8, 'status' => 'available']);
        $date = now()->addDays(3)->toDateString();

        // 1. Admin creates 1-2 guests @ 90m = 5000 MMK, and 3-6 guests @ 90m = 15000 MMK
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => 'Couple 90m',
            'min_party_size' => 1,
            'max_party_size' => 2,
            'duration_minutes' => 90,
            'deposit_amount' => 5000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.reservations'));

        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => 'Group 90m',
            'min_party_size' => 3,
            'max_party_size' => 6,
            'duration_minutes' => 90,
            'deposit_amount' => 15000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.reservations'));

        // Overlapping active rule for same duration (2-4 overlaps both 1-2 and 3-6) is rejected
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => 'Overlapping',
            'min_party_size' => 2,
            'max_party_size' => 4,
            'duration_minutes' => 90,
            'deposit_amount' => 9000,
            'is_active' => '1',
        ])->assertSessionHasErrors('min_party_size');

        // 2. Missing rule (party size 8 has no rule) -> availability & POST /reserve reject with contact message
        $missingAvail = $this->getJson(route('reservations.availability', [
            'party_size' => 8,
            'duration_minutes' => 90,
            'date' => $date,
            'time_slot' => '18:00',
        ]))->assertOk();
        $this->assertFalse($missingAvail->json('deposit_rule_matched'));
        $this->assertStringContainsString('contact the restaurant', $missingAvail->json('deposit_error'));

        $this->post(route('reservations.store'), [
            'party_size' => 8,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $largeTable->id,
            'customer_name' => 'No Rule Guest',
            'customer_phone' => '09111222333',
        ])->assertSessionHasErrors('party_size');

        // 3. Ambiguous rules (if DB ever has 2 active overlapping rules) -> rejected safely
        $coupleRule = ReservationDepositRule::where('label', 'Couple 90m')->firstOrFail();
        $ambiguousRule = ReservationDepositRule::create([
            'label' => 'Ambiguous 90m',
            'min_party_size' => 1,
            'max_party_size' => 2,
            'duration_minutes' => 90,
            'deposit_amount' => 7000,
            'is_active' => true,
        ]);
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $largeTable->id,
            'customer_name' => 'Ambiguous Guest',
            'customer_phone' => '09111222333',
        ])->assertSessionHasErrors('party_size');
        $ambiguousRule->update(['is_active' => false]);

        // 4. Party size of 2 on 8-seat table matches Couple 90m (5000 MMK), ignoring browser-submitted deposit_amount
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $largeTable->id,
            'customer_name' => 'Matched Guest',
            'customer_phone' => '09444555666',
            'deposit_amount' => 0,
        ])->assertRedirect();

        $res = Reservation::latest('id')->firstOrFail();
        $this->assertSame($coupleRule->id, $res->deposit_rule_id);
        $this->assertSame('Couple 90m', $res->deposit_rule_label);
        $this->assertSame('5000.00', $res->deposit_amount);
        $this->assertSame(2, $res->party_size);
        $this->assertSame(90, $res->duration_minutes);

        // Cannot confirm without deposit evidence
        $this->actingAs($admin)
            ->post(route('admin.reservations.accept', $res))
            ->assertSessionHasErrors('accept');

        // Updating rule later preserves historical snapshot on reservation
        $this->actingAs($admin)->patch(route('admin.settings.reservations.rules.update', $coupleRule), [
            'label' => 'Couple 90m Updated',
            'min_party_size' => 1,
            'max_party_size' => 2,
            'duration_minutes' => 90,
            'deposit_amount' => 20000,
        ])->assertRedirect(route('admin.settings.reservations'));

        $res->refresh();
        $this->assertSame('Couple 90m', $res->deposit_rule_label);
        $this->assertSame('5000.00', $res->deposit_amount);

        // Expired/pending reservation can be deleted; confirmed reservation cannot be deleted directly
        $res->update(['status' => Reservation::STATUS_CONFIRMED]);
        $this->actingAs($admin)
            ->delete(route('admin.reservations.destroy', $res))
            ->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('reservations', ['id' => $res->id]);

        $res->update(['status' => Reservation::STATUS_EXPIRED]);
        $this->actingAs($admin)
            ->delete(route('admin.reservations.destroy', $res))
            ->assertRedirect(route('admin.reservations.index'));
        $this->assertDatabaseMissing('reservations', ['id' => $res->id]);
    }
}
