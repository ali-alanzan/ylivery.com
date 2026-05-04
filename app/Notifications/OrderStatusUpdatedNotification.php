<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Order $order,
        protected string $oldStatus,
        protected string $newStatus
    ) {}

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
            'type' => 'order_status_updated',
            'order_id' => $this->order->id,
            'old_status' => $this->oldStatus,
            'new_status' => $this->newStatus,
            'restaurant' => $this->order->restaurant?->name,
            'branch' => $this->order->restaurantBranch?->name,
            'client_name' => $this->order->client_name ?? $this->order->client?->name,
            'client_phone' => $this->order->client_phone ?? $this->order->client?->phone,
            'message' => __(
                'Order #:id status changed from :old to :new',
                [
                    'id' => $this->order->id,
                    'old' => $this->oldStatus,
                    'new' => $this->newStatus,
                ]
            ),
        ];
    }
}
