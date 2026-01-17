<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/welcome', function () {
    $name = request()->input('name', 'MT');
    return "Hello, {$name}!";
});

require_once __DIR__ . '/playground.php';


Route::get('/mcp-monitor', [App\Http\Controllers\McpMonitorController::class, 'index']);
