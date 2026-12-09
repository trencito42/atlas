<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reputation_transactions')) {
            Schema::drop('reputation_transactions');
        }
    }

    public function down(): void
    {
        // No-op: feature removed intentionally
    }
};
