<?php

use App\Http\Controllers\Api\PositionController;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/positions', function () {
    $latestIds = \App\Models\Position::query()
            ->selectRaw('MAX(id) as id') // El ID más alto = el más reciente
            ->groupBy('vehicle_id')      // Uno por cada carro
            ->limit(50)                  // Traemos máx 50 carros distintos
            ->pluck('id');
    return \App\Models\Position::with('vehicle')
            ->whereIn('id', $latestIds)
            ->get();
});

 // test

Route::post('/positions', [PositionController::class, 'store']);
