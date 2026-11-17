<?php

// Mensagens de validação em português (só as regras usadas no sistema).
return [
    'required' => 'Preencha o campo :attribute.',
    'string' => 'O campo :attribute precisa ser um texto.',
    'integer' => 'O campo :attribute precisa ser um número.',
    'exists' => 'O valor escolhido em :attribute não é válido.',
    'in' => 'O valor escolhido em :attribute não é válido.',
    'enum' => 'O valor escolhido em :attribute não é válido.',
    'email' => 'O campo :attribute precisa ser um e-mail válido.',
    'file' => 'O campo :attribute precisa ser um arquivo.',
    'image' => 'O campo :attribute precisa ser uma imagem.',
    'mimes' => 'O campo :attribute aceita apenas: :values.',
    'max' => [
        'string' => 'O campo :attribute pode ter no máximo :max caracteres.',
        'file' => 'O arquivo :attribute pode ter no máximo :max KB.',
        'numeric' => 'O campo :attribute pode ser no máximo :max.',
    ],
    'min' => [
        'string' => 'O campo :attribute precisa ter pelo menos :min caracteres.',
        'numeric' => 'O campo :attribute precisa ser pelo menos :min.',
    ],

    'attributes' => [
        'setor_id' => 'setor',
        'setorId' => 'setor',
        'tipoId' => 'tipo de problema',
        'assunto' => 'assunto',
        'descricao' => 'descrição',
        'ramal' => 'ramal',
        'impede' => '"Isso impede o seu trabalho?"',
    ],
];
