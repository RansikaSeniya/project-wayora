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
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_number', 32)->unique();
            $table->string('parent_name');
            $table->string('email')->nullable()->index();
            $table->string('pet_name', 120);
            $table->string('pet_type', 20)->default('cat');
            $table->string('phone', 50);
            $table->string('address', 500);
            $table->string('instructions', 500)->nullable();
            $table->string('delivery_day', 60);
            $table->string('delivery_slot', 80)->nullable();
            $table->string('frequency', 30)->default('subscription');
            $table->string('payment_method', 30)->default('card');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('shipping_fee', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->string('status', 30)->default('packed');
            $table->string('chilled_temp', 20)->default('3.2°C');
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedBigInteger('recipe_id')->nullable();
            $table->string('recipe_name');
            $table->string('category', 50)->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('line_total', 10, 2);
            $table->string('image', 500)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
