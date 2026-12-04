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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('permission_number', 30)->unique();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->text('reason');
            $table->dateTime('leave_date');
            $table->dateTime('return_date');
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak', 'dibatalkan', 'berlangsung', 'terlambat', 'selesai'])->default('diajukan');
            $table->string('reject_reason', 255)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->index(['item_id', 'status']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
