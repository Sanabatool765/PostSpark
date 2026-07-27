<?php

namespace App\Models;

use App\Models\Concerns\TracksLowCredits;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    use TracksLowCredits;

    protected $fillable = ['name', 'owner_id', 'credits'];

    protected function casts(): array
    {
        return [
            'low_credits_notified_at' => 'datetime',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function generations()
    {
        return $this->hasMany(Generation::class);
    }

    public function savedPosts()
    {
        return $this->hasMany(SavedPost::class);
    }

    public function invitations()
    {
        return $this->hasMany(TeamInvitation::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    /**
     * Owner or admin — the two roles allowed to invite/remove members and
     * change roles. Plain members can view and generate but not manage.
     */
    public function canManageMembers(User $user): bool
    {
        if ($this->isOwnedBy($user)) {
            return true;
        }

        return $this->members->firstWhere('id', $user->id)?->pivot->role === 'admin';
    }
}
