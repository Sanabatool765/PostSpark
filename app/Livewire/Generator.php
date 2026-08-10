<?php

namespace App\Livewire;

use App\Jobs\GeneratePostsJob;
use App\Models\BrandVoice;
use App\Models\Generation;
use App\Models\SavedPost;
use App\Models\Team;
use App\Models\Template;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.dashboard')]
#[Title('Generator')]
class Generator extends Component
{
    use WithFileUploads;

    public string $topic = '';
    public string $keywords = '';
    public string $link = '';
    public string $tone = 'casual';
    public array $platforms = ['instagram'];

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $image = null;

    public ?string $batchId = null;
    public string $processingState = 'idle'; // idle | processing | done

    // team_id this batch was generated under (null = Personal), so Save() can tag saved posts the same way
    public ?int $activeTeamId = null;

    // Results grouped by platform: ['instagram' => ['generation_id' => 1, 'status' => 'completed', 'variations' => [...]]]
    public array $results = [];
    public string $errorMessage = '';

    // Templates
    public $templates = [];
    public ?int $selectedTemplateId = null;

    // Inline editing — keyed by "platform|index"
    public ?string $editingKey = null;
    public string $editText = '';

    // Which "platform|index" variations have been saved already
    public array $savedKeys = [];

    public array $tones = [
        'professional', 'casual', 'witty', 'inspirational',
        'promotional', 'friendly', 'bold', 'informative',
    ];

    public array $platformOptions = ['instagram', 'linkedin', 'twitter', 'facebook'];

    // ============ BULK GENERATE ============
    public const BULK_MAX_TOPICS = 10;

    public bool $bulkMode = false;

    public array $bulkTopics = [''];

    public ?string $bulkBatchId = null;

    public string $bulkProcessingState = 'idle'; // idle | processing | done

    public int $bulkCursor = 0;

    public int $bulkSuccessCount = 0;

    public int $bulkFailedCount = 0;

    public int $bulkSkippedCount = 0;

    // Indexed the same as bulkTopics at submit time: ['topic'=>, 'status'=>pending|processing|completed|failed|skipped, 'error_message'=>, 'platforms'=>[platform => ['generation_id'=>,'status'=>,'variations'=>[...]]]]
    public array $bulkResults = [];

    // Saved variations in bulk mode — keyed by "topicIndex|platform|variationIndex"
    public array $bulkSavedKeys = [];

    public function mount()
    {
        // Self-healing sweep for rows abandoned by a killed process (see
        // Generation::reapStale) — runs whenever this page loads so a generation
        // that got stuck can't just sit there until someone notices.
        Generation::reapStale();

        // System templates plus this user's own custom ones — never another user's.
        $this->templates = Template::visibleTo(auth()->id())->get()->toArray();

        // Arriving from the Templates page ("Use Template") pre-selects it here.
        if ($templateId = request()->integer('template')) {
            $this->useTemplate($templateId);
        }
    }

    /**
     * Template select karne par topic/tone/platform bhar do.
     */
    public function useTemplate($templateId)
    {
        $template = Template::find($templateId);

        if ($template) {
            $this->topic = $template->prompt_starter;
            $this->tone = $template->suggested_tone ?? $this->tone;

            if ($template->suggested_platform) {
                $this->platforms = [$template->suggested_platform];
            }

            $this->selectedTemplateId = $templateId;
        }
    }

    public function togglePlatform(string $platform)
    {
        if (in_array($platform, $this->platforms, true)) {
            $this->platforms = array_values(array_diff($this->platforms, [$platform]));
        } else {
            $this->platforms[] = $platform;
        }
    }

    public function removeImage()
    {
        $this->reset('image');
    }

    public function toggleBulkMode()
    {
        $this->bulkMode = ! $this->bulkMode;
    }

    public function addBulkTopic()
    {
        if (count($this->bulkTopics) >= self::BULK_MAX_TOPICS) {
            return;
        }

        $this->bulkTopics[] = '';
    }

    public function removeBulkTopic(int $index)
    {
        unset($this->bulkTopics[$index]);

        $this->bulkTopics = array_values($this->bulkTopics);

        if (empty($this->bulkTopics)) {
            $this->bulkTopics = [''];
        }
    }

