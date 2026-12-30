<?php

use App\Http\Controllers\ContaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'vitrine')->name('vitrine');

Route::middleware('guest')->group(function () {
    Route::get('/cadastro', [ContaController::class, 'formularioCadastro'])->name('cadastro');
    Route::post('/cadastro', [ContaController::class, 'cadastrar']);
    Route::get('/entrar', [ContaController::class, 'formularioEntrar'])->name('entrar');
    Route::post('/entrar', [ContaController::class, 'entrar']);
});

Route::post('/sair', [ContaController::class, 'sair'])->middleware('auth')->name('sair');

Route::middleware('organizador')->prefix('organizador')->group(function () {
    Route::view('/', 'organizador.inicio')->name('organizador');
});
