<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublishedPost extends Model
{
    protected $fillable = [
        'user_id', 'social_account_id', 'variation_id', 'generated_image_id',
        'caption', 'hashtags', 'platform', 'external_post_id', 'external_post_url',
        'status', 'error_message', 'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function socialAccount()
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function variation()
    {
        return $this->belongsTo(Variation::class);
    }

    public function generatedImage()
    {
        return $this->belongsTo(GeneratedImage::class);
    }
}
