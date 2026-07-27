<?php

namespace App\Livewire;

use App\Jobs\GeneratePostsJob;
use App\Models\Generation;
use App\Models\SavedPost;
use App\Models\Team;
use App\Models\Template;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.dashboard')]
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

    public function mount()
    {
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

        $imagePath = $this->image ? $this->image->store('generation-images', 'public') : null;

        $batchId = (string) Str::uuid();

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

        $this->batchId = $batchId;
        $this->processingState = 'processing';

        // With the sync queue driver, the dispatch() calls above already ran
        // every job to completion — pull the results in immediately rather
        // than waiting on the next wire:poll tick.
        $this->refreshBatchResults();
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

        $generations = Generation::where('batch_id', $this->batchId)->with('variations')->get();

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
                    'post_text' => $v->post_text,
                    'hashtags' => $v->hashtags,
                    'character_count' => $v->character_count,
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

    public function render()
    {
        return view('livewire.generator');
    }
}
