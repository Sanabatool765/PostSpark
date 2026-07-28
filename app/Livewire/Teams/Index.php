<?php

namespace App\Livewire\Teams;

use App\Models\Team;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Teams')]
class Index extends Component
{
    public string $name = '';

    public function createTeam()
    {
        $this->validate([
            'name' => 'required|string|max:255',
        ]);

        $team = Team::create([
            'name' => $this->name,
            'owner_id' => auth()->id(),
        ]);

        $team->members()->attach(auth()->id(), ['role' => 'owner']);

        $this->reset('name');

        return $this->redirect(route('teams.show', $team), navigate: true);
    }

    public function render()
    {
        $teams = auth()->user()->teams()->orderBy('name')->get();

        return view('livewire.teams.index', [
            'teams' => $teams,
        ]);
    }
}