    /**
     * Rough running estimate shown to the user while filling out the batch —
     * one credit per topic row per selected platform, mirroring the single
     * generation flow's "1 credit per platform" cost. Counts every row rather
     * than only non-blank ones so it updates immediately on Add/Remove clicks
     * without needing the topic textareas to sync on every keystroke.
     */
    #[Computed]
    public function bulkCreditEstimate(): int
    {
        return count($this->bulkTopics) * count($this->platforms);
    }

    public function generate()
    {
        $rules = [
            'tone' => 'required|in:'.implode(',', $this->tones),
            'platforms' => 'required|array|min:1',
            'platforms.*' => 'in:'.implode(',', $this->platformOptions),
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];

        // Topic is only mandatory when there's no image to caption instead.
        $rules['topic'] = $this->image
            ? 'nullable|string|max:500'
            : 'required|string|min:5|max:500';

        $this->validate($rules);

        // Re-fetch rather than trust a possibly-stale cached auth instance — the
        // active team context (current_team_id) may have changed via the navbar
        // switcher since this component/session last resolved the user.
        $user = auth()->user()->fresh();
        $creditsNeeded = count($this->platforms);

        // Spend from the active team's shared pool when acting in a team context,
        // otherwise from the user's personal balance.
        $creditSource = $user->creditPool();
        $teamId = $creditSource instanceof Team ? $creditSource->id : null;

        // ⚡ CREDIT CHECK — one credit per selected platform
        if ($creditSource->credits < $creditsNeeded) {
            $this->errorMessage = 'no_credits';
            return;
        }

        $this->errorMessage = '';
        $this->results = [];
        $this->savedKeys = [];
        $this->editingKey = null;
        $this->activeTeamId = $teamId;

        // QUEUE_CONNECTION=sync runs each platform's job (and its Gemini call)
        // inline below, one after another, before this method returns — give
        // the whole batch room to finish instead of hitting PHP's default
        // 30s execution limit.
        set_time_limit(120);

        $batchId = (string) Str::uuid();

        // Everything from the image upload through dispatching every platform's
        // job is wrapped here. GeneratePostsJob already catches its own
        // failures and marks its row "failed", but the image store() call and
        // Generation::create() calls below run *outside* that job — before
        // this fix, an exception here (e.g. the image failing to write to disk)
        // would abort the whole method with no row left to mark as failed, or
        // could leave later platforms' rows stuck at "pending" forever since
        // their jobs never even got dispatched.
        try {
            $imagePath = $this->image ? $this->storeUploadedImage($this->image) : null;

            foreach ($this->platforms as $platform) {
                $generation = Generation::create([
                    'user_id' => $user->id,
                    'team_id' => $teamId,
                    'batch_id' => $batchId,
                    'status' => 'pending',
                    'topic' => $this->topic,
                    'tone' => $this->tone,
                    'platform' => $platform,
                    'image_path' => $imagePath,
                ]);

                GeneratePostsJob::dispatch(
                    $generation->id,
                    $this->topic,
                    $this->tone,
                    $platform,
                    $this->keywords,
                    $this->link,
                    $imagePath,
                );
            }
        } catch (\Throwable $e) {
            Log::error('Generator::generate failed before all platform jobs could be dispatched', [
                'batch_id' => $batchId,
                'error' => $e->getMessage(),
            ]);

            // Any rows already created in this batch that didn't get a chance
            // to run (e.g. platform 2 of 3 never got created/dispatched
            // because the image failed to store) must not sit at "pending"
            // forever with nothing left to catch them.
            $hasRows = Generation::where('batch_id', $batchId)->exists();

            Generation::where('batch_id', $batchId)
                ->where('status', 'pending')
                ->update(['status' => 'failed', 'error_message' => $e->getMessage()]);

            $this->errorMessage = 'Something went wrong while starting generation. Please try again.';

            if ($hasRows) {
                // Some platforms' rows made it into the DB — drive them
                // through the normal batch UI so each shows as failed with
                // its own retry button, instead of just the banner above.
                $this->batchId = $batchId;
                $this->processingState = 'processing';
                $this->refreshBatchResults();
            } else {
                // Nothing was ever created for this batch — there's no
                // batch for the poller to resolve, so don't leave the UI
                // showing a "Generating..." spinner that can never finish.
                $this->processingState = 'idle';
            }

            return;
        }

        $this->batchId = $batchId;
        $this->processingState = 'processing';

        // With the sync queue driver, the dispatch() calls above already ran
        // every job to completion — pull the results in immediately rather
        // than waiting on the next wire:poll tick.
        $this->refreshBatchResults();
    }

