<?php

namespace App\Http\Controllers\Api\Delivery;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Delivery\UpdateStatusRequest;
use App\Services\DeliveryService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    public function __construct(
        protected DeliveryService $deliveryService,
    ) {}

    /**
     * Get the authenticated delivery driver's profile & status.
     */
    public function me(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $delivery = $this->deliveryService->getDeliveryWithActiveOrdersCountForUser($user->id);

        abort_if(! $delivery, 404);

        return ApiResponse::success([
            'user' => $user,
            'delivery' => $delivery,
            'realtime' => $this->realtimeClientConfig($user),
        ], __('Delivery profile retrieved successfully.'));
    }

    /**
     * Update the delivery driver's availability status and online flag.
     */
    public function update(UpdateStatusRequest $request)
    {
        $data = $request->validated();

        /** @var \App\Models\User $user */
        $user = $request->user();

        $delivery = $this->deliveryService->getDeliveryForUser($user->id);

        abort_if(! $delivery, 404);

        $delivery = $this->deliveryService->updateStatus($delivery, $data);

        return ApiResponse::success($delivery, __('Delivery status updated successfully'));
    }

    /**
     * Toggle delivery profile active (available for assignments) vs inactive.
     */
    public function toggleActive(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $delivery = $this->deliveryService->getDeliveryForUser($user->id);

        abort_if(! $delivery, 404);

        $delivery = $this->deliveryService->toggleActiveStatus($delivery);

        return ApiResponse::success($delivery, __('Delivery active status updated successfully.'));
    }

    /**
     * Daily active-time statistics (from tracked active / inactive toggles).
     */
    public function statistics(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $delivery = $this->deliveryService->getDeliveryForUser($user->id);

        abort_if(! $delivery, 404);

        $days = (int) $request->query('days', 7);
        $stats = $this->deliveryService->getStatisticsForDelivery($delivery, $days);

        return ApiResponse::success($stats, __('Statistics retrieved successfully.'));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function realtimeClientConfig(\App\Models\User $user): ?array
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
            'channels' => [
                'orders' => 'private-delivery.orders',
                'user_orders' => 'private-delivery.user.'.$user->id,
            ],
            'events' => [
                'order_created' => 'order.created',
                'order_left_pool' => 'order.left_pool',
            ],
        ];
    }
}
