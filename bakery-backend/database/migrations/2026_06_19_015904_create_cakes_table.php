<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\MaterialType;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cakes', function (Blueprint $table) {
            $table->id();
            $table->string('cake_name')->default("");
            $table->double('cake_price')->default(0);
            $table->string('cake_image')->default("");
            $table->dateTime('best_before')->useCurrent();
            $table->string('cake_flavour')->default("");
            $table->timestamps();
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('material_name')->default("");
            $table->double('material_price')->default(0);
            $table->enum('material_type', MaterialType::values());
            $table->timestamps();
        });

        Schema::create('compositions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cake_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->integer('quantity')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compositions');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('cakes');
    }
};
