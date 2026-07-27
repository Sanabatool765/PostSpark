<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class LowCreditsWarning extends Notification
{
    public function __construct(public int $remaining) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'icon' => 'credits',
            'title' => 'Low Credits',
            'message' => "You're running low on credits — {$this->remaining} remaining. Upgrade your plan to keep generating.",
            'url' => route('buy-credits'),
        ];
    }
}
