<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('mail_logs')) {
            Schema::create('mail_logs', function (Blueprint $table) {
                $table->id();
                $table->string('to_email');
                $table->string('from_email');
                $table->string('subject');
                $table->text('body');
                $table->string('status'); // sent, failed, queued
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
                
                $table->index(['to_email']);
                $table->index(['status']);
                $table->index(['sent_at']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('mail_logs');
    }
};