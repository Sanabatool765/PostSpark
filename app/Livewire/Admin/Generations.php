<?php

namespace App\Livewire\Admin;

use App\Models\Generation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Generations')]
class Generations extends Component
{
    use WithPagination;

    public function render()
    {
        Generation::reapStale();

        $generations = Generation::with('user')
            ->latest()
            ->paginate(15);

        return view('livewire.admin.generations', [
            'generations' => $generations,
        ]);
    }
}
