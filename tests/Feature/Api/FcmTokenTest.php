<?php

namespace Tests\Feature\Api;

use App\Jobs\SendFcmPushNotification;
use App\Models\DeviceFcmToken;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class FcmTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_register_fcm_token(): void
    {
        $user = $this->createCustomerWithToken();

        $response = $this->withToken($user['token'])->postJson('/api/device/fcm-token', [
            'fcm_token' => str_repeat('a', 140),
            'platform' => 'android',
            'device_id' => 'pixel-7-test',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.device_id', 'pixel-7-test');

        $this->assertDatabaseHas('device_fcm_tokens', [
            'user_id' => $user['id'],
            'platform' => 'android',
            'device_id' => 'pixel-7-test',
        ]);
    }

    public function test_registering_same_token_updates_user_and_last_used(): void
    {
        $firstUser = User::query()->create([
            'name' => 'First User',
            'phone' => '0512345671',
            'password' => 'password123',
            'role' => 'customer',
            'is_verified' => true,
        ]);

        $secondUser = User::query()->create([
            'name' => 'Second User',
            'phone' => '0512345672',
            'password' => 'password123',
            'role' => 'customer',
            'is_verified' => true,
        ]);

        $token = str_repeat('b', 150);

        $this->actingAs($firstUser, 'sanctum')->postJson('/api/device/fcm-token', [
            'fcm_token' => $token,
            'platform' => 'ios',
        ])->assertOk();

        $this->actingAs($secondUser, 'sanctum')->postJson('/api/device/fcm-token', [
            'fcm_token' => $token,
            'platform' => 'android',
        ])->assertOk();

        $this->assertDatabaseCount('device_fcm_tokens', 1);
        $this->assertDatabaseHas('device_fcm_tokens', [
            'token' => $token,
            'user_id' => $secondUser->id,
            'platform' => 'android',
        ]);
    }

    public function test_user_can_remove_fcm_token(): void
    {
        $user = $this->createCustomerWithToken();
        $token = str_repeat('c', 140);

        DeviceFcmToken::factory()->create([
            'user_id' => $user['id'],
            'token' => $token,
        ]);

        $this->withToken($user['token'])->deleteJson('/api/device/fcm-token', [
            'fcm_token' => $token,
        ])->assertOk();

        $this->assertDatabaseMissing('device_fcm_tokens', [
            'token' => $token,
        ]);
    }

    public function test_fcm_push_job_is_queued_when_order_notification_is_sent(): void
    {
        Queue::fake();
        $this->configureFirebaseForTests();

        $customer = User::query()->create([
            'name' => 'FCM Customer',
            'phone' => '0511111111',
            'password' => 'password123',
            'role' => 'customer',
            'is_verified' => true,
        ]);

        DeviceFcmToken::factory()->create([
            'user_id' => $customer->id,
            'token' => str_repeat('d', 150),
        ]);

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

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'restaurant_id' => $restaurant->id,
            'restaurant_branch_id' => $branch->id,
            'order_serial_number' => 'ORD-TEST-001',
            'client_phone' => '0511111111',
            'client_name' => 'Test Client',
            'order_amount' => 50,
            'status' => 'pending',
            'payment_type' => 'cash',
        ]);

        app(NotificationService::class)->notifyOrderStatusUpdated($order, 'pending', 'confirmed');

        Queue::assertPushed(SendFcmPushNotification::class, function (SendFcmPushNotification $job) use ($customer): bool {
            return $job->userId === $customer->id && $job->body !== '';
        });
    }

    /**
     * @return array{id: int, token: string}
     */
    private function createCustomerWithToken(): array
    {
        $register = $this->postJson('/api/auth/register', [
            'name' => 'FCM Customer',
            'phone' => '05'.fake()->unique()->numerify('########'),
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        return [
            'id' => (int) $register->json('data.user.id'),
            'token' => (string) $register->json('data.token'),
        ];
    }

    private function configureFirebaseForTests(): void
    {
        $path = storage_path('framework/testing-firebase-credentials.json');

        if (! file_exists($path)) {
            file_put_contents($path, json_encode([
                'type' => 'service_account',
                'project_id' => 'test-project',
                'private_key_id' => 'test',
                'private_key' => "-----BEGIN RSA PRIVATE KEY-----\nMIIBogIBAAJBALRiMLz7nY2z3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\n3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f3f\nAgMBAAE=\n-----END RSA PRIVATE KEY-----\n",
                'client_email' => 'firebase-adminsdk@test-project.iam.gserviceaccount.com',
                'client_id' => '123',
                'auth_uri' => 'https://accounts.google.com/o/oauth2/auth',
                'token_uri' => 'https://oauth2.googleapis.com/token',
            ], JSON_THROW_ON_ERROR));
        }

        config([
            'firebase.credentials' => $path,
            'firebase.project_id' => 'test-project',
        ]);
    }
}
