<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Delivery\StoreRequest;
use App\Http\Requests\Dashboard\Delivery\UpdateRequest;
use App\Models\Delivery;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Services\DeliveryService;
use App\Services\OrderService;

class DeliveryController extends Controller
{
    protected DeliveryService $deliveryService;

    protected OrderService $orderService;

    public function __construct(DeliveryService $deliveryService, OrderService $orderService)
    {
        $this->deliveryService = $deliveryService;
        $this->orderService = $orderService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $deliveries = $this->deliveryService->getAllDeliveries();

        return view('dashboard.deliveries.index', compact('deliveries'));
    }

    /**
     * Export deliveries as CSV (Excel compatible).
     * Optionally filtered by delivery type (sponsor, freelancer, 3pl).
     */
    public function export(\Illuminate\Http\Request $request)
    {
        $type = $request->query('type');

        $deliveriesQuery = Delivery::with(['user', 'restaurantBranch.restaurant']);

        if ($type) {
            $deliveriesQuery->where('type', $type);
        }

        $deliveries = $deliveriesQuery->get();

        $prefix = $type ? 'deliveries_'.$type.'_' : 'deliveries_';

        return $this->streamDeliveriesExport($deliveries, $prefix);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $restaurants = Restaurant::with('branches')->get();

        return view('dashboard.deliveries.create', compact('restaurants'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request)
    {
        $this->deliveryService->createDelivery($request->validated());

        return redirect()
            ->route('admin.deliveries.index')
            ->with('success', __('Delivery created successfully'));
    }

    /**
     * Display the specified resource.
     */
    public function show(\Illuminate\Http\Request $request, int $id)
    {
        $delivery = $this->deliveryService->getDeliveryById($id);

        abort_if(! $delivery, 404);

        $filters = [
            'status' => $request->query('status'),
            'restaurant_id' => $request->query('restaurant_id'),
            'restaurant_branch_id' => $request->query('restaurant_branch_id'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'time_from' => $request->query('time_from'),
            'time_to' => $request->query('time_to'),
        ];

        $orders = $this->orderService->getPaginatedOrdersByDeliveryWithFilters($delivery->id, $filters, 20);

        $restaurants = Restaurant::whereHas('orders', function ($query) use ($delivery): void {
            $query->where('delivery_id', $delivery->id);
        })->get();

        $branches = RestaurantBranch::whereHas('orders', function ($query) use ($delivery): void {
            $query->where('delivery_id', $delivery->id);
        })->get();

        return view('dashboard.deliveries.show', compact('delivery', 'orders', 'filters', 'restaurants', 'branches'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id)
    {
        $delivery = $this->deliveryService->getDeliveryById($id);

        abort_if(! $delivery, 404);

        $restaurants = Restaurant::with('branches')->get();

        return view('dashboard.deliveries.edit', compact('delivery', 'restaurants'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, Delivery $delivery)
    {
        $this->deliveryService->updateDelivery($delivery, $request->validated());

        return redirect()
            ->route('admin.deliveries.index')
            ->with('success', __('Delivery updated successfully'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Delivery $delivery)
    {
        $this->deliveryService->deleteDelivery($delivery);

        return redirect()
            ->route('admin.deliveries.index')
            ->with('success', __('Delivery deleted successfully'));
    }

    /**
     * Reset delivery user password and send it by email.
     */
    public function resetPassword(Delivery $delivery)
    {
        $this->deliveryService->resetDeliveryPasswordAndNotify($delivery);

        return redirect()
            ->route('admin.deliveries.index')
            ->with('success', __('A new password has been generated and emailed to the delivery driver.'));
    }

    /**
     * Stream deliveries collection as CSV response.
     *
     * @param  \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection  $deliveries
     */
    protected function streamDeliveriesExport($deliveries, string $prefix = 'deliveries_')
    {
        $fileName = $prefix.now()->format('Y-m-d_H-i-s').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ];

        $callback = static function () use ($deliveries): void {
            $handle = fopen('php://output', 'w');

            // Header
            fputcsv($handle, [
                'ID',
                'Name',
                'Phone',
                'Email',
                'Restaurant',
                'Branch',
                'Vehicle Type',
                'Vehicle Number',
                'Wallet Balance',
                'Status',
                'Online',
                'Active',
                'Type',
                'Sponsor Name',
                'National ID',
                'National ID Expiry',
                'Nationality',
                'Created At',
            ]);

            foreach ($deliveries as $delivery) {
                fputcsv($handle, [
                    $delivery->id,
                    $delivery->user?->name,
                    $delivery->user?->phone ? '="'.$delivery->user->phone.'"' : '',
                    $delivery->user?->email,
                    $delivery->restaurantBranch?->restaurant?->name,
                    $delivery->restaurantBranch?->name,
                    $delivery->vehicle_type,
                    $delivery->vehicle_number,
                    $delivery->wallet_balance,
                    $delivery->status,
                    $delivery->is_online ? 'yes' : 'no',
                    $delivery->is_active ? 'yes' : 'no',
                    $delivery->type,
                    $delivery->sponsor_name,
                    $delivery->national_id,
                    optional($delivery->national_exp_date)->format('Y-m-d'),
                    $delivery->nationality,
                    optional($delivery->created_at)->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
