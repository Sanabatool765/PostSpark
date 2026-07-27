<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class RoleChanged extends Notification
{
    /**
     * @param  string  $context  'team' | 'platform_promoted' | 'platform_demoted'
     */
    public function __construct(
        public string $context,
        public ?string $teamName = null,
        public ?string $newRole = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $message = match ($this->context) {
            'platform_promoted' => "You've been granted Admin access to PostSpark.",
            'platform_demoted' => 'Your Admin access to PostSpark has been removed.',
            'team' => "Your role in {$this->teamName} is now ".ucfirst($this->newRole).'.',
            default => 'Your role was updated.',
        };

        return [
            'icon' => 'role',
            'title' => 'Role Updated',
            'message' => $message,
            'url' => null,
        ];
    }
}
