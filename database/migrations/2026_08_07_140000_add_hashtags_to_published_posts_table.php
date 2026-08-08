<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('published_posts', function (Blueprint $table) {
            $table->text('hashtags')->nullable()->after('caption');
        });
    }

    public function down(): void
    {
        Schema::table('published_posts', function (Blueprint $table) {
            $table->dropColumn('hashtags');
        });
    }
};
