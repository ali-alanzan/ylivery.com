<?php

namespace Tests\Feature;

use App\Events\DeliveryOrderCreated;
use App\Events\DeliveryOrderLeftPool;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class DeliveryOrderLeftPoolBroadcastTest extends TestCase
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
    private function createDriver(int $serial = 9301): array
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

    public function test_event_targets_only_delivery_orders_channel(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009301',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111111',
            'client_name' => 'Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $event = new DeliveryOrderLeftPool($order, 'accepted');
        $names = array_map(fn ($c) => $c->name, $event->broadcastOn());
        $this->assertSame(['private-delivery.orders'], $names);
        $this->assertSame('order.left_pool', $event->broadcastAs());
        $this->assertSame([
            'order_id' => $order->id,
            'reason' => 'accepted',
            'assigned_to_user_id' => null,
        ], $event->broadcastWith());
    }

    public function test_accepting_pool_order_dispatches_left_pool_event(): void
    {
        Event::fake([DeliveryOrderLeftPool::class]);

        [$restaurant, $branch] = $this->seedRestaurant();
        [, $delivery] = $this->createDriver(9302);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009302',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111112',
            'client_name' => 'Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $this->app->make(OrderService::class)->updateOrderStatusForDelivery(
            $order,
            'accepted',
            $delivery->id,
        );

        Event::assertDispatched(DeliveryOrderLeftPool::class, function (DeliveryOrderLeftPool $event) use ($order, $delivery): bool {
            return $event->order->id === $order->id
                && $event->reason === 'accepted'
                && $event->broadcastWith()['assigned_to_user_id'] === $delivery->user_id;
        });
    }

    public function test_customer_cancelling_pending_unassigned_order_dispatches_left_pool(): void
    {
        Event::fake([DeliveryOrderLeftPool::class]);

        [$restaurant, $branch] = $this->seedRestaurant();

        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'cust9303@test.local',
            'phone' => '0511111113',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009303',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111113',
            'client_name' => 'Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
            'user_id' => $customer->id,
        ]);

        $this->app->make(OrderService::class)->cancelOrderForCustomer($customer, $order);

        Event::assertDispatched(DeliveryOrderLeftPool::class, function (DeliveryOrderLeftPool $event) use ($order): bool {
            return $event->order->id === $order->id && $event->reason === 'cancelled';
        });
    }

    public function test_updating_order_to_assign_driver_dispatches_left_pool_and_created(): void
    {
        Event::fake([DeliveryOrderLeftPool::class, DeliveryOrderCreated::class]);

        [$restaurant, $branch] = $this->seedRestaurant();
        [, $delivery] = $this->createDriver(9304);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009304',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111114',
            'client_name' => 'Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $this->app->make(OrderService::class)->updateOrder($order, [
            'client_phone' => $order->client_phone,
            'client_name' => $order->client_name,
            'restaurant_id' => $order->restaurant_id,
            'restaurant_branch_id' => $order->restaurant_branch_id,
            'delivery_id' => $delivery->id,
            'status' => 'pending',
            'payment_type' => $order->payment_type,
            'order_amount' => $order->order_amount,
        ]);

        Event::assertDispatched(DeliveryOrderLeftPool::class, function (DeliveryOrderLeftPool $event) use ($order): bool {
            return $event->order->id === $order->id && $event->reason === 'assigned';
        });

        Event::assertDispatched(DeliveryOrderCreated::class, function (DeliveryOrderCreated $event) use ($order, $delivery): bool {
            $names = array_map(fn ($c) => $c->name, $event->broadcastOn());

            return $event->order->id === $order->id
                && $event->order->delivery_id === $delivery->id
                && in_array('private-delivery.orders', $names, true);
        });
    }

    public function test_status_update_on_non_pool_order_does_not_dispatch_left_pool(): void
    {
        Event::fake([DeliveryOrderLeftPool::class]);

        [$restaurant, $branch] = $this->seedRestaurant();
        [, $delivery] = $this->createDriver(9305);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009305',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111115',
            'client_name' => 'Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'accepted',
        ]);

        $this->app->make(OrderService::class)->updateOrderStatusForDelivery(
            $order,
            'delivered',
            $delivery->id,
        );

        Event::assertNotDispatched(DeliveryOrderLeftPool::class);
    }
}
