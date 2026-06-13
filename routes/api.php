<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BotController;

Route::get('/status', [BotController::class, 'status']);
Route::get('/check-limit', [BotController::class, 'checkLimit']);
Route::post('/lens/uploaded', [BotController::class, 'lensUploaded']);
Route::get('/bot/bundle', [BotController::class, 'bundle']);