    /**
     * Stores the uploaded image to the "public" disk, verifying the write
     * actually happened. That disk is configured with 'throw' => false, so a
     * failed write (e.g. a missing/non-writable directory in production)
     * wouldn't raise an exception on its own — store() would just return
     * false and generation would silently proceed as if there were no image.
     */
    private function storeUploadedImage($image): string
    {
        $path = $image->store('generation-images', 'public');

        if ($path === false || ! Storage::disk('public')->exists($path)) {
            throw new \RuntimeException('Failed to store the uploaded image.');
        }

        return $path;
    }

    /**
     * Polled by the UI (wire:poll) while a batch is processing. With the sync
     * queue driver this is normally a no-op by the time it first fires, since
     * generate() already resolves the batch synchronously — kept as a
     * harmless safety net in case a batch is ever left mid-flight.
     */
    public function checkBatchStatus()
    {
        $this->refreshBatchResults();
    }

    private function refreshBatchResults(): void
    {
        if (! $this->batchId) {
            return;
        }

        // If the request that dispatched this batch's jobs got killed outright
        // (OOM, platform-level timeout) partway through, wire:poll would
        // otherwise call this forever against rows that will never move past
        // "pending"/"processing" — sweep anything left mid-flight for longer
        // than a generation could legitimately take (set_time_limit above
        // caps a normal run at 120s).
        Generation::reapStale(minutes: 3);

        $generations = Generation::where('batch_id', $this->batchId)->with('variations.generatedImages')->get();

        if ($generations->isEmpty()) {
            return;
        }

        $stillWorking = $generations->contains(fn ($g) => in_array($g->status, ['pending', 'processing'], true));

        if ($stillWorking) {
            return;
        }

        $results = [];

        foreach ($generations as $g) {
            $results[$g->platform] = [
                'generation_id' => $g->id,
                'status' => $g->status,
                'variations' => $g->variations->map(fn ($v) => [
                    'id' => $v->id,
                    'post_text' => $v->post_text,
                    'hashtags' => $v->hashtags,
                    'character_count' => $v->character_count,
                    'images' => $v->generatedImages
                        ->where('status', 'completed')
                        ->map(fn ($img) => ['id' => $img->id, 'url' => $img->image_url])
                        ->values()
                        ->toArray(),
                ])->toArray(),
            ];
        }

        $this->results = $results;
        $this->processingState = 'done';
    }

    public function regenerate()
    {
        $this->generate();
    }

    /**
     * Kicks off a bulk batch: validates the shared tone/platforms and every
     * non-blank topic, then seeds $bulkResults with one "pending" row per
     * topic. Actual generation happens one topic at a time via
     * processBulkTopic(), called repeatedly from the view — this method only
     * sets the batch up so the UI can render the pending list immediately.
     */
    public function startBulkGenerate()
    {
        $this->validate([
            'tone' => 'required|in:'.implode(',', $this->tones),
            'platforms' => 'required|array|min:1',
            'platforms.*' => 'in:'.implode(',', $this->platformOptions),
        ]);

        $topics = collect($this->bulkTopics)
            ->map(fn ($t) => trim($t))
            ->filter(fn ($t) => $t !== '')
            ->values();

        if ($topics->isEmpty()) {
            $this->errorMessage = 'Add at least one topic to generate.';
            return;
        }

        foreach ($topics as $t) {
            if (mb_strlen($t) < 5 || mb_strlen($t) > 500) {
                $this->errorMessage = 'Each topic must be between 5 and 500 characters.';
                return;
            }
        }

        $user = auth()->user()->fresh();
        $creditSource = $user->creditPool();
        $teamId = $creditSource instanceof Team ? $creditSource->id : null;

        $this->errorMessage = '';
        $this->activeTeamId = $teamId;
        $this->bulkBatchId = (string) Str::uuid();
        $this->bulkCursor = 0;
        $this->bulkSuccessCount = 0;
        $this->bulkFailedCount = 0;
        $this->bulkSkippedCount = 0;
        $this->bulkSavedKeys = [];

        $this->bulkResults = $topics->map(fn ($t) => [
            'topic' => $t,
            'status' => 'pending',
            'error_message' => null,
            'platforms' => [],
        ])->values()->toArray();

        $this->bulkProcessingState = 'processing';

        // Same reasoning as generate() — QUEUE_CONNECTION=sync runs every
        // platform's Gemini call inline, and a full batch chains several of
        // these one-topic-at-a-time round trips.
        set_time_limit(120);
    }

