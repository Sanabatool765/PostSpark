<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\TracksLowCredits;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, TracksLowCredits;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'credits',
        'is_admin',
        'current_team_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deleted_at' => 'datetime',
            'low_credits_notified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * User ki generations.
     */
    public function generations()
    {
        return $this->hasMany(Generation::class);
    }

    /**
     * User ke saved posts.
     */
    public function savedPosts()
    {
        return $this->hasMany(SavedPost::class);
    }

    /**
     * Teams this user owns.
     */
    public function ownedTeams()
    {
        return $this->hasMany(Team::class, 'owner_id');
    }

    /**
     * All teams this user is a member of (including ones they own).
     */
    public function teams()
    {
        return $this->belongsToMany(Team::class)->withPivot('role')->withTimestamps();
    }

    /**
     * The team currently "active" for this user, if any (null = Personal context).
     */
    public function currentTeam()
    {
        return $this->belongsTo(Team::class, 'current_team_id');
    }

    /**
     * The model whose `credits` column should be checked/debited for this user's
     * next generation — their active team's shared pool, or their own personal
     * balance when acting in "Personal" context.
     */
    public function creditPool(): self|Team
    {
        if ($this->current_team_id && $this->teams->contains('id', $this->current_team_id)) {
            return $this->currentTeam;
        }

        return $this;
    }

    public function roleIn(Team $team): ?string
    {
        return $this->teams->firstWhere('id', $team->id)?->pivot->role;
    }

    /**
     * Pending team invitations addressed to this user's email — matched by
     * email rather than user_id, since an invitee may not have had an
     * account yet when the invite was sent.
     */
    public function pendingInvitations()
    {
        return $this->hasMany(TeamInvitation::class, 'email', 'email')->where('status', 'pending');
    }
}