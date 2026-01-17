<?php

use Illuminate\Http\Request;

Route::get('/playground', function (Request $request) {
    $name = $request->input('name', 'Guest');
    return response()->json(['message' => 'Playground welcome', 'name' => $name]);
});
