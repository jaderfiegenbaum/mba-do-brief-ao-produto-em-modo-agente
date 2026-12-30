<?php

use App\Http\Controllers\CheckinController;
use App\Http\Controllers\ContaController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\IngressoController;
use App\Http\Controllers\VitrineController;
use Illuminate\Support\Facades\Route;

Route::pattern('evento', 'evt_[a-z0-9]{12}');

Route::get('/', [VitrineController::class, 'lista'])->name('vitrine');
Route::get('/eventos/{evento}', [VitrineController::class, 'evento'])->name('evento');

Route::middleware('guest')->group(function () {
    Route::get('/cadastro', [ContaController::class, 'formularioCadastro'])->name('cadastro');
    Route::post('/cadastro', [ContaController::class, 'cadastrar']);
    Route::get('/entrar', [ContaController::class, 'formularioEntrar'])->name('entrar');
    Route::post('/entrar', [ContaController::class, 'entrar']);
});

Route::post('/sair', [ContaController::class, 'sair'])->middleware('auth')->name('sair');

Route::middleware('participante')->group(function () {
    Route::post('/eventos/{evento}/comprar', [IngressoController::class, 'comprar'])->name('comprar');
    Route::get('/meus-ingressos', [IngressoController::class, 'lista'])->name('meus-ingressos');
});

Route::middleware('organizador')->prefix('organizador')->group(function () {
    Route::get('/', [EventoController::class, 'lista'])->name('organizador');
    Route::get('/eventos/novo', [EventoController::class, 'novo'])->name('organizador.evento.novo');
    Route::post('/eventos', [EventoController::class, 'criar'])->name('organizador.evento.criar');
    Route::get('/eventos/{evento}', [EventoController::class, 'gestao'])->name('organizador.evento');
    Route::put('/eventos/{evento}', [EventoController::class, 'editar'])->name('organizador.evento.editar');
    Route::post('/eventos/{evento}/publicar', [EventoController::class, 'publicar'])->name('organizador.evento.publicar');
    Route::post('/eventos/{evento}/cancelar', [EventoController::class, 'cancelar'])->name('organizador.evento.cancelar');
    Route::post('/eventos/{evento}/check-in', [CheckinController::class, 'conferir'])->name('organizador.evento.checkin');
});
