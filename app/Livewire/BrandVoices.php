<?php

namespace App\Livewire;

use App\Models\BrandVoice;
use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Brand Voice')]
class BrandVoices extends Component
{
    public const MAX_SAMPLE_POSTS = 5;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    // Chip-style tags — mirrors the repeating-row pattern already used for
    // bulk topics on the Generator page (App\Livewire\Generator::$bulkTopics).
    public array $personalityTraits = [];

    public string $newTrait = '';

    public string $thingsToAvoid = '';

    public array $samplePosts = ['', ''];

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'personalityTraits' => 'required|array|min:1',
            'personalityTraits.*' => 'string|max:50',
            'thingsToAvoid' => 'nullable|string|max:1000',
            'samplePosts.*' => 'nullable|string|max:2000',
        ];
    }

    /**
     * The ownership context (team_id, user_id) generations/voices should be
     * scoped to right now — a team's shared pool when acting in a team
     * context, otherwise the user's personal one. Mirrors User::creditPool()
     * and re-fetches the user fresh for the same reason Generator does: the
     * active team (current_team_id) may have changed via the navbar switcher
     * since this component last resolved it.
     */
    private function currentContext(): array
    {
        $user = auth()->user()->fresh();
        $creditSource = $user->creditPool();
        $teamId = $creditSource instanceof Team ? $creditSource->id : null;

        return [$teamId, $user->id];
    }

    public function openForm(?int $id = null)
    {
        [$teamId, $userId] = $this->currentContext();

        if ($id === null) {
            $this->editingId = null;
            $this->name = '';
            $this->description = '';
            $this->personalityTraits = [];
            $this->newTrait = '';
            $this->thingsToAvoid = '';
            $this->samplePosts = ['', ''];
            $this->showForm = true;
            $this->resetErrorBag();
            return;
        }

        $voice = BrandVoice::query()->forContext($teamId, $userId)->find($id);

        if (! $voice) {
            return;
        }

        $this->editingId = $voice->id;
        $this->name = $voice->name;
        $this->description = $voice->description ?? '';
        $this->personalityTraits = array_values(array_filter(array_map('trim', explode(',', $voice->personality_traits))));
        $this->newTrait = '';
        $this->thingsToAvoid = $voice->things_to_avoid ?? '';
        $this->samplePosts = ! empty($voice->sample_posts) ? array_values($voice->sample_posts) : ['', ''];
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function cancelForm()
    {
        $this->reset(['editingId', 'name', 'description', 'personalityTraits', 'newTrait', 'thingsToAvoid', 'samplePosts']);
        $this->samplePosts = ['', ''];
        $this->showForm = false;
        $this->resetErrorBag();
    }

    public function addTrait()
    {
        $trait = trim($this->newTrait);

        if ($trait !== '' && ! in_array($trait, $this->personalityTraits, true)) {
            $this->personalityTraits[] = $trait;
        }

        $this->newTrait = '';
    }

    public function removeTrait(int $index)
    {
        unset($this->personalityTraits[$index]);
        $this->personalityTraits = array_values($this->personalityTraits);
    }

    public function addSamplePost()
    {
        if (count($this->samplePosts) >= self::MAX_SAMPLE_POSTS) {
            return;
        }

        $this->samplePosts[] = '';
    }

    public function removeSamplePost(int $index)
    {
        unset($this->samplePosts[$index]);
        $this->samplePosts = array_values($this->samplePosts);

        if (empty($this->samplePosts)) {
            $this->samplePosts = [''];
        }
    }

    public function save()
    {
        $this->validate();

        [$teamId, $userId] = $this->currentContext();

        $samplePosts = array_values(array_filter(array_map('trim', $this->samplePosts), fn ($p) => $p !== ''));

        $payload = [
            'user_id' => $userId,
            'team_id' => $teamId,
            'name' => $this->name,
            'description' => $this->description !== '' ? $this->description : null,
            'personality_traits' => implode(', ', $this->personalityTraits),
            'things_to_avoid' => $this->thingsToAvoid !== '' ? $this->thingsToAvoid : null,
            'sample_posts' => ! empty($samplePosts) ? $samplePosts : null,
        ];

        if ($this->editingId) {
            $voice = BrandVoice::query()->forContext($teamId, $userId)->find($this->editingId);

            if ($voice) {
                $voice->update($payload);
            }
        } else {
            BrandVoice::create($payload);
        }

        $this->cancelForm();
    }

    public function delete(int $id)
    {
        [$teamId, $userId] = $this->currentContext();

        BrandVoice::query()->forContext($teamId, $userId)->where('id', $id)->delete();
    }

    /**
     * Activates one brand voice and deactivates every other one in the same
     * context, so exactly one is ever active per user/team at a time.
     */
    public function setActive(int $id)
    {
        [$teamId, $userId] = $this->currentContext();

        $voice = BrandVoice::query()->forContext($teamId, $userId)->find($id);

        if (! $voice) {
            return;
        }

        DB::transaction(function () use ($teamId, $userId, $voice) {
            BrandVoice::query()->forContext($teamId, $userId)->where('is_active', true)->update(['is_active' => false]);
            $voice->update(['is_active' => true]);
        });
    }

    public function deactivate(int $id)
    {
        [$teamId, $userId] = $this->currentContext();

        BrandVoice::query()->forContext($teamId, $userId)->where('id', $id)->update(['is_active' => false]);
    }

    public function render()
    {
        [$teamId, $userId] = $this->currentContext();

        $voices = BrandVoice::query()->forContext($teamId, $userId)->latest()->get();

        return view('livewire.brand-voices', [
            'voices' => $voices,
        ]);
    }
}
