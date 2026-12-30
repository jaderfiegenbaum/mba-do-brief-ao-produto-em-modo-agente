<?php

namespace App\Exceptions;

use RuntimeException;

class IngressosEsgotados extends RuntimeException
{
    protected $message = 'Ingressos esgotados';
}
