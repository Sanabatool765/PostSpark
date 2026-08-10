<?php

return [

    // Default is 'huggingface' (FLUX.1-schnell via Together) - confirmed via real,
    // non-mocked generations to be sharper and more consistently on-brief than
    // Pollinations' free-tier 'sana' (see HuggingFaceDriver/PollinationsDriver
    // comments below). Pollinations remains fully available and config-selectable
    // as a zero-cost fallback: set IMAGE_PROVIDER=pollinations to switch back.
    'provider' => env('IMAGE_PROVIDER', 'huggingface'),

    'providers' => [

        // Fallback provider - zero cost, no API key required. Quality is real but
        // inconsistent (see HuggingFaceDriver's config block for the side-by-side
        // comparison that led to switching the default away from this).
        'pollinations' => [
            'base_url' => env('POLLINATIONS_BASE_URL', 'https://image.pollinations.ai'),
            'timeout' => env('POLLINATIONS_TIMEOUT', 60),
            // 'sana' is the only image model Pollinations' free/anonymous tier
            // actually generates with right now (confirmed live via GET /models,
            // re-verified on 2026-08-09):
            //   - flux, turbo, gptimage, ideogram, flux-realism all return HTTP 200
            //     but silently alias back to sana - the response's own embedded
            //     trackingData.actualModel field confirms this, and output is
            //     byte-for-byte identical to a direct sana request.
            //   - seedream, nanobanana, kontext are real catalog entries but return
            //     "only available on enter.pollinations.ai" - they require a paid
            //     tier/API key this project does not have configured.
            // sana's own output quality still varies noticeably by seed (some
            // generations sharp, some soft) - if that's not good enough, the real
            // next step is a paid Pollinations tier or a second ImageProviderInterface
            // driver, not swapping to another free-tier model name.
            'model' => env('POLLINATIONS_MODEL', 'sana'),
            // Portrait 2:3, well suited to Instagram/Facebook feed posts. Pollinations'
            // free/anonymous tier caps actual output around ~0.6MP and proportionally
            // downscales anything larger (no stretching/upscaling involved) - so this
            // requests the correct aspect ratio and lets the provider deliver whatever
            // the tier allows, up to that cap.
            'width' => env('POLLINATIONS_WIDTH', 1024),
            'height' => env('POLLINATIONS_HEIGHT', 1536),
            // Confirmed live as a real accepted parameter (default tier value was
            // 'medium'); 'high' is the best tier Pollinations exposes.
            'quality' => env('POLLINATIONS_QUALITY', 'high'),
            // Left null by default so the driver keeps generating a fresh random
            // seed per request - required so "Regenerate" isn't served an
            // identical cached image. Set only for deterministic/manual testing.
            'seed' => env('POLLINATIONS_SEED'),
        ],

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'timeout' => env('OPENAI_IMAGE_TIMEOUT', 60),
        ],

        // Default provider (2026-08-10). Two real, non-mocked generations against
        // the exact same product-photography prompt used to evaluate Pollinations
        // both came back sharp, on-brief, and at the exact requested resolution -
        // a clear, repeatable improvement over Pollinations' 'sana'. Requires
        // HUGGINGFACE_API_KEY; free HF accounts get $0.10/month in Inference
        // credits (~37 images at Together's ~$0.0027/image) before requiring
        // billing on huggingface.co - not unlimited like Pollinations.
        'huggingface' => [
            // Routes through Hugging Face's Inference Providers proxy to the
            // Together provider - confirmed live via HF's own docs and the
            // huggingface_hub SDK source (see HuggingFaceDriver). Not the direct
            // api.together.xyz URL: routing through router.huggingface.co is what
            // makes an hf_*** token (and its monthly free credits) valid here.
            'base_url' => env('HUGGINGFACE_BASE_URL', 'https://router.huggingface.co/together'),
            'api_key' => env('HUGGINGFACE_API_KEY'),
            'timeout' => env('HUGGINGFACE_TIMEOUT', 60),
            // FLUX.1-schnell is Apache 2.0 (commercially safe) and confirmed served
            // by the Together provider today. FLUX.1-dev is deliberately NOT the
            // default - it's licensed non-commercial-only, unsuitable for a paid
            // SaaS product's generated content.
            'model' => env('HUGGINGFACE_MODEL', 'black-forest-labs/FLUX.1-schnell'),
            'width' => env('HUGGINGFACE_WIDTH', 1024),
            'height' => env('HUGGINGFACE_HEIGHT', 1024),
            // FLUX.1-schnell is step-distilled - this is its real quality lever
            // (Black Forest Labs' own recommended default is 4; higher = sharper
            // but slower and costs more of the account's Inference credits).
            'steps' => env('HUGGINGFACE_STEPS', 4),
            // Left null by default so a fresh random seed is used per request,
            // matching PollinationsDriver's behavior. Set only for deterministic
            // testing.
            'seed' => env('HUGGINGFACE_SEED'),
        ],

        'stability' => [
            'api_key' => env('STABILITY_API_KEY'),
            'timeout' => env('STABILITY_TIMEOUT', 60),
        ],

    ],

];
