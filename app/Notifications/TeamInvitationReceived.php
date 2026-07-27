<?php

namespace App\Notifications;

use App\Models\TeamInvitation;
use Illuminate\Notifications\Notification;

class TeamInvitationReceived extends Notification
{
    public function __construct(public TeamInvitation $invitation) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $inviterName = $this->invitation->inviter->name ?? 'Someone';
        $teamName = $this->invitation->team->name ?? 'a team';
        $role = ucfirst($this->invitation->role ?? 'member');

        return [
            'icon' => 'team',
            'title' => 'Team Invitation',
            'message' => "{$inviterName} invited you to join {$teamName} as {$role}.",
            'url' => route('dashboard'),
            'invitation_id' => $this->invitation->id,
        ];
    }
}
