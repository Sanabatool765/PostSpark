<?php

namespace App\Livewire;

use App\Models\Generation;
use App\Models\SavedPost;
use App\Models\TeamInvitation;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function acceptInvitation(int $invitationId)
    {
        $user = auth()->user();

        $invitation = TeamInvitation::where('email', $user->email)
            ->where('status', 'pending')
            ->find($invitationId);

        if (! $invitation || $invitation->isExpired()) {
            return;
        }

        DB::transaction(function () use ($invitation, $user) {
            $invitation->team->members()->attach($user->id, ['role' => $invitation->role]);
            $invitation->update(['status' => 'accepted', 'user_id' => $user->id]);
        });

        $this->markInvitationNotificationRead($invitationId);
    }

    public function declineInvitation(int $invitationId)
    {
        TeamInvitation::where('email', auth()->user()->email)
            ->where('status', 'pending')
            ->where('id', $invitationId)
            ->delete();

        $this->markInvitationNotificationRead($invitationId);
    }

    /**
     * The in-app notification for this invite (if any) is marked read as
     * soon as the user acts on it here, not just when they open the bell.
     */
    private function markInvitationNotificationRead(int $invitationId): void
    {
        auth()->user()->unreadNotifications
            ->first(fn ($n) => ($n->data['invitation_id'] ?? null) === $invitationId)
            ?->markAsRead();
    }

    public function render()
    {
        $user = auth()->user();

        $stats = [
            'total_generations' => Generation::where('user_id', $user->id)->count(),
            'saved_posts' => SavedPost::where('user_id', $user->id)->count(),
            'credits' => $user->credits,
            'this_week' => Generation::where('user_id', $user->id)->where('created_at', '>=', now()->subDays(7))->count(),
        ];

        $recentGenerations = Generation::where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $pendingInvitations = $user->pendingInvitations()->with(['team', 'inviter'])->get();

        return view('livewire.dashboard', [
            'stats' => $stats,
            'recentGenerations' => $recentGenerations,
            'pendingInvitations' => $pendingInvitations,
        ]);
    }
}
