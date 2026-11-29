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
        Schema::create('chapels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained('chapel_areas')->cascadeOnDelete();
            $table->string('chapel_thumbnail', 255);
            $table->string('chapel_name', 100);
            $table->string('chapel_address', 150);
            $table->string('chapel_coordinator', 150);
            $table->date('est_at')->nullable();
            $table->string('patron_st', 150);
            $table->string('fiesta', 100);
            $table->enum('status', ['active', 'disabled'])->default('active');

            $table->index(['status', 'area_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chapels');
    }
};
