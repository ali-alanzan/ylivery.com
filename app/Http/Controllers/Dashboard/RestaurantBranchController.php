<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Repositories\RestaurantBranchRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RestaurantBranchController extends Controller
{
    protected RestaurantBranchRepository $branchRepository;

    public function __construct(RestaurantBranchRepository $branchRepository)
    {
        $this->branchRepository = $branchRepository;
    }

    /**
     * Display a listing of branches for restaurant manager.
     */
    public function index()
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $restaurant = Restaurant::with('branches')->findOrFail($restaurantId);
        $branches = $restaurant->branches()->latest()->get();

        return view('dashboard.restaurant.branches.index', compact('restaurant', 'branches'));
    }

    /**
     * Show the form for creating a new branch.
     */
    public function create()
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $restaurant = Restaurant::findOrFail($restaurantId);

        return view('dashboard.restaurant.branches.create', compact('restaurant'));
    }

    /**
     * Store a newly created branch.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $validated = $request->validate([
            'name.ar' => 'required|string|max:255',
            'name.en' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'latitude' => 'required|string|max:255',
            'longitude' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        $validated['restaurant_id'] = $restaurantId;
        $validated['is_active'] = $request->boolean('is_active', true);

        $this->branchRepository->create($validated);

        return redirect()
            ->route('restaurant.branches.index')
            ->with('success', __('Branch created successfully'));
    }

    /**
     * Display the specified branch.
     */
    public function show(int $id)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $branch = RestaurantBranch::where('restaurant_id', $restaurantId)
            ->with(['restaurant', 'orders.client', 'orders.delivery.user'])
            ->findOrFail($id);

        return view('dashboard.restaurant.branches.show', compact('branch'));
    }

    /**
     * Show the form for editing the specified branch.
     */
    public function edit(int $id)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $branch = RestaurantBranch::where('restaurant_id', $restaurantId)->findOrFail($id);

        return view('dashboard.restaurant.branches.edit', compact('branch'));
    }

    /**
     * Update the specified branch.
     */
    public function update(Request $request, int $id)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $branch = RestaurantBranch::where('restaurant_id', $restaurantId)->findOrFail($id);

        $validated = $request->validate([
            'name.ar' => 'required|string|max:255',
            'name.en' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'latitude' => 'required|string|max:255',
            'longitude' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', false);

        $this->branchRepository->update($branch, $validated);

        return redirect()
            ->route('restaurant.branches.index')
            ->with('success', __('Branch updated successfully'));
    }

    /**
     * Remove the specified branch.
     */
    public function destroy(int $id)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $branch = RestaurantBranch::where('restaurant_id', $restaurantId)->findOrFail($id);

        $this->branchRepository->delete($branch);

        return redirect()
            ->route('restaurant.branches.index')
            ->with('success', __('Branch deleted successfully'));
    }
}
