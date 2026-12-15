<?php

namespace App\Services;

use App\Events\AdminNotificationCreated;
use App\Events\NewOrderPlaced;
use App\Models\AdminNotification;
use App\Models\AdminNotificationRead;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotificationPreference;
use Illuminate\Support\Facades\DB;

class StaffNotificationService
{
    public static function recordAfterCommit(
        ?int $orderId,
        string $eventType,
        string $eventKey,
        string $title,
        string $body,
        ?string $url = null,
        bool $playSound = false,
    ): void {
        DB::afterCommit(function () use ($orderId, $eventType, $eventKey, $title, $body, $url, $playSound) {
            $notification = AdminNotification::firstOrCreate(
                ['event_key' => $eventKey],
                [
                    'order_id' => $orderId,
                    'event_type' => $eventType,
                    'title' => $title,
                    'body' => $body,
                    'url' => $url,
                    'play_sound' => $playSound,
                ]
            );

            if ($notification->wasRecentlyCreated) {
                try {
                    event(AdminNotificationCreated::fromNotification($notification));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });
    }

    public static function notifyOrderPlaced(Order $order): void
    {
        $order->loadMissing('table');
        $typeLabel = $order->order_type === 'dine_in'
            ? ('Table '.($order->table?->name ?? '?'))
            : ucfirst((string) $order->order_type);
        $totalLabel = number_format((float) $order->subtotal, 0).' MMK';
        $url = route('admin.orders.edit', $order->id);

        $isMmqr = $order->payment_method === 'mmqr';
        $eventType = $isMmqr ? 'payment_review_needed' : 'order_created';
        $eventKey = "order:{$order->id}:{$eventType}";
        $title = $isMmqr
            ? "Payment Review Needed · {$order->order_number}"
            : "New Order · {$order->order_number}";
        $body = $isMmqr
            ? "{$typeLabel} · {$totalLabel} (MMQR awaiting verification)"
            : "{$typeLabel} · {$totalLabel} (Cash)";

        DB::afterCommit(function () use ($order, $eventType, $eventKey, $title, $body, $url) {
            $notification = AdminNotification::firstOrCreate(
                ['event_key' => $eventKey],
                [
                    'order_id' => $order->id,
                    'event_type' => $eventType,
                    'title' => $title,
                    'body' => $body,
                    'url' => $url,
                    'play_sound' => true,
                ]
            );

            try {
                event(NewOrderPlaced::fromOrderAndNotification($order, $notification));
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    public static function notifyPaymentApproved(Order $order): void
    {
        self::recordAfterCommit(
            $order->id,
            'payment_approved',
            "order:{$order->id}:payment_approved",
            "Payment Approved · {$order->order_number}",
            number_format((float) $order->subtotal, 0).' MMK verified and moved to kitchen.',
            route('admin.orders.edit', $order->id),
            false,
        );
    }

    public static function notifyPaymentRejected(Order $order): void
    {
        self::recordAfterCommit(
            $order->id,
            'payment_rejected',
            "order:{$order->id}:payment_rejected",
            "Payment Rejected · {$order->order_number}",
            $order->rejection_reason ?: 'Payment rejected and marked for refund.',
            route('admin.orders.edit', $order->id),
            false,
        );
    }

    public static function notifyOrderCancelled(Order $order): void
    {
        self::recordAfterCommit(
            $order->id,
            'order_cancelled',
            "order:{$order->id}:order_cancelled",
            "Order Cancelled · {$order->order_number}",
            'Order was marked as cancelled.',
            route('admin.orders.edit', $order->id),
            false,
        );
    }

    public static function notifyLowStock(Menu $menu, int $orderId): void
    {
        if ($menu->stock_quantity === null) {
            return;
        }

        $remaining = (int) $menu->stock_quantity;
        if ($remaining > 5) {
            return;
        }

        $isOut = $remaining <= 0;
        $eventType = $isOut ? 'out_of_stock' : 'low_stock';
        $title = $isOut ? "Out of Stock · {$menu->name}" : "Low Stock · {$menu->name}";
        $body = $isOut
            ? "{$menu->name} has 0 portions remaining."
            : "Only {$remaining} portions of {$menu->name} left in stock.";

        self::recordAfterCommit(
            $orderId,
            $eventType,
            "order:{$orderId}:menu:{$menu->id}:{$eventType}",
            $title,
            $body,
            route('admin.menus.edit', $menu->id),
            true,
        );
    }

    public static function notifyReservationPending(Reservation $reservation): void
    {
        $reservation->loadMissing('tables');

        self::recordAfterCommit(
            null,
            'reservation_pending',
            "reservation_pending_{$reservation->id}",
            "New Reservation {$reservation->booking_reference}",
            "{$reservation->customer_name} ({$reservation->party_size} guests) requested {$reservation->tablesLabel()} on {$reservation->start_time->format('M j, g:i A')}.",
            route('admin.reservations.show', $reservation),
            true,
        );
    }

    public static function recentForUser(User $user, int $limit = 15): array
    {
        $notifications = AdminNotification::query()
            ->latest('id')
            ->limit($limit)
            ->get();

        $readIds = AdminNotificationRead::query()
            ->where('user_id', $user->id)
            ->whereIn('notification_id', $notifications->pluck('id'))
            ->pluck('notification_id')
            ->flip();

        $unreadCount = AdminNotification::query()
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))
            ->count();

        $items = $notifications->map(function (AdminNotification $notification) use ($readIds) {
            return [
                'id' => $notification->id,
                'order_id' => $notification->order_id,
                'event_type' => $notification->event_type,
                'title' => $notification->title,
                'body' => $notification->body,
                'url' => $notification->url,
                'play_sound' => $notification->play_sound,
                'is_read' => $readIds->has($notification->id),
                'created_at_human' => $notification->created_at?->diffForHumans() ?? 'Just now',
            ];
        })->values()->all();

        return [
            'unread_count' => $unreadCount,
            'items' => $items,
            'sound' => self::resolveSoundPreferences($user),
        ];
    }

    public static function markRead(User $user, int $notificationId): void
    {
        $notification = AdminNotification::findOrFail($notificationId);
        AdminNotificationRead::firstOrCreate(
            ['notification_id' => $notification->id, 'user_id' => $user->id],
            ['read_at' => now()],
        );
    }

    public static function markAllRead(User $user): void
    {
        $unreadIds = AdminNotification::query()
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))
            ->pluck('id');

        if ($unreadIds->isEmpty()) {
            return;
        }

        $now = now();
        $rows = $unreadIds->map(fn ($id) => [
            'notification_id' => $id,
            'user_id' => $user->id,
            'read_at' => $now,
        ])->all();

        AdminNotificationRead::insertOrIgnore($rows);
    }

    public static function clearAll(): void
    {
        DB::transaction(function () {
            AdminNotificationRead::query()->delete();
            AdminNotification::query()->delete();
        });
    }

    public static function resolveSoundPreferences(User $user): array
    {
        $pref = UserNotificationPreference::where('user_id', $user->id)->first();
        $sounds = UserNotificationPreference::availableSounds();

        $defaultEnabled = Setting::notificationSoundEnabled();
        $enabled = $pref?->sound_enabled !== null ? (bool) $pref->sound_enabled : $defaultEnabled;
        $volume = $pref ? max(0, min(100, (int) $pref->volume)) : 80;

        $legacyPrefSound = UserNotificationPreference::resolveSoundKey($pref?->sound_key, $sounds);

        $resolveCategory = function (string $category, ?string $categoryPrefValue) use ($sounds, $legacyPrefSound): array {
            $resolvedPref = UserNotificationPreference::resolveSoundKey($categoryPrefValue, $sounds)
                ?? $legacyPrefSound;
            $key = $resolvedPref ?? Setting::defaultNotificationSoundFor($category);
            $url = ($key && isset($sounds[$key])) ? $sounds[$key]['url'] : null;

            return [
                'sound_key' => $key,
                'sound_url' => $url,
                'uses_default' => $categoryPrefValue === null && $legacyPrefSound === null,
            ];
        };

        $categories = [
            'order' => $resolveCategory('order', $pref?->order_sound_key),
            'reservation' => $resolveCategory('reservation', $pref?->reservation_sound_key),
            'low_stock' => $resolveCategory('low_stock', $pref?->low_stock_sound_key),
        ];

        $orderSoundKey = $categories['order']['sound_key'];
        $orderSoundUrl = $categories['order']['sound_url'];

        return [
            'sound_enabled' => $enabled,
            'sound_key' => $orderSoundKey,
            'sound_url' => $orderSoundUrl,
            'volume' => $volume,
            'uses_default_enabled' => $pref?->sound_enabled === null,
            'uses_default_sound' => $pref?->sound_key === null && $pref?->order_sound_key === null,
            'categories' => $categories,
        ];
    }
}
