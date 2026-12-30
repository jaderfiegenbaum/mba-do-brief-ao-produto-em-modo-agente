<?php

namespace App\Exceptions;

use RuntimeException;

class EventoIndisponivel extends RuntimeException
{
    protected $message = 'Evento não está à venda';
}
