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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: permanent ang audit-log trails
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('email_address', 255);
            $table->string('ip_address', 200);
            $table->string('device_model', 200);
            $table->string('target_table', 100);
            $table->string('action', 255);
            $table->timestamp('logged_at')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
