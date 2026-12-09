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
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 8, 2);
            $table->string('currency', 3)->default('USD');
            $table->integer('duration_days');
            $table->string('color', 7)->default('#f59e0b'); // Hex color for display
            $table->string('icon')->nullable(); // Material icon or custom icon name
            $table->unsignedBigInteger('group_id')->nullable(); // Associated group
            $table->float('xp_multiplier')->default(1.0);
            $table->json('features')->nullable(); // List of features as JSON
            $table->json('server_benefits')->nullable(); // Server-specific benefits as JSON
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Foreign key to Group model
            $table->foreign('group_id')->references('id')->on('groups')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
