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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('client_address_id')->constrained('client_addresses')->cascadeOnDelete();
            $table->foreignId('restaurant_branch_id')->constrained('restaurant_branches')->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained('restaurants')->cascadeOnDelete();
            $table->foreignId('delivery_id')->constrained('deliveries')->nullable()->cascadeOnDelete();
            $table->enum('status', ['pending', 'accepted', 'rejected', 'delivered', 'cancelled'])->default('pending');
            $table->enum('payment_method', ['cash', 'online'])->default('cash');
            $table->decimal('total', 10, 2);
            $table->decimal('total_distance', 10, 2)->default(0);
            $table->string('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
