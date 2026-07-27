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
        Schema::table('templates', function (Blueprint $table) {
            $table->string('category')->nullable()->after('name');
            $table->string('description')->nullable()->after('category');
            // Defaults true so existing rows (the seeded quick templates, plus any
            // admin-created ones) stay visible to everyone. Only templates created
            // through the new self-serve "+ New Template" flow set this false.
            $table->boolean('is_system')->default(true)->after('suggested_platform');
            $table->foreignId('user_id')->nullable()->after('is_system')->constrained()->nullOnDelete();
        });

        // Backfill category + description on the 6 seeded quick templates by name
        // (stable natural key here — safer than assuming fixed IDs).
        $backfill = [
            'Product Launch' => ['category' => 'product_launch', 'description' => 'Announce a new product or feature to your audience.'],
            'Special Offer / Discount' => ['category' => 'special_offer', 'description' => 'Promote a limited-time discount or deal.'],
            'Weekly Tip' => ['category' => 'weekly_tip', 'description' => 'Share a quick, useful tip with your followers.'],
            'Behind the Scenes' => ['category' => 'behind_scenes', 'description' => 'Give your audience a look at how things get made.'],
            'Customer Testimonial' => ['category' => 'testimonial', 'description' => 'Highlight positive feedback from a happy customer.'],
            'Event Announcement' => ['category' => 'event', 'description' => 'Invite your audience to an upcoming event.'],
        ];

        foreach ($backfill as $name => $attributes) {
            DB::table('templates')->where('name', $name)->update($attributes);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['category', 'description', 'is_system', 'user_id']);
        });
    }
};
