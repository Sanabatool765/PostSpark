<?php

namespace App\Services\ImageGeneration;

use App\Exceptions\ImageGenerationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class ImagePromptBuilder
{
    public function build(string $caption): string
    {
        if (config('services.anthropic.fake')) {
            return "Professional product photography inspired by: {$caption}. Realistic, elegant lighting, ultra detailed, soft shadows, no text, no logo.";
        }

        return $this->buildViaGemini($caption);
    }

    private function buildViaGemini(string $caption): string
    {
        $prompt = <<<PROMPT
Convert this social media caption into a single professional image-generation prompt for an AI image model.

Describe a photorealistic product/marketing photo that visually represents the caption: subject, setting, lighting, composition, style. Do not include any text, logos, or watermarks in the described image.

Respond with ONLY the image prompt itself - no quotes, no explanation, no markdown.

Caption: "{$caption}"
PROMPT;

        $response = $this->callGemini($prompt);

        if (! $response->successful()) {
            throw new ImageGenerationException('Failed to build image prompt: '.$response->body());
        }

        $text = trim($response->json('candidates.0.content.parts.0.text', ''));

        if ($text === '') {
            throw new ImageGenerationException('Gemini returned an empty image prompt.');
        }

        return $text;
    }

    /**
     * Own, independent Gemini call (rather than reusing PostGeneratorService's
     * private callGemini()) - deliberately not touching that file. Mirrors its
     * single-retry-on-transient-error behavior, since that was added there to
     * handle a real, observed failure mode on this same Gemini endpoint.
     */
    private function callGemini(string $prompt): Response
    {
        $apiKey = config('services.gemini.key');
        $model = 'gemini-flash-latest';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $body = [
            'contents' => [[
                'role' => 'user',
                'parts' => [['text' => $prompt]],
            ]],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 512,
            ],
        ];

        $maxAttempts = 2;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $response = Http::timeout(30)->post($url, $body);
            } catch (ConnectionException $e) {
                if ($attempt < $maxAttempts) {
                    $this->waitBeforeRetry();

                    continue;
                }

                throw new ImageGenerationException('Failed to build image prompt: '.$e->getMessage(), previous: $e);
            }

            $isRetryable = $response->status() === 503 || $response->json('error.status') === 'UNAVAILABLE';

            if ($response->successful() || $attempt === $maxAttempts || ! $isRetryable) {
                return $response;
            }

            $this->waitBeforeRetry();
        }

        return $response;
    }

    private function waitBeforeRetry(): void
    {
        if (! app()->environment('testing')) {
            sleep(2);
        }
    }
}
