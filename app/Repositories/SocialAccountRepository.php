<?php

namespace App\Repositories;

use App\Models\SocialAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SocialAccountRepository
{
    public function forUser(int $userId): Collection
    {
        return SocialAccount::where('user_id', $userId)
            ->where('status', 'connected')
            ->latest()
            ->get();
    }

    public function find(int $id): ?SocialAccount
    {
        return SocialAccount::find($id);
    }

    /**
     * @param  array{
     *     platform: string,
     *     external_account_id: string,
     *     account_name: string,
     *     access_token: string,
     *     refresh_token: ?string,
     *     token_expires_at: ?Carbon,
     * }  $data
     */
    public function createOrUpdateFromCallback(int $userId, ?int $teamId, string $provider, array $data): SocialAccount
    {
        return SocialAccount::updateOrCreate(
            ['provider' => $provider, 'external_account_id' => $data['external_account_id']],
            [
                'user_id' => $userId,
                'team_id' => $teamId,
                'platform' => $data['platform'],
                'account_name' => $data['account_name'],
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
                'token_expires_at' => $data['token_expires_at'],
                'status' => 'connected',
            ]
        );
    }

    public function disconnect(SocialAccount $account): void
    {
        $account->update(['status' => 'revoked']);
    }

    public function delete(SocialAccount $account): void
    {
        $account->delete();
    }
}
