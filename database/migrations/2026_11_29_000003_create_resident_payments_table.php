<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->nullable()->constrained('tenancies')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('billing_month', 40);
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->string('status', 30)->default('belum_lunas');
            $table->string('payment_method', 50)->nullable();
            $table->string('proof_url', 500)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_payments');
    }
};
