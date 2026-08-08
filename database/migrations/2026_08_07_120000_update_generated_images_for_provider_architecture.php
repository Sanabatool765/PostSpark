<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('generated_images', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
            $table->dropColumn(['team_id', 'negative_prompt']);

            $table->foreignId('variation_id')->after('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->after('variation_id');
            // The provider's own (often temporary) source URL - distinct from the
            // image_url *accessor* below, which is the locally-served URL after
            // we've downloaded and stored the file. Deliberately not named
            // image_url to avoid the accessor silently shadowing this column.
            $table->string('provider_image_url')->nullable()->after('prompt');
        });
    }

    public function down(): void
    {
        Schema::table('generated_images', function (Blueprint $table) {
            $table->dropForeign(['variation_id']);
            $table->dropColumn(['variation_id', 'provider', 'provider_image_url']);

            $table->foreignId('team_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
            $table->string('negative_prompt', 1000)->nullable()->after('prompt');
        });
    }
};
