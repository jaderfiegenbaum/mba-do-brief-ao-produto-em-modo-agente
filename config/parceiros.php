<?php

/*
 * Chave que os parceiros enviam no cabeçalho X-Api-Key. Uma variável definida como
 * vazia também cai no padrão, para que a chave vazia nunca seja aceita.
 */
return [
    'chave' => env('PARCEIRO_API_KEY') ?: 'catraca-parceiro-local',
];
