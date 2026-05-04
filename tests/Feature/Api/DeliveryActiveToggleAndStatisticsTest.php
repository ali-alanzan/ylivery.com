<?php

namespace Tests\Feature\Api;

use App\Models\Delivery;
use App\Models\DeliveryActiveSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryActiveToggleAndStatisticsTest extends TestCase
{
    use RefreshDatabase;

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
            'is_active' => false,
            'is_online' => false,
        ]);

        return [$user, $delivery];
    }

    private function driverToken(User $user): string
    {
        $response = $this->postJson('/api/auth/login', [
            'phone' => $user->phone,
            'password' => 'password',
        ]);

        $response->assertOk();

        return (string) $response->json('data.token');
    }

    public function test_toggle_active_opens_and_closes_sessions_and_flips_flag(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-02 10:00:00', 'UTC'));

        [$driver, $delivery] = $this->createDriver();
        $token = $this->driverToken($driver);

        $this->assertFalse($delivery->is_active);

        $this->withToken($token)
            ->postJson('/api/delivery/active/toggle')
            ->assertOk();

        $delivery->refresh();
        $this->assertTrue($delivery->is_active);
        $this->assertSame(1, DeliveryActiveSession::query()->where('delivery_id', $delivery->id)->count());
        $open = DeliveryActiveSession::query()->where('delivery_id', $delivery->id)->whereNull('ended_at')->first();
        $this->assertNotNull($open);

        $this->withToken($token)
            ->postJson('/api/delivery/active/toggle')
            ->assertOk();

        $delivery->refresh();
        $this->assertFalse($delivery->is_active);
        $this->assertNotNull($open->fresh()->ended_at);

        Carbon::setTestNow();
    }

    public function test_statistics_includes_active_state_and_hours_per_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-02 12:00:00', 'UTC'));

        [$driver, $delivery] = $this->createDriver();
        $token = $this->driverToken($driver);

        $this->withToken($token)->postJson('/api/delivery/active/toggle')->assertOk();

        Carbon::setTestNow(Carbon::parse('2026-05-02 14:00:00', 'UTC'));

        $this->withToken($token)->postJson('/api/delivery/active/toggle')->assertOk();

        $res = $this->withToken($token)
            ->getJson('/api/delivery/statistics?days=3')
            ->assertOk();

        $data = $res->json('data');
        $this->assertArrayHasKey('is_active', $data);
        $this->assertFalse($data['is_active']);
        $this->assertArrayHasKey('active_hours_today', $data);
        $this->assertArrayHasKey('active_hours_by_day', $data);
        $this->assertEqualsWithDelta(2.0, (float) $data['active_hours_today'], 0.01);

        $todayRow = collect($data['active_hours_by_day'])->firstWhere('date', '2026-05-02');
        $this->assertNotNull($todayRow);
        $this->assertEqualsWithDelta(2.0, (float) $todayRow['hours'], 0.01);

        Carbon::setTestNow();
    }
}
