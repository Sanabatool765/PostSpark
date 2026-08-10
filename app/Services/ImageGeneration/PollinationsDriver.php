<?php

namespace App\Services\ImageGeneration;

use App\Contracts\ImageProviderInterface;
use App\Exceptions\ImageGenerationException;
use Illuminate\Support\Facades\Http;

class PollinationsDriver implements ImageProviderInterface
{
    public function __construct(private array $config)
    {
    }

    public function generate(string $prompt): string
    {
        $url = rtrim($this->config['base_url'], '/').'/prompt/'.rawurlencode($prompt);

        try {
            $response = Http::timeout($this->config['timeout'])->get($url, [
                'model' => $this->config['model'],
                'width' => $this->config['width'],
                'height' => $this->config['height'],
                'nologo' => 'true',
                'quality' => $this->config['quality'] ?? 'high',
                // Pollinations caches by exact URL - without a per-request random
                // seed, every generation (including "Regenerate") would return
                // the identical cached image for the same prompt. A fixed seed
                // can still be forced via config for deterministic testing.
                'seed' => $this->config['seed'] ?? random_int(0, PHP_INT_MAX),
            ]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new ImageGenerationException("Pollinations request failed: {$e->getMessage()}", previous: $e);
        }

        if (! $response->successful()) {
            throw new ImageGenerationException("Pollinations returned HTTP {$response->status()}: {$response->body()}");
        }

        $body = $response->body();

        if ($body === '') {
            throw new ImageGenerationException('Pollinations returned an empty response.');
        }

        return $body;
    }
}
