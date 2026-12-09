<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_update_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_update_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['status_update_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_update_likes');
    }
};
