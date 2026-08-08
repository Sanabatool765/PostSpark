<?php

namespace App\Services\ImageGeneration;

use App\Exceptions\ImageGenerationException;
use App\Models\GeneratedImage;
use App\Models\Variation;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageGenerationService
{
    public function __construct(
        private ImageGenerationManager $manager,
        private ImagePromptBuilder $promptBuilder,
    ) {
    }

    /**
     * @throws ImageGenerationException
     */
    public function generateFor(Variation $variation): GeneratedImage
    {
        $provider = config('image_generation.provider');
        $prompt = $this->promptBuilder->build($variation->post_text);

        try {
            $bytes = $this->manager->driver()->generate($prompt);

            $path = 'generated-images/'.Str::uuid().'.jpg';

            // The "public" disk has 'throw' => false, so a failed write
            // wouldn't raise on its own - check explicitly and fail loudly.
            if (! Storage::disk('public')->put($path, $bytes)) {
                throw new ImageGenerationException('Failed to save generated image to disk.');
            }

            return GeneratedImage::create([
                'user_id' => $variation->generation->user_id,
                'variation_id' => $variation->id,
                'provider' => $provider,
                'status' => 'completed',
                'prompt' => $prompt,
                'image_path' => $path,
            ]);
        } catch (\Throwable $e) {
            GeneratedImage::create([
                'user_id' => $variation->generation->user_id,
                'variation_id' => $variation->id,
                'provider' => $provider,
                'status' => 'failed',
                'prompt' => $prompt,
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
