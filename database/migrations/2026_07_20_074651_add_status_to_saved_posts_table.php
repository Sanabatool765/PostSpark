<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('saved_posts', function (Blueprint $table) {
            $table->enum('status', ['draft', 'scheduled', 'published'])->default('draft')->after('scheduled_at');
        });

        // Existing rows that already carry a scheduled_at (from before this
        // column existed) should read as "scheduled", not the new default.
        DB::table('saved_posts')->whereNotNull('scheduled_at')->update(['status' => 'scheduled']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('saved_posts', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
