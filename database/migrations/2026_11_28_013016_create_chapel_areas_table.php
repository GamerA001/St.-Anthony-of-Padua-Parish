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
        Schema::create('chapel_areas', function (Blueprint $table) {
            $table->id();
            $table->string('area_name', 100);
            $table->integer('chapel_count')->default(0);
            $table->enum('status', ['active', 'disbanded'])->default('active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chapel_areas');
    }
};
