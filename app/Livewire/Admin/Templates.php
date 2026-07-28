<?php

namespace App\Livewire\Admin;

use App\Models\Template;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Templates')]
class Templates extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public string $name = '';
    public string $icon = '';
    public string $prompt_starter = '';
    public string $suggested_tone = '';
    public string $suggested_platform = '';

    public string $successMessage = '';

    public array $tones = [
        'professional', 'casual', 'witty', 'inspirational',
        'promotional', 'friendly', 'bold', 'informative',
    ];

    public array $platforms = ['instagram', 'linkedin', 'twitter', 'facebook'];

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:10',
            'prompt_starter' => 'required|string|max:1000',
            'suggested_tone' => 'nullable|in:'.implode(',', $this->tones),
            'suggested_platform' => 'nullable|in:'.implode(',', $this->platforms),
        ];
    }

    public function save()
    {
        $this->validate();

        $attributes = [
            'name' => $this->name,
            'icon' => $this->icon ?: null,
            'prompt_starter' => $this->prompt_starter,
            'suggested_tone' => $this->suggested_tone ?: null,
            'suggested_platform' => $this->suggested_platform ?: null,
        ];

        if ($this->editingId) {
            Template::findOrFail($this->editingId)->update($attributes);
            $this->successMessage = 'Template updated.';
        } else {
            Template::create($attributes);
            $this->successMessage = 'Template created.';
        }

        $this->resetForm();
    }

    public function edit(int $id)
    {
        $template = Template::findOrFail($id);

        $this->editingId = $template->id;
        $this->name = $template->name;
        $this->icon = $template->icon ?? '';
        $this->prompt_starter = $template->prompt_starter;
        $this->suggested_tone = $template->suggested_tone ?? '';
        $this->suggested_platform = $template->suggested_platform ?? '';
        $this->successMessage = '';
        $this->resetErrorBag();
    }

    public function delete(int $id)
    {
        Template::findOrFail($id)->delete();
        $this->successMessage = 'Template deleted.';

        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset(['editingId', 'name', 'icon', 'prompt_starter', 'suggested_tone', 'suggested_platform']);
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.templates', [
            'templates' => Template::latest()->paginate(10),
        ]);
    }
}
