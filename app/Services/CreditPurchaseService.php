<?php

namespace App\Services;

use App\Models\CreditPurchase;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CreditPurchaseService
{
    /**
     * Credit the right pool (personal or team, per the metadata frozen at
     * checkout time) for a completed Stripe Checkout Session.
     *
     * Idempotent: the unique constraint on credit_purchases.stripe_session_id
     * is the actual safety net (not just a pre-check), so this is safe to call
     * more than once for the same session — e.g. Stripe retrying the webhook,
     * or the Buy Credits page's own poll racing the webhook.
     *
     * @param  array<string, mixed>  $metadata
     * @return bool  true if this call actually applied the credit, false if
     *               the payment wasn't paid or the session was already processed.
     */
    public function creditForSession(string $sessionId, string $paymentStatus, array $metadata): bool
    {
        if ($paymentStatus !== 'paid') {
            return false;
        }

        $userId = (int) ($metadata['user_id'] ?? 0);
        $teamId = ! empty($metadata['team_id']) ? (int) $metadata['team_id'] : null;
        $packId = $metadata['pack_id'] ?? null;
        $credits = (int) ($metadata['credits'] ?? 0);

        if (! $userId || $credits <= 0) {
            Log::error('Stripe checkout session missing required metadata', [
                'session_id' => $sessionId,
                'metadata' => $metadata,
            ]);

            return false;
        }

        try {
            DB::transaction(function () use ($sessionId, $userId, $teamId, $packId, $credits) {
                CreditPurchase::create([
                    'stripe_session_id' => $sessionId,
                    'user_id' => $userId,
                    'team_id' => $teamId,
                    'pack_id' => $packId,
                    'credits' => $credits,
                ]);

                if ($teamId) {
                    Team::whereKey($teamId)->increment('credits', $credits);
                } else {
                    User::whereKey($userId)->increment('credits', $credits);
                }
            });

            return true;
        } catch (QueryException $e) {
            if ($this->isDuplicateKeyError($e)) {
                return false;
            }

            throw $e;
        }
    }

    private function isDuplicateKeyError(QueryException $e): bool
    {
        return str_contains($e->getMessage(), 'Duplicate entry')
            || str_contains($e->getMessage(), 'UNIQUE constraint');
    }
}
