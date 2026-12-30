<?php

use App\Http\Controllers\ParceiroController;
use Illuminate\Support\Facades\Route;

Route::middleware('parceiro')->prefix('partner')->group(function () {
    Route::get('/events', [ParceiroController::class, 'eventos']);

    // Os ids aceitam qualquer texto, até vazio ou com barra, para a resposta de erro sair do controller.
    Route::post('/events/{eventId}/purchases', [ParceiroController::class, 'comprar'])->where('eventId', '.*');
    Route::get('/tickets/{ticketId?}', [ParceiroController::class, 'ingresso'])->where('ticketId', '.*');
});
