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
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('category', 60)->index();
            $table->string('pet_type', 20)->default('cat');
            $table->string('badge', 60)->nullable();
            $table->string('protein', 40);
            $table->string('moisture', 40);
            $table->string('calories', 50);
            $table->decimal('price', 8, 2);
            $table->string('rating', 10)->default('5.0');
            $table->unsignedInteger('reviews_count')->default(0);
            $table->json('superfoods')->nullable();
            $table->string('image', 500);
            $table->text('description');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};
