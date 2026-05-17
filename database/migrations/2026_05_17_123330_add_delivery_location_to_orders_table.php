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
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'delivery_address')) {
                $table->string('delivery_address')->nullable()->after('client_name');
            }
            if (! Schema::hasColumn('orders', 'delivery_latitude')) {
                $table->string('delivery_latitude')->nullable()->after('delivery_address');
            }
            if (! Schema::hasColumn('orders', 'delivery_longitude')) {
                $table->string('delivery_longitude')->nullable()->after('delivery_latitude');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $columns = ['delivery_address', 'delivery_latitude', 'delivery_longitude'];
            $toDrop = array_values(array_filter($columns, fn (string $column) => Schema::hasColumn('orders', $column)));
            if ($toDrop !== []) {
                $table->dropColumn($toDrop);
            }
        });
    }
};
