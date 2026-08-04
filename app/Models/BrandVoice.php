<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrandVoice extends Model
{
    protected $fillable = [
        'user_id', 'team_id', 'name', 'description',
        'personality_traits', 'things_to_avoid', 'sample_posts', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sample_posts' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Scopes to the given ownership context — a team's shared brand voices when
     * $teamId is set, otherwise the personal (non-team) voices belonging to
     * $userId. Mirrors the personal/team split used for credits (User::creditPool())
     * so a personal brand voice never leaks into a team context and vice versa.
     */
    public function scopeForContext($query, ?int $teamId, int $userId)
    {
        return $teamId
            ? $query->where('team_id', $teamId)
            : $query->where('user_id', $userId)->whereNull('team_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * The brand voice currently shaping generations for this context, if any.
     * Called from GeneratePostsJob with the generating Generation's own
     * user_id/team_id — returns null (no brand voice guidance) when none is
     * active, which is the same as today's behavior before this feature existed.
     */
    public static function activeFor(?int $teamId, int $userId): ?self
    {
        return static::query()->forContext($teamId, $userId)->active()->first();
    }
}
