<?php

return [
    'required' => 'Preencha o campo :attribute.',
    'string' => 'O campo :attribute precisa ser um texto.',
    'email' => 'Informe um e-mail válido.',
    'not_regex' => 'O campo :attribute tem um caractere inválido.',
    'unique' => 'Este :attribute já está em uso.',
    'min' => ['string' => 'O campo :attribute precisa ter pelo menos :min caracteres.'],
    'max' => ['string' => 'O campo :attribute pode ter no máximo :max caracteres.'],

    'attributes' => [
        'name' => 'nome',
        'email' => 'e-mail',
        'password' => 'senha',
    ],
];
