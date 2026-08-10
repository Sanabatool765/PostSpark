<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A standalone AI-generated image (generated from a direct prompt, with
     * no caption yet) has no Variation to attach to at creation time - see
     * ImageGenerationService::generateFromPrompt(). Publishing itself never
     * reads variation_id off a GeneratedImage (only image_path), so nothing
     * downstream depends on this column being set.
     */
    public function up(): void
    {
        Schema::table('generated_images', function (Blueprint $table) {
            $table->dropForeign(['variation_id']);
        });

        Schema::table('generated_images', function (Blueprint $table) {
            $table->foreignId('variation_id')->nullable()->change();
        });

        Schema::table('generated_images', function (Blueprint $table) {
            $table->foreign('variation_id')->references('id')->on('variations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('generated_images', function (Blueprint $table) {
            $table->dropForeign(['variation_id']);
        });

        Schema::table('generated_images', function (Blueprint $table) {
            $table->foreignId('variation_id')->nullable(false)->change();
        });

        Schema::table('generated_images', function (Blueprint $table) {
            $table->foreign('variation_id')->references('id')->on('variations')->cascadeOnDelete();
        });
    }
};
