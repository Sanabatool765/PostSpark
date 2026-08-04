<?php

namespace App\Jobs;

use App\Models\BrandVoice;
use App\Models\Generation;
use App\Models\Team;
use App\Models\User;
use App\Notifications\LowCreditsWarning;
use App\Services\PostGeneratorService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Generates AI post variations for a single Generation row.
 *
 * QUEUE_CONNECTION=sync (the default) runs this inline during the request
 * that dispatches it — no queue worker process required, and nothing sits
 * stuck mid-generation if a worker isn't running. Generator::generate() relies
 * on this: it reads the results back immediately after dispatch() returns.
 *
 * If you switch QUEUE_CONNECTION to something async (database, redis, etc.)
 * for higher throughput, a worker must be kept running for jobs to ever
 * complete:
 *   php artisan queue:work
 *
 * Shared hosting (no long-running worker / no Supervisor available) — trigger
 * a short-lived worker via cron every minute instead:
 *   * * * * * php /path/to/artisan queue:work --stop-when-empty >> /dev/null 2>&1
 *
 * Production with Supervisor available — run `php artisan queue:work` as a
 * Supervisor-managed daemon so it restarts automatically if it dies.
 */
class GeneratePostsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public int $generationId,
        public string $topic,
        public string $tone,
        public string $platform,
        public string $keywords = '',
        public string $link = '',
        public ?string $imagePath = null,
    ) {}

    public function handle(PostGeneratorService $service): void
    {
        $generation = Generation::find($this->generationId);

        if (! $generation) {
            return;
        }

        // Everything below — including the very first status write — is inside
        // the try block. Previously "processing" was set *before* try started,
        // so a failure in that single query (or anything else ahead of the AI
        // call) would leave the row at "pending" forever with nothing left to
        // catch it. Image generations push a much bigger payload through this
        // method (base64 image + vision response) than text-only ones, so they
        // hit that kind of edge case far more often in practice.
        try {
            $generation->update(['status' => 'processing']);

            // Base64 inflates the image ~33%, and the HTTP client buffers the
            // full request and response body in memory — bump the ceiling for
            // the vision path so a default 128M limit can't silently kill this
            // mid-request on a constrained container.
            if ($this->imagePath) {
                ini_set('memory_limit', '512M');
            }

            $brandVoice = BrandVoice::activeFor($generation->team_id, $generation->user_id);

            $results = $service->generate(
                $this->topic,
                $this->tone,
                $this->platform,
                $this->keywords,
                $this->link,
                $this->imagePath,
                $brandVoice,
            );

            $generation->variations()->createMany($results);
            $generation->update(['status' => 'completed', 'error_message' => null]);

            // One credit per successful generation — matches the invariant the
            // admin Credits Usage widget relies on (generations count = credits spent).
            // Debited from the team's shared pool when generated in a team context,
            // otherwise from the generating user's personal balance.
            if ($generation->team_id) {
                Team::whereKey($generation->team_id)->decrement('credits');
                $creditHolder = Team::find($generation->team_id);
            } else {
                $generation->user()->decrement('credits');
                $creditHolder = $generation->user;
            }

            $this->maybeWarnLowCredits($creditHolder, $generation->user);
        } catch (\Throwable $e) {
            Log::error('GeneratePostsJob failed', [
                'generation_id' => $this->generationId,
                'platform' => $this->platform,
                'has_image' => (bool) $this->imagePath,
                'error' => $e->getMessage(),
            ]);

            $generation->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Last-resort safety net: Laravel calls this if the job fails outside of
     * handle()'s own try/catch (e.g. it never got a chance to run, or a fatal
     * queue-level error occurred). Ensures the row still can't be left at
     * "pending"/"processing" in that case.
     */
    public function failed(\Throwable $exception): void
    {
        Generation::whereKey($this->generationId)->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);
    }

    /**
     * Fires once per "low" streak — skipped if already warned since the last
     * time credits were topped back up above the threshold (see
     * TracksLowCredits, which clears low_credits_notified_at on top-up).
     */
    private function maybeWarnLowCredits(Team|User|null $creditHolder, User $recipient): void
    {
        if (! $creditHolder || $creditHolder->low_credits_notified_at) {
            return;
        }

        $threshold = config('postspark.low_credit_threshold', 10);

        if ($creditHolder->credits >= $threshold) {
            return;
        }

        $recipient->notify(new LowCreditsWarning($creditHolder->credits));

        $creditHolder->forceFill(['low_credits_notified_at' => now()])->saveQuietly();
    }
}
