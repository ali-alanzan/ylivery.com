<?php

namespace Tests\Feature;

use App\Events\SystemNotificationPushed;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SystemNotificationWebSocketTest extends TestCase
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

    public function test_database_notification_dispatches_system_notification_pushed_for_user(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();

        $manager = User::query()->create([
            'name' => 'Manager',
            'email' => 'mgr@test.local',
            'phone' => '05000009201',
            'password' => bcrypt('password'),
            'role' => 'restaurant_manager',
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
            'is_verified' => true,
        ]);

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

        $order->load(['restaurant', 'restaurantBranch']);

        $captured = null;
        Event::listen(SystemNotificationPushed::class, function (SystemNotificationPushed $event) use (&$captured): void {
            $captured = $event;
        });

        $manager->notify(new NewOrderNotification($order));

        $this->assertInstanceOf(SystemNotificationPushed::class, $captured);
        $this->assertSame($manager->id, $captured->userId);
        $this->assertArrayHasKey('message', $captured->payload);
        $this->assertSame('new_order', $captured->payload['type']);

        $channels = array_map(fn ($c) => $c->name, $captured->broadcastOn());
        $this->assertContains('private-App.Models.User.'.$manager->id, $channels);
        $this->assertSame('system.notification', $captured->broadcastAs());
        $this->assertArrayHasKey('body', $captured->broadcastWith());
    }

    public function test_database_notification_is_stored_when_reverb_publish_unreachable(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-id',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 1,
            'broadcasting.connections.reverb.options.scheme' => 'http',
            'broadcasting.connections.reverb.options.useTLS' => false,
        ]);

        [$restaurant, $branch] = $this->seedRestaurant();

        $manager = User::query()->create([
            'name' => 'Manager',
            'email' => 'mgr-unreachable@test.local',
            'phone' => '05000009202',
            'password' => bcrypt('password'),
            'role' => 'restaurant_manager',
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009202',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111112',
            'client_name' => 'Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $order->load(['restaurant', 'restaurantBranch']);

        $manager->notify(new NewOrderNotification($order));

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $manager->id,
            'notifiable_type' => User::class,
        ]);
    }

    public function test_order_service_create_order_when_reverb_publish_unreachable(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-id',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 1,
            'broadcasting.connections.reverb.options.scheme' => 'http',
            'broadcasting.connections.reverb.options.useTLS' => false,
        ]);

        [$restaurant, $branch] = $this->seedRestaurant();

        User::query()->create([
            'name' => 'Manager',
            'email' => 'mgr-create-order@test.local',
            'phone' => '05000009203',
            'password' => bcrypt('password'),
            'role' => 'restaurant_manager',
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $orderService = app(OrderService::class);

        $order = $orderService->createOrder([
            'order_serial_number' => '999',
            'client_phone' => '0511999999',
            'client_name' => 'Pool Client',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
            'payment_type' => 'cash',
            'order_amount' => 5,
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'pending',
            'delivery_id' => null,
        ]);
    }
}
