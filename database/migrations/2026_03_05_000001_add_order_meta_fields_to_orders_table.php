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
        Schema::disableForeignKeyConstraints();

        // Drop FK-backed columns first (SQLite cannot DROP COLUMN on constrained columns otherwise).
        if (Schema::hasColumn('orders', 'client_id')) {
            Schema::table('orders', static function (Blueprint $table): void {
                $table->dropConstrainedForeignId('client_id');
            });
        }
        if (Schema::hasColumn('orders', 'client_address_id')) {
            Schema::table('orders', static function (Blueprint $table): void {
                $table->dropConstrainedForeignId('client_address_id');
            });
        }

        // Drop remaining legacy columns (if they still exist) and switch to the new structure.
        $legacy = ['payment_method', 'total', 'total_distance', 'note'];
        $toDrop = array_values(array_filter($legacy, fn (string $column) => Schema::hasColumn('orders', $column)));
        if ($toDrop !== []) {
            Schema::table('orders', static function (Blueprint $table) use ($toDrop): void {
                $table->dropColumn($toDrop);
            });
        }

        Schema::table('orders', static function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'order_serial_number')) {
                $table->string('order_serial_number')->unique()->after('id');
            }

            if (! Schema::hasColumn('orders', 'payment_type')) {
                $table->enum('payment_type', ['cash', 'online'])->default('cash')->after('order_serial_number');
            }

            if (! Schema::hasColumn('orders', 'order_amount')) {
                $table->decimal('order_amount', 10, 2)->nullable()->after('payment_type');
            }

            if (! Schema::hasColumn('orders', 'client_phone')) {
                $table->string('client_phone', 20)->after('order_amount');
            }

            if (! Schema::hasColumn('orders', 'client_name')) {
                $table->string('client_name')->nullable()->after('client_phone');
            }
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'order_serial_number',
                'payment_type',
                'order_amount',
                'client_phone',
                'client_name',
            ]);
        });
    }
};
