<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\OrderChatStoreRequest;
use App\Services\OrderChatService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class OrderChatController extends Controller
{
    public function __construct(
        protected OrderChatService $orderChatService,
    ) {}

    /**
     * Paginated chat history for an order (restaurant staff or assigned driver).
     */
    public function index(Request $request, int $orderId)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $order = $this->orderChatService->findOrderForChat($user, $orderId);

        abort_if(! $order, 404);

        $perPage = min(max((int) $request->query('per_page', 50), 1), 100);
        $messages = $this->orderChatService->paginateMessages($order, $perPage);

        return ApiResponse::success([
            'channel' => 'order-chat.'.$order->id,
            'messages' => $messages,
        ], __('Chat messages retrieved successfully.'));
    }

    /**
     * Post a message and broadcast it to the order's private WebSocket channel.
     */
    public function store(OrderChatStoreRequest $request, int $orderId)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $order = $this->orderChatService->findOrderForChat($user, $orderId);

        abort_if(! $order, 404);

        $message = $this->orderChatService->storeMessage(
            $order,
            $user,
            $request->validated('body'),
        );

        return ApiResponse::success([
            'channel' => 'order-chat.'.$order->id,
            'message' => $message,
        ], __('Message sent successfully.'), 201);
    }
}
