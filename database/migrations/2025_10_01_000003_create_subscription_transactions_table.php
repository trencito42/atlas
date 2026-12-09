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
        Schema::create('subscription_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('subscription_id');
            $table->string('transaction_id'); // Payment processor's transaction ID
            $table->string('payment_provider'); // PayPal, Stripe, etc.
            $table->string('status'); // completed, failed, refunded, etc.
            $table->decimal('amount', 8, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('transaction_type'); // initial, renewal, refund, etc.
            $table->json('payment_data')->nullable(); // Store any additional payment information
            $table->timestamps();

            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('subscription_id')->references('id')->on('user_subscriptions')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_transactions');
    }
};
