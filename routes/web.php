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

Route::prefix('api')->group(function () {
    require __DIR__ . '/api/playground.php';
    require __DIR__ . '/api/mcp.php';
});
