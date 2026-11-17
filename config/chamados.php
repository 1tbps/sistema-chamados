<?php

// Configurações próprias da Central de Chamados.
return [
    // Backup diário (comando chamados:backup, agendado às 2h)
    'backup' => [
        'pasta' => env('BACKUP_DIR', '/backups'),
        'manter' => (int) env('BACKUP_MANTER', 14),
    ],

    // Hospedagem sem Docker (só PHP + cron): o agendador também processa a fila de
    // e-mails a cada minuto, já que não há o serviço "fila" rodando o tempo todo.
    'fila_pelo_agendador' => (bool) env('FILA_PELO_AGENDADOR', false),

    // Login pelo Active Directory (usuário e senha da rede). Ver docs/login-ad.md.
    'ad' => [
        'ativo' => (bool) env('AD_ATIVO', false),
        // Controladores de domínio, separados por vírgula (tenta o próximo se um cair)
        'servidores' => array_values(array_filter(array_map('trim', explode(',', (string) env('AD_SERVIDORES', ''))))),
        'porta' => (int) env('AD_PORTA', 389),
        // Sufixo do usuário: "d692509" vira "d692509@rede.sp"
        'dominio' => env('AD_DOMINIO', ''),
        'base_dn' => env('AD_BASE_DN', ''),
        // starttls (recomendado), ldaps (porta 636) ou nenhum (senha sem criptografia: só para teste)
        'seguranca' => env('AD_SEGURANCA', 'starttls'),
        // Certificado da autoridade certificadora raiz do AD (gerado por chamados:ad-certificado)
        'certificado' => env('AD_CERTIFICADO', storage_path('app/ad-ca.pem')),
        // Opcional: só membros deste grupo entram (nome do grupo ou DN). Vazio = todos do domínio.
        'grupo_acesso' => env('AD_GRUPO_ACESSO', ''),
        // Opcional: membros deste grupo entram já como técnico no 1º acesso.
        'grupo_ti' => env('AD_GRUPO_TI', ''),
        'tempo_limite' => (int) env('AD_TEMPO_LIMITE', 5),
    ],
];
