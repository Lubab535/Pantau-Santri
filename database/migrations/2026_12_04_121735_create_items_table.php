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
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('nis', 20)->unique();
            $table->string('name', 100);
            $table->enum('gender', ['L', 'P']);
            $table->date('birth_date')->nullable();
            $table->string('room', 50)->nullable();
            $table->string('photo', 255)->nullable();
            $table->string('qr_code', 64)->unique();
            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('parent_phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->foreignId('wali_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('status_category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('tunggakan_category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('performa_category_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->index('name');
            $table->index('status_category_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
