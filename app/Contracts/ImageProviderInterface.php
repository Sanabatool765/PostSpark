<?php

namespace App\Contracts;

interface ImageProviderInterface
{
    /**
     * Generate an image for the given prompt and return the raw image bytes.
     *
     * Implementations own everything provider-specific: building the request,
     * whether the provider hands back a hosted URL or inline base64, and
     * fetching/decoding that into bytes. Callers never need to know which.
     *
     * @throws \App\Exceptions\ImageGenerationException on any provider failure.
     */
    public function generate(string $prompt): string;
}
