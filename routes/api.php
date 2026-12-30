<?php

use App\Http\Controllers\ParceiroController;
use Illuminate\Support\Facades\Route;

Route::middleware('parceiro')->prefix('partner')->group(function () {
    Route::get('/events', [ParceiroController::class, 'eventos']);

    // O id aceita qualquer texto, até com barra, para a resposta de erro sair do controller.
    Route::post('/events/{eventId}/purchases', [ParceiroController::class, 'comprar'])->where('eventId', '.*');
});
