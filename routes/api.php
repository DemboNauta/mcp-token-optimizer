<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\MetricsController;
use Illuminate\Support\Facades\Route;

Route::post('/chat', ChatController::class);
Route::post('/chat/stream', [ChatController::class, 'stream']);
Route::get('/metrics', [MetricsController::class, 'api']);
Route::delete('/metrics', [MetricsController::class, 'reset']);
