<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TeamInvitation extends Model
{
    protected $fillable = ['team_id', 'user_id', 'email', 'role', 'token', 'status', 'invited_by'];

    protected static function booted(): void
    {
        static::creating(function (TeamInvitation $invitation) {
            $invitation->token ??= Str::random(40);
            $invitation->status ??= 'pending';
            $invitation->role ??= 'member';
        });
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Who ultimately accepted — null until then (the invitee may not have had
     * an account yet when the invite was sent).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function inviter()
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending' && ! $this->isExpired();
    }

    /**
     * Invitations are good for 7 days from creation.
     */
    public function isExpired(): bool
    {
        return $this->status === 'expired'
            || ($this->status === 'pending' && $this->created_at->addDays(7)->isPast());
    }
}
