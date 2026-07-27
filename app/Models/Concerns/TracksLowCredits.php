<?php

namespace App\Models\Concerns;

/**
 * Shared by User and Team: once credits top back up above the low-credit
 * threshold, clear low_credits_notified_at so the next crossing below it
 * fires a fresh warning instead of staying silent forever.
 */
trait TracksLowCredits
{
    protected static function bootTracksLowCredits(): void
    {
        static::updated(function ($model) {
            if (! $model->wasChanged('credits') || ! $model->low_credits_notified_at) {
                return;
            }

            if ($model->credits >= config('postspark.low_credit_threshold', 10)) {
                $model->forceFill(['low_credits_notified_at' => null])->saveQuietly();
            }
        });
    }
}
