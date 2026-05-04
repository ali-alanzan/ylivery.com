<?php

namespace Tests\Feature;

use App\Events\OrderChatMessageSent;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderChatMessage;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class OrderChatTest extends TestCase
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
    private function createDriver(int $serial = 9101): array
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

    private function bearerToken(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    public function test_order_chat_message_sent_broadcasts_on_private_order_channel(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009101',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111111',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $manager = User::query()->create([
            'name' => 'Manager',
            'email' => 'mgr@test.local',
            'phone' => '05000009101',
            'password' => bcrypt('password'),
            'role' => 'restaurant_manager',
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $message = OrderChatMessage::query()->create([
            'order_id' => $order->id,
            'user_id' => $manager->id,
            'sender_role' => 'restaurant_manager',
            'body' => 'Hello driver',
        ]);

        $message->load('user');

        $event = new OrderChatMessageSent($message);
        $names = array_map(fn ($c) => $c->name, $event->broadcastOn());

        $this->assertContains('private-order-chat.'.$order->id, $names);
        $this->assertSame('order.chat.message', $event->broadcastAs());
        $this->assertArrayHasKey('message', $event->broadcastWith());
    }

    public function test_restaurant_manager_can_list_and_post_chat_via_api(): void
    {
        Event::fake([OrderChatMessageSent::class]);

        [$restaurant, $branch] = $this->seedRestaurant();
        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009102',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111112',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $manager = User::query()->create([
            'name' => 'Manager',
            'email' => 'mgr2@test.local',
            'phone' => '05000009102',
            'password' => bcrypt('password'),
            'role' => 'restaurant_manager',
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $token = $this->bearerToken($manager);

        $list = $this->getJson('/api/restaurant/orders/'.$order->id.'/chat/messages', [
            'Authorization' => 'Bearer '.$token,
        ]);

        $list->assertOk();
        $list->assertJsonPath('data.channel', 'order-chat.'.$order->id);

        $post = $this->postJson('/api/restaurant/orders/'.$order->id.'/chat/messages', [
            'body' => 'Ready for pickup',
        ], [
            'Authorization' => 'Bearer '.$token,
        ]);

        $post->assertCreated();
        $post->assertJsonPath('data.message.body', 'Ready for pickup');

        $this->assertDatabaseHas('order_chat_messages', [
            'order_id' => $order->id,
            'user_id' => $manager->id,
            'body' => 'Ready for pickup',
        ]);

        Event::assertDispatched(OrderChatMessageSent::class);
    }

    public function test_assigned_driver_can_post_chat(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [$driver, $delivery] = $this->createDriver(9103);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009103',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111113',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'accepted',
        ]);

        $this->postJson('/api/delivery/orders/'.$order->id.'/chat/messages', [
            'body' => 'On my way',
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($driver),
        ])->assertCreated();
    }

    public function test_other_restaurant_manager_cannot_post_chat(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [$otherRestaurant] = $this->seedRestaurant();

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009103b',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111199',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $stranger = User::query()->create([
            'name' => 'Other',
            'email' => 'other@test.local',
            'phone' => '05000019903',
            'password' => bcrypt('password'),
            'role' => 'restaurant_manager',
            'restaurant_id' => $otherRestaurant->id,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $this->postJson('/api/restaurant/orders/'.$order->id.'/chat/messages', [
            'body' => 'Hi',
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($stranger),
        ])->assertNotFound();
    }

    public function test_driver_cannot_chat_until_assigned(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [$driver] = $this->createDriver(9104);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009104',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111114',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $this->postJson('/api/delivery/orders/'.$order->id.'/chat/messages', [
            'body' => 'Hi',
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($driver),
        ])->assertNotFound();
    }

    public function test_branch_employee_only_accesses_own_branch_orders(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [, $otherBranch] = $this->seedRestaurant();

        $employee = User::query()->create([
            'name' => 'Staff',
            'email' => 'staff@test.local',
            'phone' => '05000009105',
            'password' => bcrypt('password'),
            'role' => 'branch_employee',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $orderSameBranch = Order::query()->create([
            'order_serial_number' => 'ORD-00009105a',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111115',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $orderOtherBranch = Order::query()->create([
            'order_serial_number' => 'ORD-00009105b',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111116',
            'client_name' => 'C',
            'restaurant_id' => $otherBranch->restaurant_id,
            'restaurant_branch_id' => $otherBranch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $token = $this->bearerToken($employee);

        $this->getJson('/api/restaurant/orders/'.$orderSameBranch->id.'/chat/messages', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        $this->getJson('/api/restaurant/orders/'.$orderOtherBranch->id.'/chat/messages', [
            'Authorization' => 'Bearer '.$token,
        ])->assertNotFound();
    }

    public function test_private_channel_subscription_authorized_for_participants(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [$driver, $delivery] = $this->createDriver(9106);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009106',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111117',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'accepted',
        ]);

        $manager = User::query()->create([
            'name' => 'Manager',
            'email' => 'mgr6@test.local',
            'phone' => '05000019906',
            'password' => bcrypt('password'),
            'role' => 'restaurant_manager',
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $response = $this->postJson('/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => 'private-order-chat.'.$order->id,
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($manager),
        ]);

        $response->assertOk();

        $this->flushSession();

        $responseDriver = $this->postJson('/broadcasting/auth', [
            'socket_id' => '123.457',
            'channel_name' => 'private-order-chat.'.$order->id,
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($driver),
        ]);

        $responseDriver->assertOk();
    }

    public function test_comma_separated_role_middleware_allows_branch_employee_on_restaurant_routes(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();

        $employee = User::query()->create([
            'name' => 'Staff',
            'email' => 'staff7@test.local',
            'phone' => '05000009107',
            'password' => bcrypt('password'),
            'role' => 'branch_employee',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00009107',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111118',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $this->getJson('/api/restaurant/orders/'.$order->id.'/chat/messages', [
            'Authorization' => 'Bearer '.$this->bearerToken($employee),
        ])->assertOk();
    }
}
