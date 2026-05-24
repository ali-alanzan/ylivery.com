<?php

use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\OrderChatService;
use App\Services\SupportTicketService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/**
 * Driver orders feed: pending pool orders (delivery_id null) and pending orders
 * pre-assigned to a driver. Clients should show order.created when delivery_id is
 * null or matches the logged-in driver's delivery profile; ignore others.
 */
Broadcast::channel('delivery.orders', function (User $user): bool {
    return $user->role === 'delivery';
});

Broadcast::channel('delivery.user.{userId}', function (User $user, string $userId): bool {
    return $user->role === 'delivery' && (int) $user->id === (int) $userId;
});

/**
 * Per-order chat: restaurant manager / branch employee for that order, or assigned driver.
 */
Broadcast::channel('order-chat.{orderId}', function (?User $user, string $orderId): bool {
    if ($user === null) {
        return false;
    }

    $order = Order::query()->find((int) $orderId);

    if ($order === null) {
        return false;
    }

    return app(OrderChatService::class)->userCanParticipateInOrderChat($user, $order);
});

/**
 * Support tickets: ticket requester (customer or delivery app) or admin dashboard.
 */
Broadcast::channel('support-ticket.{ticketId}', function ($user, string $ticketId): bool {
    if (! $user instanceof User) {
        return false;
    }

    $ticket = SupportTicket::query()->find((int) $ticketId);

    if ($ticket === null) {
        return false;
    }

    return app(SupportTicketService::class)->userCanViewTicket($user, $ticket);
});
