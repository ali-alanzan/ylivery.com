<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if admin already exists
        $adminExists = User::where('email', 'admin@admin.com')
            ->orWhere('role', 'admin')
            ->first();

        if (! $adminExists) {
            User::create([
                'name' => 'Admin',
                'email' => 'admin@admin.com',
                'phone' => null,
                'password' => Hash::make('123456789'),
                'role' => 'admin',
                'is_active' => true,
                'is_verified' => true,
                'image' => null,
            ]);

            $this->command->info('Admin user created successfully!');
            $this->command->info('Email: admin@admin.com');
            $this->command->info('Password: 123456789');
        } else {
            $this->command->warn('Admin user already exists!');
        }
    }
}
