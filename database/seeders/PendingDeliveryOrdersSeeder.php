<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Creates unassigned pending orders so delivery drivers can see them via
 * GET /api/delivery/orders?status=pending (Sanctum token, role delivery).
 *
 * Live usage:
 *   php artisan db:seed --class=PendingDeliveryOrdersSeeder
 *
 * Uses the first active branch of an active restaurant, or creates a minimal demo restaurant + branch.
 */
class PendingDeliveryOrdersSeeder extends Seeder
{
    /**
     * How many pending pool orders to insert (not tied to a driver).
     */
    private const DEFAULT_ORDER_COUNT = 5;

    public function run(): void
    {
        $orderCount = self::DEFAULT_ORDER_COUNT;

        DB::transaction(function () use ($orderCount): void {
            $branch = $this->resolveActiveBranch();

            for ($i = 1; $i <= $orderCount; $i++) {
                $serialSuffix = strtoupper(bin2hex(random_bytes(4)));

                Order::query()->create([
                    'order_serial_number' => 'SEED-PND-'.now()->format('YmdHis').'-'.$i.'-'.$serialSuffix,
                    'payment_type' => $i % 2 === 0 ? 'online' : 'cash',
                    'order_amount' => round(25 + ($i * 7.25), 2),
                    'client_phone' => '059'.str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT),
                    'client_name' => 'عميل تجريبي '.$i,
                    'restaurant_id' => $branch->restaurant_id,
                    'restaurant_branch_id' => $branch->id,
                    'delivery_id' => null,
                    'status' => 'pending',
                    'user_id' => null,
                ]);
            }
        });

        if ($this->command !== null) {
            $this->command->info("Created {$orderCount} pending unassigned orders for delivery pool listing.");
        }
    }

    private function resolveActiveBranch(): RestaurantBranch
    {
        $existing = RestaurantBranch::query()
            ->where('is_active', true)
            ->whereHas('restaurant', function ($q): void {
                $q->where('is_active', true);
            })
            ->first();

        if ($existing instanceof RestaurantBranch) {
            return $existing;
        }

        $restaurant = Restaurant::query()->create([
            'name' => ['en' => 'Seeder Demo Restaurant', 'ar' => 'مطعم تجريبي للسيدر'],
            'is_active' => true,
        ]);

        return RestaurantBranch::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => ['en' => 'Seeder Demo Branch', 'ar' => 'فرع تجريبي'],
            'address' => 'Demo address (seeder)',
            'latitude' => '24.7136',
            'longitude' => '46.6753',
            'is_active' => true,
        ]);
    }
}
