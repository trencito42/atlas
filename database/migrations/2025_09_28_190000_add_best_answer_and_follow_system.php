<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add best answer columns
        if (! Schema::hasColumn('topics', 'best_post_id')) {
            Schema::table('topics', function (Blueprint $table) {
                $table->unsignedBigInteger('best_post_id')->nullable()->after('last_post_at');
            });
        }
        if (! Schema::hasColumn('posts', 'is_best_answer')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->boolean('is_best_answer')->default(false)->after('edited_at');
            });
        }

        // User follow system (user -> user)
        if (! Schema::hasTable('user_follows')) {
            Schema::create('user_follows', function (Blueprint $table) {
                $table->id();
                $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('followed_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['follower_id', 'followed_id']);
            });
        }

        // Topic follow system
        if (! Schema::hasTable('topic_follows')) {
            Schema::create('topic_follows', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'topic_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('topics', 'best_post_id')) {
            Schema::table('topics', function (Blueprint $table) {
                $table->dropColumn('best_post_id');
            });
        }
        if (Schema::hasColumn('posts', 'is_best_answer')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->dropColumn('is_best_answer');
            });
        }
        Schema::dropIfExists('topic_follows');
        Schema::dropIfExists('user_follows');
    }
};
