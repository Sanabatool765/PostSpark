<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GeneratedImage;
use App\Models\Team;
use App\Services\StableDiffusionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImageGenerationController extends Controller
{
    /**
     * POST /api/generate-image
     */
    public function store(Request $request, StableDiffusionService $service)
    {
        $validated = $request->validate([
            'prompt' => 'required|string|min:3|max:1000',
            'negative_prompt' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();

        // Spend from the active team's shared pool when acting in a team
        // context, otherwise from the user's personal balance — same rule
        // User::creditPool() applies for text generations.
        $creditSource = $user->creditPool();
        $teamId = $creditSource instanceof Team ? $creditSource->id : null;

        if ($creditSource->credits < 1) {
            return response()->json([
                'message' => 'Not enough credits.',
            ], 402);
        }

        try {
            $result = $service->generate($validated['prompt'], $validated['negative_prompt'] ?? '');
        } catch (\Throwable $e) {
            Log::error('ImageGenerationController::store failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            GeneratedImage::create([
                'user_id' => $user->id,
                'team_id' => $teamId,
                'status' => 'failed',
                'prompt' => $validated['prompt'],
                'negative_prompt' => $validated['negative_prompt'] ?? null,
                'error_message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Image generation failed. Please try again.',
            ], 502);
        }

        $image = GeneratedImage::create([
            'user_id' => $user->id,
            'team_id' => $teamId,
            'status' => 'completed',
            'prompt' => $validated['prompt'],
            'negative_prompt' => $validated['negative_prompt'] ?? null,
            'image_path' => $result['image_path'],
        ]);

        $teamId
            ? Team::whereKey($teamId)->decrement('credits')
            : $user->decrement('credits');

        return response()->json([
            'id' => $image->id,
            'image_url' => Storage::disk('public')->url($image->image_path),
        ], 201);
    }
}
