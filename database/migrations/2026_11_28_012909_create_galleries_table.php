<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('galleries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained('albums')->cascadeOnDelete();
            $table->string('photo_path', 255);
            $table->timestamp('uploaded_at')->useCurrent();

            $table->index(['album_id', 'uploaded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galleries');
    }
};