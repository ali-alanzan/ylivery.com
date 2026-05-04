<?php

namespace App\Events;

use App\Models\OrderChatMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderChatMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public OrderChatMessage $message) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('order-chat.'.$this->message->order_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'order.chat.message';
    }

    /**
     * @return array{message: array<string, mixed>}
     */
    public function broadcastWith(): array
    {
        $this->message->loadMissing(['user:id,name,role']);

        return [
            'message' => [
                'id' => $this->message->id,
                'order_id' => $this->message->order_id,
                'body' => $this->message->body,
                'sender_role' => $this->message->sender_role,
                'created_at' => $this->message->created_at?->toIso8601String(),
                'user' => $this->message->user ? [
                    'id' => $this->message->user->id,
                    'name' => $this->message->user->name,
                    'role' => $this->message->user->role,
                ] : null,
            ],
        ];
    }
}
