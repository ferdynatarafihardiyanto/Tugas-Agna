<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_code', 20)->unique();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('room_type', 40);
            $table->text('description')->nullable();
            $table->decimal('monthly_price', 12, 2)->nullable();
            $table->string('room_size', 50)->nullable();
            $table->string('availability', 30)->default('tersedia');
            $table->string('image_url', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
