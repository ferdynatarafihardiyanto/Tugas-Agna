<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kost_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('address')->nullable();
            $table->text('description')->nullable();
            $table->string('contact_name', 100)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('visit_hours', 50)->nullable();
            $table->string('quiet_hours', 50)->nullable();
            $table->text('maps_link')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kost_profiles');
    }
};
