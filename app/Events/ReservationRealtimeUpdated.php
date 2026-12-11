<?php

namespace App\Events;

use App\Models\Reservation;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReservationRealtimeUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Reservation $reservation, public readonly string $action) {}

    public function broadcastOn(): array
    {
        // The 48-character access token is a capability URL. No PII is ever sent here.
        return [
            new PrivateChannel('admin.reservations'),
            new Channel('reservation.'.$this->reservation->access_token),
        ];
    }

    public function broadcastAs(): string
    {
        return 'reservation.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'booking_reference' => $this->reservation->booking_reference,
            'status' => $this->reservation->status,
            'deposit_status' => $this->reservation->deposit_status,
            'action' => $this->action,
            'updated_at' => $this->reservation->updated_at?->toIso8601String(),
        ];
    }
}
