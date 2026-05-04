<?php

namespace Tests\Feature\Api;

use App\Models\Delivery;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryOrdersTest extends TestCase
{
    use RefreshDatabase;

    private function seedRestaurant(): array
    {
        $restaurant = Restaurant::query()->create([
            'name' => ['en' => 'R'],
            'is_active' => true,
        ]);

        $branch = RestaurantBranch::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => ['en' => 'B'],
            'address' => 'Addr',
            'latitude' => '1',
            'longitude' => '2',
            'is_active' => true,
        ]);

        return [$restaurant, $branch];
    }

    /**
     * @return array{0: User, 1: Delivery}
     */
    private function createDriver(int $serial = 9001): array
    {
        $user = User::query()->create([
            'name' => 'Driver '.$serial,
            'email' => 'driver'.$serial.'@test.local',
            'phone' => '050000'.str_pad((string) $serial, 5, '0', STR_PAD_LEFT),
            'password' => bcrypt('password'),
            'role' => 'delivery',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $delivery = Delivery::query()->create([
            'user_id' => $user->id,
            'serial' => $serial,
            'vehicle_type' => 'bike',
            'vehicle_number' => 'V-'.$serial,
        ]);

        return [$user, $delivery];
    }

    private function driverToken(User $user): string
    {
        $response = $this->postJson('/api/auth/login', [
            'phone' => $user->phone,
            'password' => 'password',
        ]);

        $response->assertOk();

        return (string) $response->json('data.token');
    }

    public function test_accepting_unassigned_pending_order_assigns_delivery_and_lists_under_status_accepted(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [$driver, $delivery] = $this->createDriver();

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009901',
            'payment_type' => 'cash',
            'order_amount' => 75.5,
            'client_phone' => '0511111111',
            'client_name' => 'Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $token = $this->driverToken($driver);

        $this->withToken($token)
            ->postJson("/api/delivery/orders/{$order->id}/status", [
                'status' => 'accepted',
            ])
            ->assertOk();

        $order->refresh();
        $this->assertSame($delivery->id, (int) $order->delivery_id);
        $this->assertSame('accepted', $order->status);

        $list = $this->withToken($token)
            ->getJson('/api/delivery/orders?status=accepted')
            ->assertOk();

        $ids = collect($list->json('data.data'))->pluck('id')->all();
        $this->assertContains($order->id, $ids);
    }

    public function test_scope_previous_includes_online_delivered_and_cash_accepted_for_this_driver(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [$driver, $delivery] = $this->createDriver(9002);

        $onlineDone = Order::query()->create([
            'order_serial_number' => 'ORD-00009902',
            'payment_type' => 'online',
            'order_amount' => 40,
            'client_phone' => '0511111112',
            'client_name' => 'C2',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'delivered',
        ]);

        $cashAccepted = Order::query()->create([
            'order_serial_number' => 'ORD-00009903',
            'payment_type' => 'cash',
            'order_amount' => 90,
            'client_phone' => '0511111113',
            'client_name' => 'C3',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'accepted',
        ]);

        $token = $this->driverToken($driver);

        $res = $this->withToken($token)
            ->getJson('/api/delivery/orders?scope=previous')
            ->assertOk();

        $ids = collect($res->json('data.data'))->pluck('id')->all();
        $this->assertContains($onlineDone->id, $ids);
        $this->assertContains($cashAccepted->id, $ids);

        $filtered = $this->withToken($token)
            ->getJson('/api/delivery/orders?scope=previous&status=accepted')
            ->assertOk();

        $filteredIds = collect($filtered->json('data.data'))->pluck('id')->all();
        $this->assertContains($cashAccepted->id, $filteredIds);
        $this->assertNotContains($onlineDone->id, $filteredIds);
    }

    public function test_type_prev_alias_matches_scope_previous(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [$driver, $delivery] = $this->createDriver(9003);

        $cashAccepted = Order::query()->create([
            'order_serial_number' => 'ORD-00009904',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111114',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'accepted',
        ]);

        $token = $this->driverToken($driver);

        $res = $this->withToken($token)
            ->getJson('/api/delivery/orders?type=prev')
            ->assertOk();

        $ids = collect($res->json('data.data'))->pluck('id')->all();
        $this->assertContains($cashAccepted->id, $ids);
    }

    public function test_cash_payment_confirmed_sets_timestamp_without_extra_fields(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [$driver, $delivery] = $this->createDriver(9004);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009905',
            'payment_type' => 'cash',
            'order_amount' => 120,
            'client_phone' => '0511111115',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'accepted',
        ]);

        $token = $this->driverToken($driver);

        $this->withToken($token)
            ->postJson("/api/delivery/orders/{$order->id}/status", [
                'status' => 'delivered',
                'cash_payment_confirmed' => true,
            ])
            ->assertOk();

        $order->refresh();
        $this->assertNotNull($order->cash_received_confirmed_at);
        $this->assertFalse($order->needs_cash_deposit);
    }
}
