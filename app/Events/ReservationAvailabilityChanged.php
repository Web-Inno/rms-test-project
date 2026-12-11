<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/** Public payload intentionally contains no reservation or customer data. */
class ReservationAvailabilityChanged implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public readonly string $reason) {}

    public function broadcastOn(): array
    {
        return [new Channel('reservations.availability')];
    }

    public function broadcastAs(): string
    {
        return 'availability.changed';
    }

    public function broadcastWith(): array
    {
        return ['reason' => $this->reason, 'changed_at' => now()->toIso8601String()];
    }
}
