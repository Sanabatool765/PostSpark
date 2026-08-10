<?php

use App\Http\Controllers\Api\GenerationController;
use App\Http\Controllers\Api\ImageGenerationController;
use App\Http\Controllers\Api\PublishController;
use App\Http\Controllers\Api\SavedPostController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('generate', [GenerationController::class, 'store']);
    Route::post('variations/{variation}/generate-image', [ImageGenerationController::class, 'store']);
    Route::post('images/generate', [ImageGenerationController::class, 'storeFromPrompt']);
    Route::patch('generated-images/{generatedImage}/attach', [ImageGenerationController::class, 'attach']);
    Route::delete('generated-images/{generatedImage}', [ImageGenerationController::class, 'destroy']);
    Route::post('variations/{variation}/publish', [PublishController::class, 'store']);
    Route::get('history', [GenerationController::class, 'index']);
    Route::get('saved-posts', [SavedPostController::class, 'index']);
});
