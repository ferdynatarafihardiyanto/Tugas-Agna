<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laundry_services', function (Blueprint $table) {
            $table->id();
            $table->string('service_name', 120);
            $table->decimal('price_per_kg', 10, 2)->nullable();
            $table->integer('estimated_days')->nullable();
            $table->decimal('minimum_weight', 5, 2)->default(3.0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->string('contact_name', 100)->nullable();
            $table->string('contact_wa', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laundry_services');
    }
};
