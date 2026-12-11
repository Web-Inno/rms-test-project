<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A deliberately small staff payload; order details remain behind staff routes. */
class OrderRealtimeUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Order $order, public readonly string $action) {}

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('admin.orders')];

        if (in_array($this->order->status, ['in_progress', 'out_for_delivery', 'completed'], true)) {
            $channels[] = new PrivateChannel('kitchen.orders');
        }

        // Contains only the same non-sensitive status fields exposed by the status endpoint.
        $channels[] = new Channel('order.'.$this->order->order_number);

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'order.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'order_type' => $this->order->order_type,
            'status' => $this->order->status,
            'payment_status' => $this->order->payment_status,
            'action' => $this->action,
            'updated_at' => $this->order->updated_at?->toIso8601String(),
        ];
    }
}
