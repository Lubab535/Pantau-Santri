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
        Schema::create('transaction_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->enum('witness_role', ['pengurus', 'satpam']);
            $table->foreignId('witness_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('decision', ['menunggu', 'setuju', 'tolak'])->default('menunggu');
            $table->string('note', 255)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->unique(['transaction_id', 'witness_role']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_details');
    }
};
