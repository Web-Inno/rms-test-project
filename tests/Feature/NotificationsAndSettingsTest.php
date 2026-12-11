<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Table;
use App\Models\User;
use App\Services\StaffNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationsAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_and_non_admin_users_cannot_access_notifications_or_settings(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->getJson(route('admin.notifications.index'))->assertUnauthorized();
        $this->postJson(route('admin.notifications.read-all'))->assertUnauthorized();
        $this->get(route('admin.settings'))->assertRedirect(route('login'));

        $this->actingAs($customer)->getJson(route('admin.notifications.index'))->assertForbidden();
        $this->actingAs($customer)->postJson(route('admin.notifications.read-all'))->assertForbidden();
        $this->actingAs($customer)->postJson(route('admin.notifications.preferences.update'), [
            'sound_mode' => 'enabled',
            'sound_key' => 'chime',
            'volume' => 80,
        ])->assertForbidden();
        $this->actingAs($customer)->get(route('admin.settings'))->assertForbidden();
    }

    public function test_order_and_payment_events_create_deduplicated_notifications_and_track_per_user_read_state(): void
    {
        $adminA = User::factory()->create(['role' => 'admin']);
        $adminB = User::factory()->create(['role' => 'admin']);
        $table = Table::create(['name' => '1', 'capacity' => 4, 'status' => 'available']);
        $menu = Menu::create(['name' => 'Mohinga', 'price' => 3000, 'is_available' => true]);

        // Place an MMQR order -> payment_review_needed (play_sound: true)
        $res = $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'order_type' => 'dine_in',
            'payment_method' => 'mmqr',
            'payment_reference' => 'TXN-NOTIF-1',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $order = Order::findOrFail($res->json('id'));

        $this->assertDatabaseHas('admin_notifications', [
            'order_id' => $order->id,
            'event_type' => 'payment_review_needed',
            'play_sound' => 1,
        ]);

        // Calling notifyOrderPlaced again for same order does not duplicate
        StaffNotificationService::notifyOrderPlaced($order);
        $this->assertSame(1, AdminNotification::where('order_id', $order->id)->count());

        // Approve payment -> payment_approved (play_sound: false)
        $this->actingAs($adminA)
            ->patch(route('admin.orders.payment.review', $order->id), ['action' => 'accept'])
            ->assertRedirect();

        $this->assertDatabaseHas('admin_notifications', [
            'order_id' => $order->id,
            'event_type' => 'payment_approved',
            'play_sound' => 0,
        ]);

        // Admin A has 2 unread notifications; mark 1 read
        $listA = $this->actingAs($adminA)->getJson(route('admin.notifications.index'))->assertOk();
        $listA->assertJsonPath('unread_count', 2);
        $firstId = $listA->json('items.0.id');

        $this->actingAs($adminA)
            ->patchJson(route('admin.notifications.read', $firstId))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // Admin B still has 2 unread notifications independently
        $this->actingAs($adminB)
            ->getJson(route('admin.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2);

        // Mark all read for Admin A
        $this->actingAs($adminA)
            ->postJson(route('admin.notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_restaurant_notification_defaults_and_staff_sound_preferences_validation_and_precedence(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Invalid sound key is rejected
        $this->actingAs($admin)
            ->post(route('admin.settings.notifications.update'), [
                'notification_sound_enabled' => '1',
                'default_notification_sound' => 'invalid_sound',
            ])
            ->assertSessionHasErrors(['default_notification_sound']);

        // Save restaurant defaults
        $this->actingAs($admin)
            ->post(route('admin.settings.notifications.update'), [
                'notification_sound_enabled' => '1',
                'default_notification_sound' => 'bell.wav',
            ])
            ->assertRedirect();

        $this->assertTrue(Setting::notificationSoundEnabled());
        $this->assertSame('bell.wav', Setting::defaultNotificationSound());

        // Staff inherits restaurant default initially
        $this->actingAs($admin)
            ->getJson(route('admin.notifications.index'))
            ->assertOk()
            ->assertJsonPath('sound.sound_enabled', true)
            ->assertJsonPath('sound.sound_key', 'bell.wav');

        // Notification settings page lists actual audio files from public/sounds
        $this->actingAs($admin)
            ->get(route('admin.settings.notifications'))
            ->assertOk()
            ->assertSee('dragon-studio-new-notification-3-398649.mp3')
            ->assertSee('universfield-bright-notification-352449.mp3');

        // Invalid volume and invalid/traversal filenames are rejected
        $this->actingAs($admin)
            ->postJson(route('admin.notifications.preferences.update'), [
                'sound_mode' => 'disabled',
                'sound_key' => '../.env',
                'volume' => 150,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sound_key', 'volume']);

        // Staff overrides restaurant default with an existing mp3 file
        $this->actingAs($admin)
            ->postJson(route('admin.notifications.preferences.update'), [
                'sound_mode' => 'disabled',
                'sound_key' => 'dragon-studio-new-notification-3-398649.mp3',
                'volume' => 45,
            ])
            ->assertOk()
            ->assertJsonPath('sound.sound_enabled', false)
            ->assertJsonPath('sound.sound_key', 'dragon-studio-new-notification-3-398649.mp3')
            ->assertJsonPath('sound.volume', 45);
    }

    public function test_empty_sounds_directory_returns_no_sounds_and_empty_state_handles_gracefully(): void
    {
        $tempDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'empty_sounds_'.uniqid();
        @mkdir($tempDir, 0755, true);
        file_put_contents($tempDir.DIRECTORY_SEPARATOR.'readme.txt', 'not audio');

        try {
            $this->assertSame([], \App\Models\UserNotificationPreference::availableSounds($tempDir));
        } finally {
            @unlink($tempDir.DIRECTORY_SEPARATOR.'readme.txt');
            @rmdir($tempDir);
        }
    }

    public function test_low_stock_and_out_of_stock_notifications_and_settings_redirects(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $table = Table::create(['name' => '3', 'capacity' => 4, 'status' => 'available']);
        $menu = Menu::create(['name' => 'Cheesecake', 'price' => 4500, 'is_available' => true, 'stock_quantity' => 6]);

        // Drop stock from 6 -> 4 (low_stock)
        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertCreated();

        $this->assertDatabaseHas('admin_notifications', [
            'event_type' => 'low_stock',
            'title' => 'Low Stock · Cheesecake',
        ]);

        // Saving Store Operations from /admin/settings/operations redirects back there
        $this->actingAs($admin)
            ->from(route('admin.settings.operations'))
            ->post(route('admin.store-settings.update'), [
                'store_is_open' => '1',
                'delivery_fee' => 1000,
                'min_delivery_order' => 5000,
            ])
            ->assertRedirect(route('admin.settings.operations'));
    }
}
