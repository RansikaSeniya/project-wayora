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
        Schema::create('meal_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pet_name', 120);
            $table->string('pet_type', 20)->default('cat');
            $table->string('age_bracket', 30)->default('adult');
            $table->decimal('weight_kg', 5, 2);
            $table->string('activity_level', 30)->default('playful');
            $table->json('health_goals')->nullable();
            $table->unsignedInteger('daily_calories');
            $table->decimal('daily_pouches', 4, 1);
            $table->unsignedInteger('monthly_pouches');
            $table->string('primary_recipe');
            $table->string('secondary_recipe')->nullable();
            $table->decimal('monthly_price', 10, 2);
            $table->boolean('is_paused')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meal_plans');
    }
};