    /**
     * Processes exactly one topic in the current bulk batch, then advances
     * the cursor. Called repeatedly from the view (one Livewire round trip
     * per topic) so the UI can show each topic's spinner/checkmark/x as it
     * resolves, rather than one spinner for the whole batch. Wrapping each
     * topic's work in its own try/catch mirrors the pattern already used for
     * single generations: one bad topic is marked failed and the batch moves
     * on to the next, instead of aborting everything after it.
     */
    public function processBulkTopic()
    {
        if ($this->bulkProcessingState !== 'processing') {
            return;
        }

        $index = $this->bulkCursor;

        if (! isset($this->bulkResults[$index])) {
            $this->bulkProcessingState = 'done';
            return;
        }

        $topic = $this->bulkResults[$index]['topic'];

        $user = auth()->user()->fresh();
        $creditSource = $user->creditPool();
        $teamId = $creditSource instanceof Team ? $creditSource->id : null;
        $creditsNeeded = count($this->platforms);

        // Checked fresh for every topic (not just once up front) since
        // credits deplete as the batch runs — a topic that can't be afforded
        // by the time its turn comes up is skipped rather than generated.
        if ($creditSource->credits < $creditsNeeded) {
            $this->bulkResults[$index]['status'] = 'skipped';
            $this->bulkResults[$index]['error_message'] = 'Skipped — not enough credits remaining.';
            $this->bulkSkippedCount++;
            $this->advanceBulkCursor();
            return;
        }

        $this->bulkResults[$index]['status'] = 'processing';

        try {
            $platformResults = [];

            foreach ($this->platforms as $platform) {
                $generation = Generation::create([
                    'user_id' => $user->id,
                    'team_id' => $teamId,
                    'batch_id' => $this->bulkBatchId,
                    'status' => 'pending',
                    'topic' => $topic,
                    'tone' => $this->tone,
                    'platform' => $platform,
                ]);

                // QUEUE_CONNECTION=sync runs this to completion before
                // dispatch() returns, and GeneratePostsJob catches its own
                // failures — the row is guaranteed to be 'completed' or
                // 'failed' by the time we read it back below.
                GeneratePostsJob::dispatch($generation->id, $topic, $this->tone, $platform);

                $generation->refresh()->load('variations.generatedImages');

                $platformResults[$platform] = [
                    'generation_id' => $generation->id,
                    'status' => $generation->status,
                    'variations' => $generation->variations->map(fn ($v) => [
                        'id' => $v->id,
                        'post_text' => $v->post_text,
                        'hashtags' => $v->hashtags,
                        'character_count' => $v->character_count,
                        'images' => $v->generatedImages
                            ->where('status', 'completed')
                            ->map(fn ($img) => ['id' => $img->id, 'url' => $img->image_url])
                            ->values()
                            ->toArray(),
                    ])->toArray(),
                ];
            }

            $this->bulkResults[$index]['platforms'] = $platformResults;

            $anySucceeded = collect($platformResults)->contains(fn ($r) => $r['status'] === 'completed');
            $this->bulkResults[$index]['status'] = $anySucceeded ? 'completed' : 'failed';

            if (! $anySucceeded) {
                $this->bulkResults[$index]['error_message'] = 'Generation failed for every selected platform.';
            }

            $anySucceeded ? $this->bulkSuccessCount++ : $this->bulkFailedCount++;
        } catch (\Throwable $e) {
            Log::error('Bulk generate: topic failed', [
                'batch_id' => $this->bulkBatchId,
                'topic' => $topic,
                'error' => $e->getMessage(),
            ]);

            $this->bulkResults[$index]['status'] = 'failed';
            $this->bulkResults[$index]['error_message'] = $e->getMessage();
            $this->bulkFailedCount++;
        }

        $this->advanceBulkCursor();
    }

    private function advanceBulkCursor(): void
    {
        $this->bulkCursor++;

        if ($this->bulkCursor >= count($this->bulkResults)) {
            $this->bulkProcessingState = 'done';
        }
    }

