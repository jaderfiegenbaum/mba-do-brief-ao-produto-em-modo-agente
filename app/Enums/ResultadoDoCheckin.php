<?php

namespace App\Enums;

/** As situações do check-in, na ordem em que são conferidas. O valor é a mensagem da tela. */
enum ResultadoDoCheckin: string
{
    case IngressoInvalido = 'Ingresso inválido para este evento';
    case EventoCancelado = 'Evento cancelado';
    case NaoConfirmado = 'Ingresso não confirmado';
    case JaUtilizado = 'Ingresso já utilizado';
    case EntradaLiberada = 'Entrada liberada';
}
