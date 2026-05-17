<?php

namespace App\Services;

use App\Events\SupportTicketMessageSent;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Support\SafeBroadcast;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SupportTicketService
{
    public function userCanViewTicket(User $user, SupportTicket $ticket): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return (int) $ticket->user_id === (int) $user->id;
    }

    public function userCanPostMessage(User $user, SupportTicket $ticket): bool
    {
        if (! $this->userCanViewTicket($user, $ticket)) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        return in_array($ticket->status, ['open', 'in_progress'], true);
    }

    public function findTicketForUser(User $user, int $ticketId): ?SupportTicket
    {
        $ticket = SupportTicket::query()->find($ticketId);

        if ($ticket === null) {
            return null;
        }

        if (! $this->userCanViewTicket($user, $ticket)) {
            return null;
        }

        return $ticket;
    }

    /**
     * @return LengthAwarePaginator<int, SupportTicket>
     */
    public function paginateTicketsForRequester(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return SupportTicket::query()
            ->where('user_id', $user->id)
            ->with(['user:id,name,role'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @return LengthAwarePaginator<int, SupportTicket>
     */
    public function paginateTicketsForAdmin(int $perPage = 20, ?string $status = null): LengthAwarePaginator
    {
        return SupportTicket::query()
            ->when($status !== null && $status !== '', function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->with(['user:id,name,role,phone'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @return LengthAwarePaginator<int, SupportTicketMessage>
     */
    public function paginateMessages(SupportTicket $ticket, int $perPage = 50): LengthAwarePaginator
    {
        return SupportTicketMessage::query()
            ->where('support_ticket_id', $ticket->id)
            ->with(['user:id,name,role'])
            ->orderBy('id')
            ->paginate($perPage);
    }

    /**
     * @param  array{subject: string, body: string, order_id?: int|null}  $data
     * @return array{ticket: SupportTicket, message: SupportTicketMessage}
     */
    public function createTicket(User $user, array $data): array
    {
        return DB::transaction(function () use ($user, $data): array {
            $ticket = SupportTicket::query()->create([
                'user_id' => $user->id,
                'order_id' => $data['order_id'] ?? null,
                'subject' => $data['subject'],
                'status' => 'open',
                'last_message_at' => now(),
            ]);

            $message = SupportTicketMessage::query()->create([
                'support_ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'body' => $data['body'],
            ]);

            $message->load(['user:id,name,role']);

            SafeBroadcast::safeDispatch(new SupportTicketMessageSent($message));

            $ticket->load(['user:id,name,role', 'order:id,order_serial_number']);

            return ['ticket' => $ticket, 'message' => $message];
        });
    }

    public function storeMessage(SupportTicket $ticket, User $user, string $body): SupportTicketMessage
    {
        $message = SupportTicketMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'body' => $body,
        ]);

        $ticket->forceFill(['last_message_at' => $message->created_at ?? now()])->save();

        $message->load(['user:id,name,role']);

        SafeBroadcast::safeDispatch(new SupportTicketMessageSent($message));

        return $message;
    }

    public function updateStatus(SupportTicket $ticket, string $status): SupportTicket
    {
        $ticket->forceFill(['status' => $status])->save();

        return $ticket;
    }

    /**
     * Support tickets opened by the requester for a specific order, with messages eager-loaded.
     *
     * @return Collection<int, SupportTicket>
     */
    public function getTicketsWithMessagesForOrder(User $user, int $orderId): Collection
    {
        $this->assertOrderLinkedToRequester($user, $orderId);

        return SupportTicket::query()
            ->where('order_id', $orderId)
            ->where('user_id', $user->id)
            ->with(['messages.user:id,name,role'])
            ->orderBy('id')
            ->get();
    }

    public function assertOrderLinkedToRequester(User $user, ?int $orderId): void
    {
        if ($orderId === null) {
            return;
        }

        $order = Order::query()->find($orderId);

        abort_if($order === null, 422, __('Invalid order.'));

        if ($user->role === 'customer') {
            abort_if((int) $order->user_id !== (int) $user->id, 422, __('This order does not belong to you.'));
        }

        if ($user->role === 'delivery') {
            $delivery = Delivery::query()->where('user_id', $user->id)->first();
            abort_if($delivery === null, 422, __('No delivery profile found.'));
            abort_if((int) $order->delivery_id !== (int) $delivery->id, 422, __('This order is not assigned to you.'));
        }
    }
}
