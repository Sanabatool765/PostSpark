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
     *
     * "Generate From Caption" - the prompt is built from the caption via
     * ImagePromptBuilder inside the service.
     */
    public function store(Request $request, Variation $variation, ImageGenerationService $service)
    {
        $user = $request->user();

        if ($variation->generation->user_id !== $user->id) {
            abort(403);
        }

        $creditSource = $this->chargeableCreditSource($user);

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

        $this->spendCredit($creditSource);

        return response()->json([
            'id' => $image->id,
            'image_url' => $image->image_url,
            'prompt' => $image->prompt,
            'provider' => $image->provider,
        ], 201);
    }

    /**
     * POST /api/images/generate
     *
     * "Direct Prompt" - the user's prompt is sent to the provider as-is, no
     * caption/Variation required or created.
     */
    public function storeFromPrompt(Request $request, ImageGenerationService $service)
    {
        $user = $request->user();

        $validated = $request->validate([
            // Matches generated_images.prompt's own column width (VARCHAR 1000).
            'prompt' => 'required|string|min:3|max:1000',
        ]);

        $creditSource = $this->chargeableCreditSource($user);

        if ($creditSource->credits < 1) {
            return response()->json([
                'message' => 'Not enough credits.',
            ], 402);
        }

        try {
            $image = $service->generateFromPrompt($user->id, $validated['prompt']);
        } catch (\Throwable $e) {
            Log::error('ImageGenerationController::storeFromPrompt failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Image generation failed. Please try again.',
            ], 502);
        }

        $this->spendCredit($creditSource);

        return response()->json([
            'id' => $image->id,
            'image_url' => $image->image_url,
            'prompt' => $image->prompt,
            'provider' => $image->provider,
        ], 201);
    }

    /**
     * PATCH /api/generated-images/{generatedImage}/attach
     *
     * The backend half of "Use for Post": associates a standalone image
     * (variation_id null, or previously attached elsewhere) with a caption.
     * No new publishing code needed - the target caption's existing
     * generatedImages() relationship (and therefore its existing
     * post-actions gallery/publish UI) picks this up on next render.
     */
    public function attach(Request $request, GeneratedImage $generatedImage)
    {
        $user = $request->user();

        if ($generatedImage->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'variation_id' => 'required|exists:variations,id',
        ]);

        $variation = Variation::findOrFail($validated['variation_id']);

        if ($variation->generation->user_id !== $user->id) {
            abort(403);
        }

        $generatedImage->update(['variation_id' => $variation->id]);

        return response()->json([
            'id' => $generatedImage->id,
            'variation_id' => $generatedImage->variation_id,
        ]);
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

    /**
     * Spend from the active team's shared pool when acting in a team
     * context, otherwise from the user's personal balance - same rule
     * User::creditPool() applies for text generations.
     */
    private function chargeableCreditSource($user)
    {
        return $user->creditPool();
    }

    private function spendCredit($creditSource): void
    {
        $creditSource instanceof Team
            ? Team::whereKey($creditSource->id)->decrement('credits')
            : $creditSource->decrement('credits');
    }
}
