<?php

namespace App\Livewire;

use App\Models\GeneratedImage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Image Generator')]
class ImageGenerator extends Component
{
    /**
     * Refreshed via $wire.$refresh() after the Alpine-driven fetch() to
     * /api/generate-image completes, which also re-evaluates the $creditPool
     * badge in the view — see resources/views/livewire/image-generator.blade.php.
     */
    #[Computed]
    public function recentImages()
    {
        return GeneratedImage::where('user_id', auth()->id())
            ->where('status', 'completed')
            ->latest()
            ->limit(8)
            ->get();
    }

    public function render()
    {
        return view('livewire.image-generator');
    }
}
