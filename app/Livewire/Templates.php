<?php

namespace App\Livewire;

use App\Models\Template;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Templates')]
class Templates extends Component
{
    public bool $showForm = false;

    public string $name = '';
    public string $description = '';
    public string $category = 'product_launch';
    public string $prompt_starter = '';
    public string $suggested_tone = '';
    public string $suggested_platform = '';

    public array $categories = [
        'product_launch' => 'Product Launch',
        'special_offer' => 'Special Offer / Discount',
        'weekly_tip' => 'Weekly Tip',
        'behind_scenes' => 'Behind the Scenes',
        'testimonial' => 'Customer Testimonial',
        'event' => 'Event Announcement',
    ];

    public array $categoryIcons = [
        'product_launch' => '🚀',
        'special_offer' => '🏷️',
        'weekly_tip' => '💡',
        'behind_scenes' => '🎬',
        'testimonial' => '⭐',
        'event' => '📅',
    ];

    public array $tones = [
        'professional', 'casual', 'witty', 'inspirational',
        'promotional', 'friendly', 'bold', 'informative',
    ];

    public array $platformOptions = ['instagram', 'linkedin', 'twitter', 'facebook'];

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'category' => 'required|in:'.implode(',', array_keys($this->categories)),
            'prompt_starter' => 'required|string|max:1000',
            'suggested_tone' => 'nullable|in:'.implode(',', $this->tones),
            'suggested_platform' => 'nullable|in:'.implode(',', $this->platformOptions),
        ];
    }

    public function openForm()
    {
        $this->showForm = true;
    }

    public function cancelForm()
    {
        $this->reset(['name', 'description', 'prompt_starter', 'suggested_tone', 'suggested_platform']);
        $this->category = 'product_launch';
        $this->showForm = false;
        $this->resetErrorBag();
    }

    public function save()
    {
        $this->validate();

        Template::create([
            'name' => $this->name,
            'description' => $this->description !== '' ? $this->description : null,
            'category' => $this->category,
            'icon' => $this->categoryIcons[$this->category] ?? '✨',
            'prompt_starter' => $this->prompt_starter,
            'suggested_tone' => $this->suggested_tone !== '' ? $this->suggested_tone : null,
            'suggested_platform' => $this->suggested_platform !== '' ? $this->suggested_platform : null,
            'is_system' => false,
            'user_id' => auth()->id(),
        ]);

        $this->cancelForm();
    }

    public function delete(int $id)
    {
        Template::where('user_id', auth()->id())->where('id', $id)->delete();
    }

    public function render()
    {
        return view('livewire.templates', [
            'systemTemplates' => Template::where('is_system', true)->orderBy('name')->get(),
            'myTemplates' => Template::where('user_id', auth()->id())->latest()->get(),
        ]);
    }
}
