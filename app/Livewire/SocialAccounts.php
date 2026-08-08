<?php

namespace App\Livewire;

use App\Models\SocialAccount;
use App\Repositories\SocialAccountRepository;
use App\Services\SocialPublishing\SocialAccountConnectionService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Social Accounts')]
class SocialAccounts extends Component
{
    // No separate "Connect Instagram" entry - one Facebook connect detects
    // every Page the user manages plus each Page's linked Instagram Business
    // account automatically (see MetaGraphDriver::handleCallback()).
    public array $connectablePlatforms = [
        'facebook' => 'Facebook',
        'linkedin' => 'LinkedIn',
        'x' => 'X',
    ];

    #[Computed]
    public function accounts()
    {
        return app(SocialAccountRepository::class)->forUser(auth()->id());
    }

    public function disconnect(int $accountId, SocialAccountConnectionService $service)
    {
        $account = SocialAccount::find($accountId);

        if (! $account || $account->user_id !== auth()->id()) {
            return;
        }

        $service->disconnect($account);
        unset($this->accounts);
    }

    public function render()
    {
        return view('livewire.social-accounts');
    }
}
