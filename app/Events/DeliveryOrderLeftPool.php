<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when an order no longer appears on the public driver pool
 * (pending + unassigned). All delivery drivers subscribed to delivery.orders should remove it.
 */
class DeliveryOrderLeftPool implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public string $reason,
    ) {}

    /**
     * @return array<int, \Illuminate\Broadcasting\PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('delivery.orders'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'order.left_pool';
    }

    /**
     * @return array{order_id: int, reason: string, assigned_to_user_id: int|null}
     */
    public function broadcastWith(): array
    {
        $this->order->loadMissing('delivery.user');

        return [
            'order_id' => $this->order->id,
            'reason' => $this->reason,
            'assigned_to_user_id' => $this->order->delivery?->user_id,
        ];
    }
}
