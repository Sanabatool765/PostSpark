<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialAccount extends Model
{
    protected $fillable = [
        'user_id', 'team_id', 'provider', 'platform', 'external_account_id',
        'account_name', 'access_token', 'refresh_token', 'token_expires_at', 'status',
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'token_expires_at' => 'datetime',
    ];

    // Never expose live credentials through array/JSON serialization (e.g. if
    // a SocialAccount is ever accidentally returned from a controller/API response).
    protected $hidden = ['access_token', 'refresh_token'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function publishedPosts()
    {
        return $this->hasMany(PublishedPost::class);
    }
}
