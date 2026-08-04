<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StableDiffusionService
{
    /**
     * @return array{image_path: string}
     */
    public function generate(string $prompt, string $negativePrompt = '', int $width = 512, int $height = 512, int $steps = 25): array
    {
        if (config('services.stable_diffusion.fake')) {
            return $this->fakeImage();
        }

        $response = Http::timeout(120)->post(
            rtrim(config('services.stable_diffusion.url'), '/').'/sdapi/v1/txt2img',
            [
                'prompt' => $prompt,
                'negative_prompt' => $negativePrompt,
                'width' => $width,
                'height' => $height,
                'steps' => $steps,
                'sampler_name' => 'DPM++ 2M Karras',
            ]
        );

        if (! $response->successful()) {
            throw new \Exception('Stable Diffusion request failed: '.$response->body());
        }

        $base64 = $response->json('images.0');

        if (! $base64) {
            throw new \Exception('Stable Diffusion returned no image.');
        }

        return $this->storeImage($base64);
    }

    private function storeImage(string $base64): array
    {
        $binary = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $base64));
        $path = 'generated-images/'.Str::uuid().'.png';

        // The "public" disk has 'throw' => false, so a failed write wouldn't
        // raise on its own — check explicitly and fail loudly, same reasoning
        // as PostGeneratorService's upload handling.
        if (! Storage::disk('public')->put($path, $binary)) {
            throw new \RuntimeException('Failed to save generated image to disk.');
        }

        return ['image_path' => $path];
    }

    /**
     * 1x1 transparent PNG placeholder — lets FAKE_SD=true drive local dev/tests
     * without the stable-diffusion-webui server running.
     */
    private function fakeImage(): array
    {
        $path = 'generated-images/'.Str::uuid().'.png';

        Storage::disk('public')->put($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        ));

        return ['image_path' => $path];
    }
}
