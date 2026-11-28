<?php
// Copie este arquivo para config.php e preencha com os dados do banco da Hostinger.
// O install.php faz isso automaticamente na primeira instalação.
return [
    'db' => [
        'host'     => 'localhost',
        'name'     => 'u000000000_arquivo',
        'user'     => 'u000000000_arquivo',
        'password' => 'SENHA_DO_BANCO',
    ],
    'base_url' => 'https://www.arquivosapucai.com.br',
    'timezone' => 'America/Sao_Paulo',
    'debug'    => false,
    // E-mail que recebe avisos de contato e de novos comentários
    'notify_email' => 'contato@arquivosapucai.com.br',
    // Envio dos avisos por uma caixa de e-mail de verdade (evita o spam). Sem isto, usa o envio simples do PHP.
    // 'smtp' => [
    //     'host'     => 'smtp.hostinger.com',
    //     'port'     => 465,
    //     'user'     => 'site@arquivosapucai.com.br',
    //     'password' => 'SENHA_DO_EMAIL',
    // ],
];
