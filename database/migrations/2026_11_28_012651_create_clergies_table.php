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
        Schema::create('clergies', function (Blueprint $table) {
            $table->id();
            $table->string('profile_image', 255)->nullable();
            $table->string('clergy_name', 200);
            $table->date('birthdate');
            $table->date('sacerdotal_date')->nullable();
            $table->string('clergy_role', 100);
            $table->date('start_at');
            $table->date('end_at');
            $table->boolean('is_reassigned')->default(false); // for future usage
            $table->enum('status', ['active', 'former'])->default('active');
            $table->timestamps();

            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clergies');
    }
};
