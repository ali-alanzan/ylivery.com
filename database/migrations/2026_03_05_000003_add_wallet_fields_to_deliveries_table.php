<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('deliveries', static function (Blueprint $table): void {
            if (! Schema::hasColumn('deliveries', 'delivery_fee_per_order')) {
                $table->decimal('delivery_fee_per_order', 10, 2)
                    ->default(0)
                    ->after('wallet_balance');
            }

            if (! Schema::hasColumn('deliveries', 'wallet_visible')) {
                $table->boolean('wallet_visible')
                    ->default(true)
                    ->after('delivery_fee_per_order');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deliveries', static function (Blueprint $table): void {
            if (Schema::hasColumn('deliveries', 'wallet_visible')) {
                $table->dropColumn('wallet_visible');
            }

            if (Schema::hasColumn('deliveries', 'delivery_fee_per_order')) {
                $table->dropColumn('delivery_fee_per_order');
            }
        });
    }
};
