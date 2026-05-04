<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('restaurant_id')
                ->nullable()
                ->after('role')
                ->constrained('restaurants')
                ->nullOnDelete();

            $table->foreignId('restaurant_branch_id')
                ->nullable()
                ->after('restaurant_id')
                ->constrained('restaurant_branches')
                ->nullOnDelete();
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'delivery', 'restaurant_manager', 'branch_employee') DEFAULT 'delivery'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['restaurant_id']);
            $table->dropForeign(['restaurant_branch_id']);

            $table->dropColumn(['restaurant_id', 'restaurant_branch_id']);
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'delivery') DEFAULT 'delivery'");
        }
    }
};
