<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GeneratedImage extends Model
{
    protected $fillable = ['user_id', 'variation_id', 'provider', 'status', 'prompt', 'provider_image_url', 'image_path', 'error_message'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function variation()
    {
        return $this->belongsTo(Variation::class);
    }

    public function publishedPosts()
    {
        return $this->hasMany(PublishedPost::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }
}
