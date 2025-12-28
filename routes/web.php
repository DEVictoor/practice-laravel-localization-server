<?php

use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json(['msg' => 'PONG!']);
});

Route::get('/', function () {
    return view('welcome');
});
