<?php

namespace App\Services;

use App\Models\BrandVoice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class PostGeneratorService
{
    /**
     * @param  string|null  $imagePath  Path on the "public" disk (e.g. "generation-images/xyz.jpg").
     * @param  BrandVoice|null  $brandVoice  The generating user/team's active brand voice, if any.
     *                                       Shapes wording/personality on top of $tone — passing null
     *                                       (the default) reproduces today's behavior exactly.
     */
    public function generate(string $topic, string $tone, string $platform, string $keywords = '', string $link = '', ?string $imagePath = null, ?BrandVoice $brandVoice = null): array
    {
        if (config('services.anthropic.fake')) {
            return $this->fakeVariations($topic !== '' ? $topic : 'this image', $tone, $platform);
        }

        if ($imagePath) {
            return $this->geminiVariationsWithImage($imagePath, $topic, $tone, $platform, $keywords, $link, $brandVoice);
        }

        return $this->geminiVariations($topic, $tone, $platform, $keywords, $link, $brandVoice);
    }

    private function fakeVariations(string $topic, string $tone, string $platform): array
    {
        $pool = [
            "Introducing something worth your attention: {$topic}. We built this with our customers in mind — quality you can trust, results you'll love.",
            "Here's what's new: {$topic}. Limited availability, so don't wait too long to check it out.",
            "We're excited to share this with you. {$topic} — designed to make a real difference for you.",
            "Big things are happening. {$topic}. Join thousands who've already made the switch.",
            "Your next favorite thing just arrived: {$topic}. Available now — see what the buzz is about.",
            "We listened, and we delivered. {$topic}. This is exactly what you've been asking for.",
            "Quality meets value: {$topic}. Because you deserve nothing less than the best.",
            "This just got a whole lot better: {$topic}. Discover why our customers keep coming back.",
        ];

        $keys = array_rand($pool, 3);

        $variations = [];

        foreach ($keys as $key) {
            $fullText = $pool[$key];

            $variations[] = [
                'post_text' => $fullText,
                'hashtags' => $this->sampleHashtags($platform),
                'character_count' => mb_strlen($fullText),
            ];
        }

        return $variations;
    }

    private function sampleHashtags(string $platform): string
    {
        $hashtagSets = [
            'instagram' => '#NewLaunch #ShopNow #QualityFirst #TrendingNow',
            'linkedin' => '#Innovation #Business #Growth',
            'twitter' => '#NewLaunch #Trending',
            'facebook' => '#NewLaunch #ShopLocal #CustomerFirst',
        ];

        return $hashtagSets[$platform] ?? '#NewLaunch #ShopNow';
    }

    /**
     * REAL MODE — Gemini API se variations.
     */
    private function geminiVariations(string $topic, string $tone, string $platform, string $keywords = '', string $link = '', ?BrandVoice $brandVoice = null): array
    {
        $prompt = $this->buildPrompt($topic, $tone, $platform, $keywords, $link, brandVoice: $brandVoice);

        $response = $this->callGemini([
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['text' => $prompt],
                ],
            ]],
            'generationConfig' => [
                'temperature' => 0.9,
                // Thinking tokens on gemini-flash-latest's reasoning mode share
                // this same budget with the answer text — 2000 was tight enough
                // that thinking alone could exhaust it before any JSON got
                // written, truncating the response mid-string.
                'maxOutputTokens' => 8192,
            ],
        ], timeoutSeconds: 60);

        if (! $response->successful()) {
            throw new \Exception('AI request failed: ' . $response->body());
        }

        $text = $response->json('candidates.0.content.parts.0.text', '');

        return $this->parseResponse($text);
    }

    /**
     * REAL MODE (multimodal) — image + optional topic text, Gemini vision.
     */
    private function geminiVariationsWithImage(string $imagePath, string $topic, string $tone, string $platform, string $keywords = '', string $link = '', ?BrandVoice $brandVoice = null): array
    {
        $prompt = $this->buildPrompt($topic, $tone, $platform, $keywords, $link, hasImage: true, brandVoice: $brandVoice);

        $disk = Storage::disk('public');

        // The "public" disk config has 'throw' => false, so a missing/unreadable
        // file wouldn't raise an exception here on its own — get() would just
        // return null and we'd silently send Gemini an empty image. Check
        // explicitly and fail loudly instead, so the caller's try/catch can
        // mark the generation as failed with a clear reason.
        if (! $disk->exists($imagePath)) {
            throw new \RuntimeException("Uploaded image not found on disk: {$imagePath}");
        }

        $contents = $disk->get($imagePath);

        if ($contents === null || $contents === '') {
            throw new \RuntimeException("Uploaded image could not be read from disk: {$imagePath}");
        }

        $mimeType = $disk->mimeType($imagePath) ?: 'image/jpeg';
        $base64 = base64_encode($contents);

        // Vision requests take noticeably longer than text-only ones under
        // normal conditions, so they get a longer timeout before giving up.
        $response = $this->callGemini([
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['text' => $prompt],
                    ['inline_data' => ['mime_type' => $mimeType, 'data' => $base64]],
                ],
            ]],
            'generationConfig' => [
                'temperature' => 0.9,
                // Thinking tokens on gemini-flash-latest's reasoning mode share
                // this same budget with the answer text — a real photo pulls in
                // enough visual reasoning (~1600 thinking tokens observed) that
                // the old 2000-token ceiling left no room to finish writing the
                // JSON, truncating it mid-string. (thinkingConfig.thinkingBudget
                // was tried to disable thinking outright, but this model rejects
                // it with a 400 INVALID_ARGUMENT — raising the ceiling is what
                // actually works.)
                'maxOutputTokens' => 8192,
            ],
        ], timeoutSeconds: 120);

        if (! $response->successful()) {
            throw new \Exception('AI request failed: ' . $response->body());
        }

        $text = $response->json('candidates.0.content.parts.0.text', '');

        return $this->parseResponse($text);
    }

    /**
     * POST to Gemini's generateContent endpoint, retrying once (after a short
     * pause) if the failure looks transient — a 503/UNAVAILABLE response, or
     * a connection-level timeout — since Gemini intermittently returns those
     * under high demand rather than any bug in the request itself.
     */
    private function callGemini(array $body, int $timeoutSeconds): Response
    {
        $apiKey = config('services.gemini.key');
        $model = 'gemini-flash-latest';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $maxAttempts = 2;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $response = Http::timeout($timeoutSeconds)->post($url, $body);
            } catch (ConnectionException $e) {
                if ($attempt < $maxAttempts) {
                    $this->waitBeforeRetry();
                    continue;
                }

                throw new \Exception('AI request failed: ' . $e->getMessage());
            }

            if ($response->successful() || $attempt === $maxAttempts || ! $this->isRetryableGeminiError($response)) {
                return $response;
            }

            $this->waitBeforeRetry();
        }

        return $response;
    }

    private function isRetryableGeminiError(Response $response): bool
    {
        return $response->status() === 503 || $response->json('error.status') === 'UNAVAILABLE';
    }

    private function waitBeforeRetry(): void
    {
        // Skip the real pause under tests so the suite stays fast.
        if (! app()->environment('testing')) {
            sleep(2);
        }
    }

    private function buildPrompt(string $topic, string $tone, string $platform, string $keywords = '', string $link = '', bool $hasImage = false, ?BrandVoice $brandVoice = null): string
    {
        $platformRules = [
            'instagram' => 'Visual caption style, emoji-friendly, 8-12 hashtags, max 2200 characters.',
            'linkedin' => 'Professional, value-driven, longer form, 2-3 hashtags only, no emojis overload.',
            'twitter' => 'Concise and punchy, under 280 characters including hashtags, 1-3 hashtags.',
            'facebook' => 'Conversational, community-focused, medium length, 2-4 hashtags.',
        ];

        $rules = $platformRules[$platform] ?? 'General social media style.';

        $supportingDetails = '';

        if (trim($keywords) !== '') {
            $supportingDetails .= "\nKey points/keywords to emphasize (supporting details — weave in naturally, do not treat as the main topic): {$keywords}";
        }

        if (trim($link) !== '') {
            $supportingDetails .= "\nLink or product being featured (supporting detail — reference naturally if relevant, do not treat as the main topic): {$link}";
        }

        // Folded into the same $supportingDetails slot (rather than its own
        // template line) so that with no active brand voice — the vast
        // majority of calls — the prompt is byte-for-byte identical to
        // before this feature existed.
        $supportingDetails .= $this->buildBrandVoiceGuidance($brandVoice);

        if ($hasImage && trim($topic) === '') {
            $topicInstruction = 'An image is attached. Look at it and write 3 distinct post captions describing or inspired by what you see';
        } elseif ($hasImage) {
            $topicInstruction = "An image is attached. Write 3 distinct post variations about this topic: \"$topic\", using the image as visual context";
        } else {
            $topicInstruction = "Write 3 distinct post variations about this topic: \"$topic\"";
        }

        return <<<PROMPT
You are a social media copywriter. $topicInstruction.

Tone: $tone
Platform: $platform
Platform rules: $rules
$supportingDetails

Each variation must have a different angle or hook.

Respond ONLY with valid JSON in exactly this format, no other text, no markdown fences:
{"variations":[{"post_text":"...","hashtags":"#tag1 #tag2"},{"post_text":"...","hashtags":"..."},{"post_text":"...","hashtags":"..."}]}
PROMPT;
    }

    /**
     * Few-shot brand voice guidance, layered on top of $tone rather than
     * replacing it — Tone controls formality level, this shapes wording and
     * personality. Returns '' when there's no active brand voice, so the
     * prompt (and therefore generation behavior) is byte-for-byte identical
     * to before this feature existed.
     */
    private function buildBrandVoiceGuidance(?BrandVoice $brandVoice): string
    {
        if (! $brandVoice) {
            return '';
        }

        $guidance = "\nBrand voice guidance — on top of the Tone above (Tone sets the formality level; this shapes wording and personality), write in this brand's established voice:";
        $guidance .= "\nPersonality traits: {$brandVoice->personality_traits}";

        if (trim((string) $brandVoice->things_to_avoid) !== '') {
            $guidance .= "\nAvoid: {$brandVoice->things_to_avoid}";
        }

        $samplePosts = array_filter((array) $brandVoice->sample_posts, fn ($p) => trim((string) $p) !== '');

        if (! empty($samplePosts)) {
            $guidance .= "\nHere are examples of this brand's voice — match the style, word choice, and rhythm, but do not copy them verbatim:";

            foreach (array_values($samplePosts) as $i => $post) {
                $num = $i + 1;
                $guidance .= "\n{$num}. \"{$post}\"";
            }
        }

        return $guidance;
    }

    private function parseResponse(string $text): array
    {
        // Gemini kabhi ```json fences laga deta hai — hata do
        $clean = trim(str_replace(['```json', '```'], '', $text));

        $data = json_decode($clean, true);

        if (! isset($data['variations']) || ! is_array($data['variations'])) {
            throw new \Exception('AI response could not be parsed.');
        }

        return array_map(function ($v) {
            $postText = $v['post_text'] ?? '';
            return [
                'post_text' => $postText,
                'hashtags' => $v['hashtags'] ?? '',
                'character_count' => mb_strlen($postText),
            ];
        }, $data['variations']);
    }
}
