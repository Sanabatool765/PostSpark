<?php

namespace App\Http\Controllers;

use App\Services\SocialPublishing\SocialAccountConnectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SocialAccountController extends Controller
{
    /**
     * GET /social/{platform}/redirect
     */
    public function redirect(Request $request, string $platform, SocialAccountConnectionService $service): RedirectResponse
    {
        $state = (string) Str::uuid();
        $request->session()->put('social_oauth_state', $state);

        try {
            $url = $service->getAuthorizationUrl($platform, route('social.callback', $platform), $state);
        } catch (\Throwable $e) {
            Log::error('SocialAccountController::redirect failed', [
                'platform' => $platform,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('social-accounts')->with('error', "Connecting {$platform} isn't available yet.");
        }

        return redirect()->away($url);
    }

    /**
     * GET /social/{platform}/callback
     */
    public function callback(Request $request, string $platform, SocialAccountConnectionService $service): RedirectResponse
    {
        $state = $request->session()->pull('social_oauth_state');

        if (! $state || $state !== $request->query('state')) {
            return redirect()->route('social-accounts')->with('error', 'That connection request expired or was invalid. Please try again.');
        }

        $user = $request->user();
        $creditSource = $user->creditPool();
        $teamId = $creditSource instanceof \App\Models\Team ? $creditSource->id : null;

        try {
            $connected = $service->connect(
                $user->id,
                $teamId,
                $platform,
                (string) $request->query('code'),
                route('social.callback', $platform),
            );
        } catch (\Throwable $e) {
            Log::error('SocialAccountController::callback failed', [
                'platform' => $platform,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('social-accounts')->with('error', "Couldn't connect your {$platform} account. Please try again.");
        }

        $names = $connected->map(fn ($account) => "{$account->account_name} (".ucfirst($account->platform).')')->implode(', ');

        return redirect()->route('social-accounts')->with('status', "Connected: {$names}.");
    }
}
