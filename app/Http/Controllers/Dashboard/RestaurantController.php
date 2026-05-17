<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Restaurant\CreateRequest;
use App\Http\Requests\Dashboard\Restaurant\UpdateRequest;
use App\Models\Delivery;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\OrderService;
use App\Services\RestaurantService;
use Illuminate\Http\Request;

class RestaurantController extends Controller
{
    protected RestaurantService $restaurantService;

    protected OrderService $orderService;

    public function __construct(RestaurantService $restaurantService, OrderService $orderService)
    {
        $this->restaurantService = $restaurantService;
        $this->orderService = $orderService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $restaurants = $this->restaurantService->getAllRestaurants();

        return view('dashboard.restaurants.index', compact('restaurants'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('dashboard.restaurants.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CreateRequest $request)
    {
        $restaurant = $this->restaurantService->createRestaurant($request->validated());

        return redirect()->route('admin.restaurants.index')->with('success', 'Restaurant created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $id)
    {
        $restaurant = $this->restaurantService->getRestaurantById($id);

        abort_if(! $restaurant, 404);

        /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $restaurantManagers */
        $restaurantManagers = User::query()
            ->where('role', 'restaurant_manager')
            ->where('restaurant_id', $restaurant->id)
            ->latest()
            ->get();

        $filters = [
            'status' => $request->query('status'),
            'restaurant_branch_id' => $request->query('restaurant_branch_id'),
            'delivery_id' => $request->query('delivery_id'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'time_from' => $request->query('time_from'),
            'time_to' => $request->query('time_to'),
        ];

        $orders = $this->orderService->getPaginatedOrdersByRestaurant($restaurant->id, $filters, 20);

        $branches = $restaurant->branches;

        $deliveries = Delivery::with('user')
            ->whereHas('orders', function ($query) use ($restaurant): void {
                $query->where('restaurant_id', $restaurant->id);
            })
            ->get();

        return view('dashboard.restaurants.show', compact(
            'restaurant',
            'restaurantManagers',
            'orders',
            'filters',
            'branches',
            'deliveries'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $restaurant = $this->restaurantService->getRestaurantById($id);

        /** @var \App\Models\User|null $restaurantAdmin */
        $restaurantAdmin = User::query()
            ->where('role', 'restaurant_manager')
            ->where('restaurant_id', $restaurant?->id)
            ->first();

        return view('dashboard.restaurants.edit', compact('restaurant', 'restaurantAdmin'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, Restaurant $restaurant)
    {
        $restaurant = $this->restaurantService->updateRestaurant($restaurant, $request->validated());

        return redirect()->route('admin.restaurants.index')->with('success', 'Restaurant updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Restaurant $restaurant)
    {
        $restaurant = $this->restaurantService->deleteRestaurant($restaurant);

        return redirect()->route('admin.restaurants.index')->with('success', 'Restaurant deleted successfully');
    }
}
