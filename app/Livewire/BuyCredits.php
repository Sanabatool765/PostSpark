<?php

namespace App\Livewire;

use App\Models\CreditPurchase;
use App\Models\Team;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Stripe\Checkout\Session;
use Stripe\Stripe;

#[Layout('layouts.dashboard')]
#[Title('Buy Credits')]
class BuyCredits extends Component
{
    public string $errorMessage = '';

    public ?string $sessionId = null;
    public bool $cancelled = false;
    public string $purchaseState = 'idle'; // idle | pending | completed

    /**
     * Credit packs — prices company decide karegi, yahan badalna asaan hai.
     */
    public array $packs = [
        ['id' => 'starter', 'name' => 'Starter', 'credits' => 50, 'price' => 500, 'popular' => false],
        ['id' => 'popular', 'name' => 'Popular', 'credits' => 200, 'price' => 1500, 'popular' => true],
        ['id' => 'pro', 'name' => 'Pro', 'credits' => 500, 'price' => 3000, 'popular' => false],
    ];

    public function mount()
    {
        $this->cancelled = request()->boolean('cancelled');

        $sessionId = request()->query('session_id');

        if ($sessionId) {
            $this->sessionId = $sessionId;

            // The webhook is the source of truth for crediting — if it's already
            // landed (common, it's usually near-instant) show success right away,
            // otherwise show a brief "processing" state and poll until it does.
            $this->purchaseState = CreditPurchase::where('stripe_session_id', $sessionId)->exists()
                ? 'completed'
                : 'pending';
        }
    }

    /**
     * Polled by the UI (wire:poll) while we wait for the Stripe webhook to land.
     */
    public function checkPurchaseStatus()
    {
        if ($this->sessionId && CreditPurchase::where('stripe_session_id', $this->sessionId)->exists()) {
            $this->purchaseState = 'completed';
        }
    }

    /**
     * ACTIVE PAYMENT PATH — Stripe Checkout (test mode for now; see .env and
     * config/services.php). One-time payment, not a subscription.
     *
     * Rapid Gateway remains available as a dormant fallback below
     * (buyViaRapidGatewayDemo) in case Stripe's country restrictions on live
     * payouts become a blocker before the client has a Stripe-supported
     * business entity set up — point the "Buy Now" button at that method
     * instead to revert.
     */
    public function checkout(string $packId)
    {
        $this->errorMessage = '';

        $pack = collect($this->packs)->firstWhere('id', $packId);

        if (! $pack) {
            return;
        }

        $secret = config('services.stripe.secret');

        if (! $secret) {
            $this->errorMessage = "Payments aren't configured yet — missing Stripe API key.";
            return;
        }

        Stripe::setApiKey($secret);

        $user = auth()->user();
        $creditPool = $user->creditPool();
        $teamId = $creditPool instanceof Team ? $creditPool->id : null;

        $session = Session::create([
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'pkr',
                    'unit_amount' => $pack['price'] * 100,
                    'product_data' => [
                        'name' => "PostSpark {$pack['name']} Pack — {$pack['credits']} credits",
                    ],
                ],
                'quantity' => 1,
            ]],
            // Stripe metadata values must be strings — null/int values are
            // rejected by the API, so team_id becomes '' rather than null.
            'metadata' => [
                'user_id' => (string) $user->id,
                'team_id' => $teamId ? (string) $teamId : '',
                'pack_id' => $pack['id'],
                'credits' => (string) $pack['credits'],
            ],
            // Literal {CHECKOUT_SESSION_ID} placeholder — must stay unencoded,
            // so this is a plain string concat rather than route(..., [...]).
            'success_url' => route('buy-credits').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('buy-credits').'?cancelled=1',
        ]);

        return redirect()->away($session->url);
    }

    /**
     * DORMANT — Rapid Gateway demo path (Pakistan-compliant fallback: cards,
     * JazzCash, Easypaisa, Raast via Rapid Gateway). Not wired to any UI
     * button while Stripe is the active path; kept in case Stripe's country
     * restrictions on live payouts become a blocker.
     */
    public function buyViaRapidGatewayDemo(string $packId)
    {
        $pack = collect($this->packs)->firstWhere('id', $packId);

        if (! $pack) {
            return;
        }

        // TODO (Rapid Gateway): real checkout redirect here — demo mode adds credits directly.
        auth()->user()->increment('credits', $pack['credits']);
    }

    public function render()
    {
        $purchase = $this->sessionId
            ? CreditPurchase::where('stripe_session_id', $this->sessionId)->first()
            : null;

        return view('livewire.buy-credits', [
            'purchaseCredits' => $purchase?->credits,
        ]);
    }
}
