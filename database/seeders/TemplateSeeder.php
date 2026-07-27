<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Product Launch',
                'category' => 'product_launch',
                'description' => 'Announce a new product or feature to your audience.',
                'icon' => '🚀',
                'prompt_starter' => 'Announcing the launch of [product name] — a new [product type] designed for [target audience]. Key features include...',
                'suggested_tone' => 'promotional',
                'suggested_platform' => 'instagram',
            ],
            [
                'name' => 'Special Offer / Discount',
                'category' => 'special_offer',
                'description' => 'Promote a limited-time discount or deal.',
                'icon' => '🏷️',
                'prompt_starter' => 'Limited-time offer: [X]% off on [product/service] for the next [time period]. Perfect for...',
                'suggested_tone' => 'promotional',
                'suggested_platform' => 'facebook',
            ],
            [
                'name' => 'Weekly Tip',
                'category' => 'weekly_tip',
                'description' => 'Share a quick, useful tip with your followers.',
                'icon' => '💡',
                'prompt_starter' => 'A quick tip for our audience about [topic]: here is how you can [benefit]...',
                'suggested_tone' => 'informative',
                'suggested_platform' => 'linkedin',
            ],
            [
                'name' => 'Behind the Scenes',
                'category' => 'behind_scenes',
                'description' => 'Give your audience a look at how things get made.',
                'icon' => '🎬',
                'prompt_starter' => 'A behind-the-scenes look at how we [process/activity] at [company name]...',
                'suggested_tone' => 'casual',
                'suggested_platform' => 'instagram',
            ],
            [
                'name' => 'Customer Testimonial',
                'category' => 'testimonial',
                'description' => 'Highlight positive feedback from a happy customer.',
                'icon' => '⭐',
                'prompt_starter' => 'Sharing feedback from a happy customer about their experience with [product/service]...',
                'suggested_tone' => 'friendly',
                'suggested_platform' => 'facebook',
            ],
            [
                'name' => 'Event Announcement',
                'category' => 'event',
                'description' => 'Invite your audience to an upcoming event.',
                'icon' => '📅',
                'prompt_starter' => 'Join us for [event name] on [date] at [location]. This event will feature...',
                'suggested_tone' => 'inspirational',
                'suggested_platform' => 'twitter',
            ],
        ];

        foreach ($templates as $template) {
            Template::create($template);
        }
    }
}
