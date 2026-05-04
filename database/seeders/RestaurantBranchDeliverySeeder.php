<?php

namespace Database\Seeders;

use App\Models\Delivery;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds demo restaurants, their branches, and delivery driver accounts linked to each branch.
 *
 * Run: php artisan db:seed --class=RestaurantBranchDeliverySeeder
 *
 * Skips when at least one restaurant already exists (safe for repeated `db:seed`).
 */
class RestaurantBranchDeliverySeeder extends Seeder
{
    private const DELIVERY_PASSWORD = 'password';

    public function run(): void
    {
        if (Restaurant::query()->exists()) {
            if ($this->command !== null) {
                $this->command->warn('Restaurants already exist; skipping RestaurantBranchDeliverySeeder.');
            }

            return;
        }

        $definitions = $this->definitions();

        DB::transaction(function () use ($definitions): void {
            $nextSerial = (int) (Delivery::query()->max('serial') ?? 999) + 1;

            foreach ($definitions as $restaurantData) {
                $branchesData = $restaurantData['branches'];
                unset($restaurantData['branches']);

                $restaurant = Restaurant::query()->create($restaurantData);

                foreach ($branchesData as $branchEntry) {
                    $drivers = $branchEntry['deliveries'] ?? [];
                    unset($branchEntry['deliveries']);

                    $branchEntry['restaurant_id'] = $restaurant->id;
                    $branch = RestaurantBranch::query()->create($branchEntry);

                    foreach ($drivers as $driverIndex => $driver) {
                        $suffix = $restaurant->id.'-'.$branch->id.'-'.($driverIndex + 1);

                        $user = User::query()->create([
                            'name' => $driver['name'],
                            'email' => $driver['email'] ?? ('delivery.'.$suffix.'@seed.local'),
                            'phone' => $driver['phone'],
                            'password' => Hash::make(self::DELIVERY_PASSWORD),
                            'role' => 'delivery',
                            'is_active' => $driver['is_active'] ?? true,
                            'is_verified' => $driver['is_verified'] ?? true,
                            'restaurant_id' => null,
                            'restaurant_branch_id' => null,
                        ]);

                        Delivery::query()->create([
                            'serial' => $nextSerial,
                            'user_id' => $user->id,
                            'restaurant_branch_id' => $branch->id,
                            'vehicle_type' => $driver['vehicle_type'],
                            'vehicle_number' => $driver['vehicle_number'],
                            'is_active' => $driver['is_active'] ?? true,
                            'is_online' => $driver['is_online'] ?? false,
                            'status' => $driver['status'] ?? 'available',
                            'wallet_balance' => $driver['wallet_balance'] ?? 0,
                            'delivery_fee_per_order' => $driver['delivery_fee_per_order'] ?? 5,
                            'wallet_visible' => $driver['wallet_visible'] ?? true,
                            'national_id' => $driver['national_id'] ?? null,
                            'national_exp_date' => $driver['national_exp_date'] ?? null,
                            'nationality' => $driver['nationality'] ?? 'SA',
                            'type' => $driver['type'] ?? 'freelancer',
                            'sponsor_name' => $driver['sponsor_name'] ?? null,
                            'latitude' => $driver['latitude'] ?? null,
                            'longitude' => $driver['longitude'] ?? null,
                            'location_updated_at' => $driver['location_updated_at'] ?? null,
                        ]);

                        $nextSerial++;
                    }
                }
            }
        });

        if ($this->command !== null) {
            $this->command->info('RestaurantBranchDeliverySeeder finished.');
            $this->command->info('All seeded delivery accounts use password: '.self::DELIVERY_PASSWORD);
        }
    }

