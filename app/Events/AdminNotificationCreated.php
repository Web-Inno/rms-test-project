<?php

namespace App\Events;

use App\Models\AdminNotification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AdminNotificationCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $notificationId,
        public string $eventKey,
        public string $eventType,
        public ?int $orderId,
        public string $title,
        public string $body,
        public ?string $url,
        public bool $playSound = true,
    ) {}

    public static function fromNotification(AdminNotification $notification): self
    {
        return new self(
            notificationId: $notification->id,
            eventKey: $notification->event_key,
            eventType: $notification->event_type,
            orderId: $notification->order_id,
            title: $notification->title,
            body: $notification->body,
            url: $notification->url,
            playSound: (bool) $notification->play_sound,
        );
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin.notifications')];
    }

    public function broadcastAs(): string
    {
        return 'notification.created';
    }

    public function broadcastWith(): array
    {
        return [
            'notification_id' => $this->notificationId,
            'event_key' => $this->eventKey,
            'event_type' => $this->eventType,
            'order_id' => $this->orderId,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'play_sound' => $this->playSound,
            'created_at_human' => 'Just now',
        ];
    }
}
