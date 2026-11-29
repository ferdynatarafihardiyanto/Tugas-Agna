<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kost_profiles', function (Blueprint $table) {
            $table->string('wifi_name', 80)->nullable()->after('maps_link');
            $table->string('wifi_password', 80)->nullable()->after('wifi_name');
        });
    }

    public function down(): void
    {
        Schema::table('kost_profiles', function (Blueprint $table) {
            $table->dropColumn(['wifi_name', 'wifi_password']);
        });
    }
};
