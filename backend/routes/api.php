
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AIController;
use App\Http\Controllers\ImageGenerationController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\PhotoboothController;

// AI
Route::prefix('ai')->group(function () {
    Route::post('/enhance-prompt', [AIController::class, 'enhancePrompt']);
    Route::post('/analyze-image', [AIController::class, 'analyzeImage']);
});

// Image Generation
Route::prefix('image')->group(function () {
    Route::post('/generate', [ImageGenerationController::class, 'generate']);
    Route::get('/status/{promptId}', [ImageGenerationController::class, 'status']);
    Route::get('/download', [ImageGenerationController::class, 'download']);
});

// Gallery
Route::prefix('images')->group(function () {
    Route::get('/', [GalleryController::class, 'index']);
    Route::get('/{id}', [GalleryController::class, 'show'])->whereNumber('id');

    Route::patch('/{id}/favorite', [GalleryController::class, 'toggleFavorite'])
        ->whereNumber('id');

    Route::delete('/{id}', [GalleryController::class, 'destroy'])
        ->whereNumber('id');

    Route::get('/{id}/download', [GalleryController::class, 'download'])
        ->whereNumber('id');
});

// AI Photobooth
Route::prefix('photobooth')->group(function () {
    Route::get('/themes', [PhotoboothController::class, 'themes']);

    Route::post('/generate', [PhotoboothController::class, 'generate']);

    Route::get('/status/{promptId}', [PhotoboothController::class, 'status']);
});
