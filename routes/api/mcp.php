<?php

use App\Http\Controllers\McpController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MCP (Model Context Protocol) Routes
|--------------------------------------------------------------------------
|
| These routes handle MCP server communication for AI assistant integration.
|
*/

Route::get('/info', [McpController::class, 'info']);
Route::get('/test', [McpController::class, 'test']);
Route::get('/tools', [McpController::class, 'tools']);
Route::get('/resources', [McpController::class, 'resources']);
Route::get('/prompts', [McpController::class, 'prompts']);
Route::post('/', [McpController::class, 'handle']);
