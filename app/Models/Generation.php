<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Generation extends Model
{
    protected $fillable = ['user_id', 'team_id', 'batch_id', 'status', 'topic', 'tone', 'platform', 'image_path'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function variations()
    {
        return $this->hasMany(Variation::class);
    }
}