    public function saveBulk(int $topicIndex, string $platform, int $variationIndex)
    {
        $key = $topicIndex.'|'.$platform.'|'.$variationIndex;

        if (in_array($key, $this->bulkSavedKeys, true)) {
            return;
        }

        $v = $this->bulkResults[$topicIndex]['platforms'][$platform]['variations'][$variationIndex] ?? null;

        if (! $v) {
            return;
        }

        SavedPost::create([
            'user_id' => auth()->id(),
            'team_id' => $this->activeTeamId,
            'post_text' => $v['post_text'],
            'hashtags' => $v['hashtags'],
            'tone' => $this->tone,
            'platform' => $platform,
        ]);

        $this->bulkSavedKeys[] = $key;
    }

    public function save(string $platform, int $index)
    {
        $key = $platform.'|'.$index;

        if (! isset($this->results[$platform]['variations'][$index]) || in_array($key, $this->savedKeys, true)) {
            return;
        }

        $v = $this->results[$platform]['variations'][$index];

        SavedPost::create([
            'user_id' => auth()->id(),
            'team_id' => $this->activeTeamId,
            'post_text' => $v['post_text'],
            'hashtags' => $v['hashtags'],
            'tone' => $this->tone,
            'platform' => $platform,
        ]);

        $this->savedKeys[] = $key;
    }

    public function startEdit(string $platform, int $index)
    {
        if (! isset($this->results[$platform]['variations'][$index])) {
            return;
        }

        $this->editingKey = $platform.'|'.$index;
        $this->editText = $this->results[$platform]['variations'][$index]['post_text'];
    }

    public function saveEdit()
    {
        if ($this->editingKey === null) {
            return;
        }

        [$platform, $index] = explode('|', $this->editingKey, 2);
        $index = (int) $index;

        if (! isset($this->results[$platform]['variations'][$index])) {
            $this->editingKey = null;
            return;
        }

        $this->results[$platform]['variations'][$index]['post_text'] = $this->editText;
        $this->results[$platform]['variations'][$index]['character_count'] = mb_strlen($this->editText);

        $this->savedKeys = array_values(array_diff($this->savedKeys, [$this->editingKey]));

        $this->editingKey = null;
        $this->editText = '';
    }

    public function cancelEdit()
    {
        $this->editingKey = null;
        $this->editText = '';
    }

    /**
     * This user's connected social accounts, for the "Publish" picker under
     * each caption card.
     */
    #[Computed]
    public function socialAccounts()
    {
        return app(\App\Repositories\SocialAccountRepository::class)->forUser(auth()->id());
    }

    /**
     * Flattens whichever captions are currently on screen (single or bulk
     * mode results - a user could have both from earlier in the session)
     * into a flat list, for the AI Image Generator's "Generate From Caption"
     * and "Use for Post" pickers. Derived entirely from existing $results /
     * $bulkResults state - nothing new is stored.
     */
    #[Computed]
    public function availableVariations()
    {
        $items = [];

        foreach ($this->results as $platform => $group) {
            foreach ($group['variations'] ?? [] as $v) {
                $items[] = [
                    'id' => $v['id'],
                    'label' => \Illuminate\Support\Str::limit($v['post_text'], 60).' ('.ucfirst($platform).')',
                ];
            }
        }

        foreach ($this->bulkResults as $row) {
            foreach ($row['platforms'] ?? [] as $platform => $group) {
                foreach ($group['variations'] ?? [] as $v) {
                    $items[] = [
                        'id' => $v['id'],
                        'label' => \Illuminate\Support\Str::limit($v['post_text'], 60).' ('.ucfirst($platform).')',
                    ];
                }
            }
        }

        return $items;
    }

    /**
     * Last few generations for this user, shown in the "Recent Generations" sidebar list.
     */
    #[Computed]
    public function recentGenerations()
    {
        return Generation::where('user_id', auth()->id())
            ->latest()
            ->limit(4)
            ->get();
    }

    /**
     * The brand voice actually shaping generations right now, for the small
     * "Brand Voice: [Name] is active" indicator near the Tone selector — the
     * same personal/team context GeneratePostsJob resolves at generation time,
     * so this never claims a voice is active that generation wouldn't apply.
     */
    #[Computed]
    public function activeBrandVoice()
    {
        $creditSource = auth()->user()->creditPool();
        $teamId = $creditSource instanceof Team ? $creditSource->id : null;

        return BrandVoice::activeFor($teamId, auth()->id());
    }

    public function render()
    {
        return view('livewire.generator');
    }
}
