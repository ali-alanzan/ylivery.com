<?php

namespace Tests\Feature;

use App\Events\SupportTicketMessageSent;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    /**
     * PHPUnit sets BROADCAST_CONNECTION=null; NullBroadcaster skips channel auth.
     * Use a signing broadcaster so /broadcasting/auth exercises channel callbacks.
     */
    private function useSigningBroadcasterForChannelAuth(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher' => [
                'driver' => 'pusher',
                'key' => 'test-broadcast-key',
                'secret' => 'test-broadcast-secret',
                'app_id' => 'test-broadcast-app',
                'options' => [
                    'cluster' => 'mt1',
                    'host' => '127.0.0.1',
                    'port' => 6001,
                    'scheme' => 'http',
                    'encrypted' => false,
                    'useTLS' => false,
                ],
            ],
        ]);

        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');
    }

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

    private function bearerToken(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    public function test_support_ticket_message_sent_broadcasts_on_private_channel(): void
    {
        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'cust@test.local',
            'phone' => '05000009201',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $ticket = SupportTicket::query()->create([
            'user_id' => $customer->id,
            'order_id' => null,
            'subject' => 'Help',
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $message = SupportTicketMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $customer->id,
            'body' => 'Hello',
        ]);

        $message->load('user');

        $event = new SupportTicketMessageSent($message);
        $names = array_map(fn ($c) => $c->name, $event->broadcastOn());

        $this->assertContains('private-support-ticket.'.$ticket->id, $names);
        $this->assertSame('support.ticket.message', $event->broadcastAs());
        $this->assertArrayHasKey('message', $event->broadcastWith());
    }

    public function test_customer_can_create_and_message_support_ticket_via_api(): void
    {
        Event::fake([SupportTicketMessageSent::class]);

        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'cust2@test.local',
            'phone' => '05000009202',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $token = $this->bearerToken($customer);

        $create = $this->postJson('/api/customer/support/tickets', [
            'subject' => 'Need help',
            'body' => 'First message',
        ], [
            'Authorization' => 'Bearer '.$token,
        ]);

        $create->assertCreated();
        $create->assertJsonPath('data.ticket.subject', 'Need help');
        $ticketId = (int) $create->json('data.ticket.id');

        $this->postJson('/api/customer/support/tickets/'.$ticketId.'/messages', [
            'body' => 'Second message',
        ], [
            'Authorization' => 'Bearer '.$token,
        ])->assertCreated();

        Event::assertDispatched(SupportTicketMessageSent::class);
    }

    public function test_delivery_driver_can_create_support_ticket(): void
    {
        Event::fake([SupportTicketMessageSent::class]);

        [$driver] = $this->createDriver(9203);

        $this->postJson('/api/delivery/support/tickets', [
            'subject' => 'Payout question',
            'body' => 'Hello support',
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($driver),
        ])->assertCreated();
    }

    public function test_customer_cannot_message_resolved_ticket(): void
    {
        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'cust3@test.local',
            'phone' => '05000009204',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $ticket = SupportTicket::query()->create([
            'user_id' => $customer->id,
            'order_id' => null,
            'subject' => 'X',
            'status' => 'resolved',
            'last_message_at' => now(),
        ]);

        $this->postJson('/api/customer/support/tickets/'.$ticket->id.'/messages', [
            'body' => 'Trying anyway',
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($customer),
        ])->assertForbidden();
    }

    public function test_private_support_channel_subscription_authorized_for_requester_and_admin(): void
    {
        $this->useSigningBroadcasterForChannelAuth();

        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'cust4@test.local',
            'phone' => '05000009205',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin4@test.local',
            'phone' => '05000009206',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $ticket = SupportTicket::query()->create([
            'user_id' => $customer->id,
            'order_id' => null,
            'subject' => 'T',
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $this->postJson('/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => 'private-support-ticket.'.$ticket->id,
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($customer),
        ])->assertOk();

        $this->postJson('/broadcasting/auth', [
            'socket_id' => '123.457',
            'channel_name' => 'private-support-ticket.'.$ticket->id,
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($admin),
        ])->assertOk();
    }

    public function test_stranger_cannot_subscribe_to_support_channel(): void
    {
        $this->useSigningBroadcasterForChannelAuth();

        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'cust5@test.local',
            'phone' => '05000009207',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $stranger = User::query()->create([
            'name' => 'Stranger',
            'email' => 'str5@test.local',
            'phone' => '05000009208',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $ticket = SupportTicket::query()->create([
            'user_id' => $customer->id,
            'order_id' => null,
            'subject' => 'T',
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $this->assertNotSame($stranger->id, $ticket->user_id);

        $this->postJson('/broadcasting/auth', [
            'socket_id' => '123.458',
            'channel_name' => 'private-support-ticket.'.$ticket->id,
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($stranger),
        ])->assertForbidden();
    }

    public function test_customer_can_list_support_tickets_and_messages_for_order(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();

        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'cust7@test.local',
            'phone' => '05000009210',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_serial_number' => 'ORD-00009210',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111121',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $ticket = SupportTicket::query()->create([
            'user_id' => $customer->id,
            'order_id' => $order->id,
            'subject' => 'Late delivery',
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        SupportTicketMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $customer->id,
            'body' => 'Where is my order?',
        ]);

        SupportTicketMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $customer->id,
            'body' => 'Still waiting',
        ]);

        $response = $this->getJson('/api/customer/orders/'.$order->id.'/support/tickets', [
            'Authorization' => 'Bearer '.$this->bearerToken($customer),
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.order_id', $order->id);
        $response->assertJsonPath('data.tickets.0.id', $ticket->id);
        $response->assertJsonCount(2, 'data.tickets.0.messages');
        $response->assertJsonPath('data.tickets.0.messages.0.body', 'Where is my order?');
        $response->assertJsonPath('data.tickets.0.messages.1.body', 'Still waiting');
    }

    public function test_delivery_driver_can_list_support_tickets_for_assigned_order(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        [$driver, $delivery] = $this->createDriver(9210);

        $order = Order::query()->create([
            'user_id' => User::query()->create([
                'name' => 'Other',
                'email' => 'other9210@test.local',
                'phone' => '05000019210',
                'password' => bcrypt('password'),
                'role' => 'customer',
                'is_active' => true,
                'is_verified' => true,
            ])->id,
            'order_serial_number' => 'ORD-00019210',
            'payment_type' => 'cash',
            'order_amount' => 15,
            'client_phone' => '0511111921',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => $delivery->id,
            'status' => 'accepted',
        ]);

        $ticket = SupportTicket::query()->create([
            'user_id' => $driver->id,
            'order_id' => $order->id,
            'subject' => 'Customer unreachable',
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        SupportTicketMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $driver->id,
            'body' => 'No answer at door',
        ]);

        $this->getJson('/api/delivery/orders/'.$order->id.'/support/tickets', [
            'Authorization' => 'Bearer '.$this->bearerToken($driver),
        ])
            ->assertOk()
            ->assertJsonPath('data.tickets.0.id', $ticket->id)
            ->assertJsonPath('data.tickets.0.messages.0.body', 'No answer at door');
    }

    public function test_customer_cannot_list_support_tickets_for_another_customers_order(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();

        $owner = User::query()->create([
            'name' => 'Owner',
            'email' => 'owner@test.local',
            'phone' => '05000009211',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $stranger = User::query()->create([
            'name' => 'Stranger',
            'email' => 'stranger9211@test.local',
            'phone' => '05000019211',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $order = Order::query()->create([
            'user_id' => $owner->id,
            'order_serial_number' => 'ORD-00009211',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111122',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $this->getJson('/api/customer/orders/'.$order->id.'/support/tickets', [
            'Authorization' => 'Bearer '.$this->bearerToken($stranger),
        ])->assertStatus(422);
    }

    public function test_customer_can_link_owned_order_when_creating_ticket(): void
    {
        Event::fake([SupportTicketMessageSent::class]);

        [$restaurant, $branch] = $this->seedRestaurant();

        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'cust6@test.local',
            'phone' => '05000009209',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_serial_number' => 'ORD-00009209',
            'payment_type' => 'cash',
            'order_amount' => 10,
            'client_phone' => '0511111120',
            'client_name' => 'C',
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'pending',
        ]);

        $this->postJson('/api/customer/support/tickets', [
            'subject' => 'Order issue',
            'body' => 'Problem',
            'order_id' => $order->id,
        ], [
            'Authorization' => 'Bearer '.$this->bearerToken($customer),
        ])->assertCreated();
    }
}
