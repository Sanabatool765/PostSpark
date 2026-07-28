<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Generation extends Model
{
    protected $fillable = ['user_id', 'team_id', 'batch_id', 'status', 'error_message', 'topic', 'tone', 'platform', 'image_path'];

    /**
     * Safety net for generations that never reached a terminal status — e.g. the
     * PHP process was killed outright (OOM, platform-level timeout) partway through
     * a job, before its own try/catch ever got a chance to run. No in-process error
     * handling can protect against that, so anything left mid-flight for longer than
     * a normal generation could ever legitimately take is swept into "failed" here.
     * Called opportunistically wherever statuses are displayed to a user.
     */
    public static function reapStale(int $minutes = 5): void
    {
        static::whereIn('status', ['pending', 'processing'])
            ->where('updated_at', '<', now()->subMinutes($minutes))
            ->update([
                'status' => 'failed',
                'error_message' => 'Generation timed out and was marked as failed automatically.',
            ]);
    }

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