<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reputation_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('giver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $table->integer('amount'); // positive only for now
            $table->string('context_type')->nullable(); // e.g. post, status, topic
            $table->unsignedBigInteger('context_id')->nullable();
            $table->string('reason', 255)->nullable();
            $table->ipAddress('ip')->nullable();
            $table->timestamps();
            $table->index(['receiver_id']);
            $table->index(['giver_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reputation_transactions');
    }
};
