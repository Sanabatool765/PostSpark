<?php

namespace App\Livewire\Teams;

use App\Mail\TeamInviteMail;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Notifications\RoleChanged;
use App\Notifications\TeamInvitationReceived;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Team')]
class Show extends Component
{
    public Team $team;

    public string $inviteEmail = '';
    public string $inviteMessage = '';
    public string $inviteMessageType = ''; // success | error

    public function mount(Team $team)
    {
        if (! auth()->user()->teams->contains('id', $team->id)) {
            abort(403);
        }

        $this->team = $team;
    }

    public function isOwner(): bool
    {
        return auth()->user()->roleIn($this->team) === 'owner';
    }

    public function invite()
    {
        if (! $this->isOwner()) {
            abort(403);
        }

        $this->validate([
            'inviteEmail' => 'required|email',
        ]);

        $user = User::where('email', $this->inviteEmail)->first();

        if (! $user) {
            $this->inviteMessage = 'No account found for that email — they need to register first.';
            $this->inviteMessageType = 'error';
            return;
        }

        if ($this->team->members->contains('id', $user->id)) {
            $this->inviteMessage = "{$user->name} is already a member of this team.";
            $this->inviteMessageType = 'error';
            return;
        }

        if ($this->team->invitations()->where('email', $user->email)->where('status', 'pending')->exists()) {
            $this->inviteMessage = "{$user->name} already has a pending invite to this team.";
            $this->inviteMessageType = 'error';
            return;
        }

        $invitation = TeamInvitation::create([
            'team_id' => $this->team->id,
            'user_id' => $user->id,
            'email' => $user->email,
            'invited_by' => auth()->id(),
        ]);

        $invitation->load(['team', 'inviter']);

        // A failed email must never block the invite itself — the pending row
        // above is what actually matters, and the in-app accept/decline flow
        // on the Dashboard works regardless of whether the email went out.
        try {
            Mail::to($user->email)->send(new TeamInviteMail($invitation));
        } catch (\Throwable $e) {
            Log::error('TeamInviteMail failed to send', [
                'invitation_id' => $invitation->id,
                'to' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }

        $user->notify(new TeamInvitationReceived($invitation));

        $this->team->refresh();

        $this->inviteMessage = "Invite sent to {$user->name}.";
        $this->inviteMessageType = 'success';
        $this->reset('inviteEmail');
    }

    public function cancelInvitation(int $invitationId)
    {
        if (! $this->isOwner()) {
            abort(403);
        }

        $this->team->invitations()->where('id', $invitationId)->delete();
    }

    public function removeMember(int $userId)
    {
        if (! $this->isOwner()) {
            abort(403);
        }

        if ($userId === $this->team->owner_id) {
            return; // can't remove the owner
        }

        $this->team->members()->detach($userId);

        // Reset that member's active context back to Personal if it pointed here.
        User::where('id', $userId)->where('current_team_id', $this->team->id)->update(['current_team_id' => null]);

        $this->team->refresh();
    }

    /**
     * Change a member's role (admin/member only — ownership isn't transferred
     * through this control). Owner or admin may do this, matching
     * Team::canManageMembers().
     */
    public function updateRole(int $userId, string $role)
    {
        if (! $this->team->canManageMembers(auth()->user())) {
            abort(403);
        }

        if (! in_array($role, ['admin', 'member'], true) || $userId === $this->team->owner_id) {
            return;
        }

        $member = $this->team->members->firstWhere('id', $userId);

        if (! $member || $member->pivot->role === $role) {
            return;
        }

        $this->team->members()->updateExistingPivot($userId, ['role' => $role]);

        $member->notify(new RoleChanged(context: 'team', teamName: $this->team->name, newRole: $role));

        $this->team->refresh();
    }

    public function render()
    {
        return view('livewire.teams.show', [
            'members' => $this->team->members,
            'pendingInvitations' => $this->isOwner() ? $this->team->invitations()->with('user')->get() : collect(),
        ]);
    }
}
