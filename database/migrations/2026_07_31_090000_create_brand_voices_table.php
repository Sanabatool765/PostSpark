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
        Schema::create('brand_voices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->text('personality_traits');
            $table->text('things_to_avoid')->nullable();
            $table->json('sample_posts')->nullable();
            // Only one active brand voice per user/team context at a time — enforced
            // at the application level (BrandVoices::setActive), not a DB constraint,
            // the same way "one low-credit warning per streak" is an app-level
            // invariant elsewhere rather than a schema one.
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brand_voices');
    }
};
