<?php

namespace App\Gateway;

use App\Models\Ingresso;
use SensitiveParameter;

interface Gateway
{
    /** Pede a cobrança e volta na hora. A resposta chega depois, em ReceberRespostaDoGateway. */
    public function cobrar(Ingresso $ingresso, #[SensitiveParameter] string $cartao): void;
}
