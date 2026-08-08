<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('published_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained()->cascadeOnDelete();
            // Nullable + no cascade delete: a published post is a historical
            // record of what actually went out. It should survive the source
            // caption/image being edited away or deleted later.
            $table->foreignId('variation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('generated_image_id')->nullable()->constrained()->nullOnDelete();
            // Snapshot of what was actually posted - captions can be edited
            // in the Generator after generation but before publishing, so
            // this may differ from variations.post_text by the time it's read.
            $table->text('caption');
            $table->string('platform');
            $table->string('external_post_id')->nullable();
            $table->string('external_post_url')->nullable();
            $table->string('status')->default('pending'); // pending | published | failed
            $table->string('error_message')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('published_posts');
    }
};
