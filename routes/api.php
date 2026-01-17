<?php

use App\Http\Controllers\McpController;
use App\Http\Controllers\McpMonitorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('mcp')->group(function () {
    Route::get('/info', [McpController::class, 'info']);
    Route::get('/test', [McpController::class, 'test']);
    Route::get('/tools', [McpController::class, 'tools']);
    Route::get('/resources', [McpController::class, 'resources']);
    Route::get('/prompts', [McpController::class, 'prompts']);
    Route::post('/', [McpController::class, 'handle']);
});

Route::prefix('mcp-monitor')->group(function () {
    Route::get('/health', [McpMonitorController::class, 'health']);
    Route::get('/dashboard', [McpMonitorController::class, 'dashboard']);
    Route::get('/stats', [McpMonitorController::class, 'stats']);
    Route::get('/requests', [McpMonitorController::class, 'requests']);
    Route::get('/methods', [McpMonitorController::class, 'methods']);
    Route::get('/errors', [McpMonitorController::class, 'errors']);
    Route::get('/performance', [McpMonitorController::class, 'performance']);
    Route::delete('/clear', [McpMonitorController::class, 'clear']);
});
