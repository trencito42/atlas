<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('server_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('players')->nullable();
            $table->unsignedInteger('max_players')->nullable();
            $table->string('map')->nullable();
            $table->boolean('is_online')->default(false);
            $table->timestamp('queried_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_stats');
    }
};
