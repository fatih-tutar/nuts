<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('unit_price', 12, 2)->default(0)->after('quantity_kg');
        });

        DB::update('
            UPDATE orders
            SET unit_price = (
                SELECT unit_price FROM seasons WHERE seasons.id = orders.season_id
            )
            WHERE EXISTS (
                SELECT 1 FROM seasons WHERE seasons.id = orders.season_id
            )
        ');
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('unit_price');
        });
    }
};
