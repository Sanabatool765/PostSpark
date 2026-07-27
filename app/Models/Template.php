<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    protected $fillable = [
        'name', 'category', 'description', 'icon', 'prompt_starter',
        'suggested_tone', 'suggested_platform', 'is_system', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisibleTo($query, int $userId)
    {
        return $query->where(fn ($q) => $q->where('is_system', true)->orWhere('user_id', $userId));
    }
}
