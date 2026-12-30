<?php

return [
    'required' => 'Preencha o campo :attribute.',
    'string' => 'O campo :attribute precisa ser um texto.',
    'email' => 'Informe um e-mail válido.',
    'unique' => 'Este :attribute já está em uso.',
    'integer' => 'O campo :attribute precisa ser um número inteiro.',
    'between' => ['numeric' => 'O campo :attribute precisa ficar entre :min e :max.'],
    'date_format' => 'Informe uma data e hora válidas no campo :attribute.',
    'after' => 'O campo :attribute precisa ser uma data no futuro.',
    'min' => ['string' => 'O campo :attribute precisa ter pelo menos :min caracteres.'],
    'max' => ['string' => 'O campo :attribute pode ter no máximo :max caracteres.'],

    'attributes' => [
        'name' => 'nome',
        'email' => 'e-mail',
        'password' => 'senha',
        'inicio' => 'início',
        'lotacao' => 'lotação',
        'preco' => 'preço',
        'cartao' => 'cartão',
    ],
];
