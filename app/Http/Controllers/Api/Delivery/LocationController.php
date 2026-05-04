<?php

namespace App\Http\Controllers\Api\Delivery;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Delivery\UpdateLocationRequest;
use App\Services\DeliveryService;
use App\Support\ApiResponse;

class LocationController extends Controller
{
    public function __construct(
        protected DeliveryService $deliveryService,
    ) {}

    /**
     * Update the driver's last known GPS coordinates.
     */
    public function update(UpdateLocationRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $delivery = $this->deliveryService->getDeliveryForUser($user->id);

        if (! $delivery) {
            return ApiResponse::error(__('Delivery profile not found.'), 404);
        }

        $data = $request->validated();
        $delivery = $this->deliveryService->updateLocation(
            $delivery,
            (float) $data['latitude'],
            (float) $data['longitude']
        );

        return ApiResponse::success($delivery, __('Location updated successfully.'));
    }
}
