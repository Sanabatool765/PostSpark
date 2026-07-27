<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Generation;
use App\Services\PostGeneratorService;
use Illuminate\Http\Request;

class GenerationController extends Controller
{
    protected array $tones = [
        'professional', 'casual', 'witty', 'inspirational',
        'promotional', 'friendly', 'bold', 'informative',
    ];

    protected array $platforms = ['instagram', 'linkedin', 'twitter', 'facebook'];

    /**
     * POST /api/generate — synchronous, single platform per call.
     */
    public function store(Request $request, PostGeneratorService $service)
    {
        $validated = $request->validate([
            'topic' => 'required|string|min:5|max:500',
            'tone' => 'required|in:'.implode(',', $this->tones),
            'platform' => 'required|in:'.implode(',', $this->platforms),
            'keywords' => 'nullable|string|max:500',
            'link' => 'nullable|string|max:500',
        ]);

        $user = $request->user();

        if ($user->credits < 1) {
            return response()->json([
                'message' => 'Not enough credits.',
            ], 402);
        }

        try {
            $results = $service->generate(
                $validated['topic'],
                $validated['tone'],
                $validated['platform'],
                $validated['keywords'] ?? '',
                $validated['link'] ?? '',
            );
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Generation failed. Please try again.',
            ], 502);
        }

        $generation = Generation::create([
            'user_id' => $user->id,
            'status' => 'completed',
            'topic' => $validated['topic'],
            'tone' => $validated['tone'],
            'platform' => $validated['platform'],
        ]);

        $generation->variations()->createMany($results);
        $user->decrement('credits');

        return response()->json([
            'generation_id' => $generation->id,
            'platform' => $generation->platform,
            'variations' => $results,
        ], 201);
    }

    /**
     * GET /api/history
     */
    public function index(Request $request)
    {
        $generations = Generation::where('user_id', $request->user()->id)
            ->with('variations')
            ->latest()
            ->paginate(10);

        return response()->json($generations);
    }
}
