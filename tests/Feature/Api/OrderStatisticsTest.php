<?php

namespace Tests\Feature\Api;

use App\Models\Delivery;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStatisticsTest extends TestCase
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

    private function loginToken(User $user): string
    {
        $response = $this->postJson('/api/auth/login', [
            'phone' => $user->phone,
            'password' => 'password',
        ]);

        $response->assertOk();

        return (string) $response->json('data.token');
    }

    public function test_delivery_order_statistics_returns_shared_shape(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-17 12:00:00', 'UTC'));

        [$restaurant, $branch] = $this->seedRestaurant();

        $driverUser = User::query()->create([
            'name' => 'Driver',
            'email' => 'driver-stats-only@test.local',
            'phone' => '0500009202',
            'password' => bcrypt('password'),
            'role' => 'delivery',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $delivery = Delivery::query()->create([
            'user_id' => $driverUser->id,
            'serial' => 9202,
            'vehicle_type' => 'bike',
            'vehicle_number' => 'V-9202',
            'delivery_fee_per_order' => 15,
        ]);

        Order::query()->forceCreate([
            'order_serial_number' => 'ORD-D-1',
            'payment_type' => 'cash',
            'order_amount' => 50,
            'client_phone' => '0511111111',
            'client_name' => 'Client',
            'delivery_address' => 'Addr',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'accepted',
            'created_at' => Carbon::parse('2026-05-17 09:00:00'),
            'updated_at' => Carbon::parse('2026-05-17 09:00:00'),
        ]);

        Order::query()->forceCreate([
            'order_serial_number' => 'ORD-D-2',
            'payment_type' => 'cash',
            'order_amount' => 40,
            'client_phone' => '0511111112',
            'client_name' => 'Client',
            'delivery_address' => 'Addr 2',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'delivered',
            'created_at' => Carbon::parse('2026-05-17 10:00:00'),
            'updated_at' => Carbon::parse('2026-05-17 11:00:00'),
        ]);

        $driverToken = $this->loginToken($driverUser);

        $data = $this->getJson('/api/delivery/orders/statistics', [
            'Authorization' => 'Bearer '.$driverToken,
        ])->assertOk()->json('data');

        $this->assertSame(['orders_today_count', 'active_orders_count', 'today_earnings'], array_keys($data));
        $this->assertArrayNotHasKey('completed_orders_count', $data);
        $this->assertSame(2, $data['orders_today_count']);
        $this->assertSame(1, $data['active_orders_count']);
        $this->assertEqualsWithDelta(15.0, (float) $data['today_earnings'], 0.01);

        Carbon::setTestNow();
    }

    public function test_customer_order_statistics_returns_shared_shape(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-17 12:00:00', 'UTC'));

        [$restaurant, $branch] = $this->seedRestaurant();

        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'customer-stats-only@test.local',
            'phone' => '05000009101',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        Order::query()->forceCreate([
            'user_id' => $customer->id,
            'order_serial_number' => 'ORD-C-1',
            'payment_type' => 'cash',
            'order_amount' => 100,
            'client_phone' => $customer->phone,
            'client_name' => $customer->name,
            'delivery_address' => 'Addr 1',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'status' => 'accepted',
            'created_at' => Carbon::parse('2026-05-17 09:00:00'),
            'updated_at' => Carbon::parse('2026-05-17 09:00:00'),
        ]);

        Order::query()->forceCreate([
            'user_id' => $customer->id,
            'order_serial_number' => 'ORD-C-2',
            'payment_type' => 'cash',
            'order_amount' => 80,
            'client_phone' => $customer->phone,
            'client_name' => $customer->name,
            'delivery_address' => 'Addr 2',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'status' => 'delivered',
            'created_at' => Carbon::parse('2026-05-17 10:00:00'),
            'updated_at' => Carbon::parse('2026-05-17 10:00:00'),
        ]);

        Order::query()->forceCreate([
            'user_id' => $customer->id,
            'order_serial_number' => 'ORD-C-3',
            'payment_type' => 'cash',
            'order_amount' => 60,
            'client_phone' => $customer->phone,
            'client_name' => $customer->name,
            'delivery_address' => 'Addr 3',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'status' => 'pending',
            'created_at' => Carbon::parse('2026-05-16 10:00:00'),
            'updated_at' => Carbon::parse('2026-05-16 10:00:00'),
        ]);

        $customerToken = $this->loginToken($customer);

        $data = $this->getJson('/api/customer/orders/statistics', [
            'Authorization' => 'Bearer '.$customerToken,
        ])->assertOk()->json('data');

        $this->assertSame(['orders_today_count', 'active_orders_count'], array_keys($data));
        $this->assertArrayNotHasKey('today_earnings', $data);
        $this->assertArrayNotHasKey('completed_orders_count', $data);
        $this->assertSame(2, $data['orders_today_count']);
        $this->assertSame(2, $data['active_orders_count']);

        Carbon::setTestNow();
    }
}
