<?php

namespace App\Services;

use App\Events\OrderChatMessageSent;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderChatMessage;
use App\Models\User;
use App\Support\SafeBroadcast;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderChatService
{
    /**
     * Restaurant managers, branch staff, and the assigned delivery driver may use order chat.
     */
    public function userCanParticipateInOrderChat(User $user, Order $order): bool
    {
        if ($user->role === 'restaurant_manager') {
            return (int) $user->restaurant_id === (int) $order->restaurant_id;
        }

        if ($user->role === 'branch_employee') {
            return (int) $user->restaurant_branch_id === (int) $order->restaurant_branch_id;
        }

        if ($user->role === 'delivery') {
            if ($order->delivery_id === null) {
                return false;
            }

            $delivery = $this->deliveryForUser($user->id);

            return $delivery !== null && (int) $order->delivery_id === (int) $delivery->id;
        }

        return false;
    }

    public function findOrderForChat(User $user, int $orderId): ?Order
    {
        $order = Order::query()->find($orderId);

        if ($order === null) {
            return null;
        }

        if (! $this->userCanParticipateInOrderChat($user, $order)) {
            return null;
        }

        return $order;
    }

    /**
     * @return LengthAwarePaginator<int, OrderChatMessage>
     */
    public function paginateMessages(Order $order, int $perPage = 50): LengthAwarePaginator
    {
        return OrderChatMessage::query()
            ->where('order_id', $order->id)
            ->with(['user:id,name,role'])
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function storeMessage(Order $order, User $user, string $body): OrderChatMessage
    {
        $message = OrderChatMessage::query()->create([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'sender_role' => $user->role,
            'body' => $body,
        ]);

        $message->load(['user:id,name,role']);

        SafeBroadcast::safeDispatch(new OrderChatMessageSent($message));

        return $message;
    }

    private function deliveryForUser(int $userId): ?Delivery
    {
        return Delivery::query()->where('user_id', $userId)->first();
    }
}
