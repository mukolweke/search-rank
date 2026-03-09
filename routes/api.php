<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

// Document management
Route::post('/documents', [DocumentController::class, 'store']);
Route::get('/documents', [DocumentController::class, 'index']);
Route::get('/documents/{document}', [DocumentController::class, 'show']);
Route::delete('/documents/{document}', [DocumentController::class, 'destroy']);
Route::post('/documents/bulk-upload', [DocumentController::class, 'bulkUpload']);

// Search
Route::post('/search', [SearchController::class, 'search']);
Route::post('/search/compare', [SearchController::class, 'compare']);
Route::post('/search/clear-cache', [SearchController::class, 'clearCache']);

// Meilisearch sync
Route::post('/meilisearch/sync', [DocumentController::class, 'syncToMeilisearch']);

// Statistics
Route::get('/stats', [StatsController::class, 'index']);
