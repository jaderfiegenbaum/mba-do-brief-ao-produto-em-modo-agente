<?php

namespace App\Support;

class Dinheiro
{
    /**
     * Converte `100`, `100,00`, `100.00` ou `1.000,00` em centavos.
     * Devolve null para qualquer outro formato.
     */
    public static function emCentavos(string $valor): ?int
    {
        if (! preg_match('/^(\d+|\d{1,3}(\.\d{3})+(?=,))([.,]\d{2})?$/D', $valor, $partes)) {
            return null;
        }

        $centavos = isset($partes[3]) ? $valor : $valor.'00';

        // Um número grande demais vira PHP_INT_MAX e é barrado pelo limite de quem chamou.
        return (int) preg_replace('/\D/', '', $centavos);
    }

    public static function formatar(int $centavos): string
    {
        return number_format(intdiv($centavos, 100), 0, ',', '.')
            .','.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }
}
