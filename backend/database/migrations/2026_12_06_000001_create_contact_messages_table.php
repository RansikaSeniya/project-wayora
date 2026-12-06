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
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference_code', 32)->unique();
            $table->string('name');
            $table->string('email')->index();
            $table->string('pet_name', 120)->nullable();
            $table->string('pet_type', 20)->default('cat');
            $table->string('topic', 100)->default('Custom Meal Plan');
            $table->text('message');
            $table->string('status', 30)->default('received');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
