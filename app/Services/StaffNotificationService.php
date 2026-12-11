<?php

namespace App\Services;

use App\Events\NewOrderPlaced;
use App\Models\AdminNotification;
use App\Models\AdminNotificationRead;
use App\Models\Menu;
use App\Models\Order;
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
            AdminNotification::firstOrCreate(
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
            false,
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

    public static function resolveSoundPreferences(User $user): array
    {
        $pref = UserNotificationPreference::where('user_id', $user->id)->first();
        $sounds = UserNotificationPreference::availableSounds();

        $defaultEnabled = Setting::notificationSoundEnabled();
        $defaultSound = Setting::defaultNotificationSound();

        $enabled = $pref?->sound_enabled !== null ? (bool) $pref->sound_enabled : $defaultEnabled;
        $resolvedPrefSound = UserNotificationPreference::resolveSoundKey($pref?->sound_key, $sounds);
        $soundKey = $resolvedPrefSound ?? $defaultSound;
        $soundUrl = ($soundKey && isset($sounds[$soundKey])) ? $sounds[$soundKey]['url'] : null;
        $volume = $pref ? max(0, min(100, (int) $pref->volume)) : 80;

        return [
            'sound_enabled' => $enabled,
            'sound_key' => $soundKey,
            'sound_url' => $soundUrl,
            'volume' => $volume,
            'uses_default_enabled' => $pref?->sound_enabled === null,
            'uses_default_sound' => $pref?->sound_key === null,
        ];
    }
}
