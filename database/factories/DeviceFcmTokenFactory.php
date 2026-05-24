<?php

namespace Database\Factories;

use App\Models\DeviceFcmToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceFcmToken>
 */
class DeviceFcmTokenFactory extends Factory
{
    protected $model = DeviceFcmToken::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'token' => fake()->unique()->regexify('[A-Za-z0-9:_-]{140,180}'),
            'platform' => fake()->randomElement(['android', 'ios']),
            'device_id' => fake()->uuid(),
            'last_used_at' => now(),
        ];
    }
}
