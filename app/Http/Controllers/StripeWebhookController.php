<?php

namespace App\Http\Controllers;

use App\Services\CreditPurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function handle(Request $request, CreditPurchaseService $service)
    {
        $secret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $request->header('Stripe-Signature', ''),
                $secret,
            );
        } catch (\UnexpectedValueException|SignatureVerificationException $e) {
            Log::warning('Stripe webhook rejected — invalid payload or signature', [
                'error' => $e->getMessage(),
            ]);

            return response('Invalid payload or signature', 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;

            $service->creditForSession(
                $session->id,
                $session->payment_status,
                $session->metadata ? $session->metadata->toArray() : [],
            );
        }

        return response('ok', 200);
    }
}
