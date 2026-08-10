<?php

namespace App\Services\ImageGeneration;

use App\Contracts\ImageProviderInterface;
use App\Exceptions\ImageGenerationException;

class ImageGenerationManager
{
    /**
     * The one place in the codebase that knows which provider is active.
     * ImageGenerationService only ever talks to the ImageProviderInterface
     * this returns - it never checks the provider name itself.
     */
    public function driver(): ImageProviderInterface
    {
        $provider = config('image_generation.provider');
        $config = config("image_generation.providers.{$provider}", []);

        return match ($provider) {
            'pollinations' => new PollinationsDriver($config),
            'huggingface' => new HuggingFaceDriver($config),
            default => throw new ImageGenerationException("Unsupported image provider: [{$provider}]"),
        };
    }
}
