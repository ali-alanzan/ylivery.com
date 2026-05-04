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
        Schema::table('deliveries', function (Blueprint $table) {
            $table->foreignId('restaurant_branch_id')->nullable()->constrained('restaurant_branches')->nullOnDelete()->after('user_id');

            $table->string('national_id')->nullable()->after('restaurant_branch_id');
            $table->date('national_exp_date')->nullable()->after('national_id');
            $table->string('nationality')->nullable()->after('national_exp_date');

            // 'type' indicates whether the delivery is sponsored or a freelancer
            $table->string('type', 50)->nullable()->after('nationality');
            $table->string('sponsor_name')->nullable()->after('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropForeign(['restaurant_branch_id']);
            $table->dropColumn([
                'restaurant_branch_id',
                'national_id',
                'national_exp_date',
                'nationality',
                'type',
                'sponsor_name',
            ]);
        });
    }
};