    /**
     * @return list<array{name: array<string, string>, is_active: bool, branches: list<array<string, mixed>}>
     */
    private function definitions(): array
    {
        return [
            [
                'name' => [
                    'en' => 'Al Nakheel Kitchen',
                    'ar' => 'مطبخ النخيل',
                ],
                'is_active' => true,
                'branches' => [
                    [
                        'name' => [
                            'en' => 'Olaya Main Branch',
                            'ar' => 'فرع العليا الرئيسي',
                        ],
                        'address' => 'King Fahd Rd, Al Olaya, Riyadh',
                        'phone' => '0112001001',
                        'latitude' => '24.7136',
                        'longitude' => '46.6753',
                        'is_active' => true,
                        'deliveries' => [
                            [
                                'name' => 'Khalid Al-Otaibi',
                                'phone' => '0511110001',
                                'vehicle_type' => 'motorcycle',
                                'vehicle_number' => 'RYD-M-1001',
                            ],
                            [
                                'name' => 'Faisal Al-Ghamdi',
                                'phone' => '0511110002',
                                'vehicle_type' => 'car',
                                'vehicle_number' => 'RYD-C-1002',
                                'status' => 'available',
                                'is_online' => true,
                            ],
                        ],
                    ],
                    [
                        'name' => [
                            'en' => 'Malaz Branch',
                            'ar' => 'فرع الملز',
                        ],
                        'address' => 'Al Malaz, Riyadh',
                        'phone' => '0112001002',
                        'latitude' => '24.6585',
                        'longitude' => '46.7273',
                        'is_active' => true,
                        'deliveries' => [
                            [
                                'name' => 'Saeed Al-Harbi',
                                'phone' => '0511110003',
                                'vehicle_type' => 'bike',
                                'vehicle_number' => 'RYD-B-1003',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => [
                    'en' => 'Red Sea Grill',
                    'ar' => 'مشاوي البحر الأحمر',
                ],
                'is_active' => true,
                'branches' => [
                    [
                        'name' => [
                            'en' => 'Corniche Branch',
                            'ar' => 'فرع الكورنيش',
                        ],
                        'address' => 'Jeddah Corniche',
                        'phone' => '0122002001',
                        'latitude' => '21.5433',
                        'longitude' => '39.1728',
                        'is_active' => true,
                        'deliveries' => [
                            [
                                'name' => 'Omar Al-Zahrani',
                                'phone' => '0511110101',
                                'vehicle_type' => 'motorcycle',
                                'vehicle_number' => 'JED-M-2001',
                            ],
                        ],
                    ],
                    [
                        'name' => [
                            'en' => 'Al Rawdah Branch',
                            'ar' => 'فرع الروضة',
                        ],
                        'address' => 'Al Rawdah, Jeddah',
                        'phone' => '0122002002',
                        'latitude' => '21.5810',
                        'longitude' => '39.1650',
                        'is_active' => true,
                        'deliveries' => [
                            [
                                'name' => 'Youssef Al-Johani',
                                'phone' => '0511110102',
                                'vehicle_type' => 'car',
                                'vehicle_number' => 'JED-C-2002',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => [
                    'en' => 'Desert Bites Burger',
                    'ar' => 'ديزرت بايتس برجر',
                ],
                'is_active' => true,
                'branches' => [
                    [
                        'name' => [
                            'en' => 'Dammam Downtown',
                            'ar' => 'فرع الدمام وسط المدينة',
                        ],
                        'address' => 'King Saud St, Dammam',
                        'phone' => '0138003001',
                        'latitude' => '26.4207',
                        'longitude' => '50.0888',
                        'is_active' => true,
                        'deliveries' => [
                            [
                                'name' => 'Nasser Al-Dosari',
                                'phone' => '0511110201',
                                'vehicle_type' => 'motorcycle',
                                'vehicle_number' => 'DMM-M-3001',
                            ],
                            [
                                'name' => 'Bandar Al-Mutairi',
                                'phone' => '0511110202',
                                'vehicle_type' => 'motorcycle',
                                'vehicle_number' => 'DMM-M-3002',
                                'type' => 'sponsor',
                                'sponsor_name' => 'Desert Bites Logistics',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => [
                    'en' => 'Garden Fresh Salads',
                    'ar' => 'حديقة السلطات الطازجة',
                ],
                'is_active' => true,
                'branches' => [
                    [
                        'name' => [
                            'en' => 'Al Khobar Gate',
                            'ar' => 'فرع بوابة الخبر',
                        ],
                        'address' => 'Prince Turki St, Al Khobar',
                        'phone' => '0138004001',
                        'latitude' => '26.2172',
                        'longitude' => '50.1971',
                        'is_active' => true,
                        'deliveries' => [
                            [
                                'name' => 'Turki Al-Subaie',
                                'phone' => '0511110301',
                                'vehicle_type' => 'bike',
                                'vehicle_number' => 'KHB-B-4001',
                            ],
                        ],
                    ],
                    [
                        'name' => [
                            'en' => 'Dhahran Techno Valley',
                            'ar' => 'فرع وادي التقنية الظهران',
                        ],
                        'address' => 'Dhahran Techno Valley',
                        'phone' => '0138004002',
                        'latitude' => '26.2361',
                        'longitude' => '50.1031',
                        'is_active' => true,
                        'deliveries' => [
                            [
                                'name' => 'Majed Al-Qahtani',
                                'phone' => '0511110302',
                                'vehicle_type' => 'car',
                                'vehicle_number' => 'KHB-C-4002',
                                'type' => '3pl',
                                'sponsor_name' => 'FastLane Co.',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => [
                    'en' => 'Heritage Oven Bakery',
                    'ar' => 'مخبز فرن التراث',
                ],
                'is_active' => true,
                'branches' => [
                    [
                        'name' => [
                            'en' => 'Al Qassim Main',
                            'ar' => 'فرع القصيم الرئيسي',
                        ],
                        'address' => 'King Khalid Rd, Buraydah',
                        'phone' => '0163005001',
                        'latitude' => '26.3260',
                        'longitude' => '43.9750',
                        'is_active' => true,
                        'deliveries' => [
                            [
                                'name' => 'Abdulrahman Al-Shammari',
                                'phone' => '0511110401',
                                'vehicle_type' => 'motorcycle',
                                'vehicle_number' => 'BRY-M-5001',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
