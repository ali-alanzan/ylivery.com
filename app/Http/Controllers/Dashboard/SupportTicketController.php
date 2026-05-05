<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\SupportTicketMessageStoreRequest;
use App\Http\Requests\Dashboard\SupportTicketStatusUpdateRequest;
use App\Models\SupportTicket;
use App\Services\SupportTicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupportTicketController extends Controller
{
    public function __construct(
        protected SupportTicketService $supportTicketService,
    ) {}

    public function index(Request $request)
    {
        $status = $request->query('status');
        $perPage = 20;

        $tickets = $this->supportTicketService->paginateTicketsForAdmin($perPage, is_string($status) ? $status : null);

        return view('dashboard.support-tickets.index', [
            'tickets' => $tickets,
            'statusFilter' => $status,
        ]);
    }

    public function show(SupportTicket $supportTicket)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        abort_if(! $this->supportTicketService->userCanViewTicket($user, $supportTicket), 403);

        $supportTicket->load(['user:id,name,role,phone,email', 'order:id,order_serial_number']);

        $messages = $this->supportTicketService->paginateMessages($supportTicket, 100);

        $realtime = null;
        if (config('broadcasting.default') !== 'null') {
            $connection = (string) config('broadcasting.default');
            /** @var array<string, mixed> $settings */
            $settings = config("broadcasting.connections.{$connection}", []);
            /** @var array<string, mixed> $client */
            $client = is_array($settings['client'] ?? null) ? $settings['client'] : [];
            /** @var array<string, mixed> $options */
            $options = is_array($settings['options'] ?? null) ? $settings['options'] : [];
            $realtime = [
                'key' => $settings['key'] ?? null,
                'ws_host' => $client['host'] ?? ($options['host'] ?? null),
                'ws_port' => isset($client['port'])
                    ? (int) $client['port']
                    : (isset($options['port']) ? (int) $options['port'] : null),
                'ws_scheme' => $client['scheme'] ?? ($options['scheme'] ?? 'https'),
            ];
        }

        return view('dashboard.support-tickets.show', [
            'ticket' => $supportTicket,
            'messages' => $messages,
            'realtime' => $realtime,
        ]);
    }

    public function storeMessage(SupportTicketMessageStoreRequest $request, SupportTicket $supportTicket)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        abort_if(! $this->supportTicketService->userCanPostMessage($user, $supportTicket), 403);

        $this->supportTicketService->storeMessage(
            $supportTicket,
            $user,
            $request->validated('body'),
        );

        return redirect()
            ->route('admin.support-tickets.show', $supportTicket)
            ->with('success', __('Reply sent.'));
    }

    public function updateStatus(SupportTicketStatusUpdateRequest $request, SupportTicket $supportTicket)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        abort_if(! $this->supportTicketService->userCanViewTicket($user, $supportTicket), 403);

        $this->supportTicketService->updateStatus($supportTicket, $request->validated('status'));

        return redirect()
            ->route('admin.support-tickets.show', $supportTicket)
            ->with('success', __('Ticket status updated.'));
    }
}
