<?php

namespace Tests\Feature\Api;

use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_registration_returns_unified_json(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Test Customer',
            'phone' => '0512345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['token', 'user'],
            ])
            ->assertJson([
                'status' => true,
            ]);
    }

    public function test_customer_can_create_order(): void
    {
        $restaurant = Restaurant::query()->create([
            'name' => ['en' => 'Test Rest'],
            'is_active' => true,
        ]);

        $branch = RestaurantBranch::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => ['en' => 'Branch'],
            'address' => 'Addr',
            'latitude' => '1',
            'longitude' => '2',
            'is_active' => true,
        ]);

        $register = $this->postJson('/api/auth/register', [
            'name' => 'Test Customer',
            'phone' => '0512345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $token = $register->json('data.token');

        $response = $this->withToken($token)->postJson('/api/customer/orders', [
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'order_amount' => '99.50',
            'payment_type' => 'cash',
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'pending');
    }
}
