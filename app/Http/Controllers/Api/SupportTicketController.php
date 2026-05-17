<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SupportTicketMessageStoreRequest;
use App\Http\Requests\Api\SupportTicketStoreRequest;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\SupportTicketService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SupportTicketController extends Controller
{
    public function __construct(
        protected SupportTicketService $supportTicketService,
    ) {}

    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $tickets = $this->supportTicketService->paginateTicketsForRequester($user, $perPage);
        $tickets->through(fn (SupportTicket $ticket): array => $this->ticketSummary($ticket));

        return ApiResponse::success([
            'tickets' => $tickets,
            'realtime' => $this->realtimeClientConfig(),
        ], __('Support tickets retrieved successfully.'));
    }

    public function store(SupportTicketStoreRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $validated = $request->validated();
        $this->supportTicketService->assertOrderLinkedToRequester($user, $validated['order_id'] ?? null);

        $created = $this->supportTicketService->createTicket($user, $validated);

        return ApiResponse::success([
            'ticket' => $this->ticketDetail($created['ticket']),
            'message' => $this->messagePayload($created['message']),
            'channel' => 'support-ticket.'.$created['ticket']->id,
            'realtime' => $this->realtimeClientConfig(),
        ], __('Support ticket created successfully.'), Response::HTTP_CREATED);
    }

    public function forOrder(Request $request, int $orderId)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $tickets = $this->supportTicketService->getTicketsWithMessagesForOrder($user, $orderId);

        return ApiResponse::success([
            'order_id' => $orderId,
            'tickets' => $tickets->map(fn (SupportTicket $ticket): array => [
                'id' => $ticket->id,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'last_message_at' => $ticket->last_message_at?->toIso8601String(),
                'created_at' => $ticket->created_at?->toIso8601String(),
                'messages' => $ticket->messages->map(
                    fn (SupportTicketMessage $message): array => $this->messagePayload($message),
                )->values()->all(),
                'channel' => 'support-ticket.'.$ticket->id,
            ])->values()->all(),
            'realtime' => $this->realtimeClientConfig(),
        ], __('Support tickets for order retrieved successfully.'));
    }

    public function show(Request $request, int $ticketId)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $ticket = $this->supportTicketService->findTicketForUser($user, $ticketId);

        abort_if($ticket === null, Response::HTTP_NOT_FOUND);

        return ApiResponse::success([
            'ticket' => $this->ticketDetail($ticket),
            'realtime' => $this->realtimeClientConfig(),
        ], __('Support ticket retrieved successfully.'));
    }

    public function messages(Request $request, int $ticketId)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $ticket = $this->supportTicketService->findTicketForUser($user, $ticketId);

        abort_if($ticket === null, Response::HTTP_NOT_FOUND);

        $perPage = min(max((int) $request->query('per_page', 50), 1), 100);
        $messages = $this->supportTicketService->paginateMessages($ticket, $perPage);
        $messages->through(fn (SupportTicketMessage $message): array => $this->messagePayload($message));

        return ApiResponse::success([
            'channel' => 'support-ticket.'.$ticket->id,
            'messages' => $messages,
            'realtime' => $this->realtimeClientConfig(),
        ], __('Messages retrieved successfully.'));
    }

    public function storeMessage(SupportTicketMessageStoreRequest $request, int $ticketId)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $ticket = $this->supportTicketService->findTicketForUser($user, $ticketId);

        abort_if($ticket === null, Response::HTTP_NOT_FOUND);

        if (! $this->supportTicketService->userCanPostMessage($user, $ticket)) {
            return ApiResponse::error(__('You cannot post to this ticket.'), Response::HTTP_FORBIDDEN);
        }

        $message = $this->supportTicketService->storeMessage(
            $ticket,
            $user,
            $request->validated('body'),
        );

        return ApiResponse::success([
            'channel' => 'support-ticket.'.$ticket->id,
            'message' => $this->messagePayload($message),
            'realtime' => $this->realtimeClientConfig(),
        ], __('Message sent successfully.'), Response::HTTP_CREATED);
    }

    /**
     * @return array<string, mixed>
     */
    private function ticketSummary(SupportTicket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'subject' => $ticket->subject,
            'status' => $ticket->status,
            'order_id' => $ticket->order_id,
            'last_message_at' => $ticket->last_message_at?->toIso8601String(),
            'created_at' => $ticket->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ticketDetail(SupportTicket $ticket): array
    {
        $ticket->loadMissing(['user:id,name,role,phone', 'order:id,order_serial_number']);

        return [
            'id' => $ticket->id,
            'subject' => $ticket->subject,
            'status' => $ticket->status,
            'order_id' => $ticket->order_id,
            'order_serial_number' => $ticket->order?->order_serial_number,
            'last_message_at' => $ticket->last_message_at?->toIso8601String(),
            'created_at' => $ticket->created_at?->toIso8601String(),
            'requester' => $ticket->user ? [
                'id' => $ticket->user->id,
                'name' => $ticket->user->name,
                'role' => $ticket->user->role,
                'phone' => $ticket->user->phone,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function messagePayload(SupportTicketMessage $message): array
    {
        $message->loadMissing(['user:id,name,role']);

        return [
            'id' => $message->id,
            'support_ticket_id' => $message->support_ticket_id,
            'body' => $message->body,
            'created_at' => $message->created_at?->toIso8601String(),
            'user' => $message->user ? [
                'id' => $message->user->id,
                'name' => $message->user->name,
                'role' => $message->user->role,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function realtimeClientConfig(): ?array
    {
        if (config('broadcasting.default') === 'null') {
            return null;
        }

        $connection = (string) config('broadcasting.default');
        /** @var array<string, mixed> $settings */
        $settings = config("broadcasting.connections.{$connection}", []);
        /** @var array<string, mixed> $client */
        $client = is_array($settings['client'] ?? null) ? $settings['client'] : [];
        /** @var array<string, mixed> $options */
        $options = is_array($settings['options'] ?? null) ? $settings['options'] : [];

        return [
            'driver' => $connection,
            'key' => $settings['key'] ?? null,
            'ws_host' => $client['host'] ?? ($options['host'] ?? null),
            'ws_port' => isset($client['port'])
                ? (int) $client['port']
                : (isset($options['port']) ? (int) $options['port'] : null),
            'ws_scheme' => $client['scheme'] ?? ($options['scheme'] ?? 'https'),
            'auth_url' => url('/broadcasting/auth'),
        ];
    }
}
