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
        $prompt = $this->promptBuilder->build($variation->post_text);

        return $this->generate($variation->generation->user_id, $prompt, $variation->id);
    }

    /**
     * Direct-prompt generation - no caption/Variation required. The prompt is
     * used exactly as given, unlike generateFor() which builds one from a
     * caption via ImagePromptBuilder first.
     *
     * @throws ImageGenerationException
     */
    public function generateFromPrompt(int $userId, string $prompt): GeneratedImage
    {
        return $this->generate($userId, $prompt, null);
    }

    /**
     * @throws ImageGenerationException
     */
    private function generate(int $userId, string $prompt, ?int $variationId): GeneratedImage
    {
        $provider = config('image_generation.provider');

        try {
            $bytes = $this->manager->driver()->generate($this->buildGenerationPrompt($prompt));

            $path = 'generated-images/'.Str::uuid().'.jpg';

            // The "public" disk has 'throw' => false, so a failed write
            // wouldn't raise on its own - check explicitly and fail loudly.
            if (! Storage::disk('public')->put($path, $bytes)) {
                throw new ImageGenerationException('Failed to save generated image to disk.');
            }

            return GeneratedImage::create([
                'user_id' => $userId,
                'variation_id' => $variationId,
                'provider' => $provider,
                'status' => 'completed',
                'prompt' => $prompt,
                'image_path' => $path,
            ]);
        } catch (\Throwable $e) {
            GeneratedImage::create([
                'user_id' => $userId,
                'variation_id' => $variationId,
                'provider' => $provider,
                'status' => 'failed',
                'prompt' => $prompt,
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Appends quality-oriented instructions for the provider only - $prompt
     * itself (stored on GeneratedImage and shown in the UI/API response)
     * stays exactly as the caller gave it.
     */
    private function buildGenerationPrompt(string $prompt): string
    {
        return $prompt.', photorealistic, professional commercial photography, sharp focus, realistic lighting, detailed textures, high detail, clean composition';
    }
}
