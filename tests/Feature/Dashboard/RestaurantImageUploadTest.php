<?php

namespace Tests\Feature\Dashboard;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RestaurantImageUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_restaurant_with_webp_image(): void
    {
        Storage::fake('public');

        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin-restaurant-image@test.local',
            'phone' => '05000009901',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
            'is_verified' => true,
        ]);

        $image = UploadedFile::fake()->create('restaurant.webp', 100, 'image/webp');

        $response = $this->actingAs($admin)->post(route('admin.restaurants.store'), [
            'name' => [
                'ar' => 'مطعم تجريبي',
                'en' => 'Test Restaurant',
            ],
            'image' => $image,
            'is_active' => '1',
            'branches' => [
                [
                    'name' => [
                        'ar' => 'الفرع الرئيسي',
                        'en' => 'Main Branch',
                    ],
                    'phone' => '05000009902',
                    'address' => 'Riyadh',
                    'latitude' => '24.713600',
                    'longitude' => '46.675300',
                    'is_active' => '1',
                ],
            ],
            'admin_name' => 'Restaurant Manager',
            'admin_email' => 'manager-restaurant-image@test.local',
            'admin_phone' => '05000009903',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('admin.restaurants.index'));

        $restaurant = Restaurant::query()->first();
        $this->assertNotNull($restaurant);
        $this->assertNotNull($restaurant->getRawOriginal('image'));
        Storage::disk('public')->assertExists($restaurant->getRawOriginal('image'));
    }
}
