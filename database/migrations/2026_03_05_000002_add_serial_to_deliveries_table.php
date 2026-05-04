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
        Schema::table('deliveries', static function (Blueprint $table): void {
            if (! Schema::hasColumn('deliveries', 'serial')) {
                $table->unsignedBigInteger('serial')
                    ->nullable()
                    ->unique()
                    ->after('id');
            }
        });

        // Backfill existing rows with sequential serials starting from 1000, if needed.
        if (Schema::hasColumn('deliveries', 'serial')) {
            $currentMax = (int) (DB::table('deliveries')->max('serial') ?? 0);
            $nextSerial = max($currentMax + 1, 1000);

            DB::table('deliveries')
                ->whereNull('serial')
                ->orderBy('id')
                ->chunkById(100, static function ($rows) use (&$nextSerial): void {
                    foreach ($rows as $row) {
                        DB::table('deliveries')
                            ->where('id', $row->id)
                            ->update(['serial' => $nextSerial]);

                        $nextSerial++;
                    }
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('deliveries', 'serial')) {
            Schema::table('deliveries', static function (Blueprint $table): void {
                $table->dropUnique('deliveries_serial_unique');
                $table->dropColumn('serial');
            });
        }
    }
};
