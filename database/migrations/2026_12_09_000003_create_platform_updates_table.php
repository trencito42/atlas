<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_updates', function (Blueprint $table) {
            $table->id();
            $table->string('from_version', 32);
            $table->string('to_version', 32);
            $table->string('type', 16);
            $table->boolean('security')->default(false);
            $table->boolean('automatic')->default(false);
            // running | completed | failed | restored
            $table->string('status', 16)->index();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('backup_path')->nullable();
            $table->boolean('database_backup')->default(false);
            $table->json('log')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_updates');
    }
};
