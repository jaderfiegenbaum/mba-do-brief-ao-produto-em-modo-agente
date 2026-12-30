<?php

/*
 * Atrasos da resposta do gateway simulado, em segundos. A fila guarda o horário
 * sem as frações, então a resposta pode chegar até 1 segundo antes do valor daqui.
 */
return [
    'atraso_rapido' => (int) env('GATEWAY_ATRASO_RAPIDO', 3),
    'atraso_lento_minimo' => (int) env('GATEWAY_ATRASO_LENTO_MINIMO', 32),
    'atraso_lento_maximo' => (int) env('GATEWAY_ATRASO_LENTO_MAXIMO', 37),
];
