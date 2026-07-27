<div class="space-y-6">
    <x-ps.page-header icon="💳" title="Buy Credits" subtitle="Top up to keep generating posts.">
        <x-slot:actions>
            <span class="inline-flex items-center gap-1 text-sm font-semibold px-3 py-1.5 rounded-full bg-pink-50 text-red-600">
                ⚡ {{ auth()->user()->credits }} credits
            </span>
        </x-slot:actions>
    </x-ps.page-header>

    @if ($purchaseState === 'completed')
        <div class="p-4 bg-green-50 border border-green-200 rounded-xl">
            <p class="text-green-700 text-sm">
                ✅ Payment successful!
                @if ($purchaseCredits) {{ $purchaseCredits }} credits added. @endif
                Your new balance is {{ auth()->user()->credits }} credits.
            </p>
        </div>
    @elseif ($purchaseState === 'pending')
        <div wire:poll.1500ms="checkPurchaseStatus"></div>
        <div class="p-4 bg-pink-50 border border-pink-200 rounded-xl flex items-center gap-2">
            <svg class="animate-spin size-4 text-red-600" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <p class="text-red-700 text-sm">Payment received — crediting your account, just a moment...</p>
        </div>
    @elseif ($cancelled)
        <div class="p-4 bg-gray-50 border border-gray-200 rounded-xl">
            <p class="text-gray-600 text-sm">Checkout cancelled — no charge was made. Pick a pack below whenever you're ready.</p>
        </div>
    @endif

    @if ($errorMessage)
        <div class="p-4 bg-red-50 border border-red-200 rounded-xl">
            <p class="text-red-600 text-sm">{{ $errorMessage }}</p>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach ($packs as $pack)
            @if ($pack['popular'])
                <div class="relative">
                    <span class="absolute -top-3 left-1/2 -translate-x-1/2 z-10 bg-gradient-to-r from-red-600 to-pink-600 text-white text-xs font-semibold px-3 py-1 rounded-full whitespace-nowrap">
                        Most Popular
                    </span>
                    <x-ps.card padding="p-6" class="text-center ring-2 ring-red-500">
                        <h3 class="font-bold text-lg mb-1 text-gray-900">{{ $pack['name'] }}</h3>
                        <p class="text-3xl font-bold text-red-600 mb-1">{{ $pack['credits'] }}</p>
                        <p class="text-xs text-gray-400 mb-3">credits</p>
                        <p class="text-gray-700 font-semibold mb-4">Rs. {{ number_format($pack['price']) }}</p>

                        <x-ps.button wire:click="checkout('{{ $pack['id'] }}')" wire:loading.attr="disabled" wire:target="checkout('{{ $pack['id'] }}')" class="w-full">
                            <span wire:loading.remove wire:target="checkout('{{ $pack['id'] }}')">Buy Now</span>
                            <span wire:loading wire:target="checkout('{{ $pack['id'] }}')">Redirecting...</span>
                        </x-ps.button>
                    </x-ps.card>
                </div>
            @else
                <x-ps.card padding="p-6" class="text-center">
                    <h3 class="font-bold text-lg mb-1 text-gray-900">{{ $pack['name'] }}</h3>
                    <p class="text-3xl font-bold text-red-600 mb-1">{{ $pack['credits'] }}</p>
                    <p class="text-xs text-gray-400 mb-3">credits</p>
                    <p class="text-gray-700 font-semibold mb-4">Rs. {{ number_format($pack['price']) }}</p>

                    <x-ps.button variant="outline" wire:click="checkout('{{ $pack['id'] }}')" wire:loading.attr="disabled" wire:target="checkout('{{ $pack['id'] }}')" class="w-full">
                        <span wire:loading.remove wire:target="checkout('{{ $pack['id'] }}')">Buy Now</span>
                        <span wire:loading wire:target="checkout('{{ $pack['id'] }}')">Redirecting...</span>
                    </x-ps.button>
                </x-ps.card>
            @endif
        @endforeach
    </div>

    <p class="text-xs text-gray-400 text-center">
        Payments are processed securely via Stripe (test mode).
    </p>
</div>
