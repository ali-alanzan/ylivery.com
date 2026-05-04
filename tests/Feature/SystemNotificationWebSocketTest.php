<?php

namespace Tests\Feature;

use App\Events\SystemNotificationPushed;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use App\Notifications\NewOrderNotification;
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
}
