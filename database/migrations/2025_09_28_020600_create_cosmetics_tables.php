<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cosmetics', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // badge_frame, profile_background, avatar_frame
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('rarity')->default('common');
            $table->string('image_path')->nullable();
            $table->json('data')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('price')->default(0); // soft currency or points later
            $table->timestamps();
        });

        Schema::create('cosmetic_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cosmetic_id')->constrained('cosmetics')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_equipped')->default(false);
            $table->timestamps();
            $table->unique(['cosmetic_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cosmetic_user');
        Schema::dropIfExists('cosmetics');
    }
};
