<?php

namespace App\Events;

use App\Models\SupportTicketMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SupportTicketMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public SupportTicketMessage $message) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('support-ticket.'.$this->message->support_ticket_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'support.ticket.message';
    }

    /**
     * @return array{message: array<string, mixed>, ticket_id: int}
     */
    public function broadcastWith(): array
    {
        $this->message->loadMissing(['user:id,name,role']);

        return [
            'ticket_id' => $this->message->support_ticket_id,
            'message' => [
                'id' => $this->message->id,
                'support_ticket_id' => $this->message->support_ticket_id,
                'body' => $this->message->body,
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
