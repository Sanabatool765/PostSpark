<?php

use App\Exceptions\ImageGenerationException;
use App\Services\ImageGeneration\PollinationsDriver;
use Illuminate\Support\Facades\Http;

function driverConfig(): array
{
    return [
        'base_url' => 'https://image.pollinations.ai',
        'timeout' => 30,
        'model' => 'flux',
        'width' => 1024,
        'height' => 1024,
    ];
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
            && $request['model'] === 'flux'
            && $request['width'] === 1024
            && $request['height'] === 1024
            && $request['nologo'] === 'true'
            && isset($request['seed']);
    });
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
