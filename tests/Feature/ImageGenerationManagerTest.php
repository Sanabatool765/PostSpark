<?php

use App\Exceptions\ImageGenerationException;
use App\Services\ImageGeneration\HuggingFaceDriver;
use App\Services\ImageGeneration\ImageGenerationManager;
use App\Services\ImageGeneration\PollinationsDriver;

test('resolves the pollinations driver when configured', function () {
    config(['image_generation.provider' => 'pollinations']);

    $driver = app(ImageGenerationManager::class)->driver();

    expect($driver)->toBeInstanceOf(PollinationsDriver::class);
});

test('resolves the huggingface driver when configured', function () {
    config(['image_generation.provider' => 'huggingface']);

    $driver = app(ImageGenerationManager::class)->driver();

    expect($driver)->toBeInstanceOf(HuggingFaceDriver::class);
});

test('throws for an unsupported provider', function () {
    config(['image_generation.provider' => 'not-a-real-provider']);

    expect(fn () => app(ImageGenerationManager::class)->driver())
        ->toThrow(ImageGenerationException::class);
});
