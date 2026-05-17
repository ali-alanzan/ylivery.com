<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\User;
use App\Repositories\RestaurantBranchRepository;
use App\Repositories\RestaurantRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class RestaurantService
{
    protected $restaurantRepository;

    protected $restaurantBranchRepository;

    protected UserService $userService;

    public function __construct(
        RestaurantRepository $restaurantRepository,
        RestaurantBranchRepository $restaurantBranchRepository,
        UserService $userService
    ) {
        $this->restaurantRepository = $restaurantRepository;
        $this->restaurantBranchRepository = $restaurantBranchRepository;
        $this->userService = $userService;
    }

    public function getAllRestaurants()
    {
        return $this->restaurantRepository->all();
    }

    public function getPaginatedRestaurants(int $perPage = 15)
    {
        return $this->restaurantRepository->paginate($perPage);
    }

    public function createRestaurant(array $data)
    {
        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $data['image'] = $data['image']->store('uploads/restaurants', 'public');
        }

        $restaurant = $this->restaurantRepository->create($data);

        $restaurant->branches()->createMany($data['branches']);

        // Create restaurant admin (manager) user linked to this restaurant
        $adminPayload = [
            'name' => $data['admin_name'],
            'email' => $data['admin_email'],
            'phone' => $data['admin_phone'],
            'password' => $data['admin_password'],
            'role' => 'restaurant_manager',
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
            'is_verified' => true,
        ];

        $this->userService->createUser($adminPayload);

        return $restaurant;
    }

    public function updateRestaurant(Restaurant $restaurant, array $data)
    {
        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $existingImage = $restaurant->getRawOriginal('image');
            if ($existingImage) {
                Storage::disk('public')->delete($existingImage);
            }
            $data['image'] = $data['image']->store('uploads/restaurants', 'public');
        }

        $restaurant = $this->restaurantRepository->update($restaurant, $data);

        // Sync branches: update existing, delete removed, add new
        if (isset($data['branches']) && is_array($data['branches'])) {
            $submittedBranches = $data['branches'];

            $existingIds = collect($submittedBranches)
                ->pluck('id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->all();
            // dd($existingIds);

            // Delete branches that are no longer present
            $restaurant->branches()
                ->whereNotIn('id', $existingIds ?: [0])
                ->delete();

            foreach ($submittedBranches as $branchData) {
                $branchPayload = [
                    'name' => $branchData['name'] ?? [],
                    'address' => $branchData['address'] ?? '',
                    'phone' => $branchData['phone'] ?? null,
                    'latitude' => $branchData['latitude'] ?? '',
                    'longitude' => $branchData['longitude'] ?? '',
                    'is_active' => isset($branchData['is_active']) ? (bool) $branchData['is_active'] : false,
                ];

                if (! empty($branchData['id'])) {
                    // Update existing branch
                    $restaurant->branches()
                        ->where('id', (int) $branchData['id'])
                        ->update($branchPayload);
                } else {
                    // Create new branch
                    $restaurant->branches()->create($branchPayload);
                }
            }
        }

        // Update restaurant admin (manager) user if admin data provided
        if (
            isset($data['admin_id']) &&
            (isset($data['admin_name']) || isset($data['admin_email']) || isset($data['admin_phone']))
        ) {
            /** @var \App\Models\User|null $admin */
            $admin = User::query()
                ->where('id', (int) $data['admin_id'])
                ->where('role', 'restaurant_manager')
                ->where('restaurant_id', $restaurant->id)
                ->first();

            if ($admin) {
                $adminPayload = [
                    'name' => $data['admin_name'] ?? $admin->name,
                    'email' => $data['admin_email'] ?? $admin->email,
                    'phone' => $data['admin_phone'] ?? $admin->phone,
                    'role' => 'restaurant_manager',
                    'restaurant_id' => $restaurant->id,
                    'is_active' => $admin->is_active,
                    'is_verified' => $admin->is_verified,
                ];

                $this->userService->updateUser($admin, $adminPayload);
            }
        }

        return $restaurant;
    }

    public function deleteRestaurant(Restaurant $restaurant)
    {
        $existingImage = $restaurant->getRawOriginal('image');
        if ($existingImage) {
            Storage::disk('public')->delete($existingImage);
        }

        return $this->restaurantRepository->delete($restaurant);
    }

    public function getRestaurantById(int $id)
    {
        return $this->restaurantRepository->findById($id);
    }
}
