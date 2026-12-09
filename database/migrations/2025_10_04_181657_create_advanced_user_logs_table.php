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
        Schema::create('advanced_user_logs', function (Blueprint $table) {
            $table->id();
            
            // User identification
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('session_id', 255)->nullable();
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            
            // Action details
            $table->string('action_type', 100);
            $table->text('action_description')->nullable();
            $table->string('url', 500)->nullable();
            $table->string('http_method', 10)->nullable();
            $table->text('post_data')->nullable();
            $table->text('get_data')->nullable();
            $table->string('referrer', 500)->nullable();
            
            // Browser and device info
            $table->json('browser_info')->nullable();
            $table->string('screen_resolution', 20)->nullable();
            $table->boolean('is_mobile')->default(false);
            $table->string('country', 50)->nullable();
            $table->string('city', 100)->nullable();
            
            // Advanced tracking
            $table->boolean('devtools_detected')->default(false);
            $table->integer('time_on_page')->nullable(); // seconds
            $table->json('form_data')->nullable(); // for form submissions
            $table->json('click_data')->nullable(); // for click tracking
            $table->json('additional_data')->nullable(); // for any other data
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['user_id', 'created_at']);
            $table->index(['action_type', 'created_at']);
            $table->index(['ip_address', 'created_at']);
            $table->index(['session_id', 'created_at']);
            
            // Foreign key
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('advanced_user_logs');
    }
};
