<?php

use App\Http\Controllers\ParceiroController;
use Illuminate\Support\Facades\Route;

Route::middleware('parceiro')->prefix('partner')->group(function () {
    Route::get('/events', [ParceiroController::class, 'eventos']);
});
