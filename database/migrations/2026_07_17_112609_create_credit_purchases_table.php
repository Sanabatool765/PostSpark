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
        // Existence of a row for a given stripe_session_id IS the idempotency
        // guard — the webhook (and its retries) can call the crediting service
        // as many times as it wants for the same session; only the first
        // attempt gets past the unique constraint below.
        Schema::create('credit_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_session_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pack_id')->nullable();
            $table->integer('credits');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_purchases');
    }
};
