<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BranchEmployeeController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Display a listing of branch employees for restaurant manager.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $restaurant = Restaurant::with('branches')->findOrFail($restaurantId);

        // Get all branch employees for this restaurant
        $employees = User::where('role', 'branch_employee')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->with('branch')
            ->latest()
            ->paginate(15);

        return view('dashboard.restaurant.employees.index', compact('restaurant', 'employees'));
    }

    /**
     * Show the form for creating a new branch employee.
     */
    public function create()
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $restaurant = Restaurant::with('branches')->findOrFail($restaurantId);
        $branches = $restaurant->branches()->where('is_active', true)->get();

        return view('dashboard.restaurant.employees.create', compact('restaurant', 'branches'));
    }

    /**
     * Store a newly created branch employee.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'required|string|max:20|unique:users,phone',
            'password' => 'required|string|min:8|confirmed',
            'restaurant_branch_id' => 'required|exists:restaurant_branches,id',
            'image' => 'nullable|image|max:2048',
            'is_active' => 'boolean',
        ]);

        // Verify that the branch belongs to the restaurant
        $branch = RestaurantBranch::where('restaurant_id', $restaurantId)
            ->findOrFail($validated['restaurant_branch_id']);

        $validated['role'] = 'branch_employee';
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_verified'] = true;

        $this->userService->createUser($validated);

        return redirect()
            ->route('restaurant.employees.index')
            ->with('success', __('Branch employee created successfully'));
    }

    /**
     * Display the specified branch employee.
     */
    public function show(int $id)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $employee = User::where('role', 'branch_employee')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->with('branch')
            ->findOrFail($id);

        return view('dashboard.restaurant.employees.show', compact('employee'));
    }

    /**
     * Show the form for editing the specified branch employee.
     */
    public function edit(int $id)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $employee = User::where('role', 'branch_employee')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->with('branch')
            ->findOrFail($id);

        $restaurant = Restaurant::with('branches')->findOrFail($restaurantId);
        $branches = $restaurant->branches()->where('is_active', true)->get();

        return view('dashboard.restaurant.employees.edit', compact('employee', 'restaurant', 'branches'));
    }

    /**
     * Update the specified branch employee.
     */
    public function update(Request $request, int $id)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $employee = User::where('role', 'branch_employee')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$id,
            'phone' => 'required|string|max:20|unique:users,phone,'.$id,
            'password' => 'nullable|string|min:8|confirmed',
            'restaurant_branch_id' => 'required|exists:restaurant_branches,id',
            'image' => 'nullable|image|max:2048',
            'is_active' => 'boolean',
        ]);

        // Verify that the branch belongs to the restaurant
        $branch = RestaurantBranch::where('restaurant_id', $restaurantId)
            ->findOrFail($validated['restaurant_branch_id']);

        $validated['role'] = 'branch_employee';
        $validated['is_active'] = $request->boolean('is_active', false);

        // Remove password if empty
        if (empty($validated['password'])) {
            unset($validated['password'], $validated['password_confirmation']);
        }

        $this->userService->updateUser($employee, $validated);

        return redirect()
            ->route('restaurant.employees.index')
            ->with('success', __('Branch employee updated successfully'));
    }

    /**
     * Remove the specified branch employee.
     */
    public function destroy(int $id)
    {
        $user = Auth::user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $employee = User::where('role', 'branch_employee')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->findOrFail($id);

        $this->userService->deleteUser($employee);

        return redirect()
            ->route('restaurant.employees.index')
            ->with('success', __('Branch employee deleted successfully'));
    }
}
