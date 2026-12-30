<?php

namespace App\Exceptions;

use RuntimeException;

class EventoNaoPublicado extends RuntimeException
{
    protected $message = 'Só um evento publicado pode ser cancelado.';
}
