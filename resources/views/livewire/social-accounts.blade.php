<div class="space-y-6">
    <x-ps.page-header icon="🔗" title="Social Accounts" subtitle="Connect your accounts to publish captions and images directly to each platform." />

    <x-ps.card>
        <h3 class="text-sm font-semibold text-gray-800 mb-4">Connect a new account</h3>
        <div class="flex flex-wrap gap-3">
            @foreach ($connectablePlatforms as $platform => $label)
                <a href="{{ route('social.redirect', $platform) }}"
                   class="text-sm px-4 py-2 border border-gray-200 rounded-lg hover:bg-gray-50">
                    + Connect {{ $label }}
                </a>
            @endforeach
        </div>
        <p class="text-xs text-gray-400 mt-3">Connecting Facebook also detects and connects any Instagram Business account linked to your Page(s) — no separate Instagram connection needed.</p>
    </x-ps.card>

    <x-ps.card>
        <h3 class="text-sm font-semibold text-gray-800 mb-4">Connected accounts</h3>

        @if ($this->accounts->isEmpty())
            <p class="text-sm text-gray-500">No accounts connected yet.</p>
        @else
            <div class="space-y-3">
                @foreach ($this->accounts as $account)
                    <div class="flex items-center justify-between gap-4 p-3 border border-gray-100 rounded-lg" wire:key="account-{{ $account->id }}">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">{{ $account->account_name }}</p>
                            <p class="text-xs text-gray-400">{{ ucfirst($account->platform) }}</p>
                        </div>
                        <button wire:click="disconnect({{ $account->id }})"
                            wire:confirm="Disconnect this account?"
                            class="text-sm px-3 py-1 border border-gray-200 rounded-lg hover:bg-gray-50 text-red-600">
                            Disconnect
                        </button>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ps.card>
</div>
