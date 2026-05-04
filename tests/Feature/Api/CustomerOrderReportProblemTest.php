<?php

namespace Tests\Feature\Api;

use App\Models\Order;
use App\Models\OrderProblemReport;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderReportProblemTest extends TestCase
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

    private function createCustomer(int $serial = 7001): User
    {
        return User::query()->create([
            'name' => 'Customer '.$serial,
            'email' => 'customer'.$serial.'@test.local',
            'phone' => '050100'.str_pad((string) $serial, 5, '0', STR_PAD_LEFT),
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'is_verified' => true,
        ]);
    }

    private function customerToken(User $user): string
    {
        $response = $this->postJson('/api/auth/login', [
            'phone' => $user->phone,
            'password' => 'password',
        ]);

        $response->assertOk();

        return (string) $response->json('data.token');
    }

    public function test_customer_can_report_problem_on_own_order(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        $customer = $this->createCustomer();

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00007701',
            'payment_type' => 'cash',
            'order_amount' => 10.50,
            'client_phone' => $customer->phone,
            'client_name' => $customer->name,
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'delivered',
            'user_id' => $customer->id,
        ]);

        $token = $this->customerToken($customer);

        $response = $this->postJson(
            '/api/customer/orders/'.$order->id.'/report-problem',
            ['description' => 'Order arrived cold and late.'],
            ['Authorization' => 'Bearer '.$token],
        );

        $response->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.description', 'Order arrived cold and late.');

        $this->assertDatabaseHas('order_problem_reports', [
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'description' => 'Order arrived cold and late.',
        ]);

        $this->assertSame(1, OrderProblemReport::query()->where('order_id', $order->id)->count());
    }

    public function test_report_problem_returns_404_for_unknown_order(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        $customer = $this->createCustomer();

        Order::query()->create([
            'order_serial_number' => 'ORD-00007702',
            'payment_type' => 'cash',
            'order_amount' => 10.50,
            'client_phone' => $customer->phone,
            'client_name' => $customer->name,
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'delivered',
            'user_id' => $customer->id,
        ]);

        $token = $this->customerToken($customer);

        $response = $this->postJson(
            '/api/customer/orders/999999/report-problem',
            ['description' => 'Missing items.'],
            ['Authorization' => 'Bearer '.$token],
        );

        $response->assertNotFound();
        $this->assertSame(0, OrderProblemReport::query()->count());
    }

    public function test_customer_cannot_report_problem_on_another_customers_order(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        $owner = $this->createCustomer(7101);
        $other = $this->createCustomer(7102);

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00007703',
            'payment_type' => 'cash',
            'order_amount' => 10.50,
            'client_phone' => $owner->phone,
            'client_name' => $owner->name,
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'delivered',
            'user_id' => $owner->id,
        ]);

        $token = $this->customerToken($other);

        $response = $this->postJson(
            '/api/customer/orders/'.$order->id.'/report-problem',
            ['description' => 'Not my order but reporting anyway.'],
            ['Authorization' => 'Bearer '.$token],
        );

        $response->assertNotFound();
        $this->assertSame(0, OrderProblemReport::query()->count());
    }

    public function test_description_is_required(): void
    {
        [$restaurant, $branch] = $this->seedRestaurant();
        $customer = $this->createCustomer();

        $order = Order::query()->create([
            'order_serial_number' => 'ORD-00007704',
            'payment_type' => 'cash',
            'order_amount' => 10.50,
            'client_phone' => $customer->phone,
            'client_name' => $customer->name,
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'delivery_id' => null,
            'status' => 'delivered',
            'user_id' => $customer->id,
        ]);

        $token = $this->customerToken($customer);

        $response = $this->postJson(
            '/api/customer/orders/'.$order->id.'/report-problem',
            [],
            ['Authorization' => 'Bearer '.$token],
        );

        $response->assertUnprocessable();
        $this->assertSame(0, OrderProblemReport::query()->count());
    }
}
