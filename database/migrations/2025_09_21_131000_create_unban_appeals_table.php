<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unban_appeals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('steam_id')->nullable(); // SteamID64
            $table->unsignedBigInteger('sb_bid')->nullable(); // SourceBans ban id
            $table->string('reason')->nullable();
            $table->text('message');
            $table->string('status')->default('pending'); // pending|approved|denied
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('reviewed_by')->references('id')->on('users')->onDelete('set null');
            $table->index(['steam_id']);
            $table->index(['sb_bid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unban_appeals');
    }
};

