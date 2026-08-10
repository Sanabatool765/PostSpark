<?php

namespace App\Services\ImageGeneration;

use App\Contracts\ImageProviderInterface;
use App\Exceptions\ImageGenerationException;
use Illuminate\Support\Facades\Http;

/**
 * Routes through Hugging Face's Inference Providers proxy to the Together
 * provider, serving black-forest-labs/FLUX.1-schnell by default (Apache 2.0 -
 * commercially safe, unlike the non-commercial-only FLUX.1-dev).
 *
 * Request/response contract verified against huggingface_hub's own source
 * (TogetherTextToImageTask): POST {base_url}/v1/images/generations with
 * response_format=base64, image returned at data[0].b64_json.
 */
class HuggingFaceDriver implements ImageProviderInterface
{
    public function __construct(private array $config)
    {
    }

    public function generate(string $prompt): string
    {
        if (empty($this->config['api_key'])) {
            throw new ImageGenerationException('Hugging Face API key is not configured.');
        }

        $url = rtrim($this->config['base_url'], '/').'/v1/images/generations';

        // Config values sourced from env() arrive as strings (e.g. "1024"), but
        // Together's API requires JSON numbers and rejects string values with a
        // 400 - cast explicitly rather than relying on PHP's loose typing.
        $width = $this->config['width'] !== null ? (int) $this->config['width'] : null;
        $height = $this->config['height'] !== null ? (int) $this->config['height'] : null;
        $steps = $this->config['steps'] !== null ? (int) $this->config['steps'] : null;
        $seed = $this->config['seed'] !== null ? (int) $this->config['seed'] : random_int(0, PHP_INT_MAX);

        $payload = array_filter([
            'prompt' => $prompt,
            // Tells Together to return the image inline as base64 rather than
            // a hosted URL, matching this driver's raw-bytes return contract.
            'response_format' => 'base64',
            'model' => $this->config['model'],
            'width' => $width,
            'height' => $height,
            'steps' => $steps,
            // No per-request cache to defeat here (unlike Pollinations' GET-by-URL
            // caching) - randomized only so "Regenerate" doesn't feel deterministic.
            'seed' => $seed,
        ], fn ($value) => $value !== null);

        try {
            $response = Http::withToken($this->config['api_key'])
                ->timeout($this->config['timeout'])
                ->post($url, $payload);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new ImageGenerationException("Hugging Face request failed: {$e->getMessage()}", previous: $e);
        }

        if (! $response->successful()) {
            throw new ImageGenerationException("Hugging Face returned HTTP {$response->status()}: {$response->body()}");
        }

        $base64Image = $response->json('data.0.b64_json');

        if (! $base64Image) {
            throw new ImageGenerationException('Hugging Face returned no image data.');
        }

        $bytes = base64_decode($base64Image, true);

        if ($bytes === false || $bytes === '') {
            throw new ImageGenerationException('Hugging Face returned undecodable image data.');
        }

        return $bytes;
    }
}
