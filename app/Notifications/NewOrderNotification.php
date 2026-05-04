<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification
{
    use Queueable;

    public function __construct(protected Order $order) {}

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_order',
            'order_id' => $this->order->id,
            'status' => $this->order->status,
            'order_amount' => $this->order->order_amount,
            'restaurant' => $this->order->restaurant?->name,
            'branch' => $this->order->restaurantBranch?->name,
            'client_name' => $this->order->client_name ?? $this->order->client?->name,
            'client_phone' => $this->order->client_phone ?? $this->order->client?->phone,
            'message' => __('New order #:id has been created', ['id' => $this->order->id]),
        ];
    }
}
