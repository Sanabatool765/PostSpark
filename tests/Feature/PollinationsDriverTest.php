<?php

use App\Exceptions\ImageGenerationException;
use App\Services\ImageGeneration\PollinationsDriver;
use Illuminate\Support\Facades\Http;

function driverConfig(array $overrides = []): array
{
    return array_merge([
        'base_url' => 'https://image.pollinations.ai',
        'timeout' => 30,
        'model' => 'sana',
        'width' => 1024,
        'height' => 1536,
        'quality' => 'high',
        'seed' => null,
    ], $overrides);
}

test('builds the correct URL and returns the raw image bytes on success', function () {
    Http::fake([
        'image.pollinations.ai/*' => Http::response('raw-bytes-here', 200),
    ]);

    $driver = new PollinationsDriver(driverConfig());
    $bytes = $driver->generate('a red apple on a wooden table');

    expect($bytes)->toBe('raw-bytes-here');

    Http::assertSent(function ($request) {
        return str_contains($request->url(), '/prompt/a%20red%20apple%20on%20a%20wooden%20table')
            && $request['model'] === 'sana'
            && $request['width'] === 1024
            && $request['height'] === 1536
            && $request['quality'] === 'high'
            && $request['nologo'] === 'true'
            && isset($request['seed']);
    });
});

test('the model, resolution, and quality are driven entirely by config, not hardcoded', function () {
    Http::fake(['image.pollinations.ai/*' => Http::response('bytes', 200)]);

    $driver = new PollinationsDriver(driverConfig([
        'model' => 'flux',
        'width' => 512,
        'height' => 768,
        'quality' => 'medium',
    ]));
    $driver->generate('anything');

    Http::assertSent(function ($request) {
        return $request['model'] === 'flux'
            && $request['width'] === 512
            && $request['height'] === 768
            && $request['quality'] === 'medium';
    });
});

test('the app defaults to sana - the only Pollinations model confirmed distinct and available on the free/anonymous tier', function () {
    // seedream/nanobanana/kontext exist in Pollinations' catalog but return an
    // explicit "only available on enter.pollinations.ai" paid-tier error; flux/
    // turbo/gptimage/ideogram/flux-realism all silently alias back to sana on
    // this tier (confirmed via the response's embedded trackingData.actualModel).
    // Live-verified during this change - see config/image_generation.php.
    expect(config('image_generation.providers.pollinations.model'))->toBe('sana');
});

test('a config seed forces a fixed seed instead of a random one', function () {
    Http::fake(['image.pollinations.ai/*' => Http::response('bytes', 200)]);

    $driver = new PollinationsDriver(driverConfig(['seed' => 12345]));
    $driver->generate('anything');

    Http::assertSent(fn ($request) => $request['seed'] === 12345);
});

test('sends a different seed on each call so regenerate is not served a cached image', function () {
    Http::fake(['image.pollinations.ai/*' => Http::response('bytes', 200)]);

    $driver = new PollinationsDriver(driverConfig());
    $driver->generate('a red apple');
    $driver->generate('a red apple');

    $seeds = collect(Http::recorded())
        ->map(fn ($pair) => $pair[0]['seed'])
        ->unique();

    expect($seeds)->toHaveCount(2);
});

test('throws ImageGenerationException on a non-successful HTTP response', function () {
    Http::fake(['image.pollinations.ai/*' => Http::response('server error', 500)]);

    $driver = new PollinationsDriver(driverConfig());

    expect(fn () => $driver->generate('anything'))
        ->toThrow(ImageGenerationException::class);
});

test('throws ImageGenerationException on an empty response body', function () {
    Http::fake(['image.pollinations.ai/*' => Http::response('', 200)]);

    $driver = new PollinationsDriver(driverConfig());

    expect(fn () => $driver->generate('anything'))
        ->toThrow(ImageGenerationException::class);
});

test('throws ImageGenerationException on a connection failure', function () {
    Http::fake(['image.pollinations.ai/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timed out')]);

    $driver = new PollinationsDriver(driverConfig());

    expect(fn () => $driver->generate('anything'))
        ->toThrow(ImageGenerationException::class);
});
