<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryOrderCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order) {}

    public function broadcastWhen(): bool
    {
        return $this->resolveChannels() !== [];
    }

    /**
     * @return array<int, \Illuminate\Broadcasting\PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return $this->resolveChannels();
    }

    public function broadcastAs(): string
    {
        return 'order.created';
    }

    /**
     * @return array{order: array<string, mixed>}
     */
    public function broadcastWith(): array
    {
        $this->order->loadMissing(['restaurant', 'restaurantBranch', 'delivery']);

        return [
            'order' => $this->serializeOrderForDelivery(),
        ];
    }

    /**
     * @return array<int, \Illuminate\Broadcasting\PrivateChannel>
     */
    private function resolveChannels(): array
    {
        $this->order->loadMissing('delivery.user');

        $channels = [];

        if ($this->isOnDeliveryOrdersFeed()) {
            $channels[] = new PrivateChannel('delivery.orders');
        }

        if ($this->order->delivery_id !== null && $this->order->delivery?->user) {
            $channels[] = new PrivateChannel('delivery.user.'.$this->order->delivery->user_id);
        }

        return $channels;
    }

    /**
     * Pending orders shown on the driver orders feed (pool + pre-assigned to a driver).
     */
    private function isOnDeliveryOrdersFeed(): bool
    {
        return $this->order->status === 'pending';
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeOrderForDelivery(): array
    {
        $locale = app()->getLocale();

        return [
            'id' => $this->order->id,
            'order_serial_number' => $this->order->order_serial_number,
            'status' => $this->order->status,
            'payment_type' => $this->order->payment_type,
            'order_amount' => $this->order->order_amount,
            'client_phone' => $this->order->client_phone,
            'client_name' => $this->order->client_name,
            'delivery_address' => $this->order->delivery_address,
            'delivery_latitude' => $this->order->delivery_latitude,
            'delivery_longitude' => $this->order->delivery_longitude,
            'restaurant_id' => $this->order->restaurant_id,
            'restaurant_branch_id' => $this->order->restaurant_branch_id,
            'delivery_id' => $this->order->delivery_id,
            'assigned_to_user_id' => $this->order->delivery?->user_id,
            'needs_cash_deposit' => $this->order->needs_cash_deposit,
            'cash_deposit_amount' => $this->order->cash_deposit_amount,
            'created_at' => $this->order->created_at?->toIso8601String(),
            'restaurant' => $this->order->restaurant ? [
                'id' => $this->order->restaurant->id,
                'name' => $this->order->restaurant->getTranslation('name', $locale)
                    ?? $this->order->restaurant->name,
            ] : null,
            'restaurant_branch' => $this->order->restaurantBranch ? [
                'id' => $this->order->restaurantBranch->id,
                'name' => $this->order->restaurantBranch->getTranslation('name', $locale)
                    ?? $this->order->restaurantBranch->name,
                'address' => $this->order->restaurantBranch->address,
                'latitude' => $this->order->restaurantBranch->latitude,
                'longitude' => $this->order->restaurantBranch->longitude,
            ] : null,
        ];
    }
}
