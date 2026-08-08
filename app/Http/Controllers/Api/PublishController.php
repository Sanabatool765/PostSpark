<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GeneratedImage;
use App\Models\SocialAccount;
use App\Models\Variation;
use App\Services\SocialPublishing\PublishService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PublishController extends Controller
{
    /**
     * POST /api/variations/{variation}/publish
     */
    public function store(Request $request, Variation $variation, PublishService $service)
    {
        $user = $request->user();

        if ($variation->generation->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'social_account_id' => 'required|exists:social_accounts,id',
            'generated_image_id' => 'nullable|exists:generated_images,id',
            'caption' => 'required|string|max:5000',
            'hashtags' => 'nullable|string|max:1000',
        ]);

        $account = SocialAccount::findOrFail($validated['social_account_id']);

        if ($account->user_id !== $user->id) {
            abort(403);
        }

        $image = null;

        if (! empty($validated['generated_image_id'])) {
            $image = GeneratedImage::findOrFail($validated['generated_image_id']);

            if ($image->user_id !== $user->id) {
                abort(403);
            }
        }

        try {
            $post = $service->publish($account, $variation, $validated['caption'], $validated['hashtags'] ?? null, $image);
        } catch (\Throwable $e) {
            Log::error('PublishController::store failed', [
                'variation_id' => $variation->id,
                'social_account_id' => $account->id,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Publishing failed. Please try again.',
            ], 502);
        }

        return response()->json([
            'id' => $post->id,
            'status' => $post->status,
            'external_post_url' => $post->external_post_url,
        ], 201);
    }
}
