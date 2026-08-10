<?php

use App\Exceptions\ImageGenerationException;
use App\Services\ImageGeneration\HuggingFaceDriver;
use Illuminate\Support\Facades\Http;

function huggingFaceDriverConfig(array $overrides = []): array
{
    return array_merge([
        'base_url' => 'https://router.huggingface.co/together',
        'api_key' => 'hf_test_token',
        'timeout' => 30,
        'model' => 'black-forest-labs/FLUX.1-schnell',
        'width' => 1024,
        'height' => 1024,
        'steps' => 4,
        'seed' => null,
    ], $overrides);
}

function fakeBase64Image(): string
{
    return base64_encode('raw-image-bytes');
}

test('posts the correct request and decodes the base64 image on success', function () {
    Http::fake([
        'router.huggingface.co/*' => Http::response([
            'data' => [['b64_json' => fakeBase64Image()]],
        ], 200),
    ]);

    $driver = new HuggingFaceDriver(huggingFaceDriverConfig());
    $bytes = $driver->generate('a red apple on a wooden table');

    expect($bytes)->toBe('raw-image-bytes');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://router.huggingface.co/together/v1/images/generations'
            && $request->hasHeader('Authorization', 'Bearer hf_test_token')
            && $request['prompt'] === 'a red apple on a wooden table'
            && $request['response_format'] === 'base64'
            && $request['model'] === 'black-forest-labs/FLUX.1-schnell'
            && $request['width'] === 1024
            && $request['height'] === 1024
            && $request['steps'] === 4
            && isset($request['seed']);
    });
});

test('the model, resolution, and steps are driven entirely by config, not hardcoded', function () {
    Http::fake([
        'router.huggingface.co/*' => Http::response(['data' => [['b64_json' => fakeBase64Image()]]], 200),
    ]);

    $driver = new HuggingFaceDriver(huggingFaceDriverConfig([
        'model' => 'some-other/flux-variant',
        'width' => 512,
        'height' => 768,
        'steps' => 8,
    ]));
    $driver->generate('anything');

    Http::assertSent(function ($request) {
        return $request['model'] === 'some-other/flux-variant'
            && $request['width'] === 512
            && $request['height'] === 768
            && $request['steps'] === 8;
    });
});

test('string-typed config values (as env() produces) are sent as real JSON numbers, not strings', function () {
    // Regression: env('HUGGINGFACE_WIDTH', 1024) returns the *string* "1024"
    // when set in .env, not an int. Together's API requires JSON numbers and
    // rejects string values with a 400 - this reproduces that real failure
    // mode instead of only testing with PHP int literals.
    Http::fake(['router.huggingface.co/*' => Http::response(['data' => [['b64_json' => fakeBase64Image()]]], 200)]);

    $driver = new HuggingFaceDriver(huggingFaceDriverConfig([
        'width' => '1024',
        'height' => '1024',
        'steps' => '4',
        'seed' => '12345',
    ]));
    $driver->generate('anything');

    Http::assertSent(function ($request) {
        return $request['width'] === 1024
            && $request['height'] === 1024
            && $request['steps'] === 4
            && $request['seed'] === 12345;
    });
});

test('a config seed forces a fixed seed instead of a random one', function () {
    Http::fake(['router.huggingface.co/*' => Http::response(['data' => [['b64_json' => fakeBase64Image()]]], 200)]);

    $driver = new HuggingFaceDriver(huggingFaceDriverConfig(['seed' => 12345]));
    $driver->generate('anything');

    Http::assertSent(fn ($request) => $request['seed'] === 12345);
});

test('sends a different seed on each call by default', function () {
    Http::fake(['router.huggingface.co/*' => Http::response(['data' => [['b64_json' => fakeBase64Image()]]], 200)]);

    $driver = new HuggingFaceDriver(huggingFaceDriverConfig());
    $driver->generate('a red apple');
    $driver->generate('a red apple');

    $seeds = collect(Http::recorded())
        ->map(fn ($pair) => $pair[0]['seed'])
        ->unique();

    expect($seeds)->toHaveCount(2);
});

test('throws ImageGenerationException when no API key is configured', function () {
    Http::fake();

    $driver = new HuggingFaceDriver(huggingFaceDriverConfig(['api_key' => null]));

    expect(fn () => $driver->generate('anything'))
        ->toThrow(ImageGenerationException::class);

    Http::assertNothingSent();
});

test('throws ImageGenerationException on a non-successful HTTP response', function () {
    Http::fake(['router.huggingface.co/*' => Http::response(['error' => 'insufficient credits'], 402)]);

    $driver = new HuggingFaceDriver(huggingFaceDriverConfig());

    expect(fn () => $driver->generate('anything'))
        ->toThrow(ImageGenerationException::class);
});

test('throws ImageGenerationException when the response has no image data', function () {
    Http::fake(['router.huggingface.co/*' => Http::response(['data' => []], 200)]);

    $driver = new HuggingFaceDriver(huggingFaceDriverConfig());

    expect(fn () => $driver->generate('anything'))
        ->toThrow(ImageGenerationException::class);
});

test('throws ImageGenerationException on a connection failure', function () {
    Http::fake(['router.huggingface.co/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timed out')]);

    $driver = new HuggingFaceDriver(huggingFaceDriverConfig());

    expect(fn () => $driver->generate('anything'))
        ->toThrow(ImageGenerationException::class);
});
