<?php

namespace App\Enums;

/** O valor é o que aparece na API. O rótulo é o que aparece na tela. */
enum StatusIngresso: string
{
    case Pendente = 'pending';
    case Confirmado = 'confirmed';
    case Recusado = 'declined';
    case Cancelado = 'cancelled';
    case Estornado = 'refunded';

    public const OCUPAM_VAGA = [self::Pendente, self::Confirmado];

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'pendente',
            self::Confirmado => 'confirmado',
            self::Recusado => 'recusado',
            self::Cancelado => 'cancelado',
            self::Estornado => 'estornado',
        };
    }
}
