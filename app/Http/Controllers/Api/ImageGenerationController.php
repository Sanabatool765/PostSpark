<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GeneratedImage;
use App\Models\Team;
use App\Models\Variation;
use App\Services\ImageGeneration\ImageGenerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImageGenerationController extends Controller
{
    /**
     * POST /api/variations/{variation}/generate-image
     */
    public function store(Request $request, Variation $variation, ImageGenerationService $service)
    {
        $user = $request->user();

        if ($variation->generation->user_id !== $user->id) {
            abort(403);
        }

        // Spend from the active team's shared pool when acting in a team
        // context, otherwise from the user's personal balance - same rule
        // User::creditPool() applies for text generations.
        $creditSource = $user->creditPool();
        $teamId = $creditSource instanceof Team ? $creditSource->id : null;

        if ($creditSource->credits < 1) {
            return response()->json([
                'message' => 'Not enough credits.',
            ], 402);
        }

        try {
            $image = $service->generateFor($variation);
        } catch (\Throwable $e) {
            Log::error('ImageGenerationController::store failed', [
                'variation_id' => $variation->id,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Image generation failed. Please try again.',
            ], 502);
        }

        $teamId
            ? Team::whereKey($teamId)->decrement('credits')
            : $user->decrement('credits');

        return response()->json([
            'id' => $image->id,
            'image_url' => $image->image_url,
        ], 201);
    }

    /**
     * DELETE /api/generated-images/{generatedImage}
     */
    public function destroy(Request $request, GeneratedImage $generatedImage)
    {
        if ($generatedImage->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($generatedImage->image_path) {
            Storage::disk('public')->delete($generatedImage->image_path);
        }

        $generatedImage->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}
