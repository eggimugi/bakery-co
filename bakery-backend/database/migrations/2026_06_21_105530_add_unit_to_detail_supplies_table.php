<?php

use App\MaterialUnitType;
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
        Schema::table('detail_supplies', function (Blueprint $table) {
            $table->enum('unit', MaterialUnitType::values())->after('quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('detail_supplies', function (Blueprint $table) {
            $table->dropColumn('unit');
        });
    }
};
