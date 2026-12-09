<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Optional polymorphic association for future expansion (topic replies, etc.)
            $table->string('draftable_type')->nullable();
            $table->unsignedBigInteger('draftable_id')->nullable();
            // A stable key (e.g., route + entity id) to identify the draft context uniquely per user
            $table->string('key');
            $table->mediumText('content')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'key']);
            $table->index(['draftable_type', 'draftable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drafts');
    }
};
