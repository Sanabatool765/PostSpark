<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Variation extends Model
{
    protected $fillable = ['generation_id', 'post_text', 'hashtags', 'character_count'];

    public function generation()
    {
        return $this->belongsTo(Generation::class);
    }

    public function generatedImages()
    {
        return $this->hasMany(GeneratedImage::class);
    }

    public function publishedPosts()
    {
        return $this->hasMany(PublishedPost::class);
    }
}