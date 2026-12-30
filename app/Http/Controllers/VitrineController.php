<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use Illuminate\View\View;

class VitrineController extends Controller
{
    public function lista(): View
    {
        return view('vitrine', [
            'eventos' => Evento::aVenda()->comVagas()->orderBy('inicio')->orderBy('id')->get(),
        ]);
    }

    public function evento(string $id): View
    {
        return view('evento', ['evento' => Evento::aVenda()->comVagas()->findOrFail($id)]);
    }
}
