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
        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description');
            $table->string('icon')->nullable(); // FontAwesome icon class
            $table->string('color')->default('#3B82F6'); // Hex color for the achievement
            $table->integer('points')->default(0); // Points awarded for this achievement
            $table->enum('type', ['manual', 'automatic'])->default('manual'); // How the achievement is awarded
            $table->json('criteria')->nullable(); // JSON criteria for automatic achievements
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('achievements');
    }
};
