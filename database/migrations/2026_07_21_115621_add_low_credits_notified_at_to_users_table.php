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
        Schema::table('users', function (Blueprint $table) {
            // Set when a low-credits notification has been sent for the
            // current "low" streak; cleared once credits top back up above
            // the threshold, so the warning can fire again next time.
            $table->timestamp('low_credits_notified_at')->nullable()->after('credits');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('low_credits_notified_at');
        });
    }
};
