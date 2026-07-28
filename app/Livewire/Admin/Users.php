<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Notifications\RoleChanged;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Users')]
class Users extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $adjustingUserId = null;
    public string $creditAmount = '';

    public ?int $removingUserId = null;
    public string $removingUserName = '';

    public string $successMessage = '';
    public string $errorMessage = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function startAdjust(int $userId)
    {
        $this->adjustingUserId = $userId;
        $this->creditAmount = '';
        $this->resetErrorBag();
        $this->successMessage = '';
        $this->errorMessage = '';
    }

    public function cancelAdjust()
    {
        $this->adjustingUserId = null;
        $this->creditAmount = '';
        $this->resetErrorBag();
    }

    public function applyAdjust()
    {
        $this->validate([
            'creditAmount' => 'required|integer|not_in:0',
        ]);

        $user = User::findOrFail($this->adjustingUserId);
        $user->increment('credits', (int) $this->creditAmount);

        $this->successMessage = "Updated {$user->name}'s credits by ".($this->creditAmount > 0 ? '+' : '').$this->creditAmount.'.';
        $this->errorMessage = '';
        $this->adjustingUserId = null;
        $this->creditAmount = '';
    }

    public function toggleAdmin(int $userId)
    {
        $user = User::findOrFail($userId);

        if ($user->id === auth()->id() && $user->is_admin) {
            $this->errorMessage = "You can't remove your own admin access.";
            $this->successMessage = '';

            return;
        }

        $user->update(['is_admin' => ! $user->is_admin]);

        $user->notify(new RoleChanged(context: $user->is_admin ? 'platform_promoted' : 'platform_demoted'));

        $this->successMessage = "{$user->name} is now ".($user->is_admin ? 'an admin.' : 'a regular user.');
        $this->errorMessage = '';
    }

    /**
     * Open the "Remove user" confirmation modal. Never for the acting admin's
     * own account — the button is already hidden for that row, but this is
     * the real guard.
     */
    public function confirmRemove(int $userId)
    {
        if ($userId === auth()->id()) {
            return;
        }

        $user = User::findOrFail($userId);

        $this->removingUserId = $user->id;
        $this->removingUserName = $user->name;
        $this->successMessage = '';
        $this->errorMessage = '';
    }

    public function cancelRemove()
    {
        $this->removingUserId = null;
        $this->removingUserName = '';
    }

    /**
     * Soft-delete only — the user's historical generations and saved posts
     * are left intact for record-keeping (they just render with a "Removed
     * user" fallback wherever the author's name would have shown). Nothing
     * is cascade-deleted, so this is fully recoverable from the database if
     * a removal turns out to be a mistake.
     */
    public function removeUser()
    {
        if ($this->removingUserId === auth()->id()) {
            $this->cancelRemove();

            return;
        }

        $user = User::find($this->removingUserId);

        if (! $user) {
            $this->cancelRemove();

            return;
        }

        $name = $user->name;
        $user->delete();

        $this->cancelRemove();
        $this->successMessage = "{$name} has been removed.";
        $this->errorMessage = '';
        $this->resetPage();
    }

    public function render()
    {
        $users = User::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%");
                });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.admin.users', [
            'users' => $users,
        ]);
    }
}
