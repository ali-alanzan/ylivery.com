<?php

namespace Tests\Feature\Api;

use App\Models\Delivery;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderDeliveryLocationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Restaurant, 1: RestaurantBranch}
     */
    private function seedRestaurant(): array
    {
        $restaurant = Restaurant::query()->create([
            'name' => ['en' => 'R'],
            'is_active' => true,
        ]);

        $branch = RestaurantBranch::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => ['en' => 'B'],
            'address' => 'Branch Addr',
            'latitude' => '24.7000',
            'longitude' => '46.6000',
            'is_active' => true,
        ]);

        return [$restaurant, $branch];
    }

    public function test_delivery_order_show_includes_delivery_location(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();

        $driverUser = User::query()->create([
            'name' => 'Driver',
            'email' => 'driver-loc@test.local',
            'phone' => '0500001234',
            'password' => bcrypt('password'),
            'role' => 'delivery',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $delivery = Delivery::query()->create([
            'user_id' => $driverUser->id,
            'serial' => 8801,
            'vehicle_type' => 'bike',
            'vehicle_number' => 'V-8801',
        ]);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00008801',
            'payment_type' => 'cash',
            'order_amount' => 50,
            'client_phone' => '0512345678',
            'client_name' => 'Client',
            'delivery_address' => '123 Main St, Riyadh',
            'delivery_latitude' => '24.7136',
            'delivery_longitude' => '46.6753',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'accepted',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'phone' => $driverUser->phone,
            'password' => 'password',
        ]);

        $login->assertOk();
        $token = (string) $login->json('data.token');

        $response = $this->withToken($token)
            ->getJson("/api/delivery/orders/{$order->id}")
            ->assertOk();

        $data = $response->json('data');
        $this->assertSame('123 Main St, Riyadh', $data['delivery_address']);
        $this->assertSame('24.7136', $data['delivery_latitude']);
        $this->assertSame('46.6753', $data['delivery_longitude']);
    }

    public function test_customer_can_create_order_with_delivery_location(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();

        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'customer-loc@test.local',
            'phone' => '0500005678',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $login = $this->postJson('/api/auth/login', [
            'phone' => $customer->phone,
            'password' => 'password',
        ]);

        $login->assertOk();
        $token = (string) $login->json('data.token');

        $response = $this->withToken($token)
            ->postJson('/api/customer/orders', [
                'restaurant_id' => $restaurant->id,
                'restaurant_branch_id' => $branch->id,
                'delivery_address' => 'Customer home address',
                'delivery_latitude' => '24.8000',
                'delivery_longitude' => '46.7000',
                'payment_type' => 'online',
            ])
            ->assertCreated();

        $data = $response->json('data');
        $this->assertSame('Customer home address', $data['delivery_address']);
        $this->assertSame('24.8000', $data['delivery_latitude']);
        $this->assertSame('46.7000', $data['delivery_longitude']);
    }

    public function test_customer_can_create_order_without_coordinates(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();

        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'customer-no-coords@test.local',
            'phone' => '0500009999',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $login = $this->postJson('/api/auth/login', [
            'phone' => $customer->phone,
            'password' => 'password',
        ]);

        $login->assertOk();
        $token = (string) $login->json('data.token');

        $response = $this->withToken($token)
            ->postJson('/api/customer/orders', [
                'restaurant_id' => $restaurant->id,
                'restaurant_branch_id' => $branch->id,
                'delivery_address' => 'Address only, no GPS',
                'payment_type' => 'online',
            ])
            ->assertCreated();

        $data = $response->json('data');
        $this->assertSame('Address only, no GPS', $data['delivery_address']);
        $this->assertNull($data['delivery_latitude']);
        $this->assertNull($data['delivery_longitude']);
    }
}
