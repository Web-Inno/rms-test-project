<?php

namespace App\Events;

use App\Models\AdminNotification;
use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewOrderPlaced implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $notificationId,
        public string $eventKey,
        public int $orderId,
        public string $orderNumber,
        public string $orderType,
        public ?string $tableName,
        public string $title,
        public string $body,
        public string $url,
        public bool $playSound = true,
    ) {}

    public static function fromOrderAndNotification(Order $order, AdminNotification $notification): self
    {
        return new self(
            notificationId: $notification->id,
            eventKey: $notification->event_key,
            orderId: $order->id,
            orderNumber: $order->order_number,
            orderType: (string) ($order->order_type ?? 'dine_in'),
            tableName: $order->table?->name,
            title: $notification->title,
            body: $notification->body,
            url: $notification->url ?: route('admin.orders.edit', $order->id),
            playSound: (bool) $notification->play_sound,
        );
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin.orders')];
    }

    public function broadcastAs(): string
    {
        return 'order.created';
    }

    public function broadcastWith(): array
    {
        return [
            'notification_id' => $this->notificationId,
            'event_key' => $this->eventKey,
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
            'order_type' => $this->orderType,
            'table_name' => $this->tableName,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'play_sound' => $this->playSound,
            'created_at_human' => 'Just now',
        ];
    }
}
