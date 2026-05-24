<?php

namespace Tests\Feature;

use App\Events\DeliveryOrderCreated;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class DeliveryOrderCreatedBroadcastTest extends TestCase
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
    private function createDriver(int $serial = 9201): array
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

    public function test_unassigned_pending_order_targets_delivery_pool_channel(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009201',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111111',
            'client_name' => 'Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $order->load(['restaurant', 'restaurantBranch', 'delivery.user']);
        $event = new DeliveryOrderCreated($order);

        $this->assertTrue($event->broadcastWhen());
        $names = array_map(fn ($c) => $c->name, $event->broadcastOn());
        $this->assertContains('private-delivery.orders', $names);
    }

    public function test_assigned_pending_order_targets_orders_feed_and_driver_channel(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [$driver, $delivery] = $this->createDriver(9202);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009202',
            'payment_type' => 'cash',
            'order_amount' => 20,
            'client_phone' => '0511111112',
            'client_name' => 'Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'pending',
        ]);

        $order->load(['restaurant', 'restaurantBranch', 'delivery.user']);
        $event = new DeliveryOrderCreated($order);

        $this->assertTrue($event->broadcastWhen());
        $names = array_map(fn ($c) => $c->name, $event->broadcastOn());
        $this->assertContains('private-delivery.user.'.$driver->id, $names);
        $this->assertContains('private-delivery.orders', $names);

        $payload = $event->broadcastWith();
        $this->assertSame($driver->id, $payload['order']['assigned_to_user_id']);
        $this->assertSame($delivery->id, $payload['order']['delivery_id']);
    }

    public function test_accepted_unassigned_order_is_not_broadcastable(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009203',
            'payment_type' => 'cash',
            'order_amount' => 30,
            'client_phone' => '0511111113',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'accepted',
        ]);

        $order->load(['restaurant', 'restaurantBranch', 'delivery.user']);
        $event = new DeliveryOrderCreated($order);

        $this->assertFalse($event->broadcastWhen());
        $this->assertSame([], $event->broadcastOn());
    }

    public function test_create_order_dispatches_delivery_order_created_event(): void
    {
        Event::fake();

        [$restaurant, $branch] = $this->seedRestaurant();

        $this->app->make(OrderService::class)->createOrder([
            'client_phone' => '0511111114',
            'client_name' => 'Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
        ]);

        Event::assertDispatched(DeliveryOrderCreated::class, function (DeliveryOrderCreated $event): bool {
            return $event->broadcastWhen()
                && in_array('private-delivery.orders', array_map(fn ($c) => $c->name, $event->broadcastOn()), true);
        });
    }
